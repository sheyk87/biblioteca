<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\PdfGenerator;
use App\Core\Security;
use App\Services\BitstreamService;
use App\Services\CrisService;
use App\Services\HierarchyService;
use App\Services\MetadataService;
use App\Services\SettingsService;
use App\Services\SubmissionWorkflowService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este instalador solo puede ejecutarse por línea de comandos (CLI).');
}

echo "=== UNaB Digital (DSpace 10.x) — Instalador y Seeder ===\n";

$pdo = Database::connection();

// Clean assetstore before fresh schema load
$assetDir = (string) app_config('paths.assetstore');
if (is_dir($assetDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($assetDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
} else {
    mkdir($assetDir, 0750, true);
}

// Execute schema.sql
$schemaSql = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
if ($schemaSql === false) {
    throw new RuntimeException('No se pudo leer database/schema.sql');
}
foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $schemaSql)))) as $stmt) {
    if ($stmt !== '' && !str_starts_with($stmt, '--')) {
        $pdo->exec($stmt);
    }
}
echo "[OK] Esquema MariaDB creado en base de datos 'biblioteca'.\n";

// Seed handle sequence
$pdo->exec('INSERT INTO handle_sequences (id, next_val) VALUES (1, 100)');

// Seed Metadata Schemas & Fields (Qualified Dublin Core + DSpace + CRIS 10.x)
$schemas = [
    ['dc', 'http://dublincore.org/documents/dcmi-terms/'],
    ['dspace', 'http://digital-repositories.org/ontologies/dspace/0.1.0#'],
    ['cris', 'https://wiki.lyrasis.org/display/DSPACECRIS/'],
];
$schemaIds = [];
foreach ($schemas as [$short, $ns]) {
    $pdo->prepare('INSERT INTO metadata_schemas (short_id, namespace_uri) VALUES (?, ?)')->execute([$short, $ns]);
    $schemaIds[$short] = (int) $pdo->lastInsertId();
}

$fields = [
    ['dc', 'title', null, 'Título principal de la obra o entidad'],
    ['dc', 'title', 'alternative', 'Subtítulo o título alternativo'],
    ['dc', 'contributor', 'author', 'Autor o creador principal'],
    ['dc', 'contributor', 'advisor', 'Director de tesis o tutor académico'],
    ['dc', 'contributor', 'editor', 'Editor o compilador'],
    ['dc', 'date', 'issued', 'Fecha de publicación o defensa'],
    ['dc', 'date', 'available', 'Fecha de disponibilidad en repositorio'],
    ['dc', 'date', 'accessioned', 'Fecha de incorporación al archivo'],
    ['dc', 'subject', null, 'Palabras clave o descriptores temáticos'],
    ['dc', 'description', 'abstract', 'Resumen analítico'],
    ['dc', 'description', 'sponsorship', 'Financiamiento, beca o subsidio'],
    ['dc', 'identifier', 'uri', 'Handle URI persistente'],
    ['dc', 'identifier', 'isbn', 'ISBN'],
    ['dc', 'identifier', 'issn', 'ISSN'],
    ['dc', 'identifier', 'doi', 'Identificador DOI'],
    ['dc', 'identifier', 'orcid', 'Identificador ORCID'],
    ['dc', 'type', null, 'Tipo documental COAR/DSpace'],
    ['dc', 'language', 'iso', 'Idioma ISO 639-1'],
    ['dc', 'publisher', null, 'Institución editora'],
    ['dc', 'rights', null, 'Derechos y licencia Creative Commons'],
    ['dc', 'rights', 'uri', 'URI de la licencia'],
    ['dc', 'relation', 'ispartof', 'Serie o colección relacionada'],
    ['dspace', 'entity', 'type', 'Tipo de entidad DSpace 10 (Publication, Person, Project)'],
    ['cris', 'person', 'affiliation', 'Departamento / Unidad académica UNaB'],
    ['cris', 'person', 'specialty', 'Líneas de investigación'],
    ['cris', 'project', 'code', 'Código de proyecto acreditado'],
    ['cris', 'project', 'funder', 'Organismo financiador'],
    ['cris', 'project', 'status', 'Estado de ejecución del proyecto'],
];
$fIns = $pdo->prepare('INSERT INTO metadata_fields (schema_id, element, qualifier, scope_note) VALUES (?, ?, ?, ?)');
foreach ($fields as [$s, $el, $q, $note]) {
    $fIns->execute([$schemaIds[$s], $el, $q, $note]);
}
MetadataService::clearFieldCache();
echo "[OK] Registro de metadatos Dublin Core + CRIS inicializado.\n";

// Seed Groups & Users (EPersons)
$groupsDef = [
    ['anonymous', 'Anonymous', 'Visitantes públicos no autenticados', 1],
    ['authenticated', 'Authenticated', 'Usuarios con sesión institucional UNaB', 1],
    ['administrators', 'Administrator', 'Administradores generales del repositorio', 1],
    ['submitters', 'Submitters UNaB', 'Estudiantes, graduados y docentes habilitados para depositar', 1],
    ['reviewers', 'Reviewers Paso 1', 'Revisores académicos (Paso 1 de flujo)', 1],
    ['metadata_editors', 'Metadata Editors Paso 2/3', 'Bibliotecarios y curadores de metadatos (Pasos 2 y 3)', 1],
    ['investigadores_cris', 'Investigadores CRIS UNaB', 'Docentes e investigadores habilitados para gestionar perfiles Person y proyectos Project CRIS', 1],
    ['auditores', 'Auditores Institucionales', 'Acceso de solo lectura a registros de auditoría, trazabilidad editorial e integridad SHA-256', 1],
];
$groupIds = [];
$gIns = $pdo->prepare('INSERT INTO `groups` (slug, name, description, is_system) VALUES (?, ?, ?, ?)');
foreach ($groupsDef as [$slug, $name, $desc, $sys]) {
    $gIns->execute([$slug, $name, $desc, $sys]);
    $groupIds[$slug] = (int) $pdo->lastInsertId();
}

