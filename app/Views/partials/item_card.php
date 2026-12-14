<?php
/** @var array $item */
$itemUrl = !empty($item['handle']) ? url('/handle/' . $item['handle']) : url('/items/' . $item['id']);
$access = $item['access_level'] ?? 'open';
if ($access === 'embargo' && !empty($item['embargo_until']) && $item['embargo_until'] <= date('Y-m-d')) {
    $access = 'open';
}
$accessLabel = match ($access) {
    'open' => 'Acceso Abierto',
    'embargo' => 'Embargado hasta ' . ($item['embargo_until'] ?? ''),
    'campus' => 'Comunidad UNaB',
    'restricted' => 'Acceso Restringido',
    default => 'Acceso Abierto',
};
$accessClass = match ($access) {
    'open' => 'badge-open',
    'embargo' => 'badge-embargo',
    'campus' => 'badge-campus',
    default => 'badge-restricted',
};
$entityLabel = match ($item['entity_type'] ?? 'Publication') {
    'Person' => 'Investigador CRIS',
    'Project' => 'Proyecto CRIS',
    'OrgUnit' => 'Unidad UNaB',
    default => $item['resource_type'] ?: 'Documento',
};
?>
<article class="item-card">
    <div class="item-thumb" aria-hidden="true">
        <div class="doc-cover doc-<?= e(strtolower($item['entity_type'] ?? 'publication')) ?>">
            <span class="doc-cover-top">UNaB</span>
            <span class="doc-cover-type"><?= e($item['issued_year'] ?: 'PDF') ?></span>
        </div>
    </div>
    <div class="item-body">
        <div class="item-badges">
            <span class="badge badge-type"><?= e($entityLabel) ?></span>
            <span class="badge <?= e($accessClass) ?>"><?= e($accessLabel) ?></span>
            <?php if (!empty($item['issued_year'])): ?>
                <span class="badge badge-muted"><?= e((string) $item['issued_year']) ?></span>
            <?php endif; ?>
        </div>
        <h3 class="item-title">
            <a href="<?= e($itemUrl) ?>"><?= e($item['title']) ?></a>
        </h3>
        <?php if (!empty($item['authors_cache'])): ?>
            <p class="item-authors"><?= e($item['authors_cache']) ?></p>
        <?php endif; ?>
        <?php if (!empty($item['abstract_cache'])): ?>
            <p class="item-abstract"><?= e(mb_strimwidth((string) $item['abstract_cache'], 0, 220, '...')) ?></p>
        <?php endif; ?>
        <div class="item-meta-footer">
            <span><?= e($item['collection_name'] ?? '') ?></span>
            <span>👁 <?= number_format((int) ($item['views_count'] ?? 0)) ?> · ⬇ <?= number_format((int) ($item['downloads_count'] ?? 0)) ?></span>
        </div>
    </div>
</article>
