<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$u = require_login();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $sql = 'SELECT m.*, u.prenom emp_prenom, u.nom emp_nom, u.service_code emp_service,
                   s.prenom sig_prenom, s.nom sig_nom
            FROM missions m
            JOIN users u ON u.id = m.employe_id
            LEFT JOIN users s ON s.id = m.signe_par';
    $params = [];
    $where = [];

    if ($id > 0) { $where[] = 'm.id = ?'; $params[] = $id; }
    if ($u['role'] === 'employe') { $where[] = 'm.employe_id = ?'; $params[] = (int)$u['id']; }
    elseif (!empty($_GET['statut']) && in_array($_GET['statut'], ['non_traite','signe','rejete','annule'], true)) {
        $where[] = 'm.statut = ?'; $params[] = $_GET['statut'];
    }
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY m.created_at DESC, m.id DESC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    if ($id > 0) {
        if (!$rows) json_out(['error' => 'Ordre de mission introuvable.'], 404);
        $jSt = $pdo->prepare('SELECT id, nom_original AS nom, taille, mime, uploaded_at FROM justificatifs WHERE mission_id = ? ORDER BY id');
        $jSt->execute([$id]);
        $hSt = $pdo->prepare('SELECT mh.action, mh.ancien_statut, mh.nouveau_statut, mh.commentaire, mh.created_at,
                                     CONCAT(u.prenom, " ", u.nom) AS par
                              FROM mission_historiques mh JOIN users u ON u.id = mh.user_id
                              WHERE mh.mission_id = ? ORDER BY mh.created_at ASC, mh.id ASC');
        $hSt->execute([$id]);
        json_out(['mission' => format_mission($rows[0], $jSt->fetchAll(), $hSt->fetchAll())]);
    }

    $justifMap = [];
    if ($rows) {
        $ids = array_column($rows, 'id');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $jSt = $pdo->prepare("SELECT id, mission_id, nom_original AS nom, taille, mime FROM justificatifs WHERE mission_id IN ($ph)");
        $jSt->execute($ids);
        foreach ($jSt->fetchAll() as $j) $justifMap[(int)$j['mission_id']][] = $j;
    }
    $out = [];
    foreach ($rows as $r) $out[] = format_mission($r, $justifMap[(int)$r['id']] ?? []);
    json_out(['missions' => $out]);
}

require_method('POST');
require_csrf();

