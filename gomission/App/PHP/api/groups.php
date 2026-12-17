<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query('SELECT id, nom, description AS `desc`, service_code AS service FROM groupes ORDER BY nom')->fetchAll();
    foreach ($rows as &$g) {
        $g['id'] = (int)$g['id'];
        $st = $pdo->prepare('SELECT user_id FROM groupe_membres WHERE groupe_id = ?');
        $st->execute([$g['id']]);
        $g['membres'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    json_out(['groups' => $rows]);
}

if ($u['role'] !== 'admin') json_out(['error' => 'Réservé à l\'administrateur.'], 403);
require_method('POST');
require_csrf();
$in = read_json();
$action = (string)($in['action'] ?? '');

if ($action === 'create' || $action === 'update') {
    $nom = trim((string)($in['nom'] ?? ''));
    $desc = trim((string)($in['desc'] ?? ''));
    $srv = trim((string)($in['service'] ?? ''));
    $membres = array_values(array_unique(array_filter(array_map('intval', (array)($in['membres'] ?? [])))));
    if ($nom === '' || $srv === '' || !$membres) json_out(['error' => 'Nom, service et au moins un membre requis.'], 400);
    if (mb_strlen($nom) > 120) json_out(['error' => 'Nom trop long (120 caractères max).'], 400);
    $c = $pdo->prepare('SELECT 1 FROM services WHERE code = ?'); $c->execute([$srv]);
    if (!$c->fetchColumn()) json_out(['error' => 'Service inconnu.'], 400);
    $ph = implode(',', array_fill(0, count($membres), '?'));
    $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id IN ($ph)"); $c->execute($membres);
    if ((int)$c->fetchColumn() !== count($membres)) json_out(['error' => 'Membre inconnu.'], 400);
    if ($action === 'update') {
        $c = $pdo->prepare('SELECT 1 FROM groupes WHERE id = ?'); $c->execute([(int)($in['id'] ?? 0)]);
        if (!$c->fetchColumn()) json_out(['error' => 'Groupe introuvable.'], 404);
    }

    $pdo->beginTransaction();
    try {
        if ($action === 'create') {
            $pdo->prepare('INSERT INTO groupes (nom, description, service_code) VALUES (?, ?, ?)')->execute([$nom,$desc,$srv]);
            $gid = (int)$pdo->lastInsertId();
        } else {
            $gid = (int)($in['id'] ?? 0);
            $pdo->prepare('UPDATE groupes SET nom=?, description=?, service_code=? WHERE id=?')->execute([$nom,$desc,$srv,$gid]);
            $pdo->prepare('DELETE FROM groupe_membres WHERE groupe_id=?')->execute([$gid]);
        }
        $ins = $pdo->prepare('INSERT INTO groupe_membres (groupe_id, user_id) VALUES (?, ?)');
        foreach ($membres as $mid) $ins->execute([$gid, $mid]);
        audit_log((int)$u['id'], 'group.' . $action, 'groupes', $gid, $nom);
        $pdo->commit();
        json_out(['ok' => true, 'id' => $gid]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        if ($e instanceof PDOException && $e->getCode() === '23000') json_out(['error' => 'Un groupe porte déjà ce nom.'], 409);
        json_out(['error' => 'Erreur enregistrement groupe.'], 500);
    }
}

if ($action === 'delete') {
    $gid = (int)($in['id'] ?? 0);
    $c = $pdo->prepare('SELECT 1 FROM groupes WHERE id = ?'); $c->execute([$gid]);
    if (!$c->fetchColumn()) json_out(['error' => 'Groupe introuvable.'], 404);
    $pdo->prepare('DELETE FROM groupes WHERE id = ?')->execute([$gid]);
    audit_log((int)$u['id'], 'group.delete', 'groupes', $gid);
    json_out(['ok' => true]);
}
json_out(['error' => 'Action inconnue.'], 400);
