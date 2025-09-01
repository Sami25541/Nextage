<?php /* Partners and Contact - dynamic */ ?>
<section class="testimonials" id="testimonials">
    <div class="wrapper">
        <h2 class="section-title">Ce que disent nos utilisateurs</h2>
        <div class="testimonials-grid">
            <?php
            try {
                $stmtT = $pdo->query('SELECT author_name, author_title, content FROM testimonials WHERE is_active = 1 ORDER BY display_order ASC, id DESC');
                $testimonials = $stmtT->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) { $testimonials = []; }

            if ($testimonials && count($testimonials) > 0):
                foreach ($testimonials as $t):
                    $name = htmlspecialchars($t['author_name']);
                    $title = htmlspecialchars($t['author_title'] ?? '');
                    $content = htmlspecialchars($t['content']);
            ?>
                <div class="testimonial">
                    <div class="testimonial__content">
                        <p>"<?= $content ?>"</p>
                    </div>
                    <div class="testimonial__author">
                        <div class="author__avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" fill="currentColor"/>
                                <path d="M12 14C7.58172 14 4 17.5817 4 22H20C20 17.5817 16.4183 14 12 14Z" fill="currentColor"/>
                            </svg>
                        </div>
                        <div class="author__info">
                            <h4><?= $name ?></h4>
                            <?php if ($title !== ''): ?><p><?= $title ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="testimonial"><div class="testimonial__content"><p>"Grâce à NextAge, j'ai trouvé un stage parfaitement adapté à mon profil. La plateforme est intuitive et efficace !"</p></div><div class="testimonial__author"><div class="author__avatar"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" fill="currentColor"/><path d="M12 14C7.58172 14 4 17.5817 4 22H20C20 17.5817 16.4183 14 12 14Z" fill="currentColor"/></svg></div><div class="author__info"><h4>Marie D.</h4><p>Étudiante en Informatique</p></div></div></div>
                <div class="testimonial"><div class="testimonial__content"><p>"Une excellente solution pour les entreprises qui cherchent des stagiaires motivés. Nous avons trouvé des profils de grande qualité."</p></div><div class="testimonial__author"><div class="author__avatar"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" fill="currentColor"/><path d="M12 14C7.58172 14 4 17.5817 4 22H20C20 17.5817 16.4183 14 12 14Z" fill="currentColor"/></svg></div><div class="author__info"><h4>Thomas L.</h4><p>Responsable RH, TechCorp</p></div></div></div>
            <?php endif; ?>
        </div>
    </div>
    </section>

<?php
// Load partners dynamically and render either the logos section or a CTA-only fallback
try {
    $stmtPartners = $pdo->query('SELECT name, url, image_path FROM partners WHERE is_active = 1 ORDER BY display_order ASC, id DESC');
    $rows = $stmtPartners->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $rows = []; }

if ($rows && count($rows) > 0): ?>
<section class="partners" id="partners">
	<div class="wrapper">
		<h2 class="section-title">Nos Partenaires de Confiance</h2>
		<p class="section-subtitle">Ils nous font confiance pour connecter les talents de demain avec les entreprises innovantes</p>
		<div class="partners-grid">
			<?php foreach ($rows as $row):
				$name = htmlspecialchars($row['name']);
				$url = $row['url'] ? htmlspecialchars($row['url']) : '';
				$img = htmlspecialchars($row['image_path']);
			?>
				<div class="partenaire">
					<?php if ($url): ?><a href="<?= $url ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
						<img src="<?= $img ?>" alt="<?= $name ?>" class="logo-partenaire">
					<?php if ($url): ?></a><?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="partners-cta">
			<p>Vous souhaitez devenir partenaire ?</p>
			<a href="#contact" class="btn btn--secondary">Nous Contacter</a>
		</div>
	</div>
</section>
<?php else: ?>
<section class="partners" id="partners">
	<div class="wrapper">
		<h2 class="section-title">Devenir partenaire ?</h2>
		<p class="section-subtitle">Vous souhaitez être affiché ici ? Contactez-nous.</p>
		<div class="partners-cta">
			<a href="#contact" class="btn btn--secondary">Nous Contacter</a>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="contact" id="contact">
	<div class="wrapper">
		<div class="contact-container">
			<div class="contact-info">
				<h2 class="section-title">Contactez-nous</h2>
				<p>Des questions ou envie de collaborer (étudiants, entreprises, partenaires) ? Notre équipe est à votre écoute.</p>
				<div class="contact-details">
					<div class="contact-item"><span><?= htmlspecialchars(s($settings, 'contact_email', 'contact@nextage.tn')) ?></span></div>
					<div class="contact-item"><span><?= htmlspecialchars(s($settings, 'contact_phone', '+216 28880729')) ?></span></div>
					<div class="contact-item"><span><?= htmlspecialchars(s($settings, 'contact_address', "123 Rue de l'Innovation, 75000 Paris")) ?></span></div>
				</div>
			</div>
            <form class="contact-form" method="post" action="/Sujet1/send_contact.php">
                <div class="form-group"><input type="text" name="name" placeholder="Votre nom" required></div>
                <div class="form-group"><input type="email" name="email" placeholder="Votre email" required></div>
                <div class="form-group"><input type="text" name="subject" placeholder="Sujet"></div>
                <div class="form-group"><textarea name="message" placeholder="Votre message" rows="5" required></textarea></div>
                <button type="submit" class="btn btn--primary">Envoyer le message</button>
            </form>
		</div>
	</div>
</section>


