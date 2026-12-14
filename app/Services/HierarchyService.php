<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;

final class HierarchyService
{
    public static function nextHandle(): string
    {
        $pdo = Database::connection();
        $prefix = (string) app_config('handle_prefix');
        $pdo->beginTransaction();
        try {
            $seq = $pdo->query('SELECT next_val FROM handle_sequences WHERE id = 1 FOR UPDATE')->fetchColumn();
            if ($seq === false) {
                $seq = 100;
                $pdo->prepare('INSERT INTO handle_sequences (id, next_val) VALUES (1, ?)')->execute([$seq + 1]);
            } else {
                $seq = (int) $seq;
                $pdo->prepare('UPDATE handle_sequences SET next_val = ? WHERE id = 1')->execute([$seq + 1]);
            }
            $pdo->commit();
            return $prefix . '/' . $seq;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function getFullTree(): array
    {
        $pdo = Database::connection();
        $communities = $pdo->query('SELECT * FROM communities ORDER BY sort_order ASC, name ASC')->fetchAll();
        $collections = $pdo->query(
            'SELECT c.*, COUNT(DISTINCT i.id) AS item_count
             FROM collections c
             LEFT JOIN item_collections ic ON ic.collection_id = c.id
             LEFT JOIN items i ON (i.id = ic.item_id OR i.owning_collection_id = c.id) AND i.in_archive = 1 AND i.discoverable = 1
             GROUP BY c.id
             ORDER BY c.name ASC'
        )->fetchAll();

        $colByComm = [];
        foreach ($collections as $col) {
            $colByComm[(int) $col['community_id']][] = $col;
        }

        $nodes = [];
        foreach ($communities as $comm) {
            $id = (int) $comm['id'];
            $comm['collections'] = $colByComm[$id] ?? [];
            $comm['children'] = [];
            $comm['total_items'] = array_sum(array_map('intval', array_column($comm['collections'], 'item_count')));
            $nodes[$id] = $comm;
        }

        $roots = [];
        foreach ($nodes as $id => &$node) {
            if ($node['parent_id'] !== null && isset($nodes[(int) $node['parent_id']])) {
                $nodes[(int) $node['parent_id']]['children'][] = &$node;
            } else {
                $roots[] = &$node;
            }
        }
        unset($node);

        $rollup = static function (array &$comm) use (&$rollup): int {
            $sum = array_sum(array_map('intval', array_column($comm['collections'], 'item_count')));
            foreach ($comm['children'] as &$child) {
                $sum += $rollup($child);
            }
            $comm['total_items'] = $sum;
            return $sum;
        };
        foreach ($roots as &$r) {
            $rollup($r);
        }
        unset($r);

        return $roots;
    }

    public static function getCommunity(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM communities WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $comm = $stmt->fetch();
        return $comm ?: null;
    }

    public static function getSubcommunities(int $parentId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM communities WHERE parent_id = ? ORDER BY sort_order ASC, name ASC');
        $stmt->execute([$parentId]);
        return $stmt->fetchAll();
    }

    public static function getCommunityCollections(int $communityId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT c.*, COUNT(DISTINCT i.id) AS item_count
             FROM collections c
             LEFT JOIN items i ON i.owning_collection_id = c.id AND i.in_archive = 1 AND i.discoverable = 1
             WHERE c.community_id = ?
             GROUP BY c.id
             ORDER BY c.name ASC'
        );
        $stmt->execute([$communityId]);
        return $stmt->fetchAll();
    }

    public static function getCollection(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT col.*, com.name AS community_name, com.id AS community_id
             FROM collections col
             INNER JOIN communities com ON com.id = col.community_id
             WHERE col.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $col = $stmt->fetch();
        return $col ?: null;
    }

    public static function getAllCollectionsFlat(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT col.*, com.name AS community_name
             FROM collections col
             INNER JOIN communities com ON com.id = col.community_id
             ORDER BY com.sort_order ASC, com.name ASC, col.name ASC'
        )->fetchAll();
    }

    public static function getAllCommunitiesFlat(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM communities ORDER BY parent_id IS NOT NULL, sort_order ASC, name ASC')->fetchAll();
    }

