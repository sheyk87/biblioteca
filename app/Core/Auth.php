<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;

        $uid = $_SESSION['eperson_id'] ?? null;
        if (!is_int($uid) && !ctype_digit((string) $uid)) {
            self::$cachedUser = null;
            return null;
        }
        $uid = (int) $uid;

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, uuid, email, first_name, last_name, orcid, department, phone, can_log_in, is_admin, language, last_login_at FROM epersons WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['can_log_in'] !== 1) {
            unset($_SESSION['eperson_id']);
            self::$cachedUser = null;
            return null;
        }

        $gStmt = $pdo->prepare(
            'SELECT g.id, g.slug, g.name FROM `groups` g
             INNER JOIN eperson_groups eg ON eg.group_id = g.id
             WHERE eg.eperson_id = ?'
        );
        $gStmt->execute([$uid]);
        $groups = $gStmt->fetchAll();

        $user['groups'] = array_column($groups, 'slug');
        $user['group_ids'] = array_map('intval', array_column($groups, 'id'));
        if (!in_array('authenticated', $user['groups'], true)) {
            $user['groups'][] = 'authenticated';
        }
        if ((int) $user['is_admin'] === 1 && !in_array('administrators', $user['groups'], true)) {
            $user['groups'][] = 'administrators';
        }

        self::$cachedUser = $user;
        return self::$cachedUser;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));
        $ip = Security::clientIp();
        $pdo = Database::connection();

        $maxAttempts = (int) app_config('security.login_max_attempts');
        $windowSec = (int) app_config('security.login_window_seconds');
        $since = date('Y-m-d H:i:s', time() - $windowSec);

        $rateStmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE (ip_address = ? OR email = ?) AND attempted_at >= ?');
        $rateStmt->execute([$ip, $email, $since]);
        if ((int) $rateStmt->fetchColumn() >= $maxAttempts) {
            return ['ok' => false, 'error' => 'Demasiados intentos fallidos. Por seguridad, espere 15 minutos antes de volver a intentar.'];
        }

        $stmt = $pdo->prepare('SELECT * FROM epersons WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $ins = $pdo->prepare('INSERT INTO login_attempts (ip_address, email) VALUES (?, ?)');
            $ins->execute([$ip, $email]);
            self::audit(null, 'login_failed', 'eperson', $user ? (int) $user['id'] : null, ['email' => $email]);
            return ['ok' => false, 'error' => 'Credenciales inválidas. Verifique su correo institucional y contraseña.'];
        }

        if ((int) $user['can_log_in'] !== 1) {
            return ['ok' => false, 'error' => 'Esta cuenta se encuentra deshabilitada por la administración del repositorio.'];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            $pdo->prepare('UPDATE epersons SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
        }

        $pdo->prepare('UPDATE epersons SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
        $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);

        session_regenerate_id(true);
        $_SESSION['eperson_id'] = (int) $user['id'];
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        self::$loaded = false;
        self::$cachedUser = null;

        self::audit((int) $user['id'], 'login_success', 'eperson', (int) $user['id'], ['email' => $email]);
        return ['ok' => true, 'user' => self::user()];
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            self::audit((int) $user['id'], 'logout', 'eperson', (int) $user['id'], []);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
        self::$loaded = false;
        self::$cachedUser = null;
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if (!$user) {
            View::flash('warning', 'Debe iniciar sesión con su cuenta institucional UNaB para acceder a esta sección.');
            $next = $_SERVER['REQUEST_URI'] ?? url('/');
            header('Location: ' . url('/login') . '?next=' . urlencode($next));
            exit;
        }
        return $user;
    }

    public static function audit(?int $actorId, string $action, string $entityType, ?int $entityId, array $details): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details_json, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $actorId,
            $action,
            $entityType,
            $entityId,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            Security::clientIp(),
        ]);
    }
}
