<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\View;
use App\Services\BitstreamService;
use App\Services\CrisService;
use App\Services\FundingAgencyService;
use App\Services\HierarchyService;
use App\Services\MetadataService;
use App\Services\SubmissionWorkflowService;

final class SubmissionController
{
    public function selectCollection(array $params): void
    {
        $user = Auth::requireAuth();
        $collections = HierarchyService::getAllCollectionsFlat();
        $allowed = array_filter($collections, static fn ($c): bool => PolicyService::canSubmitToCollection((int) $c['id'], $user));

        View::render('submission/select_collection', [
            'pageTitle' => 'Nuevo Envío — Seleccionar Colección UNaB',
            'collections' => $allowed,
            'preselected' => !empty($_GET['collection_id']) ? (int) $_GET['collection_id'] : null,
        ]);
    }

    public function start(array $params): void
    {
        $user = Auth::requireAuth();
        $collectionId = (int) ($_POST['collection_id'] ?? 0);
        $col = HierarchyService::getCollection($collectionId);
        if (!$col || !PolicyService::canSubmitToCollection($collectionId, $user)) {
            View::flash('error', 'No tiene permisos para depositar en la colección seleccionada.');
            View::redirect('/submit');
        }

        $itemId = SubmissionWorkflowService::createWorkspaceItem(
            $collectionId,
            (int) $user['id'],
            $col['default_entity_type'] ?: 'Publication',
            $col['default_access'] ?: 'open'
        );
        View::redirect('/submit/' . $itemId);
    }

    public function wizard(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $item = $this->loadEditableItem($itemId, $user);

        $collection = HierarchyService::getCollection((int) $item['owning_collection_id']);
        $groupedMeta = MetadataService::groupMetadata(MetadataService::getItemMetadata($itemId));
        $bitstreams = BitstreamService::getItemBitstreams($itemId);
        $wfLogs = SubmissionWorkflowService::getItemLogs($itemId);
        $projects = CrisService::listEntities('Project');
        $researchers = CrisService::listEntities('Person');

        View::render('submission/wizard', [
            'pageTitle' => 'Asistente de Depósito DSpace — UNaB Digital',
            'item' => $item,
            'collection' => $collection,
            'groupedMeta' => $groupedMeta,
            'bitstreams' => $bitstreams,
            'wfLogs' => $wfLogs,
            'projects' => $projects,
            'researchers' => $researchers,
            'fundingAgencies' => FundingAgencyService::listActiveGrouped(),
            'step' => (string) ($_GET['step'] ?? '1'),
        ]);
    }

