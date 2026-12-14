<?php
$totals = $stats['totals'];
$monthly = $stats['monthly'];
$maxVal = 10;
foreach ($monthly as $m) {
    $maxVal = max($maxVal, (int) $m['views'], (int) $m['downloads']);
}
?>
<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>Estadísticas del Repositorio</span></nav>

    <div class="page-header">
        <h1>Estadísticas de Uso e Impacto — UNaB Digital</h1>
        <p class="muted">Métricas agregadas de consultas, descargas y distribución académica (con anonimización de IP).</p>
    </div>

    <div class="kpi-row">
        <div class="card kpi-box"><strong><?= number_format((int) ($totals['total_items'] ?? 0)) ?></strong><span>Obras Archivadas</span></div>
        <div class="card kpi-box"><strong><?= number_format((int) ($totals['total_views'] ?? 0)) ?></strong><span>Vistas Totales</span></div>
        <div class="card kpi-box"><strong><?= number_format((int) ($totals['total_downloads'] ?? 0)) ?></strong><span>Descargas Totales</span></div>
        <div class="card kpi-box"><strong><?= number_format((int) ($totals['researchers'] ?? 0)) ?></strong><span>Perfiles CRIS</span></div>
    </div>

    <div class="card mt-lg">
        <h2>Evolución Mensual: Vistas vs. Descargas</h2>
        <div class="svg-chart-wrap">
            <svg viewBox="0 0 760 260" class="stats-svg" role="img" aria-label="Gráfico mensual de vistas y descargas">
                <?php
                $count = max(1, count($monthly));
                $barGroupW = 680 / $count;
                foreach ($monthly as $idx => $m):
                    $x = 50 + $idx * $barGroupW;
                    $vH = (int) round(((int) $m['views'] / $maxVal) * 180);
                    $dH = (int) round(((int) $m['downloads'] / $maxVal) * 180);
                    $barW = max(10, min(24, ($barGroupW - 14) / 2));
                ?>
                    <rect x="<?= $x ?>" y="<?= 210 - $vH ?>" width="<?= $barW ?>" height="<?= $vH ?>" rx="3" fill="#0B2545"></rect>
                    <rect x="<?= $x + $barW + 4 ?>" y="<?= 210 - $dH ?>" width="<?= $barW ?>" height="<?= $dH ?>" rx="3" fill="#1D63B8"></rect>
                    <text x="<?= $x + $barW ?>" y="232" text-anchor="middle" font-size="11" fill="#52606D"><?= e($m['period_ym']) ?></text>
                    <text x="<?= $x + $barW / 2 ?>" y="<?= 205 - $vH ?>" text-anchor="middle" font-size="10" fill="#0B2545"><?= (int) $m['views'] ?></text>
                    <text x="<?= $x + $barW + 4 + $barW / 2 ?>" y="<?= 205 - $dH ?>" text-anchor="middle" font-size="10" fill="#1D63B8"><?= (int) $m['downloads'] ?></text>
                <?php endforeach; ?>
                <line x1="40" y1="210" x2="735" y2="210" stroke="#CBD2D9" stroke-width="1"/>
            </svg>
            <div class="chart-legend">
                <span><i class="dot dot-navy"></i> Vistas de Registro</span>
                <span><i class="dot dot-blue"></i> Descargas de Bitstream</span>
            </div>
        </div>
    </div>

    <div class="stats-2col mt-lg">
        <div class="card">
            <h2>Producción por Departamento / Unidad</h2>
            <table class="data-table">
                <thead><tr><th>Unidad Académica</th><th>Obras</th><th>Descargas</th></tr></thead>
                <tbody>
                    <?php foreach ($stats['by_community'] as $bc): ?>
                        <tr>
                            <td><?= e($bc['unit_name']) ?></td>
                            <td><strong><?= (int) $bc['item_count'] ?></strong></td>
                            <td><?= number_format((int) $bc['downloads']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card">
            <h2>Distribución por Tipo Documental</h2>
            <table class="data-table">
                <thead><tr><th>Tipo (dc.type)</th><th>Cantidad</th></tr></thead>
                <tbody>
                    <?php foreach ($stats['by_type'] as $bt): ?>
                        <tr>
                            <td><?= e($bt['resource_type'] ?: 'Otro') ?></td>
                            <td><strong><?= (int) $bt['cnt'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Top 10 Documentos más Consultados</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Título</th><th>Tipo</th><th>Vistas</th><th>Descargas</th></tr></thead>
                <tbody>
                    <?php foreach ($stats['top_items'] as $ti): ?>
                        <tr>
                            <td><a href="<?= e(!empty($ti['handle']) ? url('/handle/' . $ti['handle']) : url('/items/' . $ti['id'])) ?>"><?= e($ti['title']) ?></a></td>
                            <td><?= e($ti['resource_type']) ?></td>
                            <td><?= number_format((int) $ti['views_count']) ?></td>
                            <td><strong><?= number_format((int) $ti['downloads_count']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
