<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\StatisticsService;

final class StatisticsController
{
    public function index(array $params): void
    {
        $stats = StatisticsService::getRepositoryStats();
        View::render('statistics/index', [
            'pageTitle' => 'Estadísticas de Uso e Impacto — UNaB Digital',
            'stats' => $stats,
        ]);
    }
}
