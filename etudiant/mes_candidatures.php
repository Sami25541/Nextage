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

// Ensure interview_at column exists (runtime-safe)
try {
    $pdo->query('SELECT interview_at FROM candidatures LIMIT 1');
} catch (PDOException $e) {
    try { $pdo->exec('ALTER TABLE candidatures ADD COLUMN interview_at DATETIME NULL DEFAULT NULL'); } catch (PDOException $e2) { /* ignore */ }
}

// Fetch student's applications
try {
    $stmt = $pdo->prepare('
        SELECT c.*, o.titre as offre_titre, u.username as entreprise_nom 
        FROM candidatures c 
        JOIN offres o ON c.offre_id = o.id 
        JOIN users u ON o.entreprise_id = u.id 
        WHERE c.etudiant_id = ? 
        ORDER BY c.date_candidature DESC
    ');
    $stmt->execute([$user_id]);
    $candidatures = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des candidatures : " . $e->getMessage();
    $candidatures = [];
}

include '../includes/header.php';
?>

<div class="etudiant-header">
    <h1>Mes Candidatures</h1>
    <p>Suivez le statut de toutes vos postulations ici.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>


<?php if (empty($candidatures)): ?>
    <div class="empty-state">
        <h3>Aucune candidature trouvée</h3>
        <p>Vous n'avez pas encore postulé à des offres. Commencez dès maintenant !</p>
        <a href="offres.php" class="btn-etudiant btn-etudiant-primary">Voir les offres</a>
    </div>
<?php else: ?>
    <div class="applications-grid">
        <?php foreach ($candidatures as $candidature): ?>
            <div class="application-card">
                <h3><?= htmlspecialchars($candidature['offre_titre']) ?></h3>
                <div class="application-meta">
                    <div class="application-info"><strong>Entreprise:</strong> <?= htmlspecialchars($candidature['entreprise_nom']) ?></div>
                    <div class="application-info"><strong>Date:</strong> <?= date('d/m/Y', strtotime($candidature['date_candidature'])) ?></div>
                    <div class="application-info"><strong>Statut:</strong> 
                        <span class="etudiant-status-indicator <?= htmlspecialchars($candidature['statut']) ?>">
                            <?= str_replace('_', ' ', htmlspecialchars($candidature['statut'])) ?>
                        </span>
                    </div>
                    <?php if ($candidature['statut'] === 'acceptee'): ?>
                        <div class="application-info">
                            <strong>Entretien:</strong>
                            <?php if (!empty($candidature['interview_at'])): ?>
                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($candidature['interview_at']))) ?>
                            <?php else: ?>
                                <em>En cours de planification</em>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="application-files">
                    <?php if ($candidature['cv']): ?>
                        <a href="../uploads/<?= htmlspecialchars($candidature['cv']) ?>" target="_blank" class="file-link">Voir le CV</a>
                    <?php endif; ?>
                    <?php if ($candidature['lettre']): ?>
                        <a href="../uploads/<?= htmlspecialchars($candidature['lettre']) ?>" target="_blank" class="file-link">Voir la lettre</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
