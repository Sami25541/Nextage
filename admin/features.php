<?php
// Admin – Homepage features (cards)
// - Guards access (admin only)
// - Inline CRUD: add, update, toggle, delete
// - Seeds defaults when empty for quick editing
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 'admin') {
	header('Location: /Sujet1/login.php');
	exit();
}

// Safety net: create table if missing so admin UI works out of the box
try {
	$pdo->exec('CREATE TABLE IF NOT EXISTS features (
		id INT AUTO_INCREMENT PRIMARY KEY,
		title VARCHAR(191) NOT NULL,
		description TEXT NOT NULL,
		icon VARCHAR(64) DEFAULT NULL,
		display_order INT DEFAULT 0,
		is_active TINYINT(1) DEFAULT 1,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (Throwable $e) {
	$error = 'Erreur base de données (features): ' . htmlspecialchars($e->getMessage());
}

// Features table is defined in sql/schema.sql

$success = '';
$error = '';
if (isset($_GET['status']) && $_GET['status'] === 'ok') { $success = 'Modifications enregistrées.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	if ($action === 'add') {
		$title = trim((string)($_POST['title'] ?? ''));
		$description = trim((string)($_POST['description'] ?? ''));
		$displayOrder = (int)($_POST['display_order'] ?? 0);
		$isActive = isset($_POST['is_active']) ? 1 : 0;
		if ($title === '' || $description === '') {
			$error = 'Titre et description sont requis.';
		} else {
			$stmt = $pdo->prepare('INSERT INTO features (title, description, display_order, is_active) VALUES (?, ?, ?, ?)');
			$stmt->execute([$title, $description, $displayOrder, $isActive]);
            $success = 'Feature ajoutée.';
		}
    } elseif ($action === 'delete') {
		$id = (int)($_POST['id'] ?? 0);
		if ($id > 0) {
			$stmt = $pdo->prepare('DELETE FROM features WHERE id = ?');
			$stmt->execute([$id]);
			$success = 'Feature supprimée.';
		}
    } elseif ($action === 'toggle') {
		$id = (int)($_POST['id'] ?? 0);
		if ($id > 0) {
			$pdo->prepare('UPDATE features SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            $success = 'Statut mis à jour.';
		}
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($id > 0 && $title !== '' && $description !== '') {
            $pdo->prepare('UPDATE features SET title = ?, description = ?, display_order = ?, is_active = ? WHERE id = ?')
                ->execute([$title, $description, $displayOrder, $isActive, $id]);
            $success = 'Feature mise à jour.';
        } else {
            $error = 'Champs requis manquants pour la mise à jour.';
        }
	}

    if ($error === '') {
        header('Location: /Sujet1/admin/features.php?status=ok');
        exit();
    }
}

// Seed defaults if table is empty so admin can edit immediately
$count = (int)$pdo->query('SELECT COUNT(*) FROM features')->fetchColumn();
if ($count === 0) {
    $seed = [
        ['Recherche Avancée', "Trouvez des offres de stage parfaitement adaptées à vos compétences grâce à notre moteur de recherche intelligent.", 1],
        ['Candidature Simplifiée', "Postulez en un clic et suivez vos demandes sur un tableau de bord intuitif et personnalisé.", 2],
        ['Suivi & Feedback', "Recevez des retours constructifs en temps réel pour faire évoluer votre parcours professionnel.", 3],
        ['Alertes Personnalisées', "Restez informé des nouvelles opportunités correspondant à votre profil grâce à nos notifications intelligentes.", 4],
        ['Gestion Multi-Plateforme', "Accédez à votre espace depuis n'importe quel appareil avec une synchronisation parfaite de vos données.", 5],
        ['Recommandations IA', "Bénéficiez de suggestions intelligentes basées sur votre profil et vos préférences pour optimiser vos chances.", 6],
    ];
    $stmtSeed = $pdo->prepare('INSERT INTO features (title, description, display_order, is_active) VALUES (?, ?, ?, 1)');
    foreach ($seed as [$t, $d, $o]) { $stmtSeed->execute([$t, $d, $o]); }
}

$features = $pdo->query('SELECT * FROM features ORDER BY is_active DESC, display_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="admin-header">
	<h1>Fonctionnalités (Features)</h1>
	<p>Gérez les cartes affichées dans la section Fonctionnalités.</p>
</div>

<?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="admin-card" style="position:relative; z-index:1;">
	<h2>Ajouter une fonctionnalité</h2>
    <form method="post" action="/Sujet1/admin/features.php" class="form-grid">
		<input type="hidden" name="action" value="add">
		<label><span>Titre</span><input type="text" name="title" required></label>
		<label><span>Description</span><input type="text" name="description" required></label>
		<label><span>Ordre</span><input type="number" name="display_order" value="0"></label>
		<label><input type="checkbox" name="is_active" checked> Actif</label>
		<div class="form-actions"><button type="submit" class="btn-admin btn-admin-primary">Ajouter</button></div>
	</form>
</div>

<div class="admin-card" style="position:relative; z-index:1;">
    <h2>Liste</h2>
    <div class="table table--features">
        <div class="table-row table-header">
            <div>Titre</div>
            <div>Description</div>
            <div>Ordre</div>
            <div>Actif</div>
            <div>Actions</div>
        </div>
        <?php foreach ($features as $f): ?>
            <form method="post" action="/Sujet1/admin/features.php" class="table-row">
                <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                <div><input type="text" name="title" value="<?= htmlspecialchars($f['title']) ?>" required></div>
                <div><input type="text" name="description" value="<?= htmlspecialchars($f['description']) ?>" required></div>
                <div><input type="number" name="display_order" value="<?= (int)$f['display_order'] ?>" style="width:80px"></div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <input type="checkbox" name="is_active" <?= (int)$f['is_active'] ? 'checked' : '' ?>>
                </div>
                <div style="display:flex;gap:8px;">
                    <button class="btn-admin btn-admin-primary" name="action" value="update" type="submit">Enregistrer</button>
                    <button class="btn-admin" name="action" value="toggle" type="submit">Basculer</button>
                    <button class="btn-admin" name="action" value="delete" type="submit" onclick="return confirm('Supprimer cette fonctionnalité ?');">Supprimer</button>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>


