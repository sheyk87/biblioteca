<?php
use App\Core\PolicyService;
use App\Core\Security;
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'UNaB Digital — Repositorio Institucional') ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('/public/img/icono.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('/public/img/icono.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/public/css/app.css')) ?>">
    <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
    <meta name="base-url" content="<?= e(url('/')) ?>">
</head>
<body>
<header class="unab-topbar">
    <div class="container topbar-inner">
        <div class="topbar-meta">
            <span>Universidad Nacional Guillermo Brown · Repositorio Institucional DSpace 10.x</span>
        </div>
        <div class="topbar-actions">
            <a href="<?= e(url('/oai-explorer')) ?>">OAI-PMH 2.0</a>
            <button type="button" id="themeToggle" class="theme-btn" title="Cambiar tema claro/oscuro">◐ Tema</button>
        </div>
    </div>
</header>

<nav class="unab-navbar">
    <div class="container nav-inner">
        <a href="<?= e(url('/')) ?>" class="brand">
            <img src="<?= e(url('/public/img/icono.png')) ?>" alt="Logo Universidad Nacional Guillermo Brown" class="brand-logo" width="44" height="44">
            <div>
                <span class="brand-title">UNaB Digital</span>
                <span class="brand-sub">Biblioteca &amp; Repositorio Institucional</span>
            </div>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Abrir menú">☰</button>

        <ul class="nav-links" id="navLinks">
            <li><a href="<?= e(url('/communities')) ?>">Comunidades</a></li>
            <li><a href="<?= e(url('/search')) ?>">Descubrir</a></li>
            <li><a href="<?= e(url('/browse?type=author')) ?>">Navegar</a></li>
            <li><a href="<?= e(url('/cris')) ?>">CRIS UNaB</a></li>
            <li><a href="<?= e(url('/statistics')) ?>">Estadísticas</a></li>
            <li><a href="<?= e(url('/guia')) ?>">📘 Guía y Manual</a></li>
            <?php if ($currentUser): ?>
                <li><a href="<?= e(url('/submit')) ?>" class="nav-cta">+ Depositar</a></li>
                <li><a href="<?= e(url('/mydspace')) ?>">Mi DSpace</a></li>
                <?php if (PolicyService::isAuditor($currentUser)): ?>
                    <li><a href="<?= e(url('/auditoria')) ?>">Auditoría</a></li>
                <?php endif; ?>
                <?php if (PolicyService::isAdmin($currentUser)): ?>
                    <li><a href="<?= e(url('/admin')) ?>" class="nav-admin">Admin</a></li>
                <?php endif; ?>
                <li class="nav-user-wrap">
                    <a href="<?= e(url('/profile')) ?>" class="nav-user-pill"><?= e($currentUser['first_name']) ?></a>
                    <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                        <?= Security::csrfField() ?>
                        <button type="submit" class="btn-link-logout">Salir</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="<?= e(url('/login')) ?>" class="btn btn-sm btn-primary">Ingresar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<main class="main-content">
    <?php if (!empty($flashes)): ?>
        <div class="container flash-stack">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert">
                    <span><?= e($f['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Cerrar">×</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="unab-footer">
    <div class="container footer-grid">
        <div>
            <div class="footer-brand-head">
                <img src="<?= e(url('/public/img/icono.png')) ?>" alt="UNaB" class="footer-logo" width="38" height="38">
                <h4>UNaB Digital — Repositorio Institucional</h4>
            </div>
            <p>Plataforma de acceso abierto inspirada en <strong>DSpace 10.x</strong> para preservar y difundir la producción académica, científica e histórica de la Universidad Nacional Guillermo Brown.</p>
            <p class="muted-light">Estándares: Dublin Core Calificado · CRIS · OAI-PMH 2.0 · Handle Persistente</p>
        </div>
        <div>
            <h4>Sedes UNaB</h4>
            <p><strong>Rectorado:</strong> Mitre 1399, Adrogué, Almirante Brown</p>
            <p><strong>Campus Quinta Rocca:</strong> Blas Parera 132, Burzaco</p>
            <p><strong>Contacto:</strong> info@unab.edu.ar · repositorio@unab.edu.ar</p>
        </div>
        <div>
            <h4>Explorar</h4>
            <ul class="footer-links">
                <li><a href="<?= e(url('/communities')) ?>">Comunidades y Colecciones</a></li>
                <li><a href="<?= e(url('/browse?type=title')) ?>">Índice por Título</a></li>
                <li><a href="<?= e(url('/browse?type=author')) ?>">Índice por Autor</a></li>
                <li><a href="<?= e(url('/oai-explorer')) ?>">Explorador OAI-PMH</a></li>
                <li><a href="<?= e(url('/statistics')) ?>">Indicadores de Uso</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>© <?= date('Y') ?> Universidad Nacional Guillermo Brown (UNaB) — Almirante Brown, Buenos Aires, Argentina.</span>
        </div>
    </div>
</footer>

<script src="<?= e(url('/public/js/app.js')) ?>"></script>
</body>
</html>
