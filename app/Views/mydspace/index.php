<?php
use App\Core\PolicyService;
use App\Core\Security;
?>
<div class="container section-pad">
    <div class="section-head">
        <div>
            <h1>Mi DSpace — Panel de Trabajo UNaB</h1>
            <p class="muted">Gestione sus borradores, envíos en revisión, tareas editoriales asignadas, entidades CRIS y solicitudes de copia.</p>
        </div>
        <a href="<?= e(url('/submit')) ?>" class="btn btn-primary">+ Iniciar Nuevo Envío</a>
    </div>

    <?php
    $helpTitle = '¿Qué puedo hacer en Mi DSpace según mi rol?';
    $helpSummary = 'Mi DSpace adapta automáticamente las secciones visibles según los grupos asignados a su usuario.';
    $helpBullets = [
        '<strong>Estudiante / Autor:</strong> Inicia envíos (+ Iniciar Nuevo Envío), retoma borradores, lee comentarios si un revisor devolvió su trabajo y aprueba/rechaza solicitudes de copia de sus documentos embargados.',
        '<strong>Docente Investigador CRIS:</strong> Además de publicar trabajos, puede crear su Perfil de Investigador (ORCID) o registrar Proyectos de Investigación UNaB.',
        '<strong>Revisor Académico (Paso 1) y Bibliotecario/Editor (Pasos 2 y 3):</strong> Reclaman tareas del Pool compartido, curan metadatos en Paso 2 y aprueban o devuelven al autor.',
    ];
    $helpGuideTab = 'roles';
    require dirname(__DIR__) . '/partials/context_help.php';
    ?>

    <?php if (PolicyService::hasAnyRole($currentUser, ['reviewers', 'metadata_editors'])): ?>
        <div class="card mt-md">
            <h2>Bandeja Editorial — Mis Tareas Asignadas (<?= count($myTasks) ?>)</h2>
            <?php if (empty($myTasks)): ?>
                <p class="muted">No tiene tareas reclamadas actualmente.</p>
            <?php else: ?>
                <?php foreach ($myTasks as $task): ?>
                    <div class="wf-task-card mt-sm">
                        <div class="wf-head">
                            <div>
                                <span class="badge badge-campus"><?= e($task['current_step']) ?></span>
                                <strong><?= e($task['title']) ?></strong>
                                <p class="muted">Autor(es): <?= e($task['authors_cache'] ?: $task['submitter_name']) ?> · Colección: <?= e($task['collection_name']) ?></p>
                            </div>
                            <div class="actions-row">
                                <a href="<?= e(url('/items/' . (int) $task['item_id'])) ?>" class="btn btn-xs btn-outline">Ver registro</a>
                                <form method="post" action="<?= e(url('/workflow/' . (int) $task['id'] . '/release')) ?>">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="btn btn-xs btn-outline">Devolver al pool</button>
                                </form>
                            </div>
                        </div>

                        <?php if ($task['current_step'] === 'step2_edit' || PolicyService::isAdmin($currentUser)): ?>
                            <details class="mt-sm" <?= $task['current_step'] === 'step2_edit' ? 'open' : '' ?>>
                                <summary><strong>Curación de Metadatos y Política (Paso 2 — Bibliotecario / Editor)</strong></summary>
                                <form method="post" action="<?= e(url('/workflow/' . (int) $task['id'] . '/edit-metadata')) ?>" class="form-stack mt-sm">
                                    <?= Security::csrfField() ?>
                                    <div class="form-grid-2">
                                        <div class="form-group"><label>Título (dc.title)</label><input type="text" name="dc_title" value="<?= e($task['title']) ?>"></div>
                                        <div class="form-group"><label>Autores (separados por ;)</label><input type="text" name="dc_authors" value="<?= e($task['authors_cache'] ?? '') ?>"></div>
                                    </div>
                                    <div class="form-grid-3">
                                        <div class="form-group"><label>Materias (separadas por ;)</label><input type="text" name="dc_subjects" value="<?= e($task['subjects_cache'] ?? '') ?>"></div>
                                        <div class="form-group"><label>Fecha (dc.date.issued)</label><input type="text" name="dc_date_issued" value="<?= e($task['issued_date'] ?? '') ?>"></div>
                                        <div class="form-group"><label>Tipo (dc.type)</label><input type="text" name="dc_type" value="<?= e($task['resource_type'] ?? '') ?>"></div>
                                    </div>
                                    <div class="form-grid-2">
                                        <div class="form-group">
                                            <label>Acceso</label>
                                            <select name="access_level">
                                                <?php foreach (['open' => 'Acceso Abierto', 'embargo' => 'Embargo', 'campus' => 'Comunidad UNaB', 'restricted' => 'Restringido'] as $ak => $al): ?>
                                                    <option value="<?= $ak ?>" <?= ($task['access_level'] ?? 'open') === $ak ? 'selected' : '' ?>><?= $al ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group"><label>Embargo hasta</label><input type="date" name="embargo_until" value="<?= e((string) ($task['embargo_until'] ?? '')) ?>"></div>
                                    </div>
                                    <div class="form-group"><label>Resumen (dc.description.abstract)</label><textarea name="dc_abstract" rows="2"><?= e($task['abstract_cache'] ?? '') ?></textarea></div>
                                    <div><button type="submit" class="btn btn-xs btn-outline">Guardar curación editorial</button></div>
                                </form>
                            </details>
                        <?php endif; ?>

                        <div class="wf-actions mt-sm">
                            <form method="post" action="<?= e(url('/workflow/' . (int) $task['id'] . '/approve')) ?>" class="inline-flex">
                                <?= Security::csrfField() ?>
                                <input type="text" name="comments" placeholder="Comentario editorial (opcional)">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <?= $task['current_step'] === 'step3_approve' ? 'Aprobar y Publicar (Asignar Handle)' : 'Aprobar paso →' ?>
                                </button>
                            </form>
                            <form method="post" action="<?= e(url('/workflow/' . (int) $task['id'] . '/return')) ?>" class="inline-flex">
                                <?= Security::csrfField() ?>
                                <input type="text" name="reason" required placeholder="Motivo de devolución al autor...">
                                <button type="submit" class="btn btn-sm btn-danger">Devolver al autor</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <h3 class="mt-lg">Pool de Tareas Pendientes por Reclamar (<?= count($poolTasks) ?>)</h3>
            <?php if (empty($poolTasks)): ?>
                <p class="muted">No hay envíos esperando en el pool para sus roles.</p>
            <?php else: ?>
                <div class="table-wrap mt-xs">
                    <table class="data-table">
                        <thead><tr><th>Título</th><th>Colección</th><th>Etapa</th><th>Depositante</th><th>Acción</th></tr></thead>
                        <tbody>
                            <?php foreach ($poolTasks as $pt): ?>
                                <tr>
                                    <td><a href="<?= e(url('/items/' . (int) $pt['item_id'])) ?>"><?= e($pt['title']) ?></a></td>
                                    <td><?= e($pt['collection_name']) ?></td>
                                    <td><span class="badge badge-type"><?= e($pt['current_step']) ?></span></td>
                                    <td><?= e($pt['submitter_name']) ?></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/workflow/' . (int) $pt['id'] . '/claim')) ?>">
                                            <?= Security::csrfField() ?>
                                            <button type="submit" class="btn btn-xs btn-primary">Reclamar tarea</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (PolicyService::isCrisResearcher($currentUser)): ?>
        <div class="card mt-lg">
            <h2>Módulo Docente Investigador CRIS (DSpace 10.x)</h2>
            <p class="muted">Publique directamente su perfil de investigador (ORCID) o un proyecto de investigación acreditado en el directorio CRIS UNaB.</p>
            <div class="stats-2col mt-sm">
                <form method="post" action="<?= e(url('/mydspace/cris-entity')) ?>" class="form-stack sub-upload-box card">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="cris_kind" value="Person">
                    <h3>Crear Perfil de Investigador (Person)</h3>
                    <div class="form-group"><label>Nombre académico *</label><input type="text" name="title" required value="<?= e($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?>"></div>
                    <div class="form-grid-2">
                        <div class="form-group"><label>ORCID</label><input type="text" name="orcid" value="<?= e($currentUser['orcid'] ?? '') ?>" placeholder="0000-0002-0000-0000"></div>
                        <div class="form-group">
                            <label>Unidad / Afiliación UNaB *</label>
                            <select name="affiliation" required>
                                <option value="">-- Seleccione unidad académica --</option>
                                <?php foreach ($academicUnits as $cat => $auRows): ?>
                                    <optgroup label="<?= e($cat) ?>">
                                        <?php foreach ($auRows as $au): ?>
                                            <option value="<?= e($au['name']) ?>" <?= ($currentUser['department'] ?? '') === $au['name'] ? 'selected' : '' ?>>
                                                <?= e($au['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label>Líneas de investigación</label><input type="text" name="specialty" placeholder="Ej. Ciencia de Datos, Políticas Públicas"></div>
                    <div class="form-group"><label>Biografía breve</label><textarea name="abstract" rows="2"></textarea></div>
                    <button type="submit" class="btn btn-sm btn-primary">Publicar Perfil CRIS</button>
                </form>

                <form method="post" action="<?= e(url('/mydspace/cris-entity')) ?>" class="form-stack sub-upload-box card">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="cris_kind" value="Project">
                    <h3>Registrar Proyecto de Investigación (Project)</h3>
                    <div class="form-group"><label>Nombre del Proyecto *</label><input type="text" name="title" required placeholder="Ej. Observatorio de Datos UNaB"></div>
                    <div class="form-grid-3">
                        <div class="form-group"><label>Código Proyecto</label><input type="text" name="project_code" placeholder="UNAB-CYT-2026-02"></div>
                        <div class="form-group">
                            <label>Organismo Financiador *</label>
                            <select name="project_funder" required>
                                <option value="">-- Seleccione organismo financiador --</option>
                                <?php foreach ($fundingAgencies as $scope => $faRows): ?>
                                    <optgroup label="<?= e($scope) ?>">
                                        <?php foreach ($faRows as $fa): ?>
                                            <option value="<?= e($fa['name']) ?>" <?= $fa['acronym'] === 'UNaB-SIP' ? 'selected' : '' ?>>
                                                <?= e($fa['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="project_status">
                                <option value="En ejecución">En ejecución</option>
                                <option value="Aprobado / Por iniciar">Aprobado / Por iniciar</option>
                                <option value="Finalizado">Finalizado</option>
                                <option value="En evaluación">En evaluación</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label>Descripción y objetivos</label><textarea name="abstract" rows="2"></textarea></div>
                    <button type="submit" class="btn btn-sm btn-accent">Publicar Proyecto CRIS</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="stats-2col mt-lg">
        <div class="card">
            <h2>Mis Borradores (Workspace)</h2>
            <?php if (empty($workspaceItems)): ?>
                <p class="muted">No tiene borradores pendientes.</p>
            <?php else: ?>
                <?php foreach ($workspaceItems as $wi): ?>
                    <div class="mini-row">
                        <div>
                            <strong><?= e($wi['title']) ?></strong>
                            <span class="muted"><?= e($wi['collection_name']) ?></span>
                            <?php if (!empty($itemLogs[(int) $wi['id']])): ?>
                                <details class="mt-xs">
                                    <summary class="muted">Ver observaciones e historial (<?= count($itemLogs[(int) $wi['id']]) ?>)</summary>
                                    <?php foreach ($itemLogs[(int) $wi['id']] as $lg): ?>
                                        <p class="muted"><small><strong><?= e($lg['action']) ?></strong> (<?= e($lg['actor_name']) ?>): <?= e($lg['comments']) ?></small></p>
                                    <?php endforeach; ?>
                                </details>
                            <?php endif; ?>
                        </div>
                        <div class="actions-row">
                            <a href="<?= e(url('/submit/' . (int) $wi['id'])) ?>" class="btn btn-xs btn-primary">Continuar</a>
                            <form method="post" action="<?= e(url('/submit/' . (int) $wi['id'] . '/delete')) ?>">
                                <?= Security::csrfField() ?>
                                <button type="submit" class="btn btn-xs btn-danger" data-confirm="¿Eliminar este borrador?">Eliminar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Envíos en Flujo de Revisión</h2>
            <?php if (empty($inProgressItems)): ?>
                <p class="muted">No tiene envíos actualmente en revisión.</p>
            <?php else: ?>
                <?php foreach ($inProgressItems as $ip): ?>
                    <div class="mini-row">
                        <div>
                            <strong><a href="<?= e(url('/items/' . (int) $ip['id'])) ?>"><?= e($ip['title']) ?></a></strong>
                            <span class="muted"><?= e($ip['collection_name']) ?></span>
                            <?php if (!empty($itemLogs[(int) $ip['id']])): ?>
                                <details class="mt-xs">
                                    <summary class="muted">Historial de pasos (<?= count($itemLogs[(int) $ip['id']]) ?>)</summary>
                                    <?php foreach ($itemLogs[(int) $ip['id']] as $lg): ?>
                                        <p class="muted"><small><?= e($lg['step_name']) ?> · <?= e($lg['action']) ?>: <?= e($lg['comments']) ?></small></p>
                                    <?php endforeach; ?>
                                </details>
                            <?php endif; ?>
                        </div>
                        <span class="badge badge-campus"><?= e($ip['current_step'] ?: $ip['status']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($copyRequests)): ?>
        <div class="card mt-lg">
            <h2>Solicitudes de Copia Recibidas (Request a Copy)</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Documento</th><th>Solicitante</th><th>Justificación</th><th>Estado</th><th>Acción</th></tr></thead>
                    <tbody>
                        <?php foreach ($copyRequests as $cr): ?>
                            <tr>
                                <td><?= e($cr['item_title']) ?></td>
                                <td><?= e($cr['requester_name']) ?><br><small><?= e($cr['requester_email']) ?></small></td>
                                <td><?= e($cr['justification']) ?></td>
                                <td><span class="badge <?= $cr['status'] === 'approved' ? 'badge-open' : ($cr['status'] === 'rejected' ? 'badge-restricted' : 'badge-embargo') ?>"><?= e($cr['status']) ?></span></td>
                                <td>
                                    <?php if ($cr['status'] === 'pending'): ?>
                                        <form method="post" action="<?= e(url('/copy-requests/' . (int) $cr['id'] . '/decide')) ?>" class="actions-row">
                                            <?= Security::csrfField() ?>
                                            <button type="submit" name="decision" value="approve" class="btn btn-xs btn-primary">Aprobar</button>
                                            <button type="submit" name="decision" value="reject" class="btn btn-xs btn-danger">Rechazar</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted">Resuelto</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mt-lg">
        <h2>Mis Publicaciones Archivadas (<?= count($archivedItems) ?>)</h2>
        <?php if (empty($archivedItems)): ?>
            <p class="muted">Aún no tiene ítems archivados.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Título</th><th>Handle</th><th>Colección</th><th>Vistas / Descargas</th></tr></thead>
                    <tbody>
                        <?php foreach ($archivedItems as $ai): ?>
                            <tr>
                                <td><a href="<?= e(url('/handle/' . $ai['handle'])) ?>"><?= e($ai['title']) ?></a></td>
                                <td><code><?= e($ai['handle']) ?></code></td>
                                <td><?= e($ai['collection_name']) ?></td>
                                <td><?= (int) $ai['views_count'] ?> / <?= (int) $ai['downloads_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
