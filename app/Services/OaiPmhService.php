<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * OAI-PMH 2.0 Provider (Identify, ListMetadataFormats, ListSets, ListIdentifiers, ListRecords, GetRecord).
 */
final class OaiPmhService
{
    public static function handleRequest(array $params): string
    {
        $verb = trim((string) ($params['verb'] ?? ''));
        $baseUrl = full_url('/oai');

        $xw = new \XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8');
        $xw->setIndent(true);
        $xw->startElement('OAI-PMH');
        $xw->writeAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/');
        $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xw->writeAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd');

        $xw->writeElement('responseDate', gmdate('Y-m-d\TH:i:s\Z'));
        $xw->startElement('request');
        if ($verb !== '') {
            $xw->writeAttribute('verb', $verb);
        }
        foreach (['identifier', 'metadataPrefix', 'set', 'from', 'until', 'resumptionToken'] as $attr) {
            if (!empty($params[$attr])) {
                $xw->writeAttribute($attr, (string) $params[$attr]);
            }
        }
        $xw->text($baseUrl);
        $xw->endElement();

        switch ($verb) {
            case 'Identify':
                self::writeIdentify($xw, $baseUrl);
                break;
            case 'ListMetadataFormats':
                self::writeMetadataFormats($xw);
                break;
            case 'ListSets':
                self::writeSets($xw);
                break;
            case 'ListIdentifiers':
                self::writeList($xw, $params, false);
                break;
            case 'ListRecords':
                self::writeList($xw, $params, true);
                break;
            case 'GetRecord':
                self::writeGetRecord($xw, $params);
                break;
            default:
                self::writeError($xw, 'badVerb', 'Verbo OAI-PMH no válido o ausente.');
        }

        $xw->endElement();
        $xw->endDocument();
        return $xw->outputMemory();
    }

    private static function writeIdentify(\XMLWriter $xw, string $baseUrl): void
    {
        $xw->startElement('Identify');
        $xw->writeElement('repositoryName', 'UNaB Digital — Repositorio Institucional de la Universidad Nacional Guillermo Brown');
        $xw->writeElement('baseURL', $baseUrl);
        $xw->writeElement('protocolVersion', '2.0');
        $xw->writeElement('adminEmail', (string) app_config('oai_admin_email'));
        $xw->writeElement('earliestDatestamp', '2024-01-01T00:00:00Z');
        $xw->writeElement('deletedRecord', 'transient');
        $xw->writeElement('granularity', 'YYYY-MM-DDThh:mm:ssZ');
        $xw->startElement('description');
        $xw->startElement('oai-identifier');
        $xw->writeAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/oai-identifier');
        $xw->writeElement('scheme', 'oai');
        $xw->writeElement('repositoryIdentifier', 'repositorio.unab.edu.ar');
        $xw->writeElement('delimiter', ':');
        $xw->writeElement('sampleIdentifier', (string) app_config('oai_repo_identifier') . ':123456789/101');
        $xw->endElement();
        $xw->endElement();
        $xw->endElement();
    }

