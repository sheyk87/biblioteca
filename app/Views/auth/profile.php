<?php use App\Core\Security; ?>
<div class="container section-pad narrow">
    <div class="card">
        <h1>Mi Perfil — <?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
        <p class="muted">Correo: <code><?= e($user['email']) ?></code> · Grupos DSpace: <?= e(implode(', ', $user['groups'])) ?></p>

        <form method="post" action="<?= e(url('/profile')) ?>" class="form-stack mt-md">
            <?= Security::csrfField() ?>
            <div class="form-grid-2">
                <div class="form-group"><label>Nombre</label><input type="text" name="first_name" value="<?= e($user['first_name']) ?>" required></div>
                <div class="form-group"><label>Apellido</label><input type="text" name="last_name" value="<?= e($user['last_name']) ?>" required></div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Departamento / Carrera UNaB *</label>
                    <select name="department" required>
                        <option value="">-- Seleccione su carrera o unidad --</option>
                        <?php foreach ($academicUnits as $cat => $items): ?>
                            <optgroup label="<?= e($cat) ?>">
                                <?php foreach ($items as $au): ?>
                                    <option value="<?= e($au['name']) ?>" <?= ($user['department'] ?? '') === $au['name'] ? 'selected' : '' ?>>
                                        <?= e($au['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Identificador ORCID</label><input type="text" name="orcid" value="<?= e($user['orcid'] ?? '') ?>"></div>
            </div>
            <div class="form-group">
                <label>Nueva contraseña (dejar vacío para mantener la actual)</label>
                <input type="password" name="new_password" minlength="8">
            </div>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
</div>
