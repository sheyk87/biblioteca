<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>Centro Integral de Importación y Exportación CSV</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Cómo usar la carga y descarga masiva CSV en todos los ABM?';
    $helpSummary = 'Todas las tablas administrativas del repositorio pueden exportarse, descargarse como plantilla vacía o importarse/actualizarse masivamente vía CSV (UTF-8 con delimitador coma o punto y coma).';
    $helpBullets = [
        '<strong>Exportar primero:</strong> Descargue el CSV actual o una plantilla de ejemplo para conocer las columnas exactas.',
        '<strong>Upsert automático:</strong> Si una fila tiene un <code>id</code> o clave única existente (ej. <code>email</code>, <code>handle</code>, <code>slug</code>, <code>name</code>), se actualiza; si está vacío, se crea un nuevo registro.',
        '<strong>Ítems bibliográficos:</strong> Para los valores múltiples (autores, materias), sepárelos con <code>||</code>.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="stats-2col mt-md">
        <div class="card">
            <h2>Ítems Bibliográficos — Exportar por Colección</h2>
            <p class="muted">Descargue los ítems archivados en formato CSV compatible con DSpace (<code>||</code> para valores múltiples).</p>
            <form method="get" action="<?= e(url('/admin/batch/export')) ?>" class="form-stack mt-sm">
                <div class="form-group">
                    <label>Colección (opcional)</label>
                    <select name="collection_id">
                        <option value="">Todo el repositorio UNaB</option>
                        <?php foreach ($collections as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['community_name'] . ' → ' . $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">⬇ Descargar CSV de Ítems</button>
            </form>
        </div>

        <div class="card">
            <h2>Ítems Bibliográficos — Importar / Actualizar por Colección</h2>
            <p class="muted">Columnas: <code>id, collection, entity_type, access_level, dc.title, dc.contributor.author, dc.date.issued, dc.type, dc.subject, dc.language.iso, dc.description.abstract</code>.</p>
            <form method="post" action="<?= e(url('/admin/batch/import')) ?>" enctype="multipart/form-data" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <div class="form-group">
                    <label>Colección por defecto *</label>
                    <select name="collection_id" required>
                        <?php foreach ($collections as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['community_name'] . ' → ' . $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Archivo CSV (UTF-8) *</label><input type="file" name="csv_file" accept=".csv,text/csv" required></div>
                <button type="submit" class="btn btn-accent">⬆ Importar Lote de Ítems</button>
            </form>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Importar / Exportar todos los Catálogos y ABM del Sistema</h2>
        <div class="table-wrap mt-sm">
            <table class="data-table">
                <thead><tr><th>Entidad / ABM</th><th>Exportar Datos / Plantilla</th><th>Importar Archivo CSV (UTF-8)</th></tr></thead>
                <tbody>
                    <?php foreach ($csvEntities as $eKey => $eLabel): ?>
                        <tr>
                            <td><strong><?= e($eLabel) ?></strong><br><code><?= e($eKey) ?></code></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/csv/' . $eKey . '/export')) ?>" class="btn btn-xs btn-primary">⬇ Exportar CSV</a>
                                    <a href="<?= e(url('/admin/csv/' . $eKey . '/export?template=1')) ?>" class="btn btn-xs btn-outline">📄 Plantilla</a>
                                </div>
                            </td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/csv/' . $eKey . '/import')) ?>" enctype="multipart/form-data" class="inline-flex">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="return_to" value="/admin/batch">
                                    <input type="file" name="csv_file" accept=".csv,text/csv" required>
                                    <button type="submit" class="btn btn-xs btn-accent">⬆ Importar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
