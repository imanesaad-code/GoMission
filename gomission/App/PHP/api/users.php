<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($u['role'] === 'employe') json_out(['error' => 'Accès refusé.'], 403);
    $rows = $pdo->query('SELECT id, prenom, nom, email, role, service_code AS service, fonction, statut FROM users ORDER BY prenom, nom')->fetchAll();
    foreach ($rows as &$r) $r['id'] = (int)$r['id'];
    json_out(['users' => $rows]);
}

if ($u['role'] !== 'admin') json_out(['error' => 'Réservé à l\'administrateur.'], 403);
require_method('POST');
require_csrf();
$in = read_json();
$action = (string)($in['action'] ?? '');

/** Nombre d'administrateurs actifs hors $exceptId. */
function other_active_admins(PDO $pdo, int $exceptId): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = "admin" AND statut = "Actif" AND id <> ?');
    $st->execute([$exceptId]);
    return (int)$st->fetchColumn();
}

if ($action === 'create' || $action === 'update') {
    $prenom = trim((string)($in['prenom'] ?? ''));
    $nom    = trim((string)($in['nom'] ?? ''));
    $email  = strtolower(trim((string)($in['email'] ?? '')));
    $role   = (string)($in['role'] ?? 'employe');
    $srv    = trim((string)($in['service'] ?? '')) ?: null;
    $fct    = trim((string)($in['fonction'] ?? ''));
    $statutIn = (string)($in['statut'] ?? 'Actif');
    $pwd    = (string)($in['password'] ?? '');

    if ($prenom === '') json_out(['error' => 'Le prénom est obligatoire.'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) json_out(['error' => 'Adresse e-mail invalide.'], 400);
    if (mb_strlen($prenom) > 80 || mb_strlen($nom) > 80 || mb_strlen($fct) > 120) json_out(['error' => 'Prénom/nom (80 car.) ou fonction (120 car.) trop longs.'], 400);
    if (!in_array($role, ROLES, true)) json_out(['error' => 'Rôle invalide.'], 400);
    if (!in_array($statutIn, ['Actif', 'Suspendu'], true)) json_out(['error' => 'Statut invalide.'], 400);
    $statut = $statutIn;
    if ($srv !== null) {
        $c = $pdo->prepare('SELECT 1 FROM services WHERE code = ?'); $c->execute([$srv]);
        if (!$c->fetchColumn()) json_out(['error' => 'Service inconnu.'], 400);
    }
    if ($pwd !== '') {
        $errs = password_policy_errors($pwd, ['prenom' => $prenom, 'nom' => $nom, 'email' => $email]);
        if ($errs) json_out(['error' => implode(' ', $errs)], 400);
    }

    try {
        if ($action === 'create') {
            $temp = $pwd === '' ? generate_password() : $pwd;   // sans mot de passe fourni : génération automatique
            $pdo->prepare('INSERT INTO users (prenom,nom,email,mot_de_passe,role,service_code,fonction,statut,doit_changer_mdp,mdp_change_le) VALUES (?,?,?,?,?,?,?,?,1,NOW())')
                ->execute([$prenom,$nom,$email,hash_password($temp),$role,$srv,$fct,$statut]);
            $id = (int)$pdo->lastInsertId();
            audit_log((int)$u['id'], 'user.create', 'users', $id, $email);
            json_out(['ok' => true, 'id' => $id, 'tempPassword' => $temp], 201);
        }

        $id = (int)($in['id'] ?? 0);
        $st = $pdo->prepare('SELECT id, role, statut FROM users WHERE id = ?'); $st->execute([$id]);
        $cur = $st->fetch();
        if (!$cur) json_out(['error' => 'Utilisateur introuvable.'], 404);
        if ($id === (int)$u['id'] && ($statut !== 'Actif' || $role !== 'admin')) json_out(['error' => 'Impossible de suspendre ou rétrograder votre propre compte.'], 409);
        if ($cur['role'] === 'admin' && $cur['statut'] === 'Actif' && ($role !== 'admin' || $statut !== 'Actif') && other_active_admins($pdo, $id) === 0) {
            json_out(['error' => 'Impossible : il doit rester au moins un administrateur actif.'], 409);
        }
        $pdo->prepare('UPDATE users SET prenom=?,nom=?,email=?,role=?,service_code=?,fonction=?,statut=? WHERE id=?')
            ->execute([$prenom,$nom,$email,$role,$srv,$fct,$statut,$id]);
        if ($pwd !== '') {
            set_user_password($id, $pwd, true);   // défini par l'admin => temporaire
        }
        audit_log((int)$u['id'], 'user.update', 'users', $id, $email);
        json_out(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'email')) json_out(['error' => 'Cette adresse e-mail est déjà utilisée.'], 409);
        error_log('GoMission users: ' . $e->getMessage());
        json_out(['error' => 'Erreur enregistrement utilisateur.'], 500);
    }
}

if ($action === 'reset_password') {
    $id = (int)($in['id'] ?? 0);
    $st = $pdo->prepare('SELECT id, email FROM users WHERE id = ?'); $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) json_out(['error' => 'Utilisateur introuvable.'], 404);
    $temp = generate_password();
    set_user_password($id, $temp, true);
    $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$t['email']]);
    audit_log((int)$u['id'], 'user.reset_password', 'users', $id, $t['email']);
    json_out(['ok' => true, 'tempPassword' => $temp]);
}

if ($action === 'status') {
    $id = (int)($in['id'] ?? 0);
    if ($id === (int)$u['id']) json_out(['error' => 'Impossible de suspendre votre propre compte.'], 409);
    $stIn = (string)($in['statut'] ?? '');
    if (!in_array($stIn, ['Actif', 'Suspendu'], true)) json_out(['error' => 'Statut invalide.'], 400);
    $st = $pdo->prepare('SELECT role, statut FROM users WHERE id = ?'); $st->execute([$id]);
    $cur = $st->fetch();
    if (!$cur) json_out(['error' => 'Utilisateur introuvable.'], 404);
    if ($cur['role'] === 'admin' && $stIn === 'Suspendu' && other_active_admins($pdo, $id) === 0) {
        json_out(['error' => 'Impossible : il doit rester au moins un administrateur actif.'], 409);
    }
    $pdo->prepare('UPDATE users SET statut = ? WHERE id = ?')->execute([$stIn, $id]);
    audit_log((int)$u['id'], 'user.status', 'users', $id, $stIn);
    json_out(['ok' => true]);
}

if ($action === 'delete') {
    $id = (int)($in['id'] ?? 0);
    if ($id === (int)$u['id']) json_out(['error' => 'Impossible de supprimer votre propre compte.'], 409);
    $st = $pdo->prepare('SELECT role, statut FROM users WHERE id = ?'); $st->execute([$id]);
    $cur = $st->fetch();
    if (!$cur) json_out(['error' => 'Utilisateur introuvable.'], 404);
    if ($cur['role'] === 'admin' && $cur['statut'] === 'Actif' && other_active_admins($pdo, $id) === 0) {
        json_out(['error' => 'Impossible : il doit rester au moins un administrateur actif.'], 409);
    }
    try {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        audit_log((int)$u['id'], 'user.delete', 'users', $id);
        json_out(['ok' => true]);
    } catch (PDOException $e) {
        json_out(['error' => 'Compte lié à des missions/réunions existantes. Utilisez « Suspendre ».'], 409);
    }
}

json_out(['error' => 'Action inconnue.'], 400);
