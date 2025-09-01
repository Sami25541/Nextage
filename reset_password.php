<?php
require 'includes/db.php';
require 'includes/auth_header.php';

$error = '';
$message = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: login.php');
    exit();
}

// Check if the token is valid and not expired
$stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()');
$stmt->execute([$token]);
$reset_request = $stmt->fetch();

if (!$reset_request) {
    $error = 'Le lien de réinitialisation est invalide ou a expiré. Veuillez en demander un nouveau.';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];

        if (empty($password) || empty($password_confirm)) {
            $error = 'Veuillez remplir tous les champs.';
        } elseif ($password !== $password_confirm) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } else {
            // Update the user's password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
            $update_stmt->execute([$hashed_password, $reset_request['email']]);

            // Delete the used token
            $delete_stmt = $pdo->prepare('DELETE FROM password_resets WHERE token = ?');
            $delete_stmt->execute([$token]);

            $message = 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.';
        }
    }
}
?>

<div class="card">
    <h2>Réinitialiser le mot de passe</h2>

    <?php if ($message): ?>
        <div class="alert success"><?= $message ?></div>
        <div class="auth-switch">
            <p><a href="login.php">Aller à la page de connexion</a></p>
        </div>
    <?php elseif ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$message && !$error && $reset_request): ?>
    <form method="POST">
        <div class="form-group">
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="password_confirm">Confirmer le mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        <button type="submit" class="btn-submit">Réinitialiser</button>
    </form>
    <?php endif; ?>
</div>

<?php require 'includes/auth_footer.php'; ?>
