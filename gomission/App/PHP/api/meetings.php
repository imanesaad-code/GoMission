<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (in_array($u['role'], ['admin','directeur','sousdirecteur'], true)) {
        $rows = $pdo->query('SELECT r.*, CONCAT(o.prenom," ",o.nom) organisateur FROM reunions r JOIN users o ON o.id=r.organisateur_id ORDER BY r.date_reunion ASC, r.heure ASC')->fetchAll();
    } else {
        $st = $pdo->prepare('SELECT DISTINCT r.*, CONCAT(o.prenom," ",o.nom) organisateur FROM reunions r
                             JOIN users o ON o.id=r.organisateur_id
                             LEFT JOIN reunion_participants rp ON rp.reunion_id=r.id
                             WHERE r.organisateur_id=? OR rp.user_id=? ORDER BY r.date_reunion ASC, r.heure ASC');
        $st->execute([(int)$u['id'], (int)$u['id']]);
        $rows = $st->fetchAll();
    }
    $out = [];
    foreach ($rows as $r) {
        $rid = (int)$r['id'];
        $pSt = $pdo->prepare('SELECT u.id, CONCAT(u.prenom," ",u.nom) nom FROM reunion_participants rp JOIN users u ON u.id=rp.user_id WHERE rp.reunion_id=?');
        $pSt->execute([$rid]);
        $parts = $pSt->fetchAll();
        $eSt = $pdo->prepare('SELECT email FROM reunion_externes WHERE reunion_id=?');
        $eSt->execute([$rid]);
        $prSt = $pdo->prepare('SELECT user_id, mode, at FROM reunion_presences WHERE reunion_id=?');
        $prSt->execute([$rid]);
        $pres = [];
        foreach ($prSt->fetchAll() as $p) $pres[(string)$p['user_id']] = ['mode'=>$p['mode'], 'at'=>$p['at']];

        $out[] = [
            'id'=>$rid, 'titre'=>$r['titre'], 'service'=>$r['service_code'],
            'groupeId'=>$r['groupe_id'] ? (int)$r['groupe_id'] : null,
            'organisateurId'=>(int)$r['organisateur_id'], 'organisateur'=>$r['organisateur'],
            'date'=>$r['date_reunion'], 'heure'=>substr((string)$r['heure'],0,5), 'duree'=>(int)$r['duree_min'],
            'type'=>$r['type'], 'lieu'=>$r['lieu'], 'lien'=>$r['lien'], 'pv'=>$r['pv'] ?? '', 'annule'=>(bool)$r['annule'],
            'participants'=>array_map(fn($x)=>(int)$x['id'], $parts),
            'participantNoms'=>array_column($parts, 'nom'),
            'externes'=>$eSt->fetchAll(PDO::FETCH_COLUMN),
            'presences'=>$pres,
        ];
    }
    json_out(['meetings' => $out]);
}

require_method('POST');
require_csrf();
$in = read_json();
$action = (string)($in['action'] ?? '');

if ($action === 'check_conflicts') {
    $date = (string)($in['date'] ?? ''); $heure = (string)($in['heure'] ?? '');
    $duree = max(15, (int)($in['duree'] ?? 60));
    $parts = array_map('intval', (array)($in['participants'] ?? []));
    if (!valid_date($date) || !valid_time($heure)) json_out(['error' => 'Date ou heure invalide.'], 400);
    $start = "$date $heure:00";
    $end = date('Y-m-d H:i:s', strtotime($start) + $duree * 60);
    json_out(['conflicts' => detect_conflicts($parts, $start, $end)]);
}

