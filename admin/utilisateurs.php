<?php
// Admin – Users list (read-only)
// - Guards access (admin only)
// - Lists all users with their role and registration date
session_start();
include '../includes/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Sujet1/login.php');
    exit();
}

$username = $_SESSION['username'];

// Fetch all users
try {
    $stmt = $pdo->prepare('SELECT * FROM users ORDER BY created_at DESC');
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des utilisateurs : " . $e->getMessage();
    $users = [];
}

include '../includes/header.php';
?>

<div class="admin-header">
    <h1>Gestion des Utilisateurs</h1>
    <p>Consultez et gérez les comptes des utilisateurs de la plateforme.</p>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2>Liste des utilisateurs</h2>
    <?php if (empty($users)): ?>
        <p>Aucun utilisateur enregistré.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nom d'utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Date d'inscription</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
