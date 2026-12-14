<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>Tareas de Curación, Fixity SHA-256 y Auditoría</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Para qué sirven las tareas de Curación y Auditoría?';
    $helpSummary = 'Garantizan la preservación digital a largo plazo (DSpace Curation Tasks) y la trazabilidad de cada acción crítica ejecutada en el repositorio.';
    $helpBullets = [
        '<strong>Fixity Checker SHA-256:</strong> Recorre todos los archivos físicos en <code>storage/assetstore</code> y detecta archivos faltantes o corruptos.',
        '<strong>Reconstruir Índice Discovery:</strong> Regenera los índices <code>FULLTEXT</code> y la tabla de facetas laterales tras ediciones masivas.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="stats-2col mt-md">
        <div class="card">
            <h2>Verificador de Integridad (Fixity Checker SHA-256)</h2>
            <p class="muted">Compara cada archivo almacenado en <code>storage/assetstore</code> contra su suma SHA-256 registrada en MySQL.</p>
            <p>Estado actual: <strong><?= (int) $bitstreamStats['ok_count'] ?></strong> íntegros / <strong><?= (int) $bitstreamStats['total'] ?></strong> totales (<?= (int) $bitstreamStats['bad_count'] ?> incidencias).</p>
            <form method="post" action="<?= e(url('/admin/curation/checksums')) ?>" class="mt-sm">
                <?= Security::csrfField() ?>
                <button type="submit" class="btn btn-primary">Ejecutar Verificación SHA-256</button>
            </form>
            <?php if ($fixityResult): ?>
                <div class="alert alert-info mt-sm">
                    Resultado: <?= (int) $fixityResult['ok'] ?> OK · <?= (int) $fixityResult['missing'] ?> faltantes · <?= (int) $fixityResult['mismatch'] ?> alterados.
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Reindexación de Descubrimiento y Facetas</h2>
            <p class="muted">Sincroniza las proyecciones de búsqueda <code>FULLTEXT</code> y la tabla materializada <code>item_facets</code>.</p>
            <form method="post" action="<?= e(url('/admin/curation/reindex')) ?>" class="mt-md">
                <?= Security::csrfField() ?>
                <button type="submit" class="btn btn-outline">Reconstruir Índice Discovery</button>
            </form>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Registro de Auditoría del Sistema (Últimos 40 eventos)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Actor</th><th>Acción</th><th>Entidad</th><th>IP</th><th>Detalle</th></tr></thead>
                <tbody>
                    <?php foreach ($auditLogs as $log): ?>
                        <tr>
                            <td><?= e($log['created_at']) ?></td>
                            <td><?= e($log['actor_name'] ?: 'Sistema / Anónimo') ?></td>
                            <td><code><?= e($log['action']) ?></code></td>
                            <td><?= e($log['entity_type']) ?> <?= $log['entity_id'] ? '#' . (int) $log['entity_id'] : '' ?></td>
                            <td><code><?= e($log['ip_address']) ?></code></td>
                            <td><small><?= e($log['details_json']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
