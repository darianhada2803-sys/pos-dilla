<?php require 'config.php';
if(!empty($_SESSION['uid'])){
  $cek=q('SELECT id FROM pengguna WHERE id=? AND aktif=1',[$_SESSION['uid']])->fetch();
  if($cek) pergi('pos.php');
}
$err='';
if($_POST){
  $u=q('SELECT * FROM pengguna WHERE username=? AND aktif=1',[trim($_POST['username']??'')])->fetch();
  if($u && password_verify($_POST['password']??'',$u['password'])){session_regenerate_id(true);$_SESSION['uid']=$u['id'];pergi('pos.php');}
  $err='Nama pengguna atau kata sandi salah';
}
$demo=[];
foreach([['admin.dilla','admin123','Admin (Dilla)'],['kasir.sari','kasir123','Kasir (Sari)']] as [$un,$pw,$lbl]){
  $r=q('SELECT * FROM pengguna WHERE username=? AND aktif=1',[$un])->fetch();
  if($r && password_verify($pw,$r['password'])) $demo[]=['un'=>$un,'pw'=>$pw,'label'=>$lbl];
}
atas('Masuk'); ?>
<main class="w-full max-w-md bg-surface-container border border-outline-variant rounded-md p-gutter-xl flex flex-col gap-gutter-lg">
  <header class="flex flex-col gap-gutter-xs">
    <h1 class="font-display text-display-lg-mobile text-on-surface">Dilla Dish</h1>
    <p class="text-body-md text-on-surface-variant">Masuk menggunakan akun kasir atau admin untuk memulai.</p>
  </header>
  <form method="post" class="flex flex-col gap-gutter-md">
    <?=csrf()?>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Nama pengguna</span>
      <input name="username" type="text" autocomplete="username" required autofocus value="<?=e($_POST['username']??'')?>" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Kata sandi</span>
      <input name="password" type="password" autocomplete="current-password" required class="<?=INP?>">
    </label>
    <?php if($err): ?><p role="alert" class="font-label text-body-md text-error bg-error-container px-gutter-md py-gutter-sm rounded"><?=e($err)?></p><?php endif; ?>
    <button type="submit" class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 cursor-pointer transition duration-state-change">Masuk</button>
  </form>
  <?php if($demo): ?>
  <section aria-label="Akun contoh" class="pt-gutter-md border-t border-dashed border-outline-variant flex flex-col gap-gutter-sm">
    <span class="font-label text-label-md text-on-surface-variant">Isi cepat akun contoh:</span>
    <div class="grid grid-cols-2 gap-gutter-sm">
      <?php foreach($demo as $d): ?>
      <button type="button" data-un="<?=e($d['un'])?>" data-pw="<?=e($d['pw'])?>" class="min-h-[44px] px-gutter-md rounded border border-outline-variant bg-surface-container-low text-on-surface font-label text-label-md hover:bg-surface-container-high cursor-pointer"><?=e($d['label'])?></button>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php if($demo): ?>
<script>
document.querySelectorAll('[data-un]').forEach(function(b){b.addEventListener('click',function(){var f=b.closest('main').querySelector('form');f.username.value=b.dataset.un;f.password.value=b.dataset.pw;});});
</script>
<?php endif; ?>
<?php bawah();
