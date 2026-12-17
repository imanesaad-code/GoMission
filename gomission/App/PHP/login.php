<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
require_method('POST');
$in = read_json();
$email = (string)($in['email'] ?? '');
$pass  = (string)($in['password'] ?? '');
$rem   = !empty($in['remember']);
if ($email === '' || $pass === '') json_out(['error' => 'Saisissez votre e-mail et votre mot de passe.'], 400);
if (strlen($email) > 190 || strlen($pass) > 1024) json_out(['error' => 'E-mail ou mot de passe incorrect.'], 401);   // évite l'écriture de valeurs démesurées en base

try {
    $r = attempt_login($email, $pass, $rem);
} catch (Throwable $e) {
    error_log('GoMission login: ' . $e->getMessage());
    json_out(['error' => 'Base de données indisponible. Vérifiez MySQL et importez App/SQL/install_complet.sql.'], 500);
}
if ($r === 'invalid')   json_out(['error' => 'E-mail ou mot de passe incorrect.'], 401);
if ($r === 'suspended') json_out(['error' => 'Ce compte est suspendu. Contactez l\'administrateur.'], 403);
if ($r === 'locked')    json_out(['error' => 'Trop de tentatives. Réessayez dans ' . LOCK_MINUTES . ' minutes.'], 429);

audit_log((int)$r['id'], 'auth.login', 'users', (int)$r['id'], $r['email']);
$redirect = $r['pwd_state'] === 'ok' ? HOME[$r['role']] : 'changer-mot-de-passe.html';
json_out(['user' => public_user($r), 'redirect' => $redirect, 'csrf' => csrf_token()]);
