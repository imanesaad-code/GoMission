-- =====================================================================
-- GoMission — INSTALLATION COMPLÈTE (première installation)
-- ATTENTION : ce script SUPPRIME la base `gomission` existante puis la recrée vide,
-- avec uniquement les services, les comptes réels et les groupes de travail.
-- =====================================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS gomission;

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

-- GoMission — DONNÉES INITIALES (générées par tools/provision.php le 2026-11-29 16:01)
-- Base vide au départ : uniquement l'organisation, les comptes réels et les groupes. Aucun compte de démonstration.
SET NAMES utf8mb4;
USE gomission;

-- Services
INSERT INTO services (code, nom, description) VALUES ('DG', 'Direction Générale', 'Direction de l''organisme, signature des ordres de mission, pilotage global');
INSERT INTO services (code, nom, description) VALUES ('DSI', 'Direction des Systèmes d''Information', 'Infrastructure, réseaux, applications et administration de la plateforme GoMission');
INSERT INTO services (code, nom, description) VALUES ('DRH', 'Direction des Ressources Humaines', 'Gestion du personnel, paie, formation et dossiers administratifs');
INSERT INTO services (code, nom, description) VALUES ('DFC', 'Direction des Finances et de la Comptabilité', 'Budget, comptabilité, facturation et suivi des coûts de mission');
INSERT INTO services (code, nom, description) VALUES ('DLM', 'Direction de la Logistique et des Moyens Généraux', 'Parc automobile, stocks, achats et moyens généraux');
INSERT INTO services (code, nom, description) VALUES ('DCOM', 'Direction de la Communication', 'Communication interne et externe, relations publiques, événements');

