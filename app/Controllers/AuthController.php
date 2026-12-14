<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use App\Core\View;
use App\Services\AcademicUnitService;
use App\Services\SettingsService;

final class AuthController
{
    public function loginForm(array $params): void
    {
        if (Auth::check()) {
            View::redirect('/mydspace');
        }
        View::render('auth/login', [
            'pageTitle' => 'Iniciar Sesión — UNaB Digital',
            'next' => (string) ($_GET['next'] ?? ''),
            'showDemoAccounts' => SettingsService::getBool('show_demo_accounts', false),
        ]);
    }

    public function login(array $params): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $next = (string) ($_POST['next'] ?? '');

        $res = Auth::attempt($email, $password);
        if (!$res['ok']) {
            View::flash('error', $res['error']);
            View::redirect('/login' . ($next !== '' ? '?next=' . urlencode($next) : ''));
        }

        View::flash('success', 'Bienvenido/a al repositorio institucional UNaB Digital.');
        if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        View::redirect('/mydspace');
    }

    public function registerForm(array $params): void
    {
        if (Auth::check()) {
            View::redirect('/mydspace');
        }
        View::render('auth/register', [
            'pageTitle' => 'Registro de Usuario UNaB — UNaB Digital',
            'academicUnits' => AcademicUnitService::listActiveGrouped(),
        ]);
    }

    public function register(array $params): void
    {
        $first = trim((string) ($_POST['first_name'] ?? ''));
        $last = trim((string) ($_POST['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $dept = trim((string) ($_POST['department'] ?? ''));
        $orcid = trim((string) ($_POST['orcid'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $pass2 = (string) ($_POST['password_confirm'] ?? '');

        if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            View::flash('error', 'Complete nombre, apellido y un correo electrónico válido.');
            View::redirect('/register');
        }
        if ($dept === '' || !AcademicUnitService::isValidActiveName($dept)) {
            View::flash('error', 'Seleccione un Departamento, Carrera o Área Institucional válida de la lista oficial.');
            View::redirect('/register');
        }
        if (strlen($pass) < 8 || $pass !== $pass2) {
            View::flash('error', 'La contraseña debe tener al menos 8 caracteres y coincidir en ambos campos.');
            View::redirect('/register');
        }

        $pdo = Database::connection();
        $chk = $pdo->prepare('SELECT id FROM epersons WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            View::flash('error', 'Ya existe una cuenta registrada con ese correo.');
            View::redirect('/register');
        }

        $hash = password_hash($pass, PASSWORD_ARGON2ID);
        $pdo->prepare(
            'INSERT INTO epersons (uuid, email, password_hash, first_name, last_name, orcid, department, can_log_in, is_admin)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)'
        )->execute([Security::uuid4(), $email, $hash, $first, $last, $orcid ?: null, $dept ?: null]);
        $epersonId = (int) $pdo->lastInsertId();

        $gStmt = $pdo->query('SELECT id FROM `groups` WHERE slug IN ("authenticated","submitters")');
        $gIns = $pdo->prepare('INSERT IGNORE INTO eperson_groups (eperson_id, group_id) VALUES (?, ?)');
        foreach ($gStmt->fetchAll(\PDO::FETCH_COLUMN) as $gid) {
            $gIns->execute([$epersonId, (int) $gid]);
        }

        Auth::attempt($email, $pass);
        View::flash('success', 'Cuenta creada correctamente. Ya puede depositar trabajos en UNaB Digital.');
        View::redirect('/mydspace');
    }

    public function logout(array $params): void
    {
        Auth::logout();
        View::flash('info', 'Sesión cerrada correctamente.');
        View::redirect('/');
    }

    public function profile(array $params): void
    {
        $user = Auth::requireAuth();
        View::render('auth/profile', [
            'pageTitle' => 'Mi Perfil Institucional — UNaB Digital',
            'user' => $user,
            'academicUnits' => AcademicUnitService::listActiveGrouped(),
        ]);
    }

    public function updateProfile(array $params): void
    {
        $user = Auth::requireAuth();
        $first = trim((string) ($_POST['first_name'] ?? ''));
        $last = trim((string) ($_POST['last_name'] ?? ''));
        $orcid = trim((string) ($_POST['orcid'] ?? ''));
        $dept = trim((string) ($_POST['department'] ?? ''));
        $newPass = (string) ($_POST['new_password'] ?? '');

        if ($first === '' || $last === '') {
            View::flash('error', 'Nombre y apellido son obligatorios.');
            View::redirect('/profile');
        }
        if ($dept !== '' && !AcademicUnitService::isValidActiveName($dept)) {
            View::flash('error', 'Seleccione una unidad académica o carrera válida del catálogo oficial.');
            View::redirect('/profile');
        }

        $pdo = Database::connection();
        $pdo->prepare('UPDATE epersons SET first_name = ?, last_name = ?, orcid = ?, department = ? WHERE id = ?')
            ->execute([$first, $last, $orcid ?: null, $dept ?: null, (int) $user['id']]);

        if ($newPass !== '') {
            if (strlen($newPass) < 8) {
                View::flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
                View::redirect('/profile');
            }
            $pdo->prepare('UPDATE epersons SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_ARGON2ID), (int) $user['id']]);
        }

        View::flash('success', 'Perfil actualizado.');
        View::redirect('/profile');
    }
}
