<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>CRIS UNaB</span></nav>

    <div class="card hero-sub-card">
        <span class="badge badge-type">DSpace 10.x · Fusión DSpace-CRIS</span>
        <h1>Sistema de Información de Investigación Actual (CRIS — UNaB)</h1>
        <p class="lead">Directorio integrado de investigadores, docentes, grupos de I+D y proyectos acreditados de la Universidad Nacional Guillermo Brown vinculados a su producción científica.</p>
    </div>

    <h2 class="mt-lg">Investigadores y Docentes UNaB (<?= count($researchers) ?>)</h2>
    <div class="comm-grid">
        <?php foreach ($researchers as $res): ?>
            <?php $rUrl = !empty($res['handle']) ? url('/handle/' . $res['handle']) : url('/items/' . $res['id']); ?>
            <a href="<?= e($rUrl) ?>" class="comm-card">
                <div class="comm-card-top">
                    <span class="badge badge-open"><?= (int) $res['linked_count'] ?> vinculaciones</span>
                    <?php if (!empty($res['orcid'])): ?>
                        <span class="badge badge-type">ORCID: <?= e($res['orcid']) ?></span>
                    <?php endif; ?>
                </div>
                <h3><?= e($res['title']) ?></h3>
                <p><strong><?= e($res['affiliation'] ?: 'UNaB') ?></strong></p>
                <p class="muted"><?= e($res['specialty'] ?: mb_strimwidth((string) $res['abstract_cache'], 0, 110, '...')) ?></p>
            </a>
        <?php endforeach; ?>
    </div>

    <h2 class="mt-lg">Proyectos de Investigación CyT — UNaB (<?= count($projects) ?>)</h2>
    <div class="comm-grid">
        <?php foreach ($projects as $proj): ?>
            <?php $pUrl = !empty($proj['handle']) ? url('/handle/' . $proj['handle']) : url('/items/' . $proj['id']); ?>
            <a href="<?= e($pUrl) ?>" class="comm-card">
                <div class="comm-card-top">
                    <span class="badge badge-campus"><?= e($proj['project_code'] ?: 'PROY-UNaB') ?></span>
                    <span class="badge badge-open"><?= e($proj['project_status'] ?: 'En ejecución') ?></span>
                </div>
                <h3><?= e($proj['title']) ?></h3>
                <p>Financiador: <strong><?= e($proj['project_funder'] ?: 'Secretaría de Investigación UNaB') ?></strong></p>
                <p class="muted"><?= (int) $proj['linked_count'] ?> publicaciones/investigadores asociados</p>
            </a>
        <?php endforeach; ?>
    </div>
</div>