$ct = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($ct, 'multipart/form-data') === 0) {
    $action = $_POST['action'] ?? '';
    if ($action === '' && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) json_out(['error' => 'Envoi trop volumineux : dépasse la limite du serveur (post_max_size). 10 Mo maximum par fichier.'], 413);
    if ($action !== 'close') json_out(['error' => 'Action multipart non reconnue.'], 400);
    $id = (int)($_POST['id'] ?? 0);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM missions WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $m = $st->fetch();
        if (!$m) { $pdo->rollBack(); json_out(['error' => 'Ordre de mission introuvable.'], 404); }
        if ((int)$m['employe_id'] !== (int)$u['id']) { $pdo->rollBack(); json_out(['error' => 'Seul l\'employé concerné peut clôturer.'], 403); }
        if ($m['statut'] !== 'signe') { $pdo->rollBack(); json_out(['error' => 'Seul un ordre signé peut être clôturé.'], 409); }
        if ((int)$m['cloturee'] === 1) { $pdo->rollBack(); json_out(['error' => 'Déjà clôturé.'], 409); }

        $files = $_FILES['files'] ?? null;
        if (!$files || empty($files['name']) || (is_array($files['name']) && count(array_filter($files['name'])) === 0)) {
            $pdo->rollBack(); json_out(['error' => 'Ajoutez au moins un justificatif.'], 400);
        }
        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

        $allowed = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if (!is_dir(STORAGE_DIR)) mkdir(STORAGE_DIR, 0750, true);

        $savedPaths = [];
        for ($i = 0; $i < count($names); $i++) {
            if ($errs[$i] !== UPLOAD_ERR_OK) throw new RuntimeException('Erreur transfert : ' . $names[$i]);
            if ($sizes[$i] > 10 * 1024 * 1024) throw new RuntimeException('Fichier trop lourd (>10 Mo) : ' . $names[$i]);
            $mime = $finfo->file($tmps[$i]) ?: 'application/octet-stream';
            if (!isset($allowed[$mime])) throw new RuntimeException('Format refusé (PDF, JPG, PNG uniquement) : ' . $names[$i]);
            $stored = 'om_' . $id . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
            $dest = STORAGE_DIR . '/' . $stored;
            if (!move_uploaded_file($tmps[$i], $dest)) throw new RuntimeException('Impossible d\'enregistrer le fichier.');
            $savedPaths[] = $dest;
            $pdo->prepare('INSERT INTO justificatifs (mission_id, nom_original, chemin, taille, mime) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, mb_substr(basename($names[$i]), 0, 255), $stored, (int)$sizes[$i], $mime]);
        }

        $pdo->prepare('UPDATE missions SET cloturee = 1, cloture_le = NOW() WHERE id = ?')->execute([$id]);
        log_mission_history($id, (int)$u['id'], 'signe', 'cloturee', 'cloture', count($names) . ' justificatif(s)');
        notify_role('directeur', 'Mission #' . $m['numero'] . ' justifiée et clôturée par ' . $u['prenom'] . ' ' . $u['nom'] . '.', 'cons-om.html?id=' . $id);
        notify_role('sousdirecteur', 'Mission #' . $m['numero'] . ' clôturée par ' . $u['prenom'] . ' ' . $u['nom'] . '.', 'cons-om.html?id=' . $id);
        audit_log((int)$u['id'], 'mission.close', 'missions', $id, $m['numero']);
        $pdo->commit();
        json_out(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        foreach ($savedPaths ?? [] as $p) @unlink($p);
        json_out(['error' => $e->getMessage()], 400);
    }
}

$in = read_json();
$action = (string)($in['action'] ?? '');

if ($action === 'check_conflicts') {
    $empId = (int)($in['employeId'] ?? 0);
    if (!valid_date((string)($in['depart'] ?? '')) || !valid_date((string)($in['retour'] ?? ''))
        || !valid_time((string)($in['departH'] ?? '08:00')) || !valid_time((string)($in['retourH'] ?? '17:00'))) {
        json_out(['error' => 'Dates ou heures invalides.'], 400);
    }
    $d1 = (string)($in['depart'] ?? '') . ' ' . (string)($in['departH'] ?? '08:00') . ':00';
    $d2 = (string)($in['retour'] ?? '') . ' ' . (string)($in['retourH'] ?? '17:00') . ':00';
    $ign = !empty($in['ignoreId']) ? (int)$in['ignoreId'] : null;
    json_out(['conflicts' => detect_conflicts([$empId], $d1, $d2, $ign, null)]);
}

if ($action === 'create' || $action === 'update') {
    if ($u['role'] !== 'sousdirecteur') json_out(['error' => 'Seul un Sous-Directeur peut créer ou modifier un OM.'], 403);
    $empId   = (int)($in['employeId'] ?? 0);
    $dest    = trim((string)($in['destination'] ?? ''));
    $motif   = trim((string)($in['motif'] ?? ''));
    $dep     = (string)($in['depart'] ?? '');
    $depH    = (string)($in['departH'] ?? '08:00');
    $ret     = (string)($in['retour'] ?? '');
    $retH    = (string)($in['retourH'] ?? '17:00');
    $coutRaw = $in['cout'] ?? 0;
    $cout    = is_numeric($coutRaw) ? (float)$coutRaw : -1.0;
    $tr      = is_array($in['transport'] ?? null) ? $in['transport'] : [];
    $pc      = is_array($in['pc'] ?? null) ? $in['pc'] : [];

    $errs = [];
    if ($empId <= 0) $errs[] = 'Sélectionnez un employé.';
    if ($dest === '') $errs[] = 'La destination est obligatoire.';
    if ($motif === '') $errs[] = 'Le motif est obligatoire.';
    if (!valid_date($dep) || !valid_date($ret)) $errs[] = 'Dates invalides.';
    elseif (!valid_time($depH) || !valid_time($retH)) $errs[] = 'Heures invalides.';
    elseif ("$ret $retH" < "$dep $depH") $errs[] = 'Le retour doit être postérieur au départ.';
    if ($cout < 0 || $cout > 999999999.99) $errs[] = 'Le coût doit être un nombre positif.';
    if (mb_strlen($dest) > 190) $errs[] = 'Destination trop longue (190 caractères max).';
    if (mb_strlen($motif) > 2000) $errs[] = 'Motif trop long (2000 caractères max).';
    foreach (['fonction' => 120] as $f => $max) if (mb_strlen((string)($in[$f] ?? '')) > $max) $errs[] = "Champ $f trop long.";
    if (empty($tr['public']) && empty($tr['mission']) && empty($tr['perso'])) $errs[] = 'Choisissez au moins un transport.';
    if ($errs) json_out(['error' => implode(' ', $errs)], 400);

    $chk = $pdo->prepare('SELECT id FROM users WHERE id = ? AND statut = "Actif"');
    $chk->execute([$empId]);
    if (!$chk->fetch()) json_out(['error' => 'Employé introuvable ou suspendu.'], 400);

    $pcDate = (!empty($pc['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$pc['date'])) ? $pc['date'] : null;

    if ($action === 'create') {
        $year = date('Y');
        $seqName = 'om-' . $year;
        // Initialise le compteur annuel à partir des numéros existants (sans verrou), puis l'incrémente de façon atomique :
        // aucune course ni interblocage même avec des centaines de créations simultanées.
        $mx = $pdo->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, "-", -1) AS UNSIGNED)), 0) FROM missions WHERE numero LIKE ?');
        $mx->execute(["OM-$year-%"]);
        $pdo->prepare('INSERT IGNORE INTO sequences (nom, valeur) VALUES (?, ?)')->execute([$seqName, (int)$mx->fetchColumn()]);
        $pdo->beginTransaction();
        try {
            $exists = $pdo->prepare('SELECT 1 FROM missions WHERE numero = ?');
            for ($try = 0; $try < 50; $try++) {
                $pdo->prepare('UPDATE sequences SET valeur = LAST_INSERT_ID(valeur + 1) WHERE nom = ?')->execute([$seqName]);
                $seq = (int)$pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
                $numero = sprintf('OM-%s-%03d', $year, $seq);
                $exists->execute([$numero]);
                if (!$exists->fetchColumn()) break;       // numéro déjà pris (insertion manuelle) : on passe au suivant
            }

            $pdo->prepare(
                'INSERT INTO missions (numero, employe_id, created_by, fonction, pc_num, pc_date, pc_delivre,
                 destination, motif, depart_date, depart_heure, retour_date, retour_heure,
                 transport_public, transport_mission, mission_marque, mission_matricule,
                 transport_perso, perso_marque, perso_matricule, cout, remarques, statut)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"non_traite")'
            )->execute([
                $numero, $empId, (int)$u['id'], trim((string)($in['fonction'] ?? '')),
                trim((string)($pc['num'] ?? '')), $pcDate, trim((string)($pc['delivre'] ?? '')),
                $dest, $motif, $dep, $depH.':00', $ret, $retH.':00',
                !empty($tr['public']) ? 1 : 0, !empty($tr['mission']) ? 1 : 0,
                trim((string)($tr['missionMarque'] ?? '')), trim((string)($tr['missionMat'] ?? '')),
                !empty($tr['perso']) ? 1 : 0, trim((string)($tr['persoMarque'] ?? '')),
                trim((string)($tr['persoMat'] ?? '')), $cout, trim((string)($in['remarques'] ?? '')),
            ]);
            $newId = (int)$pdo->lastInsertId();
            log_mission_history($newId, (int)$u['id'], null, 'non_traite', 'creation', 'Création vers ' . $dest);
            notify_role('directeur', 'Nouvel ordre de mission #' . $numero . ' à signer.', 'directeur.html?id=' . $newId);
            audit_log((int)$u['id'], 'mission.create', 'missions', $newId, $numero);
            $pdo->commit();
            json_out(['ok' => true, 'id' => $newId, 'numero' => $numero], 201);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_out(['error' => 'Erreur création ordre de mission.'], 500);
        }
    }

    $id = (int)($in['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM missions WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch();
    if (!$m) json_out(['error' => 'Ordre de mission introuvable.'], 404);
    if ($m['statut'] !== 'non_traite') json_out(['error' => 'Impossible de modifier un ordre déjà traité.'], 409);

    $pdo->prepare(
        'UPDATE missions SET employe_id=?, fonction=?, pc_num=?, pc_date=?, pc_delivre=?,
         destination=?, motif=?, depart_date=?, depart_heure=?, retour_date=?, retour_heure=?,
         transport_public=?, transport_mission=?, mission_marque=?, mission_matricule=?,
         transport_perso=?, perso_marque=?, perso_matricule=?, cout=?, remarques=? WHERE id=?'
    )->execute([
        $empId, trim((string)($in['fonction'] ?? '')),
        trim((string)($pc['num'] ?? '')), $pcDate, trim((string)($pc['delivre'] ?? '')),
        $dest, $motif, $dep, $depH.':00', $ret, $retH.':00',
        !empty($tr['public']) ? 1 : 0, !empty($tr['mission']) ? 1 : 0,
        trim((string)($tr['missionMarque'] ?? '')), trim((string)($tr['missionMat'] ?? '')),
        !empty($tr['perso']) ? 1 : 0, trim((string)($tr['persoMarque'] ?? '')),
        trim((string)($tr['persoMat'] ?? '')), $cout, trim((string)($in['remarques'] ?? '')), $id
    ]);
    log_mission_history($id, (int)$u['id'], 'non_traite', 'non_traite', 'modification', 'Mise à jour vers ' . $dest);
    audit_log((int)$u['id'], 'mission.update', 'missions', $id, $m['numero']);
    json_out(['ok' => true, 'id' => $id, 'numero' => $m['numero']]);
}

if ($action === 'approve') {
    if ($u['role'] !== 'directeur') json_out(['error' => 'Seul le Directeur peut signer.'], 403);
    $id = (int)($in['id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM missions WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $m = $st->fetch();
        if (!$m) { $pdo->rollBack(); json_out(['error' => 'Introuvable.'], 404); }
        if ($m['statut'] !== 'non_traite') { $pdo->rollBack(); json_out(['error' => 'Déjà traité.'], 409); }

        $now = date('Y-m-d H:i:s');
        $sig = 'SIG-' . strtoupper(substr(hash_hmac('sha256', $m['numero'].'|'.$m['employe_id'].'|'.$now, (string)cfg('sign_secret')), 0, 8));
        $pdo->prepare('UPDATE missions SET statut="signe", signe_par=?, signe_le=?, signature_code=? WHERE id=?')
            ->execute([(int)$u['id'], $now, $sig, $id]);
        log_mission_history($id, (int)$u['id'], 'non_traite', 'signe', 'signature', 'Code ' . $sig);
        notify_user((int)$m['employe_id'], 'Votre ordre de mission #' . $m['numero'] . ' est signé (' . $sig . ').', 'cons-om.html?id=' . $id);
        notify_user((int)$m['created_by'], 'Ordre de mission #' . $m['numero'] . ' signé par la Direction.', 'om.html');
        audit_log((int)$u['id'], 'mission.approve', 'missions', $id, $m['numero'] . ' ' . $sig);
        $pdo->commit();
        json_out(['ok' => true, 'signature_code' => $sig]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_out(['error' => 'Erreur signature.'], 500);
    }
}

if ($action === 'reject') {
    if ($u['role'] !== 'directeur') json_out(['error' => 'Seul le Directeur peut rejeter.'], 403);
    $id = (int)($in['id'] ?? 0);
    $motif = trim((string)($in['motif'] ?? ''));
    if ($motif === '') json_out(['error' => 'Le motif du rejet est obligatoire.'], 400);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM missions WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $m = $st->fetch();
        if (!$m) { $pdo->rollBack(); json_out(['error' => 'Introuvable.'], 404); }
        if ($m['statut'] !== 'non_traite') { $pdo->rollBack(); json_out(['error' => 'Déjà traité.'], 409); }

        $pdo->prepare('UPDATE missions SET statut="rejete", motif_rejet=? WHERE id=?')->execute([$motif, $id]);
        log_mission_history($id, (int)$u['id'], 'non_traite', 'rejete', 'rejet', $motif);
        notify_user((int)$m['created_by'], 'Ordre #' . $m['numero'] . ' rejeté : ' . $motif, 'om.html');
        notify_user((int)$m['employe_id'], 'Votre ordre #' . $m['numero'] . ' a été rejeté.', 'cons-om.html?id=' . $id);
        audit_log((int)$u['id'], 'mission.reject', 'missions', $id, $m['numero']);
        $pdo->commit();
        json_out(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_out(['error' => 'Erreur rejet.'], 500);
    }
}

if ($action === 'cancel') {
    if ($u['role'] !== 'sousdirecteur') json_out(['error' => 'Seul le Sous-Directeur peut annuler.'], 403);
    $id = (int)($in['id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM missions WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $m = $st->fetch();
        if (!$m) { $pdo->rollBack(); json_out(['error' => 'Introuvable.'], 404); }
        if ($m['statut'] !== 'non_traite') { $pdo->rollBack(); json_out(['error' => 'Seul un ordre non traité peut être annulé.'], 409); }

        $pdo->prepare('UPDATE missions SET statut="annule" WHERE id=?')->execute([$id]);
        log_mission_history($id, (int)$u['id'], 'non_traite', 'annule', 'annulation', 'Annulé par ' . $u['prenom'] . ' ' . $u['nom']);
        audit_log((int)$u['id'], 'mission.cancel', 'missions', $id, $m['numero']);
        $pdo->commit();
        json_out(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_out(['error' => 'Erreur annulation.'], 500);
    }
}

json_out(['error' => 'Action inconnue.'], 400);
