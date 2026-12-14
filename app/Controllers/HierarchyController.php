<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\DiscoveryService;
use App\Services\HierarchyService;

final class HierarchyController
{
    public function index(array $params): void
    {
        $tree = HierarchyService::getFullTree();
        View::render('hierarchy/index', [
            'pageTitle' => 'Comunidades y Colecciones — UNaB Digital',
            'tree' => $tree,
        ]);
    }

    public function community(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $community = HierarchyService::getCommunity($id);
        if (!$community) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Comunidad no encontrada']);
            return;
        }

        $subcommunities = HierarchyService::getSubcommunities($id);
        $collections = HierarchyService::getCommunityCollections($id);
        $breadcrumbs = HierarchyService::getCommunityBreadcrumbs($id);
        $recent = DiscoveryService::search(['community_id' => $id, 'per_page' => 10, 'page' => (int) ($_GET['page'] ?? 1)]);

        View::render('hierarchy/community', [
            'pageTitle' => $community['name'] . ' — UNaB Digital',
            'community' => $community,
            'subcommunities' => $subcommunities,
            'collections' => $collections,
            'breadcrumbs' => $breadcrumbs,
            'results' => $recent,
        ]);
    }

    public function collection(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $collection = HierarchyService::getCollection($id);
        if (!$collection) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Colección no encontrada']);
            return;
        }

        $breadcrumbs = HierarchyService::getCommunityBreadcrumbs((int) $collection['community_id']);
        $results = DiscoveryService::search([
            'collection_id' => $id,
            'page' => (int) ($_GET['page'] ?? 1),
            'sort' => $_GET['sort'] ?? 'date_desc',
            'per_page' => 12,
        ]);

        View::render('hierarchy/collection', [
            'pageTitle' => $collection['name'] . ' — UNaB Digital',
            'collection' => $collection,
            'breadcrumbs' => $breadcrumbs,
            'results' => $results,
        ]);
    }
}
