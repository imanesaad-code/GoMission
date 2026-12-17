<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
date_default_timezone_set('Africa/Algiers');

define('STORAGE_DIR', (string)(cfg('storage_dir') ?: __DIR__ . '/../Storage/justificatifs'));
const BCRYPT_COST = 12;

function hash_password(string $pwd): string { return password_hash($pwd, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]); }

/** Vrai si le mot de passe figure parmi les derniers mots de passe de l'utilisateur (ou est l'actuel). */
function password_in_history(int $userId, string $pwd): bool
{
    $st = db()->prepare('SELECT mot_de_passe FROM users WHERE id = ?');
    $st->execute([$userId]);
    $cur = $st->fetchColumn();
    if ($cur && password_verify($pwd, (string)$cur)) return true;
    $h = db()->prepare('SELECT hash FROM password_history WHERE user_id = ? ORDER BY id DESC LIMIT ' . PWD_HISTORY);
    $h->execute([$userId]);
    foreach ($h->fetchAll(PDO::FETCH_COLUMN) as $old) if (password_verify($pwd, (string)$old)) return true;
    return false;
}

/** Enregistre un nouveau mot de passe (et archive l'ancien). $temporary = true => changement obligatoire à la prochaine connexion. */
function set_user_password(int $userId, string $pwd, bool $temporary): void
{
    $pdo = db();
    $st = $pdo->prepare('SELECT mot_de_passe FROM users WHERE id = ?');
    $st->execute([$userId]);
    $old = $st->fetchColumn();
    if ($old) {
        $pdo->prepare('INSERT INTO password_history (user_id, hash) VALUES (?, ?)')->execute([$userId, $old]);
        $pdo->prepare('DELETE FROM password_history WHERE user_id = ? AND id NOT IN (SELECT id FROM (SELECT id FROM password_history WHERE user_id = ? ORDER BY id DESC LIMIT ' . PWD_HISTORY . ') t)')
            ->execute([$userId, $userId]);
    }
    $pdo->prepare('UPDATE users SET mot_de_passe = ?, doit_changer_mdp = ?, mdp_change_le = NOW() WHERE id = ?')
        ->execute([hash_password($pwd), $temporary ? 1 : 0, $userId]);
}

/** Date AAAA-MM-JJ réellement valide (refuse 2026-02-31, 2026-13-01…). */
function valid_date(string $d): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) return false;
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] >= 2000 && (int)$m[1] <= 2100;
}

/** Heure HH:MM valide (00:00 à 23:59). */
function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}

function audit_log(?int $userId, string $action, string $entite, string|int|null $entiteId = null, string $details = ''): void
{
    try {
        db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entite, entite_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $action, $entite, $entiteId !== null ? (string)$entiteId : null, $details, client_ip()]);
    } catch (Throwable $e) {
        error_log('GoMission audit_log: ' . $e->getMessage());
    }
}

function notify_user(int $userId, string $texte, string $lien = ''): void
{
    db()->prepare('INSERT INTO notifications (user_id, texte, lien) VALUES (?, ?, ?)')
        ->execute([$userId, mb_substr($texte, 0, 500), mb_substr($lien, 0, 190)]);
}

function notify_role(string $role, string $texte, string $lien = '', ?int $excludeId = null): void
{
    $sql = 'SELECT id FROM users WHERE role = ? AND statut = "Actif"';
    $params = [$role];
    if ($excludeId !== null) { $sql .= ' AND id <> ?'; $params[] = $excludeId; }
    $st = db()->prepare($sql);
    $st->execute($params);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $uid) {
        notify_user((int)$uid, $texte, $lien);
    }
}

