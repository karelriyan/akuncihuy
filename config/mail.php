<?php
declare(strict_types=1);
/**
 * Konfigurasi email (verifikasi, dll).
 *
 * Kredensial dibaca dengan urutan: config/mail.credentials.php -> variabel
 * lingkungan (MAIL_*) -> default. File mail.credentials.php dibuat otomatis
 * saat deploy dari GitHub Secrets (MAIL_PROVIDER, MAIL_API_KEY, MAIL_FROM,
 * MAIL_FROM_NAME, APP_URL) dan tidak ikut git.
 *
 * Provider email memakai HTTP API (Brevo / Resend) karena InfinityFree
 * memblokir port SMTP. Fungsi kirim_email_verifikasi() mengirim lewat curl.
 */

function mail_load(): array {
    $cred = is_file(__DIR__ . '/mail.credentials.php') ? require __DIR__ . '/mail.credentials.php' : [];
    return [
        'provider'   => $cred['provider']   ?? (getenv('MAIL_PROVIDER')   ?: 'none'),
        'api_key'    => $cred['api_key']    ?? (getenv('MAIL_API_KEY')    ?: ''),
        'from_email' => $cred['from_email'] ?? (getenv('MAIL_FROM')       ?: ''),
        'from_name'  => $cred['from_name']  ?? (getenv('MAIL_FROM_NAME')  ?: ''),
        'app_url'    => $cred['app_url']    ?? (getenv('APP_URL')         ?: ''),
    ];
}

/** True bila email siap dikirim (provider terisi + API key + pengirim). */
function mail_configured(): bool {
    $c = mail_load();
    return $c['provider'] !== 'none' && $c['api_key'] !== '' && $c['from_email'] !== '';
}

/**
 * URL dasar aplikasi. Prioritas: APP_URL dari konfigurasi -> ditebak dari
 * $_SERVER. Dipakai untuk membangun tautan verifikasi & redirect Google.
 */
function app_base_url(): string {
    $cfg = mail_load();
    $u = rtrim((string)($cfg['app_url'] ?? ''), '/');
    if ($u !== '') return $u;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** Kirim HTTP POST JSON dengan header autentikasi milik provider. return: status 2xx? */
function mail_http_json(string $url, array $authHeaders, array $payload): bool {
    if (!function_exists('curl_init')) {
        error_log('mail_http_json: ekstensi curl tidak tersedia.');
        return false;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $authHeaders),
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code < 200 || $code >= 300) {
        error_log("mail_http_json gagal ({$code}): " . substr((string)$resp, 0, 500));
        return false;
    }
    return true;
}

/**
 * Kirim email verifikasi. return true bila berhasil dikirim.
 * Provider didukung: brevo | resend.
 */
function kirim_email_verifikasi(string $email, string $nama, string $tautan): bool {
    $cfg = mail_load();
    if ($cfg['provider'] === 'none' || $cfg['api_key'] === '' || $cfg['from_email'] === '') return false;

    $subject = 'Verifikasi Email Anda - Akun Cihuy';
    $namaHtml = htmlspecialchars($nama, ENT_QUOTES);
    $linkHtml = htmlspecialchars($tautan, ENT_QUOTES);
    $html = '<p>Halo <strong>' . $namaHtml . '</strong>,</p>'
        . '<p>Terima kasih telah mendaftar di Akun Cihuy. Klik tautan berikut untuk memverifikasi email Anda:</p>'
        . '<p><a href="' . $linkHtml . '" style="display:inline-block;padding:12px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;">Verifikasi Email</a></p>'
        . '<p>Tautan berlaku 24 jam.</p>'
        . '<p><small>Bila Anda tidak melakukan pendaftaran ini, abaikan email ini.</small></p>';
    $text = "Halo {$nama},\n\n"
        . "Verifikasi email Anda dengan membuka tautan berikut:\n{$tautan}\n\n"
        . "Tautan berlaku 24 jam.\n";

    if ($cfg['provider'] === 'brevo') {
        $payload = [
            'sender' => [
                'name'  => $cfg['from_name'] !== '' ? $cfg['from_name'] : $cfg['from_email'],
                'email' => $cfg['from_email'],
            ],
            'to' => [['email' => $email, 'name' => $nama]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];
        return mail_http_json('https://api.brevo.com/v3/smtp/email', ['api-key: ' . $cfg['api_key']], $payload);
    }

    if ($cfg['provider'] === 'resend') {
        $from = $cfg['from_name'] !== ''
            ? $cfg['from_name'] . ' <' . $cfg['from_email'] . '>'
            : $cfg['from_email'];
        $payload = [
            'from' => $from,
            'to' => [$email],
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
        ];
        return mail_http_json('https://api.resend.com/emails', ['Authorization: Bearer ' . $cfg['api_key']], $payload);
    }

    error_log('mail_load: provider tidak dikenal: ' . $cfg['provider']);
    return false;
}