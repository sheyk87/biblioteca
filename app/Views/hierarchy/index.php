<?php
$renderNode = static function (array $comm, int $depth = 0) use (&$renderNode): void {
    ?>
    <div class="tree-node" style="--depth: <?= $depth ?>">
        <div class="tree-row">
            <button type="button" class="tree-toggle" aria-expanded="true">▾</button>
            <div class="tree-info">
                <a href="<?= e(url('/communities/' . $comm['id'])) ?>" class="tree-comm-link"><?= e($comm['name']) ?></a>
                <span class="badge badge-muted"><?= (int) $comm['total_items'] ?> ítems</span>
                <?php if (!empty($comm['short_description'])): ?>
                    <p class="tree-desc"><?= e($comm['short_description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="tree-children">
            <?php foreach ($comm['collections'] as $col): ?>
                <div class="tree-collection">
                    <span>📁</span>
                    <a href="<?= e(url('/collections/' . $col['id'])) ?>"><?= e($col['name']) ?></a>
                    <span class="badge badge-type"><?= (int) $col['item_count'] ?></span>
                </div>
            <?php endforeach; ?>
            <?php foreach ($comm['children'] as $child): ?>
                <?php $renderNode($child, $depth + 1); ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};
?>
<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>Comunidades y Colecciones</span></nav>
    <div class="page-header">
        <h1>Comunidades y Colecciones UNaB</h1>
        <p class="muted">Estructura jerárquica del repositorio institucional (Comunidades → Subcomunidades → Colecciones).</p>
    </div>

    <div class="card tree-container">
        <?php foreach ($tree as $root): ?>
            <?php $renderNode($root); ?>
        <?php endforeach; ?>
    </div>
</div>
