-- ============================================================================
-- UNaB Digital (DSpace 10.x) — Script SQL de Reinicio Limpio a Producción
-- Deja la base de datos vacía de ítems/comunidades de prueba y con UN SOLO
-- usuario administrador:
--   Email:      admin@unab.edu.ar
--   Contraseña: AdminUNaB2026!  (cambiar inmediatamente al ingresar en /profile)
--   Configuración: oculta la tabla de cuentas de prueba en /login (show_demo_accounts = 0)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE audit_logs;
TRUNCATE TABLE usage_events;
TRUNCATE TABLE workflow_logs;
TRUNCATE TABLE workflow_items;
TRUNCATE TABLE copy_requests;
TRUNCATE TABLE resource_policies;
TRUNCATE TABLE bitstreams;
TRUNCATE TABLE bundles;
TRUNCATE TABLE entity_relationships;
TRUNCATE TABLE item_facets;
TRUNCATE TABLE metadata_values;
TRUNCATE TABLE item_collections;
TRUNCATE TABLE items;
TRUNCATE TABLE authorities;
TRUNCATE TABLE collection_roles;
TRUNCATE TABLE collections;
TRUNCATE TABLE communities;
TRUNCATE TABLE login_attempts;
TRUNCATE TABLE eperson_groups;
TRUNCATE TABLE `groups`;
TRUNCATE TABLE epersons;
TRUNCATE TABLE handle_sequences;
TRUNCATE TABLE system_settings;
TRUNCATE TABLE academic_units;
TRUNCATE TABLE funding_agencies;
TRUNCATE TABLE metadata_fields;
TRUNCATE TABLE metadata_schemas;

SET FOREIGN_KEY_CHECKS = 1;

-- Secuencia de Handles persistentes (comienza en 123456789/1)
INSERT INTO handle_sequences (id, next_val) VALUES (1, 1);

-- Configuración inicial de producción (oculta cuentas de prueba en /login)
INSERT INTO system_settings (setting_key, setting_value) VALUES
('show_demo_accounts', '0');

-- Esquemas y Registro de Metadatos Dublin Core Calificado + DSpace + CRIS 10.x
INSERT INTO metadata_schemas (id, short_id, namespace_uri) VALUES
(1, 'dc', 'http://dublincore.org/documents/dcmi-terms/'),
(2, 'dspace', 'http://digital-repositories.org/ontologies/dspace/0.1.0#'),
(3, 'cris', 'https://wiki.lyrasis.org/display/DSPACECRIS/');

INSERT INTO metadata_fields (schema_id, element, qualifier, scope_note) VALUES
(1, 'title', NULL, 'Título principal de la obra o entidad'),
(1, 'title', 'alternative', 'Subtítulo o título alternativo'),
(1, 'contributor', 'author', 'Autor o creador principal'),
(1, 'contributor', 'advisor', 'Director de tesis o tutor académico'),
(1, 'contributor', 'editor', 'Editor o compilador'),
(1, 'date', 'issued', 'Fecha de publicación o defensa'),
(1, 'date', 'available', 'Fecha de disponibilidad en repositorio'),
(1, 'date', 'accessioned', 'Fecha de incorporación al archivo'),
(1, 'subject', NULL, 'Palabras clave o descriptores temáticos'),
(1, 'description', 'abstract', 'Resumen analítico'),
(1, 'description', 'sponsorship', 'Financiamiento, beca o subsidio'),
(1, 'identifier', 'uri', 'Handle URI persistente'),
(1, 'identifier', 'isbn', 'ISBN'),
(1, 'identifier', 'issn', 'ISSN'),
(1, 'identifier', 'doi', 'Identificador DOI'),
(1, 'identifier', 'orcid', 'Identificador ORCID'),
(1, 'type', NULL, 'Tipo documental COAR/DSpace'),
(1, 'language', 'iso', 'Idioma ISO 639-1'),
(1, 'publisher', NULL, 'Institución editora'),
(1, 'rights', NULL, 'Derechos y licencia Creative Commons'),
(1, 'rights', 'uri', 'URI de la licencia'),
(1, 'relation', 'ispartof', 'Serie o colección relacionada'),
(2, 'entity', 'type', 'Tipo de entidad DSpace 10 (Publication, Person, Project)'),
(3, 'person', 'affiliation', 'Departamento / Unidad académica UNaB'),
(3, 'person', 'specialty', 'Líneas de investigación'),
(3, 'project', 'code', 'Código de proyecto acreditado'),
(3, 'project', 'funder', 'Organismo financiador'),
(3, 'project', 'status', 'Estado de ejecución del proyecto');

-- 8 Grupos base DSpace
INSERT INTO `groups` (id, slug, name, description, is_system) VALUES
(1, 'anonymous', 'Anonymous', 'Visitantes públicos no autenticados', 1),
(2, 'authenticated', 'Authenticated', 'Usuarios con sesión institucional UNaB', 1),
(3, 'administrators', 'Administrator', 'Administradores generales del repositorio', 1),
(4, 'submitters', 'Submitters UNaB', 'Estudiantes, graduados y docentes habilitados para depositar', 1),
(5, 'reviewers', 'Reviewers Paso 1', 'Revisores académicos (Paso 1 de flujo)', 1),
(6, 'metadata_editors', 'Metadata Editors Paso 2/3', 'Bibliotecarios y curadores de metadatos (Pasos 2 y 3)', 1),
(7, 'investigadores_cris', 'Investigadores CRIS UNaB', 'Docentes e investigadores habilitados para gestionar perfiles Person y proyectos Project CRIS', 1),
(8, 'auditores', 'Auditores Institucionales', 'Acceso de solo lectura a registros de auditoría, trazabilidad editorial e integridad SHA-256', 1);

