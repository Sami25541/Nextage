<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and is an entreprise
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'entreprise') {
    header('Location: /Sujet1/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$offer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the offer to ensure it belongs to the user
try {
    $stmt = $pdo->prepare('SELECT * FROM offres WHERE id = ? AND entreprise_id = ?');
    $stmt->execute([$offer_id, $user_id]);
    $offre = $stmt->fetch();
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage());
}

if (!$offre) {
    // Redirect if the offer does not exist or does not belong to the user
    header('Location: mes_offres.php');
    exit();
}

// Handle form submission for updating the offer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_offer'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $duree = trim($_POST['duree']);
    $lieu = trim($_POST['lieu']);
    $contact = trim($_POST['contact']);

    if (!empty($titre) && !empty($description) && !empty($duree) && !empty($lieu) && !empty($contact)) {
        try {
            $stmt = $pdo->prepare('UPDATE offres SET titre = ?, description = ?, duree = ?, lieu = ?, contact = ? WHERE id = ? AND entreprise_id = ?');
            $stmt->execute([$titre, $description, $duree, $lieu, $contact, $offer_id, $user_id]);
            header('Location: mes_offres.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    } else {
        $error_message = "Veuillez remplir tous les champs.";
    }
}

include '../includes/header.php';
?>

<div class="entreprise-header">
    <h1>Modifier l'Offre</h1>
    <p>Mettez à jour les détails de votre offre de stage.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<div class="offer-form-card">
    <form method="POST">
        <div class="form-group">
            <label for="titre">Titre de l'offre</label>
            <input type="text" id="titre" name="titre" class="form-control" value="<?= htmlspecialchars($offre['titre']) ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" class="form-control" required><?= htmlspecialchars($offre['description']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="duree">Durée</label>
            <input type="text" id="duree" name="duree" class="form-control" value="<?= htmlspecialchars($offre['duree']) ?>" required>
        </div>
        <div class="form-group">
            <label for="lieu">Lieu</label>
            <input type="text" id="lieu" name="lieu" class="form-control" value="<?= htmlspecialchars($offre['lieu']) ?>" required>
        </div>
        <div class="form-group">
            <label for="contact">Contact</label>
            <input type="text" id="contact" name="contact" class="form-control" value="<?= htmlspecialchars($offre['contact']) ?>" required>
        </div>
        <div class="form-actions">
            <button type="submit" name="update_offer" class="btn btn-primary">Mettre à jour</button>
            <a href="mes_offres.php" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
