# ArtisanConnect - Site de mise en relation Artisans-Clients

Projet réalisé dans le cadre du **BTS SIO** - Site web développé en **PHP natif**.

## Description du projet

ArtisanConnect est une plateforme web permettant de mettre en relation des artisans et des clients, sur le modèle de Doctolib.

### Fonctionnalités implémentées :
- Système d'inscription (Client / Artisan)
- Système de connexion sécurisé
- Dashboard personnalisé selon le type d'utilisateur
- Gestion de session
- Protection contre les failles XSS et CSRF
- Hashage sécurisé des mots de passe (bcrypt)
- Recherche et listing des artisans (filtres spécialité, ville)
- Profil détaillé des artisans
- Système de prise de rendez-vous
- Gestion des rendez-vous (accepter, refuser, marquer terminé)
- Messagerie interne style SMS (polling temps réel)
- **Modification du profil** (informations personnelles + changement de mot de passe)
- **Système d'avis et notation** (étoiles 1-5, commentaires, réservé aux clients ayant eu un RDV terminé)
- **Espace administrateur** (tableau de bord stats, gestion des comptes)

### Fonctionnalités à venir :
- Upload de photos de profil
- Galerie de réalisations pour les artisans
- Notifications par email

---

## Installation du projet

### Prérequis
- **XAMPP**, **WAMP** ou **MAMP** installé sur votre machine
- PHP 7.4 ou supérieur
- MySQL / MariaDB

### Étapes d'installation

#### 1. Cloner ou télécharger le projet
Placez le dossier `Projet-Sites-Artisan` dans le répertoire `htdocs` (XAMPP) ou `www` (WAMP).

#### 2. Créer la base de données
1. Lancez **XAMPP** / **WAMP** et démarrez Apache + MySQL
2. Ouvrez **phpMyAdmin** : [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
3. Cliquez sur **"Importer"** et sélectionnez `sql/database.sql`, puis **"Exécuter"**
4. Cliquez à nouveau sur **"Importer"** et sélectionnez `sql/ajouts.sql`, puis **"Exécuter"**

**OU** en ligne de commande :
```bash
mysql -u root -p < sql/database.sql
mysql -u root -p < sql/ajouts.sql
```

#### 3. Configurer la connexion à la base de données
Copiez le fichier exemple et modifiez-le selon votre environnement :
```bash
cp config/database.example.php config/database.php
```

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'site_artisans');
define('DB_USER', 'root');
define('DB_PASS', '');  // Mot de passe MySQL (vide par défaut avec XAMPP)
```

#### 4. Accéder au site
Ouvrez votre navigateur et rendez-vous sur :
```
http://localhost/Projet-Sites-Artisan/
```

---

## Comptes de test

| Type          | Email                          | Mot de passe  |
|---------------|--------------------------------|---------------|
| **Client**    | client@test.fr                 | Client123!    |
| **Artisan**   | artisan@test.fr                | Artisan123!   |
| **Admin**     | admin@artisanconnect.fr        | Admin123!     |

> Le compte admin redirige automatiquement vers l'espace d'administration après connexion.

---

## Structure du projet

```
Projet-Sites-Artisan/
├── config/
│   ├── database.php              # Configuration BDD + fonctions utilitaires
│   └── database.example.php     # Fichier de configuration exemple
├── assets/
│   ├── css/style.css             # Feuille de style principale
│   └── js/script.js             # Scripts JavaScript
├── api/
│   ├── gerer-rdv.php            # API gestion des rendez-vous
│   ├── messages.php             # API messagerie
│   ├── avis.php                 # API avis et notation
│   └── admin.php                # API administration
├── admin/
│   ├── index.php                # Tableau de bord administrateur
│   └── utilisateurs.php         # Gestion des utilisateurs
├── sql/
│   ├── database.sql             # Script de création complet (BDD + données de test)
│   ├── ajouts.sql               # Script d'ajout (avis, is_admin, photo_profil)
│   └── tables_only.sql          # Script de création des tables uniquement
├── index.php                    # Page d'accueil
├── inscription.php              # Formulaire d'inscription
├── connexion.php                # Formulaire de connexion
├── deconnexion.php              # Script de déconnexion
├── dashboard.php                # Tableau de bord utilisateur
├── profil-modifier.php          # Modification du profil
├── artisans.php                 # Liste et recherche des artisans
├── profil-artisan.php           # Profil détaillé + avis
├── prendre-rdv.php              # Prise de rendez-vous
├── mes-rendez-vous.php          # Consultation et gestion des RDV
├── messagerie.php               # Liste des conversations
├── conversation.php             # Fil de discussion (style SMS)
└── README.md                    # Documentation du projet
```

---

## Sécurité

Ce projet respecte les bonnes pratiques de sécurité :

- **Requêtes préparées avec PDO** : Protection contre les injections SQL
- **Hashage des mots de passe** : Utilisation de `password_hash()` (bcrypt)
- **Protection XSS** : Utilisation de `htmlspecialchars()` pour l'affichage
- **Protection CSRF** : Jetons CSRF sur tous les formulaires et appels AJAX
- **Validation des données** : Côté serveur (PHP) et client (HTML5)
- **Gestion de session sécurisée** : Régénération de l'ID de session après connexion
- **Contrôle d'accès** : Vérification du rôle (client/artisan/admin) sur chaque page protégée

---

## Points à présenter au jury

### 1. Architecture MVC simplifiée
- Séparation configuration / vues / API
- Endpoints AJAX (`api/`) pour les actions dynamiques
- Réutilisabilité des fonctions utilitaires (`config/database.php`)

### 2. Sécurité
- Expliquer **PDO** vs mysqli et les requêtes préparées
- Démontrer la protection contre les **injections SQL**
- Expliquer le **hashage des mots de passe** (bcrypt)
- Présenter la protection **XSS** (`securiser()`) et **CSRF** (tokens)
- Contrôle d'accès par rôle (client, artisan, admin)

### 3. Base de données
- Schéma de BDD bien structuré avec relations (clés étrangères)
- Utilisation de l'ENUM pour les types de compte
- Table `avis` avec contrainte UNIQUE (un avis par client/artisan)
- Colonne `is_admin` pour l'espace administrateur

### 4. Fonctionnalités métier
- Système de rendez-vous complet (demande → acceptation → fin)
- Messagerie temps réel par polling (toutes les 3 secondes)
- Notation réservée aux clients ayant réellement eu un RDV terminé
- Espace admin avec gestion des comptes (activation/désactivation)

### 5. Ergonomie
- Design responsive (mobile-first)
- Interface messagerie style SMS
- Mise à jour dynamique sans rechargement (fetch API)
- Messages d'erreur clairs et validation côté client

---

## TODO / Évolutions futures

- [ ] Upload de photos de profil
- [ ] Galerie de réalisations pour les artisans
- [ ] Notifications par email (PHPMailer)
- [ ] Statistiques graphiques dans l'espace admin
- [ ] Calendrier / agenda pour les artisans

---

## Auteur

**Mathieu** - Projet BTS SIO

---

## Licence

Ce projet est réalisé à des fins pédagogiques dans le cadre du BTS SIO.
