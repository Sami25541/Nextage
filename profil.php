<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';

// Inclure le fichier CSS spécifique au profil
echo '<link rel="stylesheet" href="/Sujet1/css/profil.css">';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /Sujet1/login.php');
    exit();
}

// Ensure CV column exists when reading profile (runtime-safe)
try { $pdo->query('SELECT cv FROM users LIMIT 1'); } catch (PDOException $e) { try { $pdo->exec('ALTER TABLE users ADD COLUMN cv VARCHAR(255) NULL'); } catch (PDOException $e2) {} }

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare('SELECT username, email, role, created_at, first_name, last_name, bio, skills, profile_picture, company_bio, website, company_phone, cv FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /Sujet1/login.php');
    exit();
}
?>

<div class="profile-container">
    <div class="profile-header">
        <h1>Mon Profil</h1>
    </div>

    <div class="profile-card">
                <?php
            $profile_pic_web_path = '/Sujet1/uploads/' . htmlspecialchars($user['profile_picture']);
            $profile_pic_server_path = __DIR__ . '/uploads/' . htmlspecialchars($user['profile_picture']);

            if (!empty($user['profile_picture']) && file_exists($profile_pic_server_path)) {
                $profile_pic_path = $profile_pic_web_path;
            } else {
                $profile_pic_path = '/Sujet1/uploads/default.png';
            }
        ?>
        <img src="<?= $profile_pic_path ?>" alt="Photo de profil" class="profile-picture">
        <div class="profile-info">
            <h2><?= htmlspecialchars($user['first_name'] ?? '') ?> <?= htmlspecialchars($user['last_name'] ?? '') ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p>Membre depuis le <?= htmlspecialchars(date('d/m/Y', strtotime($user['created_at']))) ?></p>
        </div>
    </div>

    <div class="profile-details">
        <h3>Informations détaillées</h3>
        <div class="detail-item">
            <strong>Nom d'utilisateur:</strong>
            <span><?= htmlspecialchars($user['username']) ?></span>
        </div>
        <div class="detail-item">
            <strong>Rôle:</strong>
            <span><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
        </div>
        
        <?php if ($user['role'] === 'etudiant'): ?>
            <div class="detail-item detail-item--stacked">
                <strong>Bio:</strong>
                <div class="bio-text"><?= nl2br(htmlspecialchars($user['bio'] ?? 'Non spécifiée')) ?></div>
            </div>
            <div class="detail-item">
                <strong>Compétences:</strong>
                <?php if (!empty($user['skills'])): ?>
                    <div class="skills-list">
                        <?php 
                        $skills = explode(',', $user['skills']);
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
                <?php if (!empty($user['cv'])): ?>
                    <a href="/Sujet1/uploads/<?= htmlspecialchars($user['cv']) ?>" target="_blank" rel="noopener">Voir / Télécharger</a>
                <?php else: ?>
                    <span>Non déposé</span>
                <?php endif; ?>
            </div>
        <?php elseif ($user['role'] === 'entreprise'): ?>
            <div class="detail-item detail-item--stacked">
                <strong>Présentation (bio):</strong>
                <div class="bio-text"><?= nl2br(htmlspecialchars($user['company_bio'] ?? 'Non renseignée')) ?></div>
            </div>
            <div class="detail-item">
                <strong>Site web:</strong>
                <?php if (!empty($user['website'])): ?>
                    <a href="<?= htmlspecialchars($user['website']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($user['website']) ?></a>
                <?php else: ?>
                    <span>Non renseigné</span>
                <?php endif; ?>
            </div>
            <div class="detail-item">
                <strong>Téléphone:</strong>
                <span><?= htmlspecialchars($user['company_phone'] ?? 'Non renseigné') ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="profile-actions">
        <a href="/Sujet1/parametres.php" class="btn-profile btn-primary">
Gérer le profil et le mot de passe
</a>
        <a href="/Sujet1/logout.php" class="btn-profile btn-danger">Déconnexion</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
