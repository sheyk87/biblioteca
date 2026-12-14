<?php use App\Core\Security; ?>
<div class="container section-pad narrow">
    <nav class="breadcrumbs"><a href="<?= e(url('/mydspace')) ?>">Mi DSpace</a> / <span>Nuevo Envío</span></nav>

    <div class="card">
        <h1>Iniciar Nuevo Depósito</h1>
        <p class="muted">Seleccione la colección UNaB donde desea depositar su tesis, trabajo final, artículo científico o dataset.</p>

        <form method="post" action="<?= e(url('/submit/start')) ?>" class="form-stack mt-md">
            <?= Security::csrfField() ?>
            <div class="form-group">
                <label for="collection_id">Colección de destino *</label>
                <select name="collection_id" id="collection_id" required>
                    <option value="">-- Seleccione una colección UNaB --</option>
                    <?php foreach ($collections as $col): ?>
                        <option value="<?= (int) $col['id'] ?>" <?= $preselected === (int) $col['id'] ? 'selected' : '' ?>>
                            <?= e($col['community_name']) ?> → <?= e($col['name']) ?>
                            <?= (int) $col['workflow_enabled'] === 1 ? ' (Con revisión editorial)' : ' (Directo)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="actions-row">
                <button type="submit" class="btn btn-primary">Comenzar Asistente de Envío →</button>
                <a href="<?= e(url('/mydspace')) ?>" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </div>
</div>
