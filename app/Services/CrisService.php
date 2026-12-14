<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class CrisService
{
    public static function listEntities(string $entityType): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT i.*, col.name AS collection_name,
                    (SELECT COUNT(*) FROM entity_relationships er WHERE er.left_item_id = i.id OR er.right_item_id = i.id) AS linked_count
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             WHERE i.in_archive = 1 AND i.discoverable = 1 AND i.entity_type = ?
             ORDER BY i.title ASC'
        );
        $stmt->execute([$entityType]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $meta = MetadataService::groupMetadata(MetadataService::getItemMetadata((int) $r['id']));
            $r['orcid'] = $meta['dc.identifier.orcid'][0]['text_value'] ?? '';
            $r['affiliation'] = $meta['cris.person.affiliation'][0]['text_value'] ?? '';
            $r['specialty'] = $meta['cris.person.specialty'][0]['text_value'] ?? '';
            $r['project_code'] = $meta['cris.project.code'][0]['text_value'] ?? '';
            $r['project_funder'] = $meta['cris.project.funder'][0]['text_value'] ?? '';
            $r['project_status'] = $meta['cris.project.status'][0]['text_value'] ?? '';
        }
        return $rows;
    }

    public static function getRelatedItems(int $itemId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT er.relation_type,
                    CASE WHEN er.left_item_id = ? THEN "outbound" ELSE "inbound" END AS direction,
                    other.id, other.handle, other.title, other.entity_type, other.issued_year, other.resource_type, other.authors_cache
             FROM entity_relationships er
             INNER JOIN items other ON other.id = IF(er.left_item_id = ?, er.right_item_id, er.left_item_id)
             WHERE (er.left_item_id = ? OR er.right_item_id = ?) AND other.in_archive = 1
             ORDER BY other.entity_type, other.issued_year DESC, other.title ASC'
        );
        $stmt->execute([$itemId, $itemId, $itemId, $itemId]);
        return $stmt->fetchAll();
    }

    public static function linkEntities(int $leftId, int $rightId, string $relationType): void
    {
        if ($leftId === $rightId) {
            return;
        }
        $pdo = Database::connection();
        $pdo->prepare('INSERT IGNORE INTO entity_relationships (left_item_id, right_item_id, relation_type) VALUES (?, ?, ?)')
            ->execute([$leftId, $rightId, $relationType]);
    }
}
