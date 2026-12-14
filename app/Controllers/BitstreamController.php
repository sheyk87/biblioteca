<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\PolicyService;
use App\Core\View;
use App\Services\BitstreamService;
use App\Services\StatisticsService;

final class BitstreamController
{
    public function view(array $params): void
    {
        $this->serve((string) ($params['uuid'] ?? ''), true);
    }

    public function download(array $params): void
    {
        $this->serve((string) ($params['uuid'] ?? ''), false);
    }

    private function serve(string $uuid, bool $inline): void
    {
        $bs = BitstreamService::findByUuid($uuid);
        if (!$bs) {
            http_response_code(404);
            exit('Bitstream no encontrado.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $bs['item_id']]);
        $item = $stmt->fetch();
        if (!$item) {
            http_response_code(404);
            exit('Ítem asociado no encontrado.');
        }

        $user = Auth::user();
        $policy = PolicyService::canReadBitstream($bs, $item, $user);

        if (!$policy['allowed']) {
            http_response_code(403);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                $msg = match ($policy['reason']) {
                    'embargoed' => 'Este archivo se encuentra bajo embargo hasta el ' . $policy['embargo_until'] . '. Puede solicitar una copia al autor.',
                    'campus_login_required' => 'Este archivo es exclusivo para la Comunidad Universitaria UNaB. Inicie sesión para acceder.',
                    default => 'El acceso a este archivo está restringido. Puede enviar una solicitud de copia.',
                };
                View::flash('warning', $msg);
                if ($policy['reason'] === 'campus_login_required') {
                    View::redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
                }
                View::redirect('/items/' . (int) $item['id'] . '/request-copy?bitstream=' . (int) $bs['id']);
            }
            exit('Acceso denegado: ' . $policy['reason']);
        }

        StatisticsService::recordEvent('bitstream_download', $item, (int) $bs['id'], $user ? (int) $user['id'] : null);
        BitstreamService::streamBitstream($bs, $inline);
    }
}
