<div class="container section-pad">
    <div class="section-head">
        <div>
            <h1>Panel de Auditoría Institucional (Solo Lectura)</h1>
            <p class="muted">Supervisión independiente de trazabilidad editorial, cambios de políticas, accesos y preservación SHA-256.</p>
        </div>
        <a href="<?= e(url('/auditoria/export-csv')) ?>" class="btn btn-primary">Exportar Reporte Auditoría CSV</a>
    </div>

    <?php
    $helpTitle = '¿Qué funciones cumple el rol Auditor Institucional?';
    $helpSummary = 'El Auditor Institucional posee acceso de solo lectura (sin capacidad de alterar metadatos, borrar ítems ni modificar permisos) para garantizar transparencia y control interno.';
    $helpBullets = [
        'Inspecciona el <strong>Registro Inmutable de Auditoría</strong> (inicios de sesión, cambios de roles, retiros, expurgos y ediciones).',
        'Audita el <strong>Historial Editorial (Workflow Logs)</strong>: quién revisó, quién devolvió observaciones y quién aprobó cada publicación.',
        'Verifica el <strong>Estado de Integridad SHA-256</strong> de todos los bitstreams preservados y exporta reportes en CSV.',
    ];
    $helpGuideTab = 'roles';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="kpi-row mt-md">
        <div class="card kpi-box"><strong><?= (int) ($bitstreamHealth['total'] ?? 0) ?></strong><span>Bitstreams Totales</span></div>
        <div class="card kpi-box"><strong><?= (int) ($bitstreamHealth['ok_count'] ?? 0) ?></strong><span>Íntegros SHA-256</span></div>
        <div class="card kpi-box"><strong><?= (int) ($bitstreamHealth['missing_count'] ?? 0) + (int) ($bitstreamHealth['mismatch_count'] ?? 0) ?></strong><span>Incidencias Fixity</span></div>
        <div class="card kpi-box"><strong><?= count($workflowLogs) ?></strong><span>Eventos Editoriales</span></div>
    </div>

    <?php if (!empty($badBitstreams)): ?>
        <div class="card mt-md">
            <h2>Alertas de Integridad de Archivos</h2>
            <table class="data-table">
                <thead><tr><th>Archivo</th><th>Ítem</th><th>Estado</th><th>Última Verificación</th></tr></thead>
                <tbody>
                    <?php foreach ($badBitstreams as $bb): ?>
                        <tr>
                            <td><?= e($bb['name']) ?></td>
                            <td><?= e($bb['title']) ?></td>
                            <td><span class="badge badge-embargo"><?= e($bb['checksum_status']) ?></span></td>
                            <td><?= e($bb['checksum_verified_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="card mt-lg">
        <div class="section-head">
            <h2>Registro de Auditoría del Sistema (<?= count($auditLogs) ?>)</h2>
            <form method="get" action="<?= e(url('/auditoria')) ?>" class="scoped-search">
                <input type="text" name="action" value="<?= e($actionFilter) ?>" placeholder="Filtrar acción (ej. item_, login_, eperson_)...">
                <button type="submit" class="btn btn-sm btn-outline">Filtrar</button>
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Actor</th><th>Acción</th><th>Entidad</th><th>IP</th><th>Detalle</th></tr></thead>
                <tbody>
                    <?php foreach ($auditLogs as $log): ?>
                        <tr>
                            <td><?= e($log['created_at']) ?></td>
                            <td><?= e($log['actor_name'] ?: 'Sistema / Anónimo') ?><br><small class="muted"><?= e($log['actor_email'] ?? '') ?></small></td>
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

    <div class="card mt-lg">
        <h2>Trazabilidad del Flujo Editorial (Workflow Logs)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Fecha</th><th>Ítem</th><th>Paso</th><th>Acción</th><th>Actor</th><th>Comentarios</th></tr></thead>
                <tbody>
                    <?php foreach ($workflowLogs as $wl): ?>
                        <tr>
                            <td><?= e($wl['created_at']) ?></td>
                            <td>
                                <a href="<?= e(!empty($wl['handle']) ? url('/handle/' . $wl['handle']) : url('/items/' . (int) $wl['item_id'])) ?>">
                                    <?= e(mb_strimwidth($wl['item_title'], 0, 50, '...')) ?>
                                </a>
                            </td>
                            <td><code><?= e($wl['step_name']) ?></code></td>
                            <td><span class="badge badge-type"><?= e($wl['action']) ?></span></td>
                            <td><?= e($wl['actor_name']) ?></td>
                            <td><?= e($wl['comments'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