    public static function getCommunityBreadcrumbs(int $communityId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'WITH RECURSIVE anc AS (
                SELECT id, parent_id, name, handle, 0 AS depth FROM communities WHERE id = ?
                UNION ALL
                SELECT c.id, c.parent_id, c.name, c.handle, anc.depth + 1
                FROM communities c INNER JOIN anc ON c.id = anc.parent_id
             )
             SELECT id, name, handle FROM anc ORDER BY depth DESC'
        );
        $stmt->execute([$communityId]);
        return $stmt->fetchAll();
    }

    public static function getDescendantCommunityIds(int $communityId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'WITH RECURSIVE tree AS (
                SELECT id FROM communities WHERE id = ?
                UNION ALL
                SELECT c.id FROM communities c INNER JOIN tree t ON c.parent_id = t.id
             )
             SELECT id FROM tree'
        );
        $stmt->execute([$communityId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function createCommunity(array $data): int
    {
        $pdo = Database::connection();
        $handle = self::nextHandle();
        $stmt = $pdo->prepare(
            'INSERT INTO communities (uuid, handle, parent_id, name, short_description, introductory_text, copyright_text, logo_svg, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            Security::uuid4(),
            $handle,
            !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            trim($data['name']),
            trim($data['short_description'] ?? ''),
            trim($data['introductory_text'] ?? ''),
            trim($data['copyright_text'] ?? 'Universidad Nacional Guillermo Brown (UNaB)'),
            $data['logo_svg'] ?? 'building',
            (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function createCollection(array $data): int
    {
        $pdo = Database::connection();
        $handle = self::nextHandle();
        $stmt = $pdo->prepare(
            'INSERT INTO collections (uuid, handle, community_id, name, short_description, introductory_text, license_text, default_entity_type, workflow_enabled, default_access)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $defaultLicense = "Licencia de Distribución No Exclusiva — UNaB Digital:\nAl depositar este documento en el Repositorio Institucional de la Universidad Nacional Guillermo Brown (UNaB), el/la autor/a otorga a la UNaB el derecho no exclusivo, gratuito y perpetuo de preservar, reproducir y comunicar públicamente la obra a través de medios electrónicos, manteniendo intactos los derechos morales de autoría.";
        $stmt->execute([
            Security::uuid4(),
            $handle,
            (int) $data['community_id'],
            trim($data['name']),
            trim($data['short_description'] ?? ''),
            trim($data['introductory_text'] ?? ''),
            trim($data['license_text'] ?? '') ?: $defaultLicense,
            $data['default_entity_type'] ?? 'Publication',
            isset($data['workflow_enabled']) ? (int) $data['workflow_enabled'] : 1,
            $data['default_access'] ?? 'open',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function updateCommunity(int $id, array $data): void
    {
        $parentId = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($parentId !== null) {
            $descendants = self::getDescendantCommunityIds($id);
            if (in_array($parentId, $descendants, true)) {
                throw new \InvalidArgumentException('No puede asignar una subcomunidad descendiente o la misma comunidad como padre.');
            }
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE communities
             SET parent_id = ?, name = ?, short_description = ?, introductory_text = ?, copyright_text = ?, news_text = ?, sort_order = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $parentId,
            trim((string) $data['name']),
            trim((string) ($data['short_description'] ?? '')),
            trim((string) ($data['introductory_text'] ?? '')),
            trim((string) ($data['copyright_text'] ?? 'Universidad Nacional Guillermo Brown (UNaB)')),
            trim((string) ($data['news_text'] ?? '')),
            (int) ($data['sort_order'] ?? 0),
            $id,
        ]);
    }

    public static function updateCollection(int $id, array $data): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE collections
             SET community_id = ?, name = ?, short_description = ?, introductory_text = ?, license_text = ?,
                 default_entity_type = ?, workflow_enabled = ?, default_access = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['community_id'],
            trim((string) $data['name']),
            trim((string) ($data['short_description'] ?? '')),
            trim((string) ($data['introductory_text'] ?? '')),
            trim((string) ($data['license_text'] ?? '')),
            in_array($data['default_entity_type'] ?? 'Publication', ['Publication', 'Person', 'Project', 'OrgUnit'], true)
                ? $data['default_entity_type']
                : 'Publication',
            isset($data['workflow_enabled']) ? (int) $data['workflow_enabled'] : 1,
            in_array($data['default_access'] ?? 'open', ['open', 'campus', 'embargo', 'restricted'], true)
                ? $data['default_access']
                : 'open',
            $id,
        ]);
    }
}
