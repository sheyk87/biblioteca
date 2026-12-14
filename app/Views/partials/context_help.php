<?php
/** @var string $helpTitle */
/** @var string $helpSummary */
/** @var array $helpBullets */
/** @var string|null $helpGuideTab */
?>
<details class="context-help-box mt-sm">
    <summary>ℹ️ <?= e($helpTitle ?? '¿Para qué sirve esta pantalla y cómo usar sus opciones?') ?></summary>
    <div class="context-help-body">
        <?php if (!empty($helpSummary)): ?>
            <p><?= e($helpSummary) ?></p>
        <?php endif; ?>
        <?php if (!empty($helpBullets)): ?>
            <ul>
                <?php foreach ($helpBullets as $hb): ?>
                    <li><?= $hb ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="mt-xs">
            <a href="<?= e(url('/guia' . (!empty($helpGuideTab) ? '?tab=' . $helpGuideTab : ''))) ?>" class="btn btn-xs btn-outline">Ver instructivo completo en Guía y Manuales →</a>
        </p>
    </div>
</details>
