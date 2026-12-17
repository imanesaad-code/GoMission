-- =====================================================================
-- GoMission — SCHÉMA de la base de données (structure uniquement, sans données)
-- Moteur : MySQL 8 / MariaDB 10.4+ (XAMPP) — jeu de caractères utf8mb4
-- Ce script est utilisé par install_complet.sql ; il ne supprime rien.
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS gomission CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gomission;


CREATE TABLE IF NOT EXISTS services (
  code           VARCHAR(20)  PRIMARY KEY,
  nom            VARCHAR(120) NOT NULL,
  description    TEXT NULL,
  responsable_id INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prenom        VARCHAR(80)  NOT NULL,
  nom           VARCHAR(80)  NOT NULL DEFAULT '',
  email         VARCHAR(190) NOT NULL UNIQUE,
  mot_de_passe  VARCHAR(255) NOT NULL,
  role          ENUM('admin','directeur','sousdirecteur','employe') NOT NULL DEFAULT 'employe',
  service_code  VARCHAR(20)  NULL,
  fonction      VARCHAR(120) NOT NULL DEFAULT '',
  statut        ENUM('Actif','Suspendu') NOT NULL DEFAULT 'Actif',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMP NULL,
  doit_changer_mdp TINYINT(1) NOT NULL DEFAULT 1,
  mdp_change_le DATETIME NULL,
  CONSTRAINT fk_users_service FOREIGN KEY (service_code) REFERENCES services(code)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS groupes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom          VARCHAR(120) NOT NULL,
  description  TEXT NULL,
  service_code VARCHAR(20) NOT NULL,
  UNIQUE KEY uq_groupes_nom (nom),
  FOREIGN KEY (service_code) REFERENCES services(code) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS groupe_membres (
  groupe_id INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  PRIMARY KEY (groupe_id, user_id),
  FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS missions (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero            VARCHAR(20)  NOT NULL UNIQUE,
  employe_id        INT UNSIGNED NOT NULL,
  created_by        INT UNSIGNED NOT NULL,
  fonction          VARCHAR(120) NOT NULL DEFAULT '',
  pc_num            VARCHAR(60)  NOT NULL DEFAULT '',
  pc_date           DATE NULL,
  pc_delivre        VARCHAR(120) NOT NULL DEFAULT '',
  destination       VARCHAR(190) NOT NULL,
  motif             TEXT NOT NULL,
  depart_date       DATE NOT NULL,
  depart_heure      TIME NOT NULL DEFAULT '08:00:00',
  retour_date       DATE NOT NULL,
  retour_heure      TIME NOT NULL DEFAULT '17:00:00',
  transport_public  TINYINT(1) NOT NULL DEFAULT 0,
  transport_mission TINYINT(1) NOT NULL DEFAULT 0,
  mission_marque    VARCHAR(60) NOT NULL DEFAULT '',
  mission_matricule VARCHAR(40) NOT NULL DEFAULT '',
  transport_perso   TINYINT(1) NOT NULL DEFAULT 0,
  perso_marque      VARCHAR(60) NOT NULL DEFAULT '',
  perso_matricule   VARCHAR(40) NOT NULL DEFAULT '',
  cout              DECIMAL(12,2) NOT NULL DEFAULT 0,
  remarques         TEXT NULL,
  statut            ENUM('non_traite','signe','rejete','annule') NOT NULL DEFAULT 'non_traite',
  motif_rejet       TEXT NULL,
  signe_par         INT UNSIGNED NULL,
  signe_le          DATETIME NULL,
  signature_code    VARCHAR(40) NULL,
  cloturee          TINYINT(1) NOT NULL DEFAULT 0,
  cloture_le        DATETIME NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_missions_cout CHECK (cout >= 0),
  CONSTRAINT chk_missions_dates CHECK (retour_date >= depart_date),
  INDEX idx_missions_employe (employe_id, depart_date),
  INDEX idx_missions_statut (statut),
  FOREIGN KEY (employe_id) REFERENCES users(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  FOREIGN KEY (signe_par)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS justificatifs (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mission_id    INT UNSIGNED NOT NULL,
  nom_original  VARCHAR(255) NOT NULL,
  chemin        VARCHAR(255) NOT NULL,
  taille        INT UNSIGNED NOT NULL,
  mime          VARCHAR(100) NOT NULL,
  uploaded_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mission_historiques (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mission_id     INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  ancien_statut  VARCHAR(30)  NULL,
  nouveau_statut VARCHAR(30)  NOT NULL,
  action         VARCHAR(80)  NOT NULL,
  commentaire    TEXT         NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mh_mission (mission_id, created_at),
  FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reunions (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre           VARCHAR(190) NOT NULL,
  service_code    VARCHAR(20) NOT NULL,
  groupe_id       INT UNSIGNED NULL,
  organisateur_id INT UNSIGNED NOT NULL,
  date_reunion    DATE NOT NULL,
  heure           TIME NOT NULL,
  duree_min       SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  type            ENUM('sur_site','en_ligne') NOT NULL DEFAULT 'sur_site',
  lieu            VARCHAR(190) NOT NULL DEFAULT '',
  lien            VARCHAR(500) NOT NULL DEFAULT '',
  pv              MEDIUMTEXT NULL,
  annule          TINYINT(1) NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_reunions_duree CHECK (duree_min BETWEEN 15 AND 480),
  INDEX idx_reunions_date (date_reunion, heure),
  FOREIGN KEY (service_code)    REFERENCES services(code) ON UPDATE CASCADE,
  FOREIGN KEY (groupe_id)       REFERENCES groupes(id) ON DELETE SET NULL,
  FOREIGN KEY (organisateur_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reunion_participants (
  reunion_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  PRIMARY KEY (reunion_id, user_id),
  FOREIGN KEY (reunion_id) REFERENCES reunions(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reunion_externes (
  reunion_id INT UNSIGNED NOT NULL,
  email      VARCHAR(190) NOT NULL,
  PRIMARY KEY (reunion_id, email),
  FOREIGN KEY (reunion_id) REFERENCES reunions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reunion_presences (
  reunion_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  mode       ENUM('emargement','connexion en ligne') NOT NULL,
  at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reunion_id, user_id),
  FOREIGN KEY (reunion_id) REFERENCES reunions(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  texte      VARCHAR(500) NOT NULL,
  lien       VARCHAR(190) NOT NULL DEFAULT '',
  lu         TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_id, lu),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parametres (
  cle    VARCHAR(60) PRIMARY KEY,
  valeur MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_la (email, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(80)  NOT NULL,
  entite     VARCHAR(50)  NOT NULL,
  entite_id  VARCHAR(40)  NULL,
  details    TEXT         NULL,
  ip         VARCHAR(45)  NOT NULL DEFAULT '',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_date (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL UNIQUE,
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_history (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  hash       VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ph_user (user_id, id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compteurs atomiques (numérotation des ordres de mission : une ligne par année, ex. « om-2026 »).
CREATE TABLE IF NOT EXISTS sequences (
  nom    VARCHAR(30) PRIMARY KEY,
  valeur INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Le responsable d'un service est un utilisateur (clé étrangère ajoutée après la création de `users`).
ALTER TABLE services
  ADD CONSTRAINT fk_services_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL;
