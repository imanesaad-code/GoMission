<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require_method('GET');
require_login(['directeur', 'admin']);
$pdo = db();

$period  = (string)($_GET['period'] ?? 'all');
$service = (string)($_GET['service'] ?? 'all');
$whereM = ['1=1']; $paramsM = [];
$whereR = ['r.annule = 0']; $paramsR = [];

if ($period === 'mois') {
    $whereM[] = 'DATE_FORMAT(m.depart_date,"%Y-%m") = DATE_FORMAT(CURDATE(),"%Y-%m")';
    $whereR[] = 'DATE_FORMAT(r.date_reunion,"%Y-%m") = DATE_FORMAT(CURDATE(),"%Y-%m")';
} elseif ($period === '30') {
    $whereM[] = 'm.depart_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)';
    $whereR[] = 'r.date_reunion >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)';
}
if ($service !== 'all') {
    $whereM[] = 'u.service_code = ?'; $paramsM[] = $service;
    $whereR[] = 'r.service_code = ?'; $paramsR[] = $service;
}

$sqlM = 'SELECT m.*, u.prenom emp_prenom, u.nom emp_nom, u.service_code emp_service
         FROM missions m JOIN users u ON u.id = m.employe_id
         WHERE ' . implode(' AND ', $whereM) . ' ORDER BY m.depart_date DESC';
$st = $pdo->prepare($sqlM); $st->execute($paramsM); $missions = $st->fetchAll();

$effSt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE statut="Actif"' . ($service !== 'all' ? ' AND service_code=?' : ''));
$effSt->execute($service !== 'all' ? [$service] : []);
$effectif = max(1, (int)$effSt->fetchColumn());

$jours = 0; $cout = 0.0; $signees = 0; $justifiees = 0; $rejetees = 0;
foreach ($missions as $m) {
    $cout += (float)$m['cout'];
    if ($m['statut'] === 'signe') {
        $signees++;
        $jours += max(1, (int)round((strtotime($m['retour_date']) - strtotime($m['depart_date'])) / 86400) + 1);
        if ((int)$m['cloturee'] === 1) $justifiees++;
    } elseif ($m['statut'] === 'rejete') $rejetees++;
}

$stR = $pdo->prepare('SELECT r.service_code, COUNT(*) c FROM reunions r WHERE ' . implode(' AND ', $whereR) . ' GROUP BY r.service_code');
$stR->execute($paramsR);
$reunBySvc = $stR->fetchAll(PDO::FETCH_KEY_PAIR);

$services = $pdo->query('SELECT code, nom FROM services ORDER BY code')->fetchAll();
$byService = [];
foreach ($services as $s) {
    if ($service !== 'all' && $s['code'] !== $service) continue;
    $mc = count(array_filter($missions, fn($m) => $m['emp_service'] === $s['code']));
    $byService[] = ['code'=>$s['code'], 'nom'=>$s['nom'], 'missions'=>$mc, 'reunions'=>(int)($reunBySvc[$s['code']] ?? 0)];
}

$csvRows = array_map(fn($m) => [
    'numero'=>$m['numero'], 'employe'=>trim($m['emp_prenom'].' '.$m['emp_nom']),
    'service'=>$m['emp_service'], 'destination'=>$m['destination'],
    'depart'=>$m['depart_date'], 'retour'=>$m['retour_date'],
    'statut'=>$m['statut'], 'cloturee'=>(bool)$m['cloturee'], 'cout'=>(float)$m['cout'],
], $missions);

json_out([
    'kpi' => [
        'tauxAbsence'       => round(($jours / ($effectif * 22)) * 100, 1),
        'totalMissions'     => count($missions),
        'coutTotal'         => $cout,
        'tauxJustification' => $signees ? (int)round(($justifiees / $signees) * 100) : null,
        'justifiees'        => $justifiees,
        'nonJustifiees'     => $signees - $justifiees,
        'rejetees'          => $rejetees,
    ],
    'byService' => $byService,
    'missions'  => $csvRows,
]);