// Seed Controlled Academic Units & Careers (UNaB)
$unitsSeed = [
    ['Departamento', 'Departamento de Ciencias Básicas y Tecnología', null, 'DCBT', 1],
    ['Departamento', 'Departamento de Ciencias de la Producción', null, 'DCP', 2],
    ['Departamento', 'Departamento de Ciencias Sociales y Humanidades', null, 'DCSH', 3],
    ['Licenciatura / Grado', 'Licenciatura en Ciencias de Datos', 'Departamento de Ciencias Básicas y Tecnología', 'LCD', 10],
    ['Licenciatura / Grado', 'Licenciatura en Administración', 'Departamento de Ciencias de la Producción', 'LA', 11],
    ['Licenciatura / Grado', 'Licenciatura en Ciencia Política', 'Departamento de Ciencias Sociales y Humanidades', 'LCP', 12],
    ['Licenciatura / Grado', 'Licenciatura en Logística y Transporte', 'Departamento de Ciencias de la Producción', 'LLT', 13],
    ['Licenciatura / Grado', 'Licenciatura en Enfermería', 'Departamento de Ciencias Sociales y Humanidades', 'LE', 14],
    ['Licenciatura / Grado', 'CCC Licenciatura en Enseñanza de la Matemática', 'Departamento de Ciencias Básicas y Tecnología', 'LEM', 15],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Programación', 'Departamento de Ciencias Básicas y Tecnología', 'TUP', 20],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Ciencias de Datos', 'Departamento de Ciencias Básicas y Tecnología', 'TUCD', 21],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Automatización y Control', 'Departamento de Ciencias Básicas y Tecnología', 'TUAC', 22],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Comunicación Digital', 'Departamento de Ciencias Sociales y Humanidades', 'TUComD', 23],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Diseño y Desarrollo de Producto', 'Departamento de Ciencias de la Producción', 'TUDDP', 24],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Logística y Transporte', 'Departamento de Ciencias de la Producción', 'TULT', 25],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Gestión de las Organizaciones', 'Departamento de Ciencias de la Producción', 'TUGO', 26],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Acompañamiento Terapéutico', 'Departamento de Ciencias Sociales y Humanidades', 'TUAT', 27],
    ['Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Prótesis Dental', 'Departamento de Ciencias Sociales y Humanidades', 'TUPD', 28],
    ['Posgrado / Investigación', 'Secretaría de Investigación y Posgrado', null, 'SIP', 30],
    ['Área Institucional', 'Biblioteca Central UNaB — Quinta Rocca', null, 'BIBLIO', 40],
    ['Área Institucional', 'Rectorado — Dirección de Biblioteca Digital', null, 'RECT', 41],
    ['Área Institucional', 'Auditoría y Calidad Institucional', null, 'AUD', 42],
    ['Área Institucional', 'Externo / Otra Institución', null, 'EXT', 99],
];
$auIns = $pdo->prepare('INSERT INTO academic_units (unit_type, name, parent_department, code, is_active, sort_order) VALUES (?, ?, ?, ?, 1, ?)');
foreach ($unitsSeed as [$ut, $uname, $pdept, $ucode, $usort]) {
    $auIns->execute([$ut, $uname, $pdept, $ucode, $usort]);
}
echo "[OK] Catálogo controlado de " . count($unitsSeed) . " Unidades Académicas y Carreras UNaB inicializado.\n";

// Seed Controlled Funding Agencies (Organismos Financiadores CRIS)
$fundersSeed = [
    ['Institucional UNaB', 'Secretaría de Investigación y Posgrado — UNaB', 'UNaB-SIP', 1],
    ['Institucional UNaB', 'UNaB — Convocatoria Proyectos Tecnológicos y Vinculación', 'UNaB-VIN', 2],
    ['Institucional UNaB', 'Consejo Interuniversitario Nacional — Becas EVC-CIN', 'CIN', 3],
    ['Nacional', 'CONICET — Consejo Nacional de Investigaciones Científicas y Técnicas', 'CONICET', 10],
    ['Nacional', 'Agencia I+D+i — Fondo para la Investigación Científica y Tecnológica (FONCyT)', 'FONCyT', 11],
    ['Nacional', 'Secretaría de Innovación, Ciencia y Tecnología de la Nación', 'SICyT', 12],
    ['Nacional', 'Secretaría de Políticas Universitarias (SPU)', 'SPU', 13],
    ['Provincial / Municipal', 'CIC — Comisión de Investigaciones Científicas de la Provincia de Buenos Aires', 'CIC-PBA', 20],
    ['Provincial / Municipal', 'Fondo de Innovación Tecnológica de Buenos Aires (FITBA)', 'FITBA', 21],
    ['Provincial / Municipal', 'Municipio de Almirante Brown — Vinculación Productiva SIPAB', 'MAB-SIPAB', 22],
    ['Internacional / Otro', 'Programa Horizonte Europa / Cooperación Internacional', 'INT-EU', 30],
    ['Internacional / Otro', 'Autofinanciado / Sin financiamiento externo', 'AUTO', 99],
];
$faIns = $pdo->prepare('INSERT INTO funding_agencies (agency_scope, name, acronym, is_active, sort_order) VALUES (?, ?, ?, 1, ?)');
foreach ($fundersSeed as [$fscope, $fname, $facro, $fsort]) {
    $faIns->execute([$fscope, $fname, $facro, $fsort]);
}
echo "[OK] Catálogo controlado de " . count($fundersSeed) . " Organismos Financiadores CRIS inicializado.\n";

