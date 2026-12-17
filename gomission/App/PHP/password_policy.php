<?php
declare(strict_types=1);

/**
 * Politique de mot de passe GoMission (sans dépendance à la base : testable seule).
 *  - 12 caractères minimum, 72 maximum (limite de bcrypt)
 *  - au moins 1 majuscule, 1 minuscule, 1 chiffre et 1 caractère spécial
 *  - ne contient ni le prénom, ni le nom, ni la partie locale de l'e-mail (4 car. et plus)
 *  - n'est pas un mot de passe courant
 *  - expiration : 90 jours ; historique : les 3 derniers mots de passe sont refusés
 */
const PWD_MIN_LENGTH   = 12;
const PWD_MAX_LENGTH   = 72;
const PWD_MAX_AGE_DAYS = 90;
const PWD_HISTORY      = 3;

function password_policy_text(): string
{
    return 'Au moins ' . PWD_MIN_LENGTH . ' caractères avec une majuscule, une minuscule, un chiffre et un caractère spécial.';
}

/** @return string[] liste des règles non respectées (vide = mot de passe valide) */
function password_policy_errors(string $pwd, array $ctx = []): array
{
    $e = [];
    $len = mb_strlen($pwd);
    if ($len < PWD_MIN_LENGTH) $e[] = 'Le mot de passe doit contenir au moins ' . PWD_MIN_LENGTH . ' caractères.';
    if (strlen($pwd) > PWD_MAX_LENGTH) $e[] = 'Le mot de passe ne doit pas dépasser ' . PWD_MAX_LENGTH . ' caractères.';
    if (!preg_match('/\p{Lu}/u', $pwd)) $e[] = 'Il faut au moins une majuscule.';
    if (!preg_match('/\p{Ll}/u', $pwd)) $e[] = 'Il faut au moins une minuscule.';
    if (!preg_match('/\d/', $pwd)) $e[] = 'Il faut au moins un chiffre.';
    if (!preg_match('/[^\p{L}\d]/u', $pwd)) $e[] = 'Il faut au moins un caractère spécial.';
    if (preg_match('/\s/u', $pwd)) $e[] = 'Les espaces ne sont pas autorisés.';

    $low = mb_strtolower($pwd);
    $needles = [];
    foreach (['prenom', 'nom'] as $k) {
        $v = mb_strtolower(trim((string)($ctx[$k] ?? '')));
        if (mb_strlen($v) >= 4) $needles[] = $v;
    }
    $mail = strtolower(trim((string)($ctx['email'] ?? '')));
    if ($mail !== '') {
        $local = explode('@', $mail)[0];
        if (strlen($local) >= 4) $needles[] = $local;
    }
    foreach ($needles as $n) {
        if (str_contains($low, $n)) { $e[] = 'Le mot de passe ne doit pas contenir votre nom, prénom ou e-mail.'; break; }
    }

    $common = ['password', 'motdepasse', 'azerty', 'qwerty', '123456', 'admin', 'gomission', 'entreprise', 'welcome', 'algerie', 'bienvenue'];
    foreach ($common as $c) {
        if (str_contains($low, $c)) { $e[] = 'Mot de passe trop courant.'; break; }
    }
    return $e;
}

/** Génère un mot de passe temporaire conforme à la politique (sans caractères ambigus). */
function generate_password(int $length = 16): string
{
    $up = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; $lo = 'abcdefghijkmnpqrstuvwxyz'; $di = '23456789'; $sp = '!#$%&*+-=?@^_';
    $pick = fn(string $s): string => $s[random_int(0, strlen($s) - 1)];
    $chars = [$pick($up), $pick($lo), $pick($di), $pick($sp)];
    $all = $up . $lo . $di . $sp;
    while (count($chars) < $length) $chars[] = $pick($all);
    for ($i = count($chars) - 1; $i > 0; $i--) { $j = random_int(0, $i); [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]]; }
    return implode('', $chars);
}
