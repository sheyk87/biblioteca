<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class FundingAgencyService
{
    public const SCOPES = [
        'Institucional UNaB',
        'Nacional',
        'Provincial / Municipal',
        'Internacional / Otro',
    ];

    public static function listAll(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT * FROM funding_agencies
             ORDER BY FIELD(agency_scope, "Institucional UNaB","Nacional","Provincial / Municipal","Internacional / Otro"),
                      sort_order ASC, name ASC'
        )->fetchAll();
    }

    public static function listActiveGrouped(): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query(
            'SELECT * FROM funding_agencies
             WHERE is_active = 1
             ORDER BY FIELD(agency_scope, "Institucional UNaB","Nacional","Provincial / Municipal","Internacional / Otro"),
                      sort_order ASC, name ASC'
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['agency_scope']][] = $r;
        }
        return $grouped;
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM funding_agencies WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function isValidActiveName(string $name): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM funding_agencies WHERE name = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([trim($name)]);
        return (bool) $stmt->fetchColumn();
    }

    public static function save(array $data, ?int $id = null): int
    {
        $pdo = Database::connection();
        $scope = in_array($data['agency_scope'] ?? '', self::SCOPES, true)
            ? $data['agency_scope']
            : 'Nacional';
        $name = mb_substr(trim((string) ($data['name'] ?? '')), 0, 190);
        if ($name === '') {
            throw new \InvalidArgumentException('El nombre del organismo financiador es obligatorio.');
        }
        $acronym = trim((string) ($data['acronym'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? (int) ((bool) $data['is_active']) : 1;
        $sortOrder = (int) ($data['sort_order'] ?? 0);

        if ($id !== null && $id > 0) {
            $old = self::find($id);
            $stmt = $pdo->prepare(
                'UPDATE funding_agencies
                 SET agency_scope = ?, name = ?, acronym = ?, is_active = ?, sort_order = ?
                 WHERE id = ?'
            );
            $stmt->execute([$scope, $name, $acronym, $isActive, $sortOrder, $id]);

            // Synchronize CRIS project funder and sponsorship metadata values on rename
            if ($old && $old['name'] !== $name) {
                $updMv = $pdo->prepare(
                    'UPDATE metadata_values mv
                     INNER JOIN metadata_fields mf ON mf.id = mv.field_id
                     INNER JOIN metadata_schemas ms ON ms.id = mf.schema_id
                     SET mv.text_value = ?
                     WHERE ((ms.short_id = "cris" AND mf.element = "project" AND mf.qualifier = "funder")
                         OR (ms.short_id = "dc" AND mf.element = "description" AND mf.qualifier = "sponsorship"))
                       AND mv.text_value = ?'
                );
                $updMv->execute([$name, $old['name']]);
            }
            return $id;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO funding_agencies (agency_scope, name, acronym, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$scope, $name, $acronym, $isActive, $sortOrder]);
        return (int) $pdo->lastInsertId();
    }

    public static function toggleActive(int $id): void
    {
        Database::connection()->prepare('UPDATE funding_agencies SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM funding_agencies WHERE id = ?')->execute([$id]);
    }
}