$usersSeed = [
    ['admin@unab.edu.ar', 'AdminUNaB2026!', 'Mariana', 'Villanueva', '0000-0002-1450-8891', 'Rectorado — Dirección de Biblioteca Digital', 1, ['authenticated', 'administrators', 'submitters', 'reviewers', 'metadata_editors', 'investigadores_cris', 'auditores']],
    ['biblioteca@unab.edu.ar', 'BiblioUNaB2026!', 'Lucía', 'Fernández', '0000-0002-3310-4421', 'Biblioteca Central UNaB — Quinta Rocca', 0, ['authenticated', 'submitters', 'reviewers', 'metadata_editors']],
    ['revisor@unab.edu.ar', 'RevisorUNaB2026!', 'Carlos', 'Méndez', '0000-0001-9920-1104', 'Departamento de Ciencias Básicas y Tecnología', 0, ['authenticated', 'submitters', 'reviewers', 'investigadores_cris']],
    ['investigador@unab.edu.ar', 'InvestUNaB2026!', 'Valeria', 'Sosa', '0000-0002-7741-5520', 'Departamento de Ciencias de la Producción', 0, ['authenticated', 'submitters', 'investigadores_cris']],
    ['estudiante@unab.edu.ar', 'EstudUNaB2026!', 'Tomás', 'Gómez', null, 'Licenciatura en Ciencias de Datos', 0, ['authenticated', 'submitters']],
    ['auditor@unab.edu.ar', 'AuditorUNaB2026!', 'Martín', 'Quiroga', null, 'Auditoría y Calidad Institucional', 0, ['authenticated', 'auditores']],
];
$userIds = [];
$uIns = $pdo->prepare('INSERT INTO epersons (uuid, email, password_hash, first_name, last_name, orcid, department, can_log_in, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)');
$ugIns = $pdo->prepare('INSERT INTO eperson_groups (eperson_id, group_id) VALUES (?, ?)');
foreach ($usersSeed as [$email, $pass, $fn, $ln, $orcid, $dept, $isAdmin, $uGroups]) {
    $uIns->execute([Security::uuid4(), $email, password_hash($pass, PASSWORD_ARGON2ID), $fn, $ln, $orcid, $dept, $isAdmin]);
    $uid = (int) $pdo->lastInsertId();
    $userIds[$email] = $uid;
    foreach ($uGroups as $gs) {
        $ugIns->execute([$uid, $groupIds[$gs]]);
    }
}
echo "[OK] Grupos DSpace y 5 cuentas UNaB creadas (hashes Argon2id).\n";

// Seed UNaB Communities, Subcommunities & Collections
$comBasicas = HierarchyService::createCommunity([
    'name' => 'Departamento de Ciencias Básicas y Tecnología',
    'short_description' => 'Producción académica en Ciencia de Datos, Programación, Automatización y Enseñanza de la Matemática.',
    'introductory_text' => 'Unidad académica de la Universidad Nacional Guillermo Brown dedicada a las ciencias exactas, tecnología e informática.',
    'sort_order' => 1,
]);
$subInfo = HierarchyService::createCommunity([
    'parent_id' => $comBasicas,
    'name' => 'Informática y Ciencia de Datos',
    'short_description' => 'Trabajos finales de grado y desarrollos de software de la UNaB.',
    'sort_order' => 1,
]);
$subIng = HierarchyService::createCommunity([
    'parent_id' => $comBasicas,
    'name' => 'Ingeniería Aplicada y Matemática',
    'short_description' => 'Automatización, control industrial y didáctica de la matemática.',
    'sort_order' => 2,
]);

$comProd = HierarchyService::createCommunity([
    'name' => 'Departamento de Ciencias de la Producción',
    'short_description' => 'Logística y Transporte, Administración, Gestión de Organizaciones y Diseño Industrial.',
    'introductory_text' => 'Investigación aplicada y tesis orientadas al entramado productivo y logístico del sur del Conurbano Bonaerense.',
    'sort_order' => 2,
]);
$comSoc = HierarchyService::createCommunity([
    'name' => 'Departamento de Ciencias Sociales y Humanidades',
    'short_description' => 'Ciencia Política, Comunicación Digital y Ciencias de la Salud.',
    'introductory_text' => 'Estudios políticos, comunicación contemporánea, enfermería comunitaria y acompañamiento terapéutico.',
    'sort_order' => 3,
]);
$comCris = HierarchyService::createCommunity([
    'name' => 'Secretaría de Investigación y Posgrado (CRIS — UNaB)',
    'short_description' => 'Entidades CRIS DSpace 10: perfiles de investigadores, proyectos acreditados CyT y artículos.',
    'introductory_text' => 'Módulo de gestión de información de investigación actual (Current Research Information System) de la UNaB.',
    'sort_order' => 4,
]);
$comHist = HierarchyService::createCommunity([
    'name' => 'Archivo Histórico Almirante Guillermo Brown y Quinta Rocca',
    'short_description' => 'Patrimonio histórico, actas fundacionales y memoria del campus Quinta Rocca en Burzaco.',
    'sort_order' => 5,
]);

$colDatos = HierarchyService::createCollection(['community_id' => $subInfo, 'name' => 'Trabajos Finales — Lic. en Ciencias de Datos', 'short_description' => 'Tesis y tesinas de grado en análisis de datos, IA y estadística aplicada.', 'workflow_enabled' => 1]);
$colProg = HierarchyService::createCollection(['community_id' => $subInfo, 'name' => 'Proyectos — Tec. Univ. en Programación', 'short_description' => 'Sistemas, aplicaciones web y arquitectura de software.', 'workflow_enabled' => 1]);
$colAuto = HierarchyService::createCollection(['community_id' => $subIng, 'name' => 'Tec. Univ. en Automatización y Control', 'short_description' => 'Robótica, PLC, IoT industrial y control de procesos.', 'workflow_enabled' => 1]);
$colMat = HierarchyService::createCollection(['community_id' => $subIng, 'name' => 'Lic. en Enseñanza de la Matemática (CCC)', 'short_description' => 'Secuencias didácticas, investigación educativa y modelización.', 'workflow_enabled' => 1]);

$colLog = HierarchyService::createCollection(['community_id' => $comProd, 'name' => 'Tesis — Lic. en Logística y Transporte', 'short_description' => 'Cadenas de suministro, movilidad urbana y parques industriales.', 'workflow_enabled' => 1]);
$colDis = HierarchyService::createCollection(['community_id' => $comProd, 'name' => 'Diseño y Desarrollo de Producto', 'short_description' => 'Prototipos industriales, ecodiseño y ergonomía.', 'workflow_enabled' => 1]);
$colAdm = HierarchyService::createCollection(['community_id' => $comProd, 'name' => 'Lic. en Administración y Gestión', 'short_description' => 'Gestión PyME, finanzas y economía social.', 'workflow_enabled' => 1]);

