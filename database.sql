-- Base de données complète : gestion_ecole_app
-- Note : config/database.php crée aussi automatiquement la base et les tables dès la première ouverture !

CREATE DATABASE IF NOT EXISTS `gestion_ecole_app` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gestion_ecole_app`;

CREATE TABLE IF NOT EXISTS `utilisateurs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) NOT NULL DEFAULT 'admin',
    `provider` VARCHAR(30) NOT NULL DEFAULT 'local'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `filieres` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom_filiere` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `classes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom_classe` VARCHAR(100) NOT NULL,
    `niveau` VARCHAR(100) NOT NULL DEFAULT '',
    `filiere` VARCHAR(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `etudiants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `matricule` VARCHAR(60) NOT NULL,
    `nom` VARCHAR(140) NOT NULL,
    `filiere` VARCHAR(100) NOT NULL DEFAULT '',
    `telephone` VARCHAR(50) NULL,
    `adresse` VARCHAR(200) NULL,
    `tuteur` VARCHAR(140) NULL,
    `photo` VARCHAR(255) NULL,
    `type_inscription` VARCHAR(40) NOT NULL DEFAULT 'Nouvelle inscription',
    `classe_id` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `enseignants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(120) NOT NULL,
    `specialite` VARCHAR(120) NOT NULL,
    `charge_horaire` INT NOT NULL DEFAULT 18,
    `telephone` VARCHAR(40) NULL,
    `email` VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `matieres_catalogue` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `filiere` VARCHAR(100) NOT NULL DEFAULT '',
    `classe_nom` VARCHAR(100) NOT NULL DEFAULT '',
    `nom_matiere` VARCHAR(120) NOT NULL,
    `coefficient` DECIMAL(4,2) NOT NULL DEFAULT 1.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pointage` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` INT NOT NULL,
    `date_pointage` DATE NOT NULL,
    `statut` VARCHAR(40) NOT NULL,
    `remarque` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `comptabilite` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `type_operation` VARCHAR(40) NOT NULL,
    `libelle` VARCHAR(160) NOT NULL,
    `montant` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `date_operation` DATE NOT NULL,
    `etudiant_id` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `resultats_examens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` INT NOT NULL,
    `session_examen` VARCHAR(120) NOT NULL,
    `matiere` VARCHAR(120) NOT NULL,
    `note` DECIMAL(5,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `emplois_du_temps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `jour` VARCHAR(30) NOT NULL,
    `creneau` VARCHAR(60) NOT NULL,
    `classe_nom` VARCHAR(100) NOT NULL,
    `matiere` VARCHAR(120) NOT NULL,
    `enseignant_nom` VARCHAR(120) NOT NULL DEFAULT '',
    `salle` VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `communications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `canal` VARCHAR(60) NOT NULL,
    `destinataire` VARCHAR(140) NOT NULL,
    `objet` VARCHAR(200) NOT NULL,
    `date_envoi` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ressources_scolaires` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `categorie` VARCHAR(80) NOT NULL,
    `designation` VARCHAR(160) NOT NULL,
    `quantite` INT NOT NULL DEFAULT 1,
    `etat` VARCHAR(60) NOT NULL DEFAULT 'Disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
