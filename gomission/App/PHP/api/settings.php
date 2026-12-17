<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';

$defaults = [
    'orgName' => 'GoMission', 'primary' => '#0066ff', 'dark' => '#1e293b', 'bg' => '#f4f6f9',
    'entete'  => 'République Algérienne Démocratique et Populaire - Ministère de la Numérisation',
    'mention' => 'Document certifié électroniquement par la plateforme GoMission.',
    'intro'   => 'Nous, soussignés {organisme}, certifions par la présente que :',
    'logo'    => '', 'favicon' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = db()->query('SELECT cle, valeur FROM parametres')->fetchAll(PDO::FETCH_KEY_PAIR);
    json_out(['settings' => array_merge($defaults, $rows)]);
}

$u = require_login(['admin']);
require_method('POST');
require_csrf();
$in = read_json();
$allowed = array_keys($defaults);
$st = db()->prepare('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');

foreach ($allowed as $k) {
    if (!array_key_exists($k, $in)) continue;
    $v = (string)$in[$k];
    if (in_array($k, ['primary','dark','bg'], true) && !preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
        json_out(['error' => "Couleur invalide ($k)."], 400);
    }
    if (in_array($k, ['logo','favicon'], true) && $v !== '' && !preg_match('#^data:image/(png|jpeg|webp|x-icon);base64,#', $v)) {
        json_out(['error' => "Format image refusé ($k)."], 400);
    }
    if (in_array($k, ['logo','favicon'], true) && strlen($v) > 700000) {
        json_out(['error' => "Image trop lourde ($k) : 500 Ko maximum."], 413);
    }
    try { $st->execute([$k, $v]); }
    catch (PDOException $e) { error_log('GoMission settings: ' . $e->getMessage()); json_out(['error' => 'Enregistrement impossible (image trop lourde pour MySQL ?).'], 500); }
}
audit_log((int)$u['id'], 'settings.update', 'parametres', null, (string)($in['orgName'] ?? ''));
json_out(['ok' => true]);
