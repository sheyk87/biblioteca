<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>Centro de Instructivos y Manuales</span></nav>

    <div class="card hero-sub-card">
        <div class="sub-card-head">
            <div>
                <span class="badge badge-type">Manual Oficial UNaB Digital · DSpace 10.x</span>
                <h1>Centro de Instructivos, Roles, Ejemplo de Publicación y FAQ</h1>
                <p class="lead">Guía práctica para estudiantes, docentes investigadores CRIS, revisores académicos, bibliotecarios, auditores y administradores del repositorio institucional.</p>
            </div>
            <div class="actions-row">
                <a href="<?= e(url('/guia/manual.pdf')) ?>" target="_blank" class="btn btn-accent">📥 Descargar Manual Completo PDF</a>
            </div>
        </div>
        <?php if ($user): ?>
            <p class="mt-xs">
                Sesión actual: <strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong> ·
                Grupos activos: <code><?= e(implode(', ', $user['groups'])) ?></code>
            </p>
        <?php endif; ?>
    </div>

    <div class="guide-tabs mt-md">
        <a href="<?= e(url('/guia?tab=ejemplo')) ?>" class="w-step <?= $tab === 'ejemplo' ? 'active' : '' ?>">1. Cómo Publicar (Ejemplo Paso a Paso)</a>
        <a href="<?= e(url('/guia?tab=roles')) ?>" class="w-step <?= $tab === 'roles' ? 'active' : '' ?>">2. Perfiles, Roles y Permisos</a>
        <a href="<?= e(url('/guia?tab=operaciones')) ?>" class="w-step <?= $tab === 'operaciones' ? 'active' : '' ?>">3. Embargar, Solicitar Copia, Devolver y Editar</a>
        <a href="<?= e(url('/guia?tab=admin')) ?>" class="w-step <?= $tab === 'admin' ? 'active' : '' ?>">4. Manual del Administrador (Menú por Menú)</a>
        <a href="<?= e(url('/guia?tab=faq')) ?>" class="w-step <?= $tab === 'faq' ? 'active' : '' ?>">5. Preguntas Frecuentes (FAQ)</a>
    </div>

    <?php if ($tab === 'ejemplo'): ?>
        <div class="card mt-md">
            <h2>Caso Práctico Completo: Publicación de una Tesis UNaB de principio a fin</h2>
            <p class="muted">Este ejemplo real muestra cómo interactúan los 6 perfiles del repositorio desde que un estudiante se registra hasta que su tesis obtiene un Handle permanente y queda auditada.</p>

            <div class="timeline-grid mt-md">
                <div class="timeline-step">
                    <span class="badge badge-type">Etapa 1 · Estudiante / Autor</span>
                    <h3>Registro y Rol Inicial</h3>
                    <p><strong>Tomás Gómez</strong> entra en <a href="<?= e(url('/register')) ?>">/register</a>, completa su correo y elige <em>«Licenciatura en Ciencias de Datos»</em> de la lista controlada de carreras UNaB.</p>
                    <p><strong>Rol asignado automáticamente:</strong> <code>authenticated</code> + <code>submitters</code> (<strong>Estudiante / Depositante</strong>). Ya puede iniciar sesión, consultar archivos exclusivos de la comunidad UNaB y depositar obras.</p>
                </div>

                <div class="timeline-step">
                    <span class="badge badge-type">Etapa 2 · Depósito (4 Pasos)</span>
                    <h3>Carga de Metadatos, PDF y Embargo</h3>
                    <p>En <a href="<?= e(url('/submit')) ?>">+ Depositar</a> elige la colección <em>«Trabajos Finales — Lic. en Ciencias de Datos»</em>:</p>
                    <ul>
                        <li><strong>Paso 1:</strong> Completa <code>dc.title</code>, autor (<code>Gómez, Tomás</code>), director, fecha, palabras clave y resumen. Opcionalmente vincula el <em>Proyecto CRIS</em> de su docente y fija un embargo si corresponde.</li>
                        <li><strong>Paso 2:</strong> Sube su tesis en PDF al bundle <code>ORIGINAL</code>. El sistema valida el MIME real y calcula su huella <code>SHA-256</code>.</li>
                        <li><strong>Pasos 3 y 4:</strong> Acepta la Licencia No Exclusiva UNaB y pulsa <em>Depositar</em>. El envío pasa al <strong>Paso 1 de Revisión</strong>.</li>
                    </ul>
                </div>

                <div class="timeline-step">
                    <span class="badge badge-campus">Etapa 3 · Revisor Académico (Paso 1)</span>
                    <h3>Revisión y Devolución al Autor (Ejemplo)</h3>
                    <p>El <strong>Dr. Carlos Méndez</strong> (<code>reviewers</code>) ingresa a <a href="<?= e(url('/mydspace')) ?>">Mi DSpace</a> y ve la tesis en el <em>Pool de Tareas</em>. Pulsa <strong>Reclamar tarea</strong>.</p>
                    <p><strong>Si falta algo:</strong> Escribe <em>«Por favor ampliar el resumen y corregir formato Apellido, Nombre»</em> y pulsa <strong>Devolver al autor</strong>. El trabajo regresa al <em>Workspace</em> de Tomás con la alerta visible.</p>
                    <p><strong>Cuando está correcto:</strong> Pulsa <strong>Aprobar paso →</strong> y la obra avanza al Paso 2.</p>
                </div>

                <div class="timeline-step">
                    <span class="badge badge-open">Etapa 4 · Bibliotecario / Editor (Pasos 2 y 3)</span>
                    <h3>Curación de Metadatos y Publicación Final</h3>
                    <p>La bibliotecaria <strong>Mg. Lucía Fernández</strong> (<code>metadata_editors</code>) reclama la tarea en Paso 2 dentro de Mi DSpace, normaliza las materias y fechas en el formulario inline de curación y aprueba hacia el Paso 3.</p>
                    <p>En el Paso 3 pulsa <strong>Aprobar y Publicar</strong>: el sistema genera automáticamente el Handle permanente (ej. <code>123456789/125</code>), indexa el texto en <em>Discovery</em> y lo expone en <em>OAI-PMH 2.0</em>.</p>
                </div>

                <div class="timeline-step">
                    <span class="badge badge-embargo">Etapa 5 · Embargo y Solicitud de Copia</span>
                    <h3>Acceso Restringido o Embargado</h3>
                    <p>Si la tesis tiene embargo hasta <code>2027-06-30</code>, el registro aparece en el buscador pero el botón <em>Descargar</em> se bloquea y muestra <strong>Solicitar copia</strong>.</p>
                    <p>Un investigador externo completa el formulario en <code>/items/{id}/request-copy</code>; el autor o administrador ve el pedido en <em>Mi DSpace → Solicitudes de Copia</em> y lo aprueba o rechaza.</p>
                </div>

                <div class="timeline-step">
                    <span class="badge badge-restricted">Etapa 6 · Auditor y Administrador</span>
                    <h3>Trazabilidad, Checksums y Gobierno</h3>
                    <p>El <strong>Auditor (Martín Quiroga)</strong> entra en <a href="<?= e(url('/auditoria')) ?>">/auditoria</a> y verifica en modo solo lectura quién aprobó cada paso, las bitácoras de acceso y la integridad <code>SHA-256</code> de los PDFs, pudiendo exportar el reporte CSV.</p>
                    <p>La <strong>Administradora (Mariana Villanueva)</strong> gestiona carreras, colecciones, roles y retiros/expurgos desde <a href="<?= e(url('/admin')) ?>">/admin</a>.</p>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'roles'): ?>
        <div class="card mt-md">
            <h2>¿Qué rol tiene un usuario nuevo y cómo se asignan los demás roles?</h2>
            <div class="stats-2col mt-sm">
                <div class="sub-upload-box card">
                    <h3>1. Usuario recién registrado</h3>
                    <p>Al registrarse en <a href="<?= e(url('/register')) ?>">/register</a> (eligiendo su carrera/unidad de la lista controlada), recibe automáticamente dos grupos base:</p>
                    <ul>
                        <li><code>authenticated</code>: acceso a material exclusivo de la Comunidad UNaB.</li>
                        <li><code>submitters</code>: permiso para iniciar depósitos y ver su panel en <em>Mi DSpace</em>.</li>
                    </ul>
                    <p class="muted">Por seguridad (principio de mínimo privilegio), un usuario nuevo nunca recibe permisos de Revisor, Bibliotecario, Auditor ni Administrador por sí solo.</p>
                </div>
                <div class="sub-upload-box card">
                    <h3>2. Cómo asignar los demás roles</h3>
                    <p>El <strong>Administrador</strong> ingresa a <a href="<?= e(url('/admin/users')) ?>">Admin → EPersons y Grupos</a>, edita al usuario (o crea uno nuevo) y usa los botones rápidos o checkboxes de grupo:</p>
                    <ul>
                        <li><strong>Docente Investigador CRIS:</strong> asignar <code>investigadores_cris</code>.</li>
                        <li><strong>Revisor Académico (Paso 1):</strong> asignar <code>reviewers</code>.</li>
                        <li><strong>Bibliotecario / Editor (Pasos 2 y 3):</strong> asignar <code>reviewers</code> + <code>metadata_editors</code>.</li>
                        <li><strong>Auditor Institucional:</strong> asignar <code>auditores</code> (sin <code>submitters</code> si es solo lectura).</li>
                        <li><strong>Administrador General:</strong> marcar <em>Es Administrador General</em> + grupo <code>administrators</code>.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card mt-lg">
            <h2>Matriz Completa de Perfiles, Roles y Permisos</h2>
            <div class="table-wrap mt-sm">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Perfil / Rol</th>
                            <th>Grupos DSpace</th>
                            <th>Leer Abierto</th>
                            <th>Leer Campus UNaB</th>
                            <th>Depositar Obras</th>
                            <th>Entidades CRIS</th>
                            <th>Revisar / Curar Flujo</th>
                            <th>Auditoría SHA-256</th>
                            <th>Admin ABMs / Expurgo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Visitante Anónimo</strong></td><td><code>anonymous</code></td><td>✅</td><td>❌</td><td>❌</td><td>Solo lectura</td><td>❌</td><td>❌</td><td>❌</td></tr>
                        <tr><td><strong>Estudiante / Autor UNaB</strong></td><td><code>authenticated</code>, <code>submitters</code></td><td>✅</td><td>✅</td><td>✅ (4 pasos)</td><td>Vincular en envío</td><td>❌ (ve sus obs.)</td><td>❌</td><td>❌</td></tr>
                        <tr><td><strong>Docente Investigador CRIS</strong></td><td>+ <code>investigadores_cris</code></td><td>✅</td><td>✅</td><td>✅</td><td>✅ Crear Perfil/Proyecto</td><td>❌</td><td>❌</td><td>❌</td></tr>
                        <tr><td><strong>Revisor Académico</strong></td><td>+ <code>reviewers</code></td><td>✅</td><td>✅</td><td>✅</td><td>Opcional</td><td>✅ Paso 1 (Aprobar/Devolver)</td><td>❌</td><td>❌</td></tr>
                        <tr><td><strong>Bibliotecario / Editor</strong></td><td>+ <code>metadata_editors</code></td><td>✅</td><td>✅</td><td>✅</td><td>✅</td><td>✅ Pasos 1, 2 (Curar) y 3 (Publicar)</td><td>❌</td><td>❌</td></tr>
                        <tr><td><strong>Auditor Institucional</strong></td><td><code>authenticated</code>, <code>auditores</code></td><td>✅</td><td>✅</td><td>❌</td><td>Solo lectura</td><td>❌ (ve logs)</td><td>✅ (/auditoria + CSV)</td><td>❌ (Solo lectura)</td></tr>
                        <tr><td><strong>Administrador General</strong></td><td><code>administrators</code> + <code>is_admin</code></td><td>✅</td><td>✅</td><td>✅ (Publicación directa)</td><td>✅</td><td>✅ Todos</td><td>✅</td><td>✅ Total</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'operaciones'): ?>
        <div class="card mt-md">
            <h2>Instructivo de Operaciones Clave</h2>
            <div class="comm-grid mt-md">
                <div class="card sub-upload-box">
                    <h3>🔒 Cómo Embargar un Documento</h3>
                    <p><strong>Al depositar:</strong> En el Paso 1 del Asistente (<code>/submit/{id}</code>), seleccione <em>Política de Acceso → Embargo Temporal</em> y defina <em>Fecha fin de embargo</em> (ej. <code>2027-06-30</code>). También puede fijar un embargo individual por archivo en el Paso 2.</p>
                    <p><strong>Ya publicado:</strong> Un Administrador puede cambiar el acceso y fecha en <a href="<?= e(url('/admin/items')) ?>">Admin → Ítems y Políticas</a> o en <em>Editar completo</em>.</p>
                </div>

                <div class="card sub-upload-box">
                    <h3>📩 Cómo Solicitar una Copia (Request a Copy)</h3>
                    <p>Cuando un archivo está <strong>Embargado</strong> o <strong>Restringido</strong>, la página del ítem muestra el botón <em>Solicitar copia</em> (<code>/items/{id}/request-copy</code>). El solicitante indica nombre, email, filiación y justificación. El autor o administrador aprueba/rechaza desde <em>Mi DSpace</em>.</p>
                </div>

                <div class="card sub-upload-box">
                    <h3>↩ Cómo Devolver un Envío al Autor</h3>
                    <p>En <em>Mi DSpace → Mis Tareas Asignadas</em>, el Revisor (Paso 1) o Bibliotecario (Pasos 2/3) completa el campo <em>Motivo de devolución al autor</em> y pulsa <strong>Devolver al autor</strong>. El ítem vuelve al borrador (<em>Workspace</em>) del autor con el comentario visible.</p>
                </div>

                <div class="card sub-upload-box">
                    <h3>✏ Cómo Editar un Ítem Publicado</h3>
                    <p>Un ítem ya archivado no debe ser editado libremente por estudiantes para proteger la integridad del Handle. Un <strong>Administrador</strong> ingresa a <a href="<?= e(url('/admin/items')) ?>">Admin → Ítems y Políticas</a> → <strong>Editar completo</strong> para corregir metadatos, subir/quitar PDFs, mover de colección o cambiar políticas.</p>
                </div>

                <div class="card sub-upload-box">
                    <h3>🚫 Retirar (Withdraw) vs. Eliminar / Expurgar</h3>
                    <p><strong>Borrador:</strong> El autor puede eliminarlo desde <em>Mi DSpace → Mis Borradores</em>.</p>
                    <p><strong>Ítem Archivado:</strong> Use <strong>Retirar</strong> para ocultarlo de búsquedas dejando un aviso legal (<em>tombstone</em>) en su Handle (reversible con <em>Restituir</em>). Use <strong>Expurgar</strong> solo para borrarlo definitivamente de la base y del disco.</p>
                </div>

                <div class="card sub-upload-box">
                    <h3>🧬 Cómo Usar el Módulo CRIS (Docentes)</h3>
                    <p>Los usuarios con grupo <code>investigadores_cris</code> ven en <em>Mi DSpace</em> el bloque <strong>Módulo Docente Investigador CRIS</strong> para publicar su perfil con ORCID y sus proyectos CyT, que luego pueden vincularse al depositar tesis o artículos.</p>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'admin'): ?>
        <div class="card mt-md">
            <h2>Manual del Administrador — Guía Menú por Menú</h2>
            <p class="muted">Referencia completa de cada pantalla disponible en <a href="<?= e(url('/admin')) ?>">Consola de Administración (/admin)</a>.</p>

            <div class="table-wrap mt-md">
                <table class="data-table">
                    <thead><tr><th>Menú Admin</th><th>Para qué sirve</th><th>Operaciones disponibles</th></tr></thead>
                    <tbody>
                        <tr>
                            <td><strong>Resumen</strong><br><code>/admin</code></td>
                            <td>Tablero de control general del repositorio.</td>
                            <td>Visualiza totales de ítems, envíos pendientes en flujo, solicitudes de copia, usuarios, carreras activas y bitstreams.</td>
                        </tr>
                        <tr>
                            <td><strong>Comunidades y Colecciones</strong><br><code>/admin/hierarchy</code></td>
                            <td>Define la estructura académica del repositorio.</td>
                            <td>Crear, <strong>Editar</strong> (nombre, comunidad padre, orden, descripción, licencia, flujo 3 pasos vs. directo, acceso por defecto) y Eliminar (si está vacío).</td>
                        </tr>
                        <tr>
                            <td><strong>Unidades y Carreras</strong><br><code>/admin/academic-units</code></td>
                            <td>Catálogo oficial controlado de Departamentos, Licenciaturas, Tecnicaturas y Áreas.</td>
                            <td>Alta, <strong>Edición</strong> (actualiza en cascada a usuarios y afiliaciones CRIS), Activación/Desactivación y Eliminación. Alimenta <code>/register</code>, <code>/profile</code> y perfiles CRIS.</td>
                        </tr>
                        <tr>
                            <td><strong>Financiadores CRIS</strong><br><code>/admin/funders</code></td>
                            <td>Catálogo oficial controlado de Organismos Financiadores (UNaB, CONICET, FONCyT, CIC, etc.).</td>
                            <td>Alta, <strong>Edición</strong> (actualiza en cascada proyectos y becas), Activación y Eliminación. Alimenta los desplegables CRIS en <em>Mi DSpace</em> y el Asistente de Envío.</td>
                        </tr>
                        <tr>
                            <td><strong>Ítems y Políticas</strong><br><code>/admin/items</code></td>
                            <td>Gobierno completo sobre registros y archivos.</td>
                            <td>Acceso rápido a políticas/embargo, <strong>Editar completo</strong> (<code>/admin/items/{id}/edit</code> para metadatos, mover colección, bitstreams), <strong>Mapear</strong> a colecciones secundarias, <strong>Retirar/Restituir</strong> y <strong>Expurgar</strong>.</td>
                        </tr>
                        <tr>
                            <td><strong>EPersons y Grupos</strong><br><code>/admin/users</code></td>
                            <td>Gestión de identidad y control de acceso (RBAC).</td>
                            <td>Crear y <strong>Editar</strong> usuarios, resetear contraseñas, asignar carreras controladas, activar/bloquear acceso, aplicar presets de rol, y <strong>Crear/Editar/Eliminar grupos personalizados</strong>.</td>
                        </tr>
                        <tr>
                            <td><strong>Metadatos y Autoridades</strong><br><code>/admin/registries</code></td>
                            <td>Estándar bibliográfico y control de autoridades.</td>
                            <td>Alta, <strong>Edición</strong> y Eliminación de campos Dublin Core/CRIS y de Autoridades Controladas (autores, materias, ORCIDs, proyectos).</td>
                        </tr>
                        <tr>
                            <td><strong>Lotes CSV</strong><br><code>/admin/batch</code></td>
                            <td>Migración masiva e interoperabilidad tabular.</td>
                            <td>Exportación de metadatos en CSV (UTF-8 con BOM y separador <code>||</code>) e importación/actualización por lotes.</td>
                        </tr>
                        <tr>
                            <td><strong>Curación y Auditoría</strong><br><code>/admin/curation</code></td>
                            <td>Preservación digital y seguridad.</td>
                            <td>Ejecutar <strong>Fixity Checker SHA-256</strong> sobre todos los archivos, reconstruir índice <em>Discovery</em> y revisar logs de auditoría.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <div class="card mt-md">
            <div class="section-head">
                <h2>Preguntas Frecuentes (FAQ) y Glosario DSpace</h2>
                <input type="text" id="faqSearchInput" placeholder="Filtrar preguntas (ej. embargo, rol, handle, pdf)..." style="max-width: 340px;">
            </div>

            <div class="faq-list mt-md" id="faqList">
                <details class="faq-item" open>
                    <summary>¿Qué rol recibe un usuario nuevo apenas se registra en la web?</summary>
                    <p>Recibe automáticamente los grupos <code>authenticated</code> y <code>submitters</code> (rol <strong>Estudiante / Autor UNaB</strong>). Puede consultar archivos exclusivos de la comunidad UNaB e iniciar envíos que pasan por el flujo de revisión de 3 pasos.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Por qué "Departamento / Carrera", "Unidad / Afiliación" y "Organismo Financiador" son listas desplegables y no texto libre?</summary>
                    <p>Para mantener consistencia estadística e institucional en la UNaB y evitar duplicados en el directorio CRIS. El Administrador mantiene ambas listas oficiales en <a href="<?= e(url('/admin/academic-units')) ?>">Admin → Unidades y Carreras</a> y <a href="<?= e(url('/admin/funders')) ?>">Admin → Financiadores CRIS</a>.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Cómo asigno a un docente el rol de Revisor, Bibliotecario, Investigador CRIS o Auditor?</summary>
                    <p>Desde <a href="<?= e(url('/admin/users')) ?>">Admin → EPersons y Grupos</a>, pulse <strong>Editar</strong> en el usuario y use los botones rápidos de perfil o marque los grupos correspondientes (<code>reviewers</code>, <code>metadata_editors</code>, <code>investigadores_cris</code>, <code>auditores</code>).</p>
                </details>
                <details class="faq-item">
                    <summary>¿Qué diferencia hay entre "Retirar" (Withdraw) y "Expurgar" (Expunge) un ítem?</summary>
                    <p><strong>Retirar</strong> oculta el ítem de las búsquedas pero conserva su Handle mostrando un aviso de retiro (<em>tombstone</em>) y permite restituirlo luego. <strong>Expurgar</strong> lo borra de forma definitiva de MySQL y elimina sus archivos del disco.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Qué ocurre cuando vence la fecha de un embargo temporal?</summary>
                    <p>El sistema evalúa la fecha automáticamente en <code>PolicyService</code>: apenas la fecha actual supera <code>embargo_until</code>, el archivo pasa a ser descargable en Acceso Abierto sin intervención manual.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Qué es un Handle (hdl:123456789/xxx)?</summary>
                    <p>Es el identificador persistente estándar de DSpace que garantiza una URL estable para citar la obra (ej. <code>/handle/123456789/120</code>), independiente de cambios internos de colección.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Qué significa cada Bundle (ORIGINAL, THUMBNAIL, LICENSE, TEXT)?</summary>
                    <p>Son contenedores dentro de un ítem: <code>ORIGINAL</code> guarda los PDFs/datasets principales; <code>THUMBNAIL</code> la imagen de portada; <code>LICENSE</code> la licencia firmada al depositar; <code>TEXT</code> texto plano extraído.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Cómo cosecha Google Scholar o el SNRD los registros de UNaB Digital?</summary>
                    <p>A través del proveedor estándar <strong>OAI-PMH 2.0</strong> disponible en <code>/oai</code> (formato <code>oai_dc</code>), que expone todos los ítems archivados y descubribles.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Puede el Auditor modificar o borrar información?</summary>
                    <p>No. El rol <code>auditores</code> es estrictamente de <strong>solo lectura</strong>: accede a <code>/auditoria</code> para revisar logs de auditoría, historial editorial e integridad SHA-256 y exportar reportes CSV.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Qué hace la verificación Fixity SHA-256?</summary>
                    <p>Recalcula el hash criptográfico SHA-256 de cada archivo en <code>storage/assetstore</code> y lo compara con el almacenado al momento de la subida, detectando corrupción silenciosa o archivos faltantes.</p>
                </details>
            </div>
        </div>
    <?php endif; ?>
</div>
