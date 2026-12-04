<?php
declare(strict_types=1);
/**
 * Google OAuth 2.0 (authorization code flow manual, tanpa library).
 *   google.php?action=start     -> arahkan pengguna ke halaman consent Google.
 *   google.php?action=callback  -> tukar code ke token, ambil profil, login/tautkan/buat akun.
 *
 * state disimpan di session dan diverifikasi di callback.
 */
require __DIR__ . '/config/database.php';
require __DIR__ . '/config/auth.php';
require __DIR__ . '/config/google.php';
require __DIR__ . '/config/mail.php'; // untuk app_base_url()

$action = $_GET['action'] ?? '';

/** HTTP GET ke URL Google, dengan bearer token opsional. */
function google_http_get(string $url, string $bearer = ''): ?array {
    if (!function_exists('curl_init')) {
        error_log('google_http_get: ekstensi curl tidak tersedia.');
        return null;
    }
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== '') $headers[] = 'Authorization: Bearer ' . $bearer;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string)$resp, true);
    if ($code < 200 || $code >= 300 || !is_array($data)) {
        error_log("google_http_get gagal ({$code}): " . substr((string)$resp, 0, 500));
        return null;
    }
    return $data;
}

/** HTTP POST form-urlencoded (token exchange). */
function google_http_post(string $url, array $fields): ?array {
    if (!function_exists('curl_init')) {
        error_log('google_http_post: ekstensi curl tidak tersedia.');
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_POSTFIELDS => http_build_query($fields),
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string)$resp, true);
    if ($code < 200 || $code >= 300 || !is_array($data)) {
        error_log("google_http_post gagal ({$code}): " . substr((string)$resp, 0, 500));
        return null;
    }
    return $data;
}

/** Susun username unik dari awalan email (huruf/angka/titik/strip), minimal 3 huruf. */
function google_unique_username(PDO $pdo, string $email): string {
    $base = preg_replace('/[^A-Za-z0-9_.-]/', '_', explode('@', $email)[0]);
    $base = trim((string)$base, '._-');
    if (strlen($base) < 3) $base = 'user_' . $base;
    if (strlen($base) > 50) $base = substr($base, 0, 50);
    $candidate = $base;
    $i = 1;
    while (true) {
        $q = $pdo->prepare('SELECT 1 FROM pengguna WHERE BINARY username = BINARY ? LIMIT 1');
        $q->execute([$candidate]);
        if (!$q->fetchColumn()) return $candidate;
        $suffix = '_' . ($i++);
        $candidate = substr($base, 0, 50 - strlen($suffix)) . $suffix;
    }
}

function google_redirect_index(string $query): void {
    header('Location: index.php' . $query);
    exit;
}

// --- Mulai alur OAuth ---
if ($action === 'start') {
    $cfg = google_load();
    if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        echo json_encode(['error' => 'Login Google belum dikonfigurasi. Hubungi administrator.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $redirect = $cfg['redirect_uri'] !== '' ? $cfg['redirect_uri'] : app_base_url() . '/google.php?action=callback';
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_redirect_uri'] = $redirect;
    $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $cfg['client_id'],
        'redirect_uri' => $redirect,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'access_type' => 'online',
    ]);
    header('Location: ' . $url);
    exit;
}

// --- Callback OAuth ---
if ($action === 'callback') {
    $cfg = google_load();
    $code = (string)($_GET['code'] ?? '');
    $state = (string)($_GET['state'] ?? '');
    $error = (string)($_GET['error'] ?? '');
    if ($error !== '') google_redirect_index('?google=error&reason=denied');
    if ($code === '' || $state === '' || !hash_equals((string)($_SESSION['oauth_state'] ?? ''), $state)) {
        google_redirect_index('?google=error&reason=state');
    }
    unset($_SESSION['oauth_state']);
    $redirect = (string)($_SESSION['oauth_redirect_uri'] ?? $cfg['redirect_uri']);
    if ($redirect === '') $redirect = app_base_url() . '/google.php?action=callback';
    unset($_SESSION['oauth_redirect_uri']);

    $tokenResp = google_http_post('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => $cfg['client_id'],
        'client_secret' => $cfg['client_secret'],
        'redirect_uri' => $redirect,
        'grant_type' => 'authorization_code',
    ]);
    if (!$tokenResp || empty($tokenResp['access_token'])) {
        google_redirect_index('?google=error&reason=token');
    }

    $profile = google_http_get('https://www.googleapis.com/oauth2/v3/userinfo', (string)$tokenResp['access_token']);
    if (!$profile || empty($profile['sub']) || empty($profile['email'])) {
        google_redirect_index('?google=error&reason=profile');
    }

    $sub = (string)$profile['sub'];
    $email = strtolower(trim((string)$profile['email']));
    $name = (string)($profile['name'] ?? ($profile['given_name'] ?? $email));

    $q = $pdo->prepare('SELECT id_pengguna, username, nama_lengkap, peran, id_karyawan FROM pengguna WHERE google_sub = ? LIMIT 1');
    $q->execute([$sub]);
    $user = $q->fetch();

    if (!$user) {
        $q = $pdo->prepare('SELECT id_pengguna, username, nama_lengkap, peran, id_karyawan FROM pengguna WHERE email = ? LIMIT 1');
        $q->execute([$email]);
        $user = $q->fetch();
        if ($user) {
            // Tautkan google_sub; email sudah diverifikasi Google -> tandai terverifikasi.
            $upd = $pdo->prepare('UPDATE pengguna SET google_sub = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id_pengguna = ?');
            $upd->execute([$sub, $user['id_pengguna']]);
        } else {
            // Buat akun baru; password_hash NULL karena login via Google.
            $username = google_unique_username($pdo, $email);
            $q = $pdo->prepare("INSERT INTO pengguna (username, password_hash, nama_lengkap, email, email_verified_at, google_sub, peran, status_aktif)
                                VALUES (?, NULL, ?, ?, NOW(), ?, 'karyawan', 1)");
            $q->execute([$username, $name, $email, $sub]);
            $user = [
                'id_pengguna' => (int)$pdo->lastInsertId(),
                'username' => $username,
                'nama_lengkap' => $name,
                'peran' => 'karyawan',
                'id_karyawan' => null,
            ];
        }
    }

    session_regenerate_id(true);
    unset($_SESSION['active_business_id']);
    $_SESSION['id_pengguna'] = (int)$user['id_pengguna'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['peran'] = $user['peran'];
    $_SESSION['id_karyawan'] = $user['id_karyawan'] ?? null;
    $_SESSION['email'] = $email;
    $_SESSION['email_verified_at'] = date('Y-m-d H:i:s');
    google_redirect_index('?google=success');
}

google_redirect_index('');