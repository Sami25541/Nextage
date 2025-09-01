<?php
// Redirect to dashboard or login if not authenticated
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'entreprise') {
    header('Location: /Sujet1/login.php');
    exit();
}
header('Location: /Sujet1/entreprise/mes_offres.php');
exit();
