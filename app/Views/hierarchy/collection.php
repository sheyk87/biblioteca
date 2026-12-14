<div class="container section-pad">
    <nav class="breadcrumbs">
        <a href="<?= e(url('/')) ?>">Inicio</a> /
        <a href="<?= e(url('/communities')) ?>">Comunidades</a>
        <?php foreach ($breadcrumbs as $bc): ?>
            / <a href="<?= e(url('/communities/' . $bc['id'])) ?>"><?= e($bc['name']) ?></a>
        <?php endforeach; ?>
        / <span><?= e($collection['name']) ?></span>
    </nav>

    <div class="card hero-sub-card">
        <div class="sub-card-head">
            <div>
                <span class="badge badge-type">Colección · hdl:<?= e($collection['handle']) ?></span>
                <h1><?= e($collection['name']) ?></h1>
                <p class="lead"><?= e($collection['short_description']) ?></p>
            </div>
            <div class="actions-row">
                <a href="<?= e(url('/submit?collection_id=' . (int) $collection['id'])) ?>" class="btn btn-primary">+ Depositar en esta colección</a>
                <a href="<?= e(url('/browse?type=title&collection_id=' . (int) $collection['id'])) ?>" class="btn btn-outline">Navegar A–Z</a>
            </div>
        </div>
        <?php if (!empty($collection['introductory_text'])): ?>
            <p><?= nl2br(e($collection['introductory_text'])) ?></p>
        <?php endif; ?>
    </div>

    <div class="section-head mt-lg">
        <h2>Registros de la colección (<?= (int) $results['total'] ?>)</h2>
        <form action="<?= e(url('/search')) ?>" method="get" class="scoped-search">
            <input type="hidden" name="collection_id" value="<?= (int) $collection['id'] ?>">
            <input type="text" name="q" placeholder="Filtrar en esta colección...">
            <button type="submit" class="btn btn-outline btn-sm">Filtrar</button>
        </form>
    </div>

    <div class="items-list">
        <?php if (empty($results['items'])): ?>
            <div class="card empty-state"><p>Aún no hay ítems archivados en esta colección.</p></div>
        <?php else: ?>
            <?php foreach ($results['items'] as $item): ?>
                <?php require dirname(__DIR__) . '/partials/item_card.php'; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
