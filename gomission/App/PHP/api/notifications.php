<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT id, texte, lien, lu, created_at AS at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $st->execute([(int)$u['id']]);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['lu'] = (bool)$r['lu']; }
    json_out(['notifications' => $rows]);
}

require_method('POST');
require_csrf();
$in = read_json();
if (($in['action'] ?? '') === 'read_all') {
    $pdo->prepare('UPDATE notifications SET lu = 1 WHERE user_id = ?')->execute([(int)$u['id']]);
} else {
    $pdo->prepare('UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?')->execute([(int)($in['id'] ?? 0), (int)$u['id']]);
}
json_out(['ok' => true]);
