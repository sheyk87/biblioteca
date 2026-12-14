<?php
use App\Core\Security;

$editUserGroups = $editUser ? ($userGroups[(int) $editUser['id']] ?? []) : [];
$slugToId = [];
foreach ($groups as $g) {
    $slugToId[$g['slug']] = (int) $g['id'];
}
?>
<div class="container section-pad">
    <h1>EPersons (Usuarios) y Grupos DSpace</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php
    $helpTitle = '¿Cómo se asignan los roles y cómo funciona el registro de usuarios?';
    $helpSummary = 'Todo usuario que se registra por sí mismo en /register entra automáticamente en "authenticated" y "submitters" (rol Estudiante / Depositante). Los demás roles (Revisor, Bibliotecario, Investigador CRIS, Auditor o Admin) los asigna el Administrador aquí.';
    $helpBullets = [
        '<strong>Atajos de Rol:</strong> Al crear o editar un usuario en el formulario superior, puede hacer clic en los botones rápidos (Estudiante, Investigador CRIS, Revisor, Bibliotecario, Auditor, Admin) para marcar automáticamente los grupos DSpace correspondientes.',
        '<strong>Carrera / Departamento controlado:</strong> Se selecciona obligatoriamente desde el catálogo administrado en «Unidades y Carreras».',
        '<strong>Grupos Personalizados:</strong> En la parte inferior puede crear o editar grupos adicionales (ej. por departamento o cátedra).',
    ];
    $helpGuideTab = 'roles';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <div class="card mt-md">
        <h2><?= $editUser ? 'Editar Usuario EPerson #' . (int) $editUser['id'] : 'Crear Nuevo Usuario EPerson' ?></h2>
        <form method="post" action="<?= e(url('/admin/users/save')) ?>" class="form-stack mt-sm" id="adminUserForm">
            <?= Security::csrfField() ?>
            <?php if ($editUser): ?>
                <input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>">
            <?php endif; ?>

            <div class="form-grid-3">
                <div class="form-group"><label>Nombre *</label><input type="text" name="first_name" required value="<?= e($editUser['first_name'] ?? '') ?>"></div>
                <div class="form-group"><label>Apellido *</label><input type="text" name="last_name" required value="<?= e($editUser['last_name'] ?? '') ?>"></div>
                <div class="form-group"><label>Correo electrónico *</label><input type="email" name="email" required value="<?= e($editUser['email'] ?? '') ?>"></div>
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Departamento / Carrera UNaB *</label>
                    <select name="department" required>
                        <option value="">-- Seleccione unidad o carrera --</option>
                        <?php foreach ($academicUnits as $cat => $items): ?>
                            <optgroup label="<?= e($cat) ?>">
                                <?php foreach ($items as $au): ?>
                                    <option value="<?= e($au['name']) ?>" <?= ($editUser['department'] ?? '') === $au['name'] ? 'selected' : '' ?>>
                                        <?= e($au['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>ORCID (opcional)</label><input type="text" name="orcid" value="<?= e($editUser['orcid'] ?? '') ?>" placeholder="0000-0002-0000-0000"></div>
                <div class="form-group">
                    <label><?= $editUser ? 'Nueva contraseña (opcional)' : 'Contraseña inicial (mín. 8 caracteres) *' ?></label>
                    <input type="password" name="password" minlength="8" <?= $editUser ? '' : 'required' ?>>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Perfiles rápidos (aplicar preset de grupos)</label>
                    <div class="actions-row">
                        <button type="button" class="btn btn-xs btn-outline role-preset-btn" data-slugs="authenticated,submitters">Estudiante</button>
                        <button type="button" class="btn btn-xs btn-outline role-preset-btn" data-slugs="authenticated,submitters,investigadores_cris">Docente CRIS</button>
                        <button type="button" class="btn btn-xs btn-outline role-preset-btn" data-slugs="authenticated,submitters,reviewers">Revisor Paso 1</button>
                        <button type="button" class="btn btn-xs btn-outline role-preset-btn" data-slugs="authenticated,submitters,reviewers,metadata_editors">Bibliotecario / Editor</button>
                        <button type="button" class="btn btn-xs btn-outline role-preset-btn" data-slugs="authenticated,auditores">Auditor</button>
                        <button type="button" class="btn btn-xs btn-accent role-preset-btn" data-slugs="authenticated,administrators,submitters,reviewers,metadata_editors,investigadores_cris,auditores" data-admin="1">Admin Total</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Estado y privilegio raíz</label>
                    <div class="actions-row">
                        <label class="chk-pill"><input type="checkbox" name="can_log_in" value="1" <?= (int) ($editUser['can_log_in'] ?? 1) === 1 ? 'checked' : '' ?>> Puede iniciar sesión</label>
                        <label class="chk-pill"><input type="checkbox" name="is_admin" id="adminUserIsAdmin" value="1" <?= (int) ($editUser['is_admin'] ?? 0) === 1 ? 'checked' : '' ?>> Es Administrador General</label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Grupos DSpace asignados</label>
                <div class="group-check-form">
                    <?php foreach ($groups as $g): ?>
                        <?php if ($g['slug'] === 'anonymous') continue; ?>
                        <label class="chk-pill">
                            <input type="checkbox" name="group_ids[]" class="user-group-chk" data-slug="<?= e($g['slug']) ?>" value="<?= (int) $g['id'] ?>"
                                <?= in_array((int) $g['id'], $editUserGroups, true) || (!$editUser && in_array($g['slug'], ['authenticated', 'submitters'], true)) ? 'checked' : '' ?>>
                            <span><?= e($g['name']) ?> (<code><?= e($g['slug']) ?></code>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="actions-row">
                <button type="submit" class="btn btn-primary"><?= $editUser ? 'Guardar Cambios del Usuario' : 'Crear Usuario' ?></button>
                <?php if ($editUser): ?>
                    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline">Cancelar edición</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="stats-2col mt-md">
        <div>
            <?php
            $csvEntity = 'epersons';
            $csvLabel = 'Usuarios (EPersons)';
            $csvReturnTo = '/admin/users';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
        <div>
            <?php
            $csvEntity = 'groups';
            $csvLabel = 'Grupos DSpace';
            $csvReturnTo = '/admin/users';
            require dirname(__DIR__) . '/partials/abm_csv_box.php';
            ?>
        </div>
    </div>

    <div class="card mt-lg">
        <h2>Listado de EPersons (<?= count($users) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Usuario</th><th>Correo / ORCID</th><th>Estado</th><th>Grupos DSpace</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $ug = $userGroups[(int) $u['id']] ?? []; ?>
                        <tr>
                            <td><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong><br><small class="muted"><?= e($u['department'] ?? '') ?></small></td>
                            <td><code><?= e($u['email']) ?></code><br><small><?= e($u['orcid'] ?? '') ?></small></td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/users/toggle')) ?>" class="actions-row">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" name="field" value="can_log_in" class="btn btn-xs <?= (int) $u['can_log_in'] ? 'btn-primary' : 'btn-danger' ?>">
                                        <?= (int) $u['can_log_in'] ? 'Activo' : 'Bloqueado' ?>
                                    </button>
                                    <button type="submit" name="field" value="is_admin" class="btn btn-xs <?= (int) $u['is_admin'] ? 'btn-accent' : 'btn-outline' ?>">
                                        <?= (int) $u['is_admin'] ? 'Admin' : 'Normal' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/users/group')) ?>" class="group-check-form">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <?php foreach ($groups as $g): ?>
                                        <?php if ($g['slug'] === 'anonymous') continue; ?>
                                        <label class="chk-pill">
                                            <input type="checkbox" name="group_ids[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $ug, true) ? 'checked' : '' ?>>
                                            <span><?= e($g['slug']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-xs btn-outline">Guardar grupos</button>
                                </form>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('/admin/users?edit_user=' . (int) $u['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                    <form method="post" action="<?= e(url('/admin/users/delete')) ?>">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar este usuario EPerson?">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="stats-2col mt-lg">
        <div class="card">
            <h2><?= $editGroup ? 'Editar Grupo #' . (int) $editGroup['id'] : 'Crear Grupo Personalizado' ?></h2>
            <form method="post" action="<?= e(url('/admin/users/group-save')) ?>" class="form-stack mt-sm">
                <?= Security::csrfField() ?>
                <?php if ($editGroup): ?>
                    <input type="hidden" name="id" value="<?= (int) $editGroup['id'] ?>">
                <?php else: ?>
                    <div class="form-group"><label>Slug identificador (sin espacios)</label><input type="text" name="slug" placeholder="ej. comite_tesis_datos"></div>
                <?php endif; ?>
                <div class="form-group"><label>Nombre del Grupo *</label><input type="text" name="name" required value="<?= e($editGroup['name'] ?? '') ?>"></div>
                <div class="form-group"><label>Descripción de permisos</label><input type="text" name="description" value="<?= e($editGroup['description'] ?? '') ?>"></div>
                <div class="actions-row">
                    <button type="submit" class="btn btn-primary"><?= $editGroup ? 'Guardar Grupo' : 'Crear Grupo' ?></button>
                    <?php if ($editGroup): ?><a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline">Cancelar</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Grupos DSpace del Repositorio</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Slug</th><th>Nombre / Descripción</th><th>Acción</th></tr></thead>
                    <tbody>
                        <?php foreach ($groups as $g): ?>
                            <tr>
                                <td><code><?= e($g['slug']) ?></code> <?= (int) $g['is_system'] ? '<span class="badge badge-muted">Sistema</span>' : '' ?></td>
                                <td><strong><?= e($g['name']) ?></strong><br><small class="muted"><?= e($g['description'] ?? '') ?></small></td>
                                <td>
                                    <div class="actions-row">
                                        <a href="<?= e(url('/admin/users?edit_group=' . (int) $g['id'])) ?>" class="btn btn-xs btn-outline">Editar</a>
                                        <?php if ((int) $g['is_system'] === 0): ?>
                                            <form method="post" action="<?= e(url('/admin/users/group-delete')) ?>">
                                                <?= Security::csrfField() ?>
                                                <input type="hidden" name="group_id" value="<?= (int) $g['id'] ?>">
                                                <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar grupo personalizado?">Eliminar</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
