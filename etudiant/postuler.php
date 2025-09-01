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

// Get offer ID from URL
$offer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the offer details
try {
    $stmt = $pdo->prepare('SELECT o.*, u.username as entreprise_nom FROM offres o JOIN users u ON o.entreprise_id = u.id WHERE o.id = ? AND o.statut = "valide"');
    $stmt->execute([$offer_id]);
    $offre = $stmt->fetch();
    
    if (!$offre) {
        header('Location: /Sujet1/etudiant/offres.php');
        exit();
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération de l'offre : " . $e->getMessage();
    header('Location: /Sujet1/etudiant/offres.php');
    exit();
}

// Handle form submission for application
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // First, check if the student has already applied to this offer
    $check_stmt = $pdo->prepare('SELECT COUNT(*) FROM candidatures WHERE etudiant_id = ? AND offre_id = ?');
    $check_stmt->execute([$user_id, $offer_id]);
    $application_count = $check_stmt->fetchColumn();

    if ($application_count > 0) {
        $error_message = "Vous avez déjà postulé à cette offre. Vous ne pouvez pas postuler à nouveau.";
    } else {
        $cv = $_FILES['cv'];
        $lettre = $_FILES['lettre'];
        
        // Create uploads directory if it doesn't exist
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $cv_filename = null;
        $lettre_filename = null;
        
        // Handle CV upload
        if ($cv['error'] === UPLOAD_ERR_OK) {
            $cv_filename = 'cv_' . $user_id . '_' . time() . '_' . basename($cv['name']);
            move_uploaded_file($cv['tmp_name'], $upload_dir . $cv_filename);
        }
        
        // Handle cover letter upload
        if ($lettre['error'] === UPLOAD_ERR_OK) {
            $lettre_filename = 'lettre_' . $user_id . '_' . time() . '_' . basename($lettre['name']);
            move_uploaded_file($lettre['tmp_name'], $upload_dir . $lettre_filename);
        }
        
        try {
            $stmt = $pdo->prepare('INSERT INTO candidatures (etudiant_id, offre_id, cv, lettre) VALUES (?, ?, ?, ?)');
            $stmt->execute([$user_id, $offer_id, $cv_filename, $lettre_filename]);
            $success_message = "Candidature envoyée avec succès !";
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'envoi de la candidature : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="etudiant-header">
    <h1>Postuler à l'offre</h1>
    <p>Finalisez votre candidature pour : <strong><?= htmlspecialchars($offre['titre']) ?></strong></p>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert success"><?= $success_message ?></div>
    <a href="offres.php" class="btn-etudiant btn-etudiant-primary">Retour aux offres</a>
<?php elseif (isset($error_message)):
?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<?php if (!isset($success_message)): ?>
<div class="application-form-container">
    <div class="offer-summary-card">
        <h3>Résumé de l'offre</h3>
        <div class="offer-summary-details">
            <p><strong>Titre:</strong><br><?= htmlspecialchars($offre['titre']) ?></p>
            <p><strong>Entreprise:</strong><br><?= htmlspecialchars($offre['entreprise_nom']) ?></p>
            <p><strong>Lieu:</strong><br><?= htmlspecialchars($offre['lieu']) ?></p>
            <p><strong>Durée:</strong><br><?= htmlspecialchars($offre['duree']) ?></p>
            <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($offre['description'])) ?></p>
        </div>
        <div class="offer-actions">
            <a href="/Sujet1/view_profile.php?id=<?= $offre['entreprise_id'] ?>" class="btn-etudiant btn-etudiant-secondary" target="_blank">
                👁️ Voir le profil de l'entreprise
            </a>
        </div>
    </div>
    <div class="application-form-card">
        <h3>Votre Candidature</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="cv">Votre CV (PDF, DOC, DOCX)</label>
                <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" required>
            </div>
            <div class="form-group">
                <label for="lettre">Lettre de motivation (Optionnel)</label>
                <input type="file" id="lettre" name="lettre" accept=".pdf,.doc,.docx">
            </div>
            <div class="form-actions">
                <a href="offres.php" class="btn-etudiant btn-etudiant-secondary">Annuler</a>
                <button type="submit" class="btn-etudiant btn-etudiant-primary">Envoyer la candidature</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
