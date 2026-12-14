<?php
declare(strict_types=1);

date_default_timezone_set('America/Argentina/Buenos_Aires');

$config = require dirname(__DIR__) . '/config/config.php';
$GLOBALS['app_config'] = $config;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $config['base_url'] !== '' ? $config['base_url'] : '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_name('UNAB_DSPACE_SID');
    session_start();
}

set_exception_handler(static function (Throwable $e) use ($config): void {
    $logDir = $config['paths']['logs'];
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }
    $msg = sprintf("[%s] %s in %s:%d\n%s\n\n", date('c'), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
    @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'error.log', $msg, FILE_APPEND);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error: " . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error del sistema — UNaB Digital</title>';
    echo '<style>body{font-family:system-ui,sans-serif;background:#f4f7fa;color:#0b2545;padding:3rem;text-align:center}.card{max-width:560px;margin:auto;background:#fff;padding:2rem;border-radius:12px;border:1px solid #d9e2ec}</style></head>';
    echo '<body><div class="card"><h1>Error interno del repositorio</h1><p>Ocurrió un inconveniente inesperado al procesar su solicitud. El incidente ha sido registrado.</p>';
    echo '<p><a href="' . htmlspecialchars($config['base_url'] . '/', ENT_QUOTES, 'UTF-8') . '">Volver a UNaB Digital</a></p></div></body></html>';
    exit;
});

function app_config(?string $key = null): mixed
{
    $cfg = $GLOBALS['app_config'];
    if ($key === null) {
        return $cfg;
    }
    $parts = explode('.', $key);
    $val = $cfg;
    foreach ($parts as $p) {
        if (!is_array($val) || !array_key_exists($p, $val)) {
            return null;
        }
        $val = $val[$p];
    }
    return $val;
}

function url(string $path = '/'): string
{
    $base = rtrim((string) app_config('base_url'), '/');
    if ($path === '' || $path === '/') {
        return $base === '' ? '/' : $base . '/';
    }
    if (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }
    return $base . $path;
}

function full_url(string $path = '/'): string
{
    return rtrim((string) app_config('public_origin'), '/') . url($path);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