function log_mission_history(int $missionId, int $userId, ?string $oldStatus, string $newStatus, string $action, ?string $comment = null): void
{
    db()->prepare(
        'INSERT INTO mission_historiques (mission_id, user_id, ancien_statut, nouveau_statut, action, commentaire)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$missionId, $userId, $oldStatus, $newStatus, $action, $comment]);
}

function detect_conflicts(array $userIds, string $startDt, string $endDt, ?int $ignoreMissionId = null, ?int $ignoreMeetingId = null): array
{
    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
    if (!$userIds) return [];
    $ph = implode(',', array_fill(0, count($userIds), '?'));
    $conflicts = [];

    $sqlM = "SELECT m.numero, u.prenom, u.nom FROM missions m JOIN users u ON u.id = m.employe_id
             WHERE m.employe_id IN ($ph) AND m.statut IN ('non_traite','signe')
               AND TIMESTAMP(m.depart_date, m.depart_heure) < CAST(? AS DATETIME) AND TIMESTAMP(m.retour_date, m.retour_heure) > CAST(? AS DATETIME)";
    $paramsM = array_merge($userIds, [$endDt, $startDt]);
    if ($ignoreMissionId !== null) { $sqlM .= ' AND m.id <> ?'; $paramsM[] = $ignoreMissionId; }
    $st = db()->prepare($sqlM);
    $st->execute($paramsM);
    foreach ($st->fetchAll() as $r) $conflicts[] = trim($r['prenom'].' '.$r['nom']).' : mission '.$r['numero'];

    $sqlR = "SELECT DISTINCT r.titre, u.prenom, u.nom FROM reunions r
             JOIN reunion_participants rp ON rp.reunion_id = r.id JOIN users u ON u.id = rp.user_id
             WHERE rp.user_id IN ($ph) AND r.annule = 0
               AND TIMESTAMP(r.date_reunion, r.heure) < CAST(? AS DATETIME)
               AND CAST(DATE_ADD(TIMESTAMP(r.date_reunion, r.heure), INTERVAL r.duree_min MINUTE) AS DATETIME) > CAST(? AS DATETIME)";
    $paramsR = array_merge($userIds, [$endDt, $startDt]);
    if ($ignoreMeetingId !== null) { $sqlR .= ' AND r.id <> ?'; $paramsR[] = $ignoreMeetingId; }
    $st = db()->prepare($sqlR);
    $st->execute($paramsR);
    foreach ($st->fetchAll() as $r) $conflicts[] = trim($r['prenom'].' '.$r['nom']).' : réunion « '.$r['titre'].' »';

    return $conflicts;
}

function format_mission(array $m, array $justifs = [], array $history = []): array
{
    return [
        'id'             => (int)$m['id'],
        'numero'         => $m['numero'],
        'employeId'      => (int)$m['employe_id'],
        'employeNom'     => trim(($m['emp_prenom'] ?? '').' '.($m['emp_nom'] ?? '')),
        'employePrenom'  => $m['emp_prenom'] ?? '',
        'employeNomFam'  => $m['emp_nom'] ?? '',
        'employeService' => $m['emp_service'] ?? '',
        'createdBy'      => (int)$m['created_by'],
        'fonction'       => $m['fonction'],
        'pc'             => ['num'=>$m['pc_num'], 'date'=>$m['pc_date'] ?? '', 'delivre'=>$m['pc_delivre']],
        'destination'    => $m['destination'],
        'motif'          => $m['motif'],
        'depart'         => $m['depart_date'],
        'departH'        => substr((string)$m['depart_heure'], 0, 5),
        'retour'         => $m['retour_date'],
        'retourH'        => substr((string)$m['retour_heure'], 0, 5),
        'transport'      => [
            'public'=>(bool)$m['transport_public'],
            'mission'=>(bool)$m['transport_mission'], 'missionMarque'=>$m['mission_marque'], 'missionMat'=>$m['mission_matricule'],
            'perso'=>(bool)$m['transport_perso'], 'persoMarque'=>$m['perso_marque'], 'persoMat'=>$m['perso_matricule'],
        ],
        'cout'           => (float)$m['cout'],
        'remarques'      => $m['remarques'] ?? '',
        'statut'         => $m['statut'],
        'motifRejet'     => $m['motif_rejet'] ?? '',
        'signature'      => $m['signe_par'] ? [
            'by'=>(int)$m['signe_par'],
            'byName'=>trim(($m['sig_prenom'] ?? '').' '.($m['sig_nom'] ?? '')),
            'at'=>$m['signe_le'],
            'code'=>$m['signature_code'],
        ] : null,
        'cloturee'       => (bool)$m['cloturee'],
        'clotureAt'      => $m['cloture_le'],
        'created'        => $m['created_at'],
        'justifs'        => $justifs,
        'historique'     => $history,
    ];
}