-- Utilisateurs (mot_de_passe = bcrypt coût 12 ; changement obligatoire à la première connexion)
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Imane', 'Saad', 'imane.saad@fgei.ummto.dz', '$2y$12$RsXb4tkmueJ.vIpQlPwBKOE96j4HZGvs0eIR7aoSOCJnGOGpVtwo.', 'directeur', 'DG', 'Directrice Générale', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Mayas', 'Ramdani', 'mayas.ramdani@fgei.ummto.dz', '$2y$12$gboqJxl83Ca8t999jpn.Rux59OE2mxUon3S4hkXMCH5ao.zMfh10e', 'sousdirecteur', 'DG', 'Sous-Directeur', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Zineddine', 'Souttou', 'zineddine.souttou@fgei.ummto.dz', '$2y$12$z9T3ZWcKajeKalWRG9Mwv.W1CWEizXbegLJUeo6TkDLN1n2RYtP6i', 'admin', 'DSI', 'Administrateur système et base de données', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Anella', 'Bouazza', 'anella.bouazza@fgei.ummto.dz', '$2y$12$8FgFqjWW0k3Lx6X8zdebEuxXrnsQ5MJgp32azUmY8A/ip2OxvxCXK', 'employe', 'DRH', 'Gestionnaire des ressources humaines', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Samy', 'Kacimi', 'samy.kacimi@entreprise.com', '$2y$12$w9on568uy/MOqo4bC3GUTuYNha/XWHrDAcZs2c7vj61EYZxO97ipG', 'employe', 'DSI', 'Chef du service informatique', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Rayan', 'Hameg', 'rayan.hameg@entreprise.com', '$2y$12$a1Yt2XPIZoI992w4UOfhMesphkAgAAfTFx.OWKdLf92qjEmdCi/oy', 'employe', 'DSI', 'Ingénieur réseaux', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Aghiles', 'Sidi Ahmed', 'aghiles.sidiahmed@entreprise.com', '$2y$12$eDY0WpbmesQh.D7Vxm9PaelbTpjzk2.Spq9Q8COgxpar4.h000mC2', 'employe', 'DSI', 'Développeur applications', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Amina', 'Aberdache', 'amina.aberdache@entreprise.com', '$2y$12$HQyz6pvFbLYQWNZxs8Zhs.gyQJ3H8Ni2P7tsNL6BMqGLaVgfhzQxK', 'employe', 'DRH', 'Chef du service des ressources humaines', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Zahia', 'Hocine', 'zahia.hocine@entreprise.com', '$2y$12$13LX8pjGczl8KZZ0uQjVCeTLNz5yfdhrR/gWoSxWcWwGIvhbIFFaa', 'employe', 'DRH', 'Chargé de la paie', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Kelthoum', 'Oucherif', 'kelthoum.oucherif@entreprise.com', '$2y$12$uDPx3rvgLmzfFdo8PTcfA.n8UOyezQXB2uAYP5Sa9qrA9xh2umB5O', 'employe', 'DRH', 'Chargé de la formation', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Wissem', 'Cherfi', 'wissem.cherfi@entreprise.com', '$2y$12$u9BTY..1k8PZ3.uT3942Fum20l0Vxq3DcnAamuY9dUnBFWd7/lzxS', 'employe', 'DFC', 'Chef du service finances et comptabilité', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Nesrine', 'Cherif', 'nesrine.cherif@entreprise.com', '$2y$12$DcWWDhMzfF/lxCfcU.dl2uwnLPFP9LTy7ImnGAop79FD8WXHX8II.', 'employe', 'DFC', 'Comptable', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Sara', 'Krim', 'sara.krim@entreprise.com', '$2y$12$KvbeH1LWzWkkYy0lE3S9HOo8L/AG.KNjHo5g4Fx3g617/WQl9DkBi', 'employe', 'DFC', 'Chargé du budget', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Louiza', 'Mameri', 'louiza.mameri@entreprise.com', '$2y$12$sIkOMlfsVnWVK7VYvr6XaedziXW/60WhDHGzkv3AdAW9HifsGDry.', 'employe', 'DFC', 'Chargé de la facturation', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Massilva', 'Kadi', 'massilva.kadi@entreprise.com', '$2y$12$DPI1ryJL.byal1gs99M2DuIaG6agA53I7vuI5liaToq9F6DqszIbS', 'employe', 'DLM', 'Chef du service logistique et moyens généraux', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Cylia', 'Lacene', 'cylia.lacene@entreprise.com', '$2y$12$uSYb48/.YuUlITziXNJtrOFUP0kXRCjeRLnXTZFZXkfjL04VAvEVa', 'employe', 'DLM', 'Gestionnaire du parc automobile', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Radia', 'Saad', 'radia.saad@entreprise.com', '$2y$12$GJnWWBFsAOpTHvf4liyrqeFY03d/Ge/nleOBZecJO5CfLrNLmPbOu', 'employe', 'DLM', 'Gestionnaire des stocks', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Yasmine', 'Tiza', 'yasmine.tiza@entreprise.com', '$2y$12$ry15Tejc7ky5FuQQGPWQn.21BrVOgq3CG6IZCIG4knfZQCzWlWgJi', 'employe', 'DLM', 'Chargé des achats', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Lycia', 'Beggazi', 'lycia.beggazi@entreprise.com', '$2y$12$S8X3CYgYBPm3tbhyW8GT6uKnALv1q9ybs6iSGcfMgItfpOVA3ORuW', 'employe', 'DCOM', 'Chef du service communication', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Tassadit', 'Lounis', 'tassadit.lounis@entreprise.com', '$2y$12$WYfodDTJIAXalwXbP./3petUkZdp/Au7uAuec9VYuF.Lj5MFO8OHG', 'employe', 'DCOM', 'Chargé de communication digitale', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Nour el houda', 'Mouloudji', 'nourelhouda.mouloudji@entreprise.com', '$2y$12$PVZl5mHIwHs5jzkNRR09SOnwDwN.1zKK8KgNQb81kTcb7N3hGanLG', 'employe', 'DCOM', 'Chargé des relations publiques', 'Actif', 1, NOW());
INSERT INTO users (prenom, nom, email, mot_de_passe, role, service_code, fonction, statut, doit_changer_mdp, mdp_change_le) VALUES ('Narimane', 'Yanina', 'narimane.yanina@entreprise.com', '$2y$12$R8XAt/Obaezs0vKNm2lztusNxaEUYEqPJ42LWMsGKvxNJOgyOtK/O', 'employe', 'DCOM', 'Graphiste', 'Actif', 1, NOW());

