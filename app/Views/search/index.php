<?php
$buildUrl = static function (array $override) use ($query): string {
    $merged = array_merge($query, $override);
    foreach ($merged as $k => $v) {
        if ($v === '' || $v === null) {
            unset($merged[$k]);
        }
    }
    return url('/search') . (count($merged) > 0 ? '?' . http_build_query($merged) : '');
};

$facetTitles = [
    'author' => 'Autor(es)',
    'subject' => 'Materia',
    'type' => 'Tipo de Documento',
    'year' => 'Año de Publicación',
    'access' => 'Estado de Acceso',
    'language' => 'Idioma',
];
?>
<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>Descubrir y Buscar</span></nav>

    <div class="search-layout">
        <aside class="search-sidebar">
            <div class="card">
                <h3>Filtros Activos y Facetas</h3>
                <?php
                $activeKeys = ['q', 'community_id', 'collection_id', 'author', 'subject', 'type', 'year', 'access', 'language', 'entity_type'];
                $hasActive = false;
                foreach ($activeKeys as $ak) {
                    if (!empty($query[$ak])) {
                        $hasActive = true;
                        ?>
                        <a href="<?= e($buildUrl([$ak => null, 'page' => 1])) ?>" class="active-filter-chip">
                            <?= e($ak) ?>: <strong><?= e((string) $query[$ak]) ?></strong> ×
                        </a>
                        <?php
                    }
                }
                if ($hasActive): ?>
                    <a href="<?= e(url('/search')) ?>" class="btn btn-xs btn-outline mt-xs">Limpiar todos</a>
                <?php endif; ?>
            </div>

            <?php foreach ($facetTitles as $fKey => $fTitle): ?>
                <?php if (!empty($results['facets'][$fKey])): ?>
                    <div class="card mt-sm facet-box">
                        <h4><?= e($fTitle) ?></h4>
                        <ul class="facet-list">
                            <?php foreach ($results['facets'][$fKey] as $fv): ?>
                                <li>
                                    <a href="<?= e($buildUrl([$fKey => $fv['value'], 'page' => 1])) ?>"
                                       class="<?= ($query[$fKey] ?? '') === $fv['value'] ? 'active' : '' ?>">
                                        <span><?= e($fv['value']) ?></span>
                                        <span class="badge badge-muted"><?= (int) $fv['count'] ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </aside>

        <div class="search-main">
            <div class="card">
                <form action="<?= e(url('/search')) ?>" method="get" class="search-top-form">
                    <div class="search-bar-row">
                        <input type="text" name="q" value="<?= e((string) ($query['q'] ?? '')) ?>" placeholder="Palabras clave, título, autor, resumen o Handle...">
                        <select name="community_id">
                            <option value="">Todas las comunidades UNaB</option>
                            <?php foreach ($communities as $com): ?>
                                <option value="<?= (int) $com['id'] ?>" <?= (string) ($query['community_id'] ?? '') === (string) $com['id'] ? 'selected' : '' ?>>
                                    <?= $com['parent_id'] ? '↳ ' : '' ?><?= e($com['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Buscar</button>
                    </div>

                    <details class="adv-filters mt-sm" <?= !empty($query['field']) ? 'open' : '' ?>>
                        <summary>Filtros avanzados por campos Dublin Core</summary>
                        <div class="adv-row mt-sm">
                            <select name="field[]">
                                <option value="title">Título</option>
                                <option value="author">Autor</option>
                                <option value="subject">Materia</option>
                                <option value="abstract">Resumen</option>
                                <option value="type">Tipo</option>
                            </select>
                            <select name="op[]">
                                <option value="contains">Contiene</option>
                                <option value="equals">Igual exacto</option>
                                <option value="not_contains">No contiene</option>
                            </select>
                            <input type="text" name="val[]" value="<?= e((string) ($query['val'][0] ?? '')) ?>" placeholder="Valor del campo...">
                        </div>
                        <div class="adv-row mt-xs">
                            <label>Año desde: <input type="number" name="year_from" value="<?= e((string) ($query['year_from'] ?? '')) ?>" min="1900" max="2100"></label>
                            <label>Año hasta: <input type="number" name="year_to" value="<?= e((string) ($query['year_to'] ?? '')) ?>" min="1900" max="2100"></label>
                            <label>Entidad:
                                <select name="entity_type">
                                    <option value="">Todas</option>
                                    <option value="Publication" <?= ($query['entity_type'] ?? '') === 'Publication' ? 'selected' : '' ?>>Publicaciones</option>
                                    <option value="Person" <?= ($query['entity_type'] ?? '') === 'Person' ? 'selected' : '' ?>>Investigadores CRIS</option>
                                    <option value="Project" <?= ($query['entity_type'] ?? '') === 'Project' ? 'selected' : '' ?>>Proyectos CRIS</option>
                                </select>
                            </label>
                        </div>
                    </details>
                </form>
            </div>

            <div class="results-toolbar mt-md">
                <span>Mostrando <strong><?= count($results['items']) ?></strong> de <strong><?= (int) $results['total'] ?></strong> resultados</span>
                <div class="sort-links">
                    Orden:
                    <a href="<?= e($buildUrl(['sort' => 'relevance', 'page' => 1])) ?>">Relevancia</a> ·
                    <a href="<?= e($buildUrl(['sort' => 'date_desc', 'page' => 1])) ?>">Más recientes</a> ·
                    <a href="<?= e($buildUrl(['sort' => 'title_asc', 'page' => 1])) ?>">Título A–Z</a> ·
                    <a href="<?= e($buildUrl(['sort' => 'views_desc', 'page' => 1])) ?>">Más consultados</a>
                </div>
            </div>

            <div class="items-list mt-sm">
                <?php if (empty($results['items'])): ?>
                    <div class="card empty-state"><p>No se encontraron registros que coincidan con su búsqueda.</p></div>
                <?php else: ?>
                    <?php foreach ($results['items'] as $item): ?>
                        <?php require dirname(__DIR__) . '/partials/item_card.php'; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($results['total_pages'] > 1): ?>
                <div class="pagination mt-md">
                    <?php for ($p = 1; $p <= $results['total_pages']; $p++): ?>
                        <a href="<?= e($buildUrl(['page' => $p])) ?>" class="page-btn <?= $p === $results['page'] ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
