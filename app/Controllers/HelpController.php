<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Services\ManualPdfService;

final class HelpController
{
    public function index(array $params): void
    {
        $tab = (string) ($_GET['tab'] ?? 'ejemplo');
        if (!in_array($tab, ['ejemplo', 'roles', 'operaciones', 'admin', 'faq'], true)) {
            $tab = 'ejemplo';
        }

        View::render('help/index', [
            'pageTitle' => 'Centro de Instructivos, Roles y Manuales — UNaB Digital',
            'tab' => $tab,
            'user' => Auth::user(),
        ]);
    }

    public function downloadPdf(array $params): void
    {
        $pdf = ManualPdfService::buildManualBytes();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) strlen($pdf));
        header('Content-Disposition: inline; filename="Manual-Usuario-y-Administracion-UNaB-Digital.pdf"');
        echo $pdf;
        exit;
    }
}
