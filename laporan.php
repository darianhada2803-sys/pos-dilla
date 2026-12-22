<?php require 'config.php'; $u=wajib('admin');
$dari=$_GET['dari']??date('Y-m-d',strtotime('-6 days'));
$sampai=$_GET['sampai']??date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dari)) $dari=date('Y-m-d',strtotime('-6 days'));
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$sampai)) $sampai=date('Y-m-d');
if($dari>$sampai){ [$dari,$sampai]=[$sampai,$dari]; }
$periode=$_GET['periode']??'harian';
if(!in_array($periode,['harian','mingguan','bulanan'],true)) $periode='harian';
$rows=q("SELECT t.*,p.metode FROM transaksi t JOIN pembayaran p ON p.id_transaksi=t.id WHERE t.status='lunas' AND t.tanggal>=? AND t.tanggal<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY t.tanggal ASC, t.id ASC",[$dari,$sampai])->fetchAll();
if(isset($_GET['csv'])){
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="laporan-'.date('Ymd',strtotime($dari)).'-'.date('Ymd',strtotime($sampai)).'.csv"');
  $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
  fputcsv($out,['No Transaksi','Tanggal','Metode','Subtotal','Diskon','Pajak','Total'],',','"','');
  foreach($rows as $r) fputcsv($out,[nomor_transaksi($r['id'],$r['tanggal']),$r['tanggal'],label_metode($r['metode']),$r['subtotal'],$r['diskon'],$r['pajak'],$r['total']],',','"','');
  fclose($out); exit;
}
$group=[];
foreach($rows as $r){
  $ts=strtotime($r['tanggal']); $y=date('Y',$ts); $m=(int)date('n',$ts); $d=(int)date('j',$ts);
  if($periode==='harian'){ $k=sprintf('%04d-%02d-%02d',$y,$m,$d); $lbl=tanggal_id($ts); }
  elseif($periode==='mingguan'){ $w=(int)ceil($d/7); $k=sprintf('%04d-%02d-%d',$y,$m,$w); $lbl='Minggu '.$w.' '.$BULAN[$m-1]; }
  else { $k=sprintf('%04d-%02d',$y,$m); $lbl=$BULAN_PANJANG[$m-1].' '.$y; }
  if(!isset($group[$k])) $group[$k]=['label'=>$lbl,'count'=>0,'rev'=>0];
  $group[$k]['count']++; $group[$k]['rev']+=(int)$r['total'];
}
ksort($group); $data=array_values($group);
$totalRev=array_sum(array_column($data,'rev')); $totalCnt=array_sum(array_column($data,'count'));
$maxRev=$data?max(array_column($data,'rev')):0; if($maxRev<1) $maxRev=1;
$tabPeriode=[['harian','Harian'],['mingguan','Mingguan'],['bulanan','Bulanan']];
atas('Laporan Penjualan',$u,'laporan.php'); ?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div>
    <h1 class="font-headline text-headline-lg text-on-surface">Laporan Penjualan</h1>
    <p class="text-body-md text-on-surface-variant">Pantau omzet dan jumlah transaksi berhasil berdasarkan periode.</p>
  </div>
  <a href="?<?=e(http_build_query(['dari'=>$dari,'sampai'=>$sampai,'periode'=>$periode,'csv'=>1]))?>" class="<?=BTN?> px-gutter-lg"><?=ikon('download','text-[18px]')?><span>Ekspor Laporan</span></a>
</div>

