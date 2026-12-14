<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;

final class BitstreamService
{
    public const ALLOWED_MIMES = [
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/json' => 'json',
        'application/xml' => 'xml',
        'text/xml' => 'xml',
        'application/epub+zip' => 'epub',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'audio/mpeg' => 'mp3',
        'video/mp4' => 'mp4',
    ];

    public const INLINE_SAFE_MIMES = [
        'application/pdf',
        'text/plain',
        'image/png',
        'image/jpeg',
        'image/webp',
        'audio/mpeg',
        'video/mp4',
    ];

    public static function assetPath(string $storageKey): string
    {
        $base = (string) app_config('paths.assetstore');
        $d1 = substr($storageKey, 0, 2);
        $d2 = substr($storageKey, 2, 2);
        return $base . DIRECTORY_SEPARATOR . $d1 . DIRECTORY_SEPARATOR . $d2 . DIRECTORY_SEPARATOR . $storageKey;
    }

    public static function ensureBundle(int $itemId, string $bundleName): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM bundles WHERE item_id = ? AND name = ? LIMIT 1');
        $stmt->execute([$itemId, $bundleName]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $ins = $pdo->prepare('INSERT INTO bundles (item_id, name) VALUES (?, ?)');
        $ins->execute([$itemId, $bundleName]);
        return (int) $pdo->lastInsertId();
    }

    public static function storeUploadedFile(
        int $itemId,
        array $uploadedFile,
        string $bundleName = 'ORIGINAL',
        string $description = '',
        string $accessLevel = 'inherit',
        ?string $embargoUntil = null
    ): array {
        if (($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error al recibir el archivo subido (código ' . (int) ($uploadedFile['error'] ?? -1) . ').'];
        }
        $tmpPath = (string) ($uploadedFile['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Archivo temporal inválido.'];
        }
        $size = (int) filesize($tmpPath);
        $maxBytes = (int) app_config('security.max_upload_bytes');
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'El tamaño del archivo debe estar entre 1 byte y ' . Security::formatBytes($maxBytes) . '.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if ($mime === 'text/plain' && str_ends_with(strtolower((string) $uploadedFile['name']), '.csv')) {
            $mime = 'text/csv';
        }
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Tipo MIME no permitido (' . $mime . '). Permitidos: PDF, TXT, CSV, JSON, XML, EPUB, PNG, JPG, WEBP, MP3, MP4.'];
        }

