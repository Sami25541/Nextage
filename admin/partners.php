<?php
// Admin – Homepage partners (logos)
// - Guards access (admin only)
// - Upload logos (PNG/JPG/WEBP), optional URL, display order
// - Toggle active and delete (with file removal)
session_start();
include '../includes/db.php';

// Restrict access to admin only
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 'admin') {
	header('Location: /Sujet1/login.php');
	exit();
}

// Ensure uploads directory exists
$uploadDir = __DIR__ . '/../uploads/partners';
if (!is_dir($uploadDir)) {
	@mkdir($uploadDir, 0775, true);
}

// Partners table is defined in sql/schema.sql

$errorMessage = '';
$successMessage = '';
if (isset($_GET['status']) && $_GET['status'] === 'ok') { $successMessage = 'Modifications enregistrées.'; }

// Handle add partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
	$name = trim((string)($_POST['name'] ?? ''));
	$url = trim((string)($_POST['url'] ?? ''));
	$displayOrder = (int)($_POST['display_order'] ?? 0);

	if ($name === '' || !isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
		$errorMessage = "Veuillez fournir un nom et un fichier logo valide.";
	} else {
		$allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
		$tmpPath = $_FILES['logo']['tmp_name'];
		$finfo = finfo_open(FILEINFO_MIME_TYPE);
		$mime = finfo_file($finfo, $tmpPath);
		finfo_close($finfo);

		if (!isset($allowed[$mime])) {
			$errorMessage = "Format d'image non supporté. Utilisez PNG, JPG ou WEBP.";
		} else {
			$ext = $allowed[$mime];
			$filename = 'partner_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
			$destPath = $uploadDir . '/' . $filename;
			$publicPath = '/Sujet1/uploads/partners/' . $filename;
            if (!@move_uploaded_file($tmpPath, $destPath)) {
				$errorMessage = "Échec de l'upload du fichier.";
			} else {
				$stmt = $pdo->prepare('INSERT INTO partners (name, url, image_path, display_order, is_active) VALUES (?, ?, ?, ?, 1)');
				$stmt->execute([$name, $url !== '' ? $url : null, $publicPath, $displayOrder]);
                header('Location: /Sujet1/admin/partners.php?status=ok');
                exit();
            }
		}
	}
}

// Handle delete partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
	$id = (int)($_POST['id'] ?? 0);
	if ($id > 0) {
		// Fetch image path to remove file
		$stmt = $pdo->prepare('SELECT image_path FROM partners WHERE id = ?');
		$stmt->execute([$id]);
		$img = $stmt->fetchColumn();
		$stmt = $pdo->prepare('DELETE FROM partners WHERE id = ?');
		$stmt->execute([$id]);
		if ($img) {
			$absolute = __DIR__ . '/../' . ltrim(parse_url($img, PHP_URL_PATH), '/');
			if (strpos($absolute, realpath(__DIR__ . '/..')) === 0 && file_exists($absolute)) {
				@unlink($absolute);
    }
		}
    	header('Location: /Sujet1/admin/partners.php?status=ok');
    	exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
	$id = (int)($_POST['id'] ?? 0);
	if ($id > 0) {
		$pdo->prepare('UPDATE partners SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    	header('Location: /Sujet1/admin/partners.php?status=success');
    	exit();
	}
}

// Fetch partners list
$stmt = $pdo->query('SELECT * FROM partners ORDER BY is_active DESC, display_order ASC, id DESC');
$partners = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="admin-header">
	<h1>Partenaires</h1>
	<p>Ajoutez, supprimez ou réorganisez les logos partenaires affichés sur la page d'accueil.</p>
</div>

<?php if ($successMessage): ?><div class="alert success"><?= htmlspecialchars($successMessage) ?></div><?php endif; ?>
<?php if ($errorMessage): ?><div class="alert error"><?= htmlspecialchars($errorMessage) ?></div><?php endif; ?>

<div class="admin-card">
	<h2>Ajouter un partenaire</h2>
	<form method="post" enctype="multipart/form-data" class="form-grid">
		<input type="hidden" name="action" value="add">
		<label><span>Nom</span><input type="text" name="name" required></label>
		<label><span>URL (optionnel)</span><input type="url" name="url" placeholder="https://exemple.com"></label>
		<label><span>Ordre d'affichage</span><input type="number" name="display_order" value="0"></label>
		<label><span>Logo (PNG/JPG/WEBP)</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label>
		<div class="form-actions"><button type="submit" class="btn-admin btn-admin-primary">Ajouter</button></div>
	</form>
</div>

<div class="admin-card">
	<h2>Liste des partenaires</h2>
	<div class="table">
		<div class="table-row table-header">
			<div>Logo</div>
			<div>Nom</div>
			<div>URL</div>
			<div>Ordre</div>
			<div>Actif</div>
			<div>Actions</div>
		</div>
		<?php foreach ($partners as $p): ?>
			<div class="table-row">
				<div><img src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" style="height:40px"></div>
				<div><?= htmlspecialchars($p['name']) ?></div>
				<div><?php if ($p['url']): ?><a href="<?= htmlspecialchars($p['url']) ?>" target="_blank" rel="noopener">Lien</a><?php else: ?>—<?php endif; ?></div>
				<div><?= (int)$p['display_order'] ?></div>
				<div><?= (int)$p['is_active'] ? 'Oui' : 'Non' ?></div>
				<div>
					<form method="post" style="display:inline-block">
						<input type="hidden" name="action" value="toggle">
						<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
						<button type="submit" class="btn-admin">Basculer</button>
					</form>
					<form method="post" onsubmit="return confirm('Supprimer ce partenaire ?');" style="display:inline-block">
						<input type="hidden" name="action" value="delete">
						<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
						<button type="submit" class="btn-admin">Supprimer</button>
					</form>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>

<?php include '../includes/footer.php'; ?>


