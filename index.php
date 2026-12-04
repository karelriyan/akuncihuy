<?php
require __DIR__ . '/config/auth.php';
$user = null;
$u = auth_user();
if (is_array($u)) {
    $user = [
        'username' => $u['username'],
        'nama' => $u['nama_lengkap'],
        'peran' => $u['peran'],
    ];
}
$loggedIn = is_array($user) && !empty($user['username']);
?><!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akuncihuy | Sistem Informasi Akuntansi</title>
<script>try{var t=localStorage.getItem('akuncihuy:theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=8.0">
<script>window.APP_NAME="AKUNCIHUY";window.CSRF_TOKEN=<?php echo json_encode(auth_csrf_token(), JSON_UNESCAPED_UNICODE); ?>;<?php if($loggedIn): ?>window.CURRENT_USER=<?php echo json_encode($user,JSON_UNESCAPED_UNICODE);?>;<?php endif; ?></script>
</head>
<body>
<?php if(!$loggedIn): ?>
<main class="login-screen">
  <div class="theme-slot">
    <button type="button" class="icon-action" id="themeToggle" aria-label="Ganti tema terang atau gelap" aria-pressed="false">
      <svg class="ico-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
      <svg class="ico-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3.6"/><path d="M12 3v2.2M12 18.8V21M4.6 12H2.4M21.6 12h-2.2M6.2 6.2 4.7 4.7M19.3 19.3l-1.5-1.5M6.2 17.8 4.7 19.3M19.3 4.7l-1.5 1.5"/></svg>
    </button>
  </div>
  <div class="blob blob-blue" aria-hidden="true"></div>
  <div class="blob blob-amber" aria-hidden="true"></div>
  <section class="login-card" aria-labelledby="loginHeading">
    <div class="brand-lockup">
      <span class="brand-mark-lg" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8.6 12 4l8 4.6v6.8L12 20l-8-4.6z"/><path d="M12 12.2V20M4 8.6 12 12.2l8-3.6"/></svg>
      </span>
      <div>
        <h2 class="brand-word" id="loginHeading">Akuncihuy</h2>
        <p class="brand-tag">Akuntansi multi-usaha untuk UMKM Indonesia</p>
      </div>
    </div>
    <form id="loginForm" novalidate>
      <div id="loginError" class="error-banner" role="alert"></div>
      <p id="mailNote" class="muted" style="display:none; font-size: var(--fs-sm); margin: 0 0 var(--sp-3);">Verifikasi email belum aktif di server ini. Kamu mungkin tidak menerima tautan verifikasi.</p>
      <div class="field">
        <label for="loginUsername">Username atau Email</label>
        <input id="loginUsername" name="login" type="text" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label for="loginPassword">Password</label>
        <input id="loginPassword" name="password" type="password" autocomplete="current-password" required>
      </div>
      <div id="verifyResendWrap" style="display:none; margin-bottom: var(--sp-3);">
        <p class="muted" style="font-size: var(--fs-sm); margin: 0 0 var(--sp-2);">Kamu tidak bisa masuk karena email belum diverifikasi. Kirim ulang tautan verifikasi ke email kamu:</p>
        <div class="field"><label for="verifyResendEmail">Email</label><input id="verifyResendEmail" type="email" autocomplete="email" placeholder="email@contoh.com"></div>
        <button type="button" class="btn btn-outline btn-block" id="verifyResendBtn">Kirim ulang email verifikasi</button>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Masuk</button>
      <div id="googleDivider" class="options-row" style="margin-top: var(--sp-3); justify-content: center; align-items: center; gap: var(--sp-3); display:none;">
        <span class="muted" style="font-size: var(--fs-sm);">atau</span>
      </div>
      <a class="btn btn-outline btn-block" id="googleLoginBtn" href="google.php?action=start" style="display:none; margin-top: var(--sp-2);">Masuk dengan Google</a>
    </form>
    <div id="registerPrompt" class="options-row" style="margin-top: var(--sp-4); justify-content: center;">
      <span class="muted" style="font-size: var(--fs-sm);">Belum punya akun?</span>
      <button type="button" id="showRegister" class="btn btn-ghost btn-sm">Buat akun</button>
    </div>
    <form id="registerForm" style="display:none; margin-top: var(--sp-4);">
      <h2 class="brand-word" style="font-size: var(--fs-lg); margin: 0 0 var(--sp-4);">Buat Akun Akuncihuy</h2>
      <div id="registerError" class="error-banner" role="alert"></div>
      <div id="registerNotice" class="error-banner" role="status" style="display:none;"></div>
      <div class="field"><label for="registerName">Nama Lengkap</label><input name="nama_lengkap" id="registerName" maxlength="150" required></div>
      <div class="field"><label for="registerUsername">Username</label><input name="username" id="registerUsername" minlength="3" maxlength="50" autocomplete="username" required><small class="muted"></small></div>
      <div class="field"><label for="registerEmail">Email</label><input name="email" id="registerEmail" type="email" autocomplete="email" maxlength="150" required></div>
      <div class="field"><label for="registerPassword">Password</label><input name="password" id="registerPassword" type="password" minlength="8" autocomplete="new-password" required></div>
      <div class="field"><label for="registerPasswordConfirmation">Ulangi Password</label><input name="password_confirmation" id="registerPasswordConfirmation" type="password" minlength="8" autocomplete="new-password" required></div>
      <button class="btn btn-primary btn-block" type="submit">Daftar</button>
      <div class="options-row" style="justify-content: center; margin-top: var(--sp-3);">
        <button type="button" id="showLogin" class="btn btn-ghost btn-sm">Kembali ke Masuk</button>
      </div>
    </form>
  </section>
</main>
<script>
// Muat konfigurasi auth publik: tampilkan/sembunyikan tombol Google & catatan verifikasi email.
(async function initAuthConfig(){
  try {
    const res = await fetch('api.php?action=auth_config');
    const cfg = await res.json();
    if (cfg && cfg.google_enabled) {
      document.getElementById('googleLoginBtn').style.display = 'flex';
      document.getElementById('googleDivider').style.display = 'flex';
    }
    if (cfg && cfg.mail_configured === false) {
      document.getElementById('mailNote').style.display = 'block';
    }
  } catch (e) {}
})();
function showVerifyResend(hint){
  const wrap = document.getElementById('verifyResendWrap');
  const input = document.getElementById('verifyResendEmail');
  if (/@/.test(hint || '')) input.value = hint;
  wrap.style.display = 'block';
  return input;
}
document.getElementById('loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const err = document.getElementById('loginError');
  err.textContent = '';
  document.getElementById('verifyResendWrap').style.display = 'none';
  try {
    const res = await fetch('api.php?action=login', {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-Token':window.CSRF_TOKEN||''}, body:JSON.stringify({login:document.getElementById('loginUsername').value, password:document.getElementById('loginPassword').value})});
    const data = await res.json();
    if (!res.ok || data.error) {
      // 403 dengan needs_verification: tampilkan pesan + tombol kirim ulang verifikasi.
      if (res.status === 403 && data.needs_verification) {
        err.textContent = data.error || 'Email belum diverifikasi.';
        showVerifyResend(document.getElementById('loginUsername').value);
        return;
      }
      throw new Error(data.error || 'Login gagal');
    }
    location.reload();
  } catch (e2) { err.textContent = e2.message; }
});
document.getElementById('verifyResendBtn').addEventListener('click', async () => {
  const btn = document.getElementById('verifyResendBtn');
  const emailInput = document.getElementById('verifyResendEmail');
  const err = document.getElementById('loginError');
  err.textContent = '';
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value)) {
    err.textContent = 'Masukkan alamat email yang valid untuk mengirim ulang verifikasi.';
    emailInput.focus(); return;
  }
  btn.disabled = true; btn.textContent = 'Mengirim…';
  try {
    const res = await fetch('api.php?action=resend_verification', {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-Token':window.CSRF_TOKEN||''}, body:JSON.stringify({email:emailInput.value})});
    const data = await res.json();
    err.textContent = (data && data.message) || (data && data.error) || 'Permintaan kirim ulang sudah diproses.';
  } catch (e2) { err.textContent = e2.message || 'Gagal mengirim ulang. Coba lagi.'; }
  finally { btn.disabled = false; btn.textContent = 'Kirim ulang email verifikasi'; }
});
document.getElementById('showRegister').addEventListener('click',()=>{document.getElementById('loginForm').style.display='none';document.getElementById('registerPrompt').style.display='none';document.getElementById('registerForm').style.display='block';document.getElementById('registerName').focus()});
document.getElementById('showLogin').addEventListener('click',()=>{document.getElementById('registerForm').style.display='none';document.getElementById('loginForm').style.display='block';document.getElementById('registerPrompt').style.display='flex'});
document.getElementById('registerForm').addEventListener('submit',async e=>{
  e.preventDefault();
  const err=document.getElementById('registerError');err.textContent='';
  const notice=document.getElementById('registerNotice');notice.style.display='none';
  const payload={nama_lengkap:document.getElementById('registerName').value,username:document.getElementById('registerUsername').value,email:document.getElementById('registerEmail').value,password:document.getElementById('registerPassword').value,password_confirmation:document.getElementById('registerPasswordConfirmation').value};
  if(payload.password!==payload.password_confirmation){err.textContent='Konfirmasi password tidak sama.';return;}
  try{
    const res=await fetch('api.php?action=register',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-Token':window.CSRF_TOKEN||''},body:JSON.stringify(payload)});
    const data=await res.json();
    if(!res.ok || data.error)throw new Error(data.error||'Pendaftaran gagal');
    // Sukses daftar (201): tampilkan pesan cek email, lalu kembali ke form login. Tanpa auto-login / reload.
    notice.style.display='block';
    notice.textContent='Cek email kamu untuk tautan verifikasi';
    document.getElementById('registerForm').style.display='none';
    document.getElementById('loginForm').style.display='block';
    document.getElementById('registerPrompt').style.display='flex';
    document.getElementById('loginUsername').focus();
  }
  catch(e2){err.textContent=e2.message;}
});
</script>
<?php else: ?><?php if (empty($_SESSION['active_business_id'])): ?>
<div class="hub-shell">
  <header class="hub-topbar">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8.6 12 4l8 4.6v6.8L12 20l-8-4.6z"/><path d="M12 12.2V20M4 8.6 12 12.2l8-3.6"/></svg></span>
    <span class="brand-name">Akuncihuy</span>
    <p class="hub-signed">Masuk sebagai <strong><?php echo htmlspecialchars($user['nama'] ?: $user['username'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <div class="hub-topbar-actions">
      <button type="button" class="icon-action" id="themeToggle" aria-label="Ganti tema terang atau gelap" aria-pressed="false">
        <svg class="ico-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
        <svg class="ico-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3.6"/><path d="M12 3v2.2M12 18.8V21M4.6 12H2.4M21.6 12h-2.2M6.2 6.2 4.7 4.7M19.3 19.3l-1.5-1.5M6.2 17.8 4.7 19.3M19.3 4.7l-1.5 1.5"/></svg>
      </button>
      <button type="button" class="btn btn-ghost" id="hubLogout">Keluar</button>
    </div>
  </header>
  <main class="hub-main">
    <div class="hub-head">
      <div>
        <h1 class="hub-title">Pilih Usaha</h1>
        <p class="hub-lede">Pilih usaha yang ingin kamu kelola, atau buat usaha baru.</p>
      </div>
      <button type="button" class="btn btn-primary" id="addBusinessBtn">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5.5v13M5.5 12h13"/></svg>
        Tambah Usaha
      </button>
    </div>
    <div id="invitationList"></div>
    <div class="business-hub">
      <div id="businessList"><div class="empty-state"><p>Memuat daftar usaha…</p></div></div>
    </div>
  </main>
  <footer class="page-footer"><span>Akuncihuy · SAK EMKM</span><span>Sistem Informasi Akuntansi</span></footer>
</div>
<div class="modal-layer" id="hubConfirmModal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="hubConfirmTitle" tabindex="-1">
    <div class="modal-head"><h2 id="hubConfirmTitle">Konfirmasi</h2></div>
    <div class="modal-body">
      <p class="confirm-copy" id="hubConfirmText"></p>
      <div class="field" id="hubConfirmInputWrap" style="display:none">
        <label id="hubConfirmLabel"></label>
        <input id="hubConfirmInput" autocomplete="off">
      </div>
      <div class="error-banner" id="hubConfirmError" role="alert"></div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" id="hubConfirmCancel">Batal</button>
        <button type="button" class="btn btn-danger" id="hubConfirmAccept">Lanjutkan</button>
      </div>
    </div>
  </div>
</div>
<div class="modal-layer" id="businessModal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="businessModalTitle" tabindex="-1">
    <div class="modal-head"><h2 id="businessModalTitle">Tambah Usaha</h2></div>
    <form id="businessForm" class="modal-body" novalidate>
      <p class="muted" style="margin: 0;">Isi informasi dasar usaha. Kamu akan otomatis menjadi Owner.</p>
      <div class="error-banner" id="businessError" role="alert"></div>
      <div class="field"><label for="businessName">Nama Usaha *</label><input id="businessName" name="nama_usaha" maxlength="150" required placeholder="Contoh: Kedai Kopi Senja"></div>
      <div class="field"><label for="businessType">Bidang Usaha *</label><select id="businessType" name="jenis_usaha" required><option value="">Pilih bidang usaha</option><option value="Kuliner">Kuliner / Restoran</option><option value="Retail">Perdagangan / Retail</option><option value="Jasa">Jasa</option><option value="Manufaktur">Manufaktur / Produksi</option><option value="Fotokopi &amp; ATK">Fotokopi &amp; ATK</option><option value="Lainnya">Lainnya</option></select></div>
      <div class="field"><label for="businessPhone">Nomor Telepon</label><input id="businessPhone" name="telepon" maxlength="30" placeholder="08xxxxxxxxxx"></div>
      <div class="field"><label for="businessEmail">Email Usaha</label><input id="businessEmail" name="email" type="email" maxlength="150" placeholder="usaha@email.com"></div>
      <div class="field"><label for="businessAddress">Alamat</label><textarea id="businessAddress" name="alamat" placeholder="Alamat usaha"></textarea></div>
      <div class="field"><label for="businessStandard">Standar Akuntansi</label><select id="businessStandard" name="standar_akuntansi"><option value="SAK EMKM">SAK EMKM</option><option value="SAK EP">SAK Entitas Privat (EP)</option><option value="SAK Umum">SAK Umum</option></select></div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" id="cancelBusiness">Batal</button>
        <button class="btn btn-primary" type="submit">Buat Usaha</button>
      </div>
    </form>
  </div>
</div>
<script>
const hubApi = async (action, body = null) => {
 const options = body === null ? {headers:{'X-Requested-With':'XMLHttpRequest'}} : {
  method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-Token':window.CSRF_TOKEN||''}, body:JSON.stringify(body)
 };
 const response = await fetch('api.php?action='+encodeURIComponent(action), options);
 const data = await response.json().catch(()=>({}));
 if(!response.ok || data.error) throw new Error(data.error || 'Terjadi kesalahan.');
 return data;
};
const businessList = document.getElementById('businessList');
const businessModal = document.getElementById('businessModal');
const businessError = document.getElementById('businessError');
const escHub = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
async function loadBusinesses(){
 businessList.innerHTML='<div class="empty-state"><p>Memuat daftar usaha…</p></div>';
 try {
  const list = await hubApi('businesses');
  const rows=list.data||[];
  if(!rows.length){
   businessList.innerHTML='<div class="empty-state"><svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8.6 12 4l8 4.6v6.8L12 20l-8-4.6z"/><path d="M12 12.2V20M4 8.6 12 12.2l8-3.6"/></svg><h3>Belum ada usaha</h3><p>Buat usaha pertamamu untuk mulai menggunakan Akuncihuy.</p><button class="btn btn-primary" id="emptyAddBusiness">＋ Tambah Usaha</button></div>';
   document.getElementById('emptyAddBusiness').onclick=()=>openBusinessModal();
   return;
  }
  businessList.innerHTML='<div class="hub-grid">'+rows.map(b=>`<article class="hub-card">
  <div class="hub-card-top">
    <span class="hub-mark" aria-hidden="true">▧</span>
    <span class="badge blue">${escHub(b.nama_role)}</span>
  </div>
  <h2 class="hub-name">${escHub(b.nama_usaha)}</h2>
  <p class="hub-sector">${escHub(b.jenis_usaha||'Jenis usaha belum diisi')}</p>
  <div class="hub-actions">
    <button class="btn btn-primary hub-open" data-business="${Number(b.id_business)}">Pilih Usaha →</button>
    ${b.kode_role==='owner'?`<button class="btn btn-outline hub-remove" data-delete-business="${Number(b.id_business)}" data-business-name="${escHub(b.nama_usaha)}">Hapus</button>`:''}
  </div>
</article>`).join('')+'</div>';
  businessList.querySelectorAll('[data-business]').forEach(button=>button.addEventListener('click',()=>selectBusiness(Number(button.dataset.business))));
  businessList.querySelectorAll('[data-delete-business]').forEach(button=>button.addEventListener('click',()=>deleteBusiness(Number(button.dataset.deleteBusiness),button.dataset.businessName)));
 } catch(error) {
  businessList.innerHTML='<div class="empty-state"><h3>Gagal memuat usaha</h3><p>'+escHub(error.message)+'</p><button class="btn btn-outline" id="retryBusinesses">Coba Lagi</button></div>';
  document.getElementById('retryBusinesses').onclick=loadBusinesses;
 }
}
function hubConfirm({title,message,needsName=false,name='',confirmText='Lanjutkan'}){return new Promise(resolve=>{const modal=document.getElementById('hubConfirmModal'),inputWrap=document.getElementById('hubConfirmInputWrap'),input=document.getElementById('hubConfirmInput'),error=document.getElementById('hubConfirmError'),accept=document.getElementById('hubConfirmAccept');document.getElementById('hubConfirmTitle').textContent=title;document.getElementById('hubConfirmText').textContent=message;document.getElementById('hubConfirmLabel').textContent='Ketik nama usaha: '+name;inputWrap.style.display=needsName?'flex':'none';input.value='';error.textContent='';accept.textContent=confirmText;modal.classList.add('show');const finish=value=>{modal.classList.remove('show');accept.onclick=null;document.getElementById('hubConfirmCancel').onclick=null;resolve(value)};document.getElementById('hubConfirmCancel').onclick=()=>finish(null);accept.onclick=()=>{if(needsName&&input.value.trim()!==name){error.textContent='Nama usaha tidak cocok. Periksa kembali penulisannya.';input.focus();return;}finish(needsName?input.value.trim():true)};});}
async function deleteBusiness(id,name){
 const typed=await hubConfirm({title:'Hapus usaha?',message:'Usaha akan disembunyikan dari daftar aktif. Data akuntansi dan riwayat transaksi tetap disimpan. Untuk melanjutkan, verifikasi nama usaha.',needsName:true,name,confirmText:'Hapus usaha'});
 if(typed===null)return;
 const button=businessList.querySelector(`[data-delete-business="${id}"]`);
 if(button){button.disabled=true;button.textContent='Menghapus…';}
 try{await hubApi('delete_business',{id_business:id,confirm_name:typed});await loadBusinesses();hubToast('Usaha berhasil dihapus dari daftar aktif. Data historis tetap tersimpan.');}
 catch(error){if(button){button.disabled=false;button.textContent='Hapus';}hubToast(error.message||'Usaha gagal dihapus.',true);}
}
function hubToast(message,isError=false){let node=document.getElementById('hubToast');if(!node){node=document.createElement('div');node.id='hubToast';node.className='toast';document.body.appendChild(node);}node.textContent=message;node.classList.toggle('toast-error',isError);node.classList.add('show');clearTimeout(window.__hubToastTimer);window.__hubToastTimer=setTimeout(()=>node.classList.remove('show'),2800);}

function openBusinessModal(){businessError.textContent='';document.getElementById('businessForm').reset();businessModal.classList.add('show');document.getElementById('businessName').focus();}
function closeBusinessModal(){businessModal.classList.remove('show');}
async function selectBusiness(id){
 const button = businessList.querySelector(`[data-business="${id}"]`);
 if (button) { button.disabled = true; button.textContent = 'Membuka…'; }
 try{
  await hubApi('select_business',{id_business:id});
  // Reload so PHP renders the authenticated accounting workspace using the
  // newly selected active_business_id stored in the session.
  window.location.reload();
 }catch(error){
  if (button) { button.disabled = false; button.textContent = 'Pilih Usaha →'; }
  hubToast(error.message || 'Usaha gagal dipilih. Coba lagi.',true);
 }
}
document.getElementById('addBusinessBtn').onclick=openBusinessModal;
document.getElementById('cancelBusiness').onclick=closeBusinessModal;
businessModal.addEventListener('click',event=>{if(event.target===businessModal)closeBusinessModal();});
document.getElementById('businessForm').addEventListener('submit',async event=>{
 event.preventDefault();businessError.textContent='';
 const form=event.currentTarget;const button=form.querySelector('button[type="submit"]');button.disabled=true;button.textContent='Menyimpan…';
 try{
  const body=Object.fromEntries(new FormData(form).entries());
  await hubApi('create_business',body);
  closeBusinessModal();
  location.reload();
 }catch(error){businessError.textContent=error.message;}
 finally{button.disabled=false;button.textContent='Buat Usaha';}
});
document.getElementById('hubLogout').onclick=async()=>{try{await hubApi('logout',{});}catch(e){}location.reload();};
async function loadInvitations(){const target=document.getElementById('invitationList');try{const r=await hubApi('my_invitations');const rows=r.data||[];if(!rows.length){target.innerHTML='';return;}target.innerHTML='<h2 class="hub-title" style="font-size: var(--fs-lg);">Undangan Usaha</h2>'+rows.map(x=>`<article class="hub-card">
  <div class="hub-card-top"><span class="hub-mark" aria-hidden="true">✉</span><span class="badge orange">Undangan</span></div>
  <h2 class="hub-name">${escHub(x.nama_usaha)}</h2>
  <p class="hub-sector">Diundang oleh ${escHub(x.pengundang)} · Role ${escHub(x.nama_role)}</p>
  <div class="hub-actions">
    <button class="btn btn-soft" data-accept="${Number(x.id_invitation)}">Terima</button>
    <button class="btn btn-outline" data-decline="${Number(x.id_invitation)}">Tolak</button>
  </div>
</article>`).join('');target.querySelectorAll('[data-accept]').forEach(b=>b.onclick=()=>respondInvite(Number(b.dataset.accept),'accepted'));target.querySelectorAll('[data-decline]').forEach(b=>b.onclick=()=>respondInvite(Number(b.dataset.decline),'declined'));}catch(e){target.innerHTML='';}}
async function respondInvite(id,choice){try{await hubApi('respond_invitation',{id_invitation:id,choice});await loadInvitations();await loadBusinesses();}catch(e){hubToast(e.message,true)}}
loadInvitations();loadBusinesses();
</script>

<?php else: ?>
<div class="app" data-role="owner">
  <div class="scrim" id="scrim"></div>
  <aside class="sidebar" id="sidebar" aria-label="Navigasi aplikasi">
    <div class="sidebar-head">
      <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8.6 12 4l8 4.6v6.8L12 20l-8-4.6z"/><path d="M12 12.2V20M4 8.6 12 12.2l8-3.6"/></svg></span>
      <span class="brand-name">Akuncihuy</span>
      <button type="button" class="icon-action" id="sidebarClose" aria-label="Tutup menu navigasi"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
    </div>
    <nav class="sidebar-nav" aria-label="Menu utama">
      <button class="nav-item active" data-page="dashboard"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5 12 4l8 6.5V20H4z"/><path d="M9.5 20v-5.5h5V20"/></svg><span>Dashboard</span></button>
      <button class="nav-item" data-page="master"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7.5 12 4l8 3.5-8 3.5z"/><path d="M4 12.5 12 16l8-3.5M4 17l8 3.5 8-3.5"/></svg><span>Master Data</span></button>
      <button class="nav-item" data-page="transaksi"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h11M4 7l3-3M4 7l3 3"/><path d="M20 17H9M20 17l-3-3M20 17l-3 3"/></svg><span>Transaksi</span></button>
      <button class="nav-item" data-page="validasi"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg><span>Validasi</span></button>
      <button class="nav-item" data-page="journal"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.5h9l4 4V20.5H6z"/><path d="M9 9h7M9 12.5h7M9 16h4"/></svg><span>Jurnal Umum</span></button>
      <button class="nav-item" data-page="buku_besar"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3.5h11a2 2 0 0 1 2 2V20.5H7a2 2 0 0 1-2-2z"/><path d="M7 20.5a2 2 0 0 0 2-2V5.5"/><path d="M10.5 8h4M10.5 12h4"/></svg><span>Buku Besar</span></button>
      <button class="nav-item" data-page="reports"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5h16"/><path d="M7 19.5V11M12 19.5V5.5M17 19.5v-6"/></svg><span>Laporan Keuangan</span></button>
      <button class="nav-item" data-page="members" id="membersNav" style="display:none"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19.5c0-3 2.5-5 5.5-5s5.5 2 5.5 5"/><path d="M16 6.2a3 3 0 0 1 0 5.6M17.5 19.5c0-2.2-.8-3.9-2-5"/></svg><span>Anggota Usaha</span></button>
      <button class="nav-item" data-page="settings"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M4.9 7.5l1.9 1.1M17.2 15.4l1.9 1.1M4.9 16.5l1.9-1.1M17.2 8.6l1.9-1.1"/></svg><span>Pengaturan</span></button>
    </nav>
    <div class="sidebar-foot">
      <div class="user-card">
        <span class="avatar" id="sidebarAvatar">A</span>
        <span class="user-meta"><strong id="sidebarName">Administrator</strong><small id="sidebarRole">Administrator</small></span>
      </div>
      <button type="button" class="btn btn-ghost btn-block" id="logoutBtn">Keluar</button>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button type="button" class="icon-action menu-toggle" id="menuToggle" aria-label="Buka menu navigasi" aria-controls="sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
      <div class="topbar-title">
        <nav class="breadcrumb" aria-label="Breadcrumb"><span id="breadcrumbText">Dashboard</span></nav>
        <h1 id="pageTitle">Dashboard</h1>
      </div>
      <div class="topbar-actions">
        <span class="badge blue" id="activeBusinessName" style="display:none"></span>
        <button type="button" class="btn btn-outline btn-sm" id="switchBusinessBtn">↔ Ganti Usaha</button>
        <button type="button" class="icon-action" id="themeToggle" aria-label="Ganti tema terang atau gelap" aria-pressed="false">
          <svg class="ico-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
          <svg class="ico-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3.6"/><path d="M12 3v2.2M12 18.8V21M4.6 12H2.4M21.6 12h-2.2M6.2 6.2 4.7 4.7M19.3 19.3l-1.5-1.5M6.2 17.8 4.7 19.3M19.3 4.7l-1.5 1.5"/></svg>
        </button>
        <div class="user-chip">
          <span class="avatar" id="topAvatar">A</span>
          <span class="user-meta"><strong id="topName">Administrator</strong><small id="topRole">Akun Admin</small></span>
        </div>
      </div>
    </header>
    <main class="content" id="pageContent"><div class="loading-state">Memuat ruang kerja akuntansi kamu…</div></main>
    <footer class="page-footer"><span>© 2026 Akuncihuy</span><span>Sistem Informasi Akuntansi <b>•</b> SAK EMKM</span></footer>
  </div>
</div>
<div class="modal-layer" id="modalLayer">
  <div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" tabindex="-1">
    <div class="modal-head"><h2 id="modalTitle">Dialog</h2><button type="button" class="icon-action" id="modalClose" aria-label="Tutup dialog"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
    <div class="modal-body" id="modalBody"></div>
    <div class="modal-foot"></div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="assets/app.js?v=8.0"></script>
<?php endif; ?>
<?php endif; ?>
<script>
(function () {
  var root = document.documentElement;
  var btn = document.getElementById('themeToggle');
  function paint() {
    if (!btn) return;
    var dark = root.getAttribute('data-theme') === 'dark';
    btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
    btn.classList.toggle('is-dark', dark);
  }
  if (btn) btn.addEventListener('click', function () {
    var dark = root.getAttribute('data-theme') === 'dark';
    root.setAttribute('data-theme', dark ? 'light' : 'dark');
    try { localStorage.setItem('akuncihuy:theme', dark ? 'light' : 'dark'); } catch (e) {}
    paint();
  });
  paint();
})();
</script>
</body></html>
