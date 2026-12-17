<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query('SELECT s.code, s.nom, s.description AS `desc`, s.responsable_id AS responsableId,
                                CONCAT(u.prenom," ",u.nom) AS responsableNom,
                                (SELECT COUNT(*) FROM users x WHERE x.service_code = s.code) AS effectif
                         FROM services s LEFT JOIN users u ON u.id = s.responsable_id ORDER BY s.code')->fetchAll();
    foreach ($rows as &$r) { $r['effectif'] = (int)$r['effectif']; $r['responsableId'] = $r['responsableId'] ? (int)$r['responsableId'] : null; }
    json_out(['services' => $rows]);
}

if ($u['role'] !== 'admin') json_out(['error' => 'Réservé à l\'administrateur.'], 403);
require_method('POST');
require_csrf();
$in = read_json();
$action = (string)($in['action'] ?? '');

if ($action === 'create' || $action === 'update') {
    $code = strtoupper(trim((string)($in['code'] ?? '')));
    $nom  = trim((string)($in['nom'] ?? ''));
    $desc = trim((string)($in['desc'] ?? ''));
    $resp = !empty($in['responsableId']) ? (int)$in['responsableId'] : null;
    if (!preg_match('/^[A-Z0-9_-]{2,20}$/', $code) || $nom === '') json_out(['error' => 'Code (2-20 caractères) et nom requis.'], 400);
    if (mb_strlen($nom) > 120) json_out(['error' => 'Nom trop long (120 caractères max).'], 400);
    if ($resp !== null) {
        $c = $pdo->prepare('SELECT 1 FROM users WHERE id = ?'); $c->execute([$resp]);
        if (!$c->fetchColumn()) json_out(['error' => 'Responsable inconnu.'], 400);
    }
    try {
        if ($action === 'create') {
            $pdo->prepare('INSERT INTO services (code, nom, description, responsable_id) VALUES (?, ?, ?, ?)')->execute([$code,$nom,$desc,$resp]);
        } else {
            $old = strtoupper(trim((string)($in['oldCode'] ?? $code)));
            $c = $pdo->prepare('SELECT 1 FROM services WHERE code = ?'); $c->execute([$old]);
            if (!$c->fetchColumn()) json_out(['error' => 'Service introuvable.'], 404);
            $pdo->prepare('UPDATE services SET code=?, nom=?, description=?, responsable_id=? WHERE code=?')->execute([$code,$nom,$desc,$resp,$old]);
        }
        audit_log((int)$u['id'], 'service.' . $action, 'services', $code, $nom);
        json_out(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') json_out(['error' => 'Ce code de service existe déjà.'], 409);
        json_out(['error' => 'Erreur enregistrement service.'], 500);
    }
}

if ($action === 'delete') {
    $code = strtoupper(trim((string)($in['code'] ?? '')));
    $c = $pdo->prepare('SELECT 1 FROM services WHERE code = ?'); $c->execute([$code]);
    if (!$c->fetchColumn()) json_out(['error' => 'Service introuvable.'], 404);
    try {
        $pdo->prepare('DELETE FROM services WHERE code = ?')->execute([$code]);
        audit_log((int)$u['id'], 'service.delete', 'services', $code);
        json_out(['ok' => true]);
    } catch (PDOException $e) {
        json_out(['error' => 'Service utilisé par des groupes ou réunions.'], 409);
    }
}
json_out(['error' => 'Action inconnue.'], 400);
