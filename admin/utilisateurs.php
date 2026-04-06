<?php
/**
 * ================================================
 * ESPACE ADMINISTRATEUR - GESTION DES UTILISATEURS
 * ================================================
 */

require_once '../config/database.php';

verifierAdmin();

// Filtres
$filtre_type = isset($_GET['type']) ? $_GET['type'] : '';
$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';

// Construction de la requête
$sql = "SELECT id, prenom, nom, email, type_compte, specialite, ville, date_inscription, compte_actif, is_admin
        FROM utilisateurs
        WHERE is_admin = FALSE";
$params = [];

if (!empty($filtre_type)) {
    $sql .= " AND type_compte = :type";
    $params['type'] = $filtre_type;
}

if ($filtre_statut === 'actif') {
    $sql .= " AND compte_actif = TRUE";
} elseif ($filtre_statut === 'inactif') {
    $sql .= " AND compte_actif = FALSE";
}

if (!empty($recherche)) {
    $sql .= " AND (nom LIKE :recherche OR prenom LIKE :recherche OR email LIKE :recherche)";
    $params['recherche'] = '%' . $recherche . '%';
}

$sql .= " ORDER BY date_inscription DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
} catch (PDOException $e) {
    $utilisateurs = [];
}

$csrf_token = genererTokenCSRF();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs - Administration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-layout {
            display: flex;
            min-height: calc(100vh - 80px);
        }

        .admin-sidebar {
            width: 240px;
            background: #1a2332;
            color: white;
            padding: 1.5rem 0;
            flex-shrink: 0;
        }

        .admin-sidebar h2 {
            color: #FFC107;
            padding: 0 1.5rem 1rem;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            border-bottom: 1px solid #2d3a4a;
            margin-bottom: 1rem;
        }

        .admin-nav a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.5rem;
            color: #ccc;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .admin-nav a:hover,
        .admin-nav a.active {
            background: #2d3a4a;
            color: white;
            text-decoration: none;
        }

        .admin-nav a.active {
            border-left: 3px solid #FFC107;
        }

        .admin-content {
            flex: 1;
            padding: 2rem;
            background: #f5f6fa;
        }

        .admin-content h1 {
            color: #1a2332;
            margin-bottom: 2rem;
            font-size: 1.75rem;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .admin-table th {
            background: #1a2332;
            color: white;
            padding: 0.75rem 1rem;
            text-align: left;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .admin-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9rem;
        }

        .admin-table tr:last-child td {
            border-bottom: none;
        }

        .admin-table tr:hover td {
            background: #f8f9fa;
        }

        .card-admin {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .filters-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .filters-form .form-group {
            margin-bottom: 0;
            min-width: 150px;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            width: auto;
        }

        .compte-inactif td {
            opacity: 0.6;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="../index.php" class="logo">ArtisanConnect</a>
            <ul class="nav-links">
                <li><a href="../index.php">Site public</a></li>
                <li><a href="index.php">Admin</a></li>
                <li><a href="../deconnexion.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div id="notification" class="alert" style="display: none; position: fixed; top: 80px; right: 1rem; z-index: 9999; max-width: 350px;"></div>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2>Administration</h2>
            <nav class="admin-nav">
                <a href="index.php">📊 Tableau de bord</a>
                <a href="utilisateurs.php" class="active">👥 Utilisateurs</a>
                <a href="../index.php">🌐 Voir le site</a>
                <a href="../deconnexion.php" style="margin-top: 2rem; color: #e57373;">🚪 Déconnexion</a>
            </nav>
        </aside>

        <main class="admin-content">
            <h1>Gestion des utilisateurs</h1>

            <!-- Filtres -->
            <div class="card-admin">
                <form method="GET" action="" class="filters-form">
                    <div class="form-group">
                        <label for="recherche">Recherche</label>
                        <input type="text" id="recherche" name="recherche"
                               placeholder="Nom, email..."
                               value="<?= securiser($recherche) ?>">
                    </div>
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type">
                            <option value="">Tous</option>
                            <option value="client" <?= $filtre_type === 'client' ? 'selected' : '' ?>>Clients</option>
                            <option value="artisan" <?= $filtre_type === 'artisan' ? 'selected' : '' ?>>Artisans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="statut">Statut</label>
                        <select id="statut" name="statut">
                            <option value="">Tous</option>
                            <option value="actif" <?= $filtre_statut === 'actif' ? 'selected' : '' ?>>Actifs</option>
                            <option value="inactif" <?= $filtre_statut === 'inactif' ? 'selected' : '' ?>>Inactifs</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                    <a href="utilisateurs.php" class="btn btn-secondary btn-sm">Réinitialiser</a>
                </form>
            </div>

            <p style="margin-bottom: 1rem; color: #666;"><?= count($utilisateurs) ?> utilisateur(s) trouvé(s)</p>

            <!-- Table des utilisateurs -->
            <div class="card-admin" style="padding: 0; overflow: hidden;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Ville</th>
                            <th>Inscription</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($utilisateurs)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #999; padding: 2rem;">
                                    Aucun utilisateur trouvé
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($utilisateurs as $u): ?>
                            <tr class="<?= !$u['compte_actif'] ? 'compte-inactif' : '' ?>" id="row-<?= $u['id'] ?>">
                                <td><?= $u['id'] ?></td>
                                <td>
                                    <strong><?= securiser($u['prenom']) ?> <?= securiser($u['nom']) ?></strong>
                                    <?php if (!empty($u['specialite'])): ?>
                                        <br><small style="color: #0066CC;"><?= securiser($u['specialite']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= securiser($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $u['type_compte'] === 'artisan' ? 'badge-success' : 'badge-info' ?>">
                                        <?= $u['type_compte'] ?>
                                    </span>
                                </td>
                                <td><?= securiser($u['ville'] ?? '—') ?></td>
                                <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                                <td>
                                    <span class="badge <?= $u['compte_actif'] ? 'badge-success' : 'badge-error' ?>"
                                          id="statut-<?= $u['id'] ?>">
                                        <?= $u['compte_actif'] ? 'Actif' : 'Inactif' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['compte_actif']): ?>
                                        <button class="btn btn-danger btn-sm"
                                                onclick="toggleCompte(<?= $u['id'] ?>, 'desactiver')">
                                            Désactiver
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-success btn-sm"
                                                onclick="toggleCompte(<?= $u['id'] ?>, 'activer')">
                                            Activer
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        const csrfToken = '<?= $csrf_token ?>';

        async function toggleCompte(userId, action) {
            const messages = {
                'desactiver': 'Voulez-vous désactiver ce compte ?',
                'activer': 'Voulez-vous activer ce compte ?'
            };

            if (!confirm(messages[action])) return;

            try {
                const response = await fetch('../api/admin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, user_id: userId, csrf_token: csrfToken })
                });

                const data = await response.json();
                const notif = document.getElementById('notification');

                if (data.success) {
                    notif.className = 'alert alert-success';
                    notif.textContent = data.message;
                    notif.style.display = 'block';

                    // Mise à jour de l'interface sans rechargement
                    const badgeEl = document.getElementById('statut-' + userId);
                    const rowEl = document.getElementById('row-' + userId);

                    if (action === 'desactiver') {
                        badgeEl.className = 'badge badge-error';
                        badgeEl.textContent = 'Inactif';
                        rowEl.classList.add('compte-inactif');
                        badgeEl.closest('tr').querySelector('button').outerHTML =
                            `<button class="btn btn-success btn-sm" onclick="toggleCompte(${userId}, 'activer')">Activer</button>`;
                    } else {
                        badgeEl.className = 'badge badge-success';
                        badgeEl.textContent = 'Actif';
                        rowEl.classList.remove('compte-inactif');
                        badgeEl.closest('tr').querySelector('button').outerHTML =
                            `<button class="btn btn-danger btn-sm" onclick="toggleCompte(${userId}, 'desactiver')">Désactiver</button>`;
                    }

                    setTimeout(() => { notif.style.display = 'none'; }, 3000);
                } else {
                    notif.className = 'alert alert-error';
                    notif.textContent = data.message || 'Une erreur est survenue.';
                    notif.style.display = 'block';
                }
            } catch (e) {
                console.error(e);
                alert('Erreur de connexion au serveur.');
            }
        }
    </script>
</body>
</html>
