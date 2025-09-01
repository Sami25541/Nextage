<?php
session_start();
include 'includes/db.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    if ($role === 'etudiant') {
        header('Location: /Sujet1/etudiant/offres.php');
    } elseif ($role === 'entreprise') {
        header('Location: /Sujet1/entreprise/mes_offres.php');
    } else {
        header('Location: /Sujet1/admin/valider_offres.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            
            // Simple redirection based on role after login
            if ($user['role'] === 'etudiant') {
                header('Location: /Sujet1/etudiant/offres.php');
            } elseif ($user['role'] === 'entreprise') {
                header('Location: /Sujet1/entreprise/mes_offres.php');
            } else {
                header('Location: /Sujet1/admin/valider_offres.php');
            }
            exit();
        } else {
            $error = 'Identifiants incorrects. Veuillez réessayer.';
        }
    }
}

include 'includes/auth_header.php';
?>

<div class="card">
    <h2>Connexion</h2>

    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="form-group">
            <label for="username">Nom d'utilisateur</label>
            <input type="text" id="username" name="username" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>
            <div class="forgot-password-link">
                <a href="forgot_password.php">Mot de passe oublié ?</a>
            </div>
        </div>
        
        <button type="submit" class="btn-submit">Se connecter</button>

        <div class="auth-switch">
            <p>Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
        </div>
    </form>
</div>

<?php include 'includes/auth_footer.php'; ?>
