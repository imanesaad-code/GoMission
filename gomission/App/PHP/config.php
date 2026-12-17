<?php
declare(strict_types=1);

// Les erreurs PHP ne doivent jamais s'afficher dans les réponses JSON (elles les cassent) : on les journalise.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function cfg(string $key)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = [
            'db_host'     => '127.0.0.1',
            'db_name'     => 'gomission',
            'db_user'     => 'root',
            'db_pass'     => '',
            'debug'       => true,
            'sign_secret' => 'GoMission-2026-HMAC-Secret-Change-In-Production',
            'idle_seconds'=> 1800,      // déconnexion après 30 min d'inactivité (7 jours avec « Se souvenir de moi »)
            'base_url'    => '',        // ex. http://localhost/gomission (sinon déduit de la requête)
            'smtp_host'   => '',        // vide = boîte d'envoi locale (App/Storage/mails)
            'smtp_port'   => 587,
            'smtp_secure' => 'tls',     // tls | ssl | none
            'smtp_user'   => '',
            'smtp_pass'   => '',
            'mail_from'   => '',
            'mail_from_name' => 'GoMission',
            'mail_dir'    => '',
            'storage_dir' => '',        // dossier des justificatifs (défaut : App/Storage/justificatifs)
        ];
        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) $cfg = array_merge($cfg, require $local);
        // Surcharges par variables d'environnement GOMISSION_<CLE> (utilisées par la suite de tests QA)
        foreach (array_keys($cfg) as $k) {
            $env = getenv('GOMISSION_' . strtoupper($k));
            if ($env !== false && $env !== '') {
                $cfg[$k] = is_bool($cfg[$k]) ? in_array(strtolower($env), ['1','true','yes'], true)
                         : (is_int($cfg[$k]) ? (int)$env : $env);
            }
        }
    }
    return $cfg[$key] ?? null;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', cfg('db_host'), cfg('db_name'));
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+01:00'");
    }
    return $pdo;
}
