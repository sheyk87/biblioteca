<?php
declare(strict_types=1);

// En producción detrás de Nginx Proxy Manager, agrega aquí la IP privada del servidor NPM (ej. ['10.10.5.2'])
$trustedProxies = [];

// Opcional: fija estos valores en producción o déjalos en null para autodetección
$forceBaseUrl = null;      // Ej: '' si está en la raíz (https://biblioteca.unab.edu.ar/), o '/biblioteca'
$forcePublicOrigin = null; // Ej: 'https://biblioteca.unab.edu.ar'

$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isTrustedProxy = $remoteAddr !== '' && in_array($remoteAddr, $trustedProxies, true);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
    || ($isTrustedProxy && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

$rawHost = ($isTrustedProxy && !empty($_SERVER['HTTP_X_FORWARDED_HOST']))
    ? explode(',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'])[0]
    : (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$rawHost = trim($rawHost);
$safeHost = preg_match('/^[a-zA-Z0-9.\-:]+$/', $rawHost) ? $rawHost : 'localhost';

return [
    'app_name' => 'UNaB Digital',
    'app_subtitle' => 'Repositorio Institucional de la Universidad Nacional Guillermo Brown',
    'institution' => 'Universidad Nacional Guillermo Brown (UNaB)',
    'institution_short' => 'UNaB',
    'handle_prefix' => '123456789',
    'oai_repo_identifier' => 'oai:biblioteca.unab.edu.ar',
    'oai_admin_email' => 'repositorio@unab.edu.ar',
    'is_https' => $isHttps,
    'base_url' => (static function () use ($forceBaseUrl): string {
        if ($forceBaseUrl !== null) {
            return rtrim($forceBaseUrl, '/');
        }
        if (PHP_SAPI === 'cli') {
            return '';
        }
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $dir === '' ? '' : $dir;
    })(),
    'public_origin' => (static function () use ($forcePublicOrigin, $isHttps, $safeHost): string {
        if ($forcePublicOrigin !== null) {
            return rtrim($forcePublicOrigin, '/');
        }
        if (PHP_SAPI === 'cli') {
            return 'https://biblioteca.unab.edu.ar';
        }
        return ($isHttps ? 'https' : 'http') . '://' . $safeHost;
    })(),
    'db' => [
        'dsn' => 'mysql:host=127.0.0.1;dbname=biblioteca;charset=utf8mb4',
        'user' => 'root',
        'password' => '',
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'app' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app',
        'storage' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage',
        'assetstore' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'assetstore',
        'logs' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs',
        'views' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views',
    ],
    'security' => [
        'trusted_proxies' => $trustedProxies,
        'max_upload_bytes' => 35 * 1024 * 1024,
        'login_max_attempts' => 5,
        'login_window_seconds' => 900,
        'ip_salt' => 'UNaB_DSpace10_PrivacySalt_2026_Brown',
        'oai_secret' => 'UNaB_OAI_Resumption_HMAC_2026_SecretKey',
    ],
    'pagination' => [
        'default_per_page' => 10,
        'oai_page_size' => 25,
    ],
];
