<?php use App\Core\Security; ?>
<div class="container section-pad narrow">
    <div class="card auth-card">
        <img src="<?= e(url('/public/img/icono.png')) ?>" alt="UNaB Digital" class="auth-logo" width="56" height="56">
        <h1>Ingresar a UNaB Digital</h1>
        <p class="muted">Acceda con su cuenta institucional para depositar obras, consultar material exclusivo de la comunidad UNaB o revisar envíos.</p>

        <form method="post" action="<?= e(url('/login')) ?>" class="form-stack mt-md">
            <?= Security::csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" required autofocus placeholder="usuario@unab.edu.ar">
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Iniciar sesión</button>
        </form>

        <p class="mt-md text-center muted">
            ¿Eres estudiante o docente UNaB sin cuenta? <a href="<?= e(url('/register')) ?>">Regístrate aquí</a>
        </p>

        <?php if (!empty($showDemoAccounts)): ?>
            <details class="mt-md demo-accounts">
                <summary>Cuentas de prueba DSpace-UNaB (para evaluación)</summary>
                <table class="data-table mt-xs">
                    <thead><tr><th>Rol DSpace</th><th>Correo</th><th>Contraseña</th></tr></thead>
                    <tbody>
                        <tr><td>Administrador</td><td><code>admin@unab.edu.ar</code></td><td><code>AdminUNaB2026!</code></td></tr>
                        <tr><td>Bibliotecario / Editor (Pasos 1-3)</td><td><code>biblioteca@unab.edu.ar</code></td><td><code>BiblioUNaB2026!</code></td></tr>
                        <tr><td>Revisor Académico (Paso 1)</td><td><code>revisor@unab.edu.ar</code></td><td><code>RevisorUNaB2026!</code></td></tr>
                        <tr><td>Docente Investigador CRIS</td><td><code>investigador@unab.edu.ar</code></td><td><code>InvestUNaB2026!</code></td></tr>
                        <tr><td>Estudiante UNaB</td><td><code>estudiante@unab.edu.ar</code></td><td><code>EstudUNaB2026!</code></td></tr>
                        <tr><td>Auditor Institucional (Solo Lectura)</td><td><code>auditor@unab.edu.ar</code></td><td><code>AuditorUNaB2026!</code></td></tr>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </div>
</div>
