<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): void
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($token === null || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            http_response_code(403);
            exit('Solicitud rechazada: token CSRF inválido o ausente.');
        }
    }

    public static function uuid4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function clientIp(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $trusted = (array) (app_config('security.trusted_proxies') ?? []);
        if ($remote !== '' && in_array($remote, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $candidate = trim($parts[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return substr($candidate, 0, 45);
            }
        }
        return substr($remote, 0, 45);
    }

    public static function privacyIpHash(): string
    {
        $salt = (string) app_config('security.ip_salt');
        return hash('sha256', $salt . '|' . date('Y-m-d') . '|' . self::clientIp());
    }

    public static function sanitizeFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $clean = preg_replace('/[^a-zA-Z0-9._\-áéíóúÁÉÍÓÚñÑ ]+/', '_', $base) ?? 'archivo.bin';
        $clean = trim($clean, '. ');
        return $clean !== '' ? substr($clean, 0, 220) : 'archivo.bin';
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        $units = ['KB', 'MB', 'GB'];
        $size = (float) $bytes;
        foreach ($units as $u) {
            $size /= 1024;
            if ($size < 1024 || $u === 'GB') {
                return number_format($size, 2, ',', '.') . ' ' . $u;
            }
        }
        return $bytes . ' B';
    }
}
