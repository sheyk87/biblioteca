<section class="hero-unab">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="hero-eyebrow">Universidad Nacional Guillermo Brown · DSpace 10.x</span>
            <h1>Repositorio Institucional Digital UNaB</h1>
            <p>Acceso abierto a tesis, trabajos finales de grado, producción científica, proyectos de investigación CRIS y patrimonio histórico de Almirante Brown.</p>

            <form action="<?= e(url('/search')) ?>" method="get" class="hero-search-form">
                <input type="text" name="q" placeholder="Buscar tesis, artículos, autores, materias o Handle (ej. 123456789/101)..." aria-label="Buscar en el repositorio">
                <button type="submit" class="btn btn-accent">Buscar</button>
            </form>

            <div class="hero-quick-links">
                <span>Búsquedas rápidas:</span>
                <?php foreach ($quickTypes as $qt): ?>
                    <a href="<?= e(url('/search?type=' . urlencode($qt['facet_value']))) ?>" class="chip">
                        <?= e($qt['facet_value']) ?> (<?= (int) $qt['cnt'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="hero-kpis">
            <div class="kpi-card">
                <strong><?= number_format((int) ($stats['total_items'] ?? 0)) ?></strong>
                <span>Registros Archivados</span>
            </div>
            <div class="kpi-card">
                <strong><?= number_format((int) ($stats['researchers'] ?? 0)) ?></strong>
                <span>Investigadores CRIS</span>
            </div>
            <div class="kpi-card">
                <strong><?= number_format((int) ($stats['projects'] ?? 0)) ?></strong>
                <span>Proyectos CyT UNaB</span>
            </div>
            <div class="kpi-card">
                <strong><?= number_format((int) ($stats['total_downloads'] ?? 0)) ?></strong>
                <span>Descargas Totales</span>
            </div>
        </div>
    </div>
</section>

<section class="container section-pad">
    <div class="section-head">
        <div>
            <h2>Comunidades y Departamentos UNaB</h2>
            <p class="muted">Explore la producción académica organizada según las unidades académicas de la universidad.</p>
        </div>
        <a href="<?= e(url('/communities')) ?>" class="btn btn-outline">Ver árbol completo</a>
    </div>

    <div class="comm-grid">
        <?php foreach ($communities as $com): ?>
            <a href="<?= e(url('/communities/' . $com['id'])) ?>" class="comm-card">
                <div class="comm-card-top">
                    <span class="comm-badge"><?= (int) $com['total_items'] ?> ítems</span>
                    <span class="comm-handle">hdl:<?= e($com['handle']) ?></span>
                </div>
                <h3><?= e($com['name']) ?></h3>
                <p><?= e($com['short_description'] ?: 'Producción académica y científica de esta unidad.') ?></p>
                <div class="comm-card-meta">
                    <span><?= count($com['children']) ?> subcomunidades · <?= count($com['collections']) ?> colecciones</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section-pad">
    <div class="section-head">
        <div>
            <h2>Envíos Recientes</h2>
            <p class="muted">Últimas tesis, artículos, proyectos e investigadores incorporados al archivo.</p>
        </div>
        <a href="<?= e(url('/search?sort=date_desc')) ?>" class="btn btn-outline">Explorar todo</a>
    </div>

    <div class="items-list">
        <?php foreach ($recentItems as $item): ?>
            <?php require dirname(__DIR__) . '/partials/item_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