$colPol = HierarchyService::createCollection(['community_id' => $comSoc, 'name' => 'Lic. en Ciencia Política y Comunicación Digital', 'short_description' => 'Políticas públicas locales, ciudadanía digital y análisis institucional.', 'workflow_enabled' => 1]);
$colSal = HierarchyService::createCollection(['community_id' => $comSoc, 'name' => 'Ciencias de la Salud (Enfermería, AT y Prótesis Dental)', 'short_description' => 'Atención primaria, salud mental comunitaria y rehabilitación.', 'workflow_enabled' => 1]);

$colCrisPersons = HierarchyService::createCollection(['community_id' => $comCris, 'name' => 'Perfiles de Investigadores UNaB', 'short_description' => 'Entidades Person con ORCID y líneas de trabajo.', 'default_entity_type' => 'Person', 'workflow_enabled' => 0]);
$colCrisProjects = HierarchyService::createCollection(['community_id' => $comCris, 'name' => 'Proyectos de Investigación CyT — UNaB', 'short_description' => 'Entidades Project acreditadas por la Secretaría de Investigación.', 'default_entity_type' => 'Project', 'workflow_enabled' => 0]);
$colCrisArt = HierarchyService::createCollection(['community_id' => $comCris, 'name' => 'Artículos Científicos y Actas de Congreso', 'short_description' => 'Publicaciones científicas con referato de docentes UNaB.', 'workflow_enabled' => 1]);

$colQuinta = HierarchyService::createCollection(['community_id' => $comHist, 'name' => 'Patrimonio Histórico Quinta Rocca y Memoria UNaB', 'short_description' => 'Documentos históricos de Burzaco, Adrogué y la creación de la UNaB.', 'workflow_enabled' => 0]);

echo "[OK] Jerarquía UNaB creada (7 comunidades/subcomunidades y 13 colecciones).\n";

// Helper to create & archive complete items with real PDF bitstreams
$adminId = $userIds['admin@unab.edu.ar'];
$invId = $userIds['investigador@unab.edu.ar'];
$estId = $userIds['estudiante@unab.edu.ar'];

$createItem = static function (array $spec) use ($adminId): int {
    $itemId = SubmissionWorkflowService::createWorkspaceItem(
        $spec['collection_id'],
        $spec['submitter_id'] ?? $adminId,
        $spec['entity_type'] ?? 'Publication',
        $spec['access_level'] ?? 'open'
    );
    if (!empty($spec['embargo_until'])) {
        Database::connection()->prepare('UPDATE items SET embargo_until = ?, embargo_reason = ? WHERE id = ?')
            ->execute([$spec['embargo_until'], $spec['embargo_reason'] ?? 'Confidencialidad temporal de convenio industrial', $itemId]);
    }
    MetadataService::setItemMetadata($itemId, $spec['meta'], true);

    $handle = SubmissionWorkflowService::archiveItem($itemId, $adminId, 'Carga inicial UNaB Digital');

    if (!empty($spec['pdf'])) {
        $pdfBytes = PdfGenerator::generateAcademicPdf(
            $spec['meta']['dc.title'][0],
            implode('; ', $spec['meta']['dc.contributor.author'] ?? ['UNaB']),
            $spec['pdf']['dept'],
            substr((string) ($spec['meta']['dc.date.issued'][0] ?? '2026'), 0, 4),
            $handle,
            $spec['pdf']['paragraphs']
        );
        BitstreamService::storeRawBytes(
            $itemId,
            $spec['pdf']['filename'],
            'application/pdf',
            $pdfBytes,
            'ORIGINAL',
            $spec['pdf']['desc'] ?? 'Documento completo en PDF/A',
            $spec['access_level'] ?? 'open',
            $spec['embargo_until'] ?? null
        );
        BitstreamService::generateLicenseBitstream(
            $itemId,
            ['first_name' => 'Repositorio', 'last_name' => 'UNaB Digital', 'email' => 'repositorio@unab.edu.ar'],
            'Licencia de Distribución No Exclusiva — Universidad Nacional Guillermo Brown (UNaB).'
        );
    }
    return $itemId;
};

