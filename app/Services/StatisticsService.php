<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;

final class StatisticsService
{
    public static function recordEvent(string $eventType, array $item, ?int $bitstreamId = null, ?int $epersonId = null): void
    {
        if ((int) ($item['in_archive'] ?? 0) !== 1) {
            return;
        }
        $pdo = Database::connection();
        $ipHash = Security::privacyIpHash();
        $itemId = (int) $item['id'];

        $dedup = $pdo->prepare(
            'SELECT id FROM usage_events
             WHERE item_id = ? AND event_type = ? AND ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
             LIMIT 1'
        );
        $dedup->execute([$itemId, $eventType, $ipHash]);
        if ($dedup->fetchColumn()) {
            return;
        }

        $colStmt = $pdo->prepare('SELECT community_id FROM collections WHERE id = ? LIMIT 1');
        $colStmt->execute([(int) $item['owning_collection_id']]);
        $communityId = $colStmt->fetchColumn() ?: null;

        $pdo->prepare(
            'INSERT INTO usage_events (event_type, item_id, bitstream_id, community_id, collection_id, eperson_id, ip_hash, period_ym)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $eventType,
            $itemId,
            $bitstreamId,
            $communityId ? (int) $communityId : null,
            (int) $item['owning_collection_id'],
            $epersonId,
            $ipHash,
            date('Y-m'),
        ]);

        if ($eventType === 'item_view') {
            $pdo->prepare('UPDATE items SET views_count = views_count + 1 WHERE id = ?')->execute([$itemId]);
        } else {
            $pdo->prepare('UPDATE items SET downloads_count = downloads_count + 1 WHERE id = ?')->execute([$itemId]);
            if ($bitstreamId !== null) {
                $pdo->prepare('UPDATE bitstreams SET downloads_count = downloads_count + 1 WHERE id = ?')->execute([$bitstreamId]);
            }
        }
    }

    public static function getRepositoryStats(): array
    {
        $pdo = Database::connection();

        $totals = $pdo->query(
            'SELECT
                COUNT(*) AS total_items,
                SUM(entity_type = "Publication") AS publications,
                SUM(entity_type = "Person") AS researchers,
                SUM(entity_type = "Project") AS projects,
                COALESCE(SUM(views_count), 0) AS total_views,
                COALESCE(SUM(downloads_count), 0) AS total_downloads
             FROM items
             WHERE in_archive = 1 AND discoverable = 1'
        )->fetch();

        $monthly = $pdo->query(
            'SELECT period_ym,
                    SUM(event_type = "item_view") AS views,
                    SUM(event_type = "bitstream_download") AS downloads
             FROM usage_events
             GROUP BY period_ym
             ORDER BY period_ym ASC
             LIMIT 12'
        )->fetchAll();

        $topItems = $pdo->query(
            'SELECT id, handle, title, authors_cache, resource_type, views_count, downloads_count
             FROM items
             WHERE in_archive = 1 AND discoverable = 1
             ORDER BY (views_count + downloads_count * 2) DESC
             LIMIT 10'
        )->fetchAll();

        $byCommunity = $pdo->query(
            'SELECT COALESCE(p.name, c.name) AS unit_name, COUNT(DISTINCT i.id) AS item_count, COALESCE(SUM(i.downloads_count), 0) AS downloads
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             INNER JOIN communities c ON c.id = col.community_id
             LEFT JOIN communities p ON p.id = c.parent_id
             WHERE i.in_archive = 1 AND i.discoverable = 1
             GROUP BY unit_name
             ORDER BY item_count DESC'
        )->fetchAll();

        $byType = $pdo->query(
            'SELECT resource_type, COUNT(*) AS cnt
             FROM items
             WHERE in_archive = 1 AND discoverable = 1
             GROUP BY resource_type
             ORDER BY cnt DESC'
        )->fetchAll();

        return [
            'totals' => $totals ?: [],
            'monthly' => $monthly,
            'top_items' => $topItems,
            'by_community' => $byCommunity,
            'by_type' => $byType,
        ];
    }
}
