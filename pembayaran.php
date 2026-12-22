<?php require 'config.php'; $u=wajib();
$err=''; $metodeAwal='tunai'; $bayarAwal=0;
if($_POST){
  $aksi=$_POST['aksi']??'lanjut';
  if($aksi==='lanjut'){
    $items=[]; $sub=0; $kurang=null;
    foreach((array)($_POST['qty']??[]) as $id=>$n){
      $n=(int)$n; if($n<1) continue;
      $m=q('SELECT m.*,k.nama kategori FROM menu m JOIN kategori k ON k.id=m.id_kategori WHERE m.id=? AND m.aktif=1',[(int)$id])->fetch();
      if(!$m || $m['stok']<$n){ $kurang=$m['nama']??'menu'; break; }
      $items[]=['id'=>(int)$m['id'],'nama'=>$m['nama'],'harga'=>(int)$m['harga'],'jumlah'=>$n];
      $sub+=$m['harga']*$n;
    }
    if($kurang!==null){ flash('Stok tidak cukup: '.$kurang); pergi('pos.php'); }
    if(!$items){ flash('Pilih minimal satu menu.'); pergi('pos.php'); }
    $diskon=min($sub,max(0,(int)($_POST['diskon']??0)));
    $pajak=(int)round(($sub-$diskon)*PAJAK/100);
    $_SESSION['order']=['items'=>$items,'subtotal'=>$sub,'diskon'=>$diskon,'pajak'=>$pajak,'total'=>$sub-$diskon+$pajak,'nonce'=>bin2hex(random_bytes(8))];
  } elseif($aksi==='bayar'){
    $o=$_SESSION['order']??null;
    if(!$o){ flash('Pesanan tidak ditemukan. Mulai lagi dari Transaksi Baru.'); pergi('pos.php'); }
    if(!hash_equals($o['nonce'],$_POST['nonce']??'')){ flash('Pesanan ini sudah diproses.'); pergi('pos.php'); }
    $metode=$_POST['metode']??''; $bayarInput=(int)($_POST['bayar']??0);
    try{
      if(!in_array($metode,['tunai','qris','transfer'],true)) throw new RuntimeException('Metode pembayaran tidak valid.');
      $db->beginTransaction();
      $dbItems=[]; $sub=0;
      foreach($o['items'] as $it){
        $m=q('SELECT * FROM menu WHERE id=? AND aktif=1 FOR UPDATE',[$it['id']])->fetch();
        if(!$m || $m['stok']<$it['jumlah']) throw new RuntimeException('Stok tidak cukup: '.($m['nama']??$it['nama']));
        $dbItems[]=[(int)$m['id'],(int)$it['jumlah'],(int)$m['harga']];
        $sub+=$m['harga']*$it['jumlah'];
      }
      $diskon=min($sub,max(0,(int)$o['diskon']));
      $pajak=(int)round(($sub-$diskon)*PAJAK/100);
      $total=$sub-$diskon+$pajak;
      $bayar=$metode==='tunai'?$bayarInput:$total;
      if($bayar<$total) throw new RuntimeException('Uang yang diterima kurang');
      q('INSERT INTO transaksi(id_pengguna,tanggal,subtotal,diskon,pajak,total,status) VALUES(?,?,?,?,?,?,?)',[$u['id'],date('Y-m-d H:i:s'),$sub,$diskon,$pajak,$total,'lunas']);
      $tid=(int)$db->lastInsertId();
      foreach($dbItems as [$mid,$n,$h]){
        q('INSERT INTO detail_transaksi(id_transaksi,id_menu,jumlah,harga_satuan) VALUES(?,?,?,?)',[$tid,$mid,$n,$h]);
        q('UPDATE menu SET stok=stok-? WHERE id=?',[$n,$mid]);
      }
      q('INSERT INTO pembayaran(id_transaksi,metode,jumlah_bayar,kembalian) VALUES(?,?,?,?)',[$tid,$metode,$bayar,$bayar-$total]);
      $db->commit();
      unset($_SESSION['order']);
      pergi("struk.php?id=$tid&baru=1");
    }catch(Throwable $x){
      if($db->inTransaction()) $db->rollBack();
      $err=$x instanceof PDOException ? 'Gagal menyimpan transaksi.' : $x->getMessage();
      $metodeAwal=in_array($metode,['tunai','qris','transfer'],true)?$metode:'tunai';
      $bayarAwal=$metode==='tunai'?$bayarInput:0;
    }
  }
}
$o=$_SESSION['order']??null;
if(!$o) pergi('pos.php');
atas('Pembayaran',$u,'bayar'); ?>
<div>
  <h1 class="font-headline text-headline-lg text-on-surface">Pembayaran</h1>
  <p class="text-body-md text-on-surface-variant">Pilih metode pembayaran dan selesaikan transaksi.</p>
