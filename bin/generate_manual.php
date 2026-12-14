<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\ManualPdfService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo ejecutable por CLI.');
}

$res = ManualPdfService::writeStaticCopies();
echo "[OK] Manual PDF generado:\n";
echo "  - " . $res['root'] . " (" . $res['bytes'] . " bytes)\n";
echo "  - " . $res['public'] . " (" . $res['bytes'] . " bytes)\n";
