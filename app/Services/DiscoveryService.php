<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class DiscoveryService
{
    public static function search(array $params): array
    {
        $pdo = Database::connection();

        $q = trim((string) ($params['q'] ?? ''));
        $communityId = !empty($params['community_id']) ? (int) $params['community_id'] : null;
        $collectionId = !empty($params['collection_id']) ? (int) $params['collection_id'] : null;
        $author = trim((string) ($params['author'] ?? ''));
        $subject = trim((string) ($params['subject'] ?? ''));
        $type = trim((string) ($params['type'] ?? ''));
        $year = trim((string) ($params['year'] ?? ''));
        $yearFrom = !empty($params['year_from']) ? (int) $params['year_from'] : null;
        $yearTo = !empty($params['year_to']) ? (int) $params['year_to'] : null;
        $language = trim((string) ($params['language'] ?? ''));
        $access = trim((string) ($params['access'] ?? ''));
        $entityType = trim((string) ($params['entity_type'] ?? ''));
        $sort = (string) ($params['sort'] ?? ($q !== '' ? 'relevance' : 'date_desc'));
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = min(50, max(5, (int) ($params['per_page'] ?? 10)));

        $where = ['i.in_archive = 1', 'i.discoverable = 1'];
        $binds = [];
        $selectScore = '0 AS relevance_score';

        if ($q !== '') {
            // Check if query looks like a Handle or short query (<3 chars) or general fulltext
            $tokens = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $ftTokens = [];
            foreach ($tokens as $tk) {
                $clean = preg_replace('/[^\p{L}\p{N}_]+/u', '', $tk) ?? '';
                if (mb_strlen($clean) >= 3) {
                    $ftTokens[] = '+' . $clean . '*';
                }
            }

            if (count($ftTokens) > 0 && !str_contains($q, '/')) {
                $ftQuery = implode(' ', $ftTokens);
                $selectScore = 'MATCH(i.title, i.authors_cache, i.subjects_cache, i.abstract_cache) AGAINST(? IN BOOLEAN MODE) AS relevance_score';
                $binds[] = $ftQuery;
                $where[] = '(MATCH(i.title, i.authors_cache, i.subjects_cache, abstract_cache) AGAINST(? IN BOOLEAN MODE)
                             OR i.title LIKE ? OR i.authors_cache LIKE ? OR i.handle = ?)';
                $like = '%' . $q . '%';
                array_push($binds, $ftQuery, $like, $like, $q);
            } else {
                $like = '%' . $q . '%';
                $where[] = '(i.title LIKE ? OR i.authors_cache LIKE ? OR i.subjects_cache LIKE ? OR i.abstract_cache LIKE ? OR i.handle LIKE ?)';
                array_push($binds, $like, $like, $like, $like, $like);
            }
        }

        if ($collectionId !== null) {
            $where[] = '(i.owning_collection_id = ? OR EXISTS (SELECT 1 FROM item_collections ic WHERE ic.item_id = i.id AND ic.collection_id = ?))';
            $binds[] = $collectionId;
            $binds[] = $collectionId;
        } elseif ($communityId !== null) {
            $commIds = HierarchyService::getDescendantCommunityIds($communityId);
            if (count($commIds) > 0) {
                $ph = implode(',', array_fill(0, count($commIds), '?'));
                $where[] = "col.community_id IN ({$ph})";
                foreach ($commIds as $cid) {
                    $binds[] = $cid;
                }
            }
        }

        if ($entityType !== '') {
            $where[] = 'i.entity_type = ?';
            $binds[] = $entityType;
        }
        if ($year !== '' && ctype_digit($year)) {
            $where[] = 'i.issued_year = ?';
            $binds[] = (int) $year;
        }
        if ($yearFrom !== null) {
            $where[] = 'i.issued_year >= ?';
            $binds[] = $yearFrom;
        }
        if ($yearTo !== null) {
            $where[] = 'i.issued_year <= ?';
            $binds[] = $yearTo;
        }
        if ($type !== '') {
            $where[] = 'i.resource_type = ?';
            $binds[] = $type;
        }
        if ($language !== '') {
            $where[] = 'i.language_code = ?';
            $binds[] = $language;
        }
        if ($access !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM item_facets f_acc WHERE f_acc.item_id = i.id AND f_acc.facet_type = "access" AND f_acc.facet_value = ?)';
            $binds[] = $access;
        }
        if ($author !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM item_facets f_aut WHERE f_aut.item_id = i.id AND f_aut.facet_type = "author" AND f_aut.facet_value = ?)';
            $binds[] = $author;
        }
        if ($subject !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM item_facets f_sub WHERE f_sub.item_id = i.id AND f_sub.facet_type = "subject" AND f_sub.facet_value = ?)';
            $binds[] = $subject;
        }

        // Advanced fielded filters: field[], op[], val[]
        $advFields = $params['field'] ?? [];
        $advOps = $params['op'] ?? [];
        $advVals = $params['val'] ?? [];
        $allowedAdv = [
            'title' => 'i.title',
            'author' => 'i.authors_cache',
            'subject' => 'i.subjects_cache',
            'abstract' => 'i.abstract_cache',
            'type' => 'i.resource_type',
            'handle' => 'i.handle',
        ];
        if (is_array($advFields)) {
            foreach ($advFields as $idx => $fKey) {
                $fVal = trim((string) ($advVals[$idx] ?? ''));
                $fOp = (string) ($advOps[$idx] ?? 'contains');
                if ($fVal === '' || !isset($allowedAdv[$fKey])) {
                    continue;
                }
                $colExpr = $allowedAdv[$fKey];
                if ($fOp === 'equals') {
                    $where[] = "{$colExpr} = ?";
                    $binds[] = $fVal;
                } elseif ($fOp === 'not_contains') {
                    $where[] = "({$colExpr} IS NULL OR {$colExpr} NOT LIKE ?)";
                    $binds[] = '%' . $fVal . '%';
                } else {
                    $where[] = "{$colExpr} LIKE ?";
                    $binds[] = '%' . $fVal . '%';
                }
            }
        }

        $whereSql = implode(' AND ', $where);
        $baseFrom = 'FROM items i INNER JOIN collections col ON col.id = i.owning_collection_id INNER JOIN communities com ON com.id = col.community_id';

        // Notice $binds includes relevance score bind if $q used fulltext, so separate count binds
        $whereBinds = ($selectScore !== '0 AS relevance_score') ? array_slice($binds, 1) : $binds;

        $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT i.id) {$baseFrom} WHERE {$whereSql}");
        $countStmt->execute($whereBinds);
        $total = (int) $countStmt->fetchColumn();

        $orderSql = match ($sort) {
            'relevance' => ($selectScore !== '0 AS relevance_score') ? 'relevance_score DESC, i.issued_year DESC, i.id DESC' : 'i.archived_at DESC, i.id DESC',
            'date_asc' => 'i.issued_year ASC, i.id ASC',
            'title_asc' => 'i.title ASC',
            'views_desc' => 'i.views_count DESC, i.downloads_count DESC',
            default => 'i.issued_year DESC, i.archived_at DESC, i.id DESC',
        };

        $offset = ($page - 1) * $perPage;
        $listSql = "SELECT i.*, col.name AS collection_name, com.name AS community_name, com.id AS community_id, {$selectScore}
                    {$baseFrom}
                    WHERE {$whereSql}
                    ORDER BY {$orderSql}
                    LIMIT {$perPage} OFFSET {$offset}";
        $listStmt = $pdo->prepare($listSql);
        $listStmt->execute($binds);
        $items = $listStmt->fetchAll();

        // Compute dynamic facets over the filtered item set
        $facetSql = "SELECT f.facet_type, f.facet_value, COUNT(DISTINCT f.item_id) AS cnt
                     FROM item_facets f
                     INNER JOIN items i ON i.id = f.item_id
                     INNER JOIN collections col ON col.id = i.owning_collection_id
                     WHERE {$whereSql}
                     GROUP BY f.facet_type, f.facet_value
                     ORDER BY f.facet_type, cnt DESC, f.facet_value ASC";
        $facetStmt = $pdo->prepare($facetSql);
        $facetStmt->execute($whereBinds);
        $facets = [];
        foreach ($facetStmt->fetchAll() as $fr) {
            $ft = $fr['facet_type'];
            if (!isset($facets[$ft])) {
                $facets[$ft] = [];
            }
            if (count($facets[$ft]) < 12) {
                $facets[$ft][] = ['value' => $fr['facet_value'], 'count' => (int) $fr['cnt']];
            }
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
            'facets' => $facets,
        ];
    }

    public static function browse(string $index, ?string $startsWith = null, ?int $collectionId = null, int $page = 1, int $perPage = 20): array
    {
        $pdo = Database::connection();
        $offset = (max(1, $page) - 1) * $perPage;
        $startsWith = $startsWith !== null ? trim($startsWith) : '';

        if ($index === 'author' || $index === 'subject') {
            $where = ['i.in_archive = 1', 'i.discoverable = 1', 'f.facet_type = ?'];
            $binds = [$index];
            if ($collectionId !== null) {
                $where[] = 'i.owning_collection_id = ?';
                $binds[] = $collectionId;
            }
            if ($startsWith !== '') {
                $where[] = 'f.facet_value LIKE ?';
                $binds[] = $startsWith . '%';
            }
            $w = implode(' AND ', $where);
            $cnt = $pdo->prepare("SELECT COUNT(DISTINCT f.facet_value) FROM item_facets f INNER JOIN items i ON i.id = f.item_id WHERE {$w}");
            $cnt->execute($binds);
            $total = (int) $cnt->fetchColumn();

            $stmt = $pdo->prepare(
                "SELECT f.facet_value AS label, COUNT(DISTINCT f.item_id) AS item_count
                 FROM item_facets f
                 INNER JOIN items i ON i.id = f.item_id
                 WHERE {$w}
                 GROUP BY f.facet_value
                 ORDER BY f.facet_value ASC
                 LIMIT {$perPage} OFFSET {$offset}"
            );
            $stmt->execute($binds);
            return [
                'mode' => 'terms',
                'rows' => $stmt->fetchAll(),
                'total' => $total,
                'page' => $page,
                'total_pages' => max(1, (int) ceil($total / $perPage)),
            ];
        }

        // Title or Issued Date browse returns items directly
        $where = ['i.in_archive = 1', 'i.discoverable = 1'];
        $binds = [];
        if ($collectionId !== null) {
            $where[] = 'i.owning_collection_id = ?';
            $binds[] = $collectionId;
        }
        if ($startsWith !== '') {
            if ($index === 'issued' && ctype_digit($startsWith)) {
                $where[] = 'i.issued_year = ?';
                $binds[] = (int) $startsWith;
            } else {
                $where[] = 'i.title LIKE ?';
                $binds[] = $startsWith . '%';
            }
        }
        $w = implode(' AND ', $where);
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM items i WHERE {$w}");
        $cnt->execute($binds);
        $total = (int) $cnt->fetchColumn();

        $order = $index === 'issued' ? 'i.issued_year DESC, i.title ASC' : 'i.title ASC';
        $stmt = $pdo->prepare(
            "SELECT i.*, col.name AS collection_name, com.name AS community_name
             FROM items i
             INNER JOIN collections col ON col.id = i.owning_collection_id
             INNER JOIN communities com ON com.id = col.community_id
             WHERE {$w}
             ORDER BY {$order}
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($binds);

        return [
            'mode' => 'items',
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }
}