</div>
<?php if($err): ?><p role="alert" class="flex items-center gap-gutter-sm rounded p-gutter-md font-label text-body-md bg-error-container text-on-error-container"><?=ikon('error')?><span><?=e($err)?></span></p><?php endif; ?>

<section aria-label="Ringkasan tagihan" class="<?=CARD?> p-gutter-xl flex flex-col gap-gutter-sm">
  <div class="flex justify-between text-body-md text-on-surface-variant"><span>Subtotal</span><span class="tabular-nums"><?=rp($o['subtotal'])?></span></div>
  <?php if($o['diskon']>0): ?><div class="flex justify-between text-body-md text-on-surface-variant"><span>Diskon</span><span class="tabular-nums">−<?=rp($o['diskon'])?></span></div><?php endif; ?>
  <div class="flex justify-between text-body-md text-on-surface-variant"><span>Pajak (<?=PAJAK?>%)</span><span class="tabular-nums"><?=rp($o['pajak'])?></span></div>
  <div class="pt-gutter-md mt-gutter-xs border-t-2 border-dashed border-outline-variant flex items-baseline justify-between">
    <span class="font-title text-title-lg text-on-surface">Total Tagihan</span>
    <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=rp($o['total'])?></span>
  </div>
</section>

<form method="post" action="pembayaran.php" id="form-bayar" class="<?=CARD?> p-gutter-xl flex flex-col gap-gutter-lg">
  <?=csrf()?>
  <input type="hidden" name="aksi" value="bayar">
  <input type="hidden" name="nonce" value="<?=e($o['nonce'])?>">
  <input type="hidden" name="metode" id="metode-input" value="<?=e($metodeAwal)?>">
  <div class="grid grid-cols-3 gap-gutter-sm" role="tablist" aria-label="Pilih metode pembayaran">
    <button type="button" role="tab" aria-selected="true" data-method="tunai" class="min-h-[48px] px-gutter-md rounded font-label text-label-lg cursor-pointer transition duration-state-change">Tunai</button>
    <button type="button" role="tab" aria-selected="false" data-method="qris" class="min-h-[48px] px-gutter-md rounded font-label text-label-lg cursor-pointer transition duration-state-change">QRIS</button>
    <button type="button" role="tab" aria-selected="false" data-method="transfer" class="min-h-[48px] px-gutter-md rounded font-label text-label-lg cursor-pointer transition duration-state-change">Transfer</button>
  </div>

  <div id="panel-tunai" class="flex flex-col gap-gutter-lg">
    <div class="flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between gap-gutter-sm">
        <label for="input-cash" class="font-label text-label-md text-on-surface">Jumlah diterima</label>
        <button type="button" id="btn-exact-cash" class="<?=BTN2?>">Uang pas</button>
      </div>
      <input id="input-cash" name="bayar" type="number" inputmode="numeric" min="0" step="500" placeholder="Masukkan nominal tunai" value="<?=e($bayarAwal>0?$bayarAwal:$o['total'])?>" class="min-h-[48px] px-gutter-md rounded bg-surface-container border border-outline-variant text-title-lg text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
      <span id="cash-error" role="alert" hidden class="font-label text-body-md text-error">Uang yang diterima kurang</span>
    </div>
    <div class="flex items-baseline justify-between p-gutter-md rounded bg-surface-container-low border border-outline-variant">
      <span class="font-label text-label-lg text-on-surface-variant">Kembalian</span>
      <span id="cash-change" class="font-headline text-headline-lg text-on-surface tabular-nums">Rp0</span>
    </div>
    <button type="submit" data-submit class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition duration-state-change">Konfirmasi Pembayaran</button>
  </div>

  <div id="panel-qris" hidden class="flex flex-col items-center gap-gutter-lg text-center">
    <div class="w-48 h-48 rounded-md bg-surface-container-low border-2 border-dashed border-outline-variant flex flex-col items-center justify-center gap-gutter-sm p-gutter-md">
      <?=ikon('qr_code_2','text-[64px] text-on-surface')?>
      <span class="font-label text-label-md px-gutter-sm py-0.5 rounded-sm bg-surface-container-high text-on-surface">QRIS</span>
    </div>
    <p class="text-body-md text-on-surface-variant">Minta pelanggan memindai kode QRIS toko, lalu konfirmasi setelah pembayaran diterima.</p>
    <button type="submit" data-submit class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 disabled:opacity-50 cursor-pointer transition duration-state-change">Konfirmasi Pembayaran</button>
  </div>

  <div id="panel-transfer" hidden class="flex flex-col gap-gutter-lg">
    <div class="p-gutter-md rounded bg-surface-container-low border border-outline-variant flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface-variant">Rekening Tujuan</span>
      <span class="font-title text-title-md text-on-surface"><?=e(REKENING_TUJUAN)?></span>
      <span class="text-body-md text-on-surface-variant">Pastikan nominal transfer sesuai total tagihan sebelum konfirmasi.</span>
    </div>
    <button type="submit" data-submit class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 disabled:opacity-50 cursor-pointer transition duration-state-change">Konfirmasi Pembayaran</button>
  </div>
