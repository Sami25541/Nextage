<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and is an entreprise
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'entreprise') {
    header('Location: /Sujet1/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Handle form submission for new offer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_offer'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $duree = trim($_POST['duree']);
    $lieu = trim($_POST['lieu']);
    $contact = trim($_POST['contact']);
    
    if (!empty($titre) && !empty($description) && !empty($duree) && !empty($lieu) && !empty($contact)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO offres (titre, description, duree, lieu, contact, entreprise_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$titre, $description, $duree, $lieu, $contact, $user_id]);
            $success_message = "Offre publiée avec succès !";
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la publication : " . $e->getMessage();
        }
    } else {
        $error_message = "Veuillez remplir tous les champs.";
    }
}

// Handle offer deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_offer'])) {
    $offer_id = $_POST['offer_id'];
    try {
        // First delete associated candidatures
        $stmt = $pdo->prepare('DELETE FROM candidatures WHERE offre_id = ?');
        $stmt->execute([$offer_id]);
        
        // Then delete the offer
        $stmt = $pdo->prepare('DELETE FROM offres WHERE id = ? AND entreprise_id = ?');
        $stmt->execute([$offer_id, $user_id]);
        $success_message = "Offre supprimée avec succès !";
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Fetch entreprise's offers
try {
    $stmt = $pdo->prepare('SELECT * FROM offres WHERE entreprise_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user_id]);
    $offres = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des offres : " . $e->getMessage();
    $offres = [];
}

include '../includes/header.php';
?>

<div class="entreprise-header">
    <h1>Espace Entreprise</h1>
    <p>Bonjour, <strong><?= htmlspecialchars($username) ?></strong>! Gérez vos offres et candidatures ici.</p>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert success"><?= $success_message ?></div>
<?php endif; ?>
<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>
<?php if (isset($info_message)): ?>
    <div class="alert"><?= $info_message ?></div>
<?php endif; ?>

<div class="offer-form-card">
    <h2>Publier une Nouvelle Offre</h2>
    <form method="POST">
        <div class="form-group">
            <label for="titre">Titre de l'offre</label>
            <input type="text" id="titre" name="titre" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" class="form-control" required></textarea>
        </div>
        <div class="form-group">
            <label for="duree">Durée</label>
            <input type="text" id="duree" name="duree" class="form-control" placeholder="Ex: 3 mois" required>
        </div>
        <div class="form-group">
            <label for="lieu">Lieu</label>
            <input type="text" id="lieu" name="lieu" class="form-control" placeholder="Ex: Paris, France" required>
        </div>
        <div class="form-group">
            <label for="contact">Contact</label>
            <input type="text" id="contact" name="contact" class="form-control" placeholder="Ex: contact@entreprise.com" required>
        </div>
        <button type="submit" name="publish_offer" class="btn btn-primary">Publier l'Offre</button>
    </form>
</div>

<h2>Mes Offres Publiées</h2>
<?php if (empty($offres)): ?>
    <div class="alert info">Vous n'avez aucune offre publiée pour le moment.</div>
<?php else: ?>
    <div class="offers-grid">
        <?php foreach ($offres as $offre): ?>
            <div class="offer-card">
                <h3><?= htmlspecialchars($offre['titre']) ?></h3>
                <div class="offer-details">
                    <p><strong>Lieu:</strong> <?= htmlspecialchars($offre['lieu']) ?></p>
                    <p><strong>Durée:</strong> <?= htmlspecialchars($offre['duree']) ?></p>
                    <p><strong>Statut:</strong> <span class="entreprise-status-indicator entreprise-status-<?= str_replace('_', '-', $offre['statut']) ?>"><?= ucfirst(str_replace('_', ' ', $offre['statut'])) ?></span></p>
                </div>
                <div class="offer-actions">
                    <a href="modifier_offre.php?id=<?= $offre['id'] ?>" class="btn btn-secondary">Modifier</a>
                    <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette offre ?');">
                        <input type="hidden" name="offer_id" value="<?= $offre['id'] ?>">
                        <button type="submit" name="delete_offer" class="btn btn-danger">Supprimer</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
