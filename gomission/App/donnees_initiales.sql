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
