<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>ABM de Unidades Académicas y Carreras UNaB</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Para qué sirve el catálogo controlado de Unidades y Carreras?';
    $helpSummary = 'Evita errores tipográficos (ej. "Cs Datos", "Ciencias de datos") al obligar que los usuarios seleccionen su carrera o departamento desde una lista oficial administrada por la universidad.';
    $helpBullets = [
        'Las unidades marcadas como <strong>Activas</strong> aparecen agrupadas en el formulario de Registro (/register), Perfil (/profile) y creación de usuarios en Admin.',
        'Si renombra una carrera existente aquí, el sistema actualiza automáticamente el perfil de todos los usuarios vinculados.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="card mt-md">
        <h2><?= $editUnit ? 'Editar Unidad / Carrera #' . (int) $editUnit['id'] : 'Agregar Unidad Académica o Carrera' ?></h2>
        <form method="post" action="<?= e(url('/admin/academic-units/save')) ?>" class="form-stack mt-sm">
            <?= Security::csrfField() ?>
            <?php if ($editUnit): ?>
                <input type="hidden" name="id" value="<?= (int) $editUnit['id'] ?>">
            <?php endif; ?>
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Categoría *</label>
                    <select name="unit_type" required>
                        <?php foreach ($unitTypes as $ut): ?>
                            <option value="<?= e($ut) ?>" <?= ($editUnit['unit_type'] ?? '') === $ut ? 'selected' : '' ?>><?= e($ut) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nombre Oficial *</label>
                    <input type="text" name="name" required value="<?= e($editUnit['name'] ?? '') ?>" placeholder="Ej. Licenciatura en Ciencias de Datos">
                </div>
                <div class="form-group">
                    <label>Código / Sigla</label>
                    <input type="text" name="code" value="<?= e($editUnit['code'] ?? '') ?>" placeholder="Ej. LCD">
                </div>
            </div>
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Departamento Padre (opcional)</label>
                    <select name="parent_department">
                        <option value="">-- Ninguno / Nivel Central --</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= e($dept['name']) ?>" <?= ($editUnit['parent_department'] ?? '') === $dept['name'] ? 'selected' : '' ?>>
                                <?= e($dept['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Orden</label>
                    <input type="number" name="sort_order" value="<?= e((string) ($editUnit['sort_order'] ?? 10)) ?>">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="is_active">
                        <option value="1" <?= (int) ($editUnit['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Activa (visible al público)</option>
                        <option value="0" <?= (int) ($editUnit['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Inactiva (oculta)</option>
                    </select>
                </div>
            </div>
            <div class="actions-row">
                <button type="submit" class="btn btn-primary"><?= $editUnit ? 'Guardar Cambios' : 'Agregar al Catálogo' ?></button>
                <?php if ($editUnit): ?>
                    <a href="<?= e(url('/admin/academic-units')) ?>" class="btn btn-outline">Cancelar edición</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php
    $csvEntity = 'academic_units';
    $csvLabel = 'Unidades Académicas y Carreras';
    $csvReturnTo = '/admin/academic-units';
    require dirname(__DIR__) . '/partials/abm_csv_box.php';
    ?>

    <div class="card mt-lg">
        <h2>Catálogo Actual (<?= count($units) ?> registros)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Categoría</th><th>Nombre Oficial</th><th>Sigla</th><th>Departamento</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($units as $u): ?>
                        <tr>
                            <td><span class="badge badge-type"><?= e($u['unit_type']) ?></span></td>
                            <td><strong><?= e($u['name']) ?></strong></td>
                            <td><code><?= e($u['code'] ?: '-') ?></code></td>
                            <td><?= e($u['parent_department'] ?: '-') ?></td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/academic-units/toggle')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-xs <?= (int) $u['is_active'] ? 'btn-primary' : 'btn-outline' ?>">
                                        <?= (int) $u['is_active'] ? 'Activa' : 'Inactiva' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/academic-units?edit=' . (int) $u['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                    <form method="post" action="<?= e(url('/admin/academic-units/delete')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar esta unidad del catálogo?">Eliminar</button>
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
