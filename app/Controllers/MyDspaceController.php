<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\View;
use App\Services\AcademicUnitService;
use App\Services\FundingAgencyService;
use App\Services\MetadataService;
use App\Services\SubmissionWorkflowService;

final class MyDspaceController
{
    public function index(array $params): void
    {
        $user = Auth::requireAuth();
        $pdo = Database::connection();
        $uid = (int) $user['id'];

        $workspaceStmt = $pdo->prepare(
            'SELECT i.*, col.name AS collection_name FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             WHERE i.submitter_id = ? AND i.status = "workspace"
             ORDER BY i.last_modified DESC'
        );
        $workspaceStmt->execute([$uid]);
        $workspaceItems = $workspaceStmt->fetchAll();

        $inProgressStmt = $pdo->prepare(
            'SELECT i.*, col.name AS collection_name, wf.current_step
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             LEFT JOIN workflow_items wf ON wf.item_id = i.id
             WHERE i.submitter_id = ? AND i.status LIKE "workflow_%"
             ORDER BY i.last_modified DESC'
        );
        $inProgressStmt->execute([$uid]);
        $inProgressItems = $inProgressStmt->fetchAll();

        // Fetch workflow logs for user's draft & in-progress items
        $itemLogs = [];
        $trackIds = array_merge(array_column($workspaceItems, 'id'), array_column($inProgressItems, 'id'));
        if (count($trackIds) > 0) {
            $ph = implode(',', array_fill(0, count($trackIds), '?'));
            $lStmt = $pdo->prepare(
                "SELECT wl.*, CONCAT(e.first_name, ' ', e.last_name) AS actor_name
                 FROM workflow_logs wl
                 INNER JOIN epersons e ON e.id = wl.actor_id
                 WHERE wl.item_id IN ({$ph})
                 ORDER BY wl.created_at DESC"
            );
            $lStmt->execute(array_map('intval', $trackIds));
            foreach ($lStmt->fetchAll() as $lr) {
                $itemLogs[(int) $lr['item_id']][] = $lr;
            }
        }

        $archivedStmt = $pdo->prepare(
            'SELECT i.*, col.name AS collection_name FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             WHERE i.submitter_id = ? AND i.in_archive = 1
             ORDER BY i.archived_at DESC LIMIT 30'
        );
        $archivedStmt->execute([$uid]);
        $archivedItems = $archivedStmt->fetchAll();

        $poolTasks = [];
        $myTasks = [];
        if (PolicyService::hasAnyRole($user, ['reviewers', 'metadata_editors'])) {
            $allWf = $pdo->query(
                'SELECT wf.*, i.title, i.authors_cache, i.subjects_cache, i.issued_date, i.resource_type, i.abstract_cache,
                        i.access_level, i.embargo_until, col.name AS collection_name,
                        CONCAT(sub.first_name, " ", sub.last_name) AS submitter_name
                 FROM workflow_items wf
                 INNER JOIN items i ON i.id = wf.item_id
                 INNER JOIN collections col ON col.id = wf.collection_id
                 INNER JOIN epersons sub ON sub.id = i.submitter_id
                 ORDER BY wf.updated_at ASC'
            )->fetchAll();

            foreach ($allWf as $task) {
                if (!PolicyService::canActOnWorkflowStep($task, $user)) {
                    continue;
                }
                if ($task['owner_id'] === null) {
                    $poolTasks[] = $task;
                } elseif ((int) $task['owner_id'] === $uid || PolicyService::isAdmin($user)) {
                    $myTasks[] = $task;
                }
            }
        }

        $crSql = 'SELECT cr.*, i.title AS item_title, i.handle, b.name AS bitstream_name
                  FROM copy_requests cr
                  INNER JOIN items i ON i.id = cr.item_id
                  LEFT JOIN bitstreams b ON b.id = cr.bitstream_id';
        $crParams = [];
        if (!PolicyService::isAdmin($user)) {
            $crSql .= ' WHERE i.submitter_id = ?';
            $crParams[] = $uid;
        }
        $crSql .= ' ORDER BY cr.status = "pending" DESC, cr.created_at DESC';
        $crStmt = $pdo->prepare($crSql);
        $crStmt->execute($crParams);
        $copyRequests = $crStmt->fetchAll();

        // Check existing CRIS Person profile if researcher
        $myCrisEntities = [];
        if (PolicyService::isCrisResearcher($user)) {
            $cStmt = $pdo->prepare('SELECT * FROM items WHERE submitter_id = ? AND entity_type IN ("Person","Project") ORDER BY entity_type, id DESC');
            $cStmt->execute([$uid]);
            $myCrisEntities = $cStmt->fetchAll();
        }

        View::render('mydspace/index', [
            'pageTitle' => 'Mi DSpace — Panel Personal y Flujo Editorial',
            'workspaceItems' => $workspaceItems,
            'inProgressItems' => $inProgressItems,
            'itemLogs' => $itemLogs,
            'archivedItems' => $archivedItems,
            'poolTasks' => $poolTasks,
            'myTasks' => $myTasks,
            'copyRequests' => $copyRequests,
            'myCrisEntities' => $myCrisEntities,
            'academicUnits' => AcademicUnitService::listActiveGrouped(),
            'fundingAgencies' => FundingAgencyService::listActiveGrouped(),
        ]);
    }

