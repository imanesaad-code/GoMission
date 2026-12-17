<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require_method('POST');
$u = require_login([], true);
require_csrf();
$in = read_json();
$current = (string)($in['current'] ?? '');
$new     = (string)($in['password'] ?? '');
if ($current === '' || $new === '') json_out(['error' => 'Mot de passe actuel et nouveau mot de passe requis.'], 400);

$pdo = db();
if (too_many_attempts($u['email'])) json_out(['error' => 'Trop de tentatives. Réessayez dans ' . LOCK_MINUTES . ' minutes.'], 429);

$st = $pdo->prepare('SELECT mot_de_passe FROM users WHERE id = ?');
$st->execute([(int)$u['id']]);
$hash = (string)$st->fetchColumn();
if (!password_verify($current, $hash)) {
    $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$u['email'], client_ip()]);
    json_out(['error' => 'Mot de passe actuel incorrect.'], 401);
}
if ($new === $current) json_out(['error' => 'Le nouveau mot de passe doit être différent de l\'actuel.'], 400);

$errs = password_policy_errors($new, $u);
if ($errs) json_out(['error' => implode(' ', $errs)], 400);
if (password_in_history((int)$u['id'], $new)) json_out(['error' => 'Ce mot de passe a déjà été utilisé récemment. Choisissez-en un nouveau.'], 400);

set_user_password((int)$u['id'], $new, false);
$pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$u['email'], client_ip()]);
audit_log((int)$u['id'], 'auth.password_change', 'users', (int)$u['id']);
$nh = $pdo->prepare('SELECT mot_de_passe FROM users WHERE id = ?'); $nh->execute([(int)$u['id']]);
$_SESSION['pwh'] = pwd_fingerprint((string)$nh->fetchColumn());   // cette session reste valide, les autres sont révoquées
session_regenerate_id(true);
unset($_SESSION['csrf']);
json_out(['ok' => true, 'redirect' => HOME[$u['role']], 'csrf' => csrf_token()]);
