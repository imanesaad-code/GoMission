<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require_method('GET');
require_login(['admin']);

$rows = db()->query('SELECT a.id, a.action, a.entite, a.entite_id, a.details, a.ip, a.created_at,
                            CONCAT(COALESCE(u.prenom,"Système")," ",COALESCE(u.nom,"")) AS acteur
                     FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                     ORDER BY a.id DESC LIMIT 50')->fetchAll();
json_out(['logs' => $rows]);
