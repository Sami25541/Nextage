<?php
// Admin – Statistics overview
// - Guards access (admin only)
// - Aggregates core counters for users, offres, candidatures, and their statuts
session_start();
include '../includes/db.php';
include '../includes/header.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Statistiques globales
$stats = [
    'total_users' => 0,
    'total_offers' => 0,
    'total_applications' => 0,
    'pending_offers' => 0,
    'validated_offers' => 0,
    'rejected_offers' => 0,
    'pending_applications' => 0,
    'accepted_applications' => 0,
    'rejected_applications' => 0
];

// Compter les utilisateurs
$stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
$stats['total_users'] = $stmt->fetch()['count'];

// Compter les offres
$stmt = $pdo->query('SELECT COUNT(*) as count FROM offres');
$stats['total_offers'] = $stmt->fetch()['count'];

// Compter les candidatures
$stmt = $pdo->query('SELECT COUNT(*) as count FROM candidatures');
$stats['total_applications'] = $stmt->fetch()['count'];

// Compter les offres par statut
$stmt = $pdo->query('SELECT statut, COUNT(*) as count FROM offres GROUP BY statut');
while ($row = $stmt->fetch()) {
    if ($row['statut'] === 'en_attente') {
        $stats['pending_offers'] = $row['count'];
    } elseif ($row['statut'] === 'valide') {
        $stats['validated_offers'] = $row['count'];
    } elseif ($row['statut'] === 'refusee') {
        $stats['rejected_offers'] = $row['count'];
    }
}

// Compter les candidatures par statut
$stmt = $pdo->query('SELECT statut, COUNT(*) as count FROM candidatures GROUP BY statut');
while ($row = $stmt->fetch()) {
    if ($row['statut'] === 'en_attente') {
        $stats['pending_applications'] = $row['count'];
    } elseif ($row['statut'] === 'acceptee') {
        $stats['accepted_applications'] = $row['count'];
    } elseif ($row['statut'] === 'refusee') {
        $stats['rejected_applications'] = $row['count'];
    }
}
?>

<div class="admin-header">
    <h1>Statistiques de la Plateforme</h1>
    <p>Aperçu des activités et des données clés du système.</p>
</div>

<div class="stats-grid">
    <div class="admin-card">
        <h2>Utilisateurs</h2>
        <p class="stat-number"><?= $stats['total_users'] ?></p>
    </div>
    <div class="admin-card">
        <h2>Offres Totales</h2>
        <p class="stat-number"><?= $stats['total_offers'] ?></p>
    </div>
    <div class="admin-card">
        <h2>Candidatures</h2>
        <p class="stat-number"><?= $stats['total_applications'] ?></p>
    </div>
</div>

<div class="admin-card">
    <h2>Détails des Offres</h2>
    <ul class="stats-list">
        <li>Offres en attente <span><?= $stats['pending_offers'] ?></span></li>
        <li>Offres validées <span><?= $stats['validated_offers'] ?></span></li>
        <li>Offres refusées <span><?= $stats['rejected_offers'] ?></span></li>
    </ul>
</div>

<div class="admin-card">
    <h2>Détails des Candidatures</h2>
    <ul class="stats-list">
        <li>Candidatures en attente <span><?= $stats['pending_applications'] ?></span></li>
        <li>Candidatures acceptées <span><?= $stats['accepted_applications'] ?></span></li>
        <li>Candidatures refusées <span><?= $stats['rejected_applications'] ?></span></li>
    </ul>
</div>

<?php include '../includes/footer.php'; ?>
