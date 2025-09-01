<?php
// Centralized configuration for SMTP and other secrets

// NOTE: For production, prefer environment variables and never commit secrets.

if (!defined('APP_CONFIG_LOADED')) {
    define('APP_CONFIG_LOADED', true);

    $SMTP_HOST = 'smtp.gmail.com';
    $SMTP_PORT = 587;
    $SMTP_SECURE = 'tls'; // tls or ssl
    $SMTP_USERNAME = getenv('SMTP_USERNAME') ?: 'sami.mnejja@aiesec.net';
    $SMTP_PASSWORD = getenv('SMTP_PASSWORD') ?: '';
    $SMTP_FROM = getenv('SMTP_FROM') ?: 'sami.mnejja@aiesec.net';
    $SMTP_FROM_NAME = getenv('SMTP_FROM_NAME') ?: 'Plateforme Recrutement';
}
?>


