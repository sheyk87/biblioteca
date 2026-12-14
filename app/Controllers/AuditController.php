<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\View;

final class AuditController
{
    private function requireAuditorOrAdmin(): array
    {
        $user = Auth::requireAuth();
        if (!PolicyService::isAuditor($user) && !PolicyService::isAdmin($user)) {
            http_response_code(403);
            View::flash('error', 'Acceso restringido al rol Auditor Institucional o Administrador.');
            View::redirect('/mydspace');
        }
        return $user;
    }

    public function index(array $params): void
    {
        $this->requireAuditorOrAdmin();
        $pdo = Database::connection();

        $actionFilter = trim((string) ($_GET['action'] ?? ''));
        $sql = 'SELECT al.*, CONCAT(e.first_name, " ", e.last_name) AS actor_name, e.email AS actor_email
                FROM audit_logs al
                LEFT JOIN epersons e ON e.id = al.actor_id';
        $binds = [];
        if ($actionFilter !== '') {
            $sql .= ' WHERE al.action LIKE ?';
            $binds[] = '%' . $actionFilter . '%';
        }
        $sql .= ' ORDER BY al.id DESC LIMIT 100';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($binds);
        $auditLogs = $stmt->fetchAll();

        $workflowLogs = $pdo->query(
            'SELECT wl.*, i.title AS item_title, i.handle, CONCAT(e.first_name, " ", e.last_name) AS actor_name
             FROM workflow_logs wl
             INNER JOIN items i ON i.id = wl.item_id
             INNER JOIN epersons e ON e.id = wl.actor_id
             ORDER BY wl.id DESC LIMIT 60'
        )->fetchAll();

        $bitstreamHealth = $pdo->query(
            'SELECT COUNT(*) AS total,
                    SUM(checksum_status = "ok") AS ok_count,
                    SUM(checksum_status = "missing") AS missing_count,
                    SUM(checksum_status = "mismatch") AS mismatch_count,
                    MAX(checksum_verified_at) AS last_verified
             FROM bitstreams'
        )->fetch();

        $badBitstreams = $pdo->query(
            'SELECT b.name, b.checksum_status, b.checksum_verified_at, i.id AS item_id, i.title
             FROM bitstreams b
             INNER JOIN bundles bu ON bu.id = b.bundle_id
             INNER JOIN items i ON i.id = bu.item_id
             WHERE b.checksum_status != "ok"
             LIMIT 30'
        )->fetchAll();

        View::render('audit/index', [
            'pageTitle' => 'Panel de Auditoría Institucional — UNaB Digital',
            'auditLogs' => $auditLogs,
            'workflowLogs' => $workflowLogs,
            'bitstreamHealth' => $bitstreamHealth,
            'badBitstreams' => $badBitstreams,
            'actionFilter' => $actionFilter,
        ]);
    }

    public function exportCsv(array $params): void
    {
        $user = $this->requireAuditorOrAdmin();
        $pdo = Database::connection();
        $rows = $pdo->query(
            'SELECT al.id, al.created_at, COALESCE(CONCAT(e.first_name, " ", e.last_name), "Sistema/Anónimo") AS actor,
                    COALESCE(e.email, "") AS email, al.action, al.entity_type, al.entity_id, al.ip_address, al.details_json
             FROM audit_logs al
             LEFT JOIN epersons e ON e.id = al.actor_id
             ORDER BY al.id DESC LIMIT 1000'
        )->fetchAll();

        Auth::audit((int) $user['id'], 'audit_report_exported', 'repository', null, ['rows' => count($rows)]);

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Fecha', 'Actor', 'Email', 'Acción', 'Entidad', 'ID Entidad', 'IP', 'Detalle JSON']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['created_at'],
                $r['actor'],
                $r['email'],
                $r['action'],
                $r['entity_type'],
                $r['entity_id'],
                $r['ip_address'],
                $r['details_json'],
            ]);
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="unab_auditoria_' . date('Ymd_His') . '.csv"');
        echo $csv;
        exit;
    }
}
