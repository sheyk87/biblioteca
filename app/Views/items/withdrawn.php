<div class="container section-pad narrow">
    <div class="card empty-state">
        <span class="badge badge-restricted">Registro Retirado (Withdrawn)</span>
        <h1 class="mt-sm"><?= e($item['title']) ?></h1>
        <p class="muted">El ítem con Handle <code><?= e($item['handle']) ?></code> ha sido retirado del acceso público del Repositorio Institucional UNaB Digital.</p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary mt-md">Volver al inicio</a>
    </div>
</div>