// Seed CRIS Researchers (Person entities)
$resSosa = $createItem([
    'collection_id' => $colCrisPersons,
    'submitter_id' => $invId,
    'entity_type' => 'Person',
    'meta' => [
        'dc.title' => ['Dra. Valeria Sosa'],
        'dc.contributor.author' => ['Sosa, Valeria'],
        'dc.identifier.orcid' => ['0000-0002-7741-5520'],
        'dc.date.issued' => ['2026-01-15'],
        'dc.type' => ['Perfil de Investigador'],
        'dc.subject' => ['Logística Sostenible', 'Ciencia de Datos', 'Cadenas de Suministro'],
        'dc.description.abstract' => ['Profesora Titular e investigadora de la UNaB. Especialista en optimización logística para parques industriales del Conurbano Sur y analítica predictiva aplicada al transporte público.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dspace.entity.type' => ['Person'],
        'cris.person.affiliation' => ['Departamento de Ciencias de la Producción'],
        'cris.person.specialty' => ['Optimización logística, Analítica de datos urbanos, Transporte'],
    ],
]);

$resMendez = $createItem([
    'collection_id' => $colCrisPersons,
    'submitter_id' => $userIds['revisor@unab.edu.ar'],
    'entity_type' => 'Person',
    'meta' => [
        'dc.title' => ['Dr. Carlos Alberto Méndez'],
        'dc.contributor.author' => ['Méndez, Carlos Alberto'],
        'dc.identifier.orcid' => ['0000-0001-9920-1104'],
        'dc.date.issued' => ['2026-01-15'],
        'dc.type' => ['Perfil de Investigador'],
        'dc.subject' => ['Inteligencia Artificial', 'Aprendizaje Automático', 'Automatización'],
        'dc.description.abstract' => ['Docente-investigador del Departamento de Ciencias Básicas y Tecnología UNaB. Dirige tesis en modelos predictivos, visión por computadora e Industria 4.0 en Burzaco.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dspace.entity.type' => ['Person'],
        'cris.person.affiliation' => ['Departamento de Ciencias Básicas y Tecnología'],
        'cris.person.specialty' => ['Machine Learning, Sistemas Embebidos, IoT Industrial'],
    ],
]);

$resFernandez = $createItem([
    'collection_id' => $colCrisPersons,
    'submitter_id' => $userIds['biblioteca@unab.edu.ar'],
    'entity_type' => 'Person',
    'meta' => [
        'dc.title' => ['Mg. Lucía Fernández'],
        'dc.contributor.author' => ['Fernández, Lucía'],
        'dc.identifier.orcid' => ['0000-0002-3310-4421'],
        'dc.date.issued' => ['2026-02-01'],
        'dc.type' => ['Perfil de Investigador'],
        'dc.subject' => ['Acceso Abierto', 'Humanidades Digitales', 'Repositorios Institucionales'],
        'dc.description.abstract' => ['Coordinadora técnica de UNaB Digital e investigadora en preservación digital, metadatos Dublin Core y patrimonio histórico de Almirante Brown.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dspace.entity.type' => ['Person'],
        'cris.person.affiliation' => ['Biblioteca Central UNaB — Quinta Rocca'],
        'cris.person.specialty' => ['Preservación Digital, OAI-PMH, Ciencia Abierta'],
    ],
]);

// Seed CRIS Projects (Project entities)
$projLog = $createItem([
    'collection_id' => $colCrisProjects,
    'submitter_id' => $invId,
    'entity_type' => 'Project',
    'meta' => [
        'dc.title' => ['Observatorio de Movilidad y Logística Sustentable en el Parque Industrial de Burzaco (SIPAB)'],
        'dc.contributor.author' => ['Sosa, Valeria', 'Méndez, Carlos Alberto'],
        'dc.date.issued' => ['2025-03-01'],
        'dc.type' => ['Proyecto de Investigación'],
        'dc.subject' => ['Burzaco', 'Logística Urbana', 'Movilidad', 'Big Data'],
        'dc.description.abstract' => ['Proyecto acreditado CyT-UNaB orientado al relevamiento geoespacial y modelado de flujos de carga pesada y transporte de trabajadores en el Sector Industrial Planificado de Almirante Brown.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dspace.entity.type' => ['Project'],
        'cris.project.code' => ['UNAB-CYT-2025-04'],
        'cris.project.funder' => ['Secretaría de Investigación y Posgrado — UNaB'],
        'cris.project.status' => ['En ejecución'],
    ],
]);

$projIa = $createItem([
    'collection_id' => $colCrisProjects,
    'submitter_id' => $userIds['revisor@unab.edu.ar'],
    'entity_type' => 'Project',
    'meta' => [
        'dc.title' => ['Analítica Predictiva y Sensores IoT para Eficiencia Energética en Campus Quinta Rocca'],
        'dc.contributor.author' => ['Méndez, Carlos Alberto'],
        'dc.date.issued' => ['2026-02-10'],
        'dc.type' => ['Proyecto de Investigación'],
        'dc.subject' => ['IoT', 'Eficiencia Energética', 'Ciencia de Datos', 'Quinta Rocca'],
        'dc.description.abstract' => ['Diseño e implementación de nodos sensores de bajo consumo y modelos de series temporales para optimizar la climatización e iluminación en edificios universitarios sustentables.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dspace.entity.type' => ['Project'],
        'cris.project.code' => ['UNAB-CYT-2026-01'],
        'cris.project.funder' => ['UNaB — Convocatoria Proyectos Tecnológicos y Vinculación'],
        'cris.project.status' => ['En ejecución'],
    ],
]);

// Seed Archived Academic Publications (Open Access, Embargoed, Campus-Only)
$pub1 = $createItem([
    'collection_id' => $colDatos,
    'submitter_id' => $estId,
    'meta' => [
        'dc.title' => ['Modelos de Aprendizaje Automático para la Predicción de Demanda del Transporte Público en Almirante Brown'],
        'dc.contributor.author' => ['Gómez, Tomás', 'Ríos, Sofía'],
        'dc.contributor.advisor' => ['Méndez, Carlos Alberto'],
        'dc.date.issued' => ['2026-09-18'],
        'dc.type' => ['Tesis de Grado'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Ciencia de Datos', 'Machine Learning', 'Transporte Público', 'Almirante Brown'],
        'dc.description.abstract' => ['Esta tesis desarrolla y compara modelos XGBoost, Random Forest y redes LSTM utilizando datos históricos de validación SUBE en corredores troncales de Burzaco, Adrogué y Longchamps, logrando reducir el error cuadrático medio en un 18,4% respecto a métodos estacionales clásicos.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY-NC-SA 4.0 Internacional'],
        'dc.description.sponsorship' => ['Proyecto UNAB-CYT-2025-04'],
    ],
    'pdf' => [
        'filename' => 'Tesis_Gomez_Prediccion_Transporte_UNaB_2026.pdf',
        'dept' => 'Licenciatura en Ciencias de Datos — UNaB',
        'paragraphs' => [
            'RESUMEN EJECUTIVO: La planificacion del transporte publico en el partido de Almirante Brown requiere herramientas cuantitativas capaces de anticipar picos de demanda horaria en estaciones ferroviarias y corredores de colectivos.',
            'METODOLOGIA: Se construyo un pipeline reproducible en Python con series temporales limpias, variables meteorologicas y calendario academico de la Quinta Rocca. Se evaluaron modelos XGBoost y redes neuronales recurrentes.',
            'RESULTADOS: El ensamble propuesto alcanzo un R2 de 0.91 en franjas pico matutinas, aportando tableros accionables para la optimizacion de frecuencias entre Burzaco y Adrogue.',
        ],
    ],
]);

$pub2 = $createItem([
    'collection_id' => $colProg,
    'submitter_id' => $estId,
    'meta' => [
        'dc.title' => ['Arquitectura Segura y Auditoría OWASP Top 10 para Sistemas Municipales de Turnos Ciudadanos'],
        'dc.contributor.author' => ['Quiroga, Mateo'],
        'dc.contributor.advisor' => ['Méndez, Carlos Alberto'],
        'dc.date.issued' => ['2026-06-12'],
        'dc.type' => ['Trabajo Final Integrador'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Programación', 'Seguridad Informática', 'OWASP Top 10', 'PHP'],
        'dc.description.abstract' => ['Diseño e implementación de un sistema web transaccional resistente a inyección SQL, XSS y CSRF mediante tokens criptográficos, cabeceras CSP estrictas y registro inmutable de auditoría.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'TFI_Quiroga_Seguridad_OWASP_UNaB.pdf',
        'dept' => 'Tecnicatura Universitaria en Programacion — UNaB',
        'paragraphs' => [
            'INTRODUCCION: Los portales de atencion ciudadana enfrentan riesgos criticos de exposicion de datos personales si no implementan controles desde el diseno.',
            'ARQUITECTURA: Se aplicaron consultas preparadas PDO, hashing Argon2id, control de tasa ante fuerza bruta y aislamiento estricto de archivos cargados por usuarios.',
        ],
    ],
]);

$pub3 = $createItem([
    'collection_id' => $colAuto,
    'submitter_id' => $invId,
    'access_level' => 'embargo',
    'embargo_until' => '2027-06-30',
    'embargo_reason' => 'Convenio de transferencia tecnológica con empresa del Parque Industrial de Burzaco.',
    'meta' => [
        'dc.title' => ['Sistema SCADA de Bajo Costo Basado en ESP32 y MQTT para Líneas de Envasado PyME en el SIPAB'],
        'dc.contributor.author' => ['Peralta, Lucas', 'Méndez, Carlos Alberto'],
        'dc.date.issued' => ['2026-10-05'],
        'dc.type' => ['Tesis de Grado'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Automatización Industrial', 'SCADA', 'MQTT', 'Industria 4.0', 'Burzaco'],
        'dc.description.abstract' => ['Desarrollo de telemetría en tiempo real para pequeñas y medianas industrias del Sector Industrial Planificado de Almirante Brown. El documento completo se encuentra bajo embargo temporal por acuerdo de propiedad industrial hasta junio de 2027.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['Acceso Embargado hasta 2027-06-30'],
    ],
    'pdf' => [
        'filename' => 'Tesis_Peralta_SCADA_SIPAB_Embargado.pdf',
        'dept' => 'Tecnicatura en Automatizacion y Control — UNaB',
        'paragraphs' => [
            'DOCUMENTO BAJO EMBARGO TEMPORAL: Este archivo contiene especificaciones tecnicas bajo convenio de confidencialidad con PyMEs del Parque Industrial de Burzaco hasta el 30 de junio de 2027.',
        ],
    ],
]);

$pub4 = $createItem([
    'collection_id' => $colLog,
    'submitter_id' => $invId,
    'access_level' => 'campus',
    'meta' => [
        'dc.title' => ['Matriz Origen-Destino y Simulación de Flujos de Carga Pesada en el Parque Industrial de Burzaco (Dataset Interno UNaB)'],
        'dc.contributor.author' => ['Sosa, Valeria', 'Acosta, Julián'],
        'dc.date.issued' => ['2026-08-22'],
        'dc.type' => ['Dataset de Investigación'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Logística y Transporte', 'Burzaco', 'Dataset', 'Simulación'],
        'dc.description.abstract' => ['Relevamiento completo de horarios de ingreso, tipología vehicular y nodos de congestión en accesos a Ruta Provincial 4 y Ruta 16. Disponible exclusivamente para usuarios autenticados de la comunidad UNaB.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['Uso Académico Exclusivo Comunidad UNaB'],
    ],
    'pdf' => [
        'filename' => 'Manual_Dataset_Logistica_SIPAB_ComunidadUNaB.pdf',
        'dept' => 'Licenciatura en Logistica y Transporte — UNaB',
        'paragraphs' => [
            'ACCESO COMUNIDAD UNaB: Manual metodologico y diccionario de variables del relevamiento origen-destino realizado en el Sector Industrial Planificado de Almirante Brown.',
        ],
    ],
]);

$pub5 = $createItem([
    'collection_id' => $colCrisArt,
    'submitter_id' => $invId,
    'meta' => [
        'dc.title' => ['Hacia un Campus Universitario Carbono-Neutral: Monitoreo Térmico y Consumo Eléctrico en Quinta Rocca'],
        'dc.contributor.author' => ['Méndez, Carlos Alberto', 'Sosa, Valeria'],
        'dc.date.issued' => ['2026-11-02'],
        'dc.type' => ['Artículo Científico'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Eficiencia Energética', 'Quinta Rocca', 'IoT', 'Sustentabilidad'],
        'dc.identifier.doi' => ['10.5281/zenodo.unab.2026.1102'],
        'dc.description.abstract' => ['Artículo publicado con resultados preliminares del despliegue de sensores ambientales en aulas y laboratorios del Campus Quinta Rocca de la UNaB en Burzaco, alcanzando ahorros del 22% en climatización.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'Articulo_Quinta_Rocca_Eficiencia_Energetica_2026.pdf',
        'dept' => 'Secretaria de Investigacion y Posgrado — UNaB',
        'paragraphs' => [
            'RESUMEN: El predio Quinta Rocca combina patrimonio arquitectonico historico con nuevos edificios academicos sustentables. Presentamos la arquitectura de monitoreo IoT desplegada durante 2026.',
        ],
    ],
]);

$pub6 = $createItem([
    'collection_id' => $colPol,
    'submitter_id' => $adminId,
    'meta' => [
        'dc.title' => ['Gobierno Abierto y Participación Juvenil en Gobiernos Locales del Conurbano Bonaerense (2019–2025)'],
        'dc.contributor.author' => ['Benítez, Florencia'],
        'dc.contributor.advisor' => ['Sosa, Valeria'],
        'dc.date.issued' => ['2025-11-14'],
        'dc.type' => ['Tesis de Grado'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Ciencia Política', 'Gobierno Abierto', 'Participación Ciudadana', 'Almirante Brown'],
        'dc.description.abstract' => ['Análisis comparado de portales de transparencia activa, presupuestos participativos y canales digitales de comunicación pública en municipios de la Tercera Sección Electoral.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY-NC-SA 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'Tesis_Benitez_Gobierno_Abierto_UNaB.pdf',
        'dept' => 'Licenciatura en Ciencia Politica — UNaB',
        'paragraphs' => [
            'CAPITULO 1: El acceso a la informacion publica local constituye un pilar de la calidad democratica. Se analizaron doce portales municipales entre 2019 y 2025.',
        ],
    ],
]);

$pub7 = $createItem([
    'collection_id' => $colSal,
    'submitter_id' => $adminId,
    'meta' => [
        'dc.title' => ['Estrategias de Enfermería Comunitaria en Centros de Atención Primaria de Almirante Brown'],
        'dc.contributor.author' => ['Cabrera, Nadia Soledad'],
        'dc.date.issued' => ['2025-09-20'],
        'dc.type' => ['Tesis de Grado'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Enfermería', 'Salud Comunitaria', 'Atención Primaria'],
        'dc.description.abstract' => ['Estudio descriptivo sobre el rol territorial de los equipos de enfermería en CAPS de Rafael Calzada, Claypole y Burzaco en prevención de enfermedades crónicas no transmisibles.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY-NC 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'Tesis_Cabrera_Enfermeria_Comunitaria_UNaB.pdf',
        'dept' => 'Licenciatura en Enfermeria — UNaB',
        'paragraphs' => [
            'OBJETIVO: Evaluar las practicas de educacion sanitaria y seguimiento domiciliario en centros de atencion primaria del partido de Almirante Brown.',
        ],
    ],
]);

$pub8 = $createItem([
    'collection_id' => $colMat,
    'submitter_id' => $adminId,
    'meta' => [
        'dc.title' => ['Modelización Matemática con GeoGebra en Escuelas Secundarias Técnicas del Sur del Conurbano'],
        'dc.contributor.author' => ['Ibarra, Hernán'],
        'dc.date.issued' => ['2024-12-03'],
        'dc.type' => ['Trabajo Final Integrador'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Enseñanza de la Matemática', 'GeoGebra', 'Educación Técnica'],
        'dc.description.abstract' => ['Propuesta didáctica mediada por software dinámico para el aprendizaje significativo de funciones cuadráticas y cálculo diferencial en escuelas secundarias técnicas.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY-SA 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'TFI_Ibarra_Modelizacion_GeoGebra_UNaB.pdf',
        'dept' => 'Licenciatura en Ensenanza de la Matematica — UNaB',
        'paragraphs' => [
            'FUNDAMENTACION: La integracion de herramientas visuales interactivas favorece la comprension de la variacion y el concepto de derivada en estudiantes de escuelas tecnicas.',
        ],
    ],
]);

$pub9 = $createItem([
    'collection_id' => $colDis,
    'submitter_id' => $adminId,
    'meta' => [
        'dc.title' => ['Ecodiseño de Mobiliario Urbano Modular con Polímeros Reciclados para Espacios Públicos'],
        'dc.contributor.author' => ['Navarro, Camila'],
        'dc.date.issued' => ['2025-07-11'],
        'dc.type' => ['Trabajo Final Integrador'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Diseño Industrial', 'Ecodiseño', 'Economía Circular'],
        'dc.description.abstract' => ['Desarrollo proyectual de equipamiento urbano fabricable mediante extrusión de plástico recuperado en cooperativas locales de reciclado.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY-NC-SA 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'TFI_Navarro_Ecodiseno_Mobiliario_UNaB.pdf',
        'dept' => 'Tecnicatura en Diseno y Desarrollo de Producto — UNaB',
        'paragraphs' => [
            'MEMORIA DESCRIPTIVA: El proyecto articula principios de economia circular, resistencia estructural a la intemperie y facilidad de ensamblado sin herramental complejo.',
        ],
    ],
]);

$pub10 = $createItem([
    'collection_id' => $colAdm,
    'submitter_id' => $invId,
    'meta' => [
        'dc.title' => ['Digitalización Financiera y Acceso al Crédito en PyMEs Manufactureras de Almirante Brown'],
        'dc.contributor.author' => ['Ledesma, Martín', 'Sosa, Valeria'],
        'dc.date.issued' => ['2026-04-19'],
        'dc.type' => ['Artículo Científico'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Administración', 'PyMEs', 'Inclusión Financiera'],
        'dc.description.abstract' => ['Estudio empírico sobre la adopción de herramientas fintech, facturación electrónica y gestión de flujo de caja en 65 PyMEs industriales de Almirante Brown.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'Articulo_Ledesma_Sosa_PyMEs_Financiamiento_UNaB.pdf',
        'dept' => 'Departamento de Ciencias de la Produccion — UNaB',
        'paragraphs' => [
            'RESULTADOS: El 74% de las empresas encuestadas incorporo billeteras corporativas y descuento digital de cheques durante los ultimos tres anos.',
        ],
    ],
]);

$pub11 = $createItem([
    'collection_id' => $colQuinta,
    'submitter_id' => $userIds['biblioteca@unab.edu.ar'],
    'meta' => [
        'dc.title' => ['Historia Arquitectónica y Patrimonial de la Quinta Rocca en Burzaco: De Residencia Histórica a Campus UNaB'],
        'dc.contributor.author' => ['Fernández, Lucía'],
        'dc.date.issued' => ['2024-08-17'],
        'dc.type' => ['Documento Institucional'],
        'dc.language.iso' => ['es'],
        'dc.subject' => ['Quinta Rocca', 'Burzaco', 'Patrimonio Histórico', 'Almirante Brown', 'UNaB'],
        'dc.description.abstract' => ['Dossier histórico y relevamiento documental del predio Quinta Rocca (Blas Parera 132, Burzaco), sede del Campus Universitario de la Universidad Nacional Guillermo Brown desde la recuperación patrimonial del parque arbolado y su casona emblemática.'],
        'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
        'dc.rights' => ['CC BY 4.0 Internacional'],
    ],
    'pdf' => [
        'filename' => 'Dossier_Patrimonial_Quinta_Rocca_UNaB.pdf',
        'dept' => 'Archivo Historico UNaB — Quinta Rocca',
        'paragraphs' => [
            'RESENA HISTORICA: Emplazada en Blas Parera 132, Burzaco, la Quinta Rocca conserva especies arboreas centenarias y una casona de valor patrimonial integrada al proyecto academico de la UNaB.',
            'IDENTIDAD TERRITORIAL: La recuperacion del predio para la educacion publica superior consolida un polo cientifico y cultural abierto a toda la comunidad de Almirante Brown.',
        ],
    ],
]);

// Map pub5 also to colDatos (DSpace Item Mapper demo)
$pdo->prepare('INSERT IGNORE INTO item_collections (item_id, collection_id) VALUES (?, ?)')->execute([$pub5, $colDatos]);

// Link CRIS Entities <-> Publications
CrisService::linkEntities($resMendez, $pub1, 'isAdvisorOfPublication');
CrisService::linkEntities($projLog, $pub1, 'isProjectOfPublication');
CrisService::linkEntities($resSosa, $projLog, 'isAuthorOfPublication');
CrisService::linkEntities($resMendez, $projIa, 'isAuthorOfPublication');
CrisService::linkEntities($projIa, $pub5, 'isProjectOfPublication');
CrisService::linkEntities($resMendez, $pub5, 'isAuthorOfPublication');
CrisService::linkEntities($resSosa, $pub5, 'isAuthorOfPublication');
CrisService::linkEntities($resSosa, $pub4, 'isAuthorOfPublication');
CrisService::linkEntities($projLog, $pub4, 'isProjectOfPublication');
CrisService::linkEntities($resSosa, $pub10, 'isAuthorOfPublication');
CrisService::linkEntities($resFernandez, $pub11, 'isAuthorOfPublication');

echo "[OK] 16 registros archivados (11 publicaciones con PDF + 3 investigadores CRIS + 2 proyectos CRIS) creados.\n";

// Seed 2 Active Workflow Items (Step 1 in Pool & Step 2 Claimed by Bibliotecario)
$wf1Id = SubmissionWorkflowService::createWorkspaceItem($colDatos, $estId, 'Publication', 'open');
MetadataService::setItemMetadata($wf1Id, [
    'dc.title' => ['Detección Temprana de Deserción Estudiantil mediante Redes Neuronales Tabulares (Envío en Revisión Paso 1)'],
    'dc.contributor.author' => ['Gómez, Tomás'],
    'dc.date.issued' => ['2026-12-10'],
    'dc.type' => ['Trabajo Final Integrador'],
    'dc.language.iso' => ['es'],
    'dc.subject' => ['Educación Superior', 'Deep Learning', 'UNaB'],
    'dc.description.abstract' => ['Envío de prueba actualmente en Paso 1 (Pool de Revisores) esperando ser reclamado y aprobado en Mi DSpace.'],
    'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
]);
SubmissionWorkflowService::deposit($wf1Id, ['id' => $estId, 'first_name' => 'Tomás', 'last_name' => 'Gómez', 'email' => 'estudiante@unab.edu.ar', 'is_admin' => 0, 'groups' => ['submitters']], 'Licencia UNaB');

$wf2Id = SubmissionWorkflowService::createWorkspaceItem($colPol, $invId, 'Publication', 'open');
MetadataService::setItemMetadata($wf2Id, [
    'dc.title' => ['Comunicación Digital y Territorio en Universidades del Bicentenario (Envío en Paso 2 Curación)'],
    'dc.contributor.author' => ['Sosa, Valeria'],
    'dc.date.issued' => ['2026-12-11'],
    'dc.type' => ['Ponencia de Congreso'],
    'dc.language.iso' => ['es'],
    'dc.subject' => ['Comunicación Digital', 'Universidades Nacionales'],
    'dc.description.abstract' => ['Envío de prueba que ya superó el Paso 1 y espera curación de metadatos en Paso 2.'],
    'dc.publisher' => ['Universidad Nacional Guillermo Brown'],
]);
SubmissionWorkflowService::deposit($wf2Id, ['id' => $invId, 'first_name' => 'Valeria', 'last_name' => 'Sosa', 'email' => 'investigador@unab.edu.ar', 'is_admin' => 0, 'groups' => ['submitters']], 'Licencia UNaB');
$wf2RowId = (int) $pdo->query("SELECT id FROM workflow_items WHERE item_id = {$wf2Id}")->fetchColumn();
SubmissionWorkflowService::approveStep($wf2RowId, ['id' => $userIds['revisor@unab.edu.ar'], 'is_admin' => 0, 'groups' => ['reviewers']], 'Verificación formal aprobada en Paso 1.');

// Seed 1 Pending Copy Request on Embargoed Item ($pub3)
$pdo->prepare(
    'INSERT INTO copy_requests (token, item_id, requester_name, requester_email, requester_affiliation, justification, all_files, status)
     VALUES (?, ?, ?, ?, ?, ?, 1, "pending")'
)->execute([
    bin2hex(random_bytes(32)),
    $pub3,
    'Dr. Ignacio Pereyra',
    'ipereyra@conicet.gov.ar',
    'CONICET — Instituto de Ingeniería Industrial',
    'Solicito acceso al capítulo metodológico sobre el protocolo MQTT para evaluación comparativa en proyecto académico sin fines comerciales.',
]);

// Seed 6 Months of Historical Usage Events for Rich Charts
$archivedIds = [$pub1, $pub2, $pub3, $pub4, $pub5, $pub6, $pub7, $pub8, $pub9, $pub10, $pub11];
$months = ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'];
$ueIns = $pdo->prepare('INSERT INTO usage_events (event_type, item_id, ip_hash, period_ym, created_at) VALUES (?, ?, ?, ?, ?)');
$updViews = $pdo->prepare('UPDATE items SET views_count = views_count + ?, downloads_count = downloads_count + ? WHERE id = ?');

foreach ($months as $mIdx => $ym) {
    foreach ($archivedIds as $iIdx => $iid) {
        $views = 8 + (($mIdx * 3 + $iIdx * 2) % 14);
        $dls = 3 + (($mIdx * 2 + $iIdx) % 9);
        for ($v = 0; $v < $views; $v++) {
            $ueIns->execute(['item_view', $iid, hash('sha256', "seed_v_{$ym}_{$iid}_{$v}"), $ym, "{$ym}-15 10:00:00"]);
        }
        for ($d = 0; $d < $dls; $d++) {
            $ueIns->execute(['bitstream_download', $iid, hash('sha256', "seed_d_{$ym}_{$iid}_{$d}"), $ym, "{$ym}-15 11:00:00"]);
        }
        $updViews->execute([$views, $dls, $iid]);
    }
}

SettingsService::set('show_demo_accounts', '1');

echo "[OK] Flujo de trabajo (Pasos 1 y 2), solicitud de copia y métricas históricas de 6 meses sembradas.\n";
echo "=== Instalación completada con éxito. Visite http://localhost/biblioteca/ ===\n";
