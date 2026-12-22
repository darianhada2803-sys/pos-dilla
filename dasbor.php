<?php require 'config.php'; $u=wajib('admin');
$today=date('Y-m-d');
$r=q("SELECT COUNT(*) jml, COALESCE(SUM(total),0) omzet FROM transaksi WHERE status='lunas' AND tanggal>=? AND tanggal<DATE_ADD(?,INTERVAL 1 DAY)",[$today,$today])->fetch();
$jml=(int)$r['jml']; $omzet=(int)$r['omzet']; $rata=$jml?(int)round($omzet/$jml):0;
$low=q("SELECT m.id,m.nama,m.stok,k.nama kategori FROM menu m JOIN kategori k ON k.id=m.id_kategori WHERE m.aktif=1 AND m.stok<=? ORDER BY m.stok ASC, m.nama ASC",[STOK_MENIPIS])->fetchAll();
atas('Dasbor',$u,'dasbor.php'); ?>
<div>
  <h1 class="font-headline text-headline-lg text-on-surface">Dasbor</h1>
  <p class="text-body-md text-on-surface-variant">Ringkasan penjualan hari ini dan pantauan stok menipis.</p>
</div>

<section aria-labelledby="heading-sales-today" class="flex flex-col gap-gutter-md">
  <div class="flex items-center justify-between gap-gutter-sm">
    <h2 id="heading-sales-today" class="font-headline text-headline-md text-on-surface">Ringkasan Penjualan Hari Ini</h2>
    <a href="laporan.php" class="<?=BTN2?>">Buka Laporan</a>
  </div>
  <?php if($jml===0): ?>
  <div class="<?=CARD?> p-gutter-xl text-center"><p class="text-body-md text-on-surface-variant">Belum ada penjualan hari ini</p></div>
  <?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
    <article class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface-variant">Omzet Hari Ini</span>
      <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=rp($omzet)?></span>
    </article>
    <article class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface-variant">Transaksi Berhasil</span>
      <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=$jml?></span>
    </article>
    <article class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface-variant">Rata-rata Transaksi</span>
      <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=rp($rata)?></span>
    </article>
  </div>
  <?php endif; ?>
</section>

<section aria-labelledby="heading-low-stock" class="flex flex-col gap-gutter-md">
  <div class="flex items-center justify-between gap-gutter-sm">
    <h2 id="heading-low-stock" class="font-headline text-headline-md text-on-surface">Stok Menipis &amp; Habis</h2>
    <a href="menu.php?tab=stok" class="<?=BTN?>">Buka Halaman Stok</a>
  </div>
  <?php if(!$low): ?>
  <div class="<?=CARD?> p-gutter-lg text-body-md text-on-surface-variant">Semua stok menu dalam kondisi aman.</div>
  <?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter-md">
    <?php foreach($low as $m): $habis=$m['stok']<=0; ?>
    <article class="<?=CARD?> p-gutter-lg flex flex-col justify-between gap-gutter-md">
      <div class="flex items-start justify-between gap-gutter-sm">
        <div>
          <h3 class="font-title text-title-md text-on-surface"><?=e($m['nama'])?></h3>
          <p class="text-body-md text-on-surface-variant"><?=e($m['kategori'])?></p>
        </div>
        <?php if($habis): ?>
        <span class="font-label text-label-md px-gutter-sm py-0.5 rounded-sm bg-error-container text-on-error-container shrink-0">Habis</span>
        <?php else: ?>
        <span class="font-label text-label-md px-gutter-sm py-0.5 rounded-sm bg-warning-container text-on-warning-container shrink-0">Stok menipis: <?=$m['stok']?></span>
        <?php endif; ?>
      </div>
      <a href="menu.php?tab=stok&amp;sesuaikan=<?=$m['id']?>" class="min-h-[44px] px-gutter-md rounded border border-outline-variant bg-surface-container-low text-on-surface font-label text-label-lg inline-flex items-center justify-center hover:bg-surface-container-high">Sesuaikan Stok</a>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php bawah();
