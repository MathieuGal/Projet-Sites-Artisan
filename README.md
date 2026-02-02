# 🛠️ ArtisanConnect - Site de mise en relation Artisans-Clients

Projet réalisé dans le cadre du **BTS SIO** - Site web développé en **PHP natif**.

## 📋 Description du projet

ArtisanConnect est une plateforme web permettant de mettre en relation des artisans et des clients, sur le modèle de Doctolib.

### Fonctionnalités actuelles :
- ✅ Système d'inscription (Client / Artisan)
- ✅ Système de connexion sécurisé
- ✅ Dashboard personnalisé selon le type d'utilisateur
- ✅ Gestion de session
- ✅ Protection contre les failles XSS et CSRF
- ✅ Hashage sécurisé des mots de passe (bcrypt)

### Fonctionnalités à venir :
- 🔜 Recherche d'artisans par spécialité et localisation
- 🔜 Système de prise de rendez-vous
- 🔜 Système d'avis et de notation
- 🔜 Messagerie entre clients et artisans
- 🔜 Gestion de l'agenda pour les artisans

---

## 🚀 Installation du projet

### Prérequis
- **XAMPP**, **WAMP** ou **MAMP** installé sur votre machine
- PHP 7.4 ou supérieur
- MySQL / MariaDB

### Étapes d'installation

#### 1. Cloner ou télécharger le projet
Placez le dossier `Projet-Site-Artisan` dans le répertoire `htdocs` (XAMPP) ou `www` (WAMP).

#### 2. Créer la base de données
1. Lancez **XAMPP** / **WAMP** et démarrez Apache + MySQL
2. Ouvrez **phpMyAdmin** : [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
3. Cliquez sur **"Importer"**
4. Sélectionnez le fichier `sql/database.sql`
5. Cliquez sur **"Exécuter"**

**OU** en ligne de commande :
```bash
mysql -u root -p < sql/database.sql
```

#### 3. Configurer la connexion à la base de données
Ouvrez le fichier `config/database.php` et modifiez si nécessaire :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'site_artisans');
define('DB_USER', 'root');
define('DB_PASS', '');  // Mot de passe MySQL (vide par défaut avec XAMPP)
```

#### 4. Accéder au site
Ouvrez votre navigateur et rendez-vous sur :
```
http://localhost/Projet-Site-Artisan/
```

---

## 🔐 Comptes de test

Deux comptes ont été créés pour tester l'application :

| Type     | Email             | Mot de passe   |
|----------|-------------------|----------------|
| **Client**  | client@test.fr    | Client123!     |
| **Artisan** | artisan@test.fr   | Artisan123!    |

---

## 📁 Structure du projet

```
Projet-Site-Artisan/
├── config/
│   └── database.php          # Configuration BDD + fonctions utilitaires
├── assets/
│   ├── css/
│   │   └── style.css         # Feuille de style principale
│   └── js/
│       └── script.js         # Scripts JavaScript (à venir)
├── sql/
│   └── database.sql          # Script de création de la base de données
├── index.php                 # Page d'accueil
├── inscription.php           # Formulaire d'inscription
├── connexion.php             # Formulaire de connexion
├── deconnexion.php           # Script de déconnexion
├── dashboard.php             # Tableau de bord utilisateur
└── README.md                 # Documentation du projet
```

---

## 🛡️ Sécurité

Ce projet respecte les bonnes pratiques de sécurité :

- **Requêtes préparées avec PDO** : Protection contre les injections SQL
- **Hashage des mots de passe** : Utilisation de `password_hash()` (bcrypt)
- **Protection XSS** : Utilisation de `htmlspecialchars()` pour l'affichage
- **Protection CSRF** : Jetons CSRF sur tous les formulaires
- **Validation des données** : Côté serveur (PHP) et client (HTML5)
- **Gestion de session sécurisée** : Régénération de l'ID de session après connexion

---

## 🎓 Points à présenter au jury

### 1. Architecture MVC simplifiée
- Séparation configuration / vues
- Réutilisabilité du code

### 2. Sécurité
- Expliquer **PDO** vs mysqli
- Démontrer la protection contre les **injections SQL**
- Expliquer le **hashage des mots de passe** (bcrypt)
- Présenter la protection **XSS** et **CSRF**

### 3. Base de données
- Schéma de BDD bien structuré
- Relations entre tables (clés étrangères)
- Utilisation de l'ENUM pour les types de compte

### 4. Ergonomie
- Design responsive (mobile-first)
- Interface utilisateur intuitive
- Messages d'erreur clairs

---

## 📝 TODO / Évolutions futures

- [ ] Système de recherche d'artisans (filtres par spécialité, ville)
- [ ] Système de prise de rendez-vous
- [ ] Calendrier pour les artisans
- [ ] Système d'avis et notation
- [ ] Upload de photos de profil
- [ ] Galerie de réalisations pour les artisans
- [ ] Messagerie interne
- [ ] Notifications par email
- [ ] Espace administrateur
- [ ] Statistiques et graphiques

---

## 👨‍💻 Auteur

**Votre Nom** - Projet BTS SIO

---

## 📄 Licence

Ce projet est réalisé à des fins pédagogiques dans le cadre du BTS SIO.
