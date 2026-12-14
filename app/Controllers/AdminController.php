<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\Security;
use App\Core\View;
use App\Services\AbmCsvService;
use App\Services\AcademicUnitService;
use App\Services\BatchCsvService;
use App\Services\BitstreamService;
use App\Services\FundingAgencyService;
use App\Services\HierarchyService;
use App\Services\MetadataService;
use App\Services\SettingsService;
use App\Services\StatisticsService;

final class AdminController
{
    private function requireAdmin(): array
    {
        $user = Auth::requireAuth();
        if (!PolicyService::isAdmin($user)) {
            http_response_code(403);
            View::flash('error', 'Acceso restringido a Administradores del Repositorio UNaB.');
            View::redirect('/mydspace');
        }
        return $user;
    }

    public function index(array $params): void
    {
        $this->requireAdmin();
        $pdo = Database::connection();
        $stats = StatisticsService::getRepositoryStats();
        $pendingWf = (int) $pdo->query('SELECT COUNT(*) FROM workflow_items')->fetchColumn();
        $pendingCopy = (int) $pdo->query('SELECT COUNT(*) FROM copy_requests WHERE status = "pending"')->fetchColumn();
        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM epersons')->fetchColumn();
        $totalBitstreams = (int) $pdo->query('SELECT COUNT(*) FROM bitstreams')->fetchColumn();
        $totalUnits = (int) $pdo->query('SELECT COUNT(*) FROM academic_units WHERE is_active = 1')->fetchColumn();
        $totalFunders = (int) $pdo->query('SELECT COUNT(*) FROM funding_agencies WHERE is_active = 1')->fetchColumn();

        View::render('admin/index', [
            'pageTitle' => 'Consola de Administración DSpace — UNaB Digital',
            'stats' => $stats['totals'],
            'pendingWf' => $pendingWf,
            'pendingCopy' => $pendingCopy,
            'totalUsers' => $totalUsers,
            'totalBitstreams' => $totalBitstreams,
            'totalUnits' => $totalUnits,
            'totalFunders' => $totalFunders,
            'showDemoAccounts' => SettingsService::getBool('show_demo_accounts', false),
        ]);
    }

    public function saveSettings(array $params): void
    {
        $admin = $this->requireAdmin();
        $show = isset($_POST['show_demo_accounts']) ? '1' : '0';
        SettingsService::set('show_demo_accounts', $show);
        Auth::audit((int) $admin['id'], 'settings_updated', 'system_settings', null, ['show_demo_accounts' => $show]);
        View::flash('success', $show === '1'
            ? 'Se habilitó la sección «Cuentas de prueba DSpace-UNaB» en Ingresar (/login).'
            : 'Se ocultó la sección «Cuentas de prueba DSpace-UNaB» en Ingresar (/login).');
        View::redirect('/admin');
    }

    // ==================== HIERARCHY ABM ====================

    public function hierarchy(array $params): void
    {
        $this->requireAdmin();
        $editCommunity = !empty($_GET['edit_community']) ? HierarchyService::getCommunity((int) $_GET['edit_community']) : null;
        $editCollection = !empty($_GET['edit_collection']) ? HierarchyService::getCollection((int) $_GET['edit_collection']) : null;

        View::render('admin/hierarchy', [
            'pageTitle' => 'Administrar Comunidades y Colecciones — UNaB Digital',
            'tree' => HierarchyService::getFullTree(),
            'communities' => HierarchyService::getAllCommunitiesFlat(),
            'editCommunity' => $editCommunity,
            'editCollection' => $editCollection,
        ]);
    }

