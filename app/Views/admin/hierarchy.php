<?php use App\Core\Security; ?>
<div class="container section-pad">
    <h1>Administrar Comunidades y Colecciones</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Cómo funciona el ABM de Comunidades y Colecciones?';
    $helpSummary = 'En DSpace, el repositorio se organiza jerárquicamente: Comunidades (Departamentos) → Subcomunidades (Áreas/Carreras) → Colecciones (conjuntos de documentos con su propia licencia y flujo editorial).';
    $helpBullets = [
        '<strong>Editar:</strong> Haga clic en «Editar» en cualquier fila del árbol para cargar sus datos en el formulario superior (nombre, padre, descripción, texto introductorio, licencia o si usa revisión de 3 pasos).',
        '<strong>Flujo de revisión:</strong> Si marca «Habilitado (3 pasos)», los depósitos de estudiantes/docentes pasarán por Revisor → Editor → Aprobación. Si elige «Publicación directa», se archivan al instante.',
        '<strong>Eliminar:</strong> Por integridad referencial, solo pueden eliminarse comunidades o colecciones vacías sin ítems.',
    ];
    $helpGuideTab = 'admin';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="stats-2col mt-md">
        <div class="card">
            <h2><?= $editCommunity ? 'Editar Comunidad #' . (int) $editCommunity['id'] : 'Nueva Comunidad / Subcomunidad' ?></h2>
            <form method="post" action="<?= e(url($editCommunity ? '/admin/hierarchy/community-update' : '/admin/hierarchy/community')) ?>" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <?php if ($editCommunity): ?>
                    <input type="hidden" name="id" value="<?= (int) $editCommunity['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Comunidad Padre (opcional para subcomunidad)</label>
                    <select name="parent_id">
                        <option value="">-- Comunidad Principal (Nivel Raíz) --</option>
                        <?php foreach ($communities as $c): ?>
                            <?php if ($editCommunity && (int) $c['id'] === (int) $editCommunity['id']) continue; ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ($editCommunity && (int) $editCommunity['parent_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Nombre *</label><input type="text" name="name" required value="<?= e($editCommunity['name'] ?? '') ?>"></div>
                    <div class="form-group"><label>Orden visual</label><input type="number" name="sort_order" value="<?= e((string) ($editCommunity['sort_order'] ?? 0)) ?>"></div>
                </div>
                <div class="form-group"><label>Descripción breve</label><input type="text" name="short_description" value="<?= e($editCommunity['short_description'] ?? '') ?>"></div>
                <div class="form-group"><label>Texto introductorio</label><textarea name="introductory_text" rows="2"><?= e($editCommunity['introductory_text'] ?? '') ?></textarea></div>
                <div class="form-group"><label>Derechos / Copyright</label><input type="text" name="copyright_text" value="<?= e($editCommunity['copyright_text'] ?? 'Universidad Nacional Guillermo Brown (UNaB)') ?>"></div>
                <div class="actions-row">
                    <button type="submit" class="btn btn-primary"><?= $editCommunity ? 'Guardar Cambios' : 'Crear Comunidad' ?></button>
                    <?php if ($editCommunity): ?>
                        <a href="<?= e(url('/admin/hierarchy')) ?>" class="btn btn-outline">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2><?= $editCollection ? 'Editar Colección #' . (int) $editCollection['id'] : 'Nueva Colección' ?></h2>
            <form method="post" action="<?= e(url($editCollection ? '/admin/hierarchy/collection-update' : '/admin/hierarchy/collection')) ?>" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <?php if ($editCollection): ?>
                    <input type="hidden" name="id" value="<?= (int) $editCollection['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Comunidad perteneciente *</label>
                    <select name="community_id" required>
                        <?php foreach ($communities as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ($editCollection && (int) $editCollection['community_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= $c['parent_id'] ? '↳ ' : '' ?><?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Nombre de la Colección *</label><input type="text" name="name" required value="<?= e($editCollection['name'] ?? '') ?>"></div>
                <div class="form-group"><label>Descripción breve</label><input type="text" name="short_description" value="<?= e($editCollection['short_description'] ?? '') ?>"></div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Entidad por defecto</label>
                        <select name="default_entity_type">
                            <?php foreach (['Publication' => 'Publication', 'Person' => 'Person (CRIS)', 'Project' => 'Project (CRIS)', 'OrgUnit' => 'OrgUnit'] as $ek => $el): ?>
                                <option value="<?= $ek ?>" <?= ($editCollection['default_entity_type'] ?? 'Publication') === $ek ? 'selected' : '' ?>><?= $el ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Flujo editorial</label>
                        <select name="workflow_enabled">
                            <option value="1" <?= (int) ($editCollection['workflow_enabled'] ?? 1) === 1 ? 'selected' : '' ?>>Habilitado (3 pasos)</option>
                            <option value="0" <?= (int) ($editCollection['workflow_enabled'] ?? 1) === 0 ? 'selected' : '' ?>>Publicación directa</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Acceso por defecto</label>
                        <select name="default_access">
                            <?php foreach (['open' => 'Abierto', 'campus' => 'Comunidad UNaB', 'embargo' => 'Embargo', 'restricted' => 'Restringido'] as $ak => $al): ?>
                                <option value="<?= $ak ?>" <?= ($editCollection['default_access'] ?? 'open') === $ak ? 'selected' : '' ?>><?= $al ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Texto de licencia de depósito</label><textarea name="license_text" rows="2"><?= e($editCollection['license_text'] ?? '') ?></textarea></div>
                <div class="actions-row">
                    <button type="submit" class="btn btn-primary"><?= $editCollection ? 'Guardar Cambios' : 'Crear Colección' ?></button>
                    <?php if ($editCollection): ?>
                        <a href="<?= e(url('/admin/hierarchy')) ?>" class="btn btn-outline">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="stats-2col mt-md">
        <div>
            <?php
            $csvEntity = 'communities';
            $csvLabel = 'Comunidades y Subcomunidades';
            $csvReturnTo = '/admin/hierarchy';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
        <div>
            <?php
            $csvEntity = 'collections';
            $csvLabel = 'Colecciones';
            $csvReturnTo = '/admin/hierarchy';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Jerarquía Actual (Editar o Eliminar)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Nombre</th><th>Tipo</th><th>Handle</th><th>Configuración</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php
                    $printTree = static function (array $nodes, int $depth = 0) use (&$printTree): void {
                        foreach ($nodes as $n) {
                            ?>
                            <tr>
                                <td><?= str_repeat('— ', $depth) ?><strong><?= e($n['name']) ?></strong></td>
                                <td><?= $depth === 0 ? 'Comunidad' : 'Subcomunidad' ?></td>
                                <td><code><?= e($n['handle']) ?></code></td>
                                <td>Orden: <?= (int) $n['sort_order'] ?></td>
                                <td>
                                    <div class="actions-row">
                                        <a href="<?= e(url('/admin/hierarchy?edit_community=' . (int) $n['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                        <form method="post" action="<?= e(url('/admin/hierarchy/delete')) ?>">
                                            <?= Security::csrfField() ?>
                                            <input type="hidden" name="kind" value="community">
                                            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                            <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar esta comunidad? Solo es posible si no tiene ítems.">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            foreach ($n['collections'] as $col) {
                                ?>
                                <tr>
                                    <td><?= str_repeat('— ', $depth + 1) ?>📁 <?= e($col['name']) ?> (<?= (int) $col['item_count'] ?>)</td>
                                    <td>Colección</td>
                                    <td><code><?= e($col['handle']) ?></code></td>
                                    <td><?= (int) $col['workflow_enabled'] === 1 ? 'Flujo 3 pasos' : 'Directa' ?> · <?= e($col['default_access']) ?></td>
                                    <td>
                                        <div class="actions-row">
                                            <a href="<?= e(url('/admin/hierarchy?edit_collection=' . (int) $col['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                            <form method="post" action="<?= e(url('/admin/hierarchy/delete')) ?>">
                                                <?= Security::csrfField() ?>
                                                <input type="hidden" name="kind" value="collection">
                                                <input type="hidden" name="id" value="<?= (int) $col['id'] ?>">
                                                <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar esta colección?">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                            }
                            $printTree($n['children'], $depth + 1);
                        }
                    };
                    $printTree($tree);
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
