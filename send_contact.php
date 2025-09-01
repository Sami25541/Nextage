<?php
// Public contact form handler: stores message in DB and redirects back with status
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require __DIR__ . '/includes/db.php';

function redirect_back(string $status = 'ok') {
    $anchor = '#contact';
    header('Location: /Sujet1/Accueil.php?contact=' . urlencode($status) . $anchor);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_back('invalid');
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    redirect_back('missing');
}

try {
    // Ensure table exists (safety net)
    $pdo->exec('CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_name VARCHAR(191) NOT NULL,
        sender_email VARCHAR(191) NOT NULL,
        subject VARCHAR(191) DEFAULT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $stmt = $pdo->prepare('INSERT INTO contact_messages (sender_name, sender_email, subject, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $subject !== '' ? $subject : null, $message]);
    redirect_back('ok');
} catch (Throwable $e) {
    redirect_back('error');
}


