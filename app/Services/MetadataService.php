<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class MetadataService
{
    private static ?array $fieldMap = null;

    public static function fieldMap(): array
    {
        if (self::$fieldMap !== null) {
            return self::$fieldMap;
        }
        $pdo = Database::connection();
        $rows = $pdo->query(
            'SELECT mf.id, ms.short_id, mf.element, mf.qualifier, mf.scope_note
             FROM metadata_fields mf
             INNER JOIN metadata_schemas ms ON ms.id = mf.schema_id
             ORDER BY ms.short_id, mf.element, mf.qualifier'
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $key = $r['short_id'] . '.' . $r['element'] . ($r['qualifier'] ? '.' . $r['qualifier'] : '');
            $map[$key] = $r;
        }
        self::$fieldMap = $map;
        return $map;
    }

    public static function clearFieldCache(): void
    {
        self::$fieldMap = null;
    }

    public static function getItemMetadata(int $itemId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT mv.id, mv.field_id, mv.text_value, mv.text_lang, mv.place, mv.authority_id, mv.confidence,
                    ms.short_id, mf.element, mf.qualifier,
                    CONCAT(ms.short_id, ".", mf.element, IF(mf.qualifier IS NULL, "", CONCAT(".", mf.qualifier))) AS field_key,
                    a.external_id AS authority_external_id
             FROM metadata_values mv
             INNER JOIN metadata_fields mf ON mf.id = mv.field_id
             INNER JOIN metadata_schemas ms ON ms.id = mf.schema_id
             LEFT JOIN authorities a ON a.id = mv.authority_id
             WHERE mv.item_id = ?
             ORDER BY field_key ASC, mv.place ASC'
        );
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    public static function groupMetadata(array $rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['field_key']][] = $row;
        }
        return $grouped;
    }

    public static function setItemMetadata(int $itemId, array $fieldsData, bool $replaceAll = true): void
    {
        $pdo = Database::connection();
        $map = self::fieldMap();

        if ($replaceAll) {
            $pdo->prepare('DELETE FROM metadata_values WHERE item_id = ?')->execute([$itemId]);
        }

        $ins = $pdo->prepare(
            'INSERT INTO metadata_values (item_id, field_id, text_value, text_lang, place, authority_id, confidence)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($fieldsData as $fieldKey => $values) {
            if (!isset($map[$fieldKey])) {
                continue;
            }
            $fieldId = (int) $map[$fieldKey]['id'];
            if (!is_array($values)) {
                $values = [$values];
            }
            if (!$replaceAll) {
                $pdo->prepare('DELETE FROM metadata_values WHERE item_id = ? AND field_id = ?')->execute([$itemId, $fieldId]);
            }

            $place = 0;
            foreach ($values as $entry) {
                $text = is_array($entry) ? trim((string) ($entry['value'] ?? '')) : trim((string) $entry);
                if ($text === '') {
                    continue;
                }
                $lang = is_array($entry) ? ($entry['lang'] ?? 'es') : 'es';
                $authorityId = null;
                if ($fieldKey === 'dc.contributor.author' || $fieldKey === 'dc.contributor.advisor') {
                    $authorityId = self::ensureAuthority('author', $text);
                } elseif ($fieldKey === 'dc.subject') {
                    $authorityId = self::ensureAuthority('subject', $text);
                }
                $ins->execute([$itemId, $fieldId, $text, $lang, $place++, $authorityId, $authorityId ? 600 : 0]);
            }
        }

        self::syncItemProjection($itemId);
    }

    public static function ensureAuthority(string $type, string $canonicalValue, ?string $externalId = null): int
    {
        $canonicalValue = trim($canonicalValue);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM authorities WHERE authority_type = ? AND canonical_value = ? LIMIT 1');
        $stmt->execute([$type, $canonicalValue]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $ins = $pdo->prepare('INSERT IGNORE INTO authorities (authority_type, canonical_value, external_id) VALUES (?, ?, ?)');
        $ins->execute([$type, $canonicalValue, $externalId]);
        $stmt->execute([$type, $canonicalValue]);
        return (int) $stmt->fetchColumn();
    }

    public static function syncItemProjection(int $itemId): void
    {
        $pdo = Database::connection();
        $itemStmt = $pdo->prepare('SELECT id, access_level, embargo_until FROM items WHERE id = ? LIMIT 1');
        $itemStmt->execute([$itemId]);
        $item = $itemStmt->fetch();
        if (!$item) {
            return;
        }

        $grouped = self::groupMetadata(self::getItemMetadata($itemId));

        $title = $grouped['dc.title'][0]['text_value'] ?? 'Sin título';
        $authors = array_column($grouped['dc.contributor.author'] ?? [], 'text_value');
        $advisors = array_column($grouped['dc.contributor.advisor'] ?? [], 'text_value');
        $subjects = array_column($grouped['dc.subject'] ?? [], 'text_value');
        $abstract = $grouped['dc.description.abstract'][0]['text_value'] ?? '';
        $issuedDate = $grouped['dc.date.issued'][0]['text_value'] ?? '';
        $issuedYear = null;
        if (preg_match('/(\d{4})/', $issuedDate, $m)) {
            $issuedYear = (int) $m[1];
        }
        $resourceType = $grouped['dc.type'][0]['text_value'] ?? 'Documento';
        $languageCode = $grouped['dc.language.iso'][0]['text_value'] ?? 'es';

        $upd = $pdo->prepare(
            'UPDATE items SET
                title = ?,
                authors_cache = ?,
                advisors_cache = ?,
                subjects_cache = ?,
                abstract_cache = ?,
                issued_date = ?,
                issued_year = ?,
                resource_type = ?,
                language_code = ?,
                last_modified = NOW()
             WHERE id = ?'
        );
        $upd->execute([
            mb_substr($title, 0, 500),
            implode('; ', $authors),
            implode('; ', $advisors),
            implode('; ', $subjects),
            $abstract,
            mb_substr($issuedDate, 0, 32),
            $issuedYear,
            mb_substr($resourceType, 0, 80),
            mb_substr($languageCode, 0, 16),
            $itemId,
        ]);

        // Rebuild materialized facets for fast Discovery sidebar counts
        $pdo->prepare('DELETE FROM item_facets WHERE item_id = ?')->execute([$itemId]);
        $fIns = $pdo->prepare('INSERT INTO item_facets (item_id, facet_type, facet_value) VALUES (?, ?, ?)');

        foreach (array_unique($authors) as $a) {
            $fIns->execute([$itemId, 'author', mb_substr($a, 0, 190)]);
        }
        foreach (array_unique($advisors) as $adv) {
            $fIns->execute([$itemId, 'advisor', mb_substr($adv, 0, 190)]);
        }
        foreach (array_unique($subjects) as $s) {
            $fIns->execute([$itemId, 'subject', mb_substr($s, 0, 190)]);
        }
        if ($resourceType !== '') {
            $fIns->execute([$itemId, 'type', mb_substr($resourceType, 0, 190)]);
        }
        if ($issuedYear !== null) {
            $fIns->execute([$itemId, 'year', (string) $issuedYear]);
        }
        if ($languageCode !== '') {
            $fIns->execute([$itemId, 'language', mb_substr($languageCode, 0, 190)]);
        }

        $effectiveAccess = $item['access_level'];
        if ($effectiveAccess === 'embargo' && !empty($item['embargo_until']) && $item['embargo_until'] <= date('Y-m-d')) {
            $effectiveAccess = 'open';
        }
        $fIns->execute([$itemId, 'access', $effectiveAccess]);
    }

    public static function formatCitation(array $item, array $groupedMeta, string $style): string
    {
        $authors = array_column($groupedMeta['dc.contributor.author'] ?? [], 'text_value');
        $authorStr = count($authors) > 0 ? implode('; ', $authors) : 'Universidad Nacional Guillermo Brown';
        $year = $item['issued_year'] ?: ($item['issued_date'] ?: 's. f.');
        $title = $item['title'] ?? 'Sin título';
        $type = $item['resource_type'] ?? 'Documento';
        $handleUri = !empty($item['handle']) ? full_url('/handle/' . $item['handle']) : full_url('/items/' . $item['id']);

        return match ($style) {
            'apa' => sprintf('%s (%s). %s [%s]. Repositorio Institucional UNaB Digital. %s', $authorStr, $year, $title, $type, $handleUri),
            'ieee' => sprintf('%s, "%s," %s, Universidad Nacional Guillermo Brown, %s. [En línea]. Disponible: %s', $authorStr, $title, $type, $year, $handleUri),
            'mla' => sprintf('%s. "%s." UNaB Digital — Repositorio Institucional UNaB, %s, %s.', $authorStr, $title, $year, $handleUri),
            'bibtex' => sprintf(
                "@misc{unab_%d,\n  author = {%s},\n  title = {{%s}},\n  year = {%s},\n  publisher = {Universidad Nacional Guillermo Brown},\n  howpublished = {\\url{%s}}\n}",
                (int) $item['id'],
                implode(' and ', $authors ?: ['UNaB']),
                $title,
                $year,
                $handleUri
            ),
            'ris' => implode("\r\n", array_filter([
                'TY  - GEN',
                ...array_map(static fn (string $a): string => 'AU  - ' . $a, $authors),
                'TI  - ' . $title,
                'PY  - ' . $year,
                'PB  - Universidad Nacional Guillermo Brown (UNaB)',
                'UR  - ' . $handleUri,
                'ER  - ',
            ])),
            default => '',
        };
    }
}
