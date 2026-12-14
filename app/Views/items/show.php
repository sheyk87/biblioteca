<?php
use App\Core\Security;

$handleUrl = !empty($item['handle']) ? full_url('/handle/' . $item['handle']) : full_url('/items/' . $item['id']);
$originalFiles = array_values(array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'ORIGINAL'));
$licenseFiles = array_values(array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'LICENSE'));
$thumbFiles = array_values(array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'THUMBNAIL'));

$firstPdf = null;
foreach ($originalFiles as $of) {
    if ($of['mime_type'] === 'application/pdf' && $of['policy']['allowed']) {
        $firstPdf = $of;
        break;
    }
}
?>
<div class="container section-pad">
    <nav class="breadcrumbs">
        <a href="<?= e(url('/')) ?>">Inicio</a>
        <?php foreach ($breadcrumbs as $bc): ?>
            / <a href="<?= e(url('/communities/' . $bc['id'])) ?>"><?= e($bc['name']) ?></a>
        <?php endforeach; ?>
        / <a href="<?= e(url('/collections/' . (int) $item['owning_collection_id'])) ?>"><?= e($item['collection_name']) ?></a>
        / <span><?= e(mb_strimwidth($item['title'], 0, 55, '...')) ?></span>
    </nav>

    <div class="item-detail-layout">
        <div class="item-main-col">
            <div class="card item-hero-card">
                <div class="item-badges">
                    <span class="badge badge-type"><?= e($item['entity_type'] === 'Publication' ? ($item['resource_type'] ?: 'Documento') : 'Entidad CRIS: ' . $item['entity_type']) ?></span>
                    <?php if ($item['access_level'] === 'embargo' && !empty($item['embargo_until']) && $item['embargo_until'] > date('Y-m-d')): ?>
                        <span class="badge badge-embargo">Embargado hasta <?= e($item['embargo_until']) ?></span>
                    <?php elseif ($item['access_level'] === 'campus'): ?>
                        <span class="badge badge-campus">Solo Comunidad UNaB</span>
                    <?php elseif ($item['access_level'] === 'restricted'): ?>
                        <span class="badge badge-restricted">Acceso Restringido</span>
                    <?php else: ?>
                        <span class="badge badge-open">Acceso Abierto</span>
                    <?php endif; ?>
                    <a href="<?= e(url(($fullView ? '?' : '?view=full'))) ?>" class="btn btn-xs btn-outline ml-auto">
                        <?= $fullView ? 'Vista Simple' : 'Mostrar registro completo de metadatos' ?>
                    </a>
                </div>

                <h1 class="item-detail-title"><?= e($item['title']) ?></h1>

                <?php if (!empty($groupedMeta['dc.title.alternative'])): ?>
                    <p class="muted"><?= e($groupedMeta['dc.title.alternative'][0]['text_value']) ?></p>
                <?php endif; ?>

                <?php if (!$fullView): ?>
                    <div class="meta-grid mt-md">
                        <?php if (!empty($groupedMeta['dc.contributor.author'])): ?>
                            <div class="meta-block">
                                <strong>Autor(es)</strong>
                                <div class="meta-links">
                                    <?php foreach ($groupedMeta['dc.contributor.author'] as $aut): ?>
                                        <a href="<?= e(url('/search?author=' . urlencode($aut['text_value']))) ?>"><?= e($aut['text_value']) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($groupedMeta['dc.contributor.advisor'])): ?>
                            <div class="meta-block">
                                <strong>Director(es) / Tutor(es)</strong>
                                <div><?= e(implode('; ', array_column($groupedMeta['dc.contributor.advisor'], 'text_value'))) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($groupedMeta['dc.date.issued'])): ?>
                            <div class="meta-block">
                                <strong>Fecha de publicación</strong>
                                <div><?= e($groupedMeta['dc.date.issued'][0]['text_value']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($groupedMeta['dc.publisher'])): ?>
                            <div class="meta-block">
                                <strong>Editorial / Institución</strong>
                                <div><?= e($groupedMeta['dc.publisher'][0]['text_value']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($groupedMeta['dc.identifier.orcid'])): ?>
                            <div class="meta-block">
                                <strong>ORCID</strong>
                                <div><span class="badge badge-open">iD <?= e($groupedMeta['dc.identifier.orcid'][0]['text_value']) ?></span></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($groupedMeta['cris.project.code'])): ?>
                            <div class="meta-block">
                                <strong>Código de Proyecto CRIS</strong>
                                <div><?= e($groupedMeta['cris.project.code'][0]['text_value']) ?> — <?= e($groupedMeta['cris.project.funder'][0]['text_value'] ?? '') ?></div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($groupedMeta['dc.description.abstract'])): ?>
                        <div class="abstract-box mt-md">
                            <h3>Resumen</h3>
                            <p><?= nl2br(e($groupedMeta['dc.description.abstract'][0]['text_value'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($groupedMeta['dc.subject'])): ?>
                        <div class="mt-md">
                            <strong>Materias / Palabras clave:</strong>
                            <div class="chip-list mt-xs">
                                <?php foreach ($groupedMeta['dc.subject'] as $sub): ?>
                                    <a href="<?= e(url('/search?subject=' . urlencode($sub['text_value']))) ?>" class="chip"><?= e($sub['text_value']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <h3 class="mt-md">Tabla Completa de Metadatos (Dublin Core / CRIS)</h3>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr><th>Campo</th><th>Valor</th><th>Idioma</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($metadataRows as $mr): ?>
                                    <tr>
                                        <td><code><?= e($mr['field_key']) ?></code></td>
                                        <td><?= e($mr['text_value']) ?></td>
                                        <td><?= e($mr['text_lang'] ?: '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bitstreams Section -->
            <div class="card mt-md">
                <h2>Archivos del Documento (Bitstreams)</h2>
                <?php if (empty($originalFiles)): ?>
                    <p class="muted">Este registro corresponde a una entidad descriptiva o no posee archivos adjuntos.</p>
                <?php else: ?>
                    <div class="bitstream-list">
                        <?php foreach ($originalFiles as $bs): ?>
                            <?php $pol = $bs['policy']; ?>
                            <div class="bitstream-row">
                                <div class="bs-info">
                                    <strong>📄 <?= e($bs['name']) ?></strong>
                                    <span class="muted">
                                        <?= e($bs['mime_type']) ?> · <?= e(Security::formatBytes((int) $bs['size_bytes'])) ?> · <?= (int) $bs['downloads_count'] ?> descargas
                                    </span>
                                    <span class="bs-hash" title="Hash de integridad SHA-256">SHA-256: <code><?= e(substr($bs['checksum_sha256'], 0, 16)) ?>…</code></span>
                                    <?php if (!empty($bs['description'])): ?>
                                        <small><?= e($bs['description']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="bs-actions">
                                    <?php if ($pol['allowed']): ?>
                                        <?php if ($bs['mime_type'] === 'application/pdf' || str_starts_with($bs['mime_type'], 'image/')): ?>
                                            <a href="<?= e(url('/bitstream/' . $bs['uuid'] . '/view')) ?>" target="_blank" class="btn btn-sm btn-outline">Ver en línea</a>
                                        <?php endif; ?>
                                        <a href="<?= e(url('/bitstream/' . $bs['uuid'] . '/download')) ?>" class="btn btn-sm btn-primary">Descargar</a>
                                    <?php else: ?>
                                        <span class="badge badge-embargo">
                                            <?= $pol['reason'] === 'embargoed' ? 'Embargado hasta ' . e($pol['embargo_until']) : ($pol['reason'] === 'campus_login_required' ? 'Requiere inicio de sesión UNaB' : 'Acceso Restringido') ?>
                                        </span>
                                        <?php if ($pol['reason'] === 'campus_login_required'): ?>
                                            <a href="<?= e(url('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'))) ?>" class="btn btn-sm btn-primary">Ingresar con cuenta UNaB</a>
                                        <?php else: ?>
                                            <a href="<?= e(url('/items/' . (int) $item['id'] . '/request-copy?bitstream=' . (int) $bs['id'])) ?>" class="btn btn-sm btn-accent">Solicitar copia</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($firstPdf): ?>
                    <div class="pdf-preview-wrap mt-md">
                        <div class="section-head">
                            <h3>Vista Previa Integrada</h3>
                            <a href="<?= e(url('/bitstream/' . $firstPdf['uuid'] . '/view')) ?>" target="_blank" class="btn btn-xs btn-outline">Abrir pantalla completa</a>
                        </div>
                        <iframe src="<?= e(url('/bitstream/' . $firstPdf['uuid'] . '/view')) ?>" title="Visor PDF UNaB Digital" class="pdf-iframe"></iframe>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CRIS Related Entities -->
            <?php if (!empty($related)): ?>
                <div class="card mt-md">
                    <h2>Relaciones CRIS (Investigadores, Proyectos y Publicaciones vinculadas)</h2>
                    <div class="related-grid">
                        <?php foreach ($related as $rel): ?>
                            <?php $rUrl = !empty($rel['handle']) ? url('/handle/' . $rel['handle']) : url('/items/' . $rel['id']); ?>
                            <a href="<?= e($rUrl) ?>" class="related-card">
                                <span class="badge badge-type"><?= e($rel['entity_type']) ?> · <?= e($rel['relation_type']) ?></span>
                                <strong><?= e($rel['title']) ?></strong>
                                <?php if (!empty($rel['issued_year'])): ?>
                                    <span class="muted"><?= e((string) $rel['issued_year']) ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <aside class="item-side-col">
            <div class="card">
                <?php if (!empty($thumbFiles) && $thumbFiles[0]['policy']['allowed']): ?>
                    <img src="<?= e(url('/bitstream/' . $thumbFiles[0]['uuid'] . '/view')) ?>" alt="Portada" class="side-thumb">
                <?php else: ?>
                    <div class="side-cover-box">
                        <div class="doc-cover-large">
                            <span>UNaB DIGITAL</span>
                            <strong><?= e($item['resource_type'] ?: $item['entity_type']) ?></strong>
                            <small><?= e((string) ($item['issued_year'] ?: date('Y'))) ?></small>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mt-md">
                    <strong>URI / Handle Permanente</strong>
                    <div class="copy-box mt-xs">
                        <input type="text" readonly value="<?= e($handleUrl) ?>" id="handleUriInput">
                        <button type="button" class="btn btn-xs btn-outline copy-btn" data-copy-target="handleUriInput">Copiar</button>
                    </div>
                </div>

                <div class="mt-md">
                    <strong>Colección principal</strong>
                    <p><a href="<?= e(url('/collections/' . (int) $item['owning_collection_id'])) ?>"><?= e($item['collection_name']) ?></a></p>
                    <?php if (count($mappedCollections) > 1): ?>
                        <strong>También en:</strong>
                        <ul>
                            <?php foreach ($mappedCollections as $mc): ?>
                                <?php if ((int) $mc['id'] !== (int) $item['owning_collection_id']): ?>
                                    <li><a href="<?= e(url('/collections/' . (int) $mc['id'])) ?>"><?= e($mc['name']) ?></a></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="mt-md stats-mini">
                    <div><strong><?= number_format((int) $item['views_count']) ?></strong><span>Visitas</span></div>
                    <div><strong><?= number_format((int) $item['downloads_count']) ?></strong><span>Descargas</span></div>
                </div>
            </div>

            <div class="card mt-md">
                <h3>Cómo citar este documento</h3>
                <div class="cite-tabs">
                    <button type="button" class="cite-tab active" data-cite="apa">APA 7</button>
                    <button type="button" class="cite-tab" data-cite="ieee">IEEE</button>
                    <button type="button" class="cite-tab" data-cite="mla">MLA</button>
                    <button type="button" class="cite-tab" data-cite="bibtex">BibTeX</button>
                </div>
                <textarea readonly rows="4" id="citationText" class="cite-box"
                    data-apa="<?= e($citations['apa']) ?>"
                    data-ieee="<?= e($citations['ieee']) ?>"
                    data-mla="<?= e($citations['mla']) ?>"
                    data-bibtex="<?= e($citations['bibtex']) ?>"><?= e($citations['apa']) ?></textarea>
                <div class="actions-row mt-xs">
                    <button type="button" class="btn btn-xs btn-primary copy-btn" data-copy-target="citationText">Copiar cita</button>
                    <a href="<?= e(url('/items/' . (int) $item['id'] . '/citation/bibtex')) ?>" class="btn btn-xs btn-outline">.BIB</a>
                    <a href="<?= e(url('/items/' . (int) $item['id'] . '/citation/ris')) ?>" class="btn btn-xs btn-outline">.RIS</a>
                </div>
            </div>

            <?php if (!empty($groupedMeta['dc.rights'])): ?>
                <div class="card mt-md">
                    <h3>Derechos y Licencia</h3>
                    <p class="muted"><?= e($groupedMeta['dc.rights'][0]['text_value']) ?></p>
                    <?php if (!empty($licenseFiles)): ?>
                        <a href="<?= e(url('/bitstream/' . $licenseFiles[0]['uuid'] . '/view')) ?>" target="_blank" class="btn btn-xs btn-outline mt-xs">Ver licencia de depósito</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