        $rawContent = (string) file_get_contents($tmpPath);
        return self::storeRawBytes($itemId, (string) $uploadedFile['name'], $mime, $rawContent, $bundleName, $description, $accessLevel, $embargoUntil);
    }

    public static function storeRawBytes(
        int $itemId,
        string $filename,
        string $mime,
        string $bytes,
        string $bundleName = 'ORIGINAL',
        string $description = '',
        string $accessLevel = 'inherit',
        ?string $embargoUntil = null
    ): array {
        $bundleId = self::ensureBundle($itemId, $bundleName);
        $cleanName = Security::sanitizeFilename($filename);
        $sha256 = hash('sha256', $bytes);
        $storageKey = hash('sha256', Security::uuid4() . '|' . $sha256 . '|' . microtime(true));

        $dest = self::assetPath($storageKey);
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        file_put_contents($dest, $bytes, LOCK_EX);

        $pdo = Database::connection();
        $seqStmt = $pdo->prepare('SELECT COALESCE(MAX(sequence_id), 0) + 1 FROM bitstreams WHERE bundle_id = ?');
        $seqStmt->execute([$bundleId]);
        $seq = (int) $seqStmt->fetchColumn();

        $uuid = Security::uuid4();
        $ins = $pdo->prepare(
            'INSERT INTO bitstreams (uuid, bundle_id, name, mime_type, size_bytes, checksum_sha256, storage_key, description, sequence_id, access_level, embargo_until, checksum_verified_at, checksum_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), "ok")'
        );
        $ins->execute([
            $uuid,
            $bundleId,
            $cleanName,
            $mime,
            strlen($bytes),
            $sha256,
            $storageKey,
            mb_substr(trim($description), 0, 500),
            $seq,
            $accessLevel,
            $embargoUntil ?: null,
        ]);

        return ['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'uuid' => $uuid, 'sha256' => $sha256];
    }

    public static function generateLicenseBitstream(int $itemId, array $user, string $licenseText): void
    {
        $pdo = Database::connection();
        $existing = $pdo->prepare(
            'SELECT b.id FROM bitstreams b INNER JOIN bundles bu ON bu.id = b.bundle_id WHERE bu.item_id = ? AND bu.name = "LICENSE" LIMIT 1'
        );
        $existing->execute([$itemId]);
        if ($existing->fetchColumn()) {
            return;
        }
        $content = "LICENCIA DE DEPÓSITO INSTITUCIONAL — UNaB DIGITAL\n"
            . "Fecha de aceptación: " . date('Y-m-d H:i:s') . "\n"
            . "Depositante: " . ($user['first_name'] . ' ' . $user['last_name']) . " <" . $user['email'] . ">\n"
            . str_repeat('-', 65) . "\n\n"
            . $licenseText . "\n";
        self::storeRawBytes($itemId, 'license.txt', 'text/plain', $content, 'LICENSE', 'Licencia de distribución institucional UNaB');
    }

    public static function getItemBitstreams(int $itemId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT b.*, bu.name AS bundle_name, bu.item_id
             FROM bitstreams b
             INNER JOIN bundles bu ON bu.id = b.bundle_id
             WHERE bu.item_id = ?
             ORDER BY FIELD(bu.name, "ORIGINAL", "THUMBNAIL", "TEXT", "LICENSE"), b.sequence_id ASC'
        );
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    public static function findByUuid(string $uuid): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT b.*, bu.item_id, bu.name AS bundle_name
             FROM bitstreams b
             INNER JOIN bundles bu ON bu.id = b.bundle_id
             WHERE b.uuid = ? LIMIT 1'
        );
        $stmt->execute([$uuid]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function streamBitstream(array $bitstream, bool $inline): never
    {
        $path = self::assetPath($bitstream['storage_key']);
        if (!is_file($path)) {
            http_response_code(404);
            exit('Archivo físico no encontrado en assetstore.');
        }

        $mime = $bitstream['mime_type'];
        $disposition = ($inline && in_array($mime, self::INLINE_SAFE_MIMES, true)) ? 'inline' : 'attachment';
        $safeName = str_replace(['"', "\r", "\n"], '', $bitstream['name']);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Cache-Control: private, max-age=3600');

        readfile($path);
        exit;
    }

    public static function verifyAllChecksums(): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query('SELECT id, name, storage_key, checksum_sha256 FROM bitstreams ORDER BY id ASC')->fetchAll();
        $summary = ['total' => count($rows), 'ok' => 0, 'missing' => 0, 'mismatch' => 0, 'issues' => []];
        $upd = $pdo->prepare('UPDATE bitstreams SET checksum_status = ?, checksum_verified_at = NOW() WHERE id = ?');

        foreach ($rows as $row) {
            $path = self::assetPath($row['storage_key']);
            if (!is_file($path)) {
                $status = 'missing';
                $summary['missing']++;
                $summary['issues'][] = $row['name'] . ' (ausente en disco)';
            } else {
                $actual = hash_file('sha256', $path);
                if (!hash_equals($row['checksum_sha256'], $actual)) {
                    $status = 'mismatch';
                    $summary['mismatch']++;
                    $summary['issues'][] = $row['name'] . ' (SHA-256 alterado)';
                } else {
                    $status = 'ok';
                    $summary['ok']++;
                }
            }
            $upd->execute([$status, $row['id']]);
        }
        return $summary;
    }
}
