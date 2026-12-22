<?php require 'config.php'; $u=wajib('admin');
if($_POST){
  $a=$_POST['aksi']??'simpan'; $id=(int)($_POST['id']??0);
  try{
    if($a==='toggle'){
      $t=q('SELECT * FROM pengguna WHERE id=?',[$id])->fetch();
      if(!$t) throw new RuntimeException('Akun tidak ditemukan.');
      $baru=$t['peran']==='admin'?'kasir':'admin';
      if($t['peran']==='admin' && $id===(int)$u['id']) throw new RuntimeException('Tidak bisa menurunkan atau menonaktifkan akun sendiri.');
      q('UPDATE pengguna SET peran=? WHERE id=?',[$baru,$id]);
      flash('Peran '.$t['nama'].' diubah menjadi '.label_peran($baru).'.','ok');
    } else {
      $nama=trim($_POST['nama']??''); $un=trim($_POST['username']??''); $pw=$_POST['password']??'';
      $peran=($_POST['peran']??'')==='admin'?'admin':'kasir'; $aktif=(int)!empty($_POST['aktif']);
      if($nama===''||$un==='') throw new RuntimeException('Nama dan nama pengguna wajib diisi.');
      if(($pw!==''||!$id) && strlen($pw)<8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
      if($id===(int)$u['id'] && ($peran!=='admin'||!$aktif)) throw new RuntimeException('Tidak bisa menurunkan atau menonaktifkan akun sendiri.');
      if($id){
        q('UPDATE pengguna SET nama=?,username=?,peran=?,aktif=? WHERE id=?',[$nama,$un,$peran,$aktif,$id]);
        if($pw!=='') q('UPDATE pengguna SET password=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$id]);
        flash('Akun diperbarui.','ok');
      } else {
        q('INSERT INTO pengguna(nama,username,password,peran,aktif) VALUES(?,?,?,?,?)',[$nama,$un,password_hash($pw,PASSWORD_DEFAULT),$peran,$aktif]);
        flash('Akun ditambahkan.','ok');
      }
    }
  }catch(Throwable $x){ flash($x instanceof PDOException ? 'Nama pengguna sudah dipakai.' : $x->getMessage()); }
  pergi('users.php');
}
$rows=q('SELECT * FROM pengguna ORDER BY id')->fetchAll();
$usersJs=[];
foreach($rows as $r) $usersJs[]=['id'=>(int)$r['id'],'nama'=>$r['nama'],'username'=>$r['username'],'peran'=>$r['peran'],'aktif'=>(int)$r['aktif']];
function badge_peran($p){ return $p==='admin'
  ? '<span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-primary-container text-on-primary-container">Admin</span>'
  : '<span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-surface-container-high text-on-surface-variant">Kasir</span>'; }
function form_toggle($r,$u){ $next=$r['peran']==='admin'?'Kasir':'Admin'; $self=(int)$r['id']===(int)$u['id'] && $r['peran']==='admin';
  return '<form method="post" class="inline">'.csrf().'<input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="'.$r['id'].'"><button type="submit" class="min-h-[44px] px-gutter-md rounded border border-outline-variant bg-surface-container font-label text-label-md '.($self?'opacity-50 cursor-not-allowed':'hover:bg-surface-container-low cursor-pointer').'" '.($self?'disabled title="Tidak bisa mengubah peran akun sendiri"':'').'>Ubah ke '.$next.'</button></form>'; }
atas('Pengguna',$u,'users.php'); ?>
<?=tampil_flash()?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div>
    <h1 class="font-headline text-headline-lg text-on-surface">Pengguna</h1>
    <p class="text-body-md text-on-surface-variant">Kelola akun dan peran Admin atau Kasir untuk akses aplikasi.</p>
  </div>
  <button type="button" id="btn-add-user" class="<?=BTN?>">Tambah Akun</button>
</div>

<div class="hidden md:block <?=CARD?> overflow-hidden">
  <table class="w-full text-left border-collapse">
    <thead class="bg-surface-container-low border-b border-outline-variant">
      <tr>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Nama</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Nama pengguna</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Peran</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Tindakan</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-outline-variant">
      <?php foreach($rows as $r): ?>
      <tr>
        <td class="px-gutter-lg py-gutter-md font-title text-title-md text-on-surface"><?=e($r['nama'])?></td>
        <td class="px-gutter-lg py-gutter-md text-body-md text-on-surface-variant"><?=e($r['username'])?></td>
        <td class="px-gutter-lg py-gutter-md"><div class="flex flex-wrap items-center gap-gutter-xs"><?=badge_peran($r['peran'])?><?php if(!$r['aktif']): ?><span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-error-container text-on-error-container">Nonaktif</span><?php endif; ?></div></td>
        <td class="px-gutter-lg py-gutter-md text-right"><div class="inline-flex items-center gap-gutter-xs justify-end"><button type="button" data-edit="<?=$r['id']?>" class="<?=BTN2?>">Ubah</button><?=form_toggle($r,$u)?></div></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="md:hidden flex flex-col gap-gutter-sm">
  <?php foreach($rows as $r): ?>
  <article class="<?=CARD?> p-gutter-md flex flex-col gap-gutter-sm">
    <div class="flex items-start justify-between gap-gutter-sm">
      <div>
        <h3 class="font-title text-title-md text-on-surface"><?=e($r['nama'])?></h3>
        <p class="text-body-md text-on-surface-variant"><?=e($r['username'])?></p>
      </div>
      <div class="flex flex-wrap items-center justify-end gap-gutter-xs"><?=badge_peran($r['peran'])?><?php if(!$r['aktif']): ?><span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-error-container text-on-error-container">Nonaktif</span><?php endif; ?></div>
    </div>
    <div class="flex flex-wrap items-center gap-gutter-xs"><button type="button" data-edit="<?=$r['id']?>" class="<?=BTN2?>">Ubah</button><?=form_toggle($r,$u)?></div>
  </article>
  <?php endforeach; ?>
</div>

<dialog id="dialog-user" aria-labelledby="dialog-user-title" class="w-full max-w-md rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <form id="form-user" method="post" action="users.php" class="flex flex-col gap-gutter-md" novalidate>
    <?=csrf()?>
    <input type="hidden" name="aksi" value="simpan">
    <input id="user-id" type="hidden" name="id" value="0">
    <h2 id="dialog-user-title" class="font-headline text-headline-md text-on-surface">Tambah Akun</h2>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Nama lengkap</span>
      <input id="u-name" name="nama" type="text" placeholder="Contoh: Rina Putri" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Nama pengguna</span>
      <input id="u-username" name="username" type="text" autocomplete="off" placeholder="Contoh: kasir.rina" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Kata sandi</span>
      <input id="u-password" name="password" type="password" autocomplete="new-password" class="<?=INP?>">
      <span id="u-pw-hint" class="text-body-md text-on-surface-variant">Minimal 8 karakter.</span>
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Peran</span>
      <select id="u-role" name="peran" class="<?=INP?>"><option value="kasir">Kasir</option><option value="admin">Admin</option></select>
    </label>
    <label class="flex items-center gap-gutter-sm min-h-[44px] cursor-pointer">
      <input id="u-aktif" name="aktif" type="checkbox" value="1" checked class="w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary">
      <span class="font-label text-label-md text-on-surface">Akun aktif (bisa masuk ke aplikasi)</span>
    </label>
    <p id="user-form-error" hidden class="text-body-md text-error font-label"></p>
    <footer class="flex justify-end gap-gutter-sm pt-gutter-sm">
      <button type="button" id="btn-user-cancel" class="<?=BTN2?> px-gutter-lg text-label-lg">Batal</button>
      <button type="submit" class="<?=BTN?>">Simpan Akun</button>
    </footer>
  </form>
</dialog>

<script>
(function(){
  var USERS = <?=j($usersJs)?>;
  var $ = function(id){ return document.getElementById(id); };
  function openUserModal(id){
    var err = $('user-form-error'); err.hidden = true;
    var pw = $('u-password');
    if (id !== null) {
      var u = USERS.find(function(x){ return String(x.id) === String(id); });
      if (!u) return;
      $('dialog-user-title').textContent = 'Ubah Akun';
      $('user-id').value = u.id; $('u-name').value = u.nama; $('u-username').value = u.username;
      $('u-role').value = u.peran; $('u-aktif').checked = u.aktif === 1;
      pw.value = ''; $('u-pw-hint').textContent = 'Kosongkan jika tidak ingin mengubah kata sandi.';
    } else {
      $('dialog-user-title').textContent = 'Tambah Akun';
      $('user-id').value = '0'; $('u-name').value = ''; $('u-username').value = '';
      $('u-role').value = 'kasir'; $('u-aktif').checked = true;
      pw.value = ''; $('u-pw-hint').textContent = 'Minimal 8 karakter.';
    }
    $('dialog-user').showModal();
  }
  document.querySelectorAll('[data-edit]').forEach(function(b){ b.addEventListener('click', function(){ openUserModal(b.getAttribute('data-edit')); }); });
  $('btn-add-user').addEventListener('click', function(){ openUserModal(null); });
  $('btn-user-cancel').addEventListener('click', function(){ $('dialog-user').close(); });
  $('form-user').addEventListener('submit', function(e){
    var id = $('user-id').value, nama = $('u-name').value.trim(), un = $('u-username').value.trim(), pw = $('u-password').value;
    var err = $('user-form-error'), msg = '';
    if (!nama || !un) msg = 'Nama lengkap dan nama pengguna wajib diisi.';
    else if (id === '0' && !pw) msg = 'Kata sandi wajib diisi untuk akun baru.';
    else if (pw && pw.length < 8) msg = 'Kata sandi minimal 8 karakter.';
    if (msg) { e.preventDefault(); err.textContent = msg; err.hidden = false; return; }
    err.hidden = true;
  });
})();
</script>
<?php bawah();
