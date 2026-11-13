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
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akuncihuy | Accounting Information System</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<script>window.APP_NAME="AKUNCIHUY";<?php if($loggedIn): ?>window.CURRENT_USER=<?php echo json_encode($user,JSON_UNESCAPED_UNICODE);?>;<?php endif; ?></script>
</head>
<body>
<?php if(!$loggedIn): ?>
<div class="login-screen" style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:linear-gradient(135deg,#eef4ff,#f7f9fc)">
  <div class="panel" style="width:100%;max-width:420px;padding:32px">
    <div style="text-align:center;margin-bottom:24px"><div class="brand-mark" style="margin:0 auto 12px">
    <svg class="brand-symbol" viewBox="0 0 48 48"
         fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="5" y="25" width="8" height="17" rx="2" fill="currentColor"/>
        <rect x="19" y="16" width="8" height="26" rx="2" fill="currentColor" opacity=".75"/>
        <rect x="33" y="6" width="8" height="36" rx="2" fill="currentColor" opacity=".5"/>
        <path d="M7 19L19 12L27 16L41 5"
              stroke="currentColor" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M33 5H41V13"
              stroke="currentColor" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</div>

<h1 style="margin:0;font-size:24px">Akuncihuy</h1>
<p class="muted" style="margin:6px 0 0">
    Your business, in good numbers.
</p>
</div>
    <form id="loginForm">
      <div class="field"><label>Username</label><input name="username" id="loginUsername" required autofocus></div>
      <div class="field"><label>Password</label><input name="password" id="loginPassword" type="password" required></div>
      <div id="loginError" class="muted" style="color:#c0392b;margin:8px 0;min-height:18px"></div>
      <button class="btn btn-primary" type="submit" style="width:100%">Masuk</button>
    </form>
    <div id="registerPrompt" style="text-align:center;margin-top:18px;color:#7a8498;font-size:13px">Belum punya akun? <button type="button" id="showRegister" style="border:0;background:none;color:#5368d9;font:inherit;font-weight:700;cursor:pointer">Buat akun</button></div>
    <form id="registerForm" style="display:none;margin-top:18px">
      <h2 style="font-size:19px;margin:0 0 14px">Buat Akun Akuncihuy</h2>
      <div class="field"><label>Nama Lengkap</label><input name="nama_lengkap" id="registerName" maxlength="150" required></div>
      <div class="field"><label>Username</label><input name="username" id="registerUsername" minlength="3" maxlength="50" autocomplete="username" required><small class="muted"></small></div>
      <div class="field"><label>Password</label><input name="password" id="registerPassword" type="password" minlength="8" autocomplete="new-password" required></div>
      <div class="field"><label>Ulangi Password</label><input name="password_confirmation" id="registerPasswordConfirmation" type="password" minlength="8" autocomplete="new-password" required></div>
      <div id="registerError" class="muted" style="color:#c0392b;margin:8px 0;min-height:18px"></div>
      <button class="btn btn-primary" type="submit" style="width:100%">Daftar</button>
      <div style="text-align:center;margin-top:14px"><button type="button" id="showLogin" style="border:0;background:none;color:#5368d9;font:inherit;font-size:13px;font-weight:700;cursor:pointer">Kembali ke Masuk</button></div>
    </form>
  </div>
</div>
<script>
document.getElementById('loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const err = document.getElementById('loginError');
  err.textContent = '';
  try {
    const res = await fetch('api.php?action=login', {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify({username:document.getElementById('loginUsername').value, password:document.getElementById('loginPassword').value})});
    const data = await res.json();
    if (!res.ok || data.error) throw new Error(data.error || 'Login gagal');
    location.reload();
  } catch (e2) { err.textContent = e2.message; }
});
document.getElementById('showRegister').addEventListener('click',()=>{document.getElementById('loginForm').style.display='none';document.getElementById('registerPrompt').style.display='none';document.getElementById('registerForm').style.display='block';document.getElementById('registerName').focus()});
document.getElementById('showLogin').addEventListener('click',()=>{document.getElementById('registerForm').style.display='none';document.getElementById('loginForm').style.display='block';document.getElementById('registerPrompt').style.display='block'});
document.getElementById('registerForm').addEventListener('submit',async e=>{
  e.preventDefault();const err=document.getElementById('registerError');err.textContent='';
  const payload={nama_lengkap:document.getElementById('registerName').value,username:document.getElementById('registerUsername').value,password:document.getElementById('registerPassword').value,password_confirmation:document.getElementById('registerPasswordConfirmation').value};
  if(payload.password!==payload.password_confirmation){err.textContent='Konfirmasi password tidak sama.';return;}
  try{const res=await fetch('api.php?action=register',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});const data=await res.json();if(!res.ok||data.error)throw new Error(data.error||'Pendaftaran gagal');location.reload();}
  catch(e2){err.textContent=e2.message;}
});
</script>
<?php else: ?><?php if (empty($_SESSION['active_business_id'])): ?>
<style>
.business-hub{min-height:100vh;background:#f5f7fb;color:#172033;font-family:'DM Sans',sans-serif;padding:28px}
.hub-wrap{max-width:1100px;margin:0 auto}
.hub-top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:42px}
.hub-brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:22px;color:#172033}
.hub-brand-mark{width:42px;height:42px;min-width:42px;padding:0;background:transparent;border:0;border-radius:0;color:#8294ff;display:grid;place-items:center}
.hub-brand-symbol{display:block;width:100%;height:100%}
.hub-user{display:flex;align-items:center;gap:14px;color:#657089;font-size:13px}
.hub-logout{border:1px solid #dce1ec;background:white;border-radius:9px;padding:9px 13px;cursor:pointer;color:#34405a}
.hub-heading{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:22px}
.hub-heading h1{font:800 30px Manrope,sans-serif;margin:0 0 8px}
.hub-heading p{color:#7a8498;margin:0}
.hub-primary{background:#5368d9;color:white;border:0;border-radius:10px;padding:12px 17px;font-weight:700;cursor:pointer}
.hub-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:16px}
.hub-card{background:white;border:1px solid #e7eaf1;border-radius:15px;padding:20px;box-shadow:0 5px 18px rgba(24,39,75,.04);display:flex;flex-direction:column;min-height:250px}
.hub-card-icon{width:42px;height:42px;border-radius:12px;background:#eef1ff;color:#5368d9;display:grid;place-items:center;font-size:20px;margin-bottom:16px}
.hub-card h3{margin:0 0 6px;font-size:17px}
.hub-card p{margin:0 0 18px;color:#7a8498;font-size:13px}
.hub-card-foot{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:auto;padding-top:18px}.hub-card-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;justify-content:flex-end}.hub-delete{color:#b42318;border-color:#f1c7c4;padding:9px 14px}.hub-delete:hover{background:#fff5f4}.hub-card-meta{display:flex;align-items:center;gap:8px;margin-top:4px}
.hub-role{font-size:11px;font-weight:700;color:#287a58;background:#eaf7f0;padding:5px 9px;border-radius:20px}
.hub-open{border:1px solid #dce1ec;background:#fff;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:600;color:#34405a}
.hub-empty{background:white;border:1px dashed #cbd2e1;border-radius:16px;text-align:center;padding:55px 20px;color:#758097}
.hub-empty strong{display:block;color:#29344b;font-size:18px;margin:14px 0 7px}
.hub-empty p{margin:0 0 18px}
.hub-modal-backdrop{position:fixed;inset:0;background:rgba(20,28,48,.42);display:none;align-items:center;justify-content:center;padding:18px;z-index:20}
.hub-modal-backdrop.show{display:flex}
.hub-modal{background:white;border-radius:16px;padding:24px;width:min(100%,520px);box-shadow:0 20px 70px rgba(10,20,40,.2)}
.hub-modal h2{margin:0 0 6px;font:800 21px Manrope,sans-serif}
.hub-modal>p{margin:0 0 20px;color:#7a8498;font-size:13px}
.hub-fields{display:grid;grid-template-columns:1fr 1fr;gap:13px}
.hub-field{display:flex;flex-direction:column;gap:6px}
.hub-field.full{grid-column:1/-1}
.hub-field label{font-size:12px;font-weight:700;color:#536078}
.hub-field input,.hub-field textarea,.hub-field select{border:1px solid #dce1ec;border-radius:9px;padding:11px;font:inherit;min-width:0}
.hub-field textarea{resize:vertical;min-height:70px}
.hub-modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px}
.hub-secondary{border:1px solid #dce1ec;background:white;border-radius:9px;padding:11px 15px;cursor:pointer}
.hub-message{min-height:20px;color:#b54747;font-size:12px;margin-top:10px}
.hub-toast{position:fixed;right:22px;bottom:22px;z-index:100;background:#172744;color:white;padding:12px 16px;border-radius:10px;font-size:13px;box-shadow:0 12px 35px #17274430;opacity:0;transform:translateY(8px);transition:.2s;pointer-events:none}.hub-toast.show{opacity:1;transform:translateY(0)}.hub-toast.error{background:#a83232}
.hub-selected{background:#eef5ff;border:1px solid #d8e6ff;border-radius:12px;padding:14px 16px;margin-bottom:18px;color:#34528b;font-size:13px;display:none}
@media(max-width:650px){.business-hub{padding:18px}.hub-top{align-items:flex-start}.hub-user{flex-direction:column;align-items:flex-end;gap:7px}.hub-heading{align-items:flex-start;flex-direction:column}.hub-heading h1{font-size:25px}.hub-fields{grid-template-columns:1fr}.hub-field.full{grid-column:auto}}
</style>
<div class="business-hub">
 <div class="hub-wrap">
  <header class="hub-top">
   <div class="hub-brand">
    <div class="hub-brand-mark" aria-hidden="true">
     <svg class="hub-brand-symbol" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="5" y="25" width="8" height="17" rx="2" fill="currentColor"/>
      <rect x="19" y="16" width="8" height="26" rx="2" fill="currentColor" opacity=".75"/>
      <rect x="33" y="6" width="8" height="36" rx="2" fill="currentColor" opacity=".5"/>
      <path d="M7 19L19 12L27 16L41 5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M33 5H41V13" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
     </svg>
    </div>
    <span>Akuncihuy</span>
   </div>
   <div class="hub-user"><span>Masuk sebagai <strong><?php echo htmlspecialchars($user['nama'] ?: $user['username'], ENT_QUOTES, 'UTF-8'); ?></strong></span><button class="hub-logout" id="hubLogout">Keluar</button></div>
  </header>
  <section class="hub-heading">
   <div><h1>Pilih usaha</h1><p>Pilih usaha yang ingin kamu kelola, atau buat usaha baru.</p></div>
   <button class="hub-primary" id="addBusinessBtn">＋ Tambah Usaha</button>
  </section>
  <div class="hub-selected" id="selectedNotice"></div>
  <div id="invitationList"></div>
  <div id="businessList"><div class="hub-empty">Memuat daftar usaha…</div></div>
 </div>
</div>
<div class="hub-modal-backdrop" id="hubConfirmModal"><div class="hub-modal"><h2 id="hubConfirmTitle">Konfirmasi</h2><p id="hubConfirmText"></p><div class="hub-field" id="hubConfirmInputWrap" style="display:none"><label id="hubConfirmLabel"></label><input id="hubConfirmInput" autocomplete="off"></div><div class="hub-message" id="hubConfirmError"></div><div class="hub-modal-actions"><button type="button" class="hub-secondary" id="hubConfirmCancel">Batal</button><button type="button" class="hub-primary" id="hubConfirmAccept" style="background:#c43d36">Lanjutkan</button></div></div></div>
<div class="hub-modal-backdrop" id="businessModal">
 <div class="hub-modal">
  <h2>Tambah Usaha</h2>
  <p>Isi informasi dasar usaha. Kamu akan otomatis menjadi Owner.</p>
  <form id="businessForm">
   <div class="hub-fields">
    <div class="hub-field full"><label>Nama Usaha *</label><input name="nama_usaha" maxlength="150" required placeholder=></div>
    <div class="hub-field"><label>Bidang Usaha *</label><select name="jenis_usaha" required><option value="">Pilih bidang usaha</option><option value="Kuliner">Kuliner / Restoran</option><option value="Retail">Perdagangan / Retail</option><option value="Jasa">Jasa</option><option value="Manufaktur">Manufaktur / Produksi</option><option value="Fotokopi &amp; ATK">Fotokopi &amp; ATK</option><option value="Lainnya">Lainnya</option></select><small></small></div>
    <div class="hub-field"><label>Nomor Telepon</label><input name="telepon" maxlength="30" placeholder="08xxxxxxxxxx"></div>
    <div class="hub-field full"><label>Email Usaha</label><input name="email" type="email" maxlength="150" placeholder="usaha@email.com"></div>
    <div class="hub-field full"><label>Alamat</label><textarea name="alamat" placeholder="Alamat usaha"></textarea></div>
    <div class="hub-field full"><label>Standar Akuntansi</label><select name="standar_akuntansi"><option value="SAK EMKM">SAK EMKM</option><option value="SAK EP">SAK Entitas Privat (EP)</option><option value="SAK Umum">SAK Umum</option></select></div>
   </div>
   <div class="hub-message" id="businessError"></div>
   <div class="hub-modal-actions"><button type="button" class="hub-secondary" id="cancelBusiness">Batal</button><button class="hub-primary" type="submit">Buat Usaha</button></div>
  </form>
 </div>
</div>
<script>
const hubApi = async (action, body = null) => {
 const options = body === null ? {headers:{'X-Requested-With':'XMLHttpRequest'}} : {
  method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify(body)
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
 businessList.innerHTML='<div class="hub-empty">Memuat daftar usaha…</div>';
 try {
  const [list, active] = await Promise.all([hubApi('businesses'), hubApi('active_business')]);
  const rows=list.data||[];
  if(active.data){
   document.getElementById('selectedNotice').style.display='block';
   document.getElementById('selectedNotice').textContent='Usaha terakhir dipilih: '+active.data.nama_usaha+'. Pilih usaha lain atau buka kembali workspace setelah modul akuntansi multi-usaha selesai diaktifkan.';
  }
  if(!rows.length){
   businessList.innerHTML='<div class="hub-empty"><div style="font-size:34px">▧</div><strong>Belum ada usaha</strong><p>Buat usaha pertamamu untuk mulai menggunakan Akuncihuy.</p><button class="hub-primary" id="emptyAddBusiness">＋ Tambah Usaha</button></div>';
   document.getElementById('emptyAddBusiness').onclick=()=>openBusinessModal();
   return;
  }
  businessList.innerHTML='<div class="hub-grid">'+rows.map(b=>`<article class="hub-card"><div class="hub-card-icon">▧</div><h3>${escHub(b.nama_usaha)}</h3><p>${escHub(b.jenis_usaha||'Jenis usaha belum diisi')}</p><div class="hub-card-foot"><span class="hub-role">${escHub(b.nama_role)}</span><div class="hub-card-actions"><button class="hub-open" data-business="${Number(b.id_business)}">Pilih Usaha →</button>${b.kode_role==='owner'?`<button class="hub-secondary hub-delete" data-delete-business="${Number(b.id_business)}" data-business-name="${escHub(b.nama_usaha)}">Hapus</button>`:''}</div></div></article>`).join('')+'</div>';
  businessList.querySelectorAll('[data-business]').forEach(button=>button.addEventListener('click',()=>selectBusiness(Number(button.dataset.business))));
  businessList.querySelectorAll('[data-delete-business]').forEach(button=>button.addEventListener('click',()=>deleteBusiness(Number(button.dataset.deleteBusiness),button.dataset.businessName)));
 } catch(error) {
  businessList.innerHTML='<div class="hub-empty"><strong>Gagal memuat usaha</strong><p>'+escHub(error.message)+'</p><button class="hub-secondary" id="retryBusinesses">Coba Lagi</button></div>';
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
function hubToast(message,isError=false){let node=document.getElementById('hubToast');if(!node){node=document.createElement('div');node.id='hubToast';node.className='hub-toast';document.body.appendChild(node);}node.textContent=message;node.classList.toggle('error',isError);node.classList.add('show');clearTimeout(window.__hubToastTimer);window.__hubToastTimer=setTimeout(()=>node.classList.remove('show'),2800);}

function openBusinessModal(){businessError.textContent='';document.getElementById('businessForm').reset();businessModal.classList.add('show');}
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
async function loadInvitations(){const target=document.getElementById('invitationList');try{const r=await hubApi('my_invitations');const rows=r.data||[];if(!rows.length){target.innerHTML='';return;}target.innerHTML='<h2 style="font:700 18px Manrope;margin:0 0 12px">Undangan Usaha</h2>'+rows.map(x=>`<article class="hub-card" style="margin-bottom:10px"><h3>${escHub(x.nama_usaha)}</h3><p>Diundang oleh ${escHub(x.pengundang)} · Role ${escHub(x.nama_role)}</p><div class="hub-card-foot"><button class="hub-open" data-accept="${Number(x.id_invitation)}">Terima</button><button class="hub-secondary" data-decline="${Number(x.id_invitation)}">Tolak</button></div></article>`).join('');target.querySelectorAll('[data-accept]').forEach(b=>b.onclick=()=>respondInvite(Number(b.dataset.accept),'accepted'));target.querySelectorAll('[data-decline]').forEach(b=>b.onclick=()=>respondInvite(Number(b.dataset.decline),'declined'));}catch(e){target.innerHTML='';}}
async function respondInvite(id,choice){try{await hubApi('respond_invitation',{id_invitation:id,choice});await loadInvitations();await loadBusinesses();}catch(e){hubToast(e.message,true)}}
loadInvitations();loadBusinesses();
</script>

<?php else: ?>

<div class="app-shell">
<aside class="sidebar" id="sidebar">
<div class="brand">
    <div class="brand-mark">
        <svg class="brand-symbol" viewBox="0 0 48 48"
             fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="5" y="25" width="8" height="17" rx="2" fill="currentColor"/>
            <rect x="19" y="16" width="8" height="26" rx="2" fill="currentColor" opacity=".75"/>
            <rect x="33" y="6" width="8" height="36" rx="2" fill="currentColor" opacity=".5"/>
            <path d="M7 19L19 12L27 16L41 5"
                  stroke="currentColor" stroke-width="3"
                  stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M33 5H41V13"
                  stroke="currentColor" stroke-width="3"
                  stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
    <div class="brand-copy">
        <strong>Akuncihuy</strong>
        <span>Accounting System</span>
    </div>
    <button class="sidebar-close" id="sidebarClose" aria-label="Tutup menu">×</button>
</div> <div class="profile-card"><div class="avatar" id="sidebarAvatar">A</div><div class="profile-info"><strong id="sidebarName">Administrator</strong><span id="sidebarRole">System Admin</span></div><button class="logout-btn" aria-label="Account options" id="logoutBtn"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Keluar</button></div>
 <div class="nav-label">WORKSPACE</div>
 <nav class="navigation">
  <button class="nav-item" data-page="coa"><span class="nav-icon">▤</span><span>Chart of Accounts</span></button>
  <button class="nav-item active" data-page="dashboard"><span class="nav-icon">▦</span><span>Dashboard</span></button>
  <button class="nav-item has-sub" id="masterToggle"><span class="nav-icon">▣</span><span>Master Data</span><span class="chevron" id="masterChevron">⌄</span></button>
  <div class="submenu open" id="masterSub">
   <button class="sub-item" data-page="barang"><i></i>Product Data</button>
   <button class="sub-item" data-page="pelanggan"><i></i>Customer Data</button>
   <button class="sub-item" data-page="pemasok"><i></i>Supplier Data</button>
   <button class="sub-item" data-page="karyawan"><i></i>Employee Data</button>
  </div>
  <button class="nav-item" data-page="journal"><span class="nav-icon">☰</span><span>Jurnal Umum</span></button>
  <button class="nav-item" data-page="reports"><span class="nav-icon">▥</span><span>Financial Reports</span></button>
  <button class="nav-item" data-page="settings"><span class="nav-icon">⚙</span><span>Settings</span></button>
  <button class="nav-item" data-page="members" id="membersNav" style="display:none"><span class="nav-icon">♙</span><span>Anggota Usaha</span></button>
 </nav>
 <div class="sidebar-bottom"><div class="help-card"><div class="help-icon">✦</div><div><b>Need help?</b><span>Contact system support</span></div><span class="help-arrow">→</span></div><div class="sidebar-foot">© 2026 Akuncihuy<br><span>Accounting workspace</span></div></div>
</aside>
<div class="mobile-scrim" id="scrim"></div>
<main class="main-area">
 <header class="topbar"><div class="top-left"><button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button><div><div class="breadcrumb">Workspace <span>/</span> <b id="breadcrumbText">Dashboard</b></div><h1 id="pageTitle">Dashboard</h1></div></div><div class="top-actions"><button class="btn btn-outline" id="switchBusinessBtn" type="button" style="margin-right:10px">↔ Ganti Usaha</button><button class="icon-button" title="Notifikasi (belum tersedia)" aria-label="Notifikasi" disabled>♧<i></i></button><div class="top-profile"><div class="avatar small" id="topAvatar">A</div><div><b id="topName">Administrator</b><span id="topRole">Admin account</span></div><span class="top-chevron">⌄</span></div></div></header>
 <section class="page-content" id="pageContent"><div class="loading-state">Loading your accounting workspace…</div></section>
 <footer class="page-footer"><span>© 2026 Akuncihuy</span><span>Accounting Information System <b>•</b> SAK EMKM</span></footer>
</main>
</div>
<div class="modal-layer" id="modalLayer"><div class="modal" id="modal"><div class="modal-head"><div><span class="modal-kicker">AKUNCIHUY WORKSPACE</span><h2 id="modalTitle">Add new data</h2></div><button class="modal-x" id="modalClose">×</button></div><div id="modalBody"></div></div></div>
<div class="toast" id="toast"></div>
<script src="assets/app.js?v=7.1"></script>
<?php endif; ?>
<?php endif; ?>
</body></html>
