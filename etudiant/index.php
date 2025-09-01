<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and is an etudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header('Location: /Sujet1/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch stats for the dashboard
try {
    // Total available offers
    $stmt_offers = $pdo->query('SELECT COUNT(*) FROM offres WHERE statut = "valide"');
    $total_offers = $stmt_offers->fetchColumn();

    // Total applications by the student
    $stmt_applications = $pdo->prepare('SELECT COUNT(*) FROM candidatures WHERE etudiant_id = ?');
    $stmt_applications->execute([$user_id]);
    $total_applications = $stmt_applications->fetchColumn();

    // Accepted applications for the student
    $stmt_accepted = $pdo->prepare('SELECT COUNT(*) FROM candidatures WHERE etudiant_id = ? AND statut = "acceptee"');
    $stmt_accepted->execute([$user_id]);
    $total_accepted = $stmt_accepted->fetchColumn();

} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des statistiques : " . $e->getMessage();
    // Set default values on error
    $total_offers = 0;
    $total_applications = 0;
    $total_accepted = 0;
}

include '../includes/header.php';
?>

<div class="etudiant-header">
    <h1>Tableau de Bord</h1>
    <p>Bienvenue, <strong><?= htmlspecialchars($username) ?></strong> ! Voici un résumé de votre activité.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card offers">
        <div class="stat-card-value"><?= $total_offers ?></div>
        <div class="stat-card-label">Offres Disponibles</div>
    </div>
    <div class="stat-card applications">
        <div class="stat-card-value"><?= $total_applications ?></div>
        <div class="stat-card-label">Candidatures Envoyées</div>
    </div>
    <div class="stat-card accepted">
        <div class="stat-card-value"><?= $total_accepted ?></div>
        <div class="stat-card-label">Candidatures Acceptées</div>
    </div>
</div>

<div class="quick-links">
    <h2>Accès Rapide</h2>
    <div class="actions-grid">
         <a href="offres.php" class="btn-etudiant btn-etudiant-primary">Parcourir les offres</a>
         <a href="mes_candidatures.php" class="btn-etudiant btn-etudiant-secondary">Gérer mes candidatures</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
