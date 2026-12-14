<?php
use App\Core\Security;

$val = static fn (string $k, string $def = ''): string => (string) ($groupedMeta[$k][0]['text_value'] ?? $def);
$multi = static fn (string $k, string $sep = "\n"): string => implode($sep, array_column($groupedMeta[$k] ?? [], 'text_value'));
?>
<div class="container section-pad">
    <div class="section-head">
        <div>
            <h1>Editar Ítem #<?= (int) $item['id'] ?> <?= $item['handle'] ? '· hdl:' . e($item['handle']) : '' ?></h1>
            <p class="muted">Editor integral de metadatos Dublin Core / CRIS, colecciones, bitstreams y políticas de acceso.</p>
        </div>
        <div class="actions-row">
            <a href="<?= e(!empty($item['handle']) ? url('/handle/' . $item['handle']) : url('/items/' . (int) $item['id'])) ?>" class="btn btn-outline btn-sm">Ver registro público</a>
            <a href="<?= e(url('/admin/items')) ?>" class="btn btn-outline btn-sm">← Volver al listado</a>
        </div>
    </div>
    <?php require __DIR__ . '/_nav.php'; ?>

    <form method="post" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/edit')) ?>" class="card form-stack mt-md">
        <?= Security::csrfField() ?>
        <h2>1. Ubicación, Entidad y Política de Acceso</h2>
        <div class="form-grid-3">
            <div class="form-group">
                <label>Colección principal (Mover ítem)</label>
                <select name="owning_collection_id">
                    <?php foreach ($collections as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $item['owning_collection_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['community_name'] . ' → ' . $c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tipo de Entidad DSpace 10</label>
                <select name="entity_type">
                    <?php foreach (['Publication', 'Person', 'Project', 'OrgUnit'] as $et): ?>
                        <option value="<?= $et ?>" <?= $item['entity_type'] === $et ? 'selected' : '' ?>><?= $et ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Visibilidad en Discovery / OAI</label>
                <label class="checkbox-row mt-xs">
                    <input type="checkbox" name="discoverable" value="1" <?= (int) $item['discoverable'] === 1 ? 'checked' : '' ?>>
                    <span>Indexable y visible en búsquedas</span>
                </label>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label>Política de Acceso</label>
                <select name="access_level">
                    <?php foreach (['open' => 'Acceso Abierto', 'embargo' => 'Embargo Temporal', 'campus' => 'Solo Comunidad UNaB', 'restricted' => 'Restringido'] as $ak => $al): ?>
                        <option value="<?= $ak ?>" <?= $item['access_level'] === $ak ? 'selected' : '' ?>><?= $al ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Embargo hasta</label><input type="date" name="embargo_until" value="<?= e((string) ($item['embargo_until'] ?? '')) ?>"></div>
            <div class="form-group"><label>Motivo del embargo</label><input type="text" name="embargo_reason" value="<?= e((string) ($item['embargo_reason'] ?? '')) ?>"></div>
        </div>

        <h2 class="mt-md">2. Metadatos Dublin Core Calificado &amp; CRIS</h2>
        <div class="form-group"><label>Título principal (dc.title) *</label><input type="text" name="dc_title" required value="<?= e($val('dc.title', $item['title'])) ?>"></div>
        <div class="form-group"><label>Título alternativo (dc.title.alternative)</label><input type="text" name="dc_title_alternative" value="<?= e($val('dc.title.alternative')) ?>"></div>

        <div class="form-grid-2">
            <div class="form-group"><label>Autor(es) — uno por línea</label><textarea name="dc_authors" rows="3"><?= e($multi('dc.contributor.author')) ?></textarea></div>
            <div class="form-group"><label>Director(es) / Tutor(es) — uno por línea</label><textarea name="dc_advisors" rows="3"><?= e($multi('dc.contributor.advisor')) ?></textarea></div>
        </div>

        <div class="form-grid-3">
            <div class="form-group"><label>Fecha (dc.date.issued)</label><input type="text" name="dc_date_issued" value="<?= e($val('dc.date.issued')) ?>"></div>
            <div class="form-group"><label>Tipo (dc.type)</label><input type="text" name="dc_type" value="<?= e($val('dc.type')) ?>"></div>
            <div class="form-group"><label>Idioma (dc.language.iso)</label><input type="text" name="dc_language" value="<?= e($val('dc.language.iso', 'es')) ?>"></div>
        </div>

        <div class="form-group"><label>Materias (separadas por coma)</label><input type="text" name="dc_subjects" value="<?= e($multi('dc.subject', ', ')) ?>"></div>
        <div class="form-group"><label>Resumen (dc.description.abstract)</label><textarea name="dc_abstract" rows="4"><?= e($val('dc.description.abstract')) ?></textarea></div>

        <div class="form-grid-3">
            <div class="form-group"><label>Editorial (dc.publisher)</label><input type="text" name="dc_publisher" value="<?= e($val('dc.publisher', 'Universidad Nacional Guillermo Brown')) ?>"></div>
            <div class="form-group"><label>Derechos (dc.rights)</label><input type="text" name="dc_rights" value="<?= e($val('dc.rights')) ?>"></div>
            <div class="form-group"><label>DOI (dc.identifier.doi)</label><input type="text" name="dc_doi" value="<?= e($val('dc.identifier.doi')) ?>"></div>
        </div>

        <?php
        $curSpon = $val('dc.description.sponsorship');
        $curAff = $val('cris.person.affiliation');
        $curFunder = $val('cris.project.funder');
        $curStatus = $val('cris.project.status');
        $sponFound = false;
        $affFound = false;
        $funderFound = false;
        ?>
        <div class="form-grid-3">
            <div class="form-group">
                <label>Financiamiento (dc.description.sponsorship)</label>
                <select name="dc_sponsorship">
                    <option value="">-- Sin financiamiento / No aplica --</option>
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
            <div class="form-group"><label>ORCID (dc.identifier.orcid)</label><input type="text" name="dc_orcid" value="<?= e($val('dc.identifier.orcid')) ?>"></div>
            <div class="form-group">
                <label>Afiliación CRIS (cris.person.affiliation)</label>
                <select name="cris_affiliation">
                    <option value="">-- No aplica --</option>
                    <?php foreach ($academicUnits as $cat => $auRows): ?>
                        <optgroup label="<?= e($cat) ?>">
                            <?php foreach ($auRows as $au): ?>
                                <?php if ($curAff === $au['name']) $affFound = true; ?>
                                <option value="<?= e($au['name']) ?>" <?= $curAff === $au['name'] ? 'selected' : '' ?>><?= e($au['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                    <?php if ($curAff !== '' && !$affFound): ?>
                        <option value="<?= e($curAff) ?>" selected><?= e($curAff) ?> (valor previo)</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div class="form-grid-4">
            <div class="form-group"><label>Especialidad CRIS</label><input type="text" name="cris_specialty" value="<?= e($val('cris.person.specialty')) ?>"></div>
            <div class="form-group"><label>Código Proyecto CRIS</label><input type="text" name="cris_project_code" value="<?= e($val('cris.project.code')) ?>"></div>
            <div class="form-group">
                <label>Financiador Proyecto (cris.project.funder)</label>
                <select name="cris_project_funder">
                    <option value="">-- No aplica --</option>
                    <?php foreach ($fundingAgencies as $scope => $faRows): ?>
                        <optgroup label="<?= e($scope) ?>">
                            <?php foreach ($faRows as $fa): ?>
                                <?php if ($curFunder === $fa['name']) $funderFound = true; ?>
                                <option value="<?= e($fa['name']) ?>" <?= $curFunder === $fa['name'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                    <?php if ($curFunder !== '' && !$funderFound): ?>
                        <option value="<?= e($curFunder) ?>" selected><?= e($curFunder) ?> (valor previo)</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Estado Proyecto (cris.project.status)</label>
                <select name="cris_project_status">
                    <option value="">-- No aplica --</option>
                    <?php foreach (['En ejecución', 'Aprobado / Por iniciar', 'Finalizado', 'En evaluación'] as $stOpt): ?>
                        <option value="<?= e($stOpt) ?>" <?= $curStatus === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                    <?php endforeach; ?>
                    <?php if ($curStatus !== '' && !in_array($curStatus, ['En ejecución', 'Aprobado / Por iniciar', 'Finalizado', 'En evaluación'], true)): ?>
                        <option value="<?= e($curStatus) ?>" selected><?= e($curStatus) ?></option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Guardar Metadatos y Políticas</button>
        </div>
    </form>

    <div class="stats-2col mt-lg">
        <div class="card">
            <h2>3. Bitstreams Adjuntos (<?= count($bitstreams) ?>)</h2>
            <form method="post" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/bitstream-upload')) ?>" enctype="multipart/form-data" class="form-stack sub-upload-box card mt-sm">
                <?= Security::csrfField() ?>
                <div class="form-grid-2">
                    <div class="form-group"><label>Archivo *</label><input type="file" name="file" required></div>
                    <div class="form-group">
                        <label>Bundle</label>
                        <select name="bundle"><option value="ORIGINAL">ORIGINAL</option><option value="THUMBNAIL">THUMBNAIL</option><option value="TEXT">TEXT</option></select>
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Descripción</label><input type="text" name="description"></div>
                    <div class="form-group">
                        <label>Acceso del archivo</label>
                        <select name="bs_access_level"><option value="inherit">Heredar</option><option value="open">Abierto</option><option value="embargo">Embargo</option><option value="campus">Comunidad UNaB</option><option value="restricted">Restringido</option></select>
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary">Subir Archivo</button>
            </form>

            <div class="bitstream-list mt-sm">
                <?php foreach ($bitstreams as $bs): ?>
                    <div class="bitstream-row">
                        <div>
                            <span class="badge badge-type"><?= e($bs['bundle_name']) ?></span>
                            <strong><?= e($bs['name']) ?></strong>
                            <small class="muted"><?= e(Security::formatBytes((int) $bs['size_bytes'])) ?></small>
                        </div>
                        <form method="post" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/bitstream-delete')) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="bitstream_id" value="<?= (int) $bs['id'] ?>">
                            <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar este archivo físico?">Eliminar</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2>4. Colecciones Mapeadas</h2>
            <?php foreach ($mappedCollections as $mc): ?>
                <div class="mini-row">
                    <span><?= e($mc['name']) ?> <?= (int) $mc['id'] === (int) $item['owning_collection_id'] ? '(Principal)' : '' ?></span>
                    <?php if ((int) $mc['id'] !== (int) $item['owning_collection_id']): ?>
                        <form method="post" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/unmap-collection')) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="collection_id" value="<?= (int) $mc['id'] ?>">
                            <button type="submit" class="btn btn-xs btn-outline">Desvincular</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
