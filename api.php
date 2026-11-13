<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/config/database.php';
require __DIR__ . '/config/auth.php';

function out($data, int $code=200): void {
    http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function body(): array {
    $raw=file_get_contents('php://input'); $v=json_decode($raw,true);
    return is_array($v)?$v:$_POST;
}
function strv($v): string { return trim((string)($v ?? '')); }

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
$action = $_GET['action'] ?? '';
$input = body();

// Public self-registration. New users start without a business; they can create one in Business Hub.
if ($action === 'register') {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') out(['error' => 'Permintaan ditolak.'], 403);
    $name = strv($input['nama_lengkap'] ?? '');
    $username = strv($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');
    $confirmation = (string)($input['password_confirmation'] ?? '');
    if ($name === '' || mb_strlen($name) > 150) out(['error' => 'Nama lengkap wajib diisi (maksimal 150 karakter).'], 422);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) out(['error' => 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'], 422);
    if (strlen($password) < 8) out(['error' => 'Password minimal 8 karakter.'], 422);
    if (!hash_equals($password, $confirmation)) out(['error' => 'Konfirmasi password tidak sama.'], 422);
    $check = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE BINARY username = BINARY ? LIMIT 1');
    $check->execute([$username]);
    if ($check->fetch()) out(['error' => 'Username tersebut sudah digunakan. Coba variasi lain.'], 409);
    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO pengguna (username, password_hash, nama_lengkap, peran, id_karyawan, status_aktif) VALUES (?, ?, ?, 'karyawan', NULL, 1)");
        $stmt->execute([$username, $hash, $name]);
        $id = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        unset($_SESSION['active_business_id']);
        $_SESSION['id_pengguna'] = $id;
        $_SESSION['username'] = $username;
        $_SESSION['nama_lengkap'] = $name;
        $_SESSION['peran'] = 'karyawan';
        $_SESSION['id_karyawan'] = null;
        out(['success' => true, 'user' => ['username' => $username, 'nama' => $name]]);
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000') out(['error' => 'Username tersebut sudah terdaftar.'], 409);
        throw $e;
    }
}

// Auth actions (processed before login check)
if ($action === 'login') {
    $username = strv($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE username = ? AND status_aktif = 1");
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
        out(['error' => 'Username atau password salah.'], 401);
    }
    session_regenerate_id(true);
    unset($_SESSION['active_business_id']);
    $_SESSION['id_pengguna'] = $row['id_pengguna'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
    $_SESSION['peran'] = $row['peran'];
    $_SESSION['id_karyawan'] = $row['id_karyawan'];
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
    out(['data' => ['username' => $u['username'], 'nama' => $u['nama_lengkap'], 'peran' => $u['peran'], 'id_karyawan' => $u['id_karyawan']]]);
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
      $pdo->commit(); out(['success'=>true]);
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
                (nama_usaha, jenis_usaha, alamat, telepon, email, standar_akuntansi, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $create->execute([
            $nama,
            $jenis !== '' ? $jenis : null,
            $alamat !== '' ? $alamat : null,
            $telepon !== '' ? $telepon : null,
            $email !== '' ? $email : null,
            $standar !== '' ? $standar : 'SAK EMKM',
            $u['id_pengguna']
        ]);
        $businessId = (int)$pdo->lastInsertId();

        $member = $pdo->prepare("
            INSERT INTO business_members (id_business, id_pengguna, id_role, status_keanggotaan)
            VALUES (?, ?, ?, 'aktif')
        ");
        $member->execute([$businessId, $u['id_pengguna'], $ownerRoleId]);

        // Seed COA sesuai sektor pada saat usaha dibuat saja.
        $seed = $pdo->prepare('INSERT INTO coa (id_business,kode_akun,nama_akun,kelompok_akun,jenis_akun,saldo_normal,saldo_referensi,keterangan,status_aktif) VALUES (?,?,?,?,?,?,0,?,1)');
        foreach (coa_template_for_sector($jenis) as $account) {
            [$code,$accountName,$group,$type,$normal] = $account;
            $seed->execute([$businessId,$code,$accountName,$group,$type,$normal,'Akun bawaan sektor '.$jenis]);
        }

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
    out(['success' => true]);
}

// Tenant context: every accounting request must resolve an active membership.
function active_business_context(PDO $pdo): array {
    $u = auth_user();
    $businessId = (int)($_SESSION['active_business_id'] ?? 0);
    if (!$u || $businessId <= 0) out(['error' => 'Pilih usaha terlebih dahulu.'], 409);
    $q = $pdo->prepare("SELECT b.id_business,b.nama_usaha,b.jenis_usaha,b.alamat,b.telepon,b.email,b.standar_akuntansi,bm.id_member,r.kode_role,r.nama_role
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
        $pdo->commit();out(['success'=>true,'message'=>'Hak akses anggota berhasil disimpan.']);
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
      out(['success'=>true,'message'=>'Undangan berhasil dikirim. Undangan akan muncul di Business Hub pengguna tersebut.'],201);
    }
    if($action==='create_member_account') {
      $username=strv($input['username']??'');$name=strv($input['nama_lengkap']??'');$email=strv($input['email']??'');$password=(string)($input['password']??'');$role=strv($input['role']??'karyawan');$position=strv($input['jabatan']??'');
      if(!preg_match('/^[A-Za-z0-9_.-]{3,50}$/',$username))out(['error'=>'Username 3–50 karakter; gunakan huruf, angka, titik, garis bawah, atau strip.'],422);
      if($name==='')out(['error'=>'Nama lengkap wajib diisi.'],422);
      if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))out(['error'=>'Format email tidak valid.'],422);
      if(strlen($password)<8)out(['error'=>'Password minimal 8 karakter.'],422);
      if(!isset($roleMap[$role])||$role==='owner')out(['error'=>'Role akun tidak valid.'],422);
      if($position!==''&&mb_strlen($position)>100)out(['error'=>'Jabatan maksimal 100 karakter.'],422);
      $q=$pdo->prepare("SELECT COUNT(*) FROM pengguna WHERE username=? OR (?<>'' AND email=?)");$q->execute([$username,$email,$email]);if((int)$q->fetchColumn()>0)out(['error'=>'Username atau email sudah digunakan.'],409);
      $pdo->beginTransaction();
      try {
        $q=$pdo->prepare("INSERT INTO pengguna(username,password_hash,nama_lengkap,email,peran,status_aktif) VALUES(?,?,?,?, 'karyawan',1)");$q->execute([$username,password_hash($password,PASSWORD_DEFAULT),$name,$email!==''?$email:null]);$newUser=(int)$pdo->lastInsertId();
        $q=$pdo->prepare("INSERT INTO business_members(id_business,id_pengguna,id_role,status_keanggotaan,diundang_oleh,jabatan) VALUES(?,?,?,'aktif',?,?)");$q->execute([$businessId,$newUser,$roleMap[$role]['id_role'],$u['id_pengguna'],$position!==''?$position:null]);
        $pdo->commit();out(['success'=>true,'message'=>'Akun berhasil dibuat dan langsung ditambahkan ke usaha.','username'=>$username],201);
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
      $q=$pdo->prepare("UPDATE business_members SET id_role=?,jabatan=? WHERE id_member=? AND id_business=?");$q->execute([$roleMap[$role]['id_role'],$position!==''?$position:null,$member,$businessId]);out(['success'=>true]);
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
      $q=$pdo->prepare("UPDATE business_members SET status_keanggotaan='nonaktif' WHERE id_member=? AND id_business=?");$q->execute([$member,$businessId]);out(['success'=>true]);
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
    $type=$_GET['type']??''; $map=['barang'=>['barang','id_barang'],'pelanggan'=>['pelanggan','id_pelanggan'],'pemasok'=>['pemasok','id_pemasok'],'karyawan'=>['karyawan','id_karyawan']];
    if(!isset($map[$type])) out(['error'=>'Jenis data tidak valid.'],400);
    [$table,$pk]=$map[$type]; $q=$pdo->prepare("SELECT * FROM `$table` WHERE id_business=? ORDER BY `$pk` ASC");$q->execute([$businessId]);out(['data'=>$q->fetchAll()]);

  case 'save':
    $type=strv($input['type']??'');$id=(int)($input['id']??0);
    $map=['barang'=>['barang','id_barang',['kode_barang','nama_barang','kategori','satuan','stok','harga_beli','harga_jual','status_aktif']],
      'pelanggan'=>['pelanggan','id_pelanggan',['kode_pelanggan','nama_pelanggan','no_telepon','email','alamat']],
      'pemasok'=>['pemasok','id_pemasok',['kode_pemasok','nama_pemasok','no_telepon','email','alamat']],
      'karyawan'=>['karyawan','id_karyawan',['kode_karyawan','nama_karyawan','jabatan','no_telepon','alamat','status_aktif']]];
    if(!isset($map[$type]))out(['error'=>'Jenis data tidak valid.'],400);
    [$table,$pk,$fields]=$map[$type];$vals=[];foreach($fields as $f)$vals[$f]=$input[$f]??null;
    foreach($vals as $f=>$v){if($v===null && in_array($f,['stok','harga_beli','harga_jual','status_aktif'],true))$vals[$f]=($f==='status_aktif'?1:0);}
    if($type==='barang' && strv($vals['satuan'])==='')out(['error'=>'Satuan wajib diisi.'],422);
    if(strv($vals[$fields[0]])===''||strv($vals[$fields[1]])==='')out(['error'=>'Kode dan nama wajib diisi.'],422);
    foreach(['stok','harga_beli','harga_jual'] as $f)if(isset($vals[$f])&&$vals[$f]!==''&&(!is_numeric($vals[$f])||(float)$vals[$f]<0))out(['error'=>"Nilai $f tidak valid."],422);
    if($id){$check=tenant_row($pdo,$table,$pk,$id,$businessId);if(!$check)out(['error'=>'Data tidak ditemukan pada usaha aktif.'],404);$set=implode(',',array_map(fn($f)=>"`$f`=?",$fields));$q=$pdo->prepare("UPDATE `$table` SET $set WHERE `$pk`=? AND id_business=?");$q->execute([...array_values($vals),$id,$businessId]);}
    else{$cols=implode(',',array_map(fn($f)=>"`$f`",$fields));$ph=implode(',',array_fill(0,count($fields)+1,'?'));$q=$pdo->prepare("INSERT INTO `$table` (id_business,$cols) VALUES ($ph)");$q->execute([$businessId,...array_values($vals)]);}
    out(['success'=>true]);

  case 'delete':
    $type=strv($input['type']??'');$id=$input['id']??'';
    $map=['barang'=>['barang','id_barang'],'pelanggan'=>['pelanggan','id_pelanggan'],'pemasok'=>['pemasok','id_pemasok'],'karyawan'=>['karyawan','id_karyawan']];
    if($type==='coa'){$q=$pdo->prepare('DELETE FROM coa WHERE kode_akun=? AND id_business=?');$q->execute([strv($id),$businessId]);}
    elseif(isset($map[$type])){[$t,$pk]=$map[$type];$q=$pdo->prepare("DELETE FROM `$t` WHERE `$pk`=? AND id_business=?");$q->execute([(int)$id,$businessId]);}
    else out(['error'=>'Jenis data tidak valid.'],400);
    if($q->rowCount()===0)out(['error'=>'Data tidak ditemukan pada usaha aktif.'],404);out(['success'=>true]);

  case 'coa':
    $q=$pdo->prepare('SELECT * FROM coa WHERE id_business=? ORDER BY kode_akun');$q->execute([$businessId]);out(['data'=>$q->fetchAll()]);
  case 'save_coa':
    $code=strv($input['kode_akun']??'');$old=strv($input['old_kode_akun']??'');$name=strv($input['nama_akun']??'');$group=strv($input['kelompok_akun']??'');$type=strv($input['jenis_akun']??'');$normal=strv($input['saldo_normal']??'Debit');
    if(!$code||!$name||!$group||!$type||!in_array($normal,['Debit','Kredit'],true))out(['error'=>'Lengkapi data akun dengan benar.'],422);
    if(!in_array($group,['Aset','Liabilitas','Ekuitas','Pendapatan','HPP','Beban Operasional'],true))out(['error'=>'Kelompok akun tidak valid.'],422);
    if($old){$cur=tenant_row($pdo,'coa','kode_akun',$old,$businessId);if(!$cur)out(['error'=>'Akun tidak ditemukan pada usaha aktif.'],404);$status=array_key_exists('status_aktif',$input)?(int)$input['status_aktif']:(int)$cur['status_aktif'];$q=$pdo->prepare('UPDATE coa SET kode_akun=?,nama_akun=?,kelompok_akun=?,jenis_akun=?,saldo_normal=?,saldo_referensi=?,keterangan=?,status_aktif=? WHERE id_business=? AND kode_akun=?');$q->execute([$code,$name,$group,$type,$normal,(float)($input['saldo_referensi']??0),strv($input['keterangan']??''),$status,$businessId,$old]);}
    else{$q=$pdo->prepare('INSERT INTO coa(id_business,kode_akun,nama_akun,kelompok_akun,jenis_akun,saldo_normal,saldo_referensi,keterangan,status_aktif) VALUES(?,?,?,?,?,?,?,?,?)');$q->execute([$businessId,$code,$name,$group,$type,$normal,(float)($input['saldo_referensi']??0),strv($input['keterangan']??''),(int)($input['status_aktif']??1)]);}out(['success'=>true]);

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
        $number='JU-'.date('Ymd-His').'-'.random_int(100,999);$q=$pdo->prepare("INSERT INTO jurnal_umum(id_business,nomor_jurnal,tanggal,keterangan,status) VALUES(?,?,?,?, 'Posted')");$q->execute([$businessId,$number,$date,$desc]);$jid=(int)$pdo->lastInsertId();$d=$pdo->prepare('INSERT INTO detail_jurnal(id_business,id_jurnal,nomor_baris,kode_akun,keterangan,debit,kredit) VALUES(?,?,?,?,?,?,?)');foreach($clean as $i=>$r)$d->execute([$businessId,$jid,$i+1,...$r]);$pdo->commit();out(['success'=>true,'nomor_jurnal'=>$number]);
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
    $q=$pdo->prepare('UPDATE businesses SET '.implode(',',$sets).' WHERE id_business=?');$q->execute([...$vals,$businessId]);out(['success'=>true]);
  default: out(['error'=>'Unknown action'],404);
 }
} catch (Throwable $e) {
 if($pdo->inTransaction())$pdo->rollBack();
 if($e instanceof PDOException){$code=(int)($e->errorInfo[1]??0);if($code===1062)out(['error'=>'Kode sudah dipakai pada usaha ini.'],409);if($code===1048)out(['error'=>'Ada kolom wajib yang belum diisi.'],422);if($code===1451||$code===1452)out(['error'=>'Data masih terhubung dengan transaksi lain atau relasi tidak valid.'],409);error_log('PDOException: '.$e->getMessage());out(['error'=>'Terjadi kesalahan pada server. Silakan coba lagi.'],500);}
 error_log('Throwable: '.$e->getMessage());out(['error'=>'Terjadi kesalahan pada server. Silakan coba lagi.'],500);
}
