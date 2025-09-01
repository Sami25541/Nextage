<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';

// Inclure le fichier CSS spécifique aux paramètres
echo '<link rel="stylesheet" href="/Sujet1/css/parametres.css">';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /Sujet1/login.php');
    exit();
}

// Ensure entreprise profile columns exist (runtime-safe)
try { $pdo->query('SELECT company_bio, website, company_phone FROM users LIMIT 1'); }
catch (PDOException $e) {
    try { $pdo->exec('ALTER TABLE users ADD COLUMN company_bio TEXT NULL'); } catch (PDOException $e1) {}
    try { $pdo->exec('ALTER TABLE users ADD COLUMN website VARCHAR(255) NULL'); } catch (PDOException $e2) {}
    try { $pdo->exec('ALTER TABLE users ADD COLUMN company_phone VARCHAR(50) NULL'); } catch (PDOException $e3) {}
}

// Ensure student CV column exists (runtime-safe)
try { $pdo->query('SELECT cv FROM users LIMIT 1'); } catch (PDOException $e) { try { $pdo->exec('ALTER TABLE users ADD COLUMN cv VARCHAR(255) NULL'); } catch (PDOException $e2) {} }

$error = '';
$success = '';

// Traitement du formulaire de changement de photo de profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $target_dir = __DIR__ . '/uploads/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($_FILES['profile_picture']['tmp_name']);
        $max_size = 2 * 1024 * 1024; // 2MB

        if ($_FILES['profile_picture']['size'] > $max_size) {
            $error = 'Image trop volumineuse (max 2 Mo).';
        } elseif (in_array($file_type, $allowed_types)) {
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $new_filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                // Supprimer l'ancienne photo si elle existe
                try {
                    $stmt = $pdo->prepare('SELECT profile_picture FROM users WHERE id = ?');
                    $stmt->execute([$_SESSION['user_id']]);
                    $current = $stmt->fetch();
                    if ($current && !empty($current['profile_picture']) && $current['profile_picture'] !== 'default.png') {
                        $old_server_path = $target_dir . $current['profile_picture'];
                        if (is_file($old_server_path) && file_exists($old_server_path)) {
                            @unlink($old_server_path);
                        }
                    }
                } catch (PDOException $e) {
                    // Ignorer les erreurs de suppression
                }

                // Mettre à jour la base de données
                $stmt = $pdo->prepare('UPDATE users SET profile_picture = ? WHERE id = ?');
                $stmt->execute([$new_filename, $_SESSION['user_id']]);
                $success = 'Photo de profil mise à jour avec succès.';
            } else {
                $error = 'Erreur lors du téléchargement de l\'image.';
            }
        } else {
            $error = 'Type de fichier non autorisé. Veuillez choisir un fichier JPG, PNG ou GIF.';
        }
    } else {
        $error = 'Veuillez choisir un fichier à télécharger.';
    }
}

// Upload CV (étudiant)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_cv'])) {
    if ($_SESSION['role'] === 'etudiant') {
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
            $target_dir = __DIR__ . '/uploads/';
            if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }

            $allowed_ext = ['pdf','doc','docx'];
            $ext = strtolower(pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION));
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($ext, $allowed_ext)) {
                $error = 'CV non valide. Formats acceptés: PDF, DOC, DOCX.';
            } elseif ($_FILES['cv']['size'] > $max_size) {
                $error = 'CV trop volumineux (max 5 Mo).';
            } else {
                $new_filename = 'cv_user_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $target_file = $target_dir . $new_filename;
                if (move_uploaded_file($_FILES['cv']['tmp_name'], $target_file)) {
                    // Remove old CV
                    try {
                        $stmt = $pdo->prepare('SELECT cv FROM users WHERE id = ?');
                        $stmt->execute([$_SESSION['user_id']]);
                        $current = $stmt->fetch();
                        if ($current && !empty($current['cv'])) {
                            $old_server_path = $target_dir . $current['cv'];
                            if (is_file($old_server_path) && file_exists($old_server_path)) { @unlink($old_server_path); }
                        }
                    } catch (PDOException $e) {}

                    $stmt = $pdo->prepare('UPDATE users SET cv = ? WHERE id = ?');
                    $stmt->execute([$new_filename, $_SESSION['user_id']]);
                    $success = 'CV mis en ligne avec succès.';
                } else {
                    $error = 'Erreur lors du téléchargement du CV.';
                }
            }
        } else {
            $error = 'Veuillez sélectionner un fichier CV.';
        }
    }
}