<section class="<?=CARD?> p-gutter-lg flex flex-wrap items-end justify-between gap-gutter-md">
  <div class="flex items-center gap-gutter-xs" role="tablist" aria-label="Periode laporan">
    <?php foreach($tabPeriode as [$p,$lbl]): $on=$p===$periode; ?>
    <a role="tab" aria-selected="<?=$on?'true':'false'?>" href="?<?=e(http_build_query(['dari'=>$dari,'sampai'=>$sampai,'periode'=>$p]))?>" class="min-h-[44px] px-gutter-md inline-flex items-center rounded font-label text-label-lg <?=$on?'bg-primary text-on-primary':'bg-surface-container border border-outline-variant text-on-surface hover:bg-surface-container-low'?>"><?=$lbl?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" id="form-laporan" class="flex flex-wrap items-end gap-gutter-sm">
    <input type="hidden" name="periode" value="<?=e($periode)?>">
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Dari</span>
      <input type="date" name="dari" value="<?=e($dari)?>" onchange="this.form.submit()" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md text-on-surface">Sampai</span>
      <input type="date" name="sampai" value="<?=e($sampai)?>" onchange="this.form.submit()" class="<?=INP?>">
    </label>
    <noscript><button type="submit" class="<?=BTN2?>">Terapkan</button></noscript>
  </form>
</section>

<div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
  <article class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-md text-on-surface-variant">Total Omzet</span>
    <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=rp($totalRev)?></span>
  </article>
  <article class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-md text-on-surface-variant">Jumlah Transaksi Berhasil</span>
    <span class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums"><?=$totalCnt?></span>
  </article>
</div>

<section aria-label="Grafik omzet antarperiode" class="<?=CARD?> p-gutter-lg flex flex-col gap-gutter-md">
  <h2 class="font-headline text-headline-md text-on-surface">Tren Omzet</h2>
  <?php if(!$data): ?>
  <p class="text-body-md text-on-surface-variant">Belum ada transaksi pada periode ini.</p>
  <?php else: ?>
  <div class="flex flex-col gap-gutter-sm">
    <?php foreach($data as $d): $pct=max(8,(int)round($d['rev']/$maxRev*100)); ?>
    <div class="grid grid-cols-[104px_1fr_96px] sm:grid-cols-[140px_1fr_110px] items-center gap-gutter-sm">
      <span class="font-label text-label-md text-on-surface-variant"><?=e($d['label'])?></span>
      <div class="h-6 rounded-sm bg-surface-container-low overflow-hidden"><div class="h-full bg-primary rounded-sm" style="width:<?=$pct?>%"></div></div>
      <span class="font-label text-label-md text-right tabular-nums whitespace-nowrap"><?=rp($d['rev'])?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<div class="hidden md:block <?=CARD?> overflow-hidden">
  <table class="w-full text-left border-collapse">
    <thead class="bg-surface-container-low border-b border-outline-variant">
      <tr>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Periode</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Transaksi</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Omzet</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-outline-variant">
      <?php if(!$data): ?>
      <tr><td colspan="3" class="px-gutter-lg py-gutter-xl text-center text-body-md text-on-surface-variant">Belum ada transaksi pada periode ini.</td></tr>
      <?php else: foreach($data as $d): ?>
      <tr>
        <td class="px-gutter-lg py-gutter-md font-title text-title-md text-on-surface"><?=e($d['label'])?></td>
        <td class="px-gutter-lg py-gutter-md text-right text-body-md tabular-nums"><?=$d['count']?></td>
        <td class="px-gutter-lg py-gutter-md text-right font-label text-label-lg tabular-nums"><?=rp($d['rev'])?></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="md:hidden flex flex-col gap-gutter-sm">
  <?php if(!$data): ?>
  <div class="<?=CARD?> p-gutter-xl text-center"><p class="text-body-md text-on-surface-variant">Belum ada transaksi pada periode ini.</p></div>
  <?php else: foreach($data as $d): ?>
  <article class="<?=CARD?> p-gutter-md flex items-center justify-between gap-gutter-sm">
    <div><h3 class="font-title text-title-md text-on-surface"><?=e($d['label'])?></h3><p class="text-body-md text-on-surface-variant"><?=$d['count']?> transaksi</p></div>
    <span class="font-headline text-headline-md text-on-surface tabular-nums"><?=rp($d['rev'])?></span>
  </article>
  <?php endforeach; endif; ?>
</div>
<?php bawah();
