-- ================================================
-- SCRIPT D'AJOUT DES NOUVELLES FONCTIONNALITÉS
-- À exécuter après database.sql
-- ================================================

USE site_artisans;

-- ================================================
-- TABLE : avis
-- Système de notation des artisans par les clients
-- ================================================
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NOT NULL,
    id_artisan INT NOT NULL,
    note TINYINT NOT NULL,                -- Note de 1 à 5
    commentaire TEXT DEFAULT NULL,
    date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Un client ne peut laisser qu'un seul avis par artisan
    UNIQUE KEY unique_avis (id_client, id_artisan),

    -- Clés étrangères
    FOREIGN KEY (id_client) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_artisan) REFERENCES utilisateurs(id) ON DELETE CASCADE,

    -- Index pour les recherches
    INDEX idx_artisan (id_artisan),
    INDEX idx_note (note),

    -- Contrainte sur la note
    CONSTRAINT chk_note CHECK (note >= 1 AND note <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- COLONNE : is_admin dans utilisateurs
-- Permet de distinguer les administrateurs
-- ================================================
ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS is_admin BOOLEAN DEFAULT FALSE AFTER compte_actif;

-- ================================================
-- COLONNE : photo_profil dans utilisateurs
-- Chemin vers la photo de profil (fonctionnalité future)
-- ================================================
ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS photo_profil VARCHAR(255) DEFAULT NULL AFTER is_admin;

-- ================================================
-- CRÉATION D'UN COMPTE ADMINISTRATEUR DE TEST
-- Mot de passe : Admin123! (même hash que les autres comptes de test)
-- ================================================
INSERT IGNORE INTO utilisateurs
    (email, mot_de_passe, nom, prenom, type_compte, is_admin)
VALUES
    ('admin@artisanconnect.fr',
     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
     'Admin', 'Super', 'client', TRUE);

-- ================================================
-- FIN DU SCRIPT
-- ================================================
