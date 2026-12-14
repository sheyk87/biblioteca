<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\Security;
use App\Core\View;
use App\Services\BitstreamService;

final class CopyRequestController
{
    public function form(array $params): void
    {
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND in_archive = 1 LIMIT 1');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Ítem no encontrado']);
            return;
        }

        $bitstreams = BitstreamService::getItemBitstreams($itemId);
        View::render('items/request_copy', [
            'pageTitle' => 'Solicitar una copia — ' . $item['title'],
            'item' => $item,
            'bitstreams' => array_filter($bitstreams, static fn ($b): bool => $b['bundle_name'] === 'ORIGINAL'),
            'selectedBitstreamId' => !empty($_GET['bitstream']) ? (int) $_GET['bitstream'] : null,
        ]);
    }

    public function submit(array $params): void
    {
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND in_archive = 1 LIMIT 1');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();
        if (!$item) {
            http_response_code(404);
            exit('Ítem no encontrado.');
        }

        $name = trim((string) ($_POST['requester_name'] ?? ''));
        $email = trim((string) ($_POST['requester_email'] ?? ''));
        $affiliation = trim((string) ($_POST['requester_affiliation'] ?? ''));
        $justification = trim((string) ($_POST['justification'] ?? ''));
        $bitstreamId = !empty($_POST['bitstream_id']) ? (int) $_POST['bitstream_id'] : null;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($justification) < 10) {
            View::flash('error', 'Complete su nombre, un correo electrónico válido y una justificación académica (mínimo 10 caracteres).');
            View::redirect('/items/' . $itemId . '/request-copy');
        }

        $token = bin2hex(random_bytes(32));
        $pdo->prepare(
            'INSERT INTO copy_requests (token, item_id, bitstream_id, requester_name, requester_email, requester_affiliation, justification, all_files)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$token, $itemId, $bitstreamId, $name, $email, $affiliation, $justification, $bitstreamId === null ? 1 : 0]);

        View::flash('success', 'Solicitud enviada correctamente. El autor o administrador del repositorio evaluará su pedido en Mi DSpace.');
        View::redirect('/handle/' . $item['handle']);
    }

    public function decide(array $params): void
    {
        $user = Auth::requireAuth();
        $reqId = (int) ($params['id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? '');
        $note = trim((string) ($_POST['decision_note'] ?? ''));

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT cr.*, i.submitter_id FROM copy_requests cr INNER JOIN items i ON i.id = cr.item_id WHERE cr.id = ? LIMIT 1'
        );
        $stmt->execute([$reqId]);
        $req = $stmt->fetch();

        if (!$req || (!PolicyService::isAdmin($user) && (int) $req['submitter_id'] !== (int) $user['id'])) {
            http_response_code(403);
            exit('Sin permisos para decidir sobre esta solicitud.');
        }

        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE copy_requests SET status = ?, decided_by = ?, decision_note = ?, decided_at = NOW() WHERE id = ?')
            ->execute([$status, (int) $user['id'], $note, $reqId]);

        Auth::audit((int) $user['id'], 'copy_request_' . $status, 'copy_request', $reqId, ['item_id' => $req['item_id']]);
        View::flash('success', $status === 'approved' ? 'Solicitud de copia aprobada.' : 'Solicitud de copia rechazada.');
        View::redirect('/mydspace');
    }
}