-- Responsables de service
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'imane.saad@fgei.ummto.dz') WHERE code = 'DG';
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'samy.kacimi@entreprise.com') WHERE code = 'DSI';
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'amina.aberdache@entreprise.com') WHERE code = 'DRH';
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'wissem.cherfi@entreprise.com') WHERE code = 'DFC';
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'massilva.kadi@entreprise.com') WHERE code = 'DLM';
UPDATE services SET responsable_id = (SELECT id FROM users WHERE email = 'lycia.beggazi@entreprise.com') WHERE code = 'DCOM';

-- Groupes de travail
INSERT INTO groupes (nom, description, service_code) VALUES ('Comité de Direction', 'Instance de pilotage : Direction et chefs de service', 'DG');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'imane.saad@fgei.ummto.dz'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'mayas.ramdani@fgei.ummto.dz'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'zineddine.souttou@fgei.ummto.dz'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'samy.kacimi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'amina.aberdache@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'wissem.cherfi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'massilva.kadi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité de Direction'), (SELECT id FROM users WHERE email = 'lycia.beggazi@entreprise.com'));
INSERT INTO groupes (nom, description, service_code) VALUES ('Cellule Transformation Numérique', 'Projets numériques et déploiement de GoMission', 'DSI');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Transformation Numérique'), (SELECT id FROM users WHERE email = 'zineddine.souttou@fgei.ummto.dz'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Transformation Numérique'), (SELECT id FROM users WHERE email = 'samy.kacimi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Transformation Numérique'), (SELECT id FROM users WHERE email = 'rayan.hameg@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Transformation Numérique'), (SELECT id FROM users WHERE email = 'aghiles.sidiahmed@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Transformation Numérique'), (SELECT id FROM users WHERE email = 'narimane.yanina@entreprise.com'));
INSERT INTO groupes (nom, description, service_code) VALUES ('Comité RH et Formation', 'Recrutement, plan de formation et suivi du personnel', 'DRH');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité RH et Formation'), (SELECT id FROM users WHERE email = 'amina.aberdache@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité RH et Formation'), (SELECT id FROM users WHERE email = 'anella.bouazza@fgei.ummto.dz'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité RH et Formation'), (SELECT id FROM users WHERE email = 'zahia.hocine@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité RH et Formation'), (SELECT id FROM users WHERE email = 'kelthoum.oucherif@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Comité RH et Formation'), (SELECT id FROM users WHERE email = 'radia.saad@entreprise.com'));
INSERT INTO groupes (nom, description, service_code) VALUES ('Commission Budget et Achats', 'Arbitrage budgétaire et suivi des achats', 'DFC');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'wissem.cherfi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'nesrine.cherif@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'sara.krim@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'louiza.mameri@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'massilva.kadi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Commission Budget et Achats'), (SELECT id FROM users WHERE email = 'yasmine.tiza@entreprise.com'));
INSERT INTO groupes (nom, description, service_code) VALUES ('Cellule Logistique et Missions', 'Organisation logistique des missions et du parc automobile', 'DLM');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Logistique et Missions'), (SELECT id FROM users WHERE email = 'massilva.kadi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Logistique et Missions'), (SELECT id FROM users WHERE email = 'cylia.lacene@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Logistique et Missions'), (SELECT id FROM users WHERE email = 'radia.saad@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Logistique et Missions'), (SELECT id FROM users WHERE email = 'yasmine.tiza@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Logistique et Missions'), (SELECT id FROM users WHERE email = 'mayas.ramdani@fgei.ummto.dz'));
INSERT INTO groupes (nom, description, service_code) VALUES ('Cellule Communication et Événements', 'Communication institutionnelle et organisation d''événements', 'DCOM');
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Communication et Événements'), (SELECT id FROM users WHERE email = 'lycia.beggazi@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Communication et Événements'), (SELECT id FROM users WHERE email = 'tassadit.lounis@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Communication et Événements'), (SELECT id FROM users WHERE email = 'nourelhouda.mouloudji@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Communication et Événements'), (SELECT id FROM users WHERE email = 'narimane.yanina@entreprise.com'));
INSERT INTO groupe_membres (groupe_id, user_id) VALUES ((SELECT id FROM groupes WHERE nom = 'Cellule Communication et Événements'), (SELECT id FROM users WHERE email = 'cylia.lacene@entreprise.com'));
