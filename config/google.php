<?php
declare(strict_types=1);
/**
 * Konfigurasi Google OAuth 2.0.
 *
 * Kredensial dibaca dengan urutan: config/google.credentials.php -> variabel
 * lingkungan (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, APP_URL) -> default.
 * File google.credentials.php dibuat otomatis saat deploy dari GitHub Secrets
 * dan tidak ikut git.
 *
 * redirect_uri default dihitung dari APP_URL + '/google.php?action=callback'.
 * Bila APP_URL kosong, nilai redirect_uri kosong dan google.php menebaknya
 * dari $_SERVER (lihat app_base_url()).
 */
function google_load(): array {
    $cred = is_file(__DIR__ . '/google.credentials.php') ? require __DIR__ . '/google.credentials.php' : [];
    $clientId = $cred['client_id'] ?? (getenv('GOOGLE_CLIENT_ID') ?: '');
    $clientSecret = $cred['client_secret'] ?? (getenv('GOOGLE_CLIENT_SECRET') ?: '');
    $appUrl = $cred['app_url'] ?? (getenv('APP_URL') ?: '');
    $redirect = $cred['redirect_uri'] ?? (trim((string)$appUrl) !== ''
        ? rtrim((string)$appUrl, '/') . '/google.php?action=callback'
        : '');
    return [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirect,
        'app_url' => $appUrl,
    ];
}