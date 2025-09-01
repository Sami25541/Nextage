<?php
// Admin Dashboard (overview) – shows key counters and quick actions
// - Guards access (admin only)
// - Computes simple aggregate stats
// - Renders quick links to common admin tasks
session_start();
include '../includes/db.php';

// Access control: only signed-in admins can view the dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Sujet1/login.php');
    exit();
}

$username = $_SESSION['username'];

// Fetch stats for the admin dashboard
// "Best effort" – show zeros with an error banner if any query fails
try {
    // Offers pending validation
    $stmt_pending = $pdo->query('SELECT COUNT(*) FROM offres WHERE statut = "en_attente"');
    $pending_offers = $stmt_pending->fetchColumn();

    // Total users
    $stmt_users = $pdo->query('SELECT COUNT(*) FROM users WHERE role != "admin"');
    $total_users = $stmt_users->fetchColumn();

    // Total validated offers
    $stmt_validated = $pdo->query('SELECT COUNT(*) FROM offres WHERE statut = "valide"');
    $validated_offers = $stmt_validated->fetchColumn();

    // Total applications
    $stmt_applications = $pdo->query('SELECT COUNT(*) FROM candidatures');
    $total_applications = $stmt_applications->fetchColumn();

} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des statistiques : " . $e->getMessage();
    $pending_offers = 0;
    $total_users = 0;
    $validated_offers = 0;
    $total_applications = 0;
}

include '../includes/header.php';
?>

<div class="admin-header">
    <h1>Tableau de Bord Administrateur</h1>
    <p>Bienvenue, <strong><?= htmlspecialchars($username) ?></strong>. Gérez la plateforme ici.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card offers">
        <div class="stat-card-value"><?= $pending_offers ?></div>
        <div class="stat-card-label">Offres en Attente</div>
    </div>
    <div class="stat-card applications">
        <div class="stat-card-value"><?= $validated_offers ?></div>
        <div class="stat-card-label">Offres Validées</div>
    </div>
    <div class="stat-card accepted">
        <div class="stat-card-value"><?= $total_users ?></div>
        <div class="stat-card-label">Utilisateurs Inscrits</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-value"><?= $total_applications ?></div>
        <div class="stat-card-label">Candidatures Totales</div>
    </div>
</div>

<div class="admin-card">
    <h2>Accès Rapide</h2>
    <div class="actions-grid">
        <a href="valider_offres.php" class="btn-admin btn-admin-primary">Valider les offres</a>
        <a href="utilisateurs.php" class="btn-admin btn-admin-primary">Gérer les utilisateurs</a>
        <a href="statistiques.php" class="btn-admin btn-admin-primary">Voir les statistiques</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
