<?php
// Admin – Homepage content manager
// - Guards access (admin only)
// - Edits key-value settings for homepage copy and contact info
// - Supports hero image upload and persists path in settings.hero_image
session_start();
include '../includes/db.php';

// Restrict access to admin only
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 'admin') {
	header('Location: /Sujet1/login.php');
	exit();
}

// Ensure settings table exists (admin safety net)
try {
	$pdo->exec('CREATE TABLE IF NOT EXISTS settings (
		`key` VARCHAR(191) PRIMARY KEY,
		`value` TEXT
	) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (Throwable $e) {
	// Surface error to admin UI
	$errorMessage = 'Erreur base de données (settings): ' . htmlspecialchars($e->getMessage());
}

// Expected editable keys on the homepage
$editableKeys = [
	'hero_title',
	'hero_subtitle',
	'hero_badge',
	'features_title',
	'features_subtitle',
	'stats_stagiaires',
	'stats_entreprises',
	'stats_satisfaction',
	'stats_note',
	'contact_email',
	'contact_phone',
	'contact_address'
];

// Save handler
$successMessage = '';
$errorMessage = '';
if (isset($_GET['status']) && $_GET['status'] === 'success') {
	$successMessage = 'Modifications enregistrées.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('REPLACE INTO settings (`key`, `value`) VALUES (?, ?)');
        foreach ($editableKeys as $key) {
            if (isset($_POST[$key])) {
                $value = trim((string)$_POST[$key]);
                $stmt->execute([$key, $value]);
            }
        }
        // Handle hero image upload
        if (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
            $tmpPath = $_FILES['hero_image']['tmp_name'];
            $f = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($f, $tmpPath);
            finfo_close($f);
            if (isset($allowed[$mime])) {
                $ext = $allowed[$mime];
                $uploadDir = __DIR__ . '/../uploads/hero';
                if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
                $filename = 'hero_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = $uploadDir . '/' . $filename;
                if (move_uploaded_file($tmpPath, $dest)) {
                    $public = '/Sujet1/uploads/hero/' . $filename;
                    $stmt->execute(['hero_image', $public]);
                }
            }
        }
        $pdo->commit();
        header('Location: /Sujet1/admin/accueil.php?status=success');
        exit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $errorMessage = 'Erreur lors de l\'enregistrement: ' . htmlspecialchars($e->getMessage());
    }
}

// Load current settings
$placeholders = rtrim(str_repeat('?,', count($editableKeys)), ',');
$stmtLoad = $pdo->prepare("SELECT `key`, `value` FROM settings WHERE `key` IN ($placeholders)");
$stmtLoad->execute($editableKeys);
$settings = [];
foreach ($stmtLoad->fetchAll(PDO::FETCH_ASSOC) as $row) {
	$settings[$row['key']] = $row['value'];
}

function setting(array $settings, string $key, string $default = ''): string {
	return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $default;
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="/Sujet1/css/admin_accueil.css">

<div class="admin-header">
	<h1>Gestion de la Page d'accueil</h1>
	<p>Modifiez ici les textes et chiffres affichés sur la page d'accueil publique.</p>
</div>

<?php if ($successMessage): ?>
    <div class="alert success"><?= $successMessage ?></div>
<?php endif; ?>
<?php if ($errorMessage): ?>
    <div class="alert error"><?= $errorMessage ?></div>
<?php endif; ?>

<div class="admin-card">
	<h2>Héro (bannière)</h2>
	<form method="post" class="form-grid" enctype="multipart/form-data">
		<label>
			<span>Titre principal</span>
			<input type="text" name="hero_title" value="<?= htmlspecialchars(setting($settings, 'hero_title', 'Votre passerelle vers le stage idéal')) ?>" required>
		</label>
		<label>
			<span>Sous-titre</span>
			<input type="text" name="hero_subtitle" value="<?= htmlspecialchars(setting($settings, 'hero_subtitle', 'Trouvez, postulez et gérez vos stages étudiants en toute simplicité.')) ?>" required>
		</label>
		<label>
			<span>Badge (texte image)</span>
			<input type="text" name="hero_badge" value="<?= htmlspecialchars(setting($settings, 'hero_badge', '+200 nouvelles offres cette semaine')) ?>" required>
		</label>
		<label>
			<span>Image du héro (JPG/PNG/WEBP)</span>
			<input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp">
			<small>Actuelle: <?= htmlspecialchars(setting($settings, 'hero_image', '/Sujet1/Images/hero-bg.jpg')) ?></small>
		</label>

		<h2>Section Fonctionnalités</h2>
		<label>
			<span>Titre de section</span>
			<input type="text" name="features_title" value="<?= htmlspecialchars(setting($settings, 'features_title', 'Nos Fonctionnalités')) ?>" required>
		</label>
		<label>
			<span>Sous-titre de section</span>
			<input type="text" name="features_subtitle" value="<?= htmlspecialchars(setting($settings, 'features_subtitle', 'Découvrez les outils qui font de NextAge la plateforme de référence pour les stages')) ?>" required>
		</label>

		<h2>Statistiques</h2>
		<div class="grid-2">
			<label>
				<span>Stagiaires (nombre)</span>
				<input type="text" name="stats_stagiaires" value="<?= htmlspecialchars(setting($settings, 'stats_stagiaires', '1,500+')) ?>" required>
			</label>
			<label>
				<span>Entreprises (nombre)</span>
				<input type="text" name="stats_entreprises" value="<?= htmlspecialchars(setting($settings, 'stats_entreprises', '200+')) ?>" required>
			</label>
			<label>
				<span>Taux de satisfaction</span>
				<input type="text" name="stats_satisfaction" value="<?= htmlspecialchars(setting($settings, 'stats_satisfaction', '95%')) ?>" required>
			</label>
			<label>
				<span>Note moyenne</span>
				<input type="text" name="stats_note" value="<?= htmlspecialchars(setting($settings, 'stats_note', '4.9/5')) ?>" required>
			</label>
		</div>

		<h2>Contact</h2>
		<label>
			<span>Email de contact</span>
			<input type="email" name="contact_email" value="<?= htmlspecialchars(setting($settings, 'contact_email', 'contact@nextage.tn')) ?>" required>
		</label>
		<label>
			<span>Téléphone</span>
			<input type="text" name="contact_phone" value="<?= htmlspecialchars(setting($settings, 'contact_phone', '+216 28880729')) ?>" required>
		</label>
		<label>
			<span>Adresse</span>
			<input type="text" name="contact_address" value="<?= htmlspecialchars(setting($settings, 'contact_address', "123 Rue de l'Innovation, 75000 Paris")) ?>" required>
		</label>

		<div class="form-actions">
			<button type="submit" class="btn-admin btn-admin-primary">Enregistrer</button>
		</div>
	</form>
</div>

<?php include '../includes/footer.php'; ?>


