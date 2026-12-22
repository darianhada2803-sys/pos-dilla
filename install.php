<?php require 'config.php';
if(q('SELECT COUNT(*) FROM pengguna')->fetchColumn()) exit('Sudah terpasang. Hapus install.php.');
$err='';
if($_POST){
  $nama=trim($_POST['nama']??'');$un=trim($_POST['username']??'');$pw=$_POST['password']??'';
  if($nama===''||$un==='') $err='Nama dan nama pengguna wajib diisi.';
  elseif(strlen($pw)<8) $err='Kata sandi minimal 8 karakter.';
  else{q("INSERT INTO pengguna(nama,username,password,peran) VALUES(?,?,?,'admin')",[$nama,$un,password_hash($pw,PASSWORD_DEFAULT)]);pergi('index.php');}
}
atas('Instalasi'); ?>
<main class="w-full max-w-md bg-surface-container border border-outline-variant rounded-md p-gutter-xl flex flex-col gap-gutter-lg">
  <header class="flex flex-col gap-gutter-xs">
    <h1 class="font-display text-headline-lg text-on-surface">Instalasi Dilla Dish</h1>
    <p class="text-body-md text-on-surface-variant">Buat akun admin pertama untuk mulai menggunakan aplikasi.</p>
  </header>
  <form method="post" class="flex flex-col gap-gutter-md">
    <?=csrf()?>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Nama lengkap</span>
      <input name="nama" type="text" required value="<?=e($_POST['nama']??'')?>" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Nama pengguna</span>
      <input name="username" type="text" autocomplete="username" required value="<?=e($_POST['username']??'')?>" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Kata sandi</span>
      <input name="password" type="password" autocomplete="new-password" required minlength="8" class="<?=INP?>">
      <span class="text-body-md text-on-surface-variant">Minimal 8 karakter.</span>
    </label>
    <?php if($err): ?><p role="alert" class="font-label text-body-md text-error bg-error-container px-gutter-md py-gutter-sm rounded"><?=e($err)?></p><?php endif; ?>
    <button type="submit" class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 cursor-pointer transition duration-state-change">Simpan</button>
  </form>
</main>
<?php bawah();
