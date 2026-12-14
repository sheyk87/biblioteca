<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\View;
use App\Services\DiscoveryService;
use App\Services\HierarchyService;

final class SearchController
{
    public function index(array $params): void
    {
        $results = DiscoveryService::search($_GET);
        $communities = HierarchyService::getAllCommunitiesFlat();
        $collections = HierarchyService::getAllCollectionsFlat();

        View::render('search/index', [
            'pageTitle' => 'Explorar y Descubrir — UNaB Digital',
            'results' => $results,
            'communities' => $communities,
            'collections' => $collections,
            'query' => $_GET,
        ]);
    }

    public function browse(array $params): void
    {
        $type = (string) ($_GET['type'] ?? 'title');
        if (!in_array($type, ['title', 'author', 'issued', 'subject'], true)) {
            $type = 'title';
        }
        $startsWith = trim((string) ($_GET['starts_with'] ?? ''));
        $collectionId = !empty($_GET['collection_id']) ? (int) $_GET['collection_id'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $browseData = DiscoveryService::browse($type, $startsWith, $collectionId, $page);

        View::render('search/browse', [
            'pageTitle' => 'Navegar por ' . ucfirst($type) . ' — UNaB Digital',
            'type' => $type,
            'startsWith' => $startsWith,
            'collectionId' => $collectionId,
            'browseData' => $browseData,
        ]);
    }

    public function authoritiesApi(array $params): void
    {
        $type = (string) ($_GET['type'] ?? 'author');
        $q = trim((string) ($_GET['q'] ?? ''));
        if (!in_array($type, ['author', 'subject', 'orcid', 'project'], true) || mb_strlen($q) < 2) {
            View::json(['items' => []]);
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT canonical_value, external_id FROM authorities WHERE authority_type = ? AND canonical_value LIKE ? ORDER BY canonical_value ASC LIMIT 12');
        $stmt->execute([$type, '%' . $q . '%']);
        View::json(['items' => $stmt->fetchAll()]);
    }
}
