<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>ABM de Organismos Financiadores CRIS</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Para qué sirve el catálogo controlado de Organismos Financiadores?';
    $helpSummary = 'Estandariza los organismos financiadores (UNaB, CONICET, FONCyT, CIC, etc.) para proyectos de investigación CRIS y becas en los envíos académicos.';
    $helpBullets = [
        'Alimenta los desplegables de <strong>Organismo Financiador</strong> en <em>Mi DSpace → Módulo CRIS</em>, en el Asistente de Envío y en el Editor de Ítems.',
        'Si renombra un organismo existente, el sistema sincroniza automáticamente el nombre en todos los proyectos CRIS y metadatos <code>dc.description.sponsorship</code> ya cargados.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="card mt-md">
        <h2><?= $editFunder ? 'Editar Organismo Financiador #' . (int) $editFunder['id'] : 'Agregar Organismo Financiador' ?></h2>
        <form method="post" action="<?= e(url('/admin/funders/save')) ?>" class="form-stack mt-sm">
            <?= Security::csrfField() ?>
            <?php if ($editFunder): ?>
                <input type="hidden" name="id" value="<?= (int) $editFunder['id'] ?>">
            <?php endif; ?>
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Ámbito *</label>
                    <select name="agency_scope" required>
                        <?php foreach ($scopes as $sc): ?>
                            <option value="<?= e($sc) ?>" <?= ($editFunder['agency_scope'] ?? '') === $sc ? 'selected' : '' ?>><?= e($sc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nombre Oficial *</label>
                    <input type="text" name="name" required value="<?= e($editFunder['name'] ?? '') ?>" placeholder="Ej. CONICET — Consejo Nacional de Investigaciones...">
                </div>
                <div class="form-group">
                    <label>Sigla / Acrónimo</label>
                    <input type="text" name="acronym" value="<?= e($editFunder['acronym'] ?? '') ?>" placeholder="Ej. CONICET">
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group"><label>Orden visual</label><input type="number" name="sort_order" value="<?= e((string) ($editFunder['sort_order'] ?? 10)) ?>"></div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="is_active">
                        <option value="1" <?= (int) ($editFunder['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Activo (visible en desplegables)</option>
                        <option value="0" <?= (int) ($editFunder['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Inactivo (oculto)</option>
                    </select>
                </div>
            </div>
            <div class="actions-row">
                <button type="submit" class="btn btn-primary"><?= $editFunder ? 'Guardar Cambios' : 'Agregar al Catálogo' ?></button>
                <?php if ($editFunder): ?><a href="<?= e(url('/admin/funders')) ?>" class="btn btn-outline">Cancelar edición</a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php
    $csvEntity = 'funders';
    $csvLabel = 'Organismos Financiadores CRIS';
    $csvReturnTo = '/admin/funders';
    require dirname(__DIR__) . '/partials/abm_csv_box.php';
    ?>

    <div class="card mt-lg">
        <h2>Catálogo Actual de Financiadores (<?= count($funders) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Ámbito</th><th>Nombre Oficial</th><th>Sigla</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($funders as $f): ?>
                        <tr>
                            <td><span class="badge badge-type"><?= e($f['agency_scope']) ?></span></td>
                            <td><strong><?= e($f['name']) ?></strong></td>
                            <td><code><?= e($f['acronym'] ?: '-') ?></code></td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/funders/toggle')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                    <button type="submit" class="btn btn-xs <?= (int) $f['is_active'] ? 'btn-primary' : 'btn-outline' ?>">
                                        <?= (int) $f['is_active'] ? 'Activo' : 'Inactivo' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/funders?edit=' . (int) $f['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                    <form method="post" action="<?= e(url('/admin/funders/delete')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar este organismo financiador?">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