    public function createOrUpdateCrisEntity(array $params): void
    {
        $user = Auth::requireAuth();
        if (!PolicyService::isCrisResearcher($user)) {
            http_response_code(403);
            exit('Solo los Docentes Investigadores CRIS pueden crear entidades CRIS desde Mi DSpace.');
        }

        $kind = ($_POST['cris_kind'] ?? 'Person') === 'Project' ? 'Project' : 'Person';
        $title = trim((string) ($_POST['title'] ?? ''));
        $abstract = trim((string) ($_POST['abstract'] ?? ''));
        if ($title === '') {
            View::flash('error', 'El título o nombre de la entidad CRIS es obligatorio.');
            View::redirect('/mydspace');
        }

        if ($kind === 'Person') {
            $affiliation = trim((string) ($_POST['affiliation'] ?? ''));
            if ($affiliation === '' || !AcademicUnitService::isValidActiveName($affiliation)) {
                View::flash('error', 'Seleccione una Unidad / Afiliación válida del catálogo oficial UNaB.');
                View::redirect('/mydspace');
            }
        } else {
            $funder = trim((string) ($_POST['project_funder'] ?? ''));
            $projStatus = trim((string) ($_POST['project_status'] ?? 'En ejecución'));
            if ($funder === '' || !FundingAgencyService::isValidActiveName($funder)) {
                View::flash('error', 'Seleccione un Organismo Financiador válido del catálogo oficial.');
                View::redirect('/mydspace');
            }
            $allowedStatuses = ['En ejecución', 'Aprobado / Por iniciar', 'Finalizado', 'En evaluación'];
            if (!in_array($projStatus, $allowedStatuses, true)) {
                $projStatus = 'En ejecución';
            }
        }

        $pdo = Database::connection();
        $colStmt = $pdo->prepare('SELECT id FROM collections WHERE default_entity_type = ? LIMIT 1');
        $colStmt->execute([$kind]);
        $colId = (int) ($colStmt->fetchColumn() ?: 1);

        $itemId = SubmissionWorkflowService::createWorkspaceItem($colId, (int) $user['id'], $kind, 'open');
        $meta = [
            'dc.title' => [$title],
            'dc.contributor.author' => [trim((string) ($_POST['authors'] ?? ($user['last_name'] . ', ' . $user['first_name'])))],
            'dc.date.issued' => [date('Y-m-d')],
            'dc.type' => [$kind === 'Person' ? 'Perfil de Investigador' : 'Proyecto de Investigación'],
            'dc.subject' => array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['subjects'] ?? 'Investigación UNaB'))))),
            'dc.description.abstract' => [$abstract ?: 'Entidad CRIS registrada por el investigador en UNaB Digital.'],
            'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
            'dspace.entity.type' => [$kind],
        ];
        if ($kind === 'Person') {
            $meta['dc.identifier.orcid'] = [trim((string) ($_POST['orcid'] ?? ($user['orcid'] ?? '')))];
            $meta['cris.person.affiliation'] = [$affiliation];
            $meta['cris.person.specialty'] = [trim((string) ($_POST['specialty'] ?? ''))];
        } else {
            $meta['cris.project.code'] = [trim((string) ($_POST['project_code'] ?? 'UNAB-CYT-' . date('Y')))];
            $meta['cris.project.funder'] = [$funder];
            $meta['cris.project.status'] = [$projStatus];
        }
        MetadataService::setItemMetadata($itemId, $meta, true);
        $handle = SubmissionWorkflowService::archiveItem($itemId, (int) $user['id'], 'Entidad CRIS publicada desde Mi DSpace.');

        View::flash('success', "Entidad CRIS ({$kind}) publicada en el directorio con Handle {$handle}.");
        View::redirect('/handle/' . $handle);
    }

    public function claim(array $params): void
    {
        $user = Auth::requireAuth();
        $res = SubmissionWorkflowService::claimTask((int) ($params['id'] ?? 0), $user);
        View::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Tarea reclamada en su bandeja de revisión.' : $res['error']);
        View::redirect('/mydspace');
    }

    public function release(array $params): void
    {
        $user = Auth::requireAuth();
        SubmissionWorkflowService::releaseTask((int) ($params['id'] ?? 0), $user);
        View::flash('info', 'Tarea devuelta al pool compartido.');
        View::redirect('/mydspace');
    }

    public function approve(array $params): void
    {
        $user = Auth::requireAuth();
        $comments = trim((string) ($_POST['comments'] ?? ''));
        $res = SubmissionWorkflowService::approveStep((int) ($params['id'] ?? 0), $user, $comments);
        if (!$res['ok']) {
            View::flash('error', $res['error']);
        } elseif (!empty($res['archived'])) {
            View::flash('success', 'Ítem aprobado y publicado en el repositorio con Handle ' . $res['handle']);
        } else {
            View::flash('success', 'Paso aprobado. El envío avanzó a la siguiente etapa del flujo editorial.');
        }
        View::redirect('/mydspace');
    }

    public function returnToAuthor(array $params): void
    {
        $user = Auth::requireAuth();
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $res = SubmissionWorkflowService::returnToAuthor((int) ($params['id'] ?? 0), $user, $reason);
        View::flash($res['ok'] ? 'info' : 'error', $res['ok'] ? 'Envío devuelto al borrador del autor con las observaciones.' : $res['error']);
        View::redirect('/mydspace');
    }

    public function editMetadata(array $params): void
    {
        $user = Auth::requireAuth();
        $wf = SubmissionWorkflowService::getWorkflowById((int) ($params['id'] ?? 0));
        if (!$wf || !PolicyService::canActOnWorkflowStep($wf, $user)) {
            http_response_code(403);
            exit('Sin permisos para editar este envío.');
        }

        $itemId = (int) $wf['item_id'];
        if (isset($_POST['access_level']) && in_array($_POST['access_level'], ['open', 'embargo', 'campus', 'restricted'], true)) {
            $embargo = trim((string) ($_POST['embargo_until'] ?? '')) ?: null;
            Database::connection()->prepare('UPDATE items SET access_level = ?, embargo_until = ? WHERE id = ?')
                ->execute([$_POST['access_level'], $embargo, $itemId]);
        }

        $patch = [];
        if (isset($_POST['dc_title'])) {
            $patch['dc.title'] = [trim((string) $_POST['dc_title'])];
        }
        if (isset($_POST['dc_authors'])) {
            $patch['dc.contributor.author'] = array_values(array_filter(array_map('trim', explode(';', (string) $_POST['dc_authors']))));
        }
        if (isset($_POST['dc_subjects'])) {
            $patch['dc.subject'] = array_values(array_filter(array_map('trim', explode(';', (string) $_POST['dc_subjects']))));
        }
        if (isset($_POST['dc_date_issued'])) {
            $patch['dc.date.issued'] = [trim((string) $_POST['dc_date_issued'])];
        }
        if (isset($_POST['dc_type'])) {
            $patch['dc.type'] = [trim((string) $_POST['dc_type'])];
        }
        if (isset($_POST['dc_abstract'])) {
            $patch['dc.description.abstract'] = [trim((string) $_POST['dc_abstract'])];
        }
        MetadataService::setItemMetadata($itemId, $patch, false);
        View::flash('success', 'Metadatos y políticas curados durante la revisión editorial.');
        View::redirect('/mydspace');
    }
}