// Delete CV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_cv'])) {
    if ($_SESSION['role'] === 'etudiant') {
        $target_dir = __DIR__ . '/uploads/';
        try {
            $stmt = $pdo->prepare('SELECT cv FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $current = $stmt->fetch();
            if ($current && !empty($current['cv'])) {
                $old_server_path = $target_dir . $current['cv'];
                if (is_file($old_server_path) && file_exists($old_server_path)) { @unlink($old_server_path); }
            }
            $stmt = $pdo->prepare('UPDATE users SET cv = NULL WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $success = 'CV supprimé avec succès.';
        } catch (PDOException $e) {
            $error = 'Impossible de supprimer le CV.';
        }
    }
}

// Traitement du formulaire de modification de profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    
    // Vérifier si le nom d'utilisateur ou l'email existe déjà
    $stmt = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?');
    $stmt->execute([$username, $email, $_SESSION['user_id']]);
    
    if ($stmt->fetch()) {
        $error = 'Le nom d\'utilisateur ou l\'email existe déjà.';
    } else {
        // Mettre à jour les informations de l'utilisateur
        $stmt = $pdo->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
        $stmt->execute([$username, $email, $_SESSION['user_id']]);
        
        $_SESSION['username'] = $username;
        $success = 'Profil mis à jour avec succès.';
    }
}

// Traitement du formulaire de modification de profil étudiant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student_profile'])) {
    if ($_SESSION['role'] === 'etudiant') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $bio = trim($_POST['bio']);
        $skills = trim($_POST['skills']);

        $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, bio = ?, skills = ? WHERE id = ?');
        $stmt->execute([$first_name, $last_name, $bio, $skills, $_SESSION['user_id']]);
        
        $success = 'Profil étudiant mis à jour avec succès.';
    }
}

// Traitement du formulaire de modification de profil entreprise
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_company_profile'])) {
    if ($_SESSION['role'] === 'entreprise') {
        $company_bio = trim($_POST['company_bio']);
        $website = trim($_POST['website']);
        $company_phone = trim($_POST['company_phone']);

        $stmt = $pdo->prepare('UPDATE users SET company_bio = ?, website = ?, company_phone = ? WHERE id = ?');
        $stmt->execute([$company_bio, $website, $company_phone, $_SESSION['user_id']]);

        $success = 'Profil entreprise mis à jour avec succès.';
    }
}

// Traitement du formulaire de changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Vérifier que les mots de passe correspondent
    if ($new_password !== $confirm_password) {
        $error = 'Les nouveaux mots de passe ne correspondent pas.';
    } else {
        // Vérifier la complexité du nouveau mot de passe
        $has_min_length = strlen($new_password) >= 8;
        $has_upper = preg_match('/[A-Z]/', $new_password);
        $has_lower = preg_match('/[a-z]/', $new_password);
        $has_digit = preg_match('/[0-9]/', $new_password);

        if (!($has_min_length && $has_upper && $has_lower && $has_digit)) {
            $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères, avec des lettres majuscules, minuscules et des chiffres.';
        } else {
            // Vérifier le mot de passe actuel
            $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($current_password, $user['password'])) {
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                
                $success = 'Mot de passe mis à jour avec succès.';
            } else {
                $error = 'Le mot de passe actuel est incorrect.';
            }
        }
    }
}

