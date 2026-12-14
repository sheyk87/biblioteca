<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class AcademicUnitService
{
    public const UNIT_TYPES = [
        'Departamento',
        'Licenciatura / Grado',
        'Tecnicatura / Pregrado',
        'Posgrado / Investigación',
        'Área Institucional',
    ];

    public static function listAll(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT * FROM academic_units
             ORDER BY FIELD(unit_type, "Departamento","Licenciatura / Grado","Tecnicatura / Pregrado","Posgrado / Investigación","Área Institucional"),
                      sort_order ASC, name ASC'
        )->fetchAll();
    }

    public static function listActiveGrouped(): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query(
            'SELECT * FROM academic_units
             WHERE is_active = 1
             ORDER BY FIELD(unit_type, "Departamento","Licenciatura / Grado","Tecnicatura / Pregrado","Posgrado / Investigación","Área Institucional"),
                      sort_order ASC, name ASC'
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['unit_type']][] = $r;
        }
        return $grouped;
    }

    public static function listActiveDepartments(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT * FROM academic_units WHERE is_active = 1 AND unit_type = "Departamento" ORDER BY sort_order ASC, name ASC'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM academic_units WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function isValidActiveName(string $name): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM academic_units WHERE name = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([trim($name)]);
        return (bool) $stmt->fetchColumn();
    }

    public static function save(array $data, ?int $id = null): int
    {
        $pdo = Database::connection();
        $unitType = in_array($data['unit_type'] ?? '', self::UNIT_TYPES, true)
            ? $data['unit_type']
            : 'Licenciatura / Grado';
        $name = mb_substr(trim((string) ($data['name'] ?? '')), 0, 190);
        if ($name === '') {
            throw new \InvalidArgumentException('El nombre de la unidad académica o carrera es obligatorio.');
        }
        $parentDept = trim((string) ($data['parent_department'] ?? '')) ?: null;
        $code = trim((string) ($data['code'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? (int) ((bool) $data['is_active']) : 1;
        $sortOrder = (int) ($data['sort_order'] ?? 0);

        if ($id !== null && $id > 0) {
            $old = self::find($id);
            $stmt = $pdo->prepare(
                'UPDATE academic_units
                 SET unit_type = ?, name = ?, parent_department = ?, code = ?, is_active = ?, sort_order = ?
                 WHERE id = ?'
            );
            $stmt->execute([$unitType, $name, $parentDept, $code, $isActive, $sortOrder, $id]);

            // Keep existing users' department label and CRIS person affiliation synchronized on rename
            if ($old && $old['name'] !== $name) {
                $pdo->prepare('UPDATE epersons SET department = ? WHERE department = ?')->execute([$name, $old['name']]);
                $updMv = $pdo->prepare(
                    'UPDATE metadata_values mv
                     INNER JOIN metadata_fields mf ON mf.id = mv.field_id
                     INNER JOIN metadata_schemas ms ON ms.id = mf.schema_id
                     SET mv.text_value = ?
                     WHERE ms.short_id = "cris" AND mf.element = "person" AND mf.qualifier = "affiliation" AND mv.text_value = ?'
                );
                $updMv->execute([$name, $old['name']]);
            }
            return $id;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO academic_units (unit_type, name, parent_department, code, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$unitType, $name, $parentDept, $code, $isActive, $sortOrder]);
        return (int) $pdo->lastInsertId();
    }

    public static function toggleActive(int $id): void
    {
        Database::connection()->prepare('UPDATE academic_units SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM academic_units WHERE id = ?')->execute([$id]);
    }
}
