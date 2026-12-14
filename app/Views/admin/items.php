<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>Gestión de Ítems, Políticas y Mapeo de Colecciones</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Cuál es la diferencia entre Editar completo, Retirar y Expurgar?';
    $helpSummary = 'DSpace distingue entre ocultar temporalmente un registro (Retirar) y borrarlo definitivamente (Expurgar), además de permitir editar metadatos, moverlo de colección o agregar archivos.';
    $helpBullets = [
        '<strong>Editar completo:</strong> Abre el editor integral de Dublin Core/CRIS, bitstreams (PDFs), traslado de colección principal, visibilidad en Discovery y motivo de embargo.',
        '<strong>Retirar (Withdraw):</strong> Saca el ítem de las búsquedas públicas y muestra un aviso legal (<em>tombstone</em>) en su Handle permanente, sin perder su historia. Puede restituirse en cualquier momento.',
        '<strong>Expurgar (Expunge):</strong> Borra permanentemente el ítem y sus archivos físicos de <code>storage/assetstore</code>. Usar solo para pruebas o duplicados irreversibles.',
        '<strong>Mapear:</strong> Hace que un mismo ítem aparezca también en una colección secundaria sin duplicar el archivo.',
    ];
    $helpGuideTab = 'operaciones';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <form method="get" action="<?= e(url('/admin/items')) ?>" class="card mt-md scoped-search">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Filtrar ítems por título, autor o Handle...">
        <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
    </form>

    <?php
    $csvEntity = 'items';
    $csvLabel = 'Ítems y Metadatos Dublin Core';
    $csvReturnTo = '/admin/items';
    require dirname(__DIR__) . '/partials/abm_csv_box.php';
    ?>

    <div class="card mt-md">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>ID / Handle</th><th>Título</th><th>Estado</th><th>Acceso y Embargo</th><th>Mapeo / Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>#<?= (int) $it['id'] ?><br><code><?= e($it['handle'] ?: '-') ?></code></td>
                            <td>
                                <a href="<?= e(!empty($it['handle']) ? url('/handle/' . $it['handle']) : url('/items/' . $it['id'])) ?>">
                                    <strong><?= e(mb_strimwidth($it['title'], 0, 70, '...')) ?></strong>
                                </a>
                                <br><small class="muted"><?= e($it['collection_name']) ?></small>
                            </td>
                            <td><span class="badge badge-type"><?= e($it['status']) ?></span></td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/items/update')) ?>" class="inline-flex">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                    <input type="hidden" name="action" value="policy">
                                    <select name="access_level">
                                        <?php foreach (['open', 'embargo', 'campus', 'restricted'] as $al): ?>
                                            <option value="<?= $al ?>" <?= $it['access_level'] === $al ? 'selected' : '' ?>><?= $al ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="date" name="embargo_until" value="<?= e((string) ($it['embargo_until'] ?? '')) ?>">
                                    <button type="submit" class="btn btn-xs btn-outline">Guardar</button>
                                </form>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/items/' . (int) $it['id'] . '/edit')) ?>" class="btn btn-xs btn-primary">Editar completo</a>
                                    <form method="post" action="<?= e(url('/admin/items/update')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                        <?php if ($it['status'] === 'withdrawn'): ?>
                                            <button type="submit" name="action" value="reinstate" class="btn btn-xs btn-accent">Restituir</button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="withdraw" class="btn btn-xs btn-outline">Retirar</button>
                                        <?php endif; ?>
                                    </form>
                                    <form method="post" action="<?= e(url('/admin/items/expunge')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿EXPURGAR permanentemente este ítem y sus archivos? Esta acción no se puede deshacer.">Expurgar</button>
                                    </form>
                                </div>
                                <form method="post" action="<?= e(url('/admin/items/map-collection')) ?>" class="inline-flex mt-xs">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                    <select name="collection_id">
                                        <?php foreach ($collections as $c): ?>
                                            <option value="<?= (int) $c['id'] ?>"><?= e(mb_strimwidth($c['name'], 0, 28, '..')) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-xs btn-outline">Mapear</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
