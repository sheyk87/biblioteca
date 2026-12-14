<?php use App\Core\Security; ?>
<div class="container section-pad narrow">
    <div class="card auth-card">
        <img src="<?= e(url('/public/img/icono.png')) ?>" alt="UNaB Digital" class="auth-logo" width="56" height="56">
        <h1>Registro en UNaB Digital</h1>
        <p class="muted">Cree su perfil de autor/depositante de la Universidad Nacional Guillermo Brown.</p>

        <form method="post" action="<?= e(url('/register')) ?>" class="form-stack mt-md">
            <?= Security::csrfField() ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label>Apellido *</label>
                    <input type="text" name="last_name" required>
                </div>
            </div>
            <div class="form-group">
                <label>Correo electrónico *</label>
                <input type="email" name="email" required placeholder="nombre@unab.edu.ar">
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Departamento / Carrera UNaB *</label>
                    <select name="department" required>
                        <option value="">-- Seleccione su carrera o unidad --</option>
                        <?php foreach ($academicUnits as $cat => $items): ?>
                            <optgroup label="<?= e($cat) ?>">
                                <?php foreach ($items as $au): ?>
                                    <option value="<?= e($au['name']) ?>"><?= e($au['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>ORCID (opcional)</label>
                    <input type="text" name="orcid" placeholder="0000-0002-0000-0000">
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Contraseña (mín. 8 caracteres) *</label>
                    <input type="password" name="password" minlength="8" required>
                </div>
                <div class="form-group">
                    <label>Confirmar contraseña *</label>
                    <input type="password" name="password_confirm" minlength="8" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Crear cuenta institucional</button>
        </form>
    </div>
</div>
