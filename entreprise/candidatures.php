<?php
session_start();
include '../includes/db.php';

@require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;



// Check if user is logged in and is an entreprise
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'entreprise') {
    header('Location: /Sujet1/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Ensure interview_at column exists (runtime-safe)
try {
    $pdo->query('SELECT interview_at FROM candidatures LIMIT 1');
} catch (PDOException $e) {
    try { $pdo->exec('ALTER TABLE candidatures ADD COLUMN interview_at DATETIME NULL DEFAULT NULL'); } catch (PDOException $e2) { /* ignore */ }
}

// Fetch candidatures for entreprise's offers
try {
    $stmt = $pdo->prepare('
        SELECT c.*, o.titre as offre_titre, u.username as etudiant_nom, u.id as etudiant_id 
        FROM candidatures c 
        JOIN offres o ON c.offre_id = o.id 
        JOIN users u ON c.etudiant_id = u.id 
        WHERE o.entreprise_id = ? 
        ORDER BY c.date_candidature DESC
    ');
    $stmt->execute([$user_id]);
    $candidatures = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des candidatures : " . $e->getMessage();
    $candidatures = [];
}

// Handle application status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $candidature_id = intval($_POST['candidature_id']);
    $new_status = $_POST['new_status'];
    $interview_at = isset($_POST['interview_at']) && $_POST['interview_at'] !== '' ? $_POST['interview_at'] : null;
    
    if (in_array($new_status, ['acceptee', 'refusee'])) {
        try {
            if ($interview_at !== null && $new_status === 'acceptee') {
                $stmt = $pdo->prepare('UPDATE candidatures SET statut = ?, interview_at = ? WHERE id = ?');
                $stmt->execute([$new_status, $interview_at, $candidature_id]);
                
                // Fetch candidate email and offer title for notification
                $stmtInfo = $pdo->prepare('SELECT u.email as etudiant_email, u.username as etudiant_nom, o.titre as offre_titre, ent.username as entreprise_nom, ent.email as entreprise_email FROM candidatures c JOIN users u ON c.etudiant_id = u.id JOIN offres o ON c.offre_id = o.id JOIN users ent ON o.entreprise_id = ent.id WHERE c.id = ?');
                $stmtInfo->execute([$candidature_id]);
                $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

                if ($info && $info['etudiant_email']) {
                    $toEmail = $info['etudiant_email'];
                    $etudiantNom = isset($info['etudiant_nom']) ? $info['etudiant_nom'] : '';
                    $offreTitre = $info['offre_titre'];

                    try {
                        $mailer = new PHPMailer(true);
                        $mailer->CharSet = 'UTF-8';
                        $mailer->isSMTP();
                        // Gmail SMTP config (replace with your real credentials)
                        $mailer->Host       = 'smtp.gmail.com';
                        $mailer->SMTPAuth   = true;
                        $mailer->Username   = 'sami.mnejja@aiesec.net';
                        $mailer->Password   = 'xgvawuwxwjimkgqy'; // App Password for sami.mnejja@aiesec.net
                        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mailer->Port       = 587;

                        $entrepriseEmail = isset($info['entreprise_email']) && filter_var($info['entreprise_email'], FILTER_VALIDATE_EMAIL) ? $info['entreprise_email'] : 'sami.mnejja@aiesec.net';
                        $entrepriseNom = isset($info['entreprise_nom']) && $info['entreprise_nom'] !== '' ? $info['entreprise_nom'] : 'Plateforme Recrutement';

                        $mailer->setFrom($entrepriseEmail, $entrepriseNom);
                        $mailer->addAddress($toEmail, $etudiantNom);
                        $mailer->addReplyTo($entrepriseEmail, $entrepriseNom);

                        // Restore: styled HTML email with embedded logo and optional meeting link
                        $logoPath = __DIR__ . '/../Images/Logo.png';
                        if (file_exists($logoPath)) {
                            $mailer->addEmbeddedImage($logoPath, 'app_logo', 'Logo.png');
                        }

                        $meetingLink = '';
                        $dateStr = htmlspecialchars(date('d/m/Y H:i', strtotime($interview_at)));
                        $safeNom = htmlspecialchars($etudiantNom ?: 'Candidat');
                        $safeOffre = htmlspecialchars($offreTitre);

                        $mailer->isHTML(true);
                        $mailer->Subject = "Convocation à un entretien";

                        $ctaHtml = $meetingLink !== ''
                            ? '<a href="' . htmlspecialchars($meetingLink) . '" style="display:inline-block;padding:12px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600" target="_blank">Rejoindre la réunion</a>'
                            : '';

                        $mailer->Body =
                            '<div style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f6f8fb;padding:24px">'
                            .  '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.06);overflow:hidden">'
                            .    '<tr><td style="padding:20px 24px;background:#0f172a">'
                            .       (file_exists($logoPath) ? '<img src="cid:app_logo" alt="Logo" height="38" style="vertical-align:middle">' : '<span style="color:#fff;font-weight:700;font-size:18px">NextAge</span>')
                            .    '</td></tr>'
                            .    '<tr><td style="padding:24px 24px 8px 24px">'
                            .       '<h2 style="margin:0 0 12px 0;color:#0f172a;font-size:20px">Bonjour ' . $safeNom . ',</h2>'
                            .       '<p style="margin:0 0 12px 0;color:#334155;line-height:1.5">Votre candidature pour l\'offre <b>' . $safeOffre . '</b> a été acceptée.</p>'
                            .       '<p style="margin:0 0 16px 0;color:#334155;line-height:1.5">L\'entretien est prévu le <b>' . $dateStr . '</b>.</p>'
                            .       ($ctaHtml !== '' ? '<div style="margin:18px 0">' . $ctaHtml . '</div>' : '')
                            .       '<p style="margin:16px 0 0 0;color:#64748b;font-size:13px">Si vous avez un empêchement, merci de répondre à ce message pour proposer un autre créneau.</p>'
                            .    '</td></tr>'
                            .    '<tr><td style="padding:16px 24px;background:#f1f5f9;color:#475569;font-size:12px">'
                            .       'Cordialement,<br>L’équipe Recrutement'
                            .    '</td></tr>'
                            .  '</table>'
                            .'</div>';

                        $mailer->AltBody =
                            'Bonjour ' . ($etudiantNom ?: 'Candidat') . "\n\n"
                            . 'Votre candidature pour l\'offre ' . $offreTitre . " a été acceptée.\n"
                            . "L'entretien est prévu le " . date('d/m/Y H:i', strtotime($interview_at)) . "\n\n"
                            . ($meetingLink !== '' ? ('Lien de réunion: ' . $meetingLink . "\n\n") : '')
                            . "Cordialement,\nL’équipe Recrutement";

                        $mailer->send();
                    } catch (Exception $e) {
                        error_log('PHPMailer error: ' . $e->getMessage());
                        $error_message = 'Échec de l\'envoi de l\'email: ' . $e->getMessage();
                    }
                }
            } else {
                $stmt = $pdo->prepare('UPDATE candidatures SET statut = ? WHERE id = ?');
                $stmt->execute([$new_status, $candidature_id]);
            }
            $success_message = "Statut de la candidature mis à jour avec succès !";

            
            
            // Refresh candidatures data
            $stmt = $pdo->prepare('
                SELECT c.*, o.titre as offre_titre, u.username as etudiant_nom, u.id as etudiant_id 
                FROM candidatures c 
                JOIN offres o ON c.offre_id = o.id 
                JOIN users u ON c.etudiant_id = u.id 
                WHERE o.entreprise_id = ? 
                ORDER BY c.date_candidature DESC
            ');
            $stmt->execute([$user_id]);
            $candidatures = $stmt->fetchAll();
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="entreprise-header">
    <h1>Gestion des Candidatures</h1>
    <p>Consultez et traitez les candidatures reçues pour vos offres.</p>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert success"><?= $success_message ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert error"><?= $error_message ?></div>
<?php endif; ?>

<div class="applications-grid">
    <?php if (empty($candidatures)): ?>
        <div class="alert">Vous n'avez reçu aucune candidature pour le moment.</div>
    <?php else: ?>
        <?php foreach ($candidatures as $candidature): ?>
            <div class="application-card">
                <div class="application-header">
                    <h3><?= htmlspecialchars($candidature['offre_titre']) ?></h3>
                    <span class="entreprise-status-indicator entreprise-status-<?= str_replace('_', '-', $candidature['statut']) ?>"><?= ucfirst(str_replace('_', ' ', $candidature['statut'])) ?></span>
                </div>
                <div class="application-details">
                    <p><strong>Candidat:</strong> <?= htmlspecialchars($candidature['etudiant_nom']) ?></p>
                    <p><strong>Date:</strong> <?= date('d/m/Y', strtotime($candidature['date_candidature'])) ?></p>
                    <div class="candidate-actions">
                        <a href="/Sujet1/view_profile.php?id=<?= $candidature['etudiant_id'] ?>" class="btn btn-secondary btn-sm" target="_blank">
                            👁️ Voir le profil
                        </a>
                        <?php if ($candidature['cv']): ?>
                            <a href="/Sujet1/uploads/<?= htmlspecialchars($candidature['cv']) ?>" target="_blank" class="btn btn-secondary btn-sm">Voir le CV</a>
                        <?php endif; ?>
                        <?php if ($candidature['lettre']): ?>
                            <a href="../uploads/<?= htmlspecialchars($candidature['lettre']) ?>" target="_blank" class="btn btn-secondary btn-sm">Voir la Lettre</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($candidature['statut'] === 'en_attente'): ?>
                    <div class="application-actions">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="candidature_id" value="<?= $candidature['id'] ?>">
                            <input type="hidden" name="new_status" value="acceptee">
                            <input type="datetime-local" name="interview_at" style="margin-right:8px;" />
                            <button type="submit" name="update_status" class="btn-entreprise-accept">Accepter et planifier</button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="candidature_id" value="<?= $candidature['id'] ?>">
                            <input type="hidden" name="new_status" value="refusee">
                            <button type="submit" name="update_status" class="btn-entreprise-refuse">Refuser</button>
                        </form>
                    </div>
                <?php else: ?>
                    <?php if ($candidature['statut'] === 'acceptee'): ?>
                        <div class="application-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="candidature_id" value="<?= $candidature['id'] ?>">
                                <input type="hidden" name="new_status" value="acceptee">
                                <input type="datetime-local" name="interview_at" value="<?= htmlspecialchars($candidature['interview_at'] ? date('Y-m-d\TH:i', strtotime($candidature['interview_at'])) : '') ?>" style="margin-right:8px;" />
                                <button type="submit" name="update_status" class="btn-entreprise-accept">Mettre à jour l'entretien</button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="mt-4">
    <a href="mes_offres.php" class="btn btn-primary">Retour à mes offres</a>
</div>

<?php include '../includes/footer.php'; ?>
