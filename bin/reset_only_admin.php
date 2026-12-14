<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por línea de comandos (CLI).');
}

echo "=== UNaB Digital — Reinicio Limpio (Solo Usuario Admin) ===\n";

$assetDir = (string) app_config('paths.assetstore');
if (is_dir($assetDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($assetDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
}

$sql = file_get_contents(dirname(__DIR__) . '/database/reset_only_admin.sql');
if ($sql === false) {
    throw new RuntimeException('No se pudo leer database/reset_only_admin.sql');
}

$pdo = Database::connection();
foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql)))) as $stmt) {
    $clean = preg_replace('/^--.*$/m', '', $stmt);
    if (trim((string) $clean) !== '') {
        $pdo->exec((string) $clean);
    }
}

echo "[OK] Base de datos reiniciada. Único usuario activo: admin@unab.edu.ar / AdminUNaB2026!\n";
echo "[OK] Cuentas de prueba ocultadas en /login (show_demo_accounts = 0).\n";
