<?php
declare(strict_types=1);
// Halaman verifikasi email. Dipanggil dari tautan pada email: verify.php?token=<token mentah>.
require __DIR__ . '/config/database.php';

$status  = 'error';
$message = '';

$token = (string)($_GET['token'] ?? '');
if ($token === '') {
    $message = 'Token verifikasi tidak ditemukan. Gunakan tautan yang dikirim ke email Anda.';
} else {
    $tokenHash = hash('sha256', $token);
    $q = $pdo->prepare(
        "SELECT t.id_token, t.id_pengguna, t.expires_at, u.nama_lengkap, u.email_verified_at
         FROM email_tokens t
         JOIN pengguna u ON u.id_pengguna = t.id_pengguna
         WHERE t.token_hash = ? AND t.used_at IS NULL
         LIMIT 1"
    );
    $q->execute([$tokenHash]);
    $row = $q->fetch();

    if (!$row) {
        $message = 'Tautan verifikasi tidak valid atau sudah digunakan. Silakan minta tautan baru.';
    } elseif (strtotime($row['expires_at']) < time()) {
        $message = 'Tautan verifikasi sudah kedaluwarsa. Silakan kirim ulang email verifikasi.';
    } elseif ($row['email_verified_at'] !== null) {
        $status  = 'success';
        $message = 'Email Anda sudah terverifikasi sebelumnya. Silakan masuk ke akun Anda.';
    } else {
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE email_tokens SET used_at = NOW() WHERE id_token = ?');
            $upd->execute([$row['id_token']]);
            $ver = $pdo->prepare('UPDATE pengguna SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id_pengguna = ?');
            $ver->execute([$row['id_pengguna']]);
            $pdo->commit();
            $status  = 'success';
            $message = 'Email berhasil diverifikasi. Silakan masuk ke akun Anda.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('verify.php: ' . $e->getMessage());
            $message = 'Terjadi kesalahan saat memverifikasi email. Silakan coba lagi.';
        }
    }
}

$pageTitle = $status === 'success' ? 'Email Terverifikasi' : 'Verifikasi Email';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES) ?></title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
         background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
  .card { background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,.08);
          padding: 40px 32px; max-width: 420px; width: 90%; text-align: center; }
  .icon { width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 20px; display: flex;
          align-items: center; justify-content: center; font-size: 30px; }
  .success .icon { background: #dcfce7; color: #16a34a; }
  .error .icon { background: #fee2e2; color: #dc2626; }
  h1 { font-size: 20px; margin-bottom: 12px; color: #0f172a; }
  p { color: #475569; line-height: 1.6; font-size: 15px; }
  .btn { display: inline-block; margin-top: 24px; background: #2563eb; color: #fff; text-decoration: none;
         padding: 12px 24px; border-radius: 8px; font-weight: 600; }
  .btn:hover { background: #1d4ed8; }
</style>
</head>
<body>
  <div class="card <?= $status === 'success' ? 'success' : 'error' ?>">
    <div class="icon"><?= $status === 'success' ? '&#10003;' : '&#9888;' ?></div>
    <h1><?= $status === 'success' ? 'Email Terverifikasi' : 'Verifikasi Email' ?></h1>
    <p><?= htmlspecialchars($message, ENT_QUOTES) ?></p>
    <a class="btn" href="index.php">Masuk ke Akun Cihuy</a>
  </div>
</body>
</html>