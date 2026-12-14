<?php
use App\Core\Security;

$val = static function (string $key, string $default = '') use ($groupedMeta): string {
    return (string) ($groupedMeta[$key][0]['text_value'] ?? $default);
};
$multiVal = static function (string $key, string $sep = "\n") use ($groupedMeta): string {
    return implode($sep, array_column($groupedMeta[$key] ?? [], 'text_value'));
};
$originalFiles = array_values(array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'ORIGINAL'));
$thumbFiles = array_values(array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'THUMBNAIL'));
?>
<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/mydspace')) ?>">Mi DSpace</a> / <span>Asistente de Depósito #<?= (int) $item['id'] ?></span></nav>

    <div class="card">
        <div class="section-head">
            <div>
                <span class="badge badge-type">Colección: <?= e($collection['name']) ?></span>
                <h1>Asistente de Envío DSpace</h1>
            </div>
            <a href="<?= e(url('/mydspace')) ?>" class="btn btn-outline btn-sm">Guardar y volver a Mi DSpace</a>
        </div>

        <?php if (!empty($wfLogs)): ?>
            <?php $lastLog = $wfLogs[0]; ?>
            <?php if ($lastLog['action'] === 'returned_to_author'): ?>
                <div class="alert alert-warning mt-sm">
                    <strong>Observación del revisor (<?= e($lastLog['actor_name']) ?>):</strong> <?= e($lastLog['comments']) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php
        $helpTitle = 'Guía rápida del Asistente de Envío (4 Pasos)';
        $helpSummary = 'Puede guardar sus metadatos en cualquier momento y retomar el borrador más tarde desde Mi DSpace.';
        $helpBullets = [
            '<strong>Paso 1 (Metadatos y Embargo):</strong> Complete título, autores (uno por línea como <code>Apellido, Nombre</code>), resumen y política de acceso (Abierto, Embargo Temporal hasta una fecha, o Solo Comunidad UNaB).',
            '<strong>Paso 2 (Archivos / Bitstreams):</strong> Suba el PDF principal en <code>ORIGINAL</code> y opcionalmente una portada en <code>THUMBNAIL</code>.',
            '<strong>Pasos 3 y 4 (Licencia y Depósito):</strong> Acepte la licencia institucional UNaB y confirme. Si la colección tiene revisión habilitada, pasará a la bandeja de Revisores.',
        ];
        $helpGuideTab = 'ejemplo';
        require dirname(__DIR__) . '/partials/context_help.php';
        ?>

        <div class="wizard-steps mt-md">
            <a href="?step=1" class="w-step <?= $step === '1' ? 'active' : '' ?>">1. Metadatos Dublin Core</a>
            <a href="?step=2" class="w-step <?= $step === '2' ? 'active' : '' ?>">2. Archivos y Embargos (<?= count($originalFiles) ?>)</a>
            <a href="?step=3" class="w-step <?= $step === '3' ? 'active' : '' ?>">3. Licencia UNaB</a>
            <a href="?step=4" class="w-step <?= $step === '4' ? 'active' : '' ?>">4. Verificación y Depósito</a>
        </div>

        <?php if ($step === '1'): ?>
            <form method="post" action="<?= e(url('/submit/' . (int) $item['id'] . '/metadata')) ?>" class="form-stack mt-md">
                <?= Security::csrfField() ?>
                <input type="hidden" name="next_step" value="2">

                <div class="form-group">
                    <label>Título principal (dc.title) *</label>
                    <input type="text" name="dc_title" required value="<?= e($val('dc.title') === 'Borrador sin título' ? '' : $val('dc.title')) ?>">
                </div>
                <div class="form-group">
                    <label>Título alternativo (dc.title.alternative)</label>
                    <input type="text" name="dc_title_alternative" value="<?= e($val('dc.title.alternative')) ?>">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Autor(es) — uno por línea (Apellido, Nombre) *</label>
                        <textarea name="dc_authors" rows="3" required data-authority-type="author" placeholder="Pérez, Juan&#10;Gómez, María"><?= e($multiVal('dc.contributor.author')) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Director(es) / Tutor(es) — uno por línea</label>
                        <textarea name="dc_advisors" rows="3" placeholder="Dr. Rodríguez, Carlos"><?= e($multiVal('dc.contributor.advisor')) ?></textarea>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Fecha de publicación (YYYY-MM-DD) *</label>
                        <input type="text" name="dc_date_issued" value="<?= e($val('dc.date.issued', date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo de documento (dc.type) *</label>
                        <select name="dc_type">
                            <?php foreach (['Tesis de Grado', 'Trabajo Final Integrador', 'Artículo Científico', 'Ponencia de Congreso', 'Libro / Capítulo', 'Dataset de Investigación', 'Documento Institucional', 'Material Didáctico'] as $t): ?>
                                <option value="<?= e($t) ?>" <?= $val('dc.type', 'Tesis de Grado') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Idioma (dc.language.iso)</label>
                        <select name="dc_language">
                            <option value="es" <?= $val('dc.language.iso', 'es') === 'es' ? 'selected' : '' ?>>Español (es)</option>
                            <option value="en" <?= $val('dc.language.iso') === 'en' ? 'selected' : '' ?>>Inglés (en)</option>
                            <option value="pt" <?= $val('dc.language.iso') === 'pt' ? 'selected' : '' ?>>Portugués (pt)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Materias / Palabras clave (separadas por coma)</label>
                    <input type="text" name="dc_subjects" value="<?= e($multiVal('dc.subject', ', ')) ?>" placeholder="Ciencia de Datos, Machine Learning, Almirante Brown">
                </div>

                <div class="form-group">
                    <label>Resumen / Abstract (dc.description.abstract) *</label>
                    <textarea name="dc_abstract" rows="5" required><?= e($val('dc.description.abstract')) ?></textarea>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Política de Acceso del Ítem</label>
                        <select name="access_level">
                            <option value="open" <?= $item['access_level'] === 'open' ? 'selected' : '' ?>>Acceso Abierto</option>
                            <option value="embargo" <?= $item['access_level'] === 'embargo' ? 'selected' : '' ?>>Embargo Temporal</option>
                            <option value="campus" <?= $item['access_level'] === 'campus' ? 'selected' : '' ?>>Solo Comunidad UNaB</option>
                            <option value="restricted" <?= $item['access_level'] === 'restricted' ? 'selected' : '' ?>>Restringido (bajo solicitud)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha fin de embargo (si aplica)</label>
                        <input type="date" name="embargo_until" value="<?= e((string) ($item['embargo_until'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Licencia / Derechos (dc.rights)</label>
                        <input type="text" name="dc_rights" value="<?= e($val('dc.rights', 'CC BY-NC-SA 4.0 Internacional')) ?>">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Vincular a Investigador CRIS UNaB (opcional)</label>
                        <select name="cris_researcher_id">
                            <option value="">-- Ninguno --</option>
                            <?php foreach ($researchers as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= e($r['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vincular a Proyecto CRIS UNaB (opcional)</label>
                        <select name="cris_project_id">
                            <option value="">-- Ninguno --</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= e($p['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group"><label>DOI / Identificador externo</label><input type="text" name="dc_doi" value="<?= e($val('dc.identifier.doi')) ?>"></div>
                    <?php $curSpon = $val('dc.description.sponsorship'); $sponFound = false; ?>
                    <div class="form-group">
                        <label>Organismo Financiador / Beca (dc.description.sponsorship)</label>
                        <select name="dc_sponsorship">
                            <option value="">-- Sin financiamiento externo / No aplica --</option>
                            <?php foreach ($fundingAgencies as $scope => $faRows): ?>
                                <optgroup label="<?= e($scope) ?>">
                                    <?php foreach ($faRows as $fa): ?>
                                        <?php if ($curSpon === $fa['name']) $sponFound = true; ?>
                                        <option value="<?= e($fa['name']) ?>" <?= $curSpon === $fa['name'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                            <?php if ($curSpon !== '' && !$sponFound): ?>
                                <option value="<?= e($curSpon) ?>" selected><?= e($curSpon) ?> (valor previo)</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <div class="actions-row">
                    <button type="submit" class="btn btn-primary">Guardar Metadatos y Continuar →</button>
                </div>
            </form>

        <?php elseif ($step === '2'): ?>
            <div class="mt-md">
                <h3>Subir Archivos (Bundles ORIGINAL / THUMBNAIL)</h3>
                <form method="post" action="<?= e(url('/submit/' . (int) $item['id'] . '/upload')) ?>" enctype="multipart/form-data" class="card sub-upload-box mt-sm">
                    <?= Security::csrfField() ?>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Archivo (PDF, CSV, TXT, XML, JSON, EPUB, PNG/JPG, MP3/MP4) *</label>
                            <input type="file" name="file" required>
                        </div>
                        <div class="form-group">
                            <label>Bundle DSpace</label>
                            <select name="bundle">
                                <option value="ORIGINAL">ORIGINAL (Documento principal)</option>
                                <option value="THUMBNAIL">THUMBNAIL (Portada / Imagen)</option>
                                <option value="TEXT">TEXT (Texto extraído)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Política del archivo</label>
                            <select name="bs_access_level">
                                <option value="inherit">Heredar política del ítem</option>
                                <option value="open">Acceso Abierto</option>
                                <option value="embargo">Embargo Temporal</option>
                                <option value="campus">Solo Comunidad UNaB</option>
                                <option value="restricted">Restringido</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid-2 mt-sm">
                        <div class="form-group"><label>Descripción del archivo</label><input type="text" name="description" placeholder="Ej. Tesis completa en PDF"></div>
                        <div class="form-group"><label>Embargo específico del archivo (opcional)</label><input type="date" name="bs_embargo_until"></div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-sm">Subir archivo</button>
                </form>

                <h3 class="mt-lg">Archivos adjuntos en este borrador</h3>
                <?php if (empty($bitstreams)): ?>
                    <p class="muted">No hay archivos subidos aún.</p>
                <?php else: ?>
                    <div class="bitstream-list mt-sm">
                        <?php foreach ($bitstreams as $bs): ?>
                            <div class="bitstream-row">
                                <div>
                                    <span class="badge badge-type"><?= e($bs['bundle_name']) ?></span>
                                    <strong><?= e($bs['name']) ?></strong>
                                    <span class="muted"><?= e($bs['mime_type']) ?> · <?= e(Security::formatBytes((int) $bs['size_bytes'])) ?></span>
                                </div>
                                <form method="post" action="<?= e(url('/submit/' . (int) $item['id'] . '/bitstream-delete')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="bitstream_id" value="<?= (int) $bs['id'] ?>">
                                    <button type="submit" class="btn btn-xs btn-danger">Quitar</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="actions-row mt-lg">
                    <a href="?step=1" class="btn btn-outline">← Volver a Metadatos</a>
                    <a href="?step=3" class="btn btn-primary">Continuar a Licencia →</a>
                </div>
            </div>

        <?php elseif ($step === '3'): ?>
            <div class="mt-md">
                <h3>Licencia de Distribución No Exclusiva — UNaB Digital</h3>
                <div class="license-box mt-sm"><?= nl2br(e($collection['license_text'] ?: 'Licencia Institucional UNaB')) ?></div>
                <div class="actions-row mt-lg">
                    <a href="?step=2" class="btn btn-outline">← Volver a Archivos</a>
                    <a href="?step=4" class="btn btn-primary">Ir a Verificación y Depósito →</a>
                </div>
            </div>

        <?php else: ?>
            <div class="mt-md">
                <h3>Resumen Final y Depósito</h3>
                <div class="card sub-upload-box mt-sm">
                    <p><strong>Título:</strong> <?= e($item['title']) ?></p>
                    <p><strong>Autores:</strong> <?= e($item['authors_cache'] ?: 'No especificados') ?></p>
                    <p><strong>Tipo:</strong> <?= e($item['resource_type'] ?: '-') ?> · <strong>Fecha:</strong> <?= e($item['issued_date'] ?: '-') ?></p>
                    <p><strong>Archivos originales:</strong> <?= count($originalFiles) ?> · <strong>Portadas:</strong> <?= count($thumbFiles) ?></p>
                </div>

                <form method="post" action="<?= e(url('/submit/' . (int) $item['id'] . '/deposit')) ?>" class="mt-md">
                    <?= Security::csrfField() ?>
                    <label class="checkbox-row">
                        <input type="checkbox" name="accept_license" value="1" required>
                        <span>Acepto la Licencia de Distribución Institucional de la Universidad Nacional Guillermo Brown (UNaB) y declaro que la obra es original.</span>
                    </label>
                    <div class="actions-row mt-md">
                        <a href="?step=3" class="btn btn-outline">← Revisar Licencia</a>
                        <button type="submit" class="btn btn-accent">Depositar envío definitivamente ✓</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
