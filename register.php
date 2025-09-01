<?php
include 'includes/db.php';
$error = '';
$username = '';
$email = '';
$role = 'etudiant';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'etudiant';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } elseif (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (!in_array($role, ['etudiant', 'entreprise'], true)) {
        $error = "Rôle invalide.";
    } else {
        // Vérifier l'existence de l'email ou du nom d'utilisateur
        $checkStmt = $pdo->prepare('SELECT username, email FROM users WHERE email = ? OR username = ? LIMIT 1');
        $checkStmt->execute([$email, $username]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            if (strcasecmp($existing['email'], $email) === 0) {
                $error = "Cet email est déjà utilisé.";
            } elseif (strcasecmp($existing['username'], $username) === 0) {
                $error = "Ce nom d\'utilisateur est déjà pris.";
            }
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$username, $email, $hashed, $role]);
                header('Location: login.php');
                exit();
            } catch (PDOException $e) {
                // Message générique pour éviter d'afficher des détails sensibles
                $error = "Une erreur est survenue lors de l'inscription. Veuillez réessayer.";
            }
        }
    }
}
include 'includes/auth_header.php';
?>
<div class="card">
    <h2>Créer un Compte</h2>

    <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="form-group">
            <label for="username">Nom d'utilisateur</label>
            <input type="text" id="username" name="username" required value="<?= htmlspecialchars($username) ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars(strtolower($email)) ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="role">Je suis</label>
            <select id="role" name="role" required>
                <option value="etudiant" <?= $role === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                <option value="entreprise" <?= $role === 'entreprise' ? 'selected' : '' ?>>Entreprise</option>
            </select>
        </div>
        
        <button type="submit" class="btn-submit">S'inscrire</button>

        <div class="auth-switch">
            <p>Déjà un compte ? <a href="login.php">Se connecter</a></p>
        </div>
    </form>
</div>
<?php include 'includes/auth_footer.php'; ?>
