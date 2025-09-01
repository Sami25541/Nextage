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

// Fetch IDs of offers the student has already applied to
$applied_stmt = $pdo->prepare('SELECT offre_id FROM candidatures WHERE etudiant_id = ?');
$applied_stmt->execute([$user_id]);
$applied_offer_ids = $applied_stmt->fetchAll(PDO::FETCH_COLUMN, 0);

// Advanced search logic
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
// Profile-aware filtering
$match_profile = isset($_GET['match_profile']);
$profile_tokens = [];
$profile_notice = '';
try {
    $profile_stmt = $pdo->prepare('SELECT skills, bio FROM users WHERE id = ?');
    $profile_stmt->execute([$user_id]);
    $profile_data = $profile_stmt->fetch(PDO::FETCH_ASSOC);
    if ($profile_data) {
        // Extract tokens from skills (comma-separated)
        if (!empty($profile_data['skills'])) {
            foreach (explode(',', $profile_data['skills']) as $skill) {
                $skill = trim($skill);
                if ($skill !== '') { $profile_tokens[] = $skill; }
            }
        }
        // Extract simple keywords from bio
        if (!empty($profile_data['bio'])) {
            $bio_words = preg_split('/\W+/u', $profile_data['bio']);
            foreach ($bio_words as $word) {
                $word = trim($word);
                if (mb_strlen($word) >= 3) { $profile_tokens[] = $word; }
            }
        }
        // Normalize and limit tokens
        $profile_tokens = array_values(array_unique(array_filter($profile_tokens)));
        if (count($profile_tokens) > 10) {
            $profile_tokens = array_slice($profile_tokens, 0, 10);
        }
    }
} catch (PDOException $e) {
    // Ignore profile read errors; fall back to normal search
}
if ($match_profile && empty($profile_tokens)) {
    $profile_notice = "Votre profil ne contient pas encore de compétences ou de bio utilisables pour filtrer les offres.";
}

// Fetch validated offers with optional search and profile matching
try {
    $query = 'SELECT o.*, u.username as entreprise_nom FROM offres o JOIN users u ON o.entreprise_id = u.id WHERE o.statut = "valide"';
    $params = [];

    if ($search_query !== '') {
        $query .= ' AND (o.titre LIKE ? OR o.description LIKE ? OR o.duree LIKE ? OR o.lieu LIKE ? OR o.contact LIKE ?)';
        $like = "%$search_query%";
        array_push($params, $like, $like, $like, $like, $like);
    }

    if ($match_profile && !empty($profile_tokens)) {
        $parts = [];
        foreach ($profile_tokens as $tok) {
            $parts[] = '(o.titre LIKE ? OR o.description LIKE ?)';
            $lt = "%" . $tok . "%";
            array_push($params, $lt, $lt);
        }
        $query .= ' AND (' . implode(' OR ', $parts) . ')';
    }

    $query .= ' ORDER BY o.created_at DESC';
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $offres = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des offres : " . $e->getMessage();
    $offres = [];
}

include '../includes/header.php';
?>

<div class="etudiant-header">
    <h1>Espace Étudiant</h1>
    <p>Bonjour <strong><?= htmlspecialchars($username) ?></strong>, trouvez votre prochain stage ici !</p>
    <form method="GET" class="advanced-search-form" style="margin-top:2rem;display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
        <input type="text" name="search" placeholder="Recherche avancée : mots-clés, compétences, lieu..." value="<?= htmlspecialchars($search_query) ?>" class="input-control" style="flex:1;min-width:260px;max-width:400px;">
        <label style="display:flex;align-items:center;gap:0.5rem;white-space:nowrap;">
            <input type="checkbox" name="match_profile" value="1" <?= $match_profile ? 'checked' : '' ?>>
            Filtrer selon mon profil
        </label>
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>
    <?php if (!empty($profile_notice)): ?>
        <div class="alert error" style="margin-top:0.75rem;"><?= htmlspecialchars($profile_notice) ?></div>
    <?php endif; ?>
    <small style="color:#FFFFFF;">Trouvez des offres de stage parfaitement adaptées à vos compétences grâce à notre moteur de recherche intelligent.</small>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<h2>Offres de stage disponibles</h2>

<?php if (empty($offres)): ?>
    <div class="empty-state">
        <h3>Aucune offre ne correspond à votre recherche</h3>
        <p>Essayez d'autres mots-clés ou élargissez vos critères.</p>
    </div>
<?php else: ?>
    <div class="offers-grid">
        <?php foreach ($offres as $offre): ?>
            <div class="offer-card">
                <h3><?= htmlspecialchars($offre['titre']) ?></h3>
                <div class="offer-meta">
                    <span class="offer-tag company"><?= htmlspecialchars($offre['entreprise_nom']) ?></span>
                    <span class="offer-tag"><?= htmlspecialchars($offre['lieu']) ?></span>
                </div>
                <p class="offer-description"><?= htmlspecialchars($offre['description']) ?></p>
                <div class="offer-details">
                    <div class="offer-detail"><strong>Durée:</strong> <?= htmlspecialchars($offre['duree']) ?></div>
                    <div class="offer-detail"><strong>Contact:</strong> <?= htmlspecialchars($offre['contact']) ?></div>
                </div>
                <div class="offer-actions">
                    <a href="/Sujet1/view_profile.php?id=<?= $offre['entreprise_id'] ?>" class="btn-etudiant btn-etudiant-secondary" target="_blank">
                        👁️ Voir l'entreprise
                    </a>
                    <?php if (in_array($offre['id'], $applied_offer_ids)): ?>
                        <span class="btn-etudiant btn-disabled">Déjà Postulé</span>
                    <?php else: ?>
                        <a href="postuler.php?id=<?= $offre['id'] ?>" class="btn-etudiant btn-etudiant-primary">Postuler</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Mes candidatures</h2>
    <p><a href="mes_candidatures.php" class="btn-submit">Suivre mes candidatures</a></p>
</div>

<?php include '../includes/footer.php'; ?>
