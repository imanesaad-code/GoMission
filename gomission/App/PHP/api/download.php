<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require_method('GET');
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); exit('Paramètre invalide.'); }

$st = db()->prepare('SELECT j.*, m.employe_id FROM justificatifs j JOIN missions m ON m.id = j.mission_id WHERE j.id = ?');
$st->execute([$id]);
$j = $st->fetch();
if (!$j) { http_response_code(404); exit('Fichier introuvable.'); }
if ($u['role'] === 'employe' && (int)$j['employe_id'] !== (int)$u['id']) { http_response_code(403); exit('Accès refusé.'); }

$path = STORAGE_DIR . '/' . basename($j['chemin']);
if (!is_file($path)) { http_response_code(404); exit('Fichier absent sur le serveur.'); }

header('Content-Type: ' . $j['mime']);
header('Content-Length: ' . filesize($path));
$fallback = preg_replace('/[^A-Za-z0-9._-]+/', '_', $j['nom_original']) ?: 'justificatif';
header('Content-Disposition: inline; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($j['nom_original']));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