// Récupérer les informations actuelles de l'utilisateur
$stmt = $pdo->prepare('SELECT username, email, first_name, last_name, bio, skills, profile_picture, company_bio, website, company_phone, cv FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<div class="settings-container">
    <div class="settings-header">
        <h1>Paramètres du compte</h1>
    </div>
    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    


    <div class="settings-card">
        <form method="POST" enctype="multipart/form-data">
            <h3>Photo de profil</h3>
            <?php
            $profile_pic_web_path = '/Sujet1/uploads/' . htmlspecialchars($user['profile_picture'] ?? '');
            $profile_pic_server_path = __DIR__ . '/uploads/' . htmlspecialchars($user['profile_picture'] ?? '');
            if (!empty($user['profile_picture']) && file_exists($profile_pic_server_path)) {
                $profile_pic_path = $profile_pic_web_path;
            } else {
                $profile_pic_path = '/Sujet1/uploads/default.png';
            }
            ?>
            <div class="profile-picture-preview">
                <img src="<?= $profile_pic_path ?>" alt="Photo de profil actuelle">
            </div>
            <div class="form-group">
                <label for="profile_picture">Changer la photo de profil:</label>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/png, image/jpeg, image/gif">
            </div>
            <button type="submit" name="upload_picture" class="btn-submit">Télécharger</button>
        </form>
    </div>

    <div class="settings-card">
        <form method="POST" data-validate>
            <h3>Informations de profil</h3>
        <div class="form-group">
            <label for="username">Nom d'utilisateur:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
            <button type="submit" name="update_profile" class="btn-submit">Mettre à jour le profil</button>
        </form>
    </div>

    <?php if ($_SESSION['role'] === 'etudiant'): ?>
    <div class="settings-card">
        <form method="POST">
            <h3>Profil Étudiant</h3>
        <div class="form-group">
            <label for="first_name">Prénom:</label>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="last_name">Nom de famille:</label>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="bio">Bio (une courte présentation):</label>
            <textarea id="bio" name="bio" rows="4"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label for="skills">Compétences (séparées par des virgules):</label>
            <input type="text" id="skills" name="skills" value="<?= htmlspecialchars($user['skills'] ?? '') ?>" placeholder="Ex: PHP, HTML, CSS, JavaScript">
        </div>
            <button type="submit" name="update_student_profile" class="btn-submit">Mettre à jour le profil étudiant</button>
        </form>
    </div>

    <div class="settings-card">
        <form method="POST" enctype="multipart/form-data">
            <h3>Mon CV</h3>
            <?php if (!empty($user['cv'])): ?>
                <p>CV actuel: <a href="/Sujet1/uploads/<?= htmlspecialchars($user['cv']) ?>" target="_blank" rel="noopener">Voir / Télécharger</a></p>
                <button type="submit" name="delete_cv" class="btn-submit" style="background:#ef4444">Supprimer le CV</button>
                <div style="height:8px"></div>
            <?php endif; ?>
            <div class="form-group">
                <label for="cv">Téléverser un nouveau CV (PDF, DOC, DOCX, max 5 Mo):</label>
                <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx">
            </div>
            <button type="submit" name="upload_cv" class="btn-submit">Téléverser le CV</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'entreprise'): ?>
    <div class="settings-card">
        <form method="POST">
            <h3>Profil Entreprise</h3>
        <div class="form-group">
            <label for="company_bio">Présentation de l'entreprise (bio):</label>
            <textarea id="company_bio" name="company_bio" rows="4" placeholder="Décrivez votre entreprise, missions, valeurs..."><?= htmlspecialchars($user['company_bio'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label for="website">Site web:</label>
            <input type="url" id="website" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>" placeholder="https://votre-site.com">
        </div>
        <div class="form-group">
            <label for="company_phone">Téléphone entreprise:</label>
            <input type="text" id="company_phone" name="company_phone" value="<?= htmlspecialchars($user['company_phone'] ?? '') ?>" placeholder="Ex: +216 12 345 678">
        </div>
            <button type="submit" name="update_company_profile" class="btn-submit">Mettre à jour le profil entreprise</button>
        </form>
    </div>
    <?php endif; ?>
    
    <div class="settings-card">
        <form method="POST" data-validate>
            <h3>Changer de mot de passe</h3>
        <div class="form-group">
            <label for="current_password">Mot de passe actuel:</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="new_password">Nouveau mot de passe:</label>
            <input type="password" id="new_password" name="new_password" required>
            <div class="password-meter" aria-hidden="true"><div class="bar"></div></div>
            <small id="password-hint">Au moins 8 caractères, incluant majuscules, minuscules et chiffres.</small>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirmer le nouveau mot de passe:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
            <button type="submit" name="change_password" class="btn-submit">Changer le mot de passe</button>
        </form>
    </div>
    
    <a href="/Sujet1/profil.php" class="btn-cancel">Retour au profil</a>
</div>

<script>
(function(){
    var newPwd = document.getElementById('new_password');
    var meterBar = document.querySelector('.password-meter .bar');
    var fileInput = document.getElementById('profile_picture');
    var previewImg = document.querySelector('.profile-picture-preview img');
    function scorePassword(p){
        if(!p) return 0;
        var score = 0;
        if (p.length >= 8) score += 1;
        if (/[A-Z]/.test(p)) score += 1;
        if (/[a-z]/.test(p)) score += 1;
        if (/[0-9]/.test(p)) score += 1;
        if (/[^A-Za-z0-9]/.test(p)) score += 1;
        return Math.min(score, 5);
    }
    function renderMeter(){
        if (!newPwd || !meterBar) return;
        var s = scorePassword(newPwd.value);
        var pct = (s/5)*100;
        meterBar.style.width = pct + '%';
        meterBar.style.backgroundColor = pct < 40 ? '#ef4444' : (pct < 80 ? '#f59e0b' : '#10b981');
    }
    if (newPwd) newPwd.addEventListener('input', renderMeter);
    renderMeter();
    if (fileInput && previewImg) {
        fileInput.addEventListener('change', function(){
            var f = fileInput.files && fileInput.files[0];
            if (!f) return;
            var reader = new FileReader();
            reader.onload = function(e){ previewImg.src = e.target.result; };
            reader.readAsDataURL(f);
        });
    }
})();
</script>

<?php include 'includes/footer.php'; ?>
