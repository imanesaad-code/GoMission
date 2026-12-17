<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require __DIR__ . '/../mailer.php';
require_method('POST');
$in = read_json();
$email = strtolower(trim((string)($in['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Adresse e-mail invalide.'], 400);

$pdo = db();
$st = $pdo->prepare('SELECT id, prenom FROM users WHERE email = ? AND statut = "Actif"');
$st->execute([$email]);
$user = $st->fetch();

// Réponse identique que le compte existe ou non (pas d'énumération de comptes).
$resp = ['ok' => true, 'message' => 'Si cette adresse correspond à un compte actif, un lien de réinitialisation vient d\'être envoyé.'];
if ($user) {
    $uid = (int)$user['id'];
    $pdo->beginTransaction();
    $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$uid]);   // sérialise les demandes simultanées d'un même compte
    $recent = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $recent->execute([$uid]);
    $allowed = (int)$recent->fetchColumn() < 3;       // anti-spam : 3 demandes par heure et par compte
    $raw = bin2hex(random_bytes(32));
    if ($allowed) {
        $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
            ->execute([$uid, hash('sha256', $raw)]);
    }
    $pdo->commit();
    if ($allowed) {
        audit_log($uid, 'auth.forgot', 'users', $uid);
        $link = app_url('reinitialiser-mot-de-passe.html?token=' . $raw);
        $body = "Bonjour {$user['prenom']},\r\n\r\nUne réinitialisation de votre mot de passe GoMission a été demandée.\r\n"
              . "Cliquez sur le lien ci-dessous (valable 30 minutes, usage unique) :\r\n\r\n$link\r\n\r\n"
              . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\r\n";
        $how = send_mail($email, 'GoMission — Réinitialisation de votre mot de passe', $body);
        if ($how === 'error') error_log('GoMission forgot: envoi impossible pour ' . $email);
        // Mode local uniquement (debug + requête locale) : le lien est aussi renvoyé pour faciliter les essais.
        if (cfg('debug') && in_array(client_ip(), ['127.0.0.1', '::1'], true)) $resp['dev_link'] = 'reinitialiser-mot-de-passe.html?token=' . $raw;
    }
}
json_out($resp);
