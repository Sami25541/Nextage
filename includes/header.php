<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Optional: DB for admin badges (unread messages)
// We keep this silent if DB is unavailable
if (!isset($pdo)) {
    $dbPath = __DIR__ . '/db.php';
    if (file_exists($dbPath)) {
        include $dbPath; // provides $pdo
    }
}
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($pdo)) {
    try {
        $unreadMessagesCount = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
        $recentMessages = $pdo->query('SELECT id, sender_name, subject, created_at FROM contact_messages ORDER BY is_read ASC, created_at DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Throwable $e) {
        $unreadMessagesCount = 0;
        $recentMessages = [];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestion de Stages</title>
    <link rel="stylesheet" href="/Sujet1/css/style.css">
    <link rel="stylesheet" href="/Sujet1/css/layout.css">
    <link rel="stylesheet" href="/Sujet1/css/auth.css">
    <?php
    // Conditionally load stylesheets based on role
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'entreprise'): ?>
        <link rel="stylesheet" href="/Sujet1/css/entreprise.css">
    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'etudiant'): ?>
        <link rel="stylesheet" href="/Sujet1/css/etudiant.css">
    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <link rel="stylesheet" href="/Sujet1/css/admin.css">
    <?php endif; ?>
</head>
<body>
<header class="navbar">
    <div class="navbar-left">
        <a href="/Sujet1/Accueil.php" class="logo">
            <img src="/Sujet1/Images/Logo.png" alt="NextAge" class="logo__img" />
        </a>
        <div class="nav-links">
            <?php
            if (isset($_SESSION['role'])) {
                $currentPage = basename($_SERVER['PHP_SELF']);
                if ($_SESSION['role'] === 'entreprise') {
                    $mesOffresClass = ($currentPage == 'mes_offres.php') ? 'active' : '';
                    $candidaturesClass = ($currentPage == 'candidatures.php') ? 'active' : '';
                    echo "<a href=\"/Sujet1/entreprise/mes_offres.php\" class=\"{$mesOffresClass}\">Mes Offres</a>";
                    echo "<a href=\"/Sujet1/entreprise/candidatures.php\" class=\"{$candidaturesClass}\">Candidatures</a>";
                } elseif ($_SESSION['role'] === 'etudiant') {
                    $offresClass = ($currentPage == 'offres.php') ? 'active' : '';
                    $mesCandidaturesClass = ($currentPage == 'mes_candidatures.php') ? 'active' : '';
                    echo "<a href=\"/Sujet1/etudiant/offres.php\" class=\"{$offresClass}\">Offres</a>";
                    echo "<a href=\"/Sujet1/etudiant/mes_candidatures.php\" class=\"{$mesCandidaturesClass}\">Mes Candidatures</a>";
                } elseif ($_SESSION['role'] === 'admin') {
                    $currentPage = basename($_SERVER['PHP_SELF']);
                    // Dropdowns with icons and arrow
                    echo '<div class="dropdown">';
                    echo '<button class="dropbtn" tabindex="0">Contenu <span class="arrow">▼</span></button>';
                    echo '<div class="dropdown-content">';
                    echo '<a href="/Sujet1/admin/index.php" class="' . (($currentPage == 'index.php') ? 'active' : '') . '">🏠 Dashboard</a>';
                    echo '<a href="/Sujet1/admin/accueil.php" class="' . (($currentPage == 'accueil.php') ? 'active' : '') . '">📋 Accueil</a>';
                    echo '<a href="/Sujet1/admin/features.php" class="' . (($currentPage == 'features.php') ? 'active' : '') . '">✨ Features</a>';
                    echo '<a href="/Sujet1/admin/testimonials.php" class="' . (($currentPage == 'testimonials.php') ? 'active' : '') . '">💬 Témoignages</a>';
                    echo '<a href="/Sujet1/admin/partners.php" class="' . (($currentPage == 'partners.php') ? 'active' : '') . '">🤝 Partenaires</a>';
                    echo '</div></div>';
                    echo '<div class="dropdown">';
                    echo '<button class="dropbtn" tabindex="0">Gestion <span class="arrow">▼</span></button>';
                    echo '<div class="dropdown-content">';
                    echo '<a href="/Sujet1/admin/valider_offres.php" class="' . (($currentPage == 'valider_offres.php') ? 'active' : '') . '">✅ Valider Offres</a>';
                    echo '<a href="/Sujet1/admin/utilisateurs.php" class="' . (($currentPage == 'utilisateurs.php') ? 'active' : '') . '">👤 Utilisateurs</a>';
                    echo '<a href="/Sujet1/admin/statistiques.php" class="' . (($currentPage == 'statistiques.php') ? 'active' : '') . '">📊 Statistiques</a>';
                    echo '</div></div>';
                }
            }
            ?>
        </div>
    </div>
    <div class="user-info">
        <?php if (isset($_SESSION['user_id']) && isset($_SESSION['username'])): ?>
            <span>Bonjour, <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="/Sujet1/profil.php" class="profile-button">Mon Profil</a>
            <a href="/Sujet1/logout.php" class="logout-button">Déconnexion</a>
        <?php else: ?>
            <a href="/Sujet1/login.php" class="logout-button">Connexion</a>
            <a href="/Sujet1/register.php" class="profile-button">Inscription</a>
        <?php endif; ?>
    </div>
</header>
<script>
// Dropdown open/close on click for admin navbar
(function(){
  var dropdowns = document.querySelectorAll('.navbar .dropdown');
  dropdowns.forEach(function(drop){
    var btn = drop.querySelector('.dropbtn');
    btn.addEventListener('click', function(e){
      e.preventDefault();
      // Ferme les autres dropdowns
      dropdowns.forEach(function(d){ if(d!==drop) d.classList.remove('open'); });
      drop.classList.toggle('open');
    });
  });
  // Ferme si on clique ailleurs
  document.addEventListener('click', function(e){
    if(!e.target.closest('.navbar .dropdown')){
      dropdowns.forEach(function(d){ d.classList.remove('open'); });
    }
  });
})();
</script>
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <button id="fabMessages" class="fab-messages" aria-label="Messages">
        <span class="fab-icon">✉️</span>
        <?php if (!empty($unreadMessagesCount)): ?><span class="fab-badge"><?= (int)$unreadMessagesCount ?></span><?php endif; ?>
    </button>
    <div id="fabPanel" class="fab-panel" aria-hidden="true">
        <div class="fab-panel-header">Messages récents</div>
        <div class="fab-panel-body">
            <?php if (!empty($recentMessages)): foreach ($recentMessages as $m): ?>
                <a class="fab-item" href="/Sujet1/admin/messages.php">
                    <div class="fab-item-title"><?= htmlspecialchars($m['sender_name']) ?> — <?= htmlspecialchars($m['subject'] ?: 'Sans sujet') ?></div>
                    <div class="fab-item-date"><?= htmlspecialchars(date('d/m H:i', strtotime($m['created_at']))) ?></div>
                </a>
            <?php endforeach; else: ?>
                <div class="fab-empty">Aucun nouveau message</div>
            <?php endif; ?>
        </div>
        <div class="fab-panel-footer"><a href="/Sujet1/admin/messages.php">Voir tous</a></div>
    </div>
    <script>
    (function(){
        var fab = document.getElementById('fabMessages');
        var panel = document.getElementById('fabPanel');
        function toggle(){ panel.classList.toggle('open'); panel.setAttribute('aria-hidden', panel.classList.contains('open') ? 'false' : 'true'); }
        function close(){ panel.classList.remove('open'); panel.setAttribute('aria-hidden','true'); }
        if(fab && panel){
            fab.addEventListener('click', function(e){ e.preventDefault(); toggle(); });
            document.addEventListener('keydown', function(e){ if(e.key==='Escape') close(); });
            document.addEventListener('click', function(e){ if(!panel.contains(e.target) && e.target !== fab) close(); });
        }
    })();
    </script>
<?php endif; ?>
<main class="<?php 
    if (isset($_SESSION['role'])) {
        switch ($_SESSION['role']) {
            case 'etudiant':
                echo 'etudiant-dashboard-container';
                break;
            case 'admin':
                echo 'admin-dashboard-container';
                break;
            case 'entreprise':
                echo 'entreprise-dashboard-container';
                break;
            default:
                echo 'dashboard-container';
                break;
        }
    } else {
        echo 'dashboard-container';
    }
?>">
