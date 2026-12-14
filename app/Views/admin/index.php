<?php use App\Core\Security; ?>
<div class="container section-pad">
    <div class="section-head">
        <h1>Consola de Administración DSpace — UNaB Digital</h1>
        <a href="<?= e(url('/guia/manual.pdf')) ?>" class="btn btn-accent btn-sm">📥 Descargar Manual Completo PDF</a>
    </div>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = 'Panel General de Administración';
    $helpSummary = 'Desde aquí supervisa la estructura académica de la UNaB, el catálogo controlado de carreras, los ítems publicados, los usuarios/roles y la integridad del repositorio.';
    $helpBullets = [
        '<strong>Comunidades y Colecciones:</strong> Cree, edite o importe por CSV facultades/departamentos y sus colecciones.',
        '<strong>Unidades y Carreras / Financiadores CRIS:</strong> Administre las listas controladas (manualmente o por CSV).',
        '<strong>Ítems y Políticas:</strong> Edite metadatos completos, archivos, embargos, retiros (tombstone) o expurgos.',
        '<strong>Seguridad en Login:</strong> Desde la tarjeta inferior puede ocultar o mostrar las cuentas de prueba en <code>/login</code>.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="card mt-md">
        <h2>Configuración de Seguridad y Acceso (/login)</h2>
        <form method="post" action="<?= e(url('/admin/settings')) ?>" class="actions-row mt-sm">
            <?= Security::csrfField() ?>
            <label class="checkbox-row">
                <input type="checkbox" name="show_demo_accounts" value="1" <?= !empty($showDemoAccounts) ? 'checked' : '' ?>>
                <span>Mostrar la sección desplegable <strong>«Cuentas de prueba DSpace-UNaB»</strong> en la pantalla de Ingresar (<code>/login</code>)</span>
            </label>
            <button type="submit" class="btn btn-primary btn-sm">Guardar preferencia</button>
        </form>
        <p class="muted mt-xs">Recomendación: desmarque esta opción en entornos de producción institucional.</p>
    </div>

    <div class="kpi-row mt-md">
        <div class="card kpi-box"><strong><?= (int) ($stats['total_items'] ?? 0) ?></strong><span>Ítems Archivados</span></div>
        <div class="card kpi-box"><strong><?= (int) $pendingWf ?></strong><span>Envíos en Flujo</span></div>
        <div class="card kpi-box"><strong><?= (int) $pendingCopy ?></strong><span>Solicitudes de Copia</span></div>
        <div class="card kpi-box"><strong><?= (int) $totalUsers ?></strong><span>Usuarios (EPersons)</span></div>
        <div class="card kpi-box"><strong><?= (int) $totalUnits ?></strong><span>Unidades / Carreras</span></div>
        <div class="card kpi-box"><strong><?= (int) ($totalFunders ?? 0) ?></strong><span>Financiadores CRIS</span></div>
        <div class="card kpi-box"><strong><?= (int) $totalBitstreams ?></strong><span>Bitstreams Totales</span></div>
    </div>

    <div class="comm-grid mt-lg">
        <a href="<?= e(url('/admin/hierarchy')) ?>" class="comm-card">
            <h3>Comunidades y Colecciones</h3>
            <p>Cree y edite departamentos, subcomunidades, colecciones, licencias y flujo de revisión.</p>
        </a>
        <a href="<?= e(url('/admin/academic-units')) ?>" class="comm-card">
            <h3>Unidades Académicas y Carreras</h3>
            <p>Gestione la lista oficial controlada de carreras, departamentos y afiliaciones CRIS.</p>
        </a>
        <a href="<?= e(url('/admin/funders')) ?>" class="comm-card">
            <h3>Organismos Financiadores CRIS</h3>
            <p>Administre el catálogo controlado de financiadores (UNaB, CONICET, FONCyT, CIC, etc.).</p>
        </a>
        <a href="<?= e(url('/admin/items')) ?>" class="comm-card">
            <h3>Gestión de Ítems y Embargos</h3>
            <p>Edición completa Dublin Core/CRIS, bitstreams, políticas, mapeo, retiro o expurgo.</p>
        </a>
        <a href="<?= e(url('/admin/users')) ?>" class="comm-card">
            <h3>EPersons y Grupos (Roles)</h3>
            <p>Alta/edición de cuentas y asignación de roles DSpace (Revisor, Bibliotecario, CRIS, Auditor).</p>
        </a>
        <a href="<?= e(url('/admin/registries')) ?>" class="comm-card">
            <h3>Metadatos y Autoridades</h3>
            <p>Administre campos Dublin Core/CRIS y el catálogo controlado de autores/materias.</p>
        </a>
        <a href="<?= e(url('/admin/batch')) ?>" class="comm-card">
            <h3>Importación / Exportación CSV</h3>
            <p>Exporte todo el catálogo Dublin Core o importe registros masivamente.</p>
        </a>
        <a href="<?= e(url('/admin/curation')) ?>" class="comm-card">
            <h3>Curación SHA-256 y Auditoría</h3>
            <p>Verifique integridad de bitstreams, reconstruya índices Discovery y audite eventos.</p>
        </a>
        <a href="<?= e(url('/guia?tab=admin')) ?>" class="comm-card">
            <h3>📘 Manual del Administrador</h3>
            <p>Guía detallada menú por menú, matriz de roles/permisos y procedimientos operativos.</p>
        </a>
    </div>
</div>
