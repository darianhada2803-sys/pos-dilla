<?php require 'config.php'; $u=wajib();
$dari=$_GET['dari']??date('Y-m-d',strtotime('-6 days'));
$sampai=$_GET['sampai']??date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dari)) $dari=date('Y-m-d',strtotime('-6 days'));
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$sampai)) $sampai=date('Y-m-d');
if($dari>$sampai){ [$dari,$sampai]=[$sampai,$dari]; }
$rows=q('SELECT t.*,p.metode FROM transaksi t JOIN pembayaran p ON p.id_transaksi=t.id WHERE t.tanggal>=? AND t.tanggal<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY t.id DESC',[$dari,$sampai])->fetchAll();
$ids=array_column($rows,'id');
$itemsMap=[];
if($ids){
  $in=implode(',',array_fill(0,count($ids),'?'));
  foreach(q("SELECT d.id_transaksi,d.jumlah,d.harga_satuan,m.nama FROM detail_transaksi d JOIN menu m ON m.id=d.id_menu WHERE d.id_transaksi IN ($in) ORDER BY d.id",$ids)->fetchAll() as $d){
    $itemsMap[$d['id_transaksi']][]=['nama'=>$d['nama'],'jumlah'=>(int)$d['jumlah'],'harga_satuan'=>(int)$d['harga_satuan']];
  }
}
$jsRows=[];
foreach($rows as $r){
  $jsRows[(int)$r['id']]=[
    'no'=>nomor_transaksi($r['id'],$r['tanggal']),'waktu'=>tanggal_waktu($r['tanggal']),'metode'=>label_metode($r['metode']),
    'status'=>label_status($r['status']),'subtotal'=>(int)$r['subtotal'],'diskon'=>(int)$r['diskon'],'pajak'=>(int)$r['pajak'],'total'=>(int)$r['total'],
    'items'=>$itemsMap[$r['id']]??[]
  ];
}
atas('Riwayat Transaksi',$u,'riwayat.php'); ?>
<div>
  <h1 class="font-headline text-headline-lg text-on-surface">Riwayat Transaksi</h1>
  <p class="text-body-md text-on-surface-variant">Pilih transaksi untuk melihat rincian atau mencetak ulang struk.</p>
</div>

<form method="get" id="form-filter" class="<?=CARD?> p-gutter-lg grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
  <label class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-md text-on-surface">Cari nomor transaksi</span>
    <input id="filter-search" type="search" placeholder="Contoh: DD-20261222" class="<?=INP?>">
  </label>
  <label class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-md text-on-surface">Dari tanggal</span>
    <input id="filter-from" name="dari" type="date" value="<?=e($dari)?>" class="<?=INP?>">
  </label>
  <label class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-md text-on-surface">Sampai tanggal</span>
    <input id="filter-to" name="sampai" type="date" value="<?=e($sampai)?>" class="<?=INP?>">
  </label>
  <noscript><button type="submit" class="<?=BTN?> justify-self-start">Terapkan</button></noscript>
</form>

<div id="hist-empty" class="<?=CARD?> p-gutter-xl text-center" <?= $rows ? 'hidden' : '' ?>><p class="text-body-md text-on-surface-variant">Belum ada transaksi yang sesuai filter.</p></div>

<div id="hist-table-wrap" class="hidden md:block <?=CARD?> overflow-hidden">
  <table class="w-full text-left border-collapse">
    <thead class="bg-surface-container-low border-b border-outline-variant">
      <tr>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Nomor Transaksi</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Waktu</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Metode</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Status</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Total</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-outline-variant">
      <?php foreach($rows as $r): $no=nomor_transaksi($r['id'],$r['tanggal']); ?>
      <tr class="hover:bg-surface-container-low cursor-pointer" data-row="d" data-no="<?=e($no)?>" data-detail="<?=$r['id']?>" tabindex="0">
        <td class="px-gutter-lg py-gutter-md font-label text-label-md tabular-nums"><?=e($no)?></td>
        <td class="px-gutter-lg py-gutter-md text-body-md text-on-surface-variant"><?=e(tanggal_waktu($r['tanggal']))?></td>
        <td class="px-gutter-lg py-gutter-md text-body-md"><?=e(label_metode($r['metode']))?></td>
        <td class="px-gutter-lg py-gutter-md"><span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-primary-container text-on-primary-container"><?=e(label_status($r['status']))?></span></td>
        <td class="px-gutter-lg py-gutter-md text-right font-label text-label-lg tabular-nums"><?=rp($r['total'])?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div id="hist-cards" class="md:hidden flex-col gap-gutter-sm <?= $rows ? 'flex' : 'hidden' ?>">
  <?php foreach($rows as $r): $no=nomor_transaksi($r['id'],$r['tanggal']); ?>
  <button type="button" data-row="m" data-no="<?=e($no)?>" data-detail="<?=$r['id']?>" class="text-left <?=CARD?> p-gutter-md flex flex-col gap-gutter-xs w-full cursor-pointer">
    <div class="flex items-center justify-between gap-gutter-sm">
      <span class="font-label text-label-md tabular-nums"><?=e($no)?></span>
      <span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-primary-container text-on-primary-container"><?=e(label_status($r['status']))?></span>
    </div>
    <div class="flex items-center justify-between gap-gutter-sm text-body-md text-on-surface-variant">
      <span><?=e(tanggal_waktu($r['tanggal']))?> · <?=e(label_metode($r['metode']))?></span>
      <span class="font-headline text-headline-md text-on-surface tabular-nums"><?=rp($r['total'])?></span>
    </div>
  </button>
  <?php endforeach; ?>
