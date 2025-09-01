<?php
// Render dynamic features; fallback to static include if none
try {
    $stmtF = $pdo->query('SELECT title, description, icon FROM features WHERE is_active = 1 ORDER BY display_order ASC, id DESC');
    $features = $stmtF->fetchAll(PDO::FETCH_ASSOC);
    if (!$features) {
        include __DIR__ . '/home_features.php';
    } else {
        foreach ($features as $f) {
            $title = htmlspecialchars($f['title']);
            $desc = htmlspecialchars($f['description']);
            // For simplicity, we ignore custom icon and use a generic decorative icon
            ?>
            <article class="card">
                <div class="card__icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L2 7L12 12L22 7L12 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2 17L12 22L22 17" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2 12L12 17L22 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h3 class="card__title"><?= $title ?></h3>
                <p><?= $desc ?></p>
            </article>
            <?php
        }
    }
} catch (Throwable $e) {
    include __DIR__ . '/home_features.php';
}
?>


