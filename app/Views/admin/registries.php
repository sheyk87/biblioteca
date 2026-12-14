<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>Registro de Metadatos y Autoridades Controladas</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Para qué sirven los Metadatos y Autoridades?';
    $helpSummary = 'El Registro de Metadatos define el vocabulario Dublin Core / CRIS aceptado por el repositorio. Las Autoridades Controladas unifican nombres de autores, materias y ORCIDs para evitar duplicados.';
    $helpBullets = [
        'Puede <strong>editar o eliminar</strong> campos de metadatos (si no tienen valores asignados aún en los ítems).',
        'En la tabla inferior puede <strong>editar o eliminar Autoridades Controladas</strong> (ej. asociar un ORCID oficial a un docente UNaB o corregir un apellido).',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="stats-2col mt-md">
        <div class="card">
            <h2><?= $editField ? 'Editar Campo #' . (int) $editField['id'] : 'Registrar Campo de Metadatos' ?></h2>
            <form method="post" action="<?= e(url($editField ? '/admin/registries/field-update' : '/admin/registries/field')) ?>" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <?php if ($editField): ?>
                    <input type="hidden" name="id" value="<?= (int) $editField['id'] ?>">
                <?php else: ?>
                    <div class="form-group">
                        <label>Esquema</label>
                        <select name="schema_id">
                            <?php foreach ($schemas as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"><?= e($s['short_id']) ?> (<?= e($s['namespace_uri']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="form-grid-2">
                    <div class="form-group"><label>Elemento *</label><input type="text" name="element" required value="<?= e($editField['element'] ?? '') ?>" placeholder="Ej. relation"></div>
                    <div class="form-group"><label>Calificador</label><input type="text" name="qualifier" value="<?= e($editField['qualifier'] ?? '') ?>" placeholder="Ej. isreferencedby"></div>
                </div>
                <div class="form-group"><label>Nota de alcance</label><input type="text" name="scope_note" value="<?= e($editField['scope_note'] ?? '') ?>"></div>
                <div class="actions-row">
                    <button type="submit" class="btn btn-primary"><?= $editField ? 'Guardar Campo' : 'Agregar Campo' ?></button>
                    <?php if ($editField): ?><a href="<?= e(url('/admin/registries')) ?>" class="btn btn-outline">Cancelar</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2><?= $editAuthority ? 'Editar Autoridad #' . (int) $editAuthority['id'] : 'Agregar Autoridad Controlada' ?></h2>
            <form method="post" action="<?= e(url($editAuthority ? '/admin/registries/authority-update' : '/admin/registries/authority')) ?>" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <?php if ($editAuthority): ?>
                    <input type="hidden" name="id" value="<?= (int) $editAuthority['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Tipo de autoridad</label>
                    <select name="authority_type">
                        <?php foreach (['author' => 'Autor / Investigador', 'subject' => 'Materia / Descriptor', 'orcid' => 'ORCID', 'project' => 'Proyecto'] as $ak => $al): ?>
                            <option value="<?= $ak ?>" <?= ($editAuthority['authority_type'] ?? 'author') === $ak ? 'selected' : '' ?>><?= $al ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Valor canónico *</label><input type="text" name="canonical_value" required value="<?= e($editAuthority['canonical_value'] ?? '') ?>"></div>
                <div class="form-group"><label>ID Externo (ej. ORCID)</label><input type="text" name="external_id" value="<?= e($editAuthority['external_id'] ?? '') ?>"></div>
                <div class="actions-row">
                    <button type="submit" class="btn btn-primary"><?= $editAuthority ? 'Guardar Autoridad' : 'Registrar Autoridad' ?></button>
                    <?php if ($editAuthority): ?><a href="<?= e(url('/admin/registries')) ?>" class="btn btn-outline">Cancelar</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="stats-2col mt-md">
        <div>
            <?php
            $csvEntity = 'metadata_fields';
            $csvLabel = 'Campos de Metadatos';
            $csvReturnTo = '/admin/registries';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
        <div>
            <?php
            $csvEntity = 'authorities';
            $csvLabel = 'Autoridades Controladas';
            $csvReturnTo = '/admin/registries';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Autoridades Controladas (<?= count($authorities) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Tipo</th><th>Valor Canónico</th><th>ID Externo (ORCID/URI)</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($authorities as $au): ?>
                        <tr>
                            <td><span class="badge badge-type"><?= e($au['authority_type']) ?></span></td>
                            <td><strong><?= e($au['canonical_value']) ?></strong></td>
                            <td><code><?= e($au['external_id'] ?: '-') ?></code></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/registries?edit_authority=' . (int) $au['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                    <form method="post" action="<?= e(url('/admin/registries/authority-delete')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $au['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar esta autoridad controlada?">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Campos de Metadatos Registrados (<?= count($fields) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Clave Completa</th><th>Descripción</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($fields as $key => $f): ?>
                        <tr>
                            <td><code><?= e($key) ?></code></td>
                            <td><?= e($f['scope_note'] ?: '-') ?></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/registries?edit_field=' . (int) $f['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                    <form method="post" action="<?= e(url('/admin/registries/field-delete')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar campo de metadatos (solo si no tiene valores)?">Eliminar</button>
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
