-- UNaB Digital — DSpace 10.x Institutional Repository Schema (MariaDB 10.11+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS funding_agencies;
DROP TABLE IF EXISTS academic_units;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS usage_events;
DROP TABLE IF EXISTS workflow_logs;
DROP TABLE IF EXISTS workflow_items;
DROP TABLE IF EXISTS copy_requests;
DROP TABLE IF EXISTS resource_policies;
DROP TABLE IF EXISTS bitstreams;
DROP TABLE IF EXISTS bundles;
DROP TABLE IF EXISTS entity_relationships;
DROP TABLE IF EXISTS item_facets;
DROP TABLE IF EXISTS metadata_values;
DROP TABLE IF EXISTS item_collections;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS authorities;
DROP TABLE IF EXISTS metadata_fields;
DROP TABLE IF EXISTS metadata_schemas;
DROP TABLE IF EXISTS collection_roles;
DROP TABLE IF EXISTS collections;
DROP TABLE IF EXISTS communities;
DROP TABLE IF EXISTS handle_sequences;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS eperson_groups;
DROP TABLE IF EXISTS `groups`;
DROP TABLE IF EXISTS epersons;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE epersons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    orcid VARCHAR(32) NULL,
    department VARCHAR(180) NULL,
    phone VARCHAR(40) NULL,
    can_log_in TINYINT(1) NOT NULL DEFAULT 1,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    language VARCHAR(10) NOT NULL DEFAULT 'es',
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_eperson_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `groups` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE eperson_groups (
    eperson_id INT UNSIGNED NOT NULL,
    group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (eperson_id, group_id),
    CONSTRAINT fk_eg_eperson FOREIGN KEY (eperson_id) REFERENCES epersons(id) ON DELETE CASCADE,
    CONSTRAINT fk_eg_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    email VARCHAR(190) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_ip_time (ip_address, attempted_at),
    INDEX idx_login_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE handle_sequences (
    id TINYINT UNSIGNED PRIMARY KEY,
    next_val BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE communities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    handle VARCHAR(64) NOT NULL UNIQUE,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(220) NOT NULL,
    short_description VARCHAR(500) NULL,
    introductory_text MEDIUMTEXT NULL,
    copyright_text TEXT NULL,
    news_text TEXT NULL,
    logo_svg VARCHAR(80) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comm_parent (parent_id, sort_order),
    CONSTRAINT fk_comm_parent FOREIGN KEY (parent_id) REFERENCES communities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    handle VARCHAR(64) NOT NULL UNIQUE,
    community_id INT UNSIGNED NOT NULL,
    name VARCHAR(220) NOT NULL,
    short_description VARCHAR(500) NULL,
    introductory_text MEDIUMTEXT NULL,
    license_text MEDIUMTEXT NULL,
    default_entity_type VARCHAR(40) NOT NULL DEFAULT 'Publication',
    workflow_enabled TINYINT(1) NOT NULL DEFAULT 1,
    default_access ENUM('open','campus','embargo','restricted') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_col_community (community_id),
    CONSTRAINT fk_col_community FOREIGN KEY (community_id) REFERENCES communities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collection_roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    collection_id INT UNSIGNED NOT NULL,
    role_type ENUM('submitter','step1_reviewer','step2_editor','step3_approver','admin') NOT NULL,
    group_id INT UNSIGNED NULL,
    eperson_id INT UNSIGNED NULL,
    INDEX idx_cr_col_role (collection_id, role_type),
    CONSTRAINT fk_cr_collection FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_eperson FOREIGN KEY (eperson_id) REFERENCES epersons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metadata_schemas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    short_id VARCHAR(32) NOT NULL UNIQUE,
    namespace_uri VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metadata_fields (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schema_id INT UNSIGNED NOT NULL,
    element VARCHAR(64) NOT NULL,
    qualifier VARCHAR(64) NULL,
    scope_note VARCHAR(255) NULL,
    UNIQUE KEY uq_schema_elem_qual (schema_id, element, qualifier),
    CONSTRAINT fk_mf_schema FOREIGN KEY (schema_id) REFERENCES metadata_schemas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE authorities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    authority_type ENUM('author','subject','orcid','project') NOT NULL,
    canonical_value VARCHAR(190) NOT NULL,
    external_id VARCHAR(120) NULL,
    metadata_json TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_auth_type_val (authority_type, canonical_value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    handle VARCHAR(64) NULL UNIQUE,
    owning_collection_id INT UNSIGNED NOT NULL,
    submitter_id INT UNSIGNED NOT NULL,
    entity_type ENUM('Publication','Person','Project','OrgUnit') NOT NULL DEFAULT 'Publication',
    status ENUM('workspace','workflow_step1','workflow_step2','workflow_step3','archived','withdrawn') NOT NULL DEFAULT 'workspace',
    in_archive TINYINT(1) NOT NULL DEFAULT 0,
    discoverable TINYINT(1) NOT NULL DEFAULT 1,
    access_level ENUM('open','embargo','campus','restricted') NOT NULL DEFAULT 'open',
    embargo_until DATE NULL,
    embargo_reason VARCHAR(255) NULL,
    license_accepted_at DATETIME NULL,
    title VARCHAR(500) NOT NULL DEFAULT '',
    authors_cache TEXT NULL,
    advisors_cache TEXT NULL,
    subjects_cache TEXT NULL,
    abstract_cache MEDIUMTEXT NULL,
    issued_date VARCHAR(32) NULL,
    issued_year SMALLINT NULL,
    resource_type VARCHAR(80) NULL,
    language_code VARCHAR(16) NOT NULL DEFAULT 'es',
    views_count INT UNSIGNED NOT NULL DEFAULT 0,
    downloads_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FULLTEXT INDEX ft_discovery (title, authors_cache, subjects_cache, abstract_cache),
    INDEX idx_archive_discover (in_archive, discoverable, entity_type, issued_year),
    INDEX idx_collection_archive (owning_collection_id, in_archive, archived_at),
    INDEX idx_title_browse (in_archive, title(120)),
    INDEX idx_oai_harvest (in_archive, last_modified),
    INDEX idx_submitter_status (submitter_id, status),
    CONSTRAINT fk_item_col FOREIGN KEY (owning_collection_id) REFERENCES collections(id) ON DELETE RESTRICT,
    CONSTRAINT fk_item_sub FOREIGN KEY (submitter_id) REFERENCES epersons(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE item_collections (
    item_id INT UNSIGNED NOT NULL,
    collection_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (item_id, collection_id),
    CONSTRAINT fk_ic_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_ic_col FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metadata_values (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    field_id INT UNSIGNED NOT NULL,
    text_value MEDIUMTEXT NOT NULL,
    text_lang VARCHAR(16) NULL DEFAULT 'es',
    place SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    authority_id INT UNSIGNED NULL,
    confidence SMALLINT NOT NULL DEFAULT 600,
    INDEX idx_mv_item_field (item_id, field_id, place),
    CONSTRAINT fk_mv_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_mv_field FOREIGN KEY (field_id) REFERENCES metadata_fields(id) ON DELETE CASCADE,
    CONSTRAINT fk_mv_auth FOREIGN KEY (authority_id) REFERENCES authorities(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE item_facets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    facet_type ENUM('author','subject','advisor','type','year','language','access') NOT NULL,
    facet_value VARCHAR(190) NOT NULL,
    INDEX idx_facet_agg (facet_type, facet_value, item_id),
    INDEX idx_facet_item (item_id),
    CONSTRAINT fk_if_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE entity_relationships (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    left_item_id INT UNSIGNED NOT NULL,
    right_item_id INT UNSIGNED NOT NULL,
    relation_type ENUM('isAuthorOfPublication','isProjectOfPublication','isOrgUnitOfPerson','isAdvisorOfPublication') NOT NULL,
    UNIQUE KEY uq_rel (left_item_id, right_item_id, relation_type),
    INDEX idx_rel_right (right_item_id, relation_type),
    CONSTRAINT fk_rel_left FOREIGN KEY (left_item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_rel_right FOREIGN KEY (right_item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bundles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    name ENUM('ORIGINAL','THUMBNAIL','LICENSE','TEXT') NOT NULL,
    UNIQUE KEY uq_bundle_item_name (item_id, name),
    CONSTRAINT fk_bundle_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bitstreams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    bundle_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    checksum_sha256 CHAR(64) NOT NULL,
    storage_key CHAR(64) NOT NULL,
    description VARCHAR(500) NULL,
    sequence_id INT NOT NULL DEFAULT 1,
    access_level ENUM('inherit','open','embargo','campus','restricted') NOT NULL DEFAULT 'inherit',
    embargo_until DATE NULL,
    downloads_count INT UNSIGNED NOT NULL DEFAULT 0,
    checksum_verified_at DATETIME NULL,
    checksum_status ENUM('ok','missing','mismatch') NOT NULL DEFAULT 'ok',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bit_bundle (bundle_id, sequence_id),
    CONSTRAINT fk_bit_bundle FOREIGN KEY (bundle_id) REFERENCES bundles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resource_policies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resource_type ENUM('community','collection','item','bitstream') NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    action ENUM('READ','WRITE','ADD','ADMIN') NOT NULL DEFAULT 'READ',
    group_id INT UNSIGNED NULL,
    eperson_id INT UNSIGNED NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    INDEX idx_rp_lookup (resource_type, resource_id, action),
    CONSTRAINT fk_rp_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_eperson FOREIGN KEY (eperson_id) REFERENCES epersons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE copy_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token CHAR(64) NOT NULL UNIQUE,
    item_id INT UNSIGNED NOT NULL,
    bitstream_id INT UNSIGNED NULL,
    requester_name VARCHAR(150) NOT NULL,
    requester_email VARCHAR(190) NOT NULL,
    requester_affiliation VARCHAR(200) NULL,
    justification TEXT NOT NULL,
    all_files TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    decided_by INT UNSIGNED NULL,
    decision_note TEXT NULL,
    decided_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cr_status (status, created_at),
    CONSTRAINT fk_copy_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_copy_bit FOREIGN KEY (bitstream_id) REFERENCES bitstreams(id) ON DELETE SET NULL,
    CONSTRAINT fk_copy_decider FOREIGN KEY (decided_by) REFERENCES epersons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workflow_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL UNIQUE,
    collection_id INT UNSIGNED NOT NULL,
    current_step ENUM('step1_review','step2_edit','step3_approve') NOT NULL DEFAULT 'step1_review',
    owner_id INT UNSIGNED NULL,
    claimed_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wf_step_owner (current_step, owner_id),
    CONSTRAINT fk_wf_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_wf_col FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
    CONSTRAINT fk_wf_owner FOREIGN KEY (owner_id) REFERENCES epersons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workflow_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    step_name VARCHAR(40) NOT NULL,
    action ENUM('submitted','claimed','released','approved_step','returned_to_author','archived','withdrawn') NOT NULL,
    comments TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wfl_item (item_id, created_at),
    CONSTRAINT fk_wfl_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_wfl_actor FOREIGN KEY (actor_id) REFERENCES epersons(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usage_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type ENUM('item_view','bitstream_download') NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    bitstream_id INT UNSIGNED NULL,
    community_id INT UNSIGNED NULL,
    collection_id INT UNSIGNED NULL,
    eperson_id INT UNSIGNED NULL,
    ip_hash CHAR(64) NOT NULL,
    period_ym CHAR(7) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ue_month_type (period_ym, event_type),
    INDEX idx_ue_item_dedup (item_id, event_type, ip_hash, created_at),
    CONSTRAINT fk_ue_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id INT UNSIGNED NULL,
    details_json TEXT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_time (created_at),
    INDEX idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE academic_units (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unit_type ENUM('Departamento','Licenciatura / Grado','Tecnicatura / Pregrado','Posgrado / Investigación','Área Institucional') NOT NULL DEFAULT 'Licenciatura / Grado',
    name VARCHAR(190) NOT NULL UNIQUE,
    parent_department VARCHAR(190) NULL,
    code VARCHAR(32) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_au_type_active (is_active, unit_type, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE funding_agencies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_scope ENUM('Institucional UNaB','Nacional','Provincial / Municipal','Internacional / Otro') NOT NULL DEFAULT 'Nacional',
    name VARCHAR(190) NOT NULL UNIQUE,
    acronym VARCHAR(40) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fa_scope_active (is_active, agency_scope, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE system_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
