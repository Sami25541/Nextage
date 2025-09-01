<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nextage - Authentification</title>
    <link rel="stylesheet" href="/Sujet1/css/style.css">
    <link rel="stylesheet" href="/Sujet1/css/auth.css">
</head>
<body class="auth-page">
    <?php $currentPage = basename($_SERVER['PHP_SELF'] ?? ''); ?>
    <?php if (!in_array($currentPage, ['login.php', 'register.php'])): ?>
    <div class="auth-topbar">
        <a href="/Sujet1/login.php" class="btn btn--secondary">Se connecter</a>
        <a href="/Sujet1/register.php" class="btn btn--primary">S'inscrire</a>
    </div>
    <?php endif; ?>
    <div class="auth-container">
        <a href="/Sujet1/Accueil.php" class="auth-logo">
            <img src="/Sujet1/Images/logo.png" alt="Nextage Logo">
        </a>
