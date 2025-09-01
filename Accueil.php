<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
include __DIR__ . '/includes/db.php';

// Load dynamic settings if available
$keys = [
	'hero_title', 'hero_subtitle', 'hero_badge',
	'features_title', 'features_subtitle',
	'stats_stagiaires', 'stats_entreprises', 'stats_satisfaction', 'stats_note',
	'contact_email', 'contact_phone', 'contact_address'
];
$placeholders = rtrim(str_repeat('?,', count($keys)), ',');
$stmt = $pdo->prepare("SELECT `key`, `value` FROM settings WHERE `key` IN ($placeholders)");
$stmt->execute($keys);
$settings = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
	$settings[$row['key']] = $row['value'];
}

function s(array $settings, string $key, string $default = ''): string {
	return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $default;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>NextAge – Plateforme de gestion de stages</title>
	<link rel="stylesheet" href="/Sujet1/css/style.css">
</head>
<body>
	<header class="site-header">
		<div class="wrapper navbar">
			<a href="/Sujet1/Accueil.php" class="logo">
				<img src="/Sujet1/Images/Logo.png" alt="Logo" class="logo__img" />
			</a>
			<nav class="nav-links">
				<a href="/Sujet1/Accueil.php">Accueil</a>
				<a href="#features">Fonctionnalités</a>
				<a href="#testimonials">Témoignages</a>
				<a href="#contact">Contact</a>
				<?php if (isset($_SESSION['user_id'])): ?>
					<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'etudiant'): ?>
						<a href="/Sujet1/etudiant/offres.php">Mon espace</a>
					<?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'entreprise'): ?>
						<a href="/Sujet1/entreprise/mes_offres.php">Mon espace</a>
					<?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
						<a href="/Sujet1/admin/index.php">Dashboard</a>
						<a href="/Sujet1/admin/accueil.php">Gérer Accueil</a>
					<?php endif; ?>
					<a href="/Sujet1/profil.php">Profil</a>
					<a href="/Sujet1/logout.php">Déconnexion</a>
				<?php else: ?>
					<a href="/Sujet1/login.php">Connexion</a>
					<a href="/Sujet1/register.php">Inscription</a>
				<?php endif; ?>
			</nav>
		</div>
		
	</header>

	<section class="hero">
		<div class="hero__container wrapper">
			<div class="hero__text">
				<h1 class="hero__title"><?= htmlspecialchars(s($settings, 'hero_title', 'Votre passerelle vers le stage idéal')) ?></h1>
				<p class="hero__subtitle"><?= htmlspecialchars(s($settings, 'hero_subtitle', 'Trouvez, postulez et gérez vos stages étudiants en toute simplicité.')) ?></p>
				<div class="hero__actions">
					<a href="/Sujet1/register.php" class="btn btn--primary">Je m'inscris</a>
					<a href="#features" class="btn btn--secondary">Découvrir les fonctionnalités</a>
				</div>
			</div>
            <div class="hero__media">
                <img src="<?= htmlspecialchars(s($settings, 'hero_image', '/Sujet1/Images/hero-bg.jpg')) ?>" alt="Étudiants travaillant ensemble" />
				<div class="media-badge"><?= htmlspecialchars(s($settings, 'hero_badge', '+200 nouvelles offres cette semaine')) ?></div>
			</div>
		</div>
	</section>

	<section class="features" id="features">
		<div class="wrapper">
			<h2 class="section-title"><?= htmlspecialchars(s($settings, 'features_title', 'Nos Fonctionnalités')) ?></h2>
			<p class="section-subtitle"><?= htmlspecialchars(s($settings, 'features_subtitle', 'Découvrez les outils qui font de NextAge la plateforme de référence pour les stages')) ?></p>
            <div class="features-grid">
                <?php include __DIR__ . '/includes/home_features_dynamic.php'; ?>
            </div>
		</div>
	</section>

	<section class="stats" id="stats">
		<div class="wrapper">
			<div class="stats-grid">
				<div class="stat"><div class="stat__number"><?= htmlspecialchars(s($settings, 'stats_stagiaires', '1,500+')) ?></div><div class="stat__label">Stagiaires</div></div>
				<div class="stat"><div class="stat__number"><?= htmlspecialchars(s($settings, 'stats_entreprises', '200+')) ?></div><div class="stat__label">Entreprises</div></div>
				<div class="stat"><div class="stat__number"><?= htmlspecialchars(s($settings, 'stats_satisfaction', '95%')) ?></div><div class="stat__label">Taux de satisfaction</div></div>
				<div class="stat"><div class="stat__number"><?= htmlspecialchars(s($settings, 'stats_note', '4.9/5')) ?></div><div class="stat__label">Note moyenne</div></div>
			</div>
		</div>
	</section>

	<?php include __DIR__ . '/includes/home_partners_and_contact.php'; ?>

	<footer class="site-footer">
		<div class="wrapper">
			<div class="footer-content">
				<div class="footer-about">
					<a href="/Sujet1/Accueil.php" class="footer-logo">
						<img src="/Sujet1/Images/Logo.png" alt="NextAge" class="footer-logo__img" />
					</a>
					<p>Votre passerelle vers le stage idéal. Nous connectons les étudiants aux meilleures opportunités de stage.</p>
				</div>
				<div class="footer-links">
					<h4>Liens rapides</h4>
					<ul>
						<li><a href="#">Accueil</a></li>
						<li><a href="#features">Fonctionnalités</a></li>
						<li><a href="#testimonials">Témoignages</a></li>
						<li><a href="#contact">Contact</a></li>
					</ul>
				</div>
				<div class="footer-social">
					<h4>Suivez-nous</h4>
					<div class="social-links">
						<a href="#" aria-label="Facebook"></a>
						<a href="#" aria-label="Twitter"></a>
						<a href="#" aria-label="LinkedIn"></a>
						<a href="#" aria-label="Instagram"></a>
					</div>
				</div>
			</div>
			<div class="footer-bottom">
				<p>© 2025 NextAge · Tous droits réservés</p>
			</div>
		</div>
	</footer>
</body>
</html>


