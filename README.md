# UNaB Digital — Repositorio Institucional (Réplica DSpace 10.x + CRIS)

![Logo UNaB](public/img/icono.png)

Plataforma de biblioteca virtual y repositorio institucional de acceso abierto para la **Universidad Nacional Guillermo Brown (UNaB)**, diseñada replicando la arquitectura funcional de **DSpace 10.x** (incluida la fusión **DSpace-CRIS**) utilizando **HTML5, CSS3, JavaScript vanilla, PHP 8.5 y MariaDB / MySQL (XAMPP)**.

---

## Características y Módulos Principales

- **Jerarquía Institucional y Handles Persistentes:** Comunidades, Subcomunidades (CTEs recursivos `WITH RECURSIVE`), Colecciones y asignación automática de Handles (`123456789/xxx`) resueltos en `/handle/{prefix}/{suffix}`.
- **Metadatos Dublin Core Calificado & Autoridades Controladas:** Esquemas `dc`, `dspace` y `cris`, vista simple y completa (`?view=full`), autoridades normalizadas y generador de citas (**APA 7**, **IEEE**, **MLA**, **BibTeX** `.bib` y **RIS** `.ris`).
- **Descubrimiento (`Discovery`) y Navegación A–Z:** Búsqueda `FULLTEXT` en MariaDB + tabla materializada `item_facets` con facetas dinámicas laterales (Autor, Materia, Tipo, Año, Acceso, Idioma), filtros avanzados por campo y navegación alfabética (`/browse`).
- **Bitstreams Protegidos, Embargos y *Request a Copy*:** Almacenamiento aislado en `storage/assetstore/` bloqueado vía Apache `.htaccess`, servido únicamente tras verificar políticas (`open`, `embargo`, `campus`, `restricted`), visor PDF integrado y flujo de solicitud de copia.
- **Asistente de Depósito (4 Pasos) y Flujo Editorial (3 Etapas):** Carga de metadatos → Bitstreams (`ORIGINAL`, `THUMBNAIL`, `TEXT`) → Licencia UNaB (`LICENSE`) → Depósito, con bandeja **Mi DSpace** (Pool, Reclamo, Paso 1 Revisión, Paso 2 Curación inline, Paso 3 Publicación, Devolución al autor).
- **Módulo CRIS UNaB (DSpace 10.x):** Perfiles de Investigadores (`Person` con ORCID), Proyectos (`Project`) y relaciones bidireccionales en `/cris`.
- **Catálogos Controlados:** ABM de **Unidades Académicas y Carreras UNaB** (`/admin/academic-units`) y **Organismos Financiadores CRIS** (`/admin/funders`).
- **Carga y Descarga Masiva CSV en todos los ABM:** Exportación, descarga de plantillas e importación *upsert* (delimitador `,` o `;` auto-detectado) para Comunidades, Colecciones, Unidades/Carreras, Financiadores, EPersons, Grupos, Campos de Metadatos, Autoridades e Ítems.
- **Interoperabilidad OAI-PMH 2.0:** Proveedor XML completo en `/oai` (`Identify`, `ListMetadataFormats`, `ListSets`, `ListIdentifiers`, `ListRecords`, `GetRecord`) + explorador interactivo en `/oai-explorer`.
- **Auditoría, Estadísticas y Preservación:** Panel de **Auditoría Institucional** de solo lectura (`/auditoria`), verificador de integridad **SHA-256 (*Fixity Checker*)**, gráficos SVG de uso (`/statistics`) y toggle para ocultar cuentas de prueba en `/login`.
- **Documentación Integrada y Manual PDF:** Centro web interactivo (`/guia`) y manual completo descargable ([Manual-Usuario-y-Administracion-UNaB-Digital.pdf](Manual-Usuario-y-Administracion-UNaB-Digital.pdf)).

---

## Seguridad (OWASP Top 10) y Rendimiento

- Endurecimiento Apache en `.htaccess` (`CSP`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, bloqueo `403` directo a `app/`, `config/`, `database/`, `storage/`, `bin/` y extensiones sensibles).
- `PDO` con sentencias preparadas (`ATTR_EMULATE_PREPARES => false`), escape contextual (`e()`), CSRF obligatorio con `hash_equals` en todos los `POST`, contraseñas con `PASSWORD_ARGON2ID` y limitación de intentos de login (`login_attempts`).
- Validación MIME real con `finfo`, prevención de inyección de fórmulas en CSV y anonimización diaria de IP en `usage_events`.

---

## Requisitos e Instalación en XAMPP

1. **Requisitos:** PHP `>= 8.2` (probado en `PHP 8.5.13`) con `pdo_mysql`, `mbstring`, `fileinfo`, `xmlwriter`, `openssl`; MariaDB `10.11+` / MySQL `8.0+`; Apache con `mod_rewrite` y `AllowOverride All`.
2. **Clonar/Copiar en XAMPP:** Ubicar el proyecto en `C:\xampp\htdocs\biblioteca` y crear la base de datos vacía `biblioteca` en MySQL (`usuario: root`, `contraseña: ""`, configurable en `config/config.php`).

### Opción A: Instalación con Datos de Demostración UNaB
```powershell
C:\xampp\php\php.exe bin/install.php
```
Crea todas las tablas, 7 comunidades/subcomunidades, 13 colecciones, 23 carreras/unidades, 12 financiadores, 16 ítems archivados (incluyendo PDFs, ítem embargado y solo-campus) y 6 cuentas de prueba visibles en `/login`.

### Opción B: Reinicio Limpio a Producción (Solo Usuario Administrador)
```powershell
# Vía SQL directo (conserva esquemas, grupos, carreras y financiadores; elimina contenido de prueba):
Get-Content database\reset_only_admin.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root biblioteca

# O vía CLI PHP (también limpia archivos en storage/assetstore):
C:\xampp\php\php.exe bin/reset_only_admin.php
```
- **Credencial única inicial:** `admin@unab.edu.ar` / `AdminUNaB2026!` *(cambiar inmediatamente desde `/profile`)*.
- Oculta automáticamente el bloque de cuentas de prueba en `/login` (`show_demo_accounts = 0`, configurable luego en `/admin`).

---

## Estructura del Proyecto

```text
biblioteca/
├── app/
│   ├── Controllers/      # Controladores MVC (Home, Search, Item, Submission, MyDspace, Admin, Audit, Help, Oai...)
│   ├── Core/             # Router, Database (PDO), Auth, PolicyService, Security, View, PdfGenerator
│   ├── Services/         # Lógica DSpace 10 (Metadata, Hierarchy, Discovery, Bitstream, CRIS, OAI-PMH, AbmCsv...)
│   └── Views/            # Plantillas PHP + layout UNaB + ayudas contextuales
├── bin/                  # Scripts CLI (install.php, reset_only_admin.php, generate_manual.php)
├── config/               # Configuración de base de datos, rutas y seguridad
├── database/             # schema.sql y reset_only_admin.sql
├── public/               # CSS, JS vanilla, img/icono.png y docs/Manual-UNaB-Digital.pdf
├── storage/              # assetstore protegido y logs internos (.htaccess Deny)
├── .htaccess             # Cabeceras de seguridad y front controller routing
└── index.php             # Punto de entrada único
```

---

## Documentación

- **En la web:** `http://localhost/biblioteca/guia`
- **En PDF:** [Manual-Usuario-y-Administracion-UNaB-Digital.pdf](Manual-Usuario-y-Administracion-UNaB-Digital.pdf)
- **Regenerar Manual PDF por CLI:** `C:\xampp\php\php.exe bin/generate_manual.php`
