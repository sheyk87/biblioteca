<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\OaiPmhService;

final class OaiController
{
    public function handle(array $params): void
    {
        $req = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
        $xml = OaiPmhService::handleRequest($req);
        header('Content-Type: text/xml; charset=UTF-8');
        echo $xml;
        exit;
    }

    public function explorer(array $params): void
    {
        View::render('oai/explorer', [
            'pageTitle' => 'Interoperabilidad OAI-PMH 2.0 — UNaB Digital',
            'oaiEndpoint' => full_url('/oai'),
        ]);
    }
}
