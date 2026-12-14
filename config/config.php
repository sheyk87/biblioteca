<?php
declare(strict_types=1);

return [
    'app_name' => 'UNaB Digital',
    'app_subtitle' => 'Repositorio Institucional de la Universidad Nacional Guillermo Brown',
    'institution' => 'Universidad Nacional Guillermo Brown (UNaB)',
    'institution_short' => 'UNaB',
    'handle_prefix' => '123456789',
    'oai_repo_identifier' => 'oai:repositorio.unab.edu.ar',
    'oai_admin_email' => 'repositorio@unab.edu.ar',
    'base_url' => (static function (): string {
        if (PHP_SAPI === 'cli') {
            return '/biblioteca';
        }
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/biblioteca/index.php');
        $dir = rtrim(dirname($scriptName), '/');
        return $dir === '' ? '' : $dir;
    })(),
    'public_origin' => (static function (): string {
        if (PHP_SAPI === 'cli') {
            return 'http://localhost';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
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
