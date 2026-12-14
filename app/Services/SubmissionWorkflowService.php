<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\Security;

final class SubmissionWorkflowService
{
    public static function createWorkspaceItem(int $collectionId, int $submitterId, string $entityType = 'Publication', string $accessLevel = 'open'): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO items (uuid, owning_collection_id, submitter_id, entity_type, status, in_archive, discoverable, access_level, title)
             VALUES (?, ?, ?, ?, "workspace", 0, 1, ?, "Borrador sin título")'
        );
        $stmt->execute([Security::uuid4(), $collectionId, $submitterId, $entityType, $accessLevel]);
        $itemId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT IGNORE INTO item_collections (item_id, collection_id) VALUES (?, ?)')->execute([$itemId, $collectionId]);
        return $itemId;
    }

    public static function deposit(int $itemId, array $user, string $licenseText): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT i.*, c.workflow_enabled
             FROM items i
             INNER JOIN collections c ON c.id = i.owning_collection_id
             WHERE i.id = ? LIMIT 1'
        );
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item) {
            return ['ok' => false, 'error' => 'Ítem no encontrado.'];
        }
        if (trim((string) $item['title']) === '' || $item['title'] === 'Borrador sin título') {
            return ['ok' => false, 'error' => 'Debe completar el título del documento antes de depositar.'];
        }

        BitstreamService::generateLicenseBitstream($itemId, $user, $licenseText);
        $pdo->prepare('UPDATE items SET license_accepted_at = NOW(), last_modified = NOW() WHERE id = ?')->execute([$itemId]);

        if ((int) $item['workflow_enabled'] === 1 && !PolicyService::isAdmin($user)) {
            $pdo->prepare('UPDATE items SET status = "workflow_step1" WHERE id = ?')->execute([$itemId]);
            $pdo->prepare(
                'INSERT INTO workflow_items (item_id, collection_id, current_step, owner_id, updated_at)
                 VALUES (?, ?, "step1_review", NULL, NOW())
                 ON DUPLICATE KEY UPDATE current_step = "step1_review", owner_id = NULL, claimed_at = NULL, updated_at = NOW()'
            )->execute([$itemId, $item['owning_collection_id']]);

            self::logWorkflow($itemId, (int) $user['id'], 'workspace', 'submitted', 'Envío depositado al flujo de revisión editorial UNaB.');
            Auth::audit((int) $user['id'], 'item_submitted_workflow', 'item', $itemId, []);
            return ['ok' => true, 'archived' => false, 'message' => 'Envío depositado con éxito. Pasó al Paso 1 de revisión editorial en Mi DSpace.'];
        }

        $handle = self::archiveItem($itemId, (int) $user['id'], 'Depósito directo / archivado inmediato.');
        return ['ok' => true, 'archived' => true, 'handle' => $handle, 'message' => 'Ítem archivado y publicado con Handle permanente ' . $handle];
    }

    public static function claimTask(int $workflowId, array $user): array
    {
        $pdo = Database::connection();
        $wf = self::getWorkflowById($workflowId);
        if (!$wf) {
            return ['ok' => false, 'error' => 'Tarea de flujo no encontrada.'];
        }
        if (!PolicyService::canActOnWorkflowStep($wf, $user)) {
            return ['ok' => false, 'error' => 'No posee el rol requerido para reclamar este paso del flujo.'];
        }
        if ($wf['owner_id'] !== null && (int) $wf['owner_id'] !== (int) $user['id'] && !PolicyService::isAdmin($user)) {
            return ['ok' => false, 'error' => 'Esta tarea ya fue reclamada por otro revisor/editor.'];
        }
        $pdo->prepare('UPDATE workflow_items SET owner_id = ?, claimed_at = NOW(), updated_at = NOW() WHERE id = ?')
            ->execute([(int) $user['id'], $workflowId]);
        self::logWorkflow((int) $wf['item_id'], (int) $user['id'], $wf['current_step'], 'claimed', 'Tarea reclamada desde el pool.');
        return ['ok' => true];
    }

    public static function releaseTask(int $workflowId, array $user): void
    {
        $pdo = Database::connection();
        $wf = self::getWorkflowById($workflowId);
        if (!$wf) {
            return;
        }
        $pdo->prepare('UPDATE workflow_items SET owner_id = NULL, claimed_at = NULL, updated_at = NOW() WHERE id = ?')
            ->execute([$workflowId]);
        self::logWorkflow((int) $wf['item_id'], (int) $user['id'], $wf['current_step'], 'released', 'Tarea devuelta al pool de revisión.');
    }

    public static function approveStep(int $workflowId, array $user, string $comments = ''): array
    {
        $pdo = Database::connection();
        $wf = self::getWorkflowById($workflowId);
        if (!$wf) {
            return ['ok' => false, 'error' => 'Tarea no encontrada.'];
        }
        if (!PolicyService::canActOnWorkflowStep($wf, $user)) {
            return ['ok' => false, 'error' => 'No tiene permisos para aprobar este paso.'];
        }

        $next = match ($wf['current_step']) {
            'step1_review' => ['wf' => 'step2_edit', 'item' => 'workflow_step2'],
            'step2_edit' => ['wf' => 'step3_approve', 'item' => 'workflow_step3'],
            'step3_approve' => null,
            default => null,
        };

        $itemId = (int) $wf['item_id'];
        if ($next !== null) {
            $pdo->prepare('UPDATE workflow_items SET current_step = ?, owner_id = NULL, claimed_at = NULL, updated_at = NOW() WHERE id = ?')
                ->execute([$next['wf'], $workflowId]);
            $pdo->prepare('UPDATE items SET status = ?, last_modified = NOW() WHERE id = ?')
                ->execute([$next['item'], $itemId]);
            self::logWorkflow($itemId, (int) $user['id'], $wf['current_step'], 'approved_step', $comments ?: 'Paso aprobado; avanza al siguiente nivel.');
            return ['ok' => true, 'archived' => false];
        }

        $handle = self::archiveItem($itemId, (int) $user['id'], $comments ?: 'Aprobación final completada y publicación en repositorio.');
        return ['ok' => true, 'archived' => true, 'handle' => $handle];
    }

    public static function returnToAuthor(int $workflowId, array $user, string $reason): array
    {
        $pdo = Database::connection();
        $wf = self::getWorkflowById($workflowId);
        if (!$wf) {
            return ['ok' => false, 'error' => 'Tarea no encontrada.'];
        }
        if (!PolicyService::canActOnWorkflowStep($wf, $user)) {
            return ['ok' => false, 'error' => 'No tiene permisos para devolver este envío.'];
        }
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'error' => 'Debe indicar el motivo o correcciones solicitadas al autor.'];
        }

        $itemId = (int) $wf['item_id'];
        $pdo->prepare('DELETE FROM workflow_items WHERE id = ?')->execute([$workflowId]);
        $pdo->prepare('UPDATE items SET status = "workspace", last_modified = NOW() WHERE id = ?')->execute([$itemId]);
        self::logWorkflow($itemId, (int) $user['id'], $wf['current_step'], 'returned_to_author', $reason);
        Auth::audit((int) $user['id'], 'workflow_returned', 'item', $itemId, ['reason' => $reason]);
        return ['ok' => true];
    }

    public static function archiveItem(int $itemId, int $actorId, string $comments = ''): string
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT handle FROM items WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $existingHandle = $stmt->fetchColumn();
        $handle = $existingHandle ?: HierarchyService::nextHandle();

        $pdo->prepare('DELETE FROM workflow_items WHERE item_id = ?')->execute([$itemId]);
        $pdo->prepare(
            'UPDATE items SET handle = ?, status = "archived", in_archive = 1, discoverable = 1, archived_at = COALESCE(archived_at, NOW()), last_modified = NOW() WHERE id = ?'
        )->execute([$handle, $itemId]);

        $nowIso = date('Y-m-d\TH:i:s\Z');
        $handleUri = full_url('/handle/' . $handle);
        $meta = MetadataService::groupMetadata(MetadataService::getItemMetadata($itemId));
        $patch = [];
        if (empty($meta['dc.date.accessioned'])) {
            $patch['dc.date.accessioned'] = [$nowIso];
        }
        if (empty($meta['dc.date.available'])) {
            $patch['dc.date.available'] = [$nowIso];
        }
        $patch['dc.identifier.uri'] = [$handleUri];
        MetadataService::setItemMetadata($itemId, $patch, false);

        self::logWorkflow($itemId, $actorId, 'archive', 'archived', $comments ?: 'Publicado con Handle ' . $handle);
        Auth::audit($actorId, 'item_archived', 'item', $itemId, ['handle' => $handle]);
        return $handle;
    }

    public static function getWorkflowById(int $workflowId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT wf.*, i.title, i.authors_cache, i.submitter_id, i.resource_type, col.name AS collection_name
             FROM workflow_items wf
             INNER JOIN items i ON i.id = wf.item_id
             INNER JOIN collections col ON col.id = wf.collection_id
             WHERE wf.id = ? LIMIT 1'
        );
        $stmt->execute([$workflowId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getItemLogs(int $itemId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT wl.*, CONCAT(e.first_name, " ", e.last_name) AS actor_name
             FROM workflow_logs wl
             INNER JOIN epersons e ON e.id = wl.actor_id
             WHERE wl.item_id = ?
             ORDER BY wl.created_at DESC'
        );
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    public static function logWorkflow(int $itemId, int $actorId, string $step, string $action, string $comments): void
    {
        $pdo = Database::connection();
        $pdo->prepare('INSERT INTO workflow_logs (item_id, actor_id, step_name, action, comments) VALUES (?, ?, ?, ?, ?)')
            ->execute([$itemId, $actorId, $step, $action, $comments]);
    }
}
