<?php
use App\Core\Security;
/** @var string $csvEntity */
/** @var string $csvLabel */
/** @var string $csvReturnTo */
?>
<details class="csv-abm-box mt-md">
    <summary>📊 Importar / Exportar por CSV — <?= e($csvLabel) ?></summary>
    <div class="csv-abm-body">
        <div class="actions-row">
            <a href="<?= e(url('/admin/csv/' . $csvEntity . '/export')) ?>" class="btn btn-xs btn-outline">⬇ Exportar CSV actual</a>
            <a href="<?= e(url('/admin/csv/' . $csvEntity . '/export?template=1')) ?>" class="btn btn-xs btn-outline">📄 Descargar plantilla CSV</a>
        </div>
        <form method="post" action="<?= e(url('/admin/csv/' . $csvEntity . '/import')) ?>" enctype="multipart/form-data" class="inline-flex mt-sm">
            <?= Security::csrfField() ?>
            <input type="hidden" name="return_to" value="<?= e($csvReturnTo) ?>">
            <input type="file" name="csv_file" accept=".csv,text/csv" required>
            <button type="submit" class="btn btn-xs btn-accent">⬆ Importar CSV</button>
        </form>
        <p class="muted mt-xs"><small>Acepta UTF-8 delimitado por coma (<code>,</code>) o punto y coma (<code>;</code>). Si incluye un <code>id</code> o clave única existente, actualiza el registro; si lo deja vacío, crea uno nuevo.</small></p>
    </div>
</details>
