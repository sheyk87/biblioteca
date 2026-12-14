<div class="container section-pad">
    <nav class="breadcrumbs">
        <a href="<?= e(url('/')) ?>">Inicio</a> /
        <a href="<?= e(url('/communities')) ?>">Comunidades</a>
        <?php foreach ($breadcrumbs as $bc): ?>
            / <a href="<?= e(url('/communities/' . $bc['id'])) ?>"><?= e($bc['name']) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="card hero-sub-card">
        <div class="sub-card-head">
            <div>
                <span class="badge badge-type">Comunidad UNaB · hdl:<?= e($community['handle']) ?></span>
                <h1><?= e($community['name']) ?></h1>
                <?php if (!empty($community['short_description'])): ?>
                    <p class="lead"><?= e($community['short_description']) ?></p>
                <?php endif; ?>
            </div>
            <form action="<?= e(url('/search')) ?>" method="get" class="scoped-search">
                <input type="hidden" name="community_id" value="<?= (int) $community['id'] ?>">
                <input type="text" name="q" placeholder="Buscar en esta comunidad...">
                <button type="submit" class="btn btn-primary btn-sm">Buscar</button>
            </form>
        </div>
        <?php if (!empty($community['introductory_text'])): ?>
            <p><?= nl2br(e($community['introductory_text'])) ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($subcommunities)): ?>
        <h2 class="mt-lg">Subcomunidades</h2>
        <div class="comm-grid">
            <?php foreach ($subcommunities as $sc): ?>
                <a href="<?= e(url('/communities/' . $sc['id'])) ?>" class="comm-card">
                    <h3><?= e($sc['name']) ?></h3>
                    <p><?= e($sc['short_description'] ?: 'Subcomunidad académica UNaB') ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($collections)): ?>
        <h2 class="mt-lg">Colecciones</h2>
        <div class="comm-grid">
            <?php foreach ($collections as $col): ?>
                <a href="<?= e(url('/collections/' . $col['id'])) ?>" class="comm-card">
                    <div class="comm-card-top">
                        <span class="badge badge-type"><?= (int) $col['item_count'] ?> ítems</span>
                        <span class="comm-handle">hdl:<?= e($col['handle']) ?></span>
                    </div>
                    <h3><?= e($col['name']) ?></h3>
                    <p><?= e($col['short_description'] ?: 'Colección documental') ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="mt-lg">Obras en esta comunidad (<?= (int) $results['total'] ?>)</h2>
    <div class="items-list">
        <?php foreach ($results['items'] as $item): ?>
            <?php require dirname(__DIR__) . '/partials/item_card.php'; ?>
        <?php endforeach; ?>
    </div>
</div>
