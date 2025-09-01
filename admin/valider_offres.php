<?php
// Admin – Validate Offers
// - Guards access (admin only)
// - POST: validate or reject an offer
// - Lists pending offers with inline actions
session_start();
include '../includes/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Sujet1/login.php');
    exit();
}

$username = $_SESSION['username'];

// Handle offer validation
// Expects hidden fields: offer_id, action = 'validate' | 'reject'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate_offer'])) {
    $offer_id = intval($_POST['offer_id']);
    $action = $_POST['action']; // 'validate' or 'reject'
    
    try {
        if ($action === 'validate') {
            $stmt = $pdo->prepare('UPDATE offres SET statut = "valide" WHERE id = ?');
            $stmt->execute([$offer_id]);
            $success_message = "Offre validée avec succès !";
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare('UPDATE offres SET statut = "refusee" WHERE id = ?');
            $stmt->execute([$offer_id]);
            $success_message = "Offre refusée avec succès !";
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la validation : " . $e->getMessage();
    }
}

// Fetch pending offers (joins enterprise user for display)
try {
    $stmt = $pdo->prepare('
        SELECT o.*, u.username as entreprise_nom 
        FROM offres o 
        JOIN users u ON o.entreprise_id = u.id 
        WHERE o.statut = "en_attente" 
        ORDER BY o.created_at DESC
    ');
    $stmt->execute();
    $offres = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des offres : " . $e->getMessage();
    $offres = [];
}

include '../includes/header.php';
?>

<div class="admin-header">
    <h1>Valider les Offres</h1>
    <p>Examinez et approuvez les nouvelles offres de stage soumises par les entreprises.</p>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert success"><?= $success_message ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2>Offres en attente de validation</h2>
    <?php if (empty($offres)): ?>
        <p>Aucune offre en attente de validation pour le moment.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Entreprise</th>
                    <th>Description</th>
                    <th>Lieu</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($offres as $offre): ?>
                    <tr>
                        <td><?= htmlspecialchars($offre['titre']) ?></td>
                        <td><?= htmlspecialchars($offre['entreprise_nom']) ?></td>
                        <td><?= htmlspecialchars($offre['description']) ?></td>
                        <td><?= htmlspecialchars($offre['lieu']) ?></td>
                        <td>
                            <form method="POST" style="display: inline-block; margin-right: 5px;">
                                <input type="hidden" name="offer_id" value="<?= $offre['id'] ?>">
                                <input type="hidden" name="action" value="validate">
                                <button type="submit" name="validate_offer" class="btn-admin btn-admin-success">Valider</button>
                            </form>
                            <form method="POST" style="display: inline-block;">
                                <input type="hidden" name="offer_id" value="<?= $offre['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" name="validate_offer" class="btn-admin btn-admin-danger">Refuser</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
