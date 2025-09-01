<?php
require 'includes/db.php';
require 'includes/auth_header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez entrer une adresse e-mail valide.';
    } else {
        // Check if a user with this email exists
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate a secure token
            $token = bin2hex(random_bytes(50));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store the token in the database
            $insert_stmt = $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
            $insert_stmt->execute([$email, $token, $expires_at]);

            // For demonstration purposes, we will display the link here.
            // In a real application, you would send this link via email.
            $reset_link = "http://localhost/Sujet1/reset_password.php?token=" . $token;
            $message = 'Si un compte avec cet e-mail existe, un lien de réinitialisation a été généré. <br><br><strong>Cliquez ici pour réinitialiser :</strong> <a href="' . $reset_link . '">' . $reset_link . '</a>';
        } else {
            // Show a generic message to prevent user enumeration
            $message = 'Si un compte avec cet e-mail existe, un lien de réinitialisation a été généré.';
        }
    }
}
?>

<div class="card">
    <h2>Mot de passe oublié</h2>
    <p>Entrez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>

    <?php if ($message): ?>
        <div class="alert success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$message): // Hide form after submission ?>
    <form method="POST">
        <div class="form-group">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" required autofocus>
        </div>
        
        <button type="submit" class="btn-submit">Envoyer le lien</button>
    </form>
    <?php endif; ?>

    <div class="auth-switch">
        <p>Retour à la <a href="login.php">connexion</a></p>
    </div>
</div>

<?php require 'includes/auth_footer.php'; ?>
