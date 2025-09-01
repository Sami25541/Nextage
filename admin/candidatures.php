<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Sujet1/login.php');
    exit();
}

$username = $_SESSION['username'];

// Fetch all applications with details
try {
    $stmt = $pdo->prepare('
        SELECT c.*, o.titre as offre_titre, u.username as etudiant_nom, u.id as etudiant_id, e.username as entreprise_nom, e.id as entreprise_id
        FROM candidatures c
        JOIN offres o ON c.offre_id = o.id
        JOIN users u ON c.etudiant_id = u.id
        JOIN users e ON o.entreprise_id = e.id
        ORDER BY c.date_candidature DESC
    ');
    $stmt->execute();
    $candidatures = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des candidatures : " . $e->getMessage();
    $candidatures = [];
}

include '../includes/header.php';
?>

<div class="admin-header">
    <h1>Suivi des Candidatures</h1>
    <p>Consultez toutes les candidatures soumises par les étudiants sur la plateforme.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2>Toutes les candidatures</h2>
    <?php if (empty($candidatures)): ?>
        <p>Aucune candidature enregistrée pour le moment.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Offre</th>
                    <th>Étudiant</th>
                    <th>Entreprise</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Documents</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidatures as $candidature): ?>
                    <tr>
                        <td><?= htmlspecialchars($candidature['offre_titre']) ?></td>
                        <td>
                            <?= htmlspecialchars($candidature['etudiant_nom']) ?>
                            <a href="/Sujet1/view_profile.php?id=<?= $candidature['etudiant_id'] ?>" class="btn-admin btn-admin-secondary" target="_blank" style="margin-left: 8px; font-size: 0.8rem;">👁️</a>
                        </td>
                        <td>
                            <?= htmlspecialchars($candidature['entreprise_nom']) ?>
                            <a href="/Sujet1/view_profile.php?id=<?= $candidature['entreprise_id'] ?>" class="btn-admin btn-admin-secondary" target="_blank" style="margin-left: 8px; font-size: 0.8rem;">👁️</a>
                        </td>
                        <td><?= date('d/m/Y', strtotime($candidature['date_candidature'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= htmlspecialchars($candidature['statut']) ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $candidature['statut'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($candidature['cv']): ?>
                                <a href="../uploads/<?= htmlspecialchars($candidature['cv']) ?>" target="_blank" class="btn-admin btn-admin-primary" style="margin-right: 5px;">CV</a>
                            <?php endif; ?>
                            <?php if ($candidature['lettre']): ?>
                                <a href="../uploads/<?= htmlspecialchars($candidature['lettre']) ?>" target="_blank" class="btn-admin btn-admin-primary">Lettre</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
