<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

const ROLES = ['admin', 'directeur', 'sousdirecteur', 'employe'];
const HOME = [
    'admin'         => 'administration.html',
    'directeur'     => 'dashboard.html',
    'sousdirecteur' => 'sous-directeur.html',
    'employe'       => 'employe.html',
];
const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 15;
const PWD_CHANGE_CODE = 'PWD_CHANGE_REQUIRED';

require_once __DIR__ . '/password_policy.php';

function start_session(int $lifetime = 0): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('GMSESSID');
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    // Sans cela PHP purge la session après ~24 min d'inactivité, même avec « Se souvenir de moi ».
    ini_set('session.gc_maxlifetime', (string)(86400 * 7));
    session_start();
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json(): array
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== 0) {
        json_out(['error' => 'Content-Type application/json requis.'], 415);
    }
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

function require_method(string $m): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $m) {
        header('Allow: ' . $m);
        json_out(['error' => 'Méthode non autorisée.'], 405);
    }
}

function current_user(): ?array
{
    start_session();
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return null;
    // Expiration de session par inactivité
    $idle = !empty($_SESSION['remember']) ? 86400 * 7 : (int)cfg('idle_seconds');
    if (isset($_SESSION['last']) && time() - (int)$_SESSION['last'] > $idle) { logout(); return null; }
    $_SESSION['last'] = time();

    $st = db()->prepare('SELECT id, prenom, nom, email, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le, mot_de_passe FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u || $u['statut'] !== 'Actif') { logout(); return null; }
    // Le mot de passe a changé depuis l'ouverture de cette session (changement, réinitialisation) : session révoquée.
    if (($_SESSION['pwh'] ?? '') !== pwd_fingerprint((string)$u['mot_de_passe'])) { logout(); return null; }
    unset($u['mot_de_passe']);
    $u['pwd_state'] = password_state($u);
    return $u;
}

/** 'ok' | 'must_change' (mot de passe temporaire) | 'expired' (plus de 90 jours) */
function pwd_fingerprint(string $hash): string { return substr(hash('sha256', $hash), 0, 24); }

function password_state(array $u): string
{
    if ((int)($u['doit_changer_mdp'] ?? 0) === 1) return 'must_change';
    $at = $u['mdp_change_le'] ?? null;
    if ($at && strtotime((string)$at) < time() - PWD_MAX_AGE_DAYS * 86400) return 'expired';
    return 'ok';
}

function public_user(array $u): array
{
    return [
        'id'       => (int)$u['id'],
        'prenom'   => $u['prenom'],
        'nom'      => $u['nom'],
        'email'    => $u['email'],
        'role'     => $u['role'],
        'service'  => $u['service_code'],
        'fonction' => $u['fonction'],
        'home'     => HOME[$u['role']],
        'mustChangePassword' => ($u['pwd_state'] ?? 'ok') !== 'ok',
        'pwdState' => $u['pwd_state'] ?? 'ok',
    ];
}

function require_login(array $roles = [], bool $allowPwdChange = false): array
{
    $u = current_user();
    if (!$u) json_out(['error' => 'Non connecté.'], 401);
    if (!$allowPwdChange && $u['pwd_state'] !== 'ok') {
        json_out(['error' => 'Vous devez changer votre mot de passe avant de continuer.', 'code' => PWD_CHANGE_CODE], 403);
    }
    if ($roles && !in_array($u['role'], $roles, true)) json_out(['error' => 'Accès refusé.'], 403);
    return $u;
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function require_csrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) json_out(['error' => 'Jeton CSRF invalide. Rechargez la page.'], 403);
}

function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

function too_many_attempts(string $email): bool
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND created_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)'
    );
    $st->execute([$email, client_ip()]);
    return (int)$st->fetchColumn() >= MAX_ATTEMPTS;
}

function attempt_login(string $email, string $password, bool $remember = false): array|string
{
    $email = strtolower(trim($email));
    if (too_many_attempts($email)) return 'locked';

    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    static $dummy = '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABCDE';
    $ok = password_verify($password, $u['mot_de_passe'] ?? $dummy);
    if (!$u || !$ok) {
        db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, client_ip()]);
        return 'invalid';
    }
    if ($u['statut'] !== 'Actif') return 'suspended';

    db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, client_ip()]);
    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_BCRYPT, ['cost' => 10]) && !str_starts_with($u['mot_de_passe'], '$2y$1')) {
        db()->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $u['id']]);
    }
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);

    start_session($remember ? 86400 * 7 : 0);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['remember'] = $remember;
    $cur = db()->prepare('SELECT mot_de_passe FROM users WHERE id = ?'); $cur->execute([$u['id']]);
    $_SESSION['pwh'] = pwd_fingerprint((string)$cur->fetchColumn());
    $_SESSION['last'] = time();
    unset($_SESSION['csrf']);
    $u['pwd_state'] = password_state($u);
    return $u;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}