-- Catálogo oficial UNaB de Unidades Académicas y Carreras
INSERT INTO academic_units (unit_type, name, parent_department, code, is_active, sort_order) VALUES
('Departamento', 'Departamento de Ciencias Básicas y Tecnología', NULL, 'DCBT', 1, 1),
('Departamento', 'Departamento de Ciencias de la Producción', NULL, 'DCP', 1, 2),
('Departamento', 'Departamento de Ciencias Sociales y Humanidades', NULL, 'DCSH', 1, 3),
('Licenciatura / Grado', 'Licenciatura en Ciencias de Datos', 'Departamento de Ciencias Básicas y Tecnología', 'LCD', 1, 10),
('Licenciatura / Grado', 'Licenciatura en Administración', 'Departamento de Ciencias de la Producción', 'LA', 1, 11),
('Licenciatura / Grado', 'Licenciatura en Ciencia Política', 'Departamento de Ciencias Sociales y Humanidades', 'LCP', 1, 12),
('Licenciatura / Grado', 'Licenciatura en Logística y Transporte', 'Departamento de Ciencias de la Producción', 'LLT', 1, 13),
('Licenciatura / Grado', 'Licenciatura en Enfermería', 'Departamento de Ciencias Sociales y Humanidades', 'LE', 1, 14),
('Licenciatura / Grado', 'CCC Licenciatura en Enseñanza de la Matemática', 'Departamento de Ciencias Básicas y Tecnología', 'LEM', 1, 15),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Programación', 'Departamento de Ciencias Básicas y Tecnología', 'TUP', 1, 20),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Ciencias de Datos', 'Departamento de Ciencias Básicas y Tecnología', 'TUCD', 1, 21),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Automatización y Control', 'Departamento de Ciencias Básicas y Tecnología', 'TUAC', 1, 22),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Comunicación Digital', 'Departamento de Ciencias Sociales y Humanidades', 'TUComD', 1, 23),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Diseño y Desarrollo de Producto', 'Departamento de Ciencias de la Producción', 'TUDDP', 1, 24),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Logística y Transporte', 'Departamento de Ciencias de la Producción', 'TULT', 1, 25),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Gestión de las Organizaciones', 'Departamento de Ciencias de la Producción', 'TUGO', 1, 26),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Acompañamiento Terapéutico', 'Departamento de Ciencias Sociales y Humanidades', 'TUAT', 1, 27),
('Tecnicatura / Pregrado', 'Tecnicatura Universitaria en Prótesis Dental', 'Departamento de Ciencias Sociales y Humanidades', 'TUPD', 1, 28),
('Posgrado / Investigación', 'Secretaría de Investigación y Posgrado', NULL, 'SIP', 1, 30),
('Área Institucional', 'Biblioteca Central UNaB — Quinta Rocca', NULL, 'BIBLIO', 1, 40),
('Área Institucional', 'Rectorado — Dirección de Biblioteca Digital', NULL, 'RECT', 1, 41),
('Área Institucional', 'Auditoría y Calidad Institucional', NULL, 'AUD', 1, 42),
('Área Institucional', 'Externo / Otra Institución', NULL, 'EXT', 1, 99);

-- Catálogo oficial de Organismos Financiadores CRIS
INSERT INTO funding_agencies (agency_scope, name, acronym, is_active, sort_order) VALUES
('Institucional UNaB', 'Secretaría de Investigación y Posgrado — UNaB', 'UNaB-SIP', 1, 1),
('Institucional UNaB', 'UNaB — Convocatoria Proyectos Tecnológicos y Vinculación', 'UNaB-VIN', 1, 2),
('Institucional UNaB', 'Consejo Interuniversitario Nacional — Becas EVC-CIN', 'CIN', 1, 3),
('Nacional', 'CONICET — Consejo Nacional de Investigaciones Científicas y Técnicas', 'CONICET', 1, 10),
('Nacional', 'Agencia I+D+i — Fondo para la Investigación Científica y Tecnológica (FONCyT)', 'FONCyT', 1, 11),
('Nacional', 'Secretaría de Innovación, Ciencia y Tecnología de la Nación', 'SICyT', 1, 12),
('Nacional', 'Secretaría de Políticas Universitarias (SPU)', 'SPU', 1, 13),
('Provincial / Municipal', 'CIC — Comisión de Investigaciones Científicas de la Provincia de Buenos Aires', 'CIC-PBA', 1, 20),
('Provincial / Municipal', 'Fondo de Innovación Tecnológica de Buenos Aires (FITBA)', 'FITBA', 1, 21),
('Provincial / Municipal', 'Municipio de Almirante Brown — Vinculación Productiva SIPAB', 'MAB-SIPAB', 1, 22),
('Internacional / Otro', 'Programa Horizonte Europa / Cooperación Internacional', 'INT-EU', 1, 30),
('Internacional / Otro', 'Autofinanciado / Sin financiamiento externo', 'AUTO', 1, 99);

-- ÚNICO Usuario Administrador General (Pass: AdminUNaB2026!)
INSERT INTO epersons (id, uuid, email, password_hash, first_name, last_name, orcid, department, can_log_in, is_admin, language) VALUES
(1, '00000000-0000-4000-8000-000000000001', 'admin@unab.edu.ar', '$argon2id$v=19$m=65536,t=4,p=1$ZUs4OGlTaktZeFlOTmViUA$q3y/+6zT7uaFcW1Pu7oy6IE8WkKSXHwQefsckuheZAU', 'Administrador', 'UNaB Digital', NULL, 'Rectorado — Dirección de Biblioteca Digital', 1, 1, 'es');

INSERT INTO eperson_groups (eperson_id, group_id) VALUES
(1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8);
