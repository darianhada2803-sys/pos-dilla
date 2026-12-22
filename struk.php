<?php require 'config.php'; $u=wajib();
$id=(int)($_GET['id']??0);
$t=q('SELECT t.*,p.metode,p.jumlah_bayar,p.kembalian,g.nama kasir FROM transaksi t JOIN pembayaran p ON p.id_transaksi=t.id JOIN pengguna g ON g.id=t.id_pengguna WHERE t.id=?',[$id])->fetch();
if(!$t) exit('Transaksi tidak ditemukan.');
$items=q('SELECT d.*,m.nama FROM detail_transaksi d JOIN menu m ON m.id=d.id_menu WHERE d.id_transaksi=? ORDER BY d.id',[$t['id']])->fetchAll();
$no=nomor_transaksi($t['id'],$t['tanggal']);
$baru=isset($_GET['baru']);
atas('Struk',$u,'struk'); ?>
<?php if($baru): ?>
<div class="flex items-center gap-gutter-md p-gutter-lg rounded-md bg-primary-container text-on-primary-container print:hidden">
  <?=ikon('check_circle','text-[28px]')?>
  <div>
    <h1 class="font-headline text-headline-md">Pembayaran Berhasil</h1>
    <p class="text-body-md">Stok menu telah diperbarui otomatis.</p>
  </div>
</div>
<?php endif; ?>

<article aria-label="Struk transaksi" class="<?=CARD?> p-gutter-xl flex flex-col gap-gutter-md print:border-0 print:p-0">
  <header class="text-center flex flex-col gap-gutter-xs pb-gutter-md border-b border-dashed border-outline-variant">
    <h2 class="font-display text-headline-lg text-on-surface">Dilla Dish</h2>
    <p class="font-label text-label-md text-on-surface tabular-nums"><?=e($no)?></p>
    <p class="text-body-md text-on-surface-variant"><?=e(tanggal_waktu($t['tanggal']))?></p>
  </header>
  <ul class="flex flex-col gap-gutter-sm">
    <?php foreach($items as $d): ?>
    <li class="flex justify-between gap-gutter-sm text-body-md">
      <span class="text-on-surface"><?=$d['jumlah']?>× <?=e($d['nama'])?></span>
      <span class="text-on-surface tabular-nums shrink-0"><?=rp($d['jumlah']*$d['harga_satuan'])?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <div class="pt-gutter-md mt-gutter-xs border-t-2 border-dashed border-outline-variant flex flex-col gap-gutter-xs">
    <div class="flex justify-between text-body-md text-on-surface-variant"><span>Subtotal</span><span class="tabular-nums"><?=rp($t['subtotal'])?></span></div>
    <div class="flex justify-between text-body-md text-on-surface-variant"><span>Diskon</span><span class="tabular-nums"><?=rp($t['diskon'])?></span></div>
    <div class="flex justify-between text-body-md text-on-surface-variant"><span>Pajak (<?=PAJAK?>%)</span><span class="tabular-nums"><?=rp($t['pajak'])?></span></div>
    <div class="flex items-baseline justify-between pt-gutter-sm mt-gutter-xs border-t border-outline-variant">
      <span class="font-title text-title-lg text-on-surface">Total</span>
      <span class="font-display text-headline-lg text-on-surface tabular-nums"><?=rp($t['total'])?></span>
    </div>
  </div>
  <div class="pt-gutter-md border-t border-dashed border-outline-variant flex flex-col gap-gutter-xs text-body-md">
    <div class="flex justify-between"><span class="text-on-surface-variant">Metode pembayaran</span><span class="font-label text-on-surface"><?=e(label_metode($t['metode']))?></span></div>
    <?php if($t['metode']==='tunai'): ?>
    <div class="flex justify-between"><span class="text-on-surface-variant">Jumlah diterima</span><span class="tabular-nums"><?=rp($t['jumlah_bayar'])?></span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Kembalian</span><span class="font-label tabular-nums"><?=rp($t['kembalian'])?></span></div>
    <?php endif; ?>
  </div>
</article>

<div class="flex flex-col sm:flex-row gap-gutter-sm print:hidden">
  <button type="button" id="btn-print" class="flex-1 min-h-[48px] px-gutter-lg rounded border border-outline-variant bg-surface-container text-on-surface hover:bg-surface-container-low font-label text-label-lg inline-flex items-center justify-center gap-gutter-sm cursor-pointer"><?=ikon('print')?><span>Cetak Struk</span></button>
  <a href="pos.php" class="<?=BTN?> flex-1 min-h-[48px]">Transaksi Baru</a>
</div>
<script>
document.getElementById('btn-print').addEventListener('click', function(){ window.print(); });
<?php if($baru): ?>
try { sessionStorage.removeItem('dd_cart'); } catch(e) {}
<?php endif; ?>
</script>
<?php bawah();