    public function saveMetadata(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $this->loadEditableItem($itemId, $user);

        $accessLevel = in_array($_POST['access_level'] ?? 'open', ['open', 'embargo', 'campus', 'restricted'], true)
            ? $_POST['access_level']
            : 'open';
        $embargoUntil = trim((string) ($_POST['embargo_until'] ?? ''));
        $embargoReason = trim((string) ($_POST['embargo_reason'] ?? ''));

        $pdo = Database::connection();
        $pdo->prepare('UPDATE items SET access_level = ?, embargo_until = ?, embargo_reason = ? WHERE id = ?')
            ->execute([$accessLevel, $embargoUntil !== '' ? $embargoUntil : null, $embargoReason ?: null, $itemId]);

        $splitLines = static fn (string $raw): array => array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', $raw) ?: [])));

        $sponsorship = trim((string) ($_POST['dc_sponsorship'] ?? ''));
        if ($sponsorship !== '' && !FundingAgencyService::isValidActiveName($sponsorship)) {
            $existingMeta = MetadataService::groupMetadata(MetadataService::getItemMetadata($itemId));
            $legacy = (string) ($existingMeta['dc.description.sponsorship'][0]['text_value'] ?? '');
            if ($sponsorship !== $legacy) {
                View::flash('error', 'Seleccione un organismo financiador válido del catálogo.');
                View::redirect('/submit/' . $itemId . '?step=1');
            }
        }

        $fields = [
            'dc.title' => [trim((string) ($_POST['dc_title'] ?? ''))],
            'dc.title.alternative' => $splitLines((string) ($_POST['dc_title_alternative'] ?? '')),
            'dc.contributor.author' => $splitLines((string) ($_POST['dc_authors'] ?? '')),
            'dc.contributor.advisor' => $splitLines((string) ($_POST['dc_advisors'] ?? '')),
            'dc.date.issued' => [trim((string) ($_POST['dc_date_issued'] ?? date('Y-m-d')))],
            'dc.type' => [trim((string) ($_POST['dc_type'] ?? 'Tesis de Grado'))],
            'dc.language.iso' => [trim((string) ($_POST['dc_language'] ?? 'es'))],
            'dc.subject' => array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['dc_subjects'] ?? ''))))),
            'dc.description.abstract' => [trim((string) ($_POST['dc_abstract'] ?? ''))],
            'dc.publisher' => [trim((string) ($_POST['dc_publisher'] ?? 'Universidad Nacional Guillermo Brown'))],
            'dc.rights' => [trim((string) ($_POST['dc_rights'] ?? 'CC BY-NC-SA 4.0 Internacional'))],
            'dc.identifier.doi' => [trim((string) ($_POST['dc_doi'] ?? ''))],
            'dc.description.sponsorship' => [$sponsorship],
        ];
        MetadataService::setItemMetadata($itemId, $fields, true);

        if (!empty($_POST['cris_project_id'])) {
            CrisService::linkEntities((int) $_POST['cris_project_id'], $itemId, 'isProjectOfPublication');
        }
        if (!empty($_POST['cris_researcher_id'])) {
            CrisService::linkEntities((int) $_POST['cris_researcher_id'], $itemId, 'isAuthorOfPublication');
        }

        View::flash('success', 'Metadatos guardados en el borrador.');
        $nextStep = $_POST['next_step'] ?? '2';
        View::redirect('/submit/' . $itemId . '?step=' . urlencode((string) $nextStep));
    }

    public function uploadBitstream(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $this->loadEditableItem($itemId, $user);

        if (empty($_FILES['file'])) {
            View::flash('error', 'Seleccione un archivo para subir.');
            View::redirect('/submit/' . $itemId . '?step=2');
        }

        $bundle = in_array($_POST['bundle'] ?? 'ORIGINAL', ['ORIGINAL', 'THUMBNAIL', 'TEXT'], true) ? $_POST['bundle'] : 'ORIGINAL';
        $access = in_array($_POST['bs_access_level'] ?? 'inherit', ['inherit', 'open', 'embargo', 'campus', 'restricted'], true)
            ? $_POST['bs_access_level']
            : 'inherit';
        $embargo = trim((string) ($_POST['bs_embargo_until'] ?? ''));

        $res = BitstreamService::storeUploadedFile(
            $itemId,
            $_FILES['file'],
            $bundle,
            (string) ($_POST['description'] ?? ''),
            $access,
            $embargo !== '' ? $embargo : null
        );

        View::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Archivo subido y verificado con SHA-256.' : $res['error']);
        View::redirect('/submit/' . $itemId . '?step=2');
    }

    public function deleteBitstream(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $this->loadEditableItem($itemId, $user);
        $bsId = (int) ($_POST['bitstream_id'] ?? 0);

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT b.* FROM bitstreams b INNER JOIN bundles bu ON bu.id = b.bundle_id WHERE b.id = ? AND bu.item_id = ? LIMIT 1'
        );
        $stmt->execute([$bsId, $itemId]);
        $bs = $stmt->fetch();
        if ($bs) {
            $path = BitstreamService::assetPath($bs['storage_key']);
            if (is_file($path)) {
                @unlink($path);
            }
            $pdo->prepare('DELETE FROM bitstreams WHERE id = ?')->execute([$bsId]);
            View::flash('info', 'Archivo eliminado del borrador.');
        }
        View::redirect('/submit/' . $itemId . '?step=2');
    }

    public function deposit(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $item = $this->loadEditableItem($itemId, $user);

        if (empty($_POST['accept_license'])) {
            View::flash('error', 'Debe aceptar la Licencia de Distribución UNaB Digital antes de depositar.');
            View::redirect('/submit/' . $itemId . '?step=3');
        }

        $col = HierarchyService::getCollection((int) $item['owning_collection_id']);
        $res = SubmissionWorkflowService::deposit($itemId, $user, (string) ($col['license_text'] ?? 'Licencia UNaB'));
        if (!$res['ok']) {
            View::flash('error', $res['error']);
            View::redirect('/submit/' . $itemId . '?step=4');
        }

        View::flash('success', $res['message']);
        if (!empty($res['archived']) && !empty($res['handle'])) {
            View::redirect('/handle/' . $res['handle']);
        }
        View::redirect('/mydspace');
    }

    public function deleteWorkspace(array $params): void
    {
        $user = Auth::requireAuth();
        $itemId = (int) ($params['id'] ?? 0);
        $item = $this->loadEditableItem($itemId, $user);
        if ($item['status'] !== 'workspace' && !PolicyService::isAdmin($user)) {
            View::flash('error', 'Solo se pueden eliminar borradores en workspace.');
            View::redirect('/mydspace');
        }

        foreach (BitstreamService::getItemBitstreams($itemId) as $bs) {
            $p = BitstreamService::assetPath($bs['storage_key']);
            if (is_file($p)) {
                @unlink($p);
            }
        }
        Database::connection()->prepare('DELETE FROM items WHERE id = ?')->execute([$itemId]);
        View::flash('info', 'Borrador eliminado.');
        View::redirect('/mydspace');
    }

    private function loadEditableItem(int $itemId, array $user): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item || !PolicyService::canEditItem($item, $user)) {
            http_response_code(403);
            View::flash('error', 'No tiene permisos para editar este borrador.');
            View::redirect('/mydspace');
        }
        return $item;
    }
}
