<?php
$letters = range('A', 'Z');
$labels = ['title' => 'Títulos', 'author' => 'Autores', 'issued' => 'Fecha de Publicación', 'subject' => 'Materias'];
?>
<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>Navegar por <?= e($labels[$type] ?? $type) ?></span></nav>

    <div class="card">
        <div class="section-head">
            <h1>Navegar por <?= e($labels[$type] ?? $type) ?></h1>
            <div class="tabs-inline">
                <?php foreach ($labels as $k => $lbl): ?>
                    <a href="<?= e(url('/browse?type=' . $k . ($collectionId ? '&collection_id=' . $collectionId : ''))) ?>"
                       class="btn btn-sm <?= $type === $k ? 'btn-primary' : 'btn-outline' ?>"><?= e($lbl) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="az-bar mt-md">
            <a href="<?= e(url('/browse?type=' . $type . ($collectionId ? '&collection_id=' . $collectionId : ''))) ?>"
               class="az-btn <?= $startsWith === '' ? 'active' : '' ?>">Todos</a>
            <?php if ($type === 'issued'): ?>
                <?php foreach ([2026, 2025, 2024, 2023, 2022] as $yr): ?>
                    <a href="<?= e(url('/browse?type=issued&starts_with=' . $yr)) ?>"
                       class="az-btn <?= $startsWith === (string) $yr ? 'active' : '' ?>"><?= $yr ?></a>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach ($letters as $l): ?>
                    <a href="<?= e(url('/browse?type=' . $type . '&starts_with=' . $l . ($collectionId ? '&collection_id=' . $collectionId : ''))) ?>"
                       class="az-btn <?= $startsWith === $l ? 'active' : '' ?>"><?= $l ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-md">
        <?php if ($browseData['mode'] === 'terms'): ?>
            <div class="card">
                <ul class="browse-term-list">
                    <?php foreach ($browseData['rows'] as $row): ?>
                        <?php $filterParam = $type === 'author' ? 'author' : 'subject'; ?>
                        <li>
                            <a href="<?= e(url('/search?' . $filterParam . '=' . urlencode($row['label']))) ?>">
                                <span><?= e($row['label']) ?></span>
                                <span class="badge badge-type"><?= (int) $row['item_count'] ?> obra(s)</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php else: ?>
            <div class="items-list">
                <?php foreach ($browseData['rows'] as $item): ?>
                    <?php require dirname(__DIR__) . '/partials/item_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
