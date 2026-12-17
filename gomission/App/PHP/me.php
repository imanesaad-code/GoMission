<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_method('GET');
$u = require_login([], true);
json_out(['user' => public_user($u), 'csrf' => csrf_token()]);