</form>

<script>
(function(){
  var total = <?=(int)$o['total']?>;
  var rp = function(n){ return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
  var tabs = document.querySelectorAll('[data-method]');
  var metodeInput = document.getElementById('metode-input');
  var cash = document.getElementById('input-cash');
  var cashError = document.getElementById('cash-error');
  var change = document.getElementById('cash-change');
  var btnCash = document.querySelector('#panel-tunai [data-submit]');

  function switchMethod(m){
    tabs.forEach(function(t){
      var on = t.getAttribute('data-method') === m;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.className = on
        ? 'min-h-[48px] px-gutter-md rounded bg-primary text-on-primary font-label text-label-lg cursor-pointer transition duration-state-change'
        : 'min-h-[48px] px-gutter-md rounded bg-surface-container border border-outline-variant text-on-surface font-label text-label-lg cursor-pointer transition duration-state-change';
    });
    ['tunai','qris','transfer'].forEach(function(k){ document.getElementById('panel-' + k).hidden = k !== m; });
    metodeInput.value = m;
  }
  tabs.forEach(function(t){ t.addEventListener('click', function(){ switchMethod(t.getAttribute('data-method')); }); });

  function validateCash(){
    var v = Number(cash.value || 0);
    if (v < total) {
      cashError.hidden = false; cash.setAttribute('aria-invalid','true');
      change.textContent = 'Rp0'; btnCash.disabled = true;
    } else {
      cashError.hidden = true; cash.removeAttribute('aria-invalid');
      change.textContent = rp(v - total); btnCash.disabled = false;
    }
  }
  cash.addEventListener('input', validateCash);
  document.getElementById('btn-exact-cash').addEventListener('click', function(){ cash.value = total; validateCash(); });
  document.getElementById('form-bayar').addEventListener('submit', function(){
    document.querySelectorAll('[data-submit]').forEach(function(b){ b.disabled = true; b.textContent = 'Memproses pembayaran...'; });
  });

  switchMethod(<?=j($metodeAwal)?>);
  validateCash();
})();
</script>
<?php bawah();