    public function saveCommunity(array $params): void
    {
        $admin = $this->requireAdmin();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            View::flash('error', 'El nombre de la comunidad es obligatorio.');
            View::redirect('/admin/hierarchy');
        }
        $id = HierarchyService::createCommunity($_POST);
        Auth::audit((int) $admin['id'], 'community_created', 'community', $id, ['name' => $name]);
        View::flash('success', 'Comunidad/Subcomunidad creada correctamente.');
        View::redirect('/admin/hierarchy');
    }

    public function updateCommunity(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            View::flash('error', 'Datos inválidos para actualizar la comunidad.');
            View::redirect('/admin/hierarchy');
        }
        try {
            HierarchyService::updateCommunity($id, $_POST);
            Auth::audit((int) $admin['id'], 'community_updated', 'community', $id, ['name' => $name]);
            View::flash('success', 'Comunidad/Subcomunidad actualizada correctamente.');
        } catch (\InvalidArgumentException $ex) {
            View::flash('error', $ex->getMessage());
        }
        View::redirect('/admin/hierarchy');
    }

    public function saveCollection(array $params): void
    {
        $admin = $this->requireAdmin();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || empty($_POST['community_id'])) {
            View::flash('error', 'Debe indicar comunidad padre y nombre de colección.');
            View::redirect('/admin/hierarchy');
        }
        $id = HierarchyService::createCollection($_POST);
        Auth::audit((int) $admin['id'], 'collection_created', 'collection', $id, ['name' => $name]);
        View::flash('success', 'Colección creada correctamente.');
        View::redirect('/admin/hierarchy');
    }

    public function updateCollection(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($id <= 0 || $name === '' || empty($_POST['community_id'])) {
            View::flash('error', 'Debe indicar comunidad padre y nombre de colección.');
            View::redirect('/admin/hierarchy');
        }
        HierarchyService::updateCollection($id, $_POST);
        Auth::audit((int) $admin['id'], 'collection_updated', 'collection', $id, ['name' => $name]);
        View::flash('success', 'Colección actualizada correctamente.');
        View::redirect('/admin/hierarchy');
    }

    public function deleteHierarchy(array $params): void
    {
        $admin = $this->requireAdmin();
        $kind = (string) ($_POST['kind'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $pdo = Database::connection();

        try {
            if ($kind === 'collection') {
                $pdo->prepare('DELETE FROM collections WHERE id = ?')->execute([$id]);
            } elseif ($kind === 'community') {
                $pdo->prepare('DELETE FROM communities WHERE id = ?')->execute([$id]);
            }
            Auth::audit((int) $admin['id'], 'hierarchy_deleted', $kind, $id, []);
            View::flash('info', 'Elemento eliminado de la jerarquía.');
        } catch (\Throwable $e) {
            View::flash('error', 'No se puede eliminar porque aún contiene ítems archivados.');
        }
        View::redirect('/admin/hierarchy');
    }

    // ==================== ACADEMIC UNITS ABM ====================

    public function academicUnits(array $params): void
    {
        $this->requireAdmin();
        $editUnit = !empty($_GET['edit']) ? AcademicUnitService::find((int) $_GET['edit']) : null;
        View::render('admin/academic_units', [
            'pageTitle' => 'ABM Unidades Académicas y Carreras UNaB — UNaB Digital',
            'units' => AcademicUnitService::listAll(),
            'unitTypes' => AcademicUnitService::UNIT_TYPES,
            'departments' => AcademicUnitService::listActiveDepartments(),
            'editUnit' => $editUnit,
        ]);
    }

    public function saveAcademicUnit(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        try {
            $savedId = AcademicUnitService::save($_POST, $id);
            Auth::audit((int) $admin['id'], $id ? 'academic_unit_updated' : 'academic_unit_created', 'academic_unit', $savedId, ['name' => $_POST['name'] ?? '']);
            View::flash('success', $id ? 'Unidad académica / carrera actualizada.' : 'Unidad académica / carrera registrada.');
        } catch (\Throwable $e) {
            View::flash('error', 'No se pudo guardar (verifique que el nombre no esté duplicado): ' . $e->getMessage());
        }
        View::redirect('/admin/academic-units');
    }

    public function toggleAcademicUnit(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            AcademicUnitService::toggleActive($id);
            Auth::audit((int) $admin['id'], 'academic_unit_toggled', 'academic_unit', $id, []);
            View::flash('info', 'Estado de visibilidad actualizado.');
        }
        View::redirect('/admin/academic-units');
    }

    public function deleteAcademicUnit(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            AcademicUnitService::delete($id);
            Auth::audit((int) $admin['id'], 'academic_unit_deleted', 'academic_unit', $id, []);
            View::flash('info', 'Unidad académica / carrera eliminada del catálogo.');
        }
        View::redirect('/admin/academic-units');
    }

    // ==================== FUNDING AGENCIES (CRIS FUNDERS) ABM ====================

    public function funders(array $params): void
    {
        $this->requireAdmin();
        $editFunder = !empty($_GET['edit']) ? FundingAgencyService::find((int) $_GET['edit']) : null;
        View::render('admin/funders', [
            'pageTitle' => 'ABM Organismos Financiadores CRIS — UNaB Digital',
            'funders' => FundingAgencyService::listAll(),
            'scopes' => FundingAgencyService::SCOPES,
            'editFunder' => $editFunder,
        ]);
    }

    public function saveFunder(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        try {
            $savedId = FundingAgencyService::save($_POST, $id);
            Auth::audit((int) $admin['id'], $id ? 'funder_updated' : 'funder_created', 'funding_agency', $savedId, ['name' => $_POST['name'] ?? '']);
            View::flash('success', $id ? 'Organismo financiador actualizado.' : 'Organismo financiador registrado.');
        } catch (\Throwable $e) {
            View::flash('error', 'No se pudo guardar (verifique que el nombre no esté duplicado): ' . $e->getMessage());
        }
        View::redirect('/admin/funders');
    }

    public function toggleFunder(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            FundingAgencyService::toggleActive($id);
            Auth::audit((int) $admin['id'], 'funder_toggled', 'funding_agency', $id, []);
            View::flash('info', 'Estado de visibilidad del financiador actualizado.');
        }
        View::redirect('/admin/funders');
    }

    public function deleteFunder(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            FundingAgencyService::delete($id);
            Auth::audit((int) $admin['id'], 'funder_deleted', 'funding_agency', $id, []);
            View::flash('info', 'Organismo financiador eliminado del catálogo.');
        }
        View::redirect('/admin/funders');
    }

    // ==================== ITEMS & FULL ITEM EDITOR ABM ====================

    public function items(array $params): void
    {
        $this->requireAdmin();
        $pdo = Database::connection();
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT i.*, col.name AS collection_name FROM items i INNER JOIN collections col ON col.id = i.owning_collection_id';
        $binds = [];
        if ($q !== '') {
            $sql .= ' WHERE i.title LIKE ? OR i.handle LIKE ? OR i.authors_cache LIKE ?';
            $like = '%' . $q . '%';
            $binds = [$like, $like, $like];
        }
        $sql .= ' ORDER BY i.id DESC LIMIT 60';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($binds);

        View::render('admin/items', [
            'pageTitle' => 'Gestión de Ítems y Embargos — UNaB Digital',
            'items' => $stmt->fetchAll(),
            'collections' => HierarchyService::getAllCollectionsFlat(),
            'q' => $q,
        ]);
    }

    public function editItem(array $params): void
    {
        $this->requireAdmin();
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item) {
            View::flash('error', 'Ítem no encontrado.');
            View::redirect('/admin/items');
        }

        $groupedMeta = MetadataService::groupMetadata(MetadataService::getItemMetadata($itemId));
        $bitstreams = BitstreamService::getItemBitstreams($itemId);
        $mappedStmt = $pdo->prepare(
            'SELECT c.id, c.name FROM item_collections ic INNER JOIN collections c ON c.id = ic.collection_id WHERE ic.item_id = ?'
        );
        $mappedStmt->execute([$itemId]);

        View::render('admin/item_edit', [
            'pageTitle' => 'Editar Ítem #' . $itemId . ' — Admin UNaB Digital',
            'item' => $item,
            'groupedMeta' => $groupedMeta,
            'bitstreams' => $bitstreams,
            'collections' => HierarchyService::getAllCollectionsFlat(),
            'mappedCollections' => $mappedStmt->fetchAll(),
            'academicUnits' => AcademicUnitService::listActiveGrouped(),
            'fundingAgencies' => FundingAgencyService::listActiveGrouped(),
        ]);
    }

    public function saveItemDetails(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Database::connection();

        $colId = (int) ($_POST['owning_collection_id'] ?? 0);
        $entityType = in_array($_POST['entity_type'] ?? 'Publication', ['Publication', 'Person', 'Project', 'OrgUnit'], true)
            ? $_POST['entity_type']
            : 'Publication';
        $discoverable = isset($_POST['discoverable']) ? 1 : 0;
        $access = in_array($_POST['access_level'] ?? 'open', ['open', 'embargo', 'campus', 'restricted'], true)
            ? $_POST['access_level']
            : 'open';
        $embargo = trim((string) ($_POST['embargo_until'] ?? '')) ?: null;
        $embargoReason = trim((string) ($_POST['embargo_reason'] ?? '')) ?: null;

        $pdo->prepare(
            'UPDATE items
             SET owning_collection_id = ?, entity_type = ?, discoverable = ?, access_level = ?, embargo_until = ?, embargo_reason = ?, last_modified = NOW()
             WHERE id = ?'
        )->execute([$colId, $entityType, $discoverable, $access, $embargo, $embargoReason, $itemId]);
        $pdo->prepare('INSERT IGNORE INTO item_collections (item_id, collection_id) VALUES (?, ?)')->execute([$itemId, $colId]);

        $splitLines = static fn (string $raw): array => array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', $raw) ?: [])));
        $fields = [
            'dc.title' => [trim((string) ($_POST['dc_title'] ?? ''))],
            'dc.title.alternative' => $splitLines((string) ($_POST['dc_title_alternative'] ?? '')),
            'dc.contributor.author' => $splitLines((string) ($_POST['dc_authors'] ?? '')),
            'dc.contributor.advisor' => $splitLines((string) ($_POST['dc_advisors'] ?? '')),
            'dc.date.issued' => [trim((string) ($_POST['dc_date_issued'] ?? ''))],
            'dc.type' => [trim((string) ($_POST['dc_type'] ?? 'Documento'))],
            'dc.language.iso' => [trim((string) ($_POST['dc_language'] ?? 'es'))],
            'dc.subject' => array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['dc_subjects'] ?? ''))))),
            'dc.description.abstract' => [trim((string) ($_POST['dc_abstract'] ?? ''))],
            'dc.publisher' => [trim((string) ($_POST['dc_publisher'] ?? 'Universidad Nacional Guillermo Brown'))],
            'dc.rights' => [trim((string) ($_POST['dc_rights'] ?? ''))],
            'dc.identifier.doi' => [trim((string) ($_POST['dc_doi'] ?? ''))],
            'dc.identifier.orcid' => [trim((string) ($_POST['dc_orcid'] ?? ''))],
            'dc.description.sponsorship' => [trim((string) ($_POST['dc_sponsorship'] ?? ''))],
            'cris.person.affiliation' => [trim((string) ($_POST['cris_affiliation'] ?? ''))],
            'cris.person.specialty' => [trim((string) ($_POST['cris_specialty'] ?? ''))],
            'cris.project.code' => [trim((string) ($_POST['cris_project_code'] ?? ''))],
            'cris.project.funder' => [trim((string) ($_POST['cris_project_funder'] ?? ''))],
            'cris.project.status' => [trim((string) ($_POST['cris_project_status'] ?? ''))],
        ];
        MetadataService::setItemMetadata($itemId, $fields, false);

        Auth::audit((int) $admin['id'], 'item_edited_admin', 'item', $itemId, ['collection_id' => $colId, 'access' => $access]);
        View::flash('success', 'Ítem, metadatos Dublin Core/CRIS y política actualizados.');
        View::redirect('/admin/items/' . $itemId . '/edit');
    }

    public function uploadItemBitstream(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($params['id'] ?? 0);
        if (empty($_FILES['file'])) {
            View::flash('error', 'Seleccione un archivo para subir.');
            View::redirect('/admin/items/' . $itemId . '/edit');
        }
        $bundle = in_array($_POST['bundle'] ?? 'ORIGINAL', ['ORIGINAL', 'THUMBNAIL', 'TEXT', 'LICENSE'], true) ? $_POST['bundle'] : 'ORIGINAL';
        $access = in_array($_POST['bs_access_level'] ?? 'inherit', ['inherit', 'open', 'embargo', 'campus', 'restricted'], true)
            ? $_POST['bs_access_level']
            : 'inherit';
        $embargo = trim((string) ($_POST['bs_embargo_until'] ?? '')) ?: null;

        $res = BitstreamService::storeUploadedFile($itemId, $_FILES['file'], $bundle, (string) ($_POST['description'] ?? ''), $access, $embargo);
        if ($res['ok']) {
            Auth::audit((int) $admin['id'], 'admin_bitstream_uploaded', 'item', $itemId, ['bitstream_id' => $res['id']]);
        }
        View::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Bitstream agregado al ítem.' : $res['error']);
        View::redirect('/admin/items/' . $itemId . '/edit');
    }

    public function deleteItemBitstream(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($params['id'] ?? 0);
        $bsId = (int) ($_POST['bitstream_id'] ?? 0);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT b.* FROM bitstreams b INNER JOIN bundles bu ON bu.id = b.bundle_id WHERE b.id = ? AND bu.item_id = ? LIMIT 1');
        $stmt->execute([$bsId, $itemId]);
        $bs = $stmt->fetch();
        if ($bs) {
            $path = BitstreamService::assetPath($bs['storage_key']);
            if (is_file($path)) {
                @unlink($path);
            }
            $pdo->prepare('DELETE FROM bitstreams WHERE id = ?')->execute([$bsId]);
            Auth::audit((int) $admin['id'], 'admin_bitstream_deleted', 'bitstream', $bsId, ['item_id' => $itemId, 'name' => $bs['name']]);
            View::flash('info', 'Archivo eliminado del ítem.');
        }
        View::redirect('/admin/items/' . $itemId . '/edit');
    }

    public function unmapCollection(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($params['id'] ?? 0);
        $colId = (int) ($_POST['collection_id'] ?? 0);
        Database::connection()->prepare('DELETE FROM item_collections WHERE item_id = ? AND collection_id = ?')->execute([$itemId, $colId]);
        Auth::audit((int) $admin['id'], 'item_unmapped_collection', 'item', $itemId, ['collection_id' => $colId]);
        View::flash('info', 'Colección secundaria desvinculada.');
        View::redirect('/admin/items/' . $itemId . '/edit');
    }

    public function updateItem(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $pdo = Database::connection();

        if ($action === 'withdraw') {
            $pdo->prepare('UPDATE items SET status = "withdrawn", in_archive = 0, discoverable = 0, last_modified = NOW() WHERE id = ?')->execute([$itemId]);
            Auth::audit((int) $admin['id'], 'item_withdrawn', 'item', $itemId, []);
            View::flash('info', 'Ítem retirado del catálogo público (tombstone activo).');
        } elseif ($action === 'reinstate') {
            $pdo->prepare('UPDATE items SET status = "archived", in_archive = 1, discoverable = 1, last_modified = NOW() WHERE id = ?')->execute([$itemId]);
            MetadataService::syncItemProjection($itemId);
            Auth::audit((int) $admin['id'], 'item_reinstated', 'item', $itemId, []);
            View::flash('success', 'Ítem restablecido al archivo público.');
        } elseif ($action === 'policy') {
            $access = in_array($_POST['access_level'] ?? 'open', ['open', 'embargo', 'campus', 'restricted'], true)
                ? $_POST['access_level']
                : 'open';
            $embargo = trim((string) ($_POST['embargo_until'] ?? '')) ?: null;
            $pdo->prepare('UPDATE items SET access_level = ?, embargo_until = ?, last_modified = NOW() WHERE id = ?')
                ->execute([$access, $embargo, $itemId]);
            MetadataService::syncItemProjection($itemId);
            Auth::audit((int) $admin['id'], 'item_policy_updated', 'item', $itemId, ['access' => $access, 'embargo' => $embargo]);
            View::flash('success', 'Política de acceso actualizada.');
        }
        View::redirect('/admin/items');
    }

    public function mapCollection(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $colId = (int) ($_POST['collection_id'] ?? 0);
        if ($itemId > 0 && $colId > 0) {
            Database::connection()->prepare('INSERT IGNORE INTO item_collections (item_id, collection_id) VALUES (?, ?)')->execute([$itemId, $colId]);
            Auth::audit((int) $admin['id'], 'item_mapped_collection', 'item', $itemId, ['collection_id' => $colId]);
            View::flash('success', 'Ítem mapeado a colección secundaria (Item Mapper).');
        }
        View::redirect('/admin/items');
    }

    public function expungeItem(array $params): void
    {
        $admin = $this->requireAdmin();
        $itemId = (int) ($_POST['item_id'] ?? 0);
        if ($itemId <= 0) {
            View::redirect('/admin/items');
        }
        foreach (BitstreamService::getItemBitstreams($itemId) as $bs) {
            $path = BitstreamService::assetPath($bs['storage_key']);
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $pdo = Database::connection();
        $title = (string) $pdo->query("SELECT title FROM items WHERE id = {$itemId}")->fetchColumn();
        $pdo->prepare('DELETE FROM items WHERE id = ?')->execute([$itemId]);
        Auth::audit((int) $admin['id'], 'item_expunged', 'item', $itemId, ['title' => $title]);
        View::flash('info', 'Ítem expurgado permanentemente del repositorio y del assetstore.');
        View::redirect('/admin/items');
    }

    // ==================== EPERSONS & GROUPS ABM ====================

    public function users(array $params): void
    {
        $this->requireAdmin();
        $pdo = Database::connection();
        $users = $pdo->query('SELECT * FROM epersons ORDER BY id ASC')->fetchAll();
        $groups = $pdo->query('SELECT * FROM `groups` ORDER BY id ASC')->fetchAll();

        $ugRows = $pdo->query('SELECT eperson_id, group_id FROM eperson_groups')->fetchAll();
        $userGroups = [];
        foreach ($ugRows as $r) {
            $userGroups[(int) $r['eperson_id']][] = (int) $r['group_id'];
        }

        $editUser = null;
        if (!empty($_GET['edit_user'])) {
            $euStmt = $pdo->prepare('SELECT * FROM epersons WHERE id = ? LIMIT 1');
            $euStmt->execute([(int) $_GET['edit_user']]);
            $editUser = $euStmt->fetch() ?: null;
        }

        $editGroup = null;
        if (!empty($_GET['edit_group'])) {
            $egStmt = $pdo->prepare('SELECT * FROM `groups` WHERE id = ? LIMIT 1');
            $egStmt->execute([(int) $_GET['edit_group']]);
            $editGroup = $egStmt->fetch() ?: null;
        }

        View::render('admin/users', [
            'pageTitle' => 'EPersons y Grupos — UNaB Digital',
            'users' => $users,
            'groups' => $groups,
            'userGroups' => $userGroups,
            'academicUnits' => AcademicUnitService::listActiveGrouped(),
            'editUser' => $editUser,
            'editGroup' => $editGroup,
        ]);
    }

    public function saveUser(array $params): void
    {
        $admin = $this->requireAdmin();
        $pdo = Database::connection();

        $uid = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $first = trim((string) ($_POST['first_name'] ?? ''));
        $last = trim((string) ($_POST['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $dept = trim((string) ($_POST['department'] ?? ''));
        $orcid = trim((string) ($_POST['orcid'] ?? '')) ?: null;
        $phone = trim((string) ($_POST['phone'] ?? '')) ?: null;
        $password = (string) ($_POST['password'] ?? '');
        $canLogIn = isset($_POST['can_log_in']) ? 1 : 0;
        $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
        $groupIds = array_map('intval', $_POST['group_ids'] ?? []);

        if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            View::flash('error', 'Nombre, apellido y correo válido son obligatorios.');
            View::redirect('/admin/users');
        }

        if ($uid !== null) {
            if ($uid === (int) $admin['id'] && ($canLogIn === 0 || $isAdmin === 0)) {
                View::flash('warning', 'No puede quitarse el acceso o rol administrador a usted mismo.');
                View::redirect('/admin/users?edit_user=' . $uid);
            }
            $pdo->prepare(
                'UPDATE epersons SET email = ?, first_name = ?, last_name = ?, department = ?, orcid = ?, phone = ?, can_log_in = ?, is_admin = ? WHERE id = ?'
            )->execute([$email, $first, $last, $dept ?: null, $orcid, $phone, $canLogIn, $isAdmin, $uid]);

            if ($password !== '') {
                if (strlen($password) < 8) {
                    View::flash('error', 'Si cambia la contraseña, debe tener al menos 8 caracteres.');
                    View::redirect('/admin/users?edit_user=' . $uid);
                }
                $pdo->prepare('UPDATE epersons SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_ARGON2ID), $uid]);
            }
            $savedId = $uid;
            $action = 'eperson_updated';
        } else {
            if (strlen($password) < 8) {
                View::flash('error', 'Para crear un nuevo usuario debe asignar una contraseña de al menos 8 caracteres.');
                View::redirect('/admin/users');
            }
            $chk = $pdo->prepare('SELECT id FROM epersons WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                View::flash('error', 'Ya existe un usuario con ese correo electrónico.');
                View::redirect('/admin/users');
            }
            $pdo->prepare(
                'INSERT INTO epersons (uuid, email, password_hash, first_name, last_name, orcid, department, phone, can_log_in, is_admin)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([Security::uuid4(), $email, password_hash($password, PASSWORD_ARGON2ID), $first, $last, $orcid, $dept ?: null, $phone, $canLogIn, $isAdmin]);
            $savedId = (int) $pdo->lastInsertId();
            $action = 'eperson_created';
        }

        $pdo->prepare('DELETE FROM eperson_groups WHERE eperson_id = ?')->execute([$savedId]);
        $ins = $pdo->prepare('INSERT IGNORE INTO eperson_groups (eperson_id, group_id) VALUES (?, ?)');
        foreach ($groupIds as $gid) {
            $ins->execute([$savedId, $gid]);
        }

        Auth::audit((int) $admin['id'], $action, 'eperson', $savedId, ['email' => $email, 'groups' => $groupIds]);
        View::flash('success', $uid ? 'Usuario EPerson actualizado correctamente.' : 'Nuevo usuario EPerson creado correctamente.');
        View::redirect('/admin/users');
    }

    public function deleteUser(array $params): void
    {
        $admin = $this->requireAdmin();
        $uid = (int) ($_POST['user_id'] ?? 0);
        if ($uid <= 0 || $uid === (int) $admin['id']) {
            View::flash('warning', 'No puede eliminar su propia cuenta.');
            View::redirect('/admin/users');
        }
        $pdo = Database::connection();
        try {
            $pdo->prepare('DELETE FROM epersons WHERE id = ?')->execute([$uid]);
            Auth::audit((int) $admin['id'], 'eperson_deleted', 'eperson', $uid, []);
            View::flash('info', 'Usuario EPerson eliminado.');
        } catch (\Throwable $e) {
            View::flash('error', 'No se puede eliminar este usuario porque es depositante/actor de ítems o logs. Desactívelo con el botón Activo/Bloqueado.');
        }
        View::redirect('/admin/users');
    }

    public function toggleUser(array $params): void
    {
        $admin = $this->requireAdmin();
        $uid = (int) ($_POST['user_id'] ?? 0);
        if ($uid === (int) $admin['id']) {
            View::flash('warning', 'No puede deshabilitar su propia cuenta de administrador activa.');
            View::redirect('/admin/users');
        }
        $pdo = Database::connection();
        if (($_POST['field'] ?? '') === 'can_log_in') {
            $pdo->prepare('UPDATE epersons SET can_log_in = 1 - can_log_in WHERE id = ?')->execute([$uid]);
        } elseif (($_POST['field'] ?? '') === 'is_admin') {
            $pdo->prepare('UPDATE epersons SET is_admin = 1 - is_admin WHERE id = ?')->execute([$uid]);
        }
        Auth::audit((int) $admin['id'], 'eperson_toggled', 'eperson', $uid, ['field' => $_POST['field'] ?? '']);
        View::flash('success', 'Estado del usuario actualizado.');
        View::redirect('/admin/users');
    }

    public function updateGroup(array $params): void
    {
        $admin = $this->requireAdmin();
        $uid = (int) ($_POST['user_id'] ?? 0);
        $groupIds = array_map('intval', $_POST['group_ids'] ?? []);
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM eperson_groups WHERE eperson_id = ?')->execute([$uid]);
        $ins = $pdo->prepare('INSERT IGNORE INTO eperson_groups (eperson_id, group_id) VALUES (?, ?)');
        foreach ($groupIds as $gid) {
            $ins->execute([$uid, $gid]);
        }
        Auth::audit((int) $admin['id'], 'eperson_groups_updated', 'eperson', $uid, ['group_ids' => $groupIds]);
        View::flash('success', 'Membresías de grupos DSpace actualizadas.');
        View::redirect('/admin/users');
    }

    public function saveGroupDefinition(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $slug = preg_replace('/[^a-z0-9_]/', '_', mb_strtolower(trim((string) ($_POST['slug'] ?? '')))) ?? '';

        if ($name === '') {
            View::flash('error', 'El nombre del grupo es obligatorio.');
            View::redirect('/admin/users');
        }
        $pdo = Database::connection();
        if ($id !== null) {
            $pdo->prepare('UPDATE `groups` SET name = ?, description = ? WHERE id = ?')->execute([$name, $desc, $id]);
            Auth::audit((int) $admin['id'], 'group_updated', 'group', $id, ['name' => $name]);
            View::flash('success', 'Grupo actualizado.');
        } else {
            if ($slug === '') {
                $slug = preg_replace('/[^a-z0-9_]/', '_', mb_strtolower($name)) ?? 'grupo_' . time();
            }
            $pdo->prepare('INSERT INTO `groups` (slug, name, description, is_system) VALUES (?, ?, ?, 0)')->execute([$slug, $name, $desc]);
            Auth::audit((int) $admin['id'], 'group_created', 'group', (int) $pdo->lastInsertId(), ['slug' => $slug]);
            View::flash('success', 'Grupo personalizado creado.');
        }
        View::redirect('/admin/users');
    }

    public function deleteGroupDefinition(array $params): void
    {
        $admin = $this->requireAdmin();
        $gid = (int) ($_POST['group_id'] ?? 0);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT is_system FROM `groups` WHERE id = ? LIMIT 1');
        $stmt->execute([$gid]);
        $isSys = $stmt->fetchColumn();
        if ($isSys === false || (int) $isSys === 1) {
            View::flash('warning', 'No se pueden eliminar grupos de sistema DSpace.');
            View::redirect('/admin/users');
        }
        $pdo->prepare('DELETE FROM `groups` WHERE id = ? AND is_system = 0')->execute([$gid]);
        Auth::audit((int) $admin['id'], 'group_deleted', 'group', $gid, []);
        View::flash('info', 'Grupo personalizado eliminado.');
        View::redirect('/admin/users');
    }

    // ==================== REGISTRIES & AUTHORITIES ABM ====================

    public function registries(array $params): void
    {
        $this->requireAdmin();
        $pdo = Database::connection();
        $schemas = $pdo->query('SELECT * FROM metadata_schemas ORDER BY id')->fetchAll();
        $fields = MetadataService::fieldMap();
        $authorities = $pdo->query('SELECT * FROM authorities ORDER BY authority_type, canonical_value LIMIT 150')->fetchAll();

        $editField = null;
        if (!empty($_GET['edit_field'])) {
            $ef = $pdo->prepare('SELECT * FROM metadata_fields WHERE id = ? LIMIT 1');
            $ef->execute([(int) $_GET['edit_field']]);
            $editField = $ef->fetch() ?: null;
        }
        $editAuthority = null;
        if (!empty($_GET['edit_authority'])) {
            $ea = $pdo->prepare('SELECT * FROM authorities WHERE id = ? LIMIT 1');
            $ea->execute([(int) $_GET['edit_authority']]);
            $editAuthority = $ea->fetch() ?: null;
        }

        View::render('admin/registries', [
            'pageTitle' => 'Registro de Metadatos y Autoridades — UNaB Digital',
            'schemas' => $schemas,
            'fields' => $fields,
            'authorities' => $authorities,
            'editField' => $editField,
            'editAuthority' => $editAuthority,
        ]);
    }

    public function addField(array $params): void
    {
        $this->requireAdmin();
        $schemaId = (int) ($_POST['schema_id'] ?? 1);
        $element = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string) ($_POST['element'] ?? ''))) ?? '';
        $qualifier = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string) ($_POST['qualifier'] ?? ''))) ?? '';
        $note = trim((string) ($_POST['scope_note'] ?? ''));

        if ($element === '') {
            View::flash('error', 'El elemento es obligatorio.');
            View::redirect('/admin/registries');
        }

        Database::connection()->prepare('INSERT IGNORE INTO metadata_fields (schema_id, element, qualifier, scope_note) VALUES (?, ?, ?, ?)')
            ->execute([$schemaId, $element, $qualifier !== '' ? $qualifier : null, $note]);
        MetadataService::clearFieldCache();
        View::flash('success', 'Campo de metadatos registrado.');
        View::redirect('/admin/registries');
    }

    public function updateField(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $note = trim((string) ($_POST['scope_note'] ?? ''));
        $qualifier = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string) ($_POST['qualifier'] ?? ''))) ?? '';
        $element = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string) ($_POST['element'] ?? ''))) ?? '';
        if ($id <= 0 || $element === '') {
            View::flash('error', 'Datos inválidos.');
            View::redirect('/admin/registries');
        }
        Database::connection()->prepare('UPDATE metadata_fields SET element = ?, qualifier = ?, scope_note = ? WHERE id = ?')
            ->execute([$element, $qualifier !== '' ? $qualifier : null, $note, $id]);
        MetadataService::clearFieldCache();
        Auth::audit((int) $admin['id'], 'metadata_field_updated', 'metadata_field', $id, ['element' => $element]);
        View::flash('success', 'Campo de metadatos actualizado.');
        View::redirect('/admin/registries');
    }

    public function deleteField(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $pdo = Database::connection();
        $used = (int) $pdo->query("SELECT COUNT(*) FROM metadata_values WHERE field_id = {$id}")->fetchColumn();
        if ($used > 0) {
            View::flash('warning', "No se puede eliminar este campo porque está en uso en {$used} valores de metadatos.");
            View::redirect('/admin/registries');
        }
        $pdo->prepare('DELETE FROM metadata_fields WHERE id = ?')->execute([$id]);
        MetadataService::clearFieldCache();
        Auth::audit((int) $admin['id'], 'metadata_field_deleted', 'metadata_field', $id, []);
        View::flash('info', 'Campo de metadatos eliminado.');
        View::redirect('/admin/registries');
    }

    public function addAuthority(array $params): void
    {
        $this->requireAdmin();
        $type = in_array($_POST['authority_type'] ?? '', ['author', 'subject', 'orcid', 'project'], true) ? $_POST['authority_type'] : 'author';
        $val = trim((string) ($_POST['canonical_value'] ?? ''));
        $ext = trim((string) ($_POST['external_id'] ?? ''));
        if ($val !== '') {
            MetadataService::ensureAuthority($type, $val, $ext !== '' ? $ext : null);
            View::flash('success', 'Autoridad controlada agregada.');
        }
        View::redirect('/admin/registries');
    }

    public function updateAuthority(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $type = in_array($_POST['authority_type'] ?? '', ['author', 'subject', 'orcid', 'project'], true) ? $_POST['authority_type'] : 'author';
        $val = trim((string) ($_POST['canonical_value'] ?? ''));
        $ext = trim((string) ($_POST['external_id'] ?? '')) ?: null;
        if ($id <= 0 || $val === '') {
            View::flash('error', 'El valor canónico es obligatorio.');
            View::redirect('/admin/registries');
        }
        Database::connection()->prepare('UPDATE authorities SET authority_type = ?, canonical_value = ?, external_id = ? WHERE id = ?')
            ->execute([$type, $val, $ext, $id]);
        Auth::audit((int) $admin['id'], 'authority_updated', 'authority', $id, ['value' => $val]);
        View::flash('success', 'Autoridad controlada actualizada.');
        View::redirect('/admin/registries');
    }

    public function deleteAuthority(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        Database::connection()->prepare('DELETE FROM authorities WHERE id = ?')->execute([$id]);
        Auth::audit((int) $admin['id'], 'authority_deleted', 'authority', $id, []);
        View::flash('info', 'Autoridad controlada eliminada.');
        View::redirect('/admin/registries');
    }

    // ==================== BATCH CSV & CURATION ====================

    public function batch(array $params): void
    {
        $this->requireAdmin();
        View::render('admin/batch', [
            'pageTitle' => 'Importación y Exportación CSV — UNaB Digital',
            'collections' => HierarchyService::getAllCollectionsFlat(),
            'csvEntities' => AbmCsvService::ENTITIES,
        ]);
    }

    public function exportEntityCsv(array $params): void
    {
        $this->requireAdmin();
        $entity = (string) ($params['entity'] ?? '');
        if (!AbmCsvService::isValidEntity($entity)) {
            http_response_code(404);
            exit('Entidad CSV no válida.');
        }
        $templateOnly = ($_GET['template'] ?? '') === '1';
        $csv = AbmCsvService::export($entity, $templateOnly);
        $suffix = $templateOnly ? '_plantilla' : '_' . date('Ymd_His');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="unab_' . $entity . $suffix . '.csv"');
        echo $csv;
        exit;
    }

    public function importEntityCsv(array $params): void
    {
        $admin = $this->requireAdmin();
        $entity = (string) ($params['entity'] ?? '');
        $returnTo = (string) ($_POST['return_to'] ?? '/admin/batch');
        if (!str_starts_with($returnTo, '/admin')) {
            $returnTo = '/admin/batch';
        }

        if (!AbmCsvService::isValidEntity($entity)) {
            View::flash('error', 'Entidad CSV no válida.');
            View::redirect($returnTo);
        }
        if (empty($_FILES['csv_file']['tmp_name'])) {
            View::flash('error', 'Seleccione un archivo CSV UTF-8 para importar.');
            View::redirect($returnTo);
        }

        $fallbackColId = (int) ($_POST['collection_id'] ?? 0);
        $res = AbmCsvService::import($entity, (string) $_FILES['csv_file']['tmp_name'], (int) $admin['id'], $fallbackColId);
        if (!$res['ok']) {
            View::flash('error', $res['error']);
        } else {
            $label = AbmCsvService::ENTITIES[$entity];
            $msg = "CSV ({$label}): {$res['created']} creados, {$res['updated']} actualizados.";
            if (!empty($res['errors'])) {
                $msg .= ' Advertencias: ' . implode(' | ', array_slice($res['errors'], 0, 4));
            }
            View::flash(!empty($res['errors']) && ($res['created'] + $res['updated']) === 0 ? 'warning' : 'success', $msg);
        }
        View::redirect($returnTo);
    }

    public function batchExport(array $params): void
    {
        $this->requireAdmin();
        $colId = !empty($_GET['collection_id']) ? (int) $_GET['collection_id'] : null;
        $csv = BatchCsvService::exportCsv($colId);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="unab_dspace_metadata_' . date('Ymd_His') . '.csv"');
        echo $csv;
        exit;
    }

    public function batchImport(array $params): void
    {
        $admin = $this->requireAdmin();
        $colId = (int) ($_POST['collection_id'] ?? 0);
        if (empty($_FILES['csv_file']['tmp_name']) || $colId <= 0) {
            View::flash('error', 'Seleccione una colección destino y un archivo CSV válido.');
            View::redirect('/admin/batch');
        }
        $res = BatchCsvService::importCsv((string) $_FILES['csv_file']['tmp_name'], $colId, (int) $admin['id']);
        if (!$res['ok']) {
            View::flash('error', $res['error']);
        } else {
            $msg = "Importación completada: {$res['created']} creados, {$res['updated']} actualizados.";
            if (!empty($res['errors'])) {
                $msg .= ' Advertencias: ' . implode(' | ', array_slice($res['errors'], 0, 3));
            }
            View::flash('success', $msg);
        }
        View::redirect('/admin/batch');
    }

    public function curation(array $params): void
    {
        $this->requireAdmin();
        $pdo = Database::connection();
        $auditLogs = $pdo->query(
            'SELECT al.*, CONCAT(e.first_name, " ", e.last_name) AS actor_name
             FROM audit_logs al
             LEFT JOIN epersons e ON e.id = al.actor_id
             ORDER BY al.id DESC LIMIT 40'
        )->fetchAll();
        $bitstreamStats = $pdo->query(
            'SELECT COUNT(*) AS total, SUM(checksum_status = "ok") AS ok_count, SUM(checksum_status != "ok") AS bad_count FROM bitstreams'
        )->fetch();

        View::render('admin/curation', [
            'pageTitle' => 'Curación, Checksums y Auditoría — UNaB Digital',
            'auditLogs' => $auditLogs,
            'bitstreamStats' => $bitstreamStats,
            'fixityResult' => $_SESSION['_fixity_result'] ?? null,
        ]);
        unset($_SESSION['_fixity_result']);
    }

    public function runChecksums(array $params): void
    {
        $admin = $this->requireAdmin();
        $res = BitstreamService::verifyAllChecksums();
        $_SESSION['_fixity_result'] = $res;
        Auth::audit((int) $admin['id'], 'curation_checksum_verify', 'repository', null, $res);
        View::flash('success', "Verificación SHA-256 finalizada: {$res['ok']}/{$res['total']} íntegros.");
        View::redirect('/admin/curation');
    }

    public function runReindex(array $params): void
    {
        $admin = $this->requireAdmin();
        $ids = Database::connection()->query('SELECT id FROM items')->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            MetadataService::syncItemProjection((int) $id);
        }
        Auth::audit((int) $admin['id'], 'curation_reindex_discovery', 'repository', null, ['items' => count($ids)]);
        View::flash('success', 'Índice de descubrimiento y facetas reconstruido para ' . count($ids) . ' ítems.');
        View::redirect('/admin/curation');
    }
}
