<?php
declare(strict_types=1);
require __DIR__ . '/../helpers.php';
require_method('POST');
$in = read_json();
$token = trim((string)($in['token'] ?? ''));
$pwd   = (string)($in['password'] ?? '');
if ($token === '' || $pwd === '') json_out(['error' => 'Lien invalide ou mot de passe manquant.'], 400);

$pdo = db();
$st = $pdo->prepare('SELECT pr.id, pr.user_id, u.prenom, u.nom, u.email, u.statut FROM password_resets pr JOIN users u ON u.id = pr.user_id
                     WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()');
$st->execute([hash('sha256', $token)]);
$row = $st->fetch();
if (!$row || $row['statut'] !== 'Actif') json_out(['error' => 'Ce lien est expiré ou déjà utilisé.'], 400);

$errs = password_policy_errors($pwd, $row);
if ($errs) json_out(['error' => implode(' ', $errs)], 400);
if (password_in_history((int)$row['user_id'], $pwd)) json_out(['error' => 'Ce mot de passe a déjà été utilisé récemment. Choisissez-en un nouveau.'], 400);

$pdo->beginTransaction();
try {
    // Le jeton est consommé de façon atomique : une seule requête peut l'utiliser, même en cas d'envois simultanés.
    $claim = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
    $claim->execute([(int)$row['id']]);
    if ($claim->rowCount() !== 1) { $pdo->rollBack(); json_out(['error' => 'Ce lien est expiré ou déjà utilisé.'], 400); }
    set_user_password((int)$row['user_id'], $pwd, false);
    $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([(int)$row['user_id']]);
    $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$row['email']]);   // débloque le compte
    audit_log((int)$row['user_id'], 'auth.reset', 'users', (int)$row['user_id']);
    $pdo->commit();
    json_out(['ok' => true]);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_out(['error' => 'Erreur lors de la réinitialisation.'], 500);
}