if ($action === 'create') {
    if ($u['role'] !== 'sousdirecteur') json_out(['error' => 'Seul le Sous-Directeur peut planifier une réunion.'], 403);
    $titre = trim((string)($in['titre'] ?? ''));
    $service = trim((string)($in['service'] ?? ''));
    $groupeId = !empty($in['groupeId']) ? (int)$in['groupeId'] : null;
    $date = (string)($in['date'] ?? ''); $heure = (string)($in['heure'] ?? '');
    $duree = max(15, min(480, (int)($in['duree'] ?? 60)));
    $type = ($in['type'] ?? 'sur_site') === 'en_ligne' ? 'en_ligne' : 'sur_site';
    $lieu = trim((string)($in['lieu'] ?? '')); $lien = trim((string)($in['lien'] ?? ''));
    $parts = array_values(array_unique(array_filter(array_map('intval', (array)($in['participants'] ?? [])))));
    $exts  = array_values(array_unique(array_filter(array_map(fn($e) => is_string($e) ? trim($e) : '', (array)($in['externes'] ?? [])))));

    $errs = [];
    if ($titre === '') $errs[] = 'L\'intitulé est obligatoire.';
    if ($service === '') $errs[] = 'Le service est obligatoire.';
    if (!valid_date($date)) $errs[] = 'Date invalide.';
    if (!valid_time($heure)) $errs[] = 'Heure invalide.';
    if (mb_strlen($titre) > 190) $errs[] = 'Intitulé trop long (190 caractères max).';
    if (mb_strlen($lieu) > 190) $errs[] = 'Salle trop longue (190 caractères max).';
    if (strlen($lien) > 500) $errs[] = 'Lien trop long (500 caractères max).';
    if (!$parts && !$exts) $errs[] = 'Ajoutez au moins un participant.';
    if ($type === 'sur_site' && $lieu === '') $errs[] = 'Indiquez la salle.';
    if ($type === 'en_ligne' && !filter_var($lien, FILTER_VALIDATE_URL)) $errs[] = 'Lien de visioconférence invalide.';
    foreach ($exts as $e) if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { $errs[] = "E-mail externe invalide : $e"; break; }
    if (!$errs) {
        $c = $pdo->prepare('SELECT 1 FROM services WHERE code = ?'); $c->execute([$service]);
        if (!$c->fetchColumn()) $errs[] = 'Service inconnu.';
        if ($groupeId !== null) { $c = $pdo->prepare('SELECT 1 FROM groupes WHERE id = ?'); $c->execute([$groupeId]); if (!$c->fetchColumn()) $errs[] = 'Groupe inconnu.'; }
        if ($parts) {
            $ph = implode(',', array_fill(0, count($parts), '?'));
            $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE statut = 'Actif' AND id IN ($ph)"); $c->execute($parts);
            if ((int)$c->fetchColumn() !== count($parts)) $errs[] = 'Participant inconnu ou suspendu.';
        }
    }
    if ($errs) json_out(['error' => implode(' ', $errs)], 400);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO reunions (titre,service_code,groupe_id,organisateur_id,date_reunion,heure,duree_min,type,lieu,lien) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$titre,$service,$groupeId,(int)$u['id'],$date,$heure.':00',$duree,$type,$type==='sur_site'?$lieu:'',$type==='en_ligne'?$lien:'']);
        $rid = (int)$pdo->lastInsertId();
        $insP = $pdo->prepare('INSERT IGNORE INTO reunion_participants (reunion_id, user_id) VALUES (?, ?)');
        foreach ($parts as $pid) {
            $insP->execute([$rid, $pid]);
            if ($pid !== (int)$u['id']) notify_user($pid, 'Invitation : « '.$titre.' » le '.date('d/m/Y',strtotime($date)).' à '.$heure.'.', 'rejoindre-reunion.html');
        }
        $insE = $pdo->prepare('INSERT IGNORE INTO reunion_externes (reunion_id, email) VALUES (?, ?)');
        foreach ($exts as $e) $insE->execute([$rid, $e]);
        audit_log((int)$u['id'], 'meeting.create', 'reunions', $rid, $titre);
        $pdo->commit();
        json_out(['ok' => true, 'id' => $rid], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_out(['error' => 'Erreur création réunion.'], 500);
    }
}

if ($action === 'attendance') {
    $rid = (int)($in['id'] ?? 0);
    $mode = ($in['mode'] ?? '') === 'connexion en ligne' ? 'connexion en ligne' : 'emargement';
    $st = $pdo->prepare('SELECT r.id, r.annule FROM reunions r LEFT JOIN reunion_participants rp ON rp.reunion_id=r.id AND rp.user_id=? WHERE r.id=? AND (r.organisateur_id=? OR rp.user_id IS NOT NULL)');
    $st->execute([(int)$u['id'], $rid, (int)$u['id']]);
    $r = $st->fetch();
    if (!$r) json_out(['error' => 'Vous n\'êtes pas participant à cette réunion.'], 403);
    if ((int)$r['annule'] === 1) json_out(['error' => 'Réunion annulée.'], 409);
    $pdo->prepare('INSERT INTO reunion_presences (reunion_id, user_id, mode) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE mode=VALUES(mode), at=NOW()')
        ->execute([$rid, (int)$u['id'], $mode]);
    json_out(['ok' => true]);
}

if ($action === 'report') {
    $rid = (int)($in['id'] ?? 0);
    $pv = trim((string)($in['pv'] ?? ''));
    if (mb_strlen($pv) > 100000) json_out(['error' => 'Compte rendu trop long (100 000 caractères max).'], 400);
    $st = $pdo->prepare('SELECT organisateur_id FROM reunions WHERE id = ?');
    $st->execute([$rid]);
    $orgId = $st->fetchColumn();
    if (!$orgId) json_out(['error' => 'Réunion introuvable.'], 404);
    if ((int)$orgId !== (int)$u['id'] && $u['role'] !== 'admin') json_out(['error' => 'Seul l\'organisateur peut enregistrer le PV.'], 403);
    $pdo->prepare('UPDATE reunions SET pv = ? WHERE id = ?')->execute([$pv, $rid]);
    audit_log((int)$u['id'], 'meeting.report', 'reunions', $rid);
    json_out(['ok' => true]);
}

if ($action === 'cancel') {
    $rid = (int)($in['id'] ?? 0);
    $st = $pdo->prepare('SELECT organisateur_id, titre FROM reunions WHERE id = ?');
    $st->execute([$rid]);
    $r = $st->fetch();
    if (!$r) json_out(['error' => 'Réunion introuvable.'], 404);
    if ((int)$r['organisateur_id'] !== (int)$u['id'] && $u['role'] !== 'admin') json_out(['error' => 'Non autorisé.'], 403);
    $pdo->prepare('UPDATE reunions SET annule = 1 WHERE id = ?')->execute([$rid]);
    $pSt = $pdo->prepare('SELECT user_id FROM reunion_participants WHERE reunion_id = ?');
    $pSt->execute([$rid]);
    foreach ($pSt->fetchAll(PDO::FETCH_COLUMN) as $pid) {
        if ((int)$pid !== (int)$u['id']) notify_user((int)$pid, 'Réunion annulée : « ' . $r['titre'] . ' ».', 'rejoindre-reunion.html');
    }
    audit_log((int)$u['id'], 'meeting.cancel', 'reunions', $rid, $r['titre']);
    json_out(['ok' => true]);
}

json_out(['error' => 'Action inconnue.'], 400);
