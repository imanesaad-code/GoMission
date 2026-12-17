# GoMission — plateforme d'ordres de mission et de réunions

Application PHP / MySQL (français), prévue pour **XAMPP en local**. La base livrée est **réelle** : 22 comptes nommés, 6 services, 6 groupes de travail, **aucune donnée de démonstration**.

## Installation sous XAMPP (Windows)
1. Décompressez le ZIP dans `C:\xampp\htdocs\` pour obtenir `C:\xampp\htdocs\gomission\`.
2. Démarrez **Apache** et **MySQL** dans le panneau XAMPP.
3. `http://localhost/phpmyadmin` → **Importer** → `gomission/App/SQL/install_complet.sql` → **Exécuter**. *(Ce script supprime puis recrée la base `gomission`.)*
4. *(Si MySQL a un mot de passe, ou pour activer l'envoi d'e-mails)* copiez `App/PHP/config.local.example.php` en `App/PHP/config.local.php` et renseignez-le.
5. Ouvrez `http://localhost/gomission/`.

### Première connexion
Chaque compte reçoit un **mot de passe temporaire** (fichier `mots_de_passe_initiaux.csv` remis séparément, à distribuer puis **supprimer**). À la première connexion, l'application impose de choisir un mot de passe personnel (12 caractères minimum, voir `docs/MATRICE-DROITS.md`).

## Organisation (structure proposée)
| Service | Responsable | Membres |
|---|---|---|
| DG — Direction Générale | Imane SAAD (directeur) | + Mayas RAMDANI (sous-directeur) |
| DSI — Systèmes d'Information | Samy KACIMI | Zineddine SOUTTOU (administrateur), Rayan HAMEG, Aghiles SIDI AHMED |
| DRH — Ressources Humaines | Amina ABERDACHE | Anella BOUAZZA, Zahia HOCINE, Kelthoum OUCHERIF |
| DFC — Finances et Comptabilité | Wissem CHERFI | Nesrine CHERIF, Sara KRIM, Louiza MAMERI |
| DLM — Logistique et Moyens Généraux | Massilva KADI | Cylia LACENE, Radia SAAD, Yasmine TIZA |
| DCOM — Communication | Lycia BEGGAZI | Tassadit LOUNIS, Nour el houda MOULOUDJI, Narimane YANINA |

Les fonctions affichées sont neutres et modifiables dans *Utilisateurs*. Adresses : 4 réelles `@fgei.ummto.dz` (Imane, Mayas, Zineddine, Anella), les 18 autres `prenom.nom@entreprise.com`.
Les 6 groupes de travail sont listés dans *Groupes*. Pour changer cette structure : modifier `tools/*.csv` puis `php tools/provision.php <dossier-secret>` (régénère le SQL **et tous les mots de passe**).

## E-mails (mot de passe oublié)
Sans configuration, les messages sont écrits dans `App/Storage/mails/*.eml` (test local sans serveur). Pour un envoi réel, renseignez `smtp_host`, `smtp_port`, `smtp_secure` (`tls` 587 / `ssl` 465), `smtp_user`, `smtp_pass`, `mail_from` et `base_url` dans `config.local.php`. Avec Gmail ou une boîte institutionnelle, utilisez un **mot de passe d'application**.

## Tests QA
`php tests/run.php` (voir `tests/README.md`) : base de test isolée `gomission_test`, **865 cas**, rapport HTML/CSV dans `tests/rapport/`. La base de production n'est jamais touchée.

## Utilisateurs simultanés
Aucune limite applicative : sessions indépendantes, création d'OM atomique (numérotation sans collision), jetons à usage unique atomiques. Vérifié à 200 sessions simultanées. En pratique la limite est celle du matériel (Apache/MySQL sous XAMPP : voir `MaxRequestWorkers` et `max_connections` pour de très fortes charges).

## Dépannage
- **« Not Found » après connexion** : le dossier doit s'appeler exactement `htdocs\gomission` (pas `htdocs\gomission\gomission`) ; adresse `http://localhost/gomission/`.
- **« Base de données indisponible »** : démarrez MySQL, vérifiez `config.local.php`, réimportez `install_complet.sql`.
- **Envoi d'un justificatif refusé** : `post_max_size` et `upload_max_filesize` de `php.ini` doivent être ≥ 10M (XAMPP : 40M par défaut).
- Les erreurs PHP sont écrites dans `C:\xampp\apache\logs\error.log`, jamais dans les pages.
- `.htaccess` (blocage de `App/SQL`, `Storage`, `tools`, `tests`, bibliothèques PHP) exige `AllowOverride All` et `mod_rewrite` (actifs par défaut dans XAMPP).
- Avant mise en production hors XAMPP : changer `sign_secret`, mettre `debug` à `false`, servir en HTTPS.
