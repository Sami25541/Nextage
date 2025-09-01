<?php
// Admin – Homepage testimonials
// - Guards access (admin only)
// - Inline CRUD: add, update, toggle, delete
// - Seeds defaults when empty; homepage renders dynamically from DB
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 'admin') {
	header('Location: /Sujet1/login.php');
	exit();
}

// Safety net: ensure table exists
try {
	$pdo->exec('CREATE TABLE IF NOT EXISTS testimonials (
		id INT AUTO_INCREMENT PRIMARY KEY,
		author_name VARCHAR(191) NOT NULL,
		author_title VARCHAR(191) DEFAULT NULL,
		content TEXT NOT NULL,
		display_order INT DEFAULT 0,
		is_active TINYINT(1) DEFAULT 1,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (Throwable $e) {
	$error = 'Erreur base de données (testimonials): ' . htmlspecialchars($e->getMessage());
}

// Testimonials table is defined in sql/schema.sql

$success = '';
$error = '';
if (isset($_GET['status']) && $_GET['status'] === 'success') { $success = 'Modifications enregistrées.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	if ($action === 'add') {
		$name = trim((string)($_POST['author_name'] ?? ''));
		$title = trim((string)($_POST['author_title'] ?? ''));
		$content = trim((string)($_POST['content'] ?? ''));
		$order = (int)($_POST['display_order'] ?? 0);
		$isActive = isset($_POST['is_active']) ? 1 : 0;
		if ($name === '' || $content === '') {
			$error = 'Nom et contenu sont requis.';
		} else {
			$pdo->prepare('INSERT INTO testimonials (author_name, author_title, content, display_order, is_active) VALUES (?, ?, ?, ?, ? )')
				->execute([$name, $title !== '' ? $title : null, $content, $order, $isActive]);
            $success = 'Témoignage ajouté.';
		}
	} elseif ($action === 'delete') {
		$id = (int)($_POST['id'] ?? 0);
		if ($id > 0) {
			$pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
			$success = 'Témoignage supprimé.';
		}
    } elseif ($action === 'toggle') {
		$id = (int)($_POST['id'] ?? 0);
		if ($id > 0) {
			$pdo->prepare('UPDATE testimonials SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            $success = 'Statut mis à jour.';
		}
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['author_name'] ?? ''));
        $title = trim((string)($_POST['author_title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $order = (int)($_POST['display_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($id > 0 && $name !== '' && $content !== '') {
            $pdo->prepare('UPDATE testimonials SET author_name = ?, author_title = ?, content = ?, display_order = ?, is_active = ? WHERE id = ?')
                ->execute([$name, $title !== '' ? $title : null, $content, $order, $isActive, $id]);
            $success = 'Témoignage mis à jour.';
        } else {
            $error = 'Champs requis manquants pour la mise à jour.';
        }
	}

    if ($error === '') {
        header('Location: /Sujet1/admin/testimonials.php?status=ok');
        exit();
    }
}

// Seed defaults if empty
$countT = (int)$pdo->query('SELECT COUNT(*) FROM testimonials')->fetchColumn();
if ($countT === 0) {
    $seedT = [
        ['Marie D.', 'Étudiante en Informatique', "Grâce à NextAge, j'ai trouvé un stage parfaitement adapté à mon profil. La plateforme est intuitive et efficace !", 1],
        ['Thomas L.', 'Responsable RH, TechCorp', "Une excellente solution pour les entreprises qui cherchent des stagiaires motivés. Nous avons trouvé des profils de grande qualité.", 2],
    ];
    $stmtSeedT = $pdo->prepare('INSERT INTO testimonials (author_name, author_title, content, display_order, is_active) VALUES (?, ?, ?, ?, 1)');
    foreach ($seedT as [$n, $t, $c, $o]) { $stmtSeedT->execute([$n, $t, $c, $o]); }
}

$rows = $pdo->query('SELECT * FROM testimonials ORDER BY is_active DESC, display_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="admin-header">
	<h1>Témoignages</h1>
	<p>Gérez les témoignages affichés sur la page d'accueil.</p>
</div>

<?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="admin-card" style="position:relative; z-index:1;">
	<h2>Ajouter un témoignage</h2>
    <form method="post" action="/Sujet1/admin/testimonials.php" class="form-grid">
		<input type="hidden" name="action" value="add">
		<label><span>Nom</span><input type="text" name="author_name" required></label>
		<label><span>Intitulé (optionnel)</span><input type="text" name="author_title" placeholder="Étudiant, RH, etc."></label>
		<label><span>Contenu</span><textarea name="content" rows="3" required></textarea></label>
		<label><span>Ordre</span><input type="number" name="display_order" value="0"></label>
		<label><input type="checkbox" name="is_active" checked> Actif</label>
		<div class="form-actions"><button type="submit" class="btn-admin btn-admin-primary">Ajouter</button></div>
	</form>
</div>

<div class="admin-card" style="position:relative; z-index:1;">
	<h2>Liste</h2>
    <div class="table table--testimonials">
    <div class="table-row table-header">
        <div>Auteur</div>
        <div>Intitulé</div>
        <div>Contenu</div>
        <div>Ordre</div>
        <div>Actif</div>
        <div>Actions</div>
    </div>
    <?php foreach ($rows as $t): ?>
        <form method="post" action="/Sujet1/admin/testimonials.php" class="table-row">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <div><input type="text" name="author_name" value="<?= htmlspecialchars($t['author_name']) ?>" required></div>
            <div><input type="text" name="author_title" value="<?= htmlspecialchars($t['author_title'] ?? '') ?>"></div>
            <div><textarea name="content" rows="2" required><?= htmlspecialchars($t['content']) ?></textarea></div>
            <div><input type="number" name="display_order" value="<?= (int)$t['display_order'] ?>" style="width:80px"></div>
            <div style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="is_active" <?= (int)$t['is_active'] ? 'checked' : '' ?>></div>
            <div style="display:flex;gap:8px;">
                <button class="btn-admin btn-admin-primary" name="action" value="update" type="submit">Enregistrer</button>
                <button class="btn-admin" name="action" value="toggle" type="submit">Basculer</button>
                <button class="btn-admin" name="action" value="delete" type="submit" onclick="return confirm('Supprimer ce témoignage ?');">Supprimer</button>
            </div>
        </form>
    <?php endforeach; ?>
	</div>
</div>

<?php include '../includes/footer.php'; ?>


