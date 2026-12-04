<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/config/database.php';
require __DIR__ . '/config/auth.php';
require __DIR__ . '/config/mail.php';
require __DIR__ . '/config/google.php';

function out($data, int $code=200): void {
    http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function body(): array {
    $raw=file_get_contents('php://input'); $v=json_decode($raw,true);
    return is_array($v)?$v:$_POST;
}
function strv($v): string { return trim((string)($v ?? '')); }

/**
 * Rate limit login & register (tabel auth_throttle).
 * Aturan: maksimal 5 percobaan gagal per 15 menit per kunci.
 * Semua operasi bersifat fail-open: bila tabel/basis data bermasalah,
 * login/register tetap berjalan dan masalahnya dicatat ke error_log.
 */
function throttle_cleanup(PDO $pdo): void {
    try { $pdo->exec('DELETE FROM auth_throttle WHERE terakhir_pada < (NOW() - INTERVAL 1 DAY)'); }
    catch (Throwable $e) { error_log('throttle cleanup: '.$e->getMessage()); }
}
function throttle_check(PDO $pdo, string $kunci): void {
    try {
        $q = $pdo->prepare("SELECT percobaan, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(pertama_pada, INTERVAL 15 MINUTE)) AS sisa_detik FROM auth_throttle WHERE kunci = ? LIMIT 1");
        $q->execute([$kunci]); $row = $q->fetch();
        if (!$row) return;
        if ((int)$row['percobaan'] >= 5 && (int)$row['sisa_detik'] > 0) {
            $menit = (int)ceil((int)$row['sisa_detik'] / 60);
            out(['error' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."], 429);
        }
        // Jendela 15 menit sudah lewat: reset agar bisa mencoba lagi.
        if ((int)$row['percobaan'] >= 5) throttle_clear($pdo, $kunci);
    } catch (Throwable $e) { error_log('throttle check: '.$e->getMessage()); }
}
function throttle_fail(PDO $pdo, string $kunci): void {
    try {
        // Jika jendela 15 menit sudah lewat, mulai hitung ulang dari nol.
        $pdo->prepare('UPDATE auth_throttle SET percobaan = 1, pertama_pada = NOW(), terakhir_pada = NOW() WHERE kunci = ? AND pertama_pada < (NOW() - INTERVAL 15 MINUTE)')->execute([$kunci]);
        $pdo->prepare('INSERT INTO auth_throttle (kunci, percobaan, pertama_pada, terakhir_pada) VALUES (?, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE percobaan = percobaan + 1, terakhir_pada = NOW()')->execute([$kunci]);
    } catch (Throwable $e) { error_log('throttle fail: '.$e->getMessage()); }
}
function throttle_clear(PDO $pdo, string $kunci): void {
    try { $pdo->prepare('DELETE FROM auth_throttle WHERE kunci = ?')->execute([$kunci]); }
    catch (Throwable $e) { error_log('throttle clear: '.$e->getMessage()); }
}

/**
 * Catat aksi sensitif ke audit_logs. Tidak pernah menggagalkan aksi utama:
 * bila penulisan log gagal, cukup dicatat ke error_log.
 */
function audit(PDO $pdo, ?int $businessId, ?int $userId, string $aksi, array $detail): void {
    try {
        $entitas = isset($detail['target']) ? strv($detail['target']) : null;
        $idEntitas = array_key_exists('id', $detail) ? (string)$detail['id'] : null;
        $json = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) { error_log("audit: detail gagal di-encode untuk aksi {$aksi}"); return; }
        $q = $pdo->prepare('INSERT INTO audit_logs (id_business, id_pengguna, aksi, entitas, id_entitas, detail, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $q->execute([
            $businessId,
            $userId,
            $aksi,
            $entitas,
            $idEntitas,
            $json,
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log("audit gagal ditulis ({$aksi}): " . $e->getMessage());
    }
}

/** COA bawaan per sektor. Nilai saldo referensi sengaja 0 agar tidak dianggap saldo awal. */
function coa_template_for_sector(string $sector): array {
    $base = [
        ['1-1100','Kas','Aset','Aset Lancar','Debit'],
        ['1-1200','Bank','Aset','Aset Lancar','Debit'],
        ['2-1100','Utang Usaha','Liabilitas','Liabilitas Lancar','Kredit'],
        ['3-1100','Modal Pemilik','Ekuitas','Ekuitas','Kredit'],
    ];
    $templates = [
        'Kuliner' => [
            ['1-1300','Persediaan Bahan Baku','Aset','Aset Lancar','Debit'],
            ['1-2100','Peralatan Dapur','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Penjualan Makanan','Pendapatan','Pendapatan','Kredit'],
            ['4-1200','Pendapatan Penjualan Minuman','Pendapatan','Pendapatan','Kredit'],
            ['5-1100','Harga Pokok Penjualan','HPP','HPP','Debit'],
            ['6-1100','Beban Gaji','Beban Operasional','Beban Operasional','Debit'],
            ['6-1200','Beban Gas dan Bahan Bakar','Beban Operasional','Beban Operasional','Debit'],
            ['6-1300','Beban Listrik dan Air','Beban Operasional','Beban Operasional','Debit'],
            ['6-1400','Beban Sewa','Beban Operasional','Beban Operasional','Debit'],
        ],
        'Retail' => [
            ['1-1300','Persediaan Barang Dagang','Aset','Aset Lancar','Debit'],
            ['1-2100','Peralatan Toko','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Penjualan','Pendapatan','Pendapatan','Kredit'],
            ['5-1100','Harga Pokok Penjualan','HPP','HPP','Debit'],
            ['6-1100','Beban Gaji','Beban Operasional','Beban Operasional','Debit'],
            ['6-1200','Beban Sewa','Beban Operasional','Beban Operasional','Debit'],
            ['6-1300','Beban Listrik dan Air','Beban Operasional','Beban Operasional','Debit'],
        ],
        'Jasa' => [
            ['1-1300','Piutang Usaha','Aset','Aset Lancar','Debit'],
            ['1-2100','Peralatan Kerja','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Jasa','Pendapatan','Pendapatan','Kredit'],
            ['6-1100','Beban Gaji','Beban Operasional','Beban Operasional','Debit'],
            ['6-1200','Beban Transportasi','Beban Operasional','Beban Operasional','Debit'],
            ['6-1300','Beban Internet dan Komunikasi','Beban Operasional','Beban Operasional','Debit'],
            ['6-1400','Beban Sewa','Beban Operasional','Beban Operasional','Debit'],
        ],
        'Manufaktur' => [
            ['1-1300','Persediaan Bahan Baku','Aset','Aset Lancar','Debit'],
            ['1-1400','Barang Dalam Proses','Aset','Aset Lancar','Debit'],
            ['1-1500','Persediaan Barang Jadi','Aset','Aset Lancar','Debit'],
            ['1-2100','Mesin dan Peralatan Produksi','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Penjualan Produk','Pendapatan','Pendapatan','Kredit'],
            ['5-1100','Harga Pokok Produksi dan Penjualan','HPP','HPP','Debit'],
            ['6-1100','Beban Tenaga Kerja Langsung','Beban Operasional','Beban Operasional','Debit'],
            ['6-1200','Beban Overhead Pabrik','Beban Operasional','Beban Operasional','Debit'],
        ],
        'Fotokopi & ATK' => [
            ['1-1300','Persediaan Kertas dan Tinta','Aset','Aset Lancar','Debit'],
            ['1-1400','Persediaan ATK','Aset','Aset Lancar','Debit'],
            ['1-2100','Mesin Fotokopi dan Printer','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Jasa Fotokopi dan Cetak','Pendapatan','Pendapatan','Kredit'],
            ['4-1200','Pendapatan Penjualan ATK','Pendapatan','Pendapatan','Kredit'],
            ['5-1100','Harga Pokok Penjualan','HPP','HPP','Debit'],
            ['6-1100','Beban Perawatan Mesin','Beban Operasional','Beban Operasional','Debit'],
            ['6-1200','Beban Listrik dan Air','Beban Operasional','Beban Operasional','Debit'],
        ],
        'Lainnya' => [
            ['1-1300','Persediaan','Aset','Aset Lancar','Debit'],
            ['1-2100','Peralatan','Aset','Aset Tetap','Debit'],
            ['4-1100','Pendapatan Usaha','Pendapatan','Pendapatan','Kredit'],
            ['6-1100','Beban Operasional','Beban Operasional','Beban Operasional','Debit'],
        ],
    ];
    return array_merge($base, $templates[$sector] ?? $templates['Lainnya']);
}

/**
 * Metadata master data untuk action list/save/delete.
 * Setiap tipe: tabel, primary key, daftar kolom yang boleh diisi, kolom wajib,
 * kolom numerik (wajib >= 0), dan kolom kode (untuk pesan unik). Pelanggan &
 * pemasok dapat membawa nama_kontak (opsional, null diisi dari nama).
 */
function master_meta(string $type): ?array {
    $map = [
        'barang' => ['table'=>'barang','pk'=>'id_barang','fields'=>['kode_barang','nama_barang','kategori','satuan','stok','harga_beli','harga_jual','id_gudang','status_aktif'],'required'=>['kode_barang','nama_barang','satuan'],'numeric'=>['stok','harga_beli','harga_jual']],
        'pelanggan' => ['table'=>'pelanggan','pk'=>'id_pelanggan','fields'=>['kode_pelanggan','nama_pelanggan','no_telepon','email','alamat','nama_kontak','status_aktif'],'required'=>['kode_pelanggan','nama_pelanggan'],'numeric'=>[]],
        'pemasok' => ['table'=>'pemasok','pk'=>'id_pemasok','fields'=>['kode_pemasok','nama_pemasok','no_telepon','email','alamat','nama_kontak','status_aktif'],'required'=>['kode_pemasok','nama_pemasok'],'numeric'=>[]],
        'karyawan' => ['table'=>'karyawan','pk'=>'id_karyawan','fields'=>['kode_karyawan','nama_karyawan','jabatan','no_telepon','alamat','status_aktif'],'required'=>['kode_karyawan','nama_karyawan'],'numeric'=>[]],
        'satuan' => ['table'=>'satuan','pk'=>'id_satuan','fields'=>['kode_satuan','nama_satuan','keterangan','status_aktif'],'required'=>['kode_satuan','nama_satuan'],'numeric'=>[]],
        'metode_pembayaran' => ['table'=>'metode_pembayaran','pk'=>'id_metode','fields'=>['kode_metode','nama_metode','kode_akun','status_aktif'],'required'=>['kode_metode','nama_metode'],'numeric'=>[]],
        'rekening_bank' => ['table'=>'rekening_bank','pk'=>'id_rekening','fields'=>['nama_rekening','nomor_referensi','kode_akun','status_aktif'],'required'=>['nama_rekening'],'numeric'=>[]],
        'pajak' => ['table'=>'pajak','pk'=>'id_pajak','fields'=>['kode_pajak','nama_pajak','tarif','kode_akun','status_aktif'],'required'=>['kode_pajak','nama_pajak'],'numeric'=>['tarif']],
        'periode_akuntansi' => ['table'=>'periode_akuntansi','pk'=>'id_periode','fields'=>['tahun','tanggal_mulai','tanggal_selesai','status'],'required'=>['tahun'],'numeric'=>[]],
        'jenis_jasa' => ['table'=>'jenis_jasa','pk'=>'id_jasa','fields'=>['kode_jasa','nama_jasa','kategori','tarif','satuan_tarif','periode_berlaku','status_aktif'],'required'=>['kode_jasa','nama_jasa'],'numeric'=>['tarif']],
        'gudang' => ['table'=>'gudang','pk'=>'id_gudang','fields'=>['kode_gudang','nama_gudang','lokasi','status_aktif'],'required'=>['kode_gudang','nama_gudang'],'numeric'=>[]],
        'bahan_baku' => ['table'=>'bahan_baku','pk'=>'id_bahan','fields'=>['kode_bahan','nama_bahan','kategori','satuan','stok','harga_beli','status_aktif'],'required'=>['kode_bahan','nama_bahan'],'numeric'=>['stok','harga_beli']],
        'mesin' => ['table'=>'mesin','pk'=>'id_mesin','fields'=>['kode_mesin','nama_mesin','kapasitas','status_aktif'],'required'=>['kode_mesin','nama_mesin'],'numeric'=>['kapasitas']],
        'pusat_biaya' => ['table'=>'pusat_biaya','pk'=>'id_pusat_biaya','fields'=>['kode_pusat','nama_pusat','status_aktif'],'required'=>['kode_pusat','nama_pusat'],'numeric'=>[]],
        'bom' => ['table'=>'bom','pk'=>'id_bom','fields'=>['id_barang','id_bahan','kuantitas'],'required'=>['id_barang','id_bahan'],'numeric'=>['kuantitas']],
    ];
    return $map[$type] ?? null;
}

/**
 * Template COA per kategori usaha (jasa/dagang/manufaktur).
 * Struktur kode 4 digit: digit pertama = kelompok (1 Aset, 2 Liabilitas,
 * 3 Ekuitas, 4 Pendapatan, 5 HPP/Biaya Produksi, 6 Beban Operasional) —
 * konsisten dengan enum kelompok_akun yang sudah dipakai tabel coa.
 */
function coa_template_for_kategori(string $kategori): array {
    $templates = [
        'jasa' => [
            ['1100','Kas','Aset','Aset Lancar','Debit'],
            ['1200','Bank','Aset','Aset Lancar','Debit'],
            ['1300','Piutang Usaha','Aset','Aset Lancar','Debit'],
            ['1400','Peralatan Kerja','Aset','Aset Tetap','Debit'],
            ['2100','Utang Usaha','Liabilitas','Liabilitas Lancar','Kredit'],
            ['3100','Modal Pemilik','Ekuitas','Ekuitas','Kredit'],
            ['4100','Pendapatan Jasa','Pendapatan','Pendapatan','Kredit'],
            ['6100','Beban Gaji','Beban Operasional','Beban Operasional','Debit'],
            ['6200','Beban Transportasi','Beban Operasional','Beban Operasional','Debit'],
            ['6300','Beban Sewa','Beban Operasional','Beban Operasional','Debit'],
            ['6400','Beban Internet dan Komunikasi','Beban Operasional','Beban Operasional','Debit'],
        ],
        'dagang' => [
            ['1100','Kas','Aset','Aset Lancar','Debit'],
            ['1200','Bank','Aset','Aset Lancar','Debit'],
            ['1300','Persediaan Barang Dagang','Aset','Aset Lancar','Debit'],
            ['1400','Peralatan Toko','Aset','Aset Tetap','Debit'],
            ['2100','Utang Usaha','Liabilitas','Liabilitas Lancar','Kredit'],
            ['3100','Modal Pemilik','Ekuitas','Ekuitas','Kredit'],
            ['4100','Pendapatan Penjualan','Pendapatan','Pendapatan','Kredit'],
            ['5100','Harga Pokok Penjualan','HPP','HPP','Debit'],
            ['6100','Beban Gaji','Beban Operasional','Beban Operasional','Debit'],
            ['6200','Beban Sewa','Beban Operasional','Beban Operasional','Debit'],
            ['6300','Beban Listrik dan Air','Beban Operasional','Beban Operasional','Debit'],
        ],
        'manufaktur' => [
            ['1100','Kas','Aset','Aset Lancar','Debit'],
            ['1200','Bank','Aset','Aset Lancar','Debit'],
            ['1300','Persediaan Bahan Baku','Aset','Aset Lancar','Debit'],
            ['1400','Barang Dalam Proses','Aset','Aset Lancar','Debit'],
            ['1500','Persediaan Barang Jadi','Aset','Aset Lancar','Debit'],
            ['1600','Mesin dan Peralatan Produksi','Aset','Aset Tetap','Debit'],
            ['2100','Utang Usaha','Liabilitas','Liabilitas Lancar','Kredit'],
            ['3100','Modal Pemilik','Ekuitas','Ekuitas','Kredit'],
            ['4100','Pendapatan Penjualan Produk','Pendapatan','Pendapatan','Kredit'],
            ['5100','Harga Pokok Produksi dan Penjualan','HPP','HPP','Debit'],
            ['6100','Beban Tenaga Kerja Langsung','Beban Operasional','Beban Operasional','Debit'],
            ['6200','Beban Overhead Pabrik','Beban Operasional','Beban Operasional','Debit'],
        ],
    ];
    return $templates[$kategori] ?? [];
}

/**
 * Buat nomor transaksi TRX-YYYYMMDD-XXX dengan retry saat bentrok.
 * Dipanggil di dalam transaksi DB; cek keberadaan nomor sebelum insert.
 */
function next_transaction_number(PDO $pdo, int $businessId, string $tanggal): string {
    $prefix = 'TRX-' . str_replace('-', '', $tanggal) . '-';
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $nomor = $prefix . str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);
        $q = $pdo->prepare('SELECT 1 FROM transaksi WHERE id_business = ? AND nomor_transaksi = ? LIMIT 1');
        $q->execute([$businessId, $nomor]);
        if (!$q->fetchColumn()) return $nomor;
    }
    throw new RuntimeException('Gagal membuat nomor transaksi yang unik.');
}
$action = $_GET['action'] ?? '';
$input = body();

// Semua request POST wajib membawa header CSRF (X-CSRF-Token) + X-Requested-With,
// termasuk login, register, dan logout. Token sudah tersedia karena session
// dimulai lebih dulu di config/auth.php.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') auth_require_csrf_header();

// Public self-registration. New users start without a business; they can create one in Business Hub.
if ($action === 'register') {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') out(['error' => 'Permintaan ditolak.'], 403);
    $regKey = 'reg:' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    throttle_cleanup($pdo);
    throttle_check($pdo, $regKey);
    $name = strv($input['nama_lengkap'] ?? '');
    $username = strv($input['username'] ?? '');
    $email = strtolower(strv($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $confirmation = (string)($input['password_confirmation'] ?? '');
    if ($name === '' || mb_strlen($name) > 150) out(['error' => 'Nama lengkap wajib diisi (maksimal 150 karakter).'], 422);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) out(['error' => 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'], 422);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) out(['error' => 'Email wajib diisi dengan format yang valid.'], 422);
    if (mb_strlen($email) > 150) out(['error' => 'Email maksimal 150 karakter.'], 422);
    if (strlen($password) < 8) out(['error' => 'Password minimal 8 karakter.'], 422);
    if (!hash_equals($password, $confirmation)) out(['error' => 'Konfirmasi password tidak sama.'], 422);
    $check = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE BINARY username = BINARY ? LIMIT 1');
    $check->execute([$username]);
    if ($check->fetch()) { throttle_fail($pdo, $regKey); out(['error' => 'Username tersebut sudah digunakan. Coba variasi lain.'], 409); }
    $check = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) { throttle_fail($pdo, $regKey); out(['error' => 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.'], 409); }

    // Verifikasi email wajib: tanpa mailer yang terkonfigurasi, registrasi ditolak.
    if (!mail_configured()) {
        out(['error' => 'Verifikasi email belum dikonfigurasi pada server ini. Silakan hubungi administrator.'], 503);
    }

    try {
        $pdo->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO pengguna (username, password_hash, nama_lengkap, email, peran, id_karyawan, status_aktif, email_verified_at) VALUES (?, ?, ?, ?, 'karyawan', NULL, 1, NULL)");
        $stmt->execute([$username, $hash, $name, $email]);
        $id = (int)$pdo->lastInsertId();
        $tokenRaw = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $tokenRaw);
        $ins = $pdo->prepare('INSERT INTO email_tokens (id_pengguna, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))');
        $ins->execute([$id, $tokenHash]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ((string)$e->getCode() === '23000') { throttle_fail($pdo, $regKey); out(['error' => 'Username atau email sudah terdaftar.'], 409); }
        throw $e;
    }

    $tautan = app_base_url() . '/verify.php?token=' . urlencode($tokenRaw);
    $sent = kirim_email_verifikasi($email, $name, $tautan);
    if (!$sent) {
        // Rollback pendaftaran agar tidak ada akun tak terverifikasi tanpa email terkirim.
        $pdo->prepare('DELETE FROM email_tokens WHERE id_pengguna = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?')->execute([$id]);
        out(['error' => 'Gagal mengirim email verifikasi. Silakan coba lagi nanti.'], 500);
    }
    throttle_clear($pdo, $regKey);
    out(['success' => true, 'message' => 'Pendaftaran berhasil. Silakan cek email Anda untuk memverifikasi akun.', 'email' => $email]);
}

// Auth actions (processed before login check)
if ($action === 'login') {
    // Terima kolom "login" (username ATAU email); dukung juga "username" lama.
    $login = strv($input['login'] ?? ($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $loginKey = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0') . ':' . strtolower($login);
    throttle_cleanup($pdo);
    throttle_check($pdo, $loginKey);
    $isEmail = strpos($login, '@') !== false;
    $sql = $isEmail
        ? 'SELECT * FROM pengguna WHERE email = ? AND status_aktif = 1'
        : 'SELECT * FROM pengguna WHERE BINARY username = BINARY ? AND status_aktif = 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$login]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
        throttle_fail($pdo, $loginKey);
        out(['error' => 'Username/email atau password salah.'], 401);
    }
    // Akun dengan email belum diverifikasi tidak boleh login (kecuali akun lawas tanpa email).
    if ($row['email'] !== null && $row['email'] !== '' && ($row['email_verified_at'] ?? null) === null) {
        out(['error' => 'Email belum diverifikasi. Silakan cek email Anda untuk tautan verifikasi, atau kirim ulang.', 'needs_verification' => true], 403);
    }
    throttle_clear($pdo, $loginKey);
    session_regenerate_id(true);
    unset($_SESSION['active_business_id']);
    $_SESSION['id_pengguna'] = $row['id_pengguna'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
    $_SESSION['peran'] = $row['peran'];
    $_SESSION['id_karyawan'] = $row['id_karyawan'];
    $_SESSION['email'] = $row['email'] ?? null;
    $_SESSION['email_verified_at'] = $row['email_verified_at'] ?? null;
    out(['success' => true, 'user' => ['username' => $row['username'], 'nama' => $row['nama_lengkap'], 'peran' => $row['peran']]]);
}
if ($action === 'logout') {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) { session_destroy(); }
    out(['success' => true]);
}
if ($action === 'me') {
    $u = auth_user();
    if ($u === null) out(['error' => 'Silakan login terlebih dahulu.'], 401);
    $q = $pdo->prepare('SELECT email, email_verified_at, google_sub FROM pengguna WHERE id_pengguna = ? LIMIT 1');
    $q->execute([$u['id_pengguna']]);
    $row = $q->fetch();
    out(['data' => [
        'username' => $u['username'],
        'nama' => $u['nama_lengkap'],
        'peran' => $u['peran'],
        'id_karyawan' => $u['id_karyawan'],
        'email' => $row['email'] ?? null,
        'email_verified_at' => $row['email_verified_at'] ?? null,
        'google_terhubung' => !empty($row['google_sub']),
    ]]);
}

// Konfigurasi auth publik (tanpa login): untuk menampilkan/menyembunyikan opsi login Google & verifikasi email.
if ($action === 'auth_config') {
    $mail = mail_load();
    $google = google_load();
    out([
        'google_enabled' => $google['client_id'] !== '' && $google['client_secret'] !== '',
        'mail_configured' => mail_configured(),
    ]);
}

// Kirim ulang tautan verifikasi. Selalu balas sukses agar email terdaftar tidak terdeteksi.
if ($action === 'resend_verification') {
    $email = strtolower(strv($input['email'] ?? ''));
    $resendKey = 'resend:' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    throttle_cleanup($pdo);
    throttle_check($pdo, $resendKey);
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && mail_configured()) {
        $q = $pdo->prepare('SELECT id_pengguna, nama_lengkap, email_verified_at FROM pengguna WHERE email = ? LIMIT 1');
        $q->execute([$email]);
        $row = $q->fetch();
        if ($row && ($row['email_verified_at'] ?? null) === null) {
            $tokenRaw = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $tokenRaw);
            $pdo->prepare('UPDATE email_tokens SET used_at = NOW() WHERE id_pengguna = ? AND used_at IS NULL')->execute([$row['id_pengguna']]);
            $pdo->prepare('INSERT INTO email_tokens (id_pengguna, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')->execute([$row['id_pengguna'], $tokenHash]);
            kirim_email_verifikasi($email, $row['nama_lengkap'], app_base_url() . '/verify.php?token=' . urlencode($tokenRaw));
        }
    }
    out(['success' => true, 'message' => 'Jika email terdaftar dan belum terverifikasi, tautan verifikasi baru telah dikirim.']);
}

// Invitations are visible from the Business Hub, even before joining a business.
if ($action === 'my_invitations') {
    auth_require_login(); $u=auth_user();
    $q=$pdo->prepare("SELECT i.id_invitation,i.id_business,b.nama_usaha,r.nama_role,i.created_at,p.nama_lengkap AS pengundang FROM business_invitations i JOIN businesses b ON b.id_business=i.id_business JOIN roles r ON r.id_role=i.id_role JOIN pengguna p ON p.id_pengguna=i.invited_by WHERE i.id_pengguna=? AND i.status='pending' ORDER BY i.created_at DESC");
    $q->execute([$u['id_pengguna']]); out(['data'=>$q->fetchAll()]);
}
if ($action === 'respond_invitation') {
    auth_require_login(); auth_require_csrf_header(); $u=auth_user();
    $id=(int)($input['id_invitation']??0); $choice=strv($input['choice']??'');
    if(!in_array($choice,['accepted','declined'],true)) out(['error'=>'Respons undangan tidak valid.'],422);
    $pdo->beginTransaction();
    try {
      $q=$pdo->prepare("SELECT * FROM business_invitations WHERE id_invitation=? AND id_pengguna=? AND status='pending' FOR UPDATE");
      $q->execute([$id,$u['id_pengguna']]); $inv=$q->fetch();
      if(!$inv) { $pdo->rollBack(); out(['error'=>'Undangan tidak ditemukan atau sudah diproses.'],404); }
      if($choice==='accepted') {
        $m=$pdo->prepare("INSERT INTO business_members(id_business,id_pengguna,id_role,status_keanggotaan,diundang_oleh) VALUES(?,?,?,'aktif',?) ON DUPLICATE KEY UPDATE id_role=VALUES(id_role),status_keanggotaan='aktif',diundang_oleh=VALUES(diundang_oleh)");
        $m->execute([$inv['id_business'],$u['id_pengguna'],$inv['id_role'],$inv['invited_by']]);
      }
      $up=$pdo->prepare("UPDATE business_invitations SET status=?,responded_at=NOW() WHERE id_invitation=?"); $up->execute([$choice,$id]);
      $pdo->commit();
      audit($pdo, (int)$inv['id_business'], (int)$u['id_pengguna'], 'respond_invitation', ['target' => 'business_invitations', 'id' => (int)$id, 'choice' => $choice, 'id_business' => (int)$inv['id_business']]);
      out(['success'=>true]);
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}

// Multi-business actions. These are the only workspace actions enabled in this phase.
if ($action === 'businesses') {
    auth_require_login();
    $u = auth_user();
    $stmt = $pdo->prepare("
        SELECT b.id_business, b.nama_usaha, b.jenis_usaha, b.status_usaha,
               bm.id_member, bm.status_keanggotaan, r.kode_role, r.nama_role
        FROM business_members bm
        INNER JOIN businesses b ON b.id_business = bm.id_business
        INNER JOIN roles r ON r.id_role = bm.id_role
        WHERE bm.id_pengguna = ? AND bm.status_keanggotaan = 'aktif'
          AND b.status_usaha = 'aktif'
        ORDER BY b.nama_usaha ASC
    ");
    $stmt->execute([$u['id_pengguna']]);
    out(['data' => $stmt->fetchAll()]);
}

if ($action === 'delete_business') {
    auth_require_login();
    auth_require_csrf_header();
    $u = auth_user();
    $businessId = (int)($input['id_business'] ?? 0);
    $confirmName = strv($input['confirm_name'] ?? '');
    if ($businessId <= 0) out(['error' => 'Usaha tidak valid.'], 422);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT b.nama_usaha, b.status_usaha, r.kode_role
            FROM businesses b
            INNER JOIN business_members bm ON bm.id_business=b.id_business
            INNER JOIN roles r ON r.id_role=bm.id_role
            WHERE b.id_business=? AND bm.id_pengguna=? AND bm.status_keanggotaan='aktif'
            LIMIT 1 FOR UPDATE");
        $stmt->execute([$businessId, $u['id_pengguna']]);
        $business = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$business || $business['status_usaha'] !== 'aktif') {
            $pdo->rollBack();
            out(['error' => 'Usaha tidak ditemukan atau sudah dihapus.'], 404);
        }
        if ($business['kode_role'] !== 'owner') {
            $pdo->rollBack();
            out(['error' => 'Hanya Owner yang dapat menghapus usaha.'], 403);
        }
        if (!hash_equals((string)$business['nama_usaha'], $confirmName)) {
            $pdo->rollBack();
            out(['error' => 'Nama usaha yang diketik tidak cocok.'], 422);
        }

        // Soft delete: data akuntansi tetap tersimpan untuk menjaga riwayat dan relasi FK.
        $update = $pdo->prepare("UPDATE businesses SET status_usaha='nonaktif' WHERE id_business=? AND status_usaha='aktif'");
        $update->execute([$businessId]);
        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            out(['error' => 'Usaha gagal dihapus atau sudah tidak aktif.'], 409);
        }
        if ((int)($_SESSION['active_business_id'] ?? 0) === $businessId) {
            unset($_SESSION['active_business_id']);
        }
        $pdo->commit();
        audit($pdo, $businessId, (int)$u['id_pengguna'], 'delete_business', ['target' => 'businesses', 'id' => $businessId, 'nama_usaha' => $business['nama_usaha']]);
        out(['success' => true, 'message' => 'Usaha berhasil dihapus dari daftar aktif. Data historis tetap disimpan.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

if ($action === 'create_business') {
    auth_require_login();
    auth_require_csrf_header();
    $u = auth_user();

    $nama = strv($input['nama_usaha'] ?? '');
    $jenis = strv($input['jenis_usaha'] ?? '');
    $alamat = strv($input['alamat'] ?? '');
    $telepon = strv($input['telepon'] ?? '');
    $email = strv($input['email'] ?? '');
    $standar = strv($input['standar_akuntansi'] ?? 'SAK EMKM');
    $kategori = strv($input['kategori_usaha'] ?? '');
    $validKategori = ['jasa','dagang','manufaktur'];
    if ($kategori === '') $kategori = 'dagang';
    elseif (!in_array($kategori, $validKategori, true)) out(['error' => 'Kategori usaha tidak valid. Gunakan salah satu: jasa, dagang, atau manufaktur.'], 422);

    if ($nama === '') out(['error' => 'Nama usaha wajib diisi.'], 422);
    if (mb_strlen($nama) > 150) out(['error' => 'Nama usaha maksimal 150 karakter.'], 422);
    $allowedSectors = ['Kuliner','Retail','Jasa','Manufaktur','Fotokopi & ATK','Lainnya'];
    if (!in_array($jenis, $allowedSectors, true)) out(['error' => 'Pilih bidang usaha yang tersedia.'], 422);
    if (mb_strlen($telepon) > 30) out(['error' => 'Nomor telepon maksimal 30 karakter.'], 422);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) out(['error' => 'Format email tidak valid.'], 422);
    if ($email !== '' && mb_strlen($email) > 150) out(['error' => 'Email maksimal 150 karakter.'], 422);

    try {
        $pdo->beginTransaction();

        $roleStmt = $pdo->prepare("SELECT id_role FROM roles WHERE kode_role = 'owner' LIMIT 1");
        $roleStmt->execute();
        $ownerRoleId = $roleStmt->fetchColumn();
        if (!$ownerRoleId) {
            throw new RuntimeException('Role Owner belum tersedia. Jalankan SQL struktur role terlebih dahulu.');
        }

        $create = $pdo->prepare("
            INSERT INTO businesses
                (nama_usaha, jenis_usaha, alamat, telepon, email, standar_akuntansi, kategori_usaha, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $create->execute([
            $nama,
            $jenis !== '' ? $jenis : null,
            $alamat !== '' ? $alamat : null,
            $telepon !== '' ? $telepon : null,
            $email !== '' ? $email : null,
            $standar !== '' ? $standar : 'SAK EMKM',
            $kategori,
            $u['id_pengguna']
        ]);
        $businessId = (int)$pdo->lastInsertId();

        $member = $pdo->prepare("
            INSERT INTO business_members (id_business, id_pengguna, id_role, status_keanggotaan)
            VALUES (?, ?, ?, 'aktif')
        ");
        $member->execute([$businessId, $u['id_pengguna'], $ownerRoleId]);

        // Seed COA sesuai kategori usaha pada saat usaha dibuat saja.
        // Saldo referensi sengaja 0: saldo awal diisi terpisah.
        $seed = $pdo->prepare('INSERT INTO coa (id_business,kode_akun,nama_akun,kelompok_akun,jenis_akun,saldo_normal,saldo_referensi,keterangan,status_aktif) VALUES (?,?,?,?,?,?,0,?,1)');
        foreach (coa_template_for_kategori($kategori) as $account) {
            [$code,$accountName,$group,$type,$normal] = $account;
            $seed->execute([$businessId,$code,$accountName,$group,$type,$normal,'Akun bawaan kategori '.$kategori]);
        }

        // Seed master data umum bawaan supaya form transaksi langsung bisa dipakai.
        $seedSatuan = $pdo->prepare('INSERT INTO satuan (id_business,kode_satuan,nama_satuan,keterangan,status_aktif) VALUES (?,?,?,?,1)');
        foreach ([['PCS','Pcs','Satuan per buah'],['RIM','Rim','Satuan per rim'],['BOX','Box','Satuan per kotak'],['KG','Kg','Satuan per kilogram'],['LTR','Liter','Satuan per liter']] as $s) {
            $seedSatuan->execute([$businessId,$s[0],$s[1],$s[2]]);
        }
        $seedMetode = $pdo->prepare('INSERT INTO metode_pembayaran (id_business,kode_metode,nama_metode,kode_akun,status_aktif) VALUES (?,?,?,NULL,1)');
        foreach ([['TUNAI','Tunai'],['TRANSFER','Transfer Bank'],['QRIS','QRIS']] as $m) {
            $seedMetode->execute([$businessId,$m[0],$m[1]]);
        }
        $tahunBuku = (int)date('Y');
        $pdo->prepare("INSERT INTO periode_akuntansi (id_business,tahun,tanggal_mulai,tanggal_selesai,status) VALUES (?,?,?,?,'terbuka')")
            ->execute([$businessId,$tahunBuku,$tahunBuku.'-01-01',$tahunBuku.'-12-31']);

        $pdo->commit();
        $_SESSION['active_business_id'] = $businessId;

        out([
            'success' => true,
            'business' => [
                'id_business' => $businessId,
                'nama_usaha' => $nama,
                'kode_role' => 'owner',
                'nama_role' => 'Owner'
            ]
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

if ($action === 'select_business') {
    auth_require_login();
    auth_require_csrf_header();
    $u = auth_user();
    $businessId = (int)($input['id_business'] ?? 0);
    if ($businessId <= 0) out(['error' => 'Pilih usaha yang valid.'], 422);

    $stmt = $pdo->prepare("
        SELECT b.id_business, b.nama_usaha, r.kode_role, r.nama_role
        FROM business_members bm
        INNER JOIN businesses b ON b.id_business = bm.id_business
        INNER JOIN roles r ON r.id_role = bm.id_role
        WHERE bm.id_business = ? AND bm.id_pengguna = ?
          AND bm.status_keanggotaan = 'aktif' AND b.status_usaha = 'aktif'
        LIMIT 1
    ");
    $stmt->execute([$businessId, $u['id_pengguna']]);
    $business = $stmt->fetch();
    if (!$business) out(['error' => 'Anda tidak memiliki akses ke usaha tersebut.'], 403);

    $_SESSION['active_business_id'] = (int)$business['id_business'];
    out(['success' => true, 'business' => $business]);
}

if ($action === 'clear_business') {
    auth_require_login();
    auth_require_csrf_header();
    unset($_SESSION['active_business_id']);
    out(['success' => true]);
}

if ($action === 'active_business') {
    auth_require_login();
    $u = auth_user();
    $businessId = (int)($_SESSION['active_business_id'] ?? 0);
    if ($businessId <= 0) out(['data' => null]);

    $stmt = $pdo->prepare("
        SELECT b.id_business, b.nama_usaha, b.jenis_usaha, r.kode_role, r.nama_role
        FROM business_members bm
        INNER JOIN businesses b ON b.id_business = bm.id_business
        INNER JOIN roles r ON r.id_role = bm.id_role
        WHERE bm.id_business = ? AND bm.id_pengguna = ?
          AND bm.status_keanggotaan = 'aktif' AND b.status_usaha = 'aktif'
        LIMIT 1
    ");
    $stmt->execute([$businessId, $u['id_pengguna']]);
    $business = $stmt->fetch();
    if (!$business) {
        unset($_SESSION['active_business_id']);
        out(['data' => null]);
    }
    out(['data' => $business]);
}

if ($action === 'change_password') {
    auth_require_login();
    auth_require_csrf_header();
    $u = auth_user();
    $passwordLama = (string)($input['password_lama'] ?? '');
    $passwordBaru = (string)($input['password_baru'] ?? '');
    $stmt = $pdo->prepare("SELECT password_hash FROM pengguna WHERE id_pengguna = ?");
    $stmt->execute([$u['id_pengguna']]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($passwordLama, (string)$hash)) {
        out(['error' => 'Password lama tidak sesuai.'], 422);
    }
    if (strlen($passwordBaru) < 8) {
        out(['error' => 'Password baru minimal 8 karakter.'], 422);
    }
    $newHash = password_hash($passwordBaru, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?");
    $upd->execute([$newHash, $u['id_pengguna']]);
    audit($pdo, null, (int)$u['id_pengguna'], 'change_password', []);
    out(['success' => true]);
}

// Tenant context: every accounting request must resolve an active membership.
function active_business_context(PDO $pdo): array {
    $u = auth_user();
    $businessId = (int)($_SESSION['active_business_id'] ?? 0);
    if (!$u || $businessId <= 0) out(['error' => 'Pilih usaha terlebih dahulu.'], 409);
    $q = $pdo->prepare("SELECT b.id_business,b.nama_usaha,b.jenis_usaha,b.kategori_usaha,b.metode_persediaan,b.npwp,b.nib,b.alamat,b.telepon,b.email,b.standar_akuntansi,bm.id_member,r.kode_role,r.nama_role
        FROM business_members bm JOIN businesses b ON b.id_business=bm.id_business JOIN roles r ON r.id_role=bm.id_role
        WHERE bm.id_business=? AND bm.id_pengguna=? AND bm.status_keanggotaan='aktif' AND b.status_usaha='aktif' LIMIT 1");
    $q->execute([$businessId, $u['id_pengguna']]);
    $ctx = $q->fetch();
    if (!$ctx) { unset($_SESSION['active_business_id']); out(['error' => 'Akses ke usaha ini tidak tersedia. Silakan pilih usaha kembali.'], 403); }
    return $ctx;
}
function tenant_row(PDO $pdo, string $table, string $pk, int|string $id, int $businessId): ?array {
    $q=$pdo->prepare("SELECT * FROM `$table` WHERE `$pk`=? AND id_business=? LIMIT 1");
    $q->execute([$id,$businessId]); $r=$q->fetch(); return $r ?: null;
}
function has_permission(PDO $pdo, array $ctx, string $code): bool {
    if (($ctx['kode_role'] ?? '') === 'owner') return true;
    $q=$pdo->prepare("SELECT mp.efek FROM business_members bm JOIN permissions p ON p.kode_permission=? LEFT JOIN member_permissions mp ON mp.id_member=bm.id_member AND mp.id_permission=p.id_permission WHERE bm.id_member=? LIMIT 1");
    $q->execute([$code,(int)$ctx['id_member']]); $override=$q->fetchColumn();
    if ($override === 'allow') return true;
    if ($override === 'deny') return false;
    $q=$pdo->prepare("SELECT 1 FROM business_members bm JOIN role_permissions rp ON rp.id_role=bm.id_role JOIN permissions p ON p.id_permission=rp.id_permission WHERE bm.id_member=? AND p.kode_permission=? LIMIT 1");
    $q->execute([(int)$ctx['id_member'],$code]); return (bool)$q->fetchColumn();
}
function require_permission(PDO $pdo, array $ctx, string $code): void {
    if (!has_permission($pdo,$ctx,$code)) out(['error'=>'Akses ditolak. Anda tidak memiliki izin: '.$code],403);
}

// Protect accounting endpoints and require a verified business context.
auth_require_login();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') auth_require_csrf_header();
$ctx = active_business_context($pdo);
$businessId = (int)$ctx['id_business'];
$u = auth_user();

// Return the effective permissions for the currently selected business.
// The frontend uses this only for presentation; API checks remain authoritative.
if ($action === 'my_permissions') {
    $q = $pdo->query("SELECT kode_permission FROM permissions ORDER BY kode_permission");
    $codes = [];
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $code) {
        if (has_permission($pdo, $ctx, (string)$code)) $codes[] = (string)$code;
    }
    out(['success'=>true,'role'=>$ctx['kode_role'],'permissions'=>$codes]);
}

// Member management: only Owner/Admin can invite or create accounts.
if (in_array($action,['members_list','invite_member','create_member_account','update_member_role','remove_member','member_permissions_get','member_permissions_save','reactivate_member'],true)) {
    // Gate on permissions (owner bypasses via has_permission); members.manage is owner-only in the seed.
    if (in_array($action,['members_list','member_permissions_get'],true)) require_permission($pdo,$ctx,'members.view');
    else require_permission($pdo,$ctx,'members.manage');
    $u=auth_user();
    if (in_array($action,['invite_member','create_member_account','update_member_role','remove_member','member_permissions_save','reactivate_member'],true)) auth_require_csrf_header();
    $roleQuery=$pdo->query("SELECT id_role,kode_role,nama_role FROM roles WHERE kode_role IN ('owner','admin','karyawan') ORDER BY FIELD(kode_role,'owner','admin','karyawan')");
    $roles=$roleQuery->fetchAll(); $roleMap=[]; foreach($roles as $r)$roleMap[$r['kode_role']]=$r;
    if($action==='member_permissions_get') {
      $member=(int)($_GET['id_member']??0);
      $q=$pdo->prepare("SELECT id_member FROM business_members WHERE id_member=? AND id_business=? AND status_keanggotaan='aktif'");$q->execute([$member,$businessId]);if(!$q->fetchColumn())out(['error'=>'Anggota tidak ditemukan.'],404);
      $q=$pdo->query("SELECT id_permission,kode_permission,nama_permission,modul,aksi FROM permissions WHERE aksi IN ('view','create','update','delete') ORDER BY FIELD(modul,'dashboard','coa','barang','pelanggan','pemasok','karyawan','journals','reports','settings','members'), FIELD(aksi,'view','create','update','delete','manage')");$catalog=$q->fetchAll();
      $q=$pdo->prepare("SELECT p.kode_permission,mp.efek FROM member_permissions mp JOIN permissions p ON p.id_permission=mp.id_permission WHERE mp.id_member=?");$q->execute([$member]);$overrides=[];foreach($q->fetchAll() as $x)$overrides[$x['kode_permission']]=$x['efek'];
      $q=$pdo->prepare("SELECT p.kode_permission FROM business_members bm JOIN role_permissions rp ON rp.id_role=bm.id_role JOIN permissions p ON p.id_permission=rp.id_permission WHERE bm.id_member=?");$q->execute([$member]);$defaults=array_column($q->fetchAll(),'kode_permission');
      out(['catalog'=>$catalog,'overrides'=>$overrides,'defaults'=>$defaults,'id_member'=>$member]);
    }
    if($action==='member_permissions_save') {
      if($ctx['kode_role']!=='owner')out(['error'=>'Hanya Owner yang dapat mengatur hak akses anggota.'],403);
      $member=(int)($input['id_member']??0);$settings=$input['permissions']??[];if(!is_array($settings))out(['error'=>'Format permission tidak valid.'],422);
      $q=$pdo->prepare("SELECT id_member FROM business_members WHERE id_member=? AND id_business=? AND status_keanggotaan='aktif'");$q->execute([$member,$businessId]);if(!$q->fetchColumn())out(['error'=>'Anggota tidak ditemukan.'],404);
      $allowed=['allow','deny'];$pdo->beginTransaction();
      try { $del=$pdo->prepare('DELETE FROM member_permissions WHERE id_member=?');$del->execute([$member]);$ins=$pdo->prepare('INSERT INTO member_permissions(id_member,id_permission,efek) SELECT ?,id_permission,? FROM permissions WHERE kode_permission=?');
        foreach($settings as $code=>$effect){if(!is_string($code)||!in_array($effect,$allowed,true))continue;$ins->execute([$member,$effect,$code]);}
        $pdo->commit();
        audit($pdo, $businessId, (int)$u['id_pengguna'], 'member_permissions_save', ['target' => 'business_members', 'id' => $member, 'permissions' => $settings]);
        out(['success'=>true,'message'=>'Hak akses anggota berhasil disimpan.']);
      } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    if($action==='members_list') {
      $q=$pdo->prepare("SELECT bm.id_member,bm.id_pengguna,bm.status_keanggotaan,bm.jabatan,bm.joined_at,u.username,u.email,u.nama_lengkap,r.kode_role,r.nama_role FROM business_members bm JOIN pengguna u ON u.id_pengguna=bm.id_pengguna JOIN roles r ON r.id_role=bm.id_role WHERE bm.id_business=? ORDER BY FIELD(r.kode_role,'owner','admin','karyawan'),u.nama_lengkap");
      $q->execute([$businessId]); out(['data'=>$q->fetchAll(),'roles'=>$roles,'current_role'=>$ctx['kode_role']]);
    }
    if($action==='invite_member') {
      $target=strv($input['identifier']??''); $role=strv($input['role']??'karyawan');
      if($target==='')out(['error'=>'Username atau email wajib diisi.'],422);
      if(!isset($roleMap[$role])||$role==='owner')out(['error'=>'Role undangan tidak valid.'],422);
      $q=$pdo->prepare("SELECT id_pengguna FROM pengguna WHERE username=? OR email=? LIMIT 1"); $q->execute([$target,$target]); $targetUser=$q->fetchColumn();
      if(!$targetUser)out(['error'=>'Akun tidak ditemukan. Pengguna harus membuat akun terlebih dahulu, atau gunakan fitur Buat Akun Karyawan.'],404);
      if((int)$targetUser===(int)$u['id_pengguna'])out(['error'=>'Anda tidak dapat mengundang akun sendiri.'],422);
      $m=$pdo->prepare("SELECT status_keanggotaan FROM business_members WHERE id_business=? AND id_pengguna=?");$m->execute([$businessId,$targetUser]);$existing=$m->fetchColumn();
      if($existing==='aktif')out(['error'=>'Pengguna tersebut sudah menjadi anggota usaha ini.'],409);
      $pending=$pdo->prepare("SELECT id_invitation FROM business_invitations WHERE id_business=? AND id_pengguna=? AND status='pending'");$pending->execute([$businessId,$targetUser]);if($pending->fetchColumn())out(['error'=>'Undangan untuk pengguna tersebut masih menunggu respons.'],409);
      $q=$pdo->prepare("INSERT INTO business_invitations(id_business,id_pengguna,id_role,invited_by) VALUES(?,?,?,?)");$q->execute([$businessId,$targetUser,$roleMap[$role]['id_role'],$u['id_pengguna']]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'invite_member', ['target' => 'business_invitations', 'id' => (int)$targetUser, 'username' => $target, 'role' => $role]);
      out(['success'=>true,'message'=>'Undangan berhasil dikirim. Undangan akan muncul di Business Hub pengguna tersebut.'],201);
    }
    if($action==='create_member_account') {
      $username=strv($input['username']??'');$name=strv($input['nama_lengkap']??'');$email=strv($input['email']??'');$password=(string)($input['password']??'');$role=strv($input['role']??'karyawan');$position=strv($input['jabatan']??'');
      $idKaryawan=null;if(isset($input['id_karyawan'])&&$input['id_karyawan']!==''&&$input['id_karyawan']!==null){$idKaryawan=(int)$input['id_karyawan'];if($idKaryawan<=0)out(['error'=>'Data karyawan tidak valid.'],422);$q=$pdo->prepare("SELECT id_business FROM karyawan WHERE id_karyawan=? AND id_business=?");$q->execute([$idKaryawan,$businessId]);if(!$q->fetchColumn())out(['error'=>'Data karyawan tidak ditemukan pada usaha aktif.'],422);$q=$pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_karyawan=? LIMIT 1");$q->execute([$idKaryawan]);if($q->fetchColumn())out(['error'=>'Karyawan tersebut sudah tertaut ke akun lain.'],422);}
      if(!preg_match('/^[A-Za-z0-9_.-]{3,50}$/',$username))out(['error'=>'Username 3–50 karakter; gunakan huruf, angka, titik, garis bawah, atau strip.'],422);
      if($name==='')out(['error'=>'Nama lengkap wajib diisi.'],422);
      if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))out(['error'=>'Format email tidak valid.'],422);
      if(strlen($password)<8)out(['error'=>'Password minimal 8 karakter.'],422);
      if(!isset($roleMap[$role])||$role==='owner')out(['error'=>'Role akun tidak valid.'],422);
      if($position!==''&&mb_strlen($position)>100)out(['error'=>'Jabatan maksimal 100 karakter.'],422);
      $q=$pdo->prepare("SELECT COUNT(*) FROM pengguna WHERE username=? OR (?<>'' AND email=?)");$q->execute([$username,$email,$email]);if((int)$q->fetchColumn()>0)out(['error'=>'Username atau email sudah digunakan.'],409);
      $pdo->beginTransaction();
      try {
        $q=$pdo->prepare("INSERT INTO pengguna(username,password_hash,nama_lengkap,email,peran,status_aktif,id_karyawan) VALUES(?,?,?,?, 'karyawan',1,?)");$q->execute([$username,password_hash($password,PASSWORD_DEFAULT),$name,$email!==''?$email:null,$idKaryawan]);$newUser=(int)$pdo->lastInsertId();
        $q=$pdo->prepare("INSERT INTO business_members(id_business,id_pengguna,id_role,status_keanggotaan,diundang_oleh,jabatan) VALUES(?,?,?,'aktif',?,?)");$q->execute([$businessId,$newUser,$roleMap[$role]['id_role'],$u['id_pengguna'],$position!==''?$position:null]);
        $pdo->commit();
        audit($pdo, $businessId, (int)$u['id_pengguna'], 'create_member_account', ['target' => 'pengguna', 'id' => $newUser, 'username' => $username, 'role' => $role]);
        out(['success'=>true,'message'=>'Akun berhasil dibuat dan langsung ditambahkan ke usaha.','username'=>$username],201);
      } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    if($action==='update_member_role') {
      $member=(int)($input['id_member']??0);$role=strv($input['role']??'');$position=strv($input['jabatan']??'');
      if(!isset($roleMap[$role]))out(['error'=>'Role tidak valid.'],422);
      $q=$pdo->prepare("SELECT bm.id_pengguna,r.kode_role FROM business_members bm JOIN roles r ON r.id_role=bm.id_role WHERE bm.id_member=? AND bm.id_business=?");
      $q->execute([$member,$businessId]);$target=$q->fetch(PDO::FETCH_ASSOC);
      if(!$target)out(['error'=>'Anggota tidak ditemukan.'],404);
      $memberUser=(int)$target['id_pengguna'];$targetRole=$target['kode_role'];
      if($memberUser===(int)$u['id_pengguna'] && ($role!=='owner'||$ctx['kode_role']!=='owner'))out(['error'=>'Anda tidak dapat mengubah role akun sendiri.'],403);
      if($role==='owner' && $ctx['kode_role']!=='owner')out(['error'=>'Hanya Owner yang dapat menetapkan Owner.'],403);
      if($targetRole==='owner'){
        if($ctx['kode_role']!=='owner')out(['error'=>'Hanya Owner yang dapat mengubah anggota ber-role Owner.'],403);
        if($role!=='owner'){ $ownerCount=$pdo->prepare("SELECT COUNT(*) FROM business_members bm JOIN roles r ON r.id_role=bm.id_role WHERE bm.id_business=? AND bm.status_keanggotaan='aktif' AND r.kode_role='owner' AND bm.id_member<>?");$ownerCount->execute([$businessId,$member]);if((int)$ownerCount->fetchColumn()<1)out(['error'=>'Usaha harus memiliki minimal satu Owner.'],422); }
      }
      $q=$pdo->prepare("UPDATE business_members SET id_role=?,jabatan=? WHERE id_member=? AND id_business=?");$q->execute([$roleMap[$role]['id_role'],$position!==''?$position:null,$member,$businessId]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'update_member_role', ['target' => 'business_members', 'id' => $member, 'sebelum' => ['role' => $targetRole], 'sesudah' => ['role' => $role, 'jabatan' => $position]]);
      out(['success'=>true]);
    }
    if($action==='remove_member') {
      $member=(int)($input['id_member']??0);
      $q=$pdo->prepare("SELECT bm.id_pengguna,r.kode_role FROM business_members bm JOIN roles r ON r.id_role=bm.id_role WHERE bm.id_member=? AND bm.id_business=?");
      $q->execute([$member,$businessId]);$target=$q->fetch(PDO::FETCH_ASSOC);
      if(!$target)out(['error'=>'Anggota tidak ditemukan.'],404);
      $memberUser=(int)$target['id_pengguna'];$targetRole=$target['kode_role'];
      if($memberUser===(int)$u['id_pengguna'])out(['error'=>'Owner tidak dapat menghapus dirinya sendiri dari usaha.'],422);
      if($targetRole==='owner'){
        if($ctx['kode_role']!=='owner')out(['error'=>'Hanya Owner yang dapat menonaktifkan anggota ber-role Owner.'],403);
        $ownerCount=$pdo->prepare("SELECT COUNT(*) FROM business_members bm JOIN roles r ON r.id_role=bm.id_role WHERE bm.id_business=? AND bm.status_keanggotaan='aktif' AND r.kode_role='owner' AND bm.id_member<>?");$ownerCount->execute([$businessId,$member]);if((int)$ownerCount->fetchColumn()<1)out(['error'=>'Usaha harus memiliki minimal satu Owner.'],422);
      }
      $q=$pdo->prepare("UPDATE business_members SET status_keanggotaan='nonaktif' WHERE id_member=? AND id_business=?");$q->execute([$member,$businessId]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'remove_member', ['target' => 'business_members', 'id' => $member, 'role' => $targetRole]);
      out(['success'=>true]);
    }
    if($action==='reactivate_member') {
      if($ctx['kode_role']!=='owner')out(['error'=>'Hanya Owner yang dapat mengaktifkan kembali anggota.'],403);
      $member=(int)($input['id_member']??0);
      $q=$pdo->prepare("SELECT id_pengguna,status_keanggotaan FROM business_members WHERE id_member=? AND id_business=? LIMIT 1");
      $q->execute([$member,$businessId]);$target=$q->fetch(PDO::FETCH_ASSOC);
      if(!$target)out(['error'=>'Anggota tidak ditemukan.'],404);
      if($target['status_keanggotaan']==='aktif')out(['success'=>true,'message'=>'Anggota sudah aktif.']);
      $q=$pdo->prepare("UPDATE business_members SET status_keanggotaan='aktif' WHERE id_member=? AND id_business=? AND status_keanggotaan='nonaktif'");
      $q->execute([$member,$businessId]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'reactivate_member', ['target' => 'business_members', 'id' => $member]);
      out(['success'=>true,'message'=>'Anggota berhasil diaktifkan kembali.']);
    }
}

// Centralized permission checks for all accounting read/write endpoints.
$requiredPermission = null;
if ($action==='dashboard') $requiredPermission='dashboard.view';
elseif ($action==='list') { $t=strv($_GET['type']??''); $requiredPermission=$t.'.view'; }
elseif ($action==='save') { $t=strv($input['type']??''); $requiredPermission=$t.(((int)($input['id']??0)>0)?'.update':'.create'); }
elseif ($action==='delete') { $t=strv($input['type']??''); $requiredPermission=$t.'.delete'; }
elseif ($action==='coa') $requiredPermission='coa.view';
elseif ($action==='save_coa') $requiredPermission=strv($input['old_kode_akun']??'')!==''?'coa.update':'coa.create';
elseif ($action==='journals') $requiredPermission='journals.view';
elseif ($action==='save_journal') $requiredPermission='journals.create';
elseif ($action==='reports') $requiredPermission='reports.view';
elseif ($action==='settings') $requiredPermission='settings.view';
elseif ($action==='save_settings') $requiredPermission='settings.update';
elseif ($action==='saldo_awal') $requiredPermission='saldo_awal.view';
elseif ($action==='save_saldo_awal') $requiredPermission='saldo_awal.update';
elseif ($action==='transaksi') $requiredPermission='transaksi.view';
elseif ($action==='save_transaksi') $requiredPermission=((int)($input['id']??0)>0)?'transaksi.update':'transaksi.create';
elseif ($action==='validasi_transaksi') $requiredPermission='validasi.update';
elseif ($action==='buku_besar') $requiredPermission='buku_besar.view';
elseif ($action==='pemetaan') $requiredPermission='pemetaan_akun.view';
elseif ($action==='save_pemetaan') $requiredPermission='pemetaan_akun.update';
elseif ($action==='coa_template') $requiredPermission='coa.view';
elseif ($action==='terapkan_template_coa') $requiredPermission='coa.create';
if ($requiredPermission !== null) require_permission($pdo,$ctx,$requiredPermission);

try {
 switch ($action) {
  case 'dashboard':
    $q=$pdo->prepare("SELECT kelompok_akun,SUM(saldo_referensi) total FROM coa WHERE id_business=? GROUP BY kelompok_akun"); $q->execute([$businessId]);
    $s=[]; foreach($q->fetchAll() as $g) $s[$g['kelompok_akun']]=(float)$g['total'];
    $counts=[]; foreach(['barang','pelanggan','pemasok','karyawan'] as $t){$q=$pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE id_business=?");$q->execute([$businessId]);$counts[$t]=(int)$q->fetchColumn();}
    $q=$pdo->prepare("SELECT COUNT(*) FROM jurnal_umum WHERE id_business=? AND status='Posted'");$q->execute([$businessId]);$journalCount=(int)$q->fetchColumn();
    $rev=$s['Pendapatan']??0;$hpp=$s['HPP']??0;$exp=$s['Beban Operasional']??0;
    out(['business'=>$ctx,'summary'=>['aset'=>$s['Aset']??0,'liabilitas'=>$s['Liabilitas']??0,'ekuitas'=>$s['Ekuitas']??0,'pendapatan'=>$rev,'hpp'=>$hpp,'beban'=>$exp,'laba_kotor'=>$rev-$hpp,'laba_bersih'=>$rev-$hpp-$exp],'counts'=>$counts,'journal_count'=>$journalCount]);

  case 'list':
    $type=$_GET['type']??''; $meta=master_meta($type);
    if(!$meta) out(['error'=>'Jenis data tidak valid.'],400);
    $table=$meta['table']; $pk=$meta['pk'];
    if($type==='karyawan'){ $q=$pdo->prepare("SELECT k.*,p.username AS username_akun FROM karyawan k LEFT JOIN pengguna p ON p.id_karyawan=k.id_karyawan WHERE k.id_business=? ORDER BY k.id_karyawan ASC");$q->execute([$businessId]); }
    elseif($type==='bom'){ $q=$pdo->prepare("SELECT b.*, br.nama_barang, bb.nama_bahan FROM bom b JOIN barang br ON br.id_barang=b.id_barang AND br.id_business=b.id_business JOIN bahan_baku bb ON bb.id_bahan=b.id_bahan AND bb.id_business=b.id_business WHERE b.id_business=? ORDER BY b.id_bom ASC");$q->execute([$businessId]); }
    else { $q=$pdo->prepare("SELECT * FROM `$table` WHERE id_business=? ORDER BY `$pk` ASC");$q->execute([$businessId]); }
    out(['data'=>$q->fetchAll()]);

  case 'save':
      $type=strv($input['type']??'');$id=(int)($input['id']??0);
      $meta=master_meta($type);
      if(!$meta)out(['error'=>'Jenis data tidak valid.'],400);
      $table=$meta['table'];$pk=$meta['pk'];$fields=$meta['fields'];
      $vals=[];foreach($fields as $f)$vals[$f]=$input[$f]??null;
      // Default kosong -> 0 untuk kolom numerik, 1 untuk status_aktif.
      foreach($fields as $f){
        if($f==='status_aktif' && ($vals[$f]===null||$vals[$f]===''))$vals[$f]=1;
        elseif(in_array($f,$meta['numeric'],true) && ($vals[$f]===null||$vals[$f]===''))$vals[$f]=0;
      }
      // Koersi status_aktif ke 0/1 agar tidak pernah mengirim NULL ke kolom NOT NULL.
      foreach($fields as $f){
        if($f==='status_aktif')$vals[$f]=(int)(bool)$vals[$f];
      }
      // Kolom wajib.
      foreach($meta['required'] as $f){ if(strv($vals[$f]??'')==='')out(['error'=>'Kolom wajib belum diisi: '.$f],422); }
      // Angka tidak boleh negatif / bukan angka.
      foreach($meta['numeric'] as $f){ $v=$vals[$f]; if(!is_numeric($v)||(float)$v<0)out(['error'=>"Nilai $f tidak valid (tidak boleh negatif)."],422); $vals[$f]=(float)$v; }
      // Relasi wajib milik usaha aktif.
      if($type==='bom'){
        foreach(['id_barang'=>'barang','id_bahan'=>'bahan_baku'] as $fk=>$tbl){
          $chk=$pdo->prepare("SELECT 1 FROM `$tbl` WHERE id_business=? AND $fk=?");$chk->execute([$businessId,(int)$vals[$fk]]);
          if(!$chk->fetchColumn())out(['error'=>"Referensi $fk tidak valid pada usaha aktif."],422);
        }
      }
      if($id){$check=tenant_row($pdo,$table,$pk,$id,$businessId);if(!$check)out(['error'=>'Data tidak ditemukan pada usaha aktif.'],404);$set=implode(',',array_map(fn($f)=>"`$f`=?",$fields));$q=$pdo->prepare("UPDATE `$table` SET $set WHERE `$pk`=? AND id_business=?");$q->execute([...array_values($vals),$id,$businessId]);}
      else{$cols=implode(',',array_map(fn($f)=>"`$f`",$fields));$ph=implode(',',array_fill(0,count($fields)+1,'?'));$q=$pdo->prepare("INSERT INTO `$table` (id_business,$cols) VALUES ($ph)");$q->execute([$businessId,...array_values($vals)]);}
      out(['success'=>true]);

  case 'delete':
    $type=strv($input['type']??'');$id=$input['id']??'';
    $meta=master_meta($type);
    if($type==='coa'){$delId=strv($id);$sebelum=tenant_row($pdo,'coa','kode_akun',$delId,$businessId);$q=$pdo->prepare('DELETE FROM coa WHERE kode_akun=? AND id_business=?');$q->execute([$delId,$businessId]);}
    elseif($type==='transaksi'){
      $delId=(int)$id;
      $sebelum=tenant_row($pdo,'transaksi','id_transaksi',$delId,$businessId);
      if(!$sebelum)out(['error'=>'Transaksi tidak ditemukan pada usaha aktif.'],404);
      if(($sebelum['status']??'')!=='draft')out(['error'=>'Transaksi terverifikasi tidak boleh dihapus. Hanya transaksi berstatus draft yang dapat dihapus.'],422);
      $pdo->beginTransaction();
      try{
        $pdo->prepare('DELETE FROM transaksi_detail WHERE id_transaksi=? AND id_business=?')->execute([$delId,$businessId]);
        $q=$pdo->prepare('DELETE FROM transaksi WHERE id_transaksi=? AND id_business=? AND status=\'draft\'');
        $q->execute([$delId,$businessId]);
        $pdo->commit();
      }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    elseif($meta){[$t,$pk]=[$meta['table'],$meta['pk']];$delId=(int)$id;$sebelum=tenant_row($pdo,$t,$pk,$delId,$businessId);$q=$pdo->prepare("DELETE FROM `$t` WHERE `$pk`=? AND id_business=?");$q->execute([$delId,$businessId]);}
    else out(['error'=>'Jenis data tidak valid.'],400);
    if($q->rowCount()===0)out(['error'=>'Data tidak ditemukan pada usaha aktif.'],404);
    audit($pdo, $businessId, (int)$u['id_pengguna'], 'delete', ['target'=>$type, 'id'=>strv($id), 'sebelum'=>$sebelum]);
    out(['success'=>true]);

  case 'coa':
    $q=$pdo->prepare('SELECT * FROM coa WHERE id_business=? ORDER BY kode_akun');$q->execute([$businessId]);out(['data'=>$q->fetchAll()]);
  case 'save_coa':
    $code=strv($input['kode_akun']??'');$old=strv($input['old_kode_akun']??'');$name=strv($input['nama_akun']??'');$group=strv($input['kelompok_akun']??'');$type=strv($input['jenis_akun']??'');$normal=strv($input['saldo_normal']??'Debit');
    if(!$code||!$name||!$group||!$type||!in_array($normal,['Debit','Kredit'],true))out(['error'=>'Lengkapi data akun dengan benar.'],422);
    if(!in_array($group,['Aset','Liabilitas','Ekuitas','Pendapatan','HPP','Beban Operasional'],true))out(['error'=>'Kelompok akun tidak valid.'],422);
    $sesudah=['kode_akun'=>$code,'nama_akun'=>$name,'kelompok_akun'=>$group,'jenis_akun'=>$type,'saldo_normal'=>$normal,'saldo_referensi'=>(float)($input['saldo_referensi']??0),'status_aktif'=>(int)($input['status_aktif']??1)];
    if($old){$cur=tenant_row($pdo,'coa','kode_akun',$old,$businessId);if(!$cur)out(['error'=>'Akun tidak ditemukan pada usaha aktif.'],404);$status=array_key_exists('status_aktif',$input)?(int)$input['status_aktif']:(int)$cur['status_aktif'];$q=$pdo->prepare('UPDATE coa SET kode_akun=?,nama_akun=?,kelompok_akun=?,jenis_akun=?,saldo_normal=?,saldo_referensi=?,keterangan=?,status_aktif=? WHERE id_business=? AND kode_akun=?');$q->execute([$code,$name,$group,$type,$normal,(float)($input['saldo_referensi']??0),strv($input['keterangan']??''),$status,$businessId,$old]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'save_coa', ['target'=>'coa', 'id'=>$old, 'aksi'=>'update', 'sebelum'=>$cur, 'sesudah'=>$sesudah]);
    }else{$q=$pdo->prepare('INSERT INTO coa(id_business,kode_akun,nama_akun,kelompok_akun,jenis_akun,saldo_normal,saldo_referensi,keterangan,status_aktif) VALUES(?,?,?,?,?,?,?,?,?)');$q->execute([$businessId,$code,$name,$group,$type,$normal,(float)($input['saldo_referensi']??0),strv($input['keterangan']??''),(int)($input['status_aktif']??1)]);
      audit($pdo, $businessId, (int)$u['id_pengguna'], 'save_coa', ['target'=>'coa', 'id'=>$code, 'aksi'=>'create', 'sesudah'=>$sesudah]);
    }out(['success'=>true]);

  case 'journals':
    $q=$pdo->prepare("SELECT j.*,COALESCE(SUM(d.debit),0) total_debit,COALESCE(SUM(d.kredit),0) total_kredit FROM jurnal_umum j LEFT JOIN detail_jurnal d ON d.id_business=j.id_business AND d.id_jurnal=j.id_jurnal WHERE j.id_business=? GROUP BY j.id_business,j.id_jurnal ORDER BY j.tanggal,j.id_jurnal");$q->execute([$businessId]);out(['data'=>$q->fetchAll()]);
  case 'save_journal':
    $date=strv($input['tanggal']??'');$desc=strv($input['keterangan']??'');$rows=$input['details']??[];
    if(!$date||!$desc||!is_array($rows)||count($rows)<2)out(['error'=>'Isi tanggal, keterangan, dan minimal dua baris jurnal.'],422);
    $dt=DateTime::createFromFormat('Y-m-d',$date);if(!$dt||$dt->format('Y-m-d')!==$date)out(['error'=>'Tanggal tidak valid.'],422);
    $debit=0;$credit=0;$clean=[];
    foreach($rows as $r){$code=strv($r['kode_akun']??'');$d=$r['debit']??0;$c=$r['kredit']??0;if(!$code||!is_numeric($d)||!is_numeric($c)||(float)$d<0||(float)$c<0||(((float)$d>0)===((float)$c>0)))out(['error'=>'Baris jurnal tidak valid.'],422);$q=$pdo->prepare('SELECT 1 FROM coa WHERE id_business=? AND kode_akun=? AND status_aktif=1');$q->execute([$businessId,$code]);if(!$q->fetchColumn())out(['error'=>"Akun $code tidak tersedia pada usaha aktif."],422);$debit+=(float)$d;$credit+=(float)$c;$clean[]=[$code,strv($r['keterangan']??''),(float)$d,(float)$c];}
    if(round($debit,2)!==round($credit,2))out(['error'=>'Total debit dan kredit harus seimbang.'],422);
    for($attempt=0;$attempt<3;$attempt++){
      $pdo->beginTransaction();
      try {
        $number='JU-'.date('Ymd-His').'-'.random_int(100,999);$q=$pdo->prepare("INSERT INTO jurnal_umum(id_business,nomor_jurnal,tanggal,keterangan,status) VALUES(?,?,?,?, 'Posted')");$q->execute([$businessId,$number,$date,$desc]);$jid=(int)$pdo->lastInsertId();$d=$pdo->prepare('INSERT INTO detail_jurnal(id_business,id_jurnal,nomor_baris,kode_akun,keterangan,debit,kredit) VALUES(?,?,?,?,?,?,?)');foreach($clean as $i=>$r)$d->execute([$businessId,$jid,$i+1,...$r]);$pdo->commit();
        audit($pdo, $businessId, (int)$u['id_pengguna'], 'save_journal', ['target'=>'jurnal_umum', 'id'=>$jid, 'nomor_jurnal'=>$number, 'tanggal'=>$date, 'keterangan'=>$desc, 'total_debit'=>$debit, 'total_kredit'=>$credit]);
        out(['success'=>true,'nomor_jurnal'=>$number]);
      } catch(PDOException $e){
        if($pdo->inTransaction())$pdo->rollBack();
        if((int)($e->errorInfo[1]??0)===1062){if($attempt<2)continue;out(['error'=>'Nomor jurnal bentrok. Silakan coba lagi.'],409);}
        throw $e;
      }
    }

  case 'reports':
    $start=$_GET['start']??'2000-01-01';$end=$_GET['end']??date('Y-m-d');$q=$pdo->prepare("SELECT c.kode_akun,c.nama_akun,c.kelompok_akun,c.saldo_normal,c.saldo_referensi,COALESCE(SUM(d.debit),0) debit,COALESCE(SUM(d.kredit),0) kredit FROM coa c LEFT JOIN detail_jurnal d ON d.id_business=c.id_business AND d.kode_akun=c.kode_akun LEFT JOIN jurnal_umum j ON j.id_business=d.id_business AND j.id_jurnal=d.id_jurnal AND j.status='Posted' AND j.tanggal BETWEEN ? AND ? WHERE c.id_business=? GROUP BY c.id_business,c.kode_akun ORDER BY c.kode_akun");$q->execute([$start,$end,$businessId]);$rows=$q->fetchAll();$tot=['Aset'=>0,'Liabilitas'=>0,'Ekuitas'=>0,'Pendapatan'=>0,'HPP'=>0,'Beban Operasional'=>0];$trial=[];foreach($rows as $r){$net=(float)$r['debit']-(float)$r['kredit'];$bal=$r['saldo_normal']==='Debit'?$net:-$net;$trial[]=$r+['saldo'=>$bal];if(isset($tot[$r['kelompok_akun']]))$tot[$r['kelompok_akun']]+=$bal;}
    $q=$pdo->prepare("SELECT COUNT(*) FROM jurnal_umum WHERE id_business=? AND status='Posted' AND tanggal BETWEEN ? AND ?");$q->execute([$businessId,$start,$end]);$posted=(int)$q->fetchColumn();$source=$posted===0;if($source){$q=$pdo->prepare('SELECT kelompok_akun,SUM(saldo_referensi) total FROM coa WHERE id_business=? GROUP BY kelompok_akun');$q->execute([$businessId]);foreach($q->fetchAll() as $g)$tot[$g['kelompok_akun']]=(float)$g['total'];}out(['totals'=>$tot,'trial'=>$trial,'source_reference'=>$source,'posted_count'=>$posted]);

  case 'settings': out(['data'=>$ctx]);
  case 'save_settings':
    $cols=['nama_usaha','jenis_usaha','alamat','telepon','email','standar_akuntansi'];$sets=[];$vals=[];
    foreach($cols as $c){ if(!array_key_exists($c,$input))continue; if($c==='nama_usaha' && strv($input[$c])==='')out(['error'=>'Nama usaha wajib diisi.'],422); $sets[]="`$c`=?";$vals[]=strv($input[$c]); }
    if(!$sets)out(['error'=>'Tidak ada data pengaturan yang dikirim.'],422);
    $sebelum=$pdo->prepare('SELECT * FROM businesses WHERE id_business=?');$sebelum->execute([$businessId]);$beforeRow=$sebelum->fetch();
    $sesudah=[];foreach($cols as $c){if(array_key_exists($c,$input))$sesudah[$c]=strv($input[$c]);}
    $q=$pdo->prepare('UPDATE businesses SET '.implode(',',$sets).' WHERE id_business=?');$q->execute([...$vals,$businessId]);
    audit($pdo, $businessId, (int)$u['id_pengguna'], 'save_settings', ['target'=>'businesses', 'id'=>$businessId, 'sebelum'=>$beforeRow ?: null, 'sesudah'=>$sesudah]);
    out(['success'=>true]);

  case 'saldo_awal':
    $tahun=(int)($_GET['tahun']??0);if($tahun<=0)$tahun=(int)date('Y');
    $q=$pdo->prepare('SELECT kode_akun,nama_akun,kelompok_akun,saldo_normal FROM coa WHERE id_business=? AND status_aktif=1 ORDER BY kode_akun');$q->execute([$businessId]);$akun=$q->fetchAll();
    $q=$pdo->prepare('SELECT kode_akun,debit,kredit FROM saldo_awal WHERE id_business=? AND tahun=?');$q->execute([$businessId,$tahun]);$ada=[];foreach($q->fetchAll() as $sa)$ada[$sa['kode_akun']]=['debit'=>(float)$sa['debit'],'kredit'=>(float)$sa['kredit']];
    $data=[];$totD=0;$totK=0;foreach($akun as $a){$r=$ada[$a['kode_akun']]??['debit'=>0,'kredit'=>0];$data[]=$a+$r;$totD+=$r['debit'];$totK+=$r['kredit'];}
    out(['data'=>$data,'tahun'=>$tahun,'total_debit'=>$totD,'total_kredit'=>$totK,'seimbang'=>abs($totD-$totK)<0.01]);

  case 'save_saldo_awal':
    $tahun=(int)($input['tahun']??0);$rows=$input['rows']??[];
    if($tahun<=0||!is_array($rows))out(['error'=>'Data saldo awal tidak valid.'],422);
    $clean=[];foreach($rows as $r){$kode=strv($r['kode_akun']??'');$debit=$r['debit']??0;$kredit=$r['kredit']??0;if($kode==='')continue;if(!is_numeric($debit)||!is_numeric($kredit)||(float)$debit<0||(float)$kredit<0)out(['error'=>'Nilai saldo tidak valid (tidak boleh negatif).'],422);if((float)$debit>0&&(float)$kredit>0)out(['error'=>"Akun $kode tidak boleh berisi debit dan kredit sekaligus."],422);if((float)$debit==0&&(float)$kredit==0)continue;$clean[]=[$kode,(float)$debit,(float)$kredit];}
    $totD=array_sum(array_column($clean,1));$totK=array_sum(array_column($clean,2));
    if(abs($totD-$totK)>0.01)out(['error'=>'Total debit harus sama dengan total kredit. Saldo awal tidak seimbang.'],422);
    $pdo->beginTransaction();
    try{
      $pdo->prepare('DELETE FROM saldo_awal WHERE id_business=? AND tahun=?')->execute([$businessId,$tahun]);
      $ins=$pdo->prepare('INSERT INTO saldo_awal(id_business,tahun,kode_akun,debit,kredit) VALUES(?,?,?,?,?)');
      foreach($clean as $c)$ins->execute([$businessId,$tahun,$c[0],$c[1],$c[2]]);
      $pdo->commit();
      audit($pdo,$businessId,(int)$u['id_pengguna'],'save_saldo_awal',['target'=>'saldo_awal','id'=>$tahun,'total_debit'=>$totD,'total_kredit'=>$totK]);
      out(['success'=>true]);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

  case 'transaksi':
    $trxId=(int)($_GET['id']??0);
    if($trxId>0){
      $q=$pdo->prepare("SELECT t.*, COALESCE(pl.nama_pelanggan,'') AS nama_pelanggan, COALESCE(ps.nama_pemasok,ps.nama_kontak,'') AS nama_pemasok FROM transaksi t LEFT JOIN pelanggan pl ON pl.id_pelanggan=t.id_pelanggan AND pl.id_business=t.id_business LEFT JOIN pemasok ps ON ps.id_pemasok=t.id_pemasok AND ps.id_business=t.id_business WHERE t.id_transaksi=? AND t.id_business=? LIMIT 1");
      $q->execute([$trxId,$businessId]);$trx=$q->fetch();
      if(!$trx)out(['error'=>'Transaksi tidak ditemukan pada usaha aktif.'],404);
      $d=$pdo->prepare('SELECT id_detail,keterangan,qty,harga_satuan,subtotal FROM transaksi_detail WHERE id_transaksi=? AND id_business=? ORDER BY id_detail');
      $d->execute([$trxId,$businessId]);
      $trx['details']=$d->fetchAll();
      out(['data'=>$trx]);
    }
    $q=$pdo->prepare("SELECT t.*, COALESCE(pl.nama_pelanggan,'') AS nama_pelanggan, COALESCE(ps.nama_pemasok,ps.nama_kontak,'') AS nama_pemasok FROM transaksi t LEFT JOIN pelanggan pl ON pl.id_pelanggan=t.id_pelanggan AND pl.id_business=t.id_business LEFT JOIN pemasok ps ON ps.id_pemasok=t.id_pemasok AND ps.id_business=t.id_business WHERE t.id_business=? ORDER BY t.tanggal DESC, t.id_transaksi DESC");
    $q->execute([$businessId]);out(['data'=>$q->fetchAll()]);

  case 'save_transaksi':
    $id=(int)($input['id']??0);
    $tanggal=strv($input['tanggal']??'');$jenis=strv($input['jenis']??'');$keterangan=strv($input['keterangan']??'');
    $idPelanggan=$input['id_pelanggan']??null;$idPemasok=$input['id_pemasok']??null;$idMetode=$input['id_metode']??null;
    if(!in_array($jenis,['penjualan','pembelian','pengeluaran','penerimaan'],true))out(['error'=>'Jenis transaksi tidak valid.'],422);
    $dt=DateTime::createFromFormat('Y-m-d',$tanggal);if(!$dt||$dt->format('Y-m-d')!==$tanggal)out(['error'=>'Tanggal tidak valid.'],422);
    $details=$input['details']??[];if(!is_array($details)||count($details)<1)out(['error'=>'Detail transaksi wajib diisi minimal satu baris.'],422);
    $clean=[];$total=0;foreach($details as $r){$dk=strv($r['keterangan']??'');$qty=$r['qty']??1;$hs=$r['harga_satuan']??0;if(!is_numeric($qty)||!is_numeric($hs)||(float)$qty<0||(float)$hs<0)out(['error'=>'Qty atau harga satuan tidak valid.'],422);$sub=(float)$qty*(float)$hs;$total+=$sub;$clean[]=[$dk,(float)$qty,(float)$hs,$sub];}
    if($idMetode!==null&&$idMetode!==''){$m=(int)$idMetode;$q=$pdo->prepare('SELECT 1 FROM metode_pembayaran WHERE id_metode=? AND id_business=?');$q->execute([$m,$businessId]);if(!$q->fetchColumn())out(['error'=>'Metode pembayaran tidak valid.'],422);}
    if($idPelanggan!==null&&$idPelanggan!==''){$m=(int)$idPelanggan;$q=$pdo->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan=? AND id_business=?');$q->execute([$m,$businessId]);if(!$q->fetchColumn())out(['error'=>'Pelanggan tidak valid pada usaha aktif.'],422);}
    if($idPemasok!==null&&$idPemasok!==''){$m=(int)$idPemasok;$q=$pdo->prepare('SELECT 1 FROM pemasok WHERE id_pemasok=? AND id_business=?');$q->execute([$m,$businessId]);if(!$q->fetchColumn())out(['error'=>'Pemasok tidak valid pada usaha aktif.'],422);}
    $pid=$idPelanggan!==null&&$idPelanggan!==''?(int)$idPelanggan:null;$pid2=$idPemasok!==null&&$idPemasok!==''?(int)$idPemasok:null;$pmid=$idMetode!==null&&$idMetode!==''?(int)$idMetode:null;
    if($id){$cur=tenant_row($pdo,'transaksi','id_transaksi',$id,$businessId);if(!$cur)out(['error'=>'Transaksi tidak ditemukan.'],404);if(($cur['status']??'')!=='draft')out(['error'=>'Hanya transaksi berstatus draft yang dapat diubah.'],422);}
    for($attempt=0;$attempt<3;$attempt++){
      $pdo->beginTransaction();
      try{
        $nomor='';
        if($id){
          $q=$pdo->prepare("UPDATE transaksi SET tanggal=?,jenis=?,id_pelanggan=?,id_pemasok=?,id_metode=?,keterangan=?,total=? WHERE id_transaksi=? AND id_business=? AND status='draft'");$q->execute([$tanggal,$jenis,$pid,$pid2,$pmid,$keterangan,$total,$id,$businessId]);$tid=$id;
        }else{
          $nomor=next_transaction_number($pdo,$businessId,$tanggal);
          $q=$pdo->prepare("INSERT INTO transaksi(id_business,nomor_transaksi,tanggal,jenis,id_pelanggan,id_pemasok,id_metode,keterangan,total,status,dibuat_oleh) VALUES(?,?,?,?,?,?,?,?,?,'draft',?)");$q->execute([$businessId,$nomor,$tanggal,$jenis,$pid,$pid2,$pmid,$keterangan,$total,$u['id_pengguna']]);$tid=(int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM transaksi_detail WHERE id_transaksi=? AND id_business=?')->execute([$tid,$businessId]);
        $d=$pdo->prepare('INSERT INTO transaksi_detail(id_transaksi,id_business,keterangan,qty,harga_satuan,subtotal) VALUES(?,?,?,?,?,?)');
        foreach($clean as $c)$d->execute([$tid,$businessId,$c[0],$c[1],$c[2],$c[3]]);
        $pdo->commit();
        audit($pdo,$businessId,(int)$u['id_pengguna'],'save_transaksi',['target'=>'transaksi','id'=>$tid,'nomor_transaksi'=>$nomor,'jenis'=>$jenis,'total'=>$total]);
        out(['success'=>true,'id_transaksi'=>$tid,'nomor_transaksi'=>$nomor,'total'=>$total]);
      }catch(PDOException $e){
        if($pdo->inTransaction())$pdo->rollBack();
        if((int)($e->errorInfo[1]??0)===1062){if($attempt<2)continue;out(['error'=>'Nomor transaksi bentrok. Silakan coba lagi.'],409);}
        throw $e;
      }
    }

  case 'validasi_transaksi':
    $id=(int)($input['id']??0);$aksi=strv($input['aksi']??'');
    if(!in_array($aksi,['setuju','tolak'],true))out(['error'=>'Aksi tidak valid.'],422);
    $pdo->beginTransaction();
    try{
      $q=$pdo->prepare('SELECT * FROM transaksi WHERE id_transaksi=? AND id_business=? FOR UPDATE');$q->execute([$id,$businessId]);$trx=$q->fetch();
      if(!$trx){$pdo->rollBack();out(['error'=>'Transaksi tidak ditemukan.'],404);}
      if(($trx['status']??'')!=='draft'){$pdo->rollBack();out(['error'=>'Transaksi sudah diproses dan tidak dapat divalidasi ulang.'],422);}
      if($aksi==='tolak'){
        $q=$pdo->prepare("UPDATE transaksi SET status='ditolak' WHERE id_transaksi=? AND id_business=? AND status='draft'");$q->execute([$id,$businessId]);
        $pdo->commit();
        audit($pdo,$businessId,(int)$u['id_pengguna'],'validasi_transaksi',['target'=>'transaksi','id'=>$id,'aksi'=>'tolak','nomor_transaksi'=>$trx['nomor_transaksi']]);
        out(['success'=>true,'status'=>'ditolak']);
      }
      $q=$pdo->prepare('SELECT posisi,kode_akun FROM pemetaan_akun WHERE id_business=? AND jenis_transaksi=? ORDER BY urutan');$q->execute([$businessId,$trx['jenis']]);$pemetaan=$q->fetchAll();
      if(!$pemetaan){$pdo->rollBack();out(['error'=>'Pemetaan akun belum diisi untuk jenis transaksi '.$trx['jenis'].'. Buka menu Pemetaan Akun dan isi aturan debit/kredit untuk jenis ini sebelum memvalidasi.'],422);}
      $debitAccount=null;$kreditAccount=null;
      foreach($pemetaan as $p){if($p['posisi']==='debit'&&$debitAccount===null)$debitAccount=$p['kode_akun'];elseif($p['posisi']==='kredit'&&$kreditAccount===null)$kreditAccount=$p['kode_akun'];}
      if(!$debitAccount||!$kreditAccount){$pdo->rollBack();out(['error'=>'Pemetaan akun belum lengkap: butuh minimal satu akun debit dan satu akun kredit untuk jenis '.$trx['jenis'].'.'],422);}
      $total=(float)$trx['total'];$ket='Transaksi '.$trx['nomor_transaksi'].' (validasi)';
      $nomorJurnal='JU-'.date('Ymd-His').'-'.random_int(100,999);
      $q=$pdo->prepare("INSERT INTO jurnal_umum(id_business,nomor_jurnal,tanggal,keterangan,status) VALUES(?,?,?,?, 'Posted')");$q->execute([$businessId,$nomorJurnal,$trx['tanggal'],$ket]);$jid=(int)$pdo->lastInsertId();
      $d=$pdo->prepare('INSERT INTO detail_jurnal(id_business,id_jurnal,nomor_baris,kode_akun,keterangan,debit,kredit) VALUES(?,?,?,?,?,?,?)');
      $d->execute([$businessId,$jid,1,$debitAccount,$ket,$total,0.00]);
      $d->execute([$businessId,$jid,2,$kreditAccount,$ket,0.00,$total]);
      $q=$pdo->prepare("UPDATE transaksi SET status='divalidasi',id_jurnal=?,divalidasi_oleh=?,divalidasi_pada=NOW() WHERE id_transaksi=? AND id_business=? AND status='draft'");$q->execute([$jid,$u['id_pengguna'],$id,$businessId]);
      $pdo->commit();
      audit($pdo,$businessId,(int)$u['id_pengguna'],'validasi_transaksi',['target'=>'transaksi','id'=>$id,'aksi'=>'setuju','nomor_transaksi'=>$trx['nomor_transaksi'],'nomor_jurnal'=>$nomorJurnal]);
      out(['success'=>true,'id_jurnal'=>$jid,'nomor_jurnal'=>$nomorJurnal]);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

  case 'buku_besar':
    $kode=strv($_GET['kode_akun']??'');$start=strv($_GET['start']??'');$end=strv($_GET['end']??'');
    if($kode==='')out(['error'=>'Parameter kode_akun wajib diisi.'],422);
    $q=$pdo->prepare('SELECT * FROM coa WHERE id_business=? AND kode_akun=?');$q->execute([$businessId,$kode]);$akun=$q->fetch();
    if(!$akun)out(['error'=>'Akun tidak ditemukan pada usaha aktif.'],404);
    $tahun=$start!==''?(int)substr($start,0,4):(int)date('Y');
    $q=$pdo->prepare('SELECT debit,kredit FROM saldo_awal WHERE id_business=? AND tahun=? AND kode_akun=?');$q->execute([$businessId,$tahun,$kode]);$sa=$q->fetch();
    $saldoAwal=$sa?(float)(($akun['saldo_normal']==='Debit')?($sa['debit']-$sa['kredit']):($sa['kredit']-$sa['debit'])):0.0;
    $sql="SELECT j.tanggal,j.nomor_jurnal,d.keterangan,d.debit,d.kredit FROM detail_jurnal d JOIN jurnal_umum j ON j.id_jurnal=d.id_jurnal AND j.id_business=d.id_business AND j.status='Posted' WHERE d.id_business=? AND d.kode_akun=? ";$params=[$businessId,$kode];
    if($start!==''){$sql.=' AND j.tanggal>=?';$params[]=$start;}
    if($end!==''){$sql.=' AND j.tanggal<=?';$params[]=$end;}
    $sql.=' ORDER BY j.tanggal,j.id_jurnal,d.nomor_baris';
    $q=$pdo->prepare($sql);$q->execute($params);
    $rows=[];$running=$saldoAwal;$normal=$akun['saldo_normal'];
    foreach($q->fetchAll() as $r){$deb=(float)$r['debit'];$kre=(float)$r['kredit'];$running+=($normal==='Debit')?($deb-$kre):($kre-$deb);$rows[]=$r+['debit'=>$deb,'kredit'=>$kre,'saldo'=>$running];}
    out(['akun'=>$akun,'saldo_awal'=>$saldoAwal,'tahun'=>$tahun,'data'=>$rows]);

  case 'pemetaan':
    $q=$pdo->prepare('SELECT * FROM pemetaan_akun WHERE id_business=? ORDER BY jenis_transaksi,urutan');$q->execute([$businessId]);$all=$q->fetchAll();
    $grouped=[];foreach($all as $r)$grouped[$r['jenis_transaksi']][]=$r;
    out(['data'=>$grouped,'all'=>$all]);

  case 'save_pemetaan':
    $jt=strv($input['jenis_transaksi']??'');$rows=$input['rows']??[];
    if(!in_array($jt,['penjualan','pembelian','pengeluaran','penerimaan'],true))out(['error'=>'Jenis transaksi tidak valid.'],422);
    if(!is_array($rows))out(['error'=>'Data pemetaan tidak valid.'],422);
    $clean=[];foreach($rows as $r){$pos=strv($r['posisi']??'');$kode=strv($r['kode_akun']??'');if(!in_array($pos,['debit','kredit'],true)||$kode==='')out(['error'=>'Baris pemetaan tidak valid (posisi debit/kredit dan kode akun wajib).'],422);$q=$pdo->prepare('SELECT 1 FROM coa WHERE id_business=? AND kode_akun=? AND status_aktif=1');$q->execute([$businessId,$kode]);if(!$q->fetchColumn())out(['error'=>'Akun '.$kode.' tidak tersedia pada usaha aktif.'],422);$clean[]=[$pos,$kode];}
    $pdo->beginTransaction();
    try{
      $pdo->prepare('DELETE FROM pemetaan_akun WHERE id_business=? AND jenis_transaksi=?')->execute([$businessId,$jt]);
      $ins=$pdo->prepare('INSERT INTO pemetaan_akun(id_business,jenis_transaksi,urutan,posisi,kode_akun) VALUES(?,?,?,?,?)');
      foreach($clean as $i=>$c)$ins->execute([$businessId,$jt,$i+1,$c[0],$c[1]]);
      $pdo->commit();
      audit($pdo,$businessId,(int)$u['id_pengguna'],'save_pemetaan',['target'=>'pemetaan_akun','id'=>$jt,'rows'=>$clean]);
      out(['success'=>true]);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

  case 'coa_template':
    $kategori=strv($_GET['kategori']??'');
    $template=coa_template_for_kategori($kategori);
    if(!$template)out(['error'=>'Kategori tidak valid. Gunakan jasa, dagang, atau manufaktur.'],422);
    out(['kategori'=>$kategori,'data'=>$template]);

  case 'terapkan_template_coa':
    $kategori=strv($input['kategori']??'');
    $template=coa_template_for_kategori($kategori);
    if(!$template)out(['error'=>'Kategori tidak valid. Gunakan jasa, dagang, atau manufaktur.'],422);
    $pdo->beginTransaction();
    try{
      $q=$pdo->prepare('SELECT kode_akun FROM coa WHERE id_business=?');$q->execute([$businessId]);$have=array_fill_keys(array_map('strval',$q->fetchAll(PDO::FETCH_COLUMN)),true);
      $added=0;$ins=$pdo->prepare('INSERT INTO coa(id_business,kode_akun,nama_akun,kelompok_akun,jenis_akun,saldo_normal,saldo_referensi,keterangan,status_aktif) VALUES(?,?,?,?,?,?,0,?,1)');
      foreach($template as $a){$code=(string)$a[0];if(isset($have[$code]))continue;$ins->execute([$businessId,$code,$a[1],$a[2],$a[3],$a[4],'Akun template kategori '.$kategori]);$added++;$have[$code]=true;}
      $pdo->commit();
      audit($pdo,$businessId,(int)$u['id_pengguna'],'terapkan_template_coa',['target'=>'coa','id'=>$kategori,'ditambahkan'=>$added]);
      out(['success'=>true,'ditambahkan'=>$added]);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

  case 'audit_logs':
    if (($ctx['kode_role'] ?? '') !== 'owner') out(['error' => 'Hanya Owner yang dapat melihat log aktivitas.'], 403);
    $limit = max(1, min((int)($_GET['limit'] ?? 100), 500));
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $q = $pdo->prepare('SELECT id_log, aksi, entitas, id_entitas, detail, ip_address, created_at FROM audit_logs WHERE id_business = ? ORDER BY id_log DESC LIMIT ? OFFSET ?');
    $q->bindValue(1, $businessId, PDO::PARAM_INT);
    $q->bindValue(2, $limit, PDO::PARAM_INT);
    $q->bindValue(3, $offset, PDO::PARAM_INT);
    $q->execute();
    out(['data' => $q->fetchAll()]);
  default: out(['error'=>'Unknown action'],404);
 }
} catch (Throwable $e) {
 if($pdo->inTransaction())$pdo->rollBack();
 if($e instanceof PDOException){$code=(int)($e->errorInfo[1]??0);if($code===1062)out(['error'=>'Kode sudah dipakai pada usaha ini.'],409);if($code===1048)out(['error'=>'Ada kolom wajib yang belum diisi.'],422);if($code===1451||$code===1452)out(['error'=>'Data masih terhubung dengan transaksi lain atau relasi tidak valid.'],409);error_log('PDOException: '.$e->getMessage());out(['error'=>'Terjadi kesalahan pada server. Silakan coba lagi.'],500);}
 error_log('Throwable: '.$e->getMessage());out(['error'=>'Terjadi kesalahan pada server. Silakan coba lagi.'],500);
}
