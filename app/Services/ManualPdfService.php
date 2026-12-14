<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\PdfGenerator;

final class ManualPdfService
{
    public static function buildManualBytes(): string
    {
        $blocks = [
            ['type' => 'h1', 'text' => '1. Introduccion a UNaB Digital (DSpace 10.x + CRIS)'],
            ['type' => 'p', 'text' => 'UNaB Digital es el Repositorio Institucional de Acceso Abierto de la Universidad Nacional Guillermo Brown (UNaB). Replica la arquitectura funcional de DSpace 10.x (incluyendo el modulo CRIS de investigacion actual) sobre HTML5, CSS3, JavaScript vanilla, PHP 8.5 y MariaDB/MySQL en XAMPP.'],
            ['type' => 'bullets', 'text' => [
                'Captura, preserva, indexa y difunde tesis, trabajos finales integradores, articulos cientificos, datasets, perfiles de investigadores y proyectos acreditados de la UNaB.',
                'Seguridad alineada con OWASP Top 10: consultas preparadas PDO, hashing Argon2id, tokens CSRF en todos los formularios POST, cabeceras CSP estrictas, validacion MIME real (finfo), limitacion de intentos de login y almacenamiento protegido en storage/assetstore/.',
                'Interoperabilidad internacional: metadatos Dublin Core Calificado, identificadores persistentes Handle (123456789/xxx), citas automaticas (APA 7, IEEE, MLA, BibTeX, RIS) y cosecha OAI-PMH 2.0 (/oai).',
            ]],

            ['type' => 'h1', 'text' => '2. Instalacion en XAMPP y Scripts SQL (Demo vs. Produccion)'],
            ['type' => 'h2', 'text' => '2.1 Instalacion con datos de demostracion UNaB'],
            ['type' => 'p', 'text' => 'Asegurese de tener activos Apache y MariaDB/MySQL en XAMPP y la base de datos "biblioteca" creada (usuario root sin contrasena). Ejecute el instalador por linea de comandos:'],
            ['type' => 'code', 'text' => [
                'C:\\xampp\\php\\php.exe bin/install.php',
                'URL local: http://localhost/biblioteca/',
            ]],
            ['type' => 'h2', 'text' => '2.2 Reinicio limpio a produccion (Solo usuario Administrador)'],
            ['type' => 'p', 'text' => 'Cuando desee borrar los datos de prueba e iniciar la operacion real con un unico usuario administrador, ejecute cualquiera de estas dos opciones:'],
            ['type' => 'code', 'text' => [
                'Opcion A (SQL puro):',
                '  C:\\xampp\\mysql\\bin\\mysql.exe -u root biblioteca < database/reset_only_admin.sql',
                'Opcion B (CLI PHP que ademas limpia archivos fisicos de storage/assetstore):',
                '  C:\\xampp\\php\\php.exe bin/reset_only_admin.php',
                'Credencial unica inicial: admin@unab.edu.ar / AdminUNaB2026!',
            ]],
            ['type' => 'p', 'text' => 'El script reset_only_admin.sql conserva los 8 grupos base de DSpace, los 28 campos Dublin Core/CRIS, las 23 Unidades Academicas/Carreras UNaB, los 12 Organismos Financiadores y oculta automaticamente el cuadro de cuentas de prueba en /login (show_demo_accounts = 0).'],

            ['type' => 'h1', 'text' => '3. Guia de Consulta Publica y Descubrimiento'],
            ['type' => 'bullets', 'text' => [
                'Comunidades y Colecciones (/communities): Arbol jerarquico expandible de Departamentos -> Subcomunidades -> Colecciones con conteo acumulado en tiempo real.',
                'Descubrir (/search): Busqueda FULLTEXT en MariaDB con facetas dinamicas laterales (Autor, Materia, Tipo, Ano, Estado de Acceso, Idioma) y constructor avanzado por campo.',
                'Navegar A-Z (/browse): Indices alfabeticos y cronologicos por Titulo, Autor, Fecha y Materia.',
                'Vista de Item (/handle/123456789/xxx): Vista Simple y Vista Completa (?view=full), visor PDF integrado, verificador SHA-256 visible, boton Copiar Handle, generador de citas (APA/IEEE/MLA/BibTeX/RIS) y relaciones CRIS.',
                'CRIS UNaB (/cris) y Estadisticas (/statistics): Directorio de Investigadores (ORCID) y Proyectos CyT, junto con graficos mensuales de vistas y descargas.',
            ]],

            ['type' => 'h1', 'text' => '4. Perfiles de Usuario, Rol Inicial y Matriz de Permisos'],
            ['type' => 'h2', 'text' => '4.1 Que rol recibe un usuario nuevo al registrarse?'],
            ['type' => 'p', 'text' => 'Todo usuario que se registra en /register (eligiendo obligatoriamente su Departamento o Carrera desde la lista oficial controlada) recibe automaticamente los grupos "authenticated" y "submitters" (Perfil: Estudiante / Autor UNaB). Por principio de minimo privilegio nunca recibe permisos de revision, auditoria ni administracion automaticamente.'],
            ['type' => 'h2', 'text' => '4.2 Como se asignan los demas roles?'],
            ['type' => 'p', 'text' => 'Un Administrador ingresa a Admin -> EPersons y Grupos (/admin/users), edita al usuario (o importa un CSV) y utiliza los botones rapidos de perfil o las casillas de grupos:'],
            ['type' => 'bullets', 'text' => [
                'Visitante Anonimo (anonymous): Lee metadatos y descarga archivos en Acceso Abierto.',
                'Estudiante / Autor UNaB (authenticated, submitters): Accede a archivos Comunidad UNaB y deposita trabajos mediante el Asistente de 4 pasos (sujetos a revision editorial).',
                'Docente Investigador CRIS (+ investigadores_cris): Todo lo anterior + creacion directa de su Perfil Person (ORCID) y Proyectos Project en Mi DSpace.',
                'Revisor Academico (+ reviewers): Paso 1 del flujo editorial. Reclama tareas del pool, verifica pertinencia academica, aprueba hacia Paso 2 o devuelve al autor.',
                'Bibliotecario / Editor (+ reviewers, metadata_editors): Pasos 2 y 3. Cura metadatos Dublin Core y politicas inline en Paso 2 y aprueba la publicacion final con asignacion de Handle en Paso 3.',
                'Auditor Institucional (authenticated, auditores): Acceso de solo lectura a /auditoria para revisar audit_logs, workflow_logs, integridad SHA-256 y exportar reportes CSV.',
                'Administrador General (administrators + is_admin=1): Gobierno total de jerarquias, carreras, financiadores, items, usuarios, registros, lotes CSV, curacion y configuracion.',
            ]],

            ['type' => 'h1', 'text' => '5. Instructivo del Estudiante / Autor (Publicar, Embargar y Solicitar Copia)'],
            ['type' => 'h2', 'text' => '5.1 Como publicar un trabajo en 4 pasos (/submit)'],
            ['type' => 'bullets', 'text' => [
                'Paso 0 — Seleccionar Coleccion (/submit): Elija la coleccion UNaB correspondiente a su carrera o departamento.',
                'Paso 1 — Metadatos Dublin Core: Complete Titulo, Autores (uno por linea como Apellido, Nombre), Directores, Fecha, Tipo documental, Idioma, Palabras clave, Resumen, Organismo Financiador (lista controlada) y opcionalmente vincule un Investigador o Proyecto CRIS.',
                'Paso 1 (Opcional) — Configurar Embargo o Acceso Campus: En Politica de Acceso elija Acceso Abierto, Embargo Temporal (indicando fecha fin YYYY-MM-DD) o Solo Comunidad UNaB.',
                'Paso 2 — Archivos (Bitstreams): Suba el PDF principal en el bundle ORIGINAL y, si desea, una portada en THUMBNAIL. El sistema calcula automaticamente la suma SHA-256.',
                'Pasos 3 y 4 — Licencia y Deposito: Lea y acepte la Licencia de Distribucion No Exclusiva UNaB (que genera license.txt en el bundle LICENSE) y pulse Depositar definitivamente.',
            ]],
            ['type' => 'h2', 'text' => '5.2 Solicitud de Copia (Request a Copy) y Correcciones'],
            ['type' => 'p', 'text' => 'Si un envio es devuelto por un revisor, regresara a "Mis Borradores (Workspace)" en Mi DSpace con el comentario visible para que lo corrija y reenvie. Si un documento publicado tiene embargo temporal o acceso restringido, los lectores veran el boton "Solicitar copia", y el autor podra aprobar o rechazar cada pedido desde Mi DSpace.'],

            ['type' => 'h1', 'text' => '6. Instructivo del Docente Investigador CRIS'],
            ['type' => 'p', 'text' => 'Los docentes e investigadores incluidos en el grupo investigadores_cris visualizan en Mi DSpace el bloque "Modulo Docente Investigador CRIS (DSpace 10.x)". Desde alli pueden:'],
            ['type' => 'bullets', 'text' => [
                'Publicar su Perfil de Investigador (Entidad Person): ingresando nombre academico, ORCID, lineas de investigacion y seleccionando su Unidad / Afiliacion desde la lista controlada UNaB.',
                'Registrar un Proyecto de Investigacion (Entidad Project): indicando nombre, codigo (ej. UNAB-CYT-2026-02), Organismo Financiador de la lista controlada oficial (UNaB, CONICET, FONCyT, CIC, etc.) y Estado de ejecucion.',
                'Vincular automaticamente tesis y articulos a dichos perfiles y proyectos durante el Paso 1 del Asistente de Envio.',
            ]],

            ['type' => 'h1', 'text' => '7. Instructivo del Revisor (Paso 1) y Bibliotecario / Editor (Pasos 2 y 3)'],
            ['type' => 'bullets', 'text' => [
                'Pool de Tareas Compartido: En Mi DSpace -> Pool de Tareas Pendientes, el revisor o bibliotecario pulsa "Reclamar tarea" para tomar exclusividad del envio (o "Devolver al pool" si no puede atenderlo).',
                'Paso 1 (Revisor Academico): Verifica el PDF y contenido. Pulsa "Aprobar paso ->" para enviarlo al Paso 2, o escribe un motivo y pulsa "Devolver al autor".',
                'Paso 2 (Bibliotecario / Editor): Despliega el formulario inline de Curacion de Metadatos para normalizar titulo, autores, materias, fecha, tipo, resumen y politicas de embargo antes de aprobar al Paso 3.',
                'Paso 3 (Aprobacion Final): Al pulsar "Aprobar y Publicar", el sistema asigna el Handle permanente (123456789/xxx), registra dc.date.accessioned, dc.identifier.uri y publica la obra en Discovery y OAI-PMH.',
            ]],

            ['type' => 'h1', 'text' => '8. Ejemplo Practico Completo con Todos los Perfiles'],
            ['type' => 'p', 'text' => 'Escenario real: Publicacion de la tesis de grado "Modelos de Machine Learning para Transporte Publico en Almirante Brown":'],
            ['type' => 'bullets', 'text' => [
                '1) Tomas Gomez (Estudiante) se registra eligiendo "Licenciatura en Ciencias de Datos" -> obtiene rol submitters. En /submit sube su tesis con embargo opcional o acceso abierto y acepta la licencia UNaB.',
                '2) Dr. Carlos Mendez (Revisor Paso 1) reclama la tarea en Mi DSpace, detecta que faltan palabras clave y pulsa "Devolver al autor". Tomas ve la observacion en su borrador, corrige y reenvia; Mendez aprueba Paso 1.',
                '3) Mg. Lucia Fernandez (Bibliotecaria Pasos 2 y 3) reclama en Paso 2, estandariza los descriptores de materias, aprueba a Paso 3 y luego pulsa "Aprobar y Publicar" -> se genera el Handle 123456789/125.',
                '4) Si la obra tuviera embargo hasta 2027-06-30, un investigador externo solicita copia en /items/{id}/request-copy y el autor la aprueba en Mi DSpace.',
                '5) Martin Quiroga (Auditor) ingresa a /auditoria y verifica en modo solo lectura toda la secuencia en workflow_logs, audit_logs y el estado SHA-256 "ok" del PDF.',
                '6) Mariana Villanueva (Admin) gestiona usuarios, carreras, financiadores y exportaciones/importaciones CSV desde /admin.',
            ]],

            ['type' => 'h1', 'text' => '9. Instructivo del Auditor Institucional (/auditoria)'],
            ['type' => 'p', 'text' => 'El perfil Auditor (grupo auditores) accede a /auditoria desde la barra superior. Es un rol estricto de solo lectura:'],
            ['type' => 'bullets', 'text' => [
                'Supervisa los ultimos eventos de audit_logs (inicios de sesion, intentos fallidos, cambios de configuracion, ediciones de usuarios, retiros, expurgos e importaciones CSV) con filtro por accion.',
                'Inspecciona workflow_logs para verificar que ningun documento omitio las etapas de control editorial.',
                'Revisa el tablero de Integridad SHA-256 (Fixity) para detectar archivos faltantes o alterados.',
                'Descarga el reporte oficial en formato CSV UTF-8 mediante el boton "Exportar Reporte Auditoria CSV" (/auditoria/export-csv).',
            ]],

            ['type' => 'h1', 'text' => '10. Manual Completo del Administrador (/admin) y Carga Masiva CSV'],
            ['type' => 'h2', 'text' => '10.1 Menu por Menu de la Consola de Administracion'],
            ['type' => 'bullets', 'text' => [
                'Resumen (/admin): KPIs del repositorio y tarjeta "Configuracion de Seguridad y Acceso" para mostrar u ocultar la tabla de cuentas de prueba en /login.',
                'Comunidades y Colecciones (/admin/hierarchy): Alta, Edicion (nombre, padre, orden, licencia, entidad, flujo 3 pasos vs. directo, acceso), Baja (si esta vacia) e Import/Export CSV.',
                'Unidades y Carreras (/admin/academic-units): Catalogo controlado que alimenta /register, /profile y afiliaciones CRIS. Renombrar actualiza en cascada a usuarios y perfiles.',
                'Financiadores CRIS (/admin/funders): Catalogo controlado de organismos financiadores (UNaB, CONICET, FONCyT, etc.). Renombrar actualiza proyectos y becas existentes.',
                'Items y Politicas (/admin/items): Filtro, ajuste rapido de acceso/embargo, "Editar completo" (/admin/items/{id}/edit para Dublin Core, mover coleccion, bitstreams), Mapear colecciones, Retirar/Restituir (tombstone) y Expurgar (borrado definitivo).',
                'EPersons y Grupos (/admin/users): Alta, Edicion, cambio de clave, presets de roles, bloqueo/activacion, eliminacion y ABM de Grupos personalizados.',
                'Metadatos y Autoridades (/admin/registries): Alta, Edicion y Baja de campos Dublin Core/CRIS y de Autoridades Controladas.',
                'Lotes CSV (/admin/batch): Centro integral para exportar, descargar plantillas e importar las 9 entidades del sistema.',
                'Curacion y Auditoria (/admin/curation): Ejecucion de Fixity Checker SHA-256, reconstruccion de indice Discovery y consulta de audit_logs.',
            ]],
            ['type' => 'h2', 'text' => '10.2 Columnas CSV para Importar/Exportar cada ABM (Delimitador , o ;)'],
            ['type' => 'code', 'text' => [
                'communities:     id,handle,parent_handle_or_name,name,short_description,introductory_text,copyright_text,sort_order',
                'collections:     id,handle,community_handle_or_name,name,short_description,introductory_text,license_text,default_entity_type,workflow_enabled,default_access',
                'academic_units:  id,unit_type,name,code,parent_department,is_active,sort_order',
                'funders:         id,agency_scope,name,acronym,is_active,sort_order',
                'epersons:        id,email,first_name,last_name,department,orcid,phone,can_log_in,is_admin,groups,password (usar || en groups)',
                'groups:          id,slug,name,description,is_system',
                'metadata_fields: id,schema,element,qualifier,scope_note',
                'authorities:     id,authority_type,canonical_value,external_id',
                'items:           id,handle,collection,entity_type,access_level,dc.title,dc.contributor.author,dc.contributor.advisor,dc.date.issued,dc.type,dc.subject,dc.language.iso,dc.publisher,dc.rights,dc.description.abstract (usar || para multiples)',
            ]],
            ['type' => 'h2', 'text' => '10.3 Preguntas Frecuentes (FAQ) Rapidas'],
            ['type' => 'bullets', 'text' => [
                'Diferencia entre Retirar y Expurgar: Retirar oculta el item de busquedas pero conserva el Handle con aviso legal (reversible); Expurgar elimina el registro y sus archivos fisicos para siempre.',
                'Cosecha OAI-PMH 2.0: Disponible en /oai (Identify, ListMetadataFormats, ListSets, ListIdentifiers, ListRecords, GetRecord) y en /oai-explorer.',
                'Vencimiento automatico de embargos: PolicyService compara embargo_until contra la fecha actual y libera la descarga automaticamente al cumplirse el plazo.',
            ]],
        ];

        return PdfGenerator::generateManualPdf(
            'Manual de Usuario y Administracion — UNaB Digital',
            'Repositorio Institucional DSpace 10.x + CRIS | Guia Integral por Roles, ABM y CSV',
            $blocks
        );
    }

    public static function writeStaticCopies(): array
    {
        $bytes = self::buildManualBytes();
        $rootPath = (string) app_config('paths.root') . DIRECTORY_SEPARATOR . 'Manual-Usuario-y-Administracion-UNaB-Digital.pdf';
        $publicDir = (string) app_config('paths.root') . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'docs';
        if (!is_dir($publicDir)) {
            mkdir($publicDir, 0755, true);
        }
        $publicPath = $publicDir . DIRECTORY_SEPARATOR . 'Manual-UNaB-Digital.pdf';
        file_put_contents($rootPath, $bytes, LOCK_EX);
        file_put_contents($publicPath, $bytes, LOCK_EX);
        return ['root' => $rootPath, 'public' => $publicPath, 'bytes' => strlen($bytes)];
    }
}