    private static function writeMetadataFormats(\XMLWriter $xw): void
    {
        $xw->startElement('ListMetadataFormats');
        $xw->startElement('metadataFormat');
        $xw->writeElement('metadataPrefix', 'oai_dc');
        $xw->writeElement('schema', 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd');
        $xw->writeElement('metadataNamespace', 'http://www.openarchives.org/OAI/2.0/oai_dc/');
        $xw->endElement();
        $xw->endElement();
    }

    private static function writeSets(\XMLWriter $xw): void
    {
        $pdo = Database::connection();
        $xw->startElement('ListSets');
        foreach ($pdo->query('SELECT handle, name FROM communities ORDER BY id')->fetchAll() as $com) {
            $xw->startElement('set');
            $xw->writeElement('setSpec', 'com_' . str_replace('/', '_', $com['handle']));
            $xw->writeElement('setName', $com['name']);
            $xw->endElement();
        }
        foreach ($pdo->query('SELECT handle, name FROM collections ORDER BY id')->fetchAll() as $col) {
            $xw->startElement('set');
            $xw->writeElement('setSpec', 'col_' . str_replace('/', '_', $col['handle']));
            $xw->writeElement('setName', $col['name']);
            $xw->endElement();
        }
        $xw->endElement();
    }

    private static function writeGetRecord(\XMLWriter $xw, array $params): void
    {
        $identifier = trim((string) ($params['identifier'] ?? ''));
        $prefix = trim((string) ($params['metadataPrefix'] ?? ''));
        if ($identifier === '' || $prefix === '') {
            self::writeError($xw, 'badArgument', 'Se requieren identifier y metadataPrefix.');
            return;
        }
        if ($prefix !== 'oai_dc') {
            self::writeError($xw, 'cannotDisseminateFormat', 'Solo se admite el formato metadataPrefix=oai_dc.');
            return;
        }
        $repoPrefix = (string) app_config('oai_repo_identifier') . ':';
        $handle = str_starts_with($identifier, $repoPrefix) ? substr($identifier, strlen($repoPrefix)) : $identifier;

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT i.*, col.handle AS col_handle, com.handle AS com_handle
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             INNER JOIN communities com ON com.id = col.community_id
             WHERE i.handle = ? AND i.in_archive = 1 AND i.discoverable = 1 LIMIT 1'
        );
        $stmt->execute([$handle]);
        $item = $stmt->fetch();
        if (!$item) {
            self::writeError($xw, 'idDoesNotExist', 'No existe registro archivado para el identificador indicado.');
            return;
        }

        $xw->startElement('GetRecord');
        self::writeRecord($xw, $item, true);
        $xw->endElement();
    }

