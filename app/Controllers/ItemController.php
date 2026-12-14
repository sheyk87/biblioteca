<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\View;
use App\Services\BitstreamService;
use App\Services\CrisService;
use App\Services\HierarchyService;
use App\Services\MetadataService;
use App\Services\StatisticsService;
use App\Services\SubmissionWorkflowService;

final class ItemController
{
    public function byHandle(array $params): void
    {
        $handle = ($params['prefix'] ?? '') . '/' . ($params['suffix'] ?? '');
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM items WHERE handle = ? LIMIT 1');
        $stmt->execute([$handle]);
        $itemId = $stmt->fetchColumn();
        if (!$itemId) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Handle no encontrado — UNaB Digital']);
            return;
        }
        $this->renderItem((int) $itemId);
    }

    public function show(array $params): void
    {
        $this->renderItem((int) ($params['id'] ?? 0));
    }

    private function renderItem(int $itemId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT i.*, col.name AS collection_name, col.handle AS collection_handle,
                    com.id AS community_id, com.name AS community_name
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             INNER JOIN communities com ON com.id = col.community_id
             WHERE i.id = ? LIMIT 1'
        );
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();

        if (!$item) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Ítem no encontrado — UNaB Digital']);
            return;
        }

        $user = Auth::user();
        if ($item['status'] === 'withdrawn' && !PolicyService::isAdmin($user)) {
            http_response_code(410);
            View::render('items/withdrawn', ['pageTitle' => 'Ítem retirado — UNaB Digital', 'item' => $item]);
            return;
        }

        if (!PolicyService::canReadItem($item, $user)) {
            http_response_code(403);
            View::flash('error', 'Este registro aún se encuentra en revisión o no tiene permisos para visualizarlo.');
            View::redirect('/');
        }

        $metadataRows = MetadataService::getItemMetadata($itemId);
        $groupedMeta = MetadataService::groupMetadata($metadataRows);
        $bitstreams = BitstreamService::getItemBitstreams($itemId);
        foreach ($bitstreams as &$bs) {
            $bs['policy'] = PolicyService::canReadBitstream($bs, $item, $user);
        }
        unset($bs);

        $breadcrumbs = HierarchyService::getCommunityBreadcrumbs((int) $item['community_id']);
        $related = CrisService::getRelatedItems($itemId);
        $wfLogs = SubmissionWorkflowService::getItemLogs($itemId);

        $mappedColsStmt = $pdo->prepare(
            'SELECT c.id, c.name FROM item_collections ic INNER JOIN collections c ON c.id = ic.collection_id WHERE ic.item_id = ?'
        );
        $mappedColsStmt->execute([$itemId]);
        $mappedCollections = $mappedColsStmt->fetchAll();

        $citations = [
            'apa' => MetadataService::formatCitation($item, $groupedMeta, 'apa'),
            'ieee' => MetadataService::formatCitation($item, $groupedMeta, 'ieee'),
            'mla' => MetadataService::formatCitation($item, $groupedMeta, 'mla'),
            'bibtex' => MetadataService::formatCitation($item, $groupedMeta, 'bibtex'),
        ];

        StatisticsService::recordEvent('item_view', $item, null, $user ? (int) $user['id'] : null);

        $fullView = (($_GET['view'] ?? '') === 'full');
        View::render('items/show', [
            'pageTitle' => $item['title'] . ' — UNaB Digital',
            'item' => $item,
            'metadataRows' => $metadataRows,
            'groupedMeta' => $groupedMeta,
            'bitstreams' => $bitstreams,
            'breadcrumbs' => $breadcrumbs,
            'related' => $related,
            'wfLogs' => $wfLogs,
            'mappedCollections' => $mappedCollections,
            'citations' => $citations,
            'fullView' => $fullView,
        ]);
    }

    public function downloadCitation(array $params): void
    {
        $itemId = (int) ($params['id'] ?? 0);
        $format = strtolower((string) ($params['format'] ?? 'bibtex'));
        if (!in_array($format, ['bibtex', 'ris'], true)) {
            http_response_code(400);
            exit('Formato de cita no soportado.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item || !PolicyService::canReadItem($item, Auth::user())) {
            http_response_code(404);
            exit('Ítem no encontrado.');
        }

        $grouped = MetadataService::groupMetadata(MetadataService::getItemMetadata($itemId));
        $content = MetadataService::formatCitation($item, $grouped, $format);
        $ext = $format === 'bibtex' ? 'bib' : 'ris';

        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="unab_item_' . $itemId . '.' . $ext . '"');
        echo $content;
        exit;
    }
}