</div>

<dialog id="dialog-detail" aria-labelledby="detail-title" class="w-full max-w-md rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <div class="flex flex-col gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-outline-variant">
      <h2 id="detail-title" class="font-headline text-headline-md text-on-surface">Detail Transaksi</h2>
      <button type="button" id="btn-close-detail" aria-label="Tutup detail" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded border border-outline-variant bg-surface-container text-on-surface"><?=ikon('close')?></button>
    </header>
    <div id="detail-body" class="flex flex-col gap-gutter-sm"></div>
    <footer class="pt-gutter-sm flex justify-end gap-gutter-sm">
      <a href="#" id="btn-reprint" class="<?=BTN?>"><?=ikon('print','text-[18px]')?><span>Cetak Struk</span></a>
    </footer>
  </div>
</dialog>

<script>
(function(){
  var ROWS = <?=j($jsRows)?>;
  var PAJAK = <?=PAJAK?>;
  var rp = function(n){ return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
  var esc = function(v){ return String(v).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };

  var form = document.getElementById('form-filter');
  ['filter-from','filter-to'].forEach(function(id){
    document.getElementById(id).addEventListener('change', function(){ form.submit(); });
  });
  var tableWrap = document.getElementById('hist-table-wrap');
  var cards = document.getElementById('hist-cards');
  var empty = document.getElementById('hist-empty');
  var search = document.getElementById('filter-search');
  var hasRows = Object.keys(ROWS).length > 0;
  function filterRows(){
    var q = search.value.trim().toLowerCase(), shown = 0;
    document.querySelectorAll('[data-row]').forEach(function(el){
      var ok = !q || el.getAttribute('data-no').toLowerCase().indexOf(q) !== -1;
      el.hidden = !ok;
      if (ok && el.getAttribute('data-row') === 'd') shown++;
    });
    var any = shown > 0;
    if (!hasRows) { tableWrap.classList.add('md:hidden'); cards.hidden = true; empty.hidden = false; return; }
    tableWrap.classList.toggle('md:hidden', !any);
    cards.hidden = !any;
    empty.hidden = any;
  }
  search.addEventListener('input', filterRows);

  function openDetail(id){
    var t = ROWS[id]; if (!t) return;
    var items = (t.items || []).map(function(it){
      return '<div class="flex justify-between gap-gutter-sm text-body-md"><span>' + it.jumlah + '× ' + esc(it.nama) + '</span><span class="tabular-nums shrink-0">' + rp(it.harga_satuan * it.jumlah) + '</span></div>';
    }).join('');
    var rows = '<div class="flex justify-between text-body-md text-on-surface-variant"><span>Subtotal</span><span class="tabular-nums">' + rp(t.subtotal) + '</span></div>' +
      (t.diskon ? '<div class="flex justify-between text-body-md text-on-surface-variant"><span>Diskon</span><span class="tabular-nums">−' + rp(t.diskon) + '</span></div>' : '') +
      '<div class="flex justify-between text-body-md text-on-surface-variant"><span>Pajak (' + PAJAK + '%)</span><span class="tabular-nums">' + rp(t.pajak) + '</span></div>';
    document.getElementById('detail-body').innerHTML =
      '<div class="text-body-md text-on-surface-variant">' + esc(t.no) + ' · ' + esc(t.waktu) + '</div>' +
      '<div class="flex flex-col gap-gutter-xs py-gutter-sm">' + items + '</div>' +
      '<div class="flex flex-col gap-gutter-xs pt-gutter-sm border-t border-outline-variant">' + rows + '</div>' +
      '<div class="pt-gutter-sm border-t-2 border-dashed border-outline-variant flex justify-between items-baseline">' +
        '<span class="font-title text-title-md">Total (' + esc(t.metode) + ')</span>' +
        '<span class="font-headline text-headline-lg tabular-nums">' + rp(t.total) + '</span></div>';
    var link = document.getElementById('btn-reprint');
    link.href = 'struk.php?id=' + encodeURIComponent(id);
    link.hidden = t.status !== 'Berhasil';
    document.getElementById('dialog-detail').showModal();
  }
  document.querySelectorAll('[data-detail]').forEach(function(el){
    el.addEventListener('click', function(){ openDetail(el.getAttribute('data-detail')); });
    el.addEventListener('keydown', function(e){ if (e.key === 'Enter') openDetail(el.getAttribute('data-detail')); });
  });
  document.getElementById('btn-close-detail').addEventListener('click', function(){ document.getElementById('dialog-detail').close(); });
})();
</script>
<?php bawah();
