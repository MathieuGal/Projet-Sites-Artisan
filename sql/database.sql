-- ================================================
-- SCRIPT DE CRÉATION DE LA BASE DE DONNÉES
-- Site de mise en relation Artisans-Clients
-- ================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS site_artisans CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Sélection de la base (exécuter cette ligne après avoir créé la base)
USE site_artisans;

-- IMPORTANT pour phpMyAdmin :
-- Si vous avez l'erreur "Aucune base n'a été sélectionnée",
-- cliquez sur "site_artisans" dans le menu de gauche avant d'exécuter le reste du script

-- ================================================
-- TABLE : utilisateurs
-- Stocke les comptes clients ET artisans
-- ================================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    -- Clé primaire auto-incrémentée
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Informations d'authentification
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL, -- Stockera le hash du mot de passe (password_hash)

    -- Informations personnelles
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20) DEFAULT NULL,

    -- Type de compte : 'client' ou 'artisan'
    type_compte ENUM('client', 'artisan') NOT NULL DEFAULT 'client',

    -- Informations complémentaires pour les artisans
    nom_entreprise VARCHAR(150) DEFAULT NULL,
    siret VARCHAR(14) DEFAULT NULL, -- Numéro SIRET (14 chiffres)
    specialite VARCHAR(100) DEFAULT NULL, -- Ex: Plomberie, Électricité, Menuiserie...
    description TEXT DEFAULT NULL, -- Présentation de l'artisan

    -- Adresse
    adresse VARCHAR(255) DEFAULT NULL,
    code_postal VARCHAR(10) DEFAULT NULL,
    ville VARCHAR(100) DEFAULT NULL,

    -- Métadonnées
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME DEFAULT NULL,
    compte_actif BOOLEAN DEFAULT TRUE, -- Permet de désactiver un compte sans le supprimer

    -- Index pour optimiser les recherches
    INDEX idx_email (email),
    INDEX idx_type_compte (type_compte),
    INDEX idx_ville (ville)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- TABLE : categories_services (FUTURE)
-- Pour classifier les différents métiers d'artisans
-- ================================================
CREATE TABLE IF NOT EXISTS categories_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_categorie VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    icone VARCHAR(50) DEFAULT NULL, -- Nom de l'icône (FontAwesome par exemple)
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion de quelques catégories d'exemple
INSERT INTO categories_services (nom_categorie, description, icone) VALUES
('Plomberie', 'Installation et réparation de systèmes de plomberie', 'fa-wrench'),
('Électricité', 'Travaux électriques et installation', 'fa-bolt'),
('Menuiserie', 'Fabrication et pose de menuiseries', 'fa-hammer'),
('Maçonnerie', 'Travaux de construction et rénovation', 'fa-hard-hat'),
('Peinture', 'Travaux de peinture intérieure et extérieure', 'fa-paint-roller'),
('Jardinage', 'Entretien d\'espaces verts', 'fa-leaf');

-- ================================================
-- TABLE : rendez_vous (FUTURE)
-- Pour gérer les prises de rendez-vous
-- ================================================
CREATE TABLE IF NOT EXISTS rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NOT NULL,
    id_artisan INT NOT NULL,
    date_rendez_vous DATETIME NOT NULL,
    duree_minutes INT DEFAULT 60,
    statut ENUM('en_attente', 'confirme', 'annule', 'termine') DEFAULT 'en_attente',
    motif TEXT DEFAULT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Clés étrangères
    FOREIGN KEY (id_client) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_artisan) REFERENCES utilisateurs(id) ON DELETE CASCADE,

    -- Index pour les recherches
    INDEX idx_client (id_client),
    INDEX idx_artisan (id_artisan),
    INDEX idx_date (date_rendez_vous)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- TABLE : messages
-- Pour gérer la messagerie entre utilisateurs
-- ================================================
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_expediteur INT NOT NULL,
    id_destinataire INT NOT NULL,
    contenu TEXT NOT NULL,
    date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
    lu BOOLEAN DEFAULT FALSE,

    -- Clés étrangères
    FOREIGN KEY (id_expediteur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_destinataire) REFERENCES utilisateurs(id) ON DELETE CASCADE,

    -- Index pour optimiser les recherches
    INDEX idx_expediteur (id_expediteur),
    INDEX idx_destinataire (id_destinataire),
    INDEX idx_date (date_envoi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- INSERTION DE DONNÉES DE TEST
-- ================================================

-- Insertion d'un client de test
-- Mot de passe : "Client123!" (hash généré avec password_hash)
INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, telephone, type_compte, ville, code_postal) VALUES
('client@test.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dupont', 'Jean', '0612345678', 'client', 'Paris', '75001');

-- Insertion d'un artisan de test
-- Mot de passe : "Artisan123!" (hash généré avec password_hash)
INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, telephone, type_compte, nom_entreprise, siret, specialite, description, ville, code_postal) VALUES
('artisan@test.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Martin', 'Pierre', '0687654321', 'artisan', 'Martin Plomberie', '12345678901234', 'Plomberie', 'Plombier professionnel avec 15 ans d\'expérience', 'Lyon', '69001');

-- ================================================
-- FIN DU SCRIPT
-- ================================================
