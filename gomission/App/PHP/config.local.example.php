<?php
// Copiez ce fichier en config.local.php (jamais versionné, jamais publié) et adaptez les valeurs.
return [
    // --- Base de données (XAMPP : root sans mot de passe par défaut) ---
    'db_host'     => '127.0.0.1',
    'db_name'     => 'gomission',
    'db_user'     => 'root',
    'db_pass'     => '',

    // --- Sécurité ---
    'debug'       => false,                     // true uniquement en développement local (affiche le lien de réinitialisation dans la réponse)
    'sign_secret' => 'CLE_ALEATOIRE_64_CARACTERES',   // À CHANGER : clé de signature des ordres de mission (php -r "echo bin2hex(random_bytes(32));")
    'idle_seconds'=> 1800,                      // déconnexion après 30 min d'inactivité

    // --- URL publique (utilisée dans les e-mails) ---
    'base_url'    => 'http://localhost/gomission',

    // --- E-mails : laisser smtp_host vide = les messages sont écrits dans App/Storage/mails/*.eml (test local) ---
    'smtp_host'      => '',                     // ex. smtp.gmail.com  |  mail.ummto.dz
    'smtp_port'      => 587,
    'smtp_secure'    => 'tls',                  // tls (STARTTLS, port 587) | ssl (port 465) | none
    'smtp_user'      => '',
    'smtp_pass'      => '',                     // pour Gmail : « mot de passe d'application », pas le mot de passe du compte
    'mail_from'      => 'no-reply@fgei.ummto.dz',
    'mail_from_name' => 'GoMission',
];
