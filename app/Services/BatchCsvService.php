<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

final class BatchCsvService
{
    public const EXPORT_COLUMNS = [
        'id',
        'handle',
        'collection',
        'entity_type',
        'access_level',
        'dc.title',
        'dc.contributor.author',
        'dc.contributor.advisor',
        'dc.date.issued',
        'dc.type',
        'dc.subject',
        'dc.language.iso',
        'dc.publisher',
        'dc.rights',
        'dc.description.abstract',
    ];

    public static function exportCsv(?int $collectionId = null): string
    {
        $pdo = Database::connection();
        $sql = 'SELECT i.id, i.handle, col.handle AS collection_handle, i.entity_type, i.access_level
                FROM items i
                INNER JOIN collections col ON col.id = i.owning_collection_id
                WHERE i.in_archive = 1';
        $binds = [];
        if ($collectionId !== null) {
            $sql .= ' AND i.owning_collection_id = ?';
            $binds[] = $collectionId;
        }
        $sql .= ' ORDER BY i.id ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($binds);
        $items = $stmt->fetchAll();

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::EXPORT_COLUMNS);

        foreach ($items as $item) {
            $grouped = MetadataService::groupMetadata(MetadataService::getItemMetadata((int) $item['id']));
            $row = [
                $item['id'],
                $item['handle'],
                $item['collection_handle'],
                $item['entity_type'],
                $item['access_level'],
            ];
            foreach (array_slice(self::EXPORT_COLUMNS, 5) as $field) {
                $vals = array_column($grouped[$field] ?? [], 'text_value');
                $row[] = self::escapeCsvFormula(implode('||', $vals));
            }
            fputcsv($out, $row);
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    public static function importCsv(string $filePath, int $fallbackCollectionId, int $actorId): array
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
            return ['ok' => false, 'error' => 'El archivo CSV está vacío o no contiene cabecera.'];
        }
        $delim = AbmCsvService::detectDelimiter($firstLine);
        $headers = str_getcsv(trim($firstLine), $delim);
        if (!$headers) {
            fclose($fh);
            return ['ok' => false, 'error' => 'El archivo CSV está vacío o no contiene cabecera.'];
        }
        $headers = array_map(static fn ($h): string => trim((string) $h), $headers);

        $pdo = Database::connection();
        $colStmt = $pdo->query('SELECT id, handle FROM collections');
        $colByHandle = [];
        foreach ($colStmt->fetchAll() as $c) {
            $colByHandle[$c['handle']] = (int) $c['id'];
        }

        $created = 0;
        $updated = 0;
        $errors = [];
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

            $title = $data['dc.title'] ?? '';
            if ($title === '') {
                $errors[] = "Línea {$lineNum}: falta dc.title.";
                continue;
            }

            $colId = !empty($data['collection']) && isset($colByHandle[$data['collection']])
                ? $colByHandle[$data['collection']]
                : $fallbackCollectionId;
            $entityType = in_array($data['entity_type'] ?? '', ['Publication', 'Person', 'Project', 'OrgUnit'], true)
                ? $data['entity_type']
                : 'Publication';
            $accessLevel = in_array($data['access_level'] ?? '', ['open', 'campus', 'embargo', 'restricted'], true)
                ? $data['access_level']
                : 'open';

            $existingId = null;
            if (!empty($data['id']) && ctype_digit($data['id'])) {
                $chk = $pdo->prepare('SELECT id FROM items WHERE id = ? LIMIT 1');
                $chk->execute([(int) $data['id']]);
                $existingId = $chk->fetchColumn() ?: null;
            }

            if ($existingId !== null) {
                $itemId = (int) $existingId;
                $pdo->prepare('UPDATE items SET access_level = ?, entity_type = ?, last_modified = NOW() WHERE id = ?')
                    ->execute([$accessLevel, $entityType, $itemId]);
                $updated++;
            } else {
                $itemId = SubmissionWorkflowService::createWorkspaceItem($colId, $actorId, $entityType, $accessLevel);
                $created++;
            }

            $metaPatch = [];
            foreach ($data as $key => $val) {
                if (!str_contains($key, '.') || $val === '') {
                    continue;
                }
                $metaPatch[$key] = array_values(array_filter(array_map('trim', explode('||', $val))));
            }
            if (empty($metaPatch['dc.publisher'])) {
                $metaPatch['dc.publisher'] = ['Universidad Nacional Guillermo Brown'];
            }
            MetadataService::setItemMetadata($itemId, $metaPatch, $existingId === null);

            if ($existingId === null) {
                SubmissionWorkflowService::archiveItem($itemId, $actorId, 'Importación por lotes CSV.');
            }
        }
        fclose($fh);

        Auth::audit($actorId, 'batch_csv_import', 'repository', null, ['created' => $created, 'updated' => $updated]);
        return ['ok' => true, 'created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    private static function escapeCsvFormula(string $val): string
    {
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }
}
