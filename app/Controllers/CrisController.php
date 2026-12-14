<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\CrisService;

final class CrisController
{
    public function index(array $params): void
    {
        $researchers = CrisService::listEntities('Person');
        $projects = CrisService::listEntities('Project');

        View::render('cris/index', [
            'pageTitle' => 'Investigación CRIS UNaB — DSpace 10.x',
            'researchers' => $researchers,
            'projects' => $projects,
        ]);
    }
}
