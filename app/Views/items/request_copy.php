<?php use App\Core\Security; ?>
<div class="container section-pad narrow">
    <nav class="breadcrumbs">
        <a href="<?= e(url('/')) ?>">Inicio</a> /
        <a href="<?= e(url('/handle/' . $item['handle'])) ?>"><?= e(mb_strimwidth($item['title'], 0, 45, '...')) ?></a> /
        <span>Solicitar una copia</span>
    </nav>

    <div class="card">
        <h1>Solicitar una copia al autor (Request a Copy)</h1>
        <p class="muted">Documento: <strong><?= e($item['title']) ?></strong></p>
        <?php if (!empty($item['embargo_until'])): ?>
            <div class="alert alert-warning">Este documento se encuentra bajo embargo hasta el <strong><?= e($item['embargo_until']) ?></strong>. Puede solicitar una copia privada con fines de investigación.</div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/request-copy')) ?>" class="form-stack mt-md">
            <?= Security::csrfField() ?>
            <div class="form-group">
                <label>Archivo solicitado</label>
                <select name="bitstream_id">
                    <option value="">Todos los archivos del ítem</option>
                    <?php foreach ($bitstreams as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $selectedBitstreamId === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?> (<?= e(Security::formatBytes((int) $b['size_bytes'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nombre completo *</label>
                    <input type="text" name="requester_name" required>
                </div>
                <div class="form-group">
                    <label>Correo electrónico institucional o académico *</label>
                    <input type="email" name="requester_email" required>
                </div>
            </div>
            <div class="form-group">
                <label>Institución / Filiación</label>
                <input type="text" name="requester_affiliation" placeholder="Ej. Universidad Nacional Guillermo Brown">
            </div>
            <div class="form-group">
                <label>Justificación académica de la solicitud *</label>
                <textarea name="justification" rows="4" required placeholder="Explique brevemente el motivo académico o de investigación de su consulta..."></textarea>
            </div>
            <div class="actions-row">
                <button type="submit" class="btn btn-primary">Enviar solicitud</button>
                <a href="<?= e(url('/handle/' . $item['handle'])) ?>" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </div>
</div>
