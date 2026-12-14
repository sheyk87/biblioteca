<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\View;
use App\Services\DiscoveryService;
use App\Services\HierarchyService;
use App\Services\StatisticsService;

final class HomeController
{
    public function index(array $params): void
    {
        $tree = HierarchyService::getFullTree();
        $recent = DiscoveryService::search(['per_page' => 8, 'sort' => 'date_desc']);
        $stats = StatisticsService::getRepositoryStats();

        $pdo = Database::connection();
        $quickTypes = $pdo->query(
            'SELECT facet_value, COUNT(DISTINCT item_id) AS cnt
             FROM item_facets f
             INNER JOIN items i ON i.id = f.item_id
             WHERE f.facet_type = "type" AND i.in_archive = 1
             GROUP BY facet_value
             ORDER BY cnt DESC
             LIMIT 6'
        )->fetchAll();

        View::render('home/index', [
            'pageTitle' => 'UNaB Digital — Repositorio Institucional de la Universidad Nacional Guillermo Brown',
            'communities' => $tree,
            'recentItems' => $recent['items'],
            'stats' => $stats['totals'],
            'quickTypes' => $quickTypes,
        ]);
    }
}