    private static function writeList(\XMLWriter $xw, array $params, bool $withMetadata): void
    {
        $pageSize = (int) app_config('pagination.oai_page_size');
        $cursor = 0;
        $prefix = trim((string) ($params['metadataPrefix'] ?? ''));
        $set = trim((string) ($params['set'] ?? ''));
        $from = trim((string) ($params['from'] ?? ''));
        $until = trim((string) ($params['until'] ?? ''));

        if (!empty($params['resumptionToken'])) {
            $decoded = self::decodeToken((string) $params['resumptionToken']);
            if ($decoded === null) {
                self::writeError($xw, 'badResumptionToken', 'resumptionToken inválido o alterado.');
                return;
            }
            $cursor = (int) $decoded['cursor'];
            $prefix = (string) $decoded['prefix'];
            $set = (string) ($decoded['set'] ?? '');
            $from = (string) ($decoded['from'] ?? '');
            $until = (string) ($decoded['until'] ?? '');
        } else {
            if ($prefix === '') {
                self::writeError($xw, 'badArgument', 'Falta el argumento obligatorio metadataPrefix.');
                return;
            }
            if ($prefix !== 'oai_dc') {
                self::writeError($xw, 'cannotDisseminateFormat', 'Solo se admite metadataPrefix=oai_dc.');
                return;
            }
        }

        $where = ['i.in_archive = 1', 'i.discoverable = 1', 'i.handle IS NOT NULL'];
        $binds = [];

        if ($set !== '') {
            if (str_starts_with($set, 'col_')) {
                $colHandle = str_replace('_', '/', substr($set, 4));
                $where[] = 'col.handle = ?';
                $binds[] = $colHandle;
            } elseif (str_starts_with($set, 'com_')) {
                $comHandle = str_replace('_', '/', substr($set, 4));
                $where[] = 'com.handle = ?';
                $binds[] = $comHandle;
            }
        }
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $from)) {
            $where[] = 'i.last_modified >= ?';
            $binds[] = substr($from, 0, 10) . ' 00:00:00';
        }
        if ($until !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $until)) {
            $where[] = 'i.last_modified <= ?';
            $binds[] = substr($until, 0, 10) . ' 23:59:59';
        }

        $wSql = implode(' AND ', $where);
        $pdo = Database::connection();

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM items i INNER JOIN collections col ON col.id = i.owning_collection_id INNER JOIN communities com ON com.id = col.community_id WHERE {$wSql}");
        $cntStmt->execute($binds);
        $total = (int) $cntStmt->fetchColumn();

        if ($total === 0) {
            self::writeError($xw, 'noRecordsMatch', 'No hay registros que coincidan con los criterios OAI-PMH.');
            return;
        }

        $stmt = $pdo->prepare(
            "SELECT i.*, col.handle AS col_handle, com.handle AS com_handle
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             INNER JOIN communities com ON com.id = col.community_id
             WHERE {$wSql}
             ORDER BY i.id ASC
             LIMIT {$pageSize} OFFSET {$cursor}"
        );
        $stmt->execute($binds);
        $rows = $stmt->fetchAll();

        $xw->startElement($withMetadata ? 'ListRecords' : 'ListIdentifiers');
        foreach ($rows as $item) {
            self::writeRecord($xw, $item, $withMetadata);
        }

        $nextCursor = $cursor + count($rows);
        if ($nextCursor < $total) {
            $token = self::encodeToken([
                'cursor' => $nextCursor,
                'prefix' => $prefix,
                'set' => $set,
                'from' => $from,
                'until' => $until,
            ]);
            $xw->startElement('resumptionToken');
            $xw->writeAttribute('completeListSize', (string) $total);
            $xw->writeAttribute('cursor', (string) $cursor);
            $xw->text($token);
            $xw->endElement();
        }
        $xw->endElement();
    }

    private static function writeRecord(\XMLWriter $xw, array $item, bool $withMetadata): void
    {
        $oaiId = (string) app_config('oai_repo_identifier') . ':' . $item['handle'];
        $datestamp = gmdate('Y-m-d\TH:i:s\Z', strtotime((string) $item['last_modified']) ?: time());

        if ($withMetadata) {
            $xw->startElement('record');
        }

        $xw->startElement('header');
        $xw->writeElement('identifier', $oaiId);
        $xw->writeElement('datestamp', $datestamp);
        $xw->writeElement('setSpec', 'com_' . str_replace('/', '_', $item['com_handle']));
        $xw->writeElement('setSpec', 'col_' . str_replace('/', '_', $item['col_handle']));
        $xw->endElement();

        if ($withMetadata) {
            $grouped = MetadataService::groupMetadata(MetadataService::getItemMetadata((int) $item['id']));
            $xw->startElement('metadata');
            $xw->startElement('oai_dc:dc');
            $xw->writeAttribute('xmlns:oai_dc', 'http://www.openarchives.org/OAI/2.0/oai_dc/');
            $xw->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
            $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
            $xw->writeAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd');

            $dcMap = [
                'dc.title' => 'dc:title',
                'dc.contributor.author' => 'dc:creator',
                'dc.contributor.advisor' => 'dc:contributor',
                'dc.subject' => 'dc:subject',
                'dc.description.abstract' => 'dc:description',
                'dc.publisher' => 'dc:publisher',
                'dc.date.issued' => 'dc:date',
                'dc.type' => 'dc:type',
                'dc.identifier.uri' => 'dc:identifier',
                'dc.language.iso' => 'dc:language',
                'dc.rights' => 'dc:rights',
            ];
            foreach ($dcMap as $key => $dcTag) {
                foreach ($grouped[$key] ?? [] as $val) {
                    $xw->writeElement($dcTag, $val['text_value']);
                }
            }
            $xw->endElement();
            $xw->endElement();
            $xw->endElement();
        }
    }

    private static function writeError(\XMLWriter $xw, string $code, string $message): void
    {
        $xw->startElement('error');
        $xw->writeAttribute('code', $code);
        $xw->text($message);
        $xw->endElement();
    }

    private static function encodeToken(array $data): string
    {
        $payload = base64_encode(json_encode($data, JSON_UNESCAPED_SLASHES));
        $sig = hash_hmac('sha256', $payload, (string) app_config('security.oai_secret'));
        return $payload . '.' . $sig;
    }

    private static function decodeToken(string $token): ?array
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }
        $expected = hash_hmac('sha256', $parts[0], (string) app_config('security.oai_secret'));
        if (!hash_equals($expected, $parts[1])) {
            return null;
        }
        $decoded = json_decode((string) base64_decode($parts[0], true), true);
        return is_array($decoded) ? $decoded : null;
    }
}
