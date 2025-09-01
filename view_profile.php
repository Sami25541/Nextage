<?php
session_start();
include 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /Sujet1/login.php');
    exit();
}

// Get the profile ID to view
$profile_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$viewer_id = $_SESSION['user_id'];
$viewer_role = $_SESSION['role'];

if ($profile_id === 0) {
    header('Location: /Sujet1/Accueil.php');
    exit();
}

// Fetch the profile to view
try {
    $stmt = $pdo->prepare('SELECT username, email, role, created_at, first_name, last_name, bio, skills, profile_picture, company_bio, website, company_phone, cv FROM users WHERE id = ?');
    $stmt->execute([$profile_id]);
    $profile = $stmt->fetch();
    
    if (!$profile) {
        header('Location: /Sujet1/Accueil.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: /Sujet1/Accueil.php');
    exit();
}

// Check if the viewer has permission to view this profile
// Students can view company profiles, companies can view student profiles
$can_view = false;
if ($viewer_role === 'etudiant' && $profile['role'] === 'entreprise') {
    $can_view = true;
} elseif ($viewer_role === 'entreprise' && $profile['role'] === 'etudiant') {
    $can_view = true;
} elseif ($viewer_role === 'admin') {
    $can_view = true; // Admins can view all profiles
}

if (!$can_view) {
    header('Location: /Sujet1/Accueil.php');
    exit();
}

include 'includes/header.php';
?>

<link rel="stylesheet" href="/Sujet1/css/profil.css">

<div class="profile-container">
    <div class="profile-header">
        <h1>Profil de <?= htmlspecialchars($profile['first_name'] ?? $profile['username']) ?></h1>
        <a href="javascript:history.back()" class="btn-profile btn-secondary">← Retour</a>
    </div>

    <div class="profile-card">
        <?php
        $profile_pic_web_path = '/Sujet1/uploads/' . htmlspecialchars($profile['profile_picture']);
        $profile_pic_server_path = __DIR__ . '/uploads/' . htmlspecialchars($profile['profile_picture']);

        if (!empty($profile['profile_picture']) && file_exists($profile_pic_server_path)) {
            $profile_pic_path = $profile_pic_web_path;
        } else {
            $profile_pic_path = '/Sujet1/uploads/default.png';
        }
        ?>
        <img src="<?= $profile_pic_path ?>" alt="Photo de profil" class="profile-picture">
        <div class="profile-info">
            <h2><?= htmlspecialchars($profile['first_name'] ?? '') ?> <?= htmlspecialchars($profile['last_name'] ?? '') ?></h2>
            <p><?= htmlspecialchars($profile['email']) ?></p>
            <p>Membre depuis le <?= htmlspecialchars(date('d/m/Y', strtotime($profile['created_at']))) ?></p>
        </div>
    </div>

    <div class="profile-details">
        <h3>Informations détaillées</h3>
        <div class="detail-item">
            <strong>Nom d'utilisateur:</strong>
            <span><?= htmlspecialchars($profile['username']) ?></span>
        </div>
        <div class="detail-item">
            <strong>Rôle:</strong>
            <span><?= htmlspecialchars(ucfirst($profile['role'])) ?></span>
        </div>
        
        <?php if ($profile['role'] === 'etudiant'): ?>
            <div class="detail-item detail-item--stacked">
                <strong>Bio:</strong>
                <div class="bio-text"><?= nl2br(htmlspecialchars($profile['bio'] ?? 'Non spécifiée')) ?></div>
            </div>
            <div class="detail-item">
                <strong>Compétences:</strong>
                <?php if (!empty($profile['skills'])): ?>
                    <div class="skills-list">
                        <?php 
                        $skills = explode(',', $profile['skills']);
                        foreach ($skills as $skill) {
                            echo '<span class="skill-badge">' . htmlspecialchars(trim($skill)) . '</span>';
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <span>Aucune compétence ajoutée.</span>
                <?php endif; ?>
            </div>
            <div class="detail-item">
                <strong>CV:</strong>
                <?php if (!empty($profile['cv'])): ?>
                    <a href="/Sujet1/uploads/<?= htmlspecialchars($profile['cv']) ?>" target="_blank" rel="noopener">Voir / Télécharger</a>
                <?php else: ?>
                    <span>Non déposé</span>
                <?php endif; ?>
            </div>
        <?php elseif ($profile['role'] === 'entreprise'): ?>
            <div class="detail-item detail-item--stacked">
                <strong>Présentation (bio):</strong>
                <div class="bio-text"><?= nl2br(htmlspecialchars($profile['company_bio'] ?? 'Non renseignée')) ?></div>
            </div>
            <div class="detail-item">
                <strong>Site web:</strong>
                <?php if (!empty($profile['website'])): ?>
                    <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($profile['website']) ?></a>
                <?php else: ?>
                    <span>Non renseigné</span>
                <?php endif; ?>
            </div>
            <div class="detail-item">
                <strong>Téléphone:</strong>
                <span><?= htmlspecialchars($profile['company_phone'] ?? 'Non renseigné') ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
