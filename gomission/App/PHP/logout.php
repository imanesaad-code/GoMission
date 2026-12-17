<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';
require_method('POST');
$u = require_login([], true);
require_csrf();
audit_log((int)$u['id'], 'auth.logout', 'users', (int)$u['id']);
logout();
json_out(['ok' => true]);
