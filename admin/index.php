<?php
/**
 * ================================================
 * ESPACE ADMINISTRATEUR - TABLEAU DE BORD
 * ================================================
 */

require_once '../config/database.php';

verifierAdmin();

// Statistiques globales
try {
    $stats = [];

    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE type_compte = 'client' AND is_admin = FALSE");
    $stats['clients'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE type_compte = 'artisan'");
    $stats['artisans'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM rendez_vous");
    $stats['rdv_total'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'en_attente'");
    $stats['rdv_attente'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM messages");
    $stats['messages'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM avis");
    $stats['avis'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE compte_actif = FALSE");
    $stats['comptes_inactifs'] = $stmt->fetchColumn();

    // Inscriptions des 7 derniers jours
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['inscriptions_semaine'] = $stmt->fetchColumn();

    // Derniers inscrits
    $stmtInscrits = $pdo->query("
        SELECT id, prenom, nom, email, type_compte, date_inscription, compte_actif
        FROM utilisateurs
        WHERE is_admin = FALSE
        ORDER BY date_inscription DESC
        LIMIT 8
    ");
    $derniers_inscrits = $stmtInscrits->fetchAll();

    // Derniers rendez-vous
    $stmtRdv = $pdo->query("
        SELECT r.id, r.date_rendez_vous, r.statut,
               c.prenom as client_prenom, c.nom as client_nom,
               a.prenom as artisan_prenom, a.nom as artisan_nom, a.nom_entreprise
        FROM rendez_vous r
        JOIN utilisateurs c ON r.id_client = c.id
        JOIN utilisateurs a ON r.id_artisan = a.id
        ORDER BY r.date_creation DESC
        LIMIT 6
    ");
    $derniers_rdv = $stmtRdv->fetchAll();

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - ArtisanConnect</title>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-box {
            background: white;
            border-radius: 8px;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid var(--couleur-primaire);
        }

        .stat-box.orange { border-left-color: #FF6B35; }
        .stat-box.green  { border-left-color: #28A745; }
        .stat-box.yellow { border-left-color: #FFC107; }
        .stat-box.red    { border-left-color: #DC3545; }
        .stat-box.purple { border-left-color: #6F42C1; }
        .stat-box.teal   { border-left-color: #20C997; }

        .stat-box .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1a2332;
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-box .stat-label {
            font-size: 0.85rem;
            color: #666;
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

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a2332;
            margin-bottom: 1rem;
        }

        .card-admin {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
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

    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <h2>Administration</h2>
            <nav class="admin-nav">
                <a href="index.php" class="active">📊 Tableau de bord</a>
                <a href="utilisateurs.php">👥 Utilisateurs</a>
                <a href="../index.php">🌐 Voir le site</a>
                <a href="../deconnexion.php" style="margin-top: 2rem; color: #e57373;">🚪 Déconnexion</a>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="admin-content">
            <h1>Tableau de bord</h1>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value"><?= $stats['clients'] ?></div>
                    <div class="stat-label">Clients</div>
                </div>
                <div class="stat-box orange">
                    <div class="stat-value"><?= $stats['artisans'] ?></div>
                    <div class="stat-label">Artisans</div>
                </div>
                <div class="stat-box green">
                    <div class="stat-value"><?= $stats['rdv_total'] ?></div>
                    <div class="stat-label">Rendez-vous</div>
                </div>
                <div class="stat-box yellow">
                    <div class="stat-value"><?= $stats['rdv_attente'] ?></div>
                    <div class="stat-label">RDV en attente</div>
                </div>
                <div class="stat-box purple">
                    <div class="stat-value"><?= $stats['messages'] ?></div>
                    <div class="stat-label">Messages</div>
                </div>
                <div class="stat-box teal">
                    <div class="stat-value"><?= $stats['avis'] ?></div>
                    <div class="stat-label">Avis publiés</div>
                </div>
                <div class="stat-box red">
                    <div class="stat-value"><?= $stats['comptes_inactifs'] ?></div>
                    <div class="stat-label">Comptes désactivés</div>
                </div>
                <div class="stat-box green">
                    <div class="stat-value"><?= $stats['inscriptions_semaine'] ?></div>
                    <div class="stat-label">Inscrits (7j)</div>
                </div>
            </div>

            <!-- Derniers inscrits -->
            <div class="card-admin">
                <div class="section-title">Derniers inscrits</div>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Inscrit le</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($derniers_inscrits as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= securiser($u['prenom']) ?> <?= securiser($u['nom']) ?></td>
                                <td><?= securiser($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $u['type_compte'] === 'artisan' ? 'badge-success' : 'badge-info' ?>">
                                        <?= $u['type_compte'] ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                                <td>
                                    <span class="badge <?= $u['compte_actif'] ? 'badge-success' : 'badge-error' ?>">
                                        <?= $u['compte_actif'] ? 'Actif' : 'Inactif' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin-top: 1rem; text-align: right;">
                    <a href="utilisateurs.php">Gérer tous les utilisateurs →</a>
                </p>
            </div>

            <!-- Derniers rendez-vous -->
            <div class="card-admin">
                <div class="section-title">Derniers rendez-vous</div>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Client</th>
                            <th>Artisan</th>
                            <th>Date RDV</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($derniers_rdv as $rdv): ?>
                            <tr>
                                <td><?= $rdv['id'] ?></td>
                                <td><?= securiser($rdv['client_prenom']) ?> <?= securiser($rdv['client_nom']) ?></td>
                                <td><?= securiser($rdv['nom_entreprise'] ?: $rdv['artisan_prenom'] . ' ' . $rdv['artisan_nom']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($rdv['date_rendez_vous'])) ?></td>
                                <td>
                                    <?php
                                    $badges = [
                                        'en_attente' => 'badge-warning',
                                        'confirme'   => 'badge-success',
                                        'annule'     => 'badge-error',
                                        'termine'    => 'badge-info'
                                    ];
                                    $labels = [
                                        'en_attente' => 'En attente',
                                        'confirme'   => 'Confirmé',
                                        'annule'     => 'Annulé',
                                        'termine'    => 'Terminé'
                                    ];
                                    $b = $badges[$rdv['statut']] ?? 'badge-info';
                                    $l = $labels[$rdv['statut']] ?? $rdv['statut'];
                                    ?>
                                    <span class="badge <?= $b ?>"><?= $l ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
