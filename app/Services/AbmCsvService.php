<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;

/**
 * Universal CSV Import / Export / Template generator for all UNaB Digital ABMs.
 */
final class AbmCsvService
{
    public const ENTITIES = [
        'communities' => 'Comunidades y Subcomunidades',
        'collections' => 'Colecciones',
        'academic_units' => 'Unidades Académicas y Carreras',
        'funders' => 'Organismos Financiadores CRIS',
        'epersons' => 'Usuarios (EPersons)',
        'groups' => 'Grupos DSpace',
        'metadata_fields' => 'Campos de Metadatos',
        'authorities' => 'Autoridades Controladas',
        'items' => 'Ítems y Metadatos Dublin Core',
    ];

    public static function isValidEntity(string $entity): bool
    {
        return isset(self::ENTITIES[$entity]);
    }

    public static function export(string $entity, bool $templateOnly = false): string
    {
        if ($entity === 'items') {
            if ($templateOnly) {
                return self::buildCsv(BatchCsvService::EXPORT_COLUMNS, [[
                    '',
                    '',
                    '123456789/107',
                    'Publication',
                    'open',
                    'Ejemplo de Tesis Importada por CSV',
                    'Apellido, Nombre||Coautor, Ana',
                    'Director, Carlos',
                    '2026-12-01',
                    'Tesis de Grado',
                    'Ciencia de Datos||UNaB',
                    'es',
                    'Universidad Nacional Guillermo Brown',
                    'CC BY-NC-SA 4.0 Internacional',
                    'Resumen de ejemplo para carga masiva mediante CSV.',
                ]]);
            }
            return BatchCsvService::exportCsv(null);
        }

        $pdo = Database::connection();

        switch ($entity) {
            case 'communities':
                $cols = ['id', 'handle', 'parent_handle_or_name', 'name', 'short_description', 'introductory_text', 'copyright_text', 'sort_order'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', '', '', 'Departamento de Prueba CSV', 'Descripción corta', 'Texto introductorio', 'Universidad Nacional Guillermo Brown (UNaB)', '10']]);
                }
                $rows = $pdo->query(
                    'SELECT c.id, c.handle, COALESCE(p.handle, "") AS parent_handle, c.name, c.short_description, c.introductory_text, c.copyright_text, c.sort_order
                     FROM communities c
                     LEFT JOIN communities p ON p.id = c.parent_id
                     ORDER BY c.parent_id IS NOT NULL, c.sort_order ASC, c.id ASC'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'collections':
                $cols = ['id', 'handle', 'community_handle_or_name', 'name', 'short_description', 'introductory_text', 'license_text', 'default_entity_type', 'workflow_enabled', 'default_access'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', '', '123456789/100', 'Nueva Colección por CSV', 'Descripción breve', '', '', 'Publication', '1', 'open']]);
                }
                $rows = $pdo->query(
                    'SELECT col.id, col.handle, com.handle AS com_handle, col.name, col.short_description, col.introductory_text, col.license_text, col.default_entity_type, col.workflow_enabled, col.default_access
                     FROM collections col
                     INNER JOIN communities com ON com.id = col.community_id
                     ORDER BY col.id ASC'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'academic_units':
                $cols = ['id', 'unit_type', 'name', 'code', 'parent_department', 'is_active', 'sort_order'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'Licenciatura / Grado', 'Licenciatura de Ejemplo UNaB', 'LEJ', 'Departamento de Ciencias Básicas y Tecnología', '1', '50']]);
                }
                $rows = $pdo->query(
                    'SELECT id, unit_type, name, COALESCE(code, ""), COALESCE(parent_department, ""), is_active, sort_order
                     FROM academic_units
                     ORDER BY FIELD(unit_type, "Departamento","Licenciatura / Grado","Tecnicatura / Pregrado","Posgrado / Investigación","Área Institucional"), sort_order ASC, id ASC'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'funders':
                $cols = ['id', 'agency_scope', 'name', 'acronym', 'is_active', 'sort_order'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'Nacional', 'Agencia Ejemplo de Ciencia y Técnica', 'AECyT', '1', '40']]);
                }
                $rows = $pdo->query(
                    'SELECT id, agency_scope, name, COALESCE(acronym, ""), is_active, sort_order
                     FROM funding_agencies
                     ORDER BY FIELD(agency_scope, "Institucional UNaB","Nacional","Provincial / Municipal","Internacional / Otro"), sort_order ASC, id ASC'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'epersons':
                $cols = ['id', 'email', 'first_name', 'last_name', 'department', 'orcid', 'phone', 'can_log_in', 'is_admin', 'groups', 'password'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'docente.nuevo@unab.edu.ar', 'Ana', 'Martínez', 'Licenciatura en Ciencias de Datos', '0000-0002-1234-5678', '', '1', '0', 'authenticated||submitters||investigadores_cris', 'ClaveSegura2026!']]);
                }
                $users = $pdo->query(
                    'SELECT e.id, e.email, e.first_name, e.last_name, COALESCE(e.department, ""), COALESCE(e.orcid, ""), COALESCE(e.phone, ""),
                            e.can_log_in, e.is_admin,
                            COALESCE(GROUP_CONCAT(g.slug ORDER BY g.id SEPARATOR "||"), "") AS groups_list,
                            "" AS password_blank
                     FROM epersons e
                     LEFT JOIN eperson_groups eg ON eg.eperson_id = e.id
                     LEFT JOIN `groups` g ON g.id = eg.group_id
                     GROUP BY e.id
                     ORDER BY e.id ASC'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $users);

            case 'groups':
                $cols = ['id', 'slug', 'name', 'description', 'is_system'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'comite_evaluador', 'Comité Evaluador UNaB', 'Grupo personalizado de ejemplo', '0']]);
                }
                $rows = $pdo->query('SELECT id, slug, name, COALESCE(description, ""), is_system FROM `groups` ORDER BY id ASC')->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'metadata_fields':
                $cols = ['id', 'schema', 'element', 'qualifier', 'scope_note'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'dc', 'relation', 'references', 'Referencia bibliográfica relacionada']]);
                }
                $rows = $pdo->query(
                    'SELECT mf.id, ms.short_id, mf.element, COALESCE(mf.qualifier, ""), COALESCE(mf.scope_note, "")
                     FROM metadata_fields mf
                     INNER JOIN metadata_schemas ms ON ms.id = mf.schema_id
                     ORDER BY ms.id, mf.element, mf.qualifier'
                )->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);

            case 'authorities':
                $cols = ['id', 'authority_type', 'canonical_value', 'external_id'];
                if ($templateOnly) {
                    return self::buildCsv($cols, [['', 'author', 'Apellido, Nombre', '0000-0002-0000-0000']]);
                }
                $rows = $pdo->query('SELECT id, authority_type, canonical_value, COALESCE(external_id, "") FROM authorities ORDER BY authority_type, canonical_value')->fetchAll(\PDO::FETCH_NUM);
                return self::buildCsv($cols, $rows);
        }

        throw new \InvalidArgumentException('Entidad CSV desconocida.');
    }

    public static function import(string $entity, string $filePath, int $actorId, int $fallbackCollectionId = 0): array
    {
        if ($entity === 'items') {
            if ($fallbackCollectionId <= 0) {
                $fallbackCollectionId = (int) Database::connection()->query('SELECT id FROM collections ORDER BY id ASC LIMIT 1')->fetchColumn();
            }
            return BatchCsvService::importCsv($filePath, $fallbackCollectionId, $actorId);
        }

        $parsed = self::readCsvRows($filePath);
        if (!$parsed['ok']) {
            return $parsed;
        }

        $rows = $parsed['rows'];
        $pdo = Database::connection();
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $d = $entry['data'];
            try {
                switch ($entity) {
                    case 'communities':
                        $name = trim($d['name'] ?? '');
                        if ($name === '') {
                            $errors[] = "Línea {$line}: falta 'name'.";
                            break;
                        }
                        $parentId = null;
                        $parentRef = trim($d['parent_handle_or_name'] ?? '');
                        if ($parentRef !== '') {
                            $pStmt = $pdo->prepare('SELECT id FROM communities WHERE handle = ? OR name = ? LIMIT 1');
                            $pStmt->execute([$parentRef, $parentRef]);
                            $parentId = $pStmt->fetchColumn() ?: null;
                        }
                        $existingId = self::findIdByIdOrColumn('communities', $d['id'] ?? '', 'handle', $d['handle'] ?? '');
                        $payload = [
                            'parent_id' => $parentId,
                            'name' => $name,
                            'short_description' => $d['short_description'] ?? '',
                            'introductory_text' => $d['introductory_text'] ?? '',
                            'copyright_text' => $d['copyright_text'] ?? 'Universidad Nacional Guillermo Brown (UNaB)',
                            'sort_order' => (int) ($d['sort_order'] ?? 0),
                        ];
                        if ($existingId !== null) {
                            HierarchyService::updateCommunity($existingId, $payload);
                            $updated++;
                        } else {
                            HierarchyService::createCommunity($payload);
                            $created++;
                        }
                        break;

                    case 'collections':
                        $name = trim($d['name'] ?? '');
                        $comRef = trim($d['community_handle_or_name'] ?? '');
                        if ($name === '' || $comRef === '') {
                            $errors[] = "Línea {$line}: faltan 'name' o 'community_handle_or_name'.";
                            break;
                        }
                        $cStmt = $pdo->prepare('SELECT id FROM communities WHERE handle = ? OR name = ? LIMIT 1');
                        $cStmt->execute([$comRef, $comRef]);
                        $comId = $cStmt->fetchColumn();
                        if (!$comId) {
                            $errors[] = "Línea {$line}: comunidad padre '{$comRef}' no encontrada.";
                            break;
                        }
                        $existingId = self::findIdByIdOrColumn('collections', $d['id'] ?? '', 'handle', $d['handle'] ?? '');
                        $payload = [
                            'community_id' => (int) $comId,
                            'name' => $name,
                            'short_description' => $d['short_description'] ?? '',
                            'introductory_text' => $d['introductory_text'] ?? '',
                            'license_text' => $d['license_text'] ?? '',
                            'default_entity_type' => $d['default_entity_type'] ?: 'Publication',
                            'workflow_enabled' => ($d['workflow_enabled'] ?? '1') === '0' ? 0 : 1,
                            'default_access' => $d['default_access'] ?: 'open',
                        ];
                        if ($existingId !== null) {
                            HierarchyService::updateCollection($existingId, $payload);
                            $updated++;
                        } else {
                            HierarchyService::createCollection($payload);
                            $created++;
                        }
                        break;

                    case 'academic_units':
                        $name = trim($d['name'] ?? '');
                        if ($name === '') {
                            $errors[] = "Línea {$line}: falta 'name'.";
                            break;
                        }
                        $existingId = self::findIdByIdOrColumn('academic_units', $d['id'] ?? '', 'name', $name);
                        AcademicUnitService::save([
                            'unit_type' => $d['unit_type'] ?? 'Licenciatura / Grado',
                            'name' => $name,
                            'code' => $d['code'] ?? '',
                            'parent_department' => $d['parent_department'] ?? '',
                            'is_active' => ($d['is_active'] ?? '1') === '0' ? 0 : 1,
                            'sort_order' => (int) ($d['sort_order'] ?? 0),
                        ], $existingId);
                        $existingId !== null ? $updated++ : $created++;
                        break;

                    case 'funders':
                        $name = trim($d['name'] ?? '');
                        if ($name === '') {
                            $errors[] = "Línea {$line}: falta 'name'.";
                            break;
                        }
                        $existingId = self::findIdByIdOrColumn('funding_agencies', $d['id'] ?? '', 'name', $name);
                        FundingAgencyService::save([
                            'agency_scope' => $d['agency_scope'] ?? 'Nacional',
                            'name' => $name,
                            'acronym' => $d['acronym'] ?? '',
                            'is_active' => ($d['is_active'] ?? '1') === '0' ? 0 : 1,
                            'sort_order' => (int) ($d['sort_order'] ?? 0),
                        ], $existingId);
                        $existingId !== null ? $updated++ : $created++;
                        break;

                    case 'epersons':
                        $email = mb_strtolower(trim($d['email'] ?? ''));
                        $first = trim($d['first_name'] ?? '');
                        $last = trim($d['last_name'] ?? '');
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $first === '' || $last === '') {
                            $errors[] = "Línea {$line}: email, first_name o last_name inválido.";
                            break;
                        }
                        $dept = trim($d['department'] ?? '');
                        if ($dept !== '' && !AcademicUnitService::isValidActiveName($dept)) {
                            $errors[] = "Línea {$line}: la unidad '{$dept}' no está activa en Unidades y Carreras (se dejó vacía).";
                            $dept = '';
                        }
                        $existingId = self::findIdByIdOrColumn('epersons', $d['id'] ?? '', 'email', $email);
                        $canLogIn = ($d['can_log_in'] ?? '1') === '0' ? 0 : 1;
                        $isAdmin = ($d['is_admin'] ?? '0') === '1' ? 1 : 0;
                        $pass = (string) ($d['password'] ?? '');

                        if ($existingId !== null) {
                            if ($existingId === $actorId && ($canLogIn === 0 || $isAdmin === 0)) {
                                $canLogIn = 1;
                                $isAdmin = 1;
                            }
                            $pdo->prepare('UPDATE epersons SET email = ?, first_name = ?, last_name = ?, department = ?, orcid = ?, phone = ?, can_log_in = ?, is_admin = ? WHERE id = ?')
                                ->execute([$email, $first, $last, $dept ?: null, ($d['orcid'] ?? '') ?: null, ($d['phone'] ?? '') ?: null, $canLogIn, $isAdmin, $existingId]);
                            if (strlen($pass) >= 8) {
                                $pdo->prepare('UPDATE epersons SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_ARGON2ID), $existingId]);
                            }
                            $uid = $existingId;
                            $updated++;
                        } else {
                            if (strlen($pass) < 8) {
                                $errors[] = "Línea {$line}: usuario nuevo '{$email}' requiere password de al menos 8 caracteres.";
                                break;
                            }
                            $pdo->prepare('INSERT INTO epersons (uuid, email, password_hash, first_name, last_name, department, orcid, phone, can_log_in, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                                ->execute([Security::uuid4(), $email, password_hash($pass, PASSWORD_ARGON2ID), $first, $last, $dept ?: null, ($d['orcid'] ?? '') ?: null, ($d['phone'] ?? '') ?: null, $canLogIn, $isAdmin]);
                            $uid = (int) $pdo->lastInsertId();
                            $created++;
                        }

                        $slugs = array_values(array_filter(array_map('trim', explode('||', (string) ($d['groups'] ?? 'authenticated||submitters')))));
                        if (count($slugs) > 0) {
                            $pdo->prepare('DELETE FROM eperson_groups WHERE eperson_id = ?')->execute([$uid]);
                            $gStmt = $pdo->prepare('SELECT id FROM `groups` WHERE slug = ? LIMIT 1');
                            $egIns = $pdo->prepare('INSERT IGNORE INTO eperson_groups (eperson_id, group_id) VALUES (?, ?)');
                            foreach ($slugs as $sl) {
                                $gStmt->execute([$sl]);
                                $gid = $gStmt->fetchColumn();
                                if ($gid) {
                                    $egIns->execute([$uid, (int) $gid]);
                                }
                            }
                        }
                        break;

                    case 'groups':
                        $slug = preg_replace('/[^a-z0-9_]/', '_', mb_strtolower(trim($d['slug'] ?? ''))) ?? '';
                        $name = trim($d['name'] ?? '');
                        if ($slug === '' || $name === '') {
                            $errors[] = "Línea {$line}: faltan 'slug' o 'name'.";
                            break;
                        }
                        $existingId = self::findIdByIdOrColumn('groups', $d['id'] ?? '', 'slug', $slug);
                        if ($existingId !== null) {
                            $pdo->prepare('UPDATE `groups` SET name = ?, description = ? WHERE id = ?')
                                ->execute([$name, $d['description'] ?? '', $existingId]);
                            $updated++;
                        } else {
                            $pdo->prepare('INSERT INTO `groups` (slug, name, description, is_system) VALUES (?, ?, ?, 0)')
                                ->execute([$slug, $name, $d['description'] ?? '']);
                            $created++;
                        }
                        break;

                    case 'metadata_fields':
                        $schema = trim($d['schema'] ?? 'dc');
                        $element = preg_replace('/[^a-zA-Z0-9_]/', '', trim($d['element'] ?? '')) ?? '';
                        $qualifier = preg_replace('/[^a-zA-Z0-9_]/', '', trim($d['qualifier'] ?? '')) ?? '';
                        if ($element === '') {
                            $errors[] = "Línea {$line}: falta 'element'.";
                            break;
                        }
                        $sStmt = $pdo->prepare('SELECT id FROM metadata_schemas WHERE short_id = ? LIMIT 1');
                        $sStmt->execute([$schema]);
                        $schemaId = $sStmt->fetchColumn();
                        if (!$schemaId) {
                            $errors[] = "Línea {$line}: esquema '{$schema}' inválido (use dc, dspace o cris).";
                            break;
                        }
                        $qualVal = $qualifier !== '' ? $qualifier : null;
                        $chk = $pdo->prepare('SELECT id FROM metadata_fields WHERE schema_id = ? AND element = ? AND (qualifier <=> ?) LIMIT 1');
                        $chk->execute([(int) $schemaId, $element, $qualVal]);
                        $existingId = $chk->fetchColumn() ?: null;
                        if ($existingId !== null) {
                            $pdo->prepare('UPDATE metadata_fields SET scope_note = ? WHERE id = ?')->execute([$d['scope_note'] ?? '', (int) $existingId]);
                            $updated++;
                        } else {
                            $pdo->prepare('INSERT INTO metadata_fields (schema_id, element, qualifier, scope_note) VALUES (?, ?, ?, ?)')
                                ->execute([(int) $schemaId, $element, $qualVal, $d['scope_note'] ?? '']);
                            $created++;
                        }
                        MetadataService::clearFieldCache();
                        break;

                    case 'authorities':
                        $type = in_array($d['authority_type'] ?? '', ['author', 'subject', 'orcid', 'project'], true) ? $d['authority_type'] : 'author';
                        $val = trim($d['canonical_value'] ?? '');
                        $ext = trim($d['external_id'] ?? '') ?: null;
                        if ($val === '') {
                            $errors[] = "Línea {$line}: falta 'canonical_value'.";
                            break;
                        }
                        $existingId = null;
                        if (!empty($d['id']) && ctype_digit($d['id'])) {
                            $chk = $pdo->prepare('SELECT id FROM authorities WHERE id = ? LIMIT 1');
                            $chk->execute([(int) $d['id']]);
                            $existingId = $chk->fetchColumn() ?: null;
                        }
                        if ($existingId === null) {
                            $chk = $pdo->prepare('SELECT id FROM authorities WHERE authority_type = ? AND canonical_value = ? LIMIT 1');
                            $chk->execute([$type, $val]);
                            $existingId = $chk->fetchColumn() ?: null;
                        }
                        if ($existingId !== null) {
                            $pdo->prepare('UPDATE authorities SET authority_type = ?, canonical_value = ?, external_id = ? WHERE id = ?')
                                ->execute([$type, $val, $ext, (int) $existingId]);
                            $updated++;
                        } else {
                            $pdo->prepare('INSERT INTO authorities (authority_type, canonical_value, external_id) VALUES (?, ?, ?)')
                                ->execute([$type, $val, $ext]);
                            $created++;
                        }
                        break;
                }
            } catch (\Throwable $ex) {
                $errors[] = "Línea {$line}: " . $ex->getMessage();
            }
        }

        Auth::audit($actorId, 'abm_csv_import', $entity, null, ['created' => $created, 'updated' => $updated, 'errors' => count($errors)]);
        return ['ok' => true, 'created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    private static function findIdByIdOrColumn(string $table, string $idStr, string $col, string $colVal): ?int
    {
        $pdo = Database::connection();
        if ($idStr !== '' && ctype_digit($idStr)) {
            $stmt = $pdo->prepare("SELECT id FROM `{$table}` WHERE id = ? LIMIT 1");
            $stmt->execute([(int) $idStr]);
            $found = $stmt->fetchColumn();
            if ($found) {
                return (int) $found;
            }
        }
        $colVal = trim($colVal);
        if ($colVal !== '') {
            $stmt = $pdo->prepare("SELECT id FROM `{$table}` WHERE `{$col}` = ? LIMIT 1");
            $stmt->execute([$colVal]);
            $found = $stmt->fetchColumn();
            if ($found) {
                return (int) $found;
            }
        }
        return null;
    }

    private static function buildCsv(array $headers, array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            $safe = array_map(static fn ($v): string => self::escapeFormula((string) ($v ?? '')), $row);
            fputcsv($out, $safe);
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    public static function detectDelimiter(string $firstLine): string
    {
        $commas = substr_count($firstLine, ',');
        $semis = substr_count($firstLine, ';');
        return $semis > $commas ? ';' : ',';
    }

    private static function readCsvRows(string $filePath): array
    {
        $fh = fopen($filePath, 'r');
        if (!$fh) {
            return ['ok' => false, 'error' => 'No se pudo abrir el archivo CSV.'];
        }
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            return ['ok' => false, 'error' => 'El archivo CSV está vacío.'];
        }
        $delim = self::detectDelimiter($firstLine);
        $headers = str_getcsv(trim($firstLine), $delim);
        $headers = array_map(static fn ($h): string => trim((string) $h), $headers);
        if (count($headers) === 0 || $headers[0] === '') {
            fclose($fh);
            return ['ok' => false, 'error' => 'Cabecera CSV inválida.'];
        }

        $rows = [];
        $lineNum = 1;
        while (($cols = fgetcsv($fh, 0, $delim)) !== false) {
            $lineNum++;
            if (count($cols) === 1 && trim((string) $cols[0]) === '') {
                continue;
            }
            $data = [];
            foreach ($headers as $idx => $hName) {
                $data[$hName] = trim((string) ($cols[$idx] ?? ''));
            }
            $rows[] = ['line' => $lineNum, 'data' => $data];
        }
        fclose($fh);
        return ['ok' => true, 'rows' => $rows];
    }

    private static function escapeFormula(string $val): string
    {
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }
}
