<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Sujet1/login.php');
    exit();
}

// Handle marking messages as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $message_ids = $_POST['message_ids'] ?? [];
    if (!empty($message_ids)) {
        $placeholders = implode(',', array_fill(0, count($message_ids), '?'));
        $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id IN ($placeholders)");
        $stmt->execute($message_ids);
        $success_message = "Messages marqués comme lus.";
    }
}

// Fetch all contact messages
try {
    $stmt = $pdo->query('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC');
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des messages : " . $e->getMessage();
    $messages = [];
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="/Sujet1/css/admin_messages.css">

<div class="admin-header">
    <h1>Gestion des Messages de Contact</h1>
    <p>Consultez les messages envoyés via le formulaire de contact public.</p>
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

<?php if (empty($messages)): ?>
    <div class="alert info">Aucun message de contact pour le moment.</div>
<?php else: ?>
    <form method="POST" class="message-actions-form">
        <div class="messages-grid">
            <?php foreach ($messages as $message): ?>
                <div class="message-card <?= $message['is_read'] ? 'read' : 'unread' ?>">
                    <div class="message-header">
                        <h3><?= htmlspecialchars($message['subject'] ?: 'Sans sujet') ?></h3>
                        <span class="message-date"><?= date('d/m/Y H:i', strtotime($message['created_at'])) ?></span>
                    </div>
                    <p><strong>De:</strong> <?= htmlspecialchars($message['sender_name']) ?> (<?= htmlspecialchars($message['sender_email']) ?>)</p>
                    <div class="message-content">
                        <p><?= nl2br(htmlspecialchars($message['message'])) ?></p>
                    </div>
                    <?php if (!$message['is_read']): ?>
                        <div class="message-actions">
                            <input type="checkbox" name="message_ids[]" value="<?= $message['id'] ?>"> Marquer comme lu
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!empty(array_filter($messages, fn($m) => !$m['is_read']))): // Only show button if there are unread messages to mark ?>
            <button type="submit" name="mark_read" class="btn btn-primary mt-3">Marquer la sélection comme lue</button>
        <?php endif; ?>
    </form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
