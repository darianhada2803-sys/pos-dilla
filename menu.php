<?php require 'config.php'; $u=wajib('admin');
if($_POST){
  $a=$_POST['aksi']??''; $id=(int)($_POST['id']??0); $tab=($_POST['tab']??'')==='stok'?'stok':'menu';
  try{
    if($a==='kategori'){
      $nama=trim($_POST['nama']??'');
      if($nama==='') throw new RuntimeException('Nama kategori wajib diisi.');
      q('INSERT INTO kategori(nama) VALUES(?)',[$nama]);
      flash('Kategori "'.$nama.'" ditambahkan.','ok');
      $tab='menu';
    } elseif($a==='simpan'){
      $nama=trim($_POST['nama']??''); $kat=(int)($_POST['kat']??0); $harga=(int)($_POST['harga']??0); $stok=max(0,(int)($_POST['stok']??0));
      if($nama==='') throw new RuntimeException('Nama menu wajib diisi.');
      if(!q('SELECT 1 FROM kategori WHERE id=?',[$kat])->fetchColumn()) throw new RuntimeException('Pilih kategori yang valid.');
      if($harga<=0) throw new RuntimeException('Harga menu harus lebih dari 0.');
      if($id) q('UPDATE menu SET id_kategori=?,nama=?,harga=?,stok=? WHERE id=?',[$kat,$nama,$harga,$stok,$id]);
      else q('INSERT INTO menu(id_kategori,nama,harga,stok) VALUES(?,?,?,?)',[$kat,$nama,$harga,$stok]);
      flash($id?'Menu diperbarui.':'Menu ditambahkan.','ok');
      $tab='menu';
    } elseif($a==='stok'){
      q('UPDATE menu SET stok=? WHERE id=?',[max(0,(int)($_POST['stok']??0)),$id]);
      flash('Stok diperbarui.','ok');
      $tab='stok';
    } elseif($a==='hapus'){
      q('UPDATE menu SET aktif=0 WHERE id=?',[$id]); // riwayat tetap utuh
      flash('Menu dihapus dari daftar.','ok');
      $tab='menu';
    }
  }catch(Throwable $x){ flash($x instanceof PDOException ? 'Gagal menyimpan (mungkin nama sudah ada).' : $x->getMessage()); }
  pergi('menu.php?tab='.$tab);
}
$kat=q('SELECT * FROM kategori ORDER BY nama')->fetchAll();
$rows=q('SELECT m.id,m.nama,m.harga,m.stok,k.id id_kategori,k.nama kategori FROM menu m JOIN kategori k ON k.id=m.id_kategori WHERE m.aktif=1 ORDER BY k.nama,m.nama')->fetchAll();
$menuJs=[];
foreach($rows as $m) $menuJs[]=['id'=>(int)$m['id'],'nama'=>$m['nama'],'harga'=>(int)$m['harga'],'stok'=>(int)$m['stok'],'kategori'=>$m['kategori'],'id_kategori'=>(int)$m['id_kategori']];
$katJs=array_map(fn($k)=>['id'=>(int)$k['id'],'nama'=>$k['nama']],$kat);
$tab=($_GET['tab']??'')==='stok'?'stok':'menu';
atas('Menu & Stok',$u,'menu.php'); ?>
<?=tampil_flash()?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div>
    <h1 class="font-headline text-headline-lg text-on-surface">Menu, Kategori, dan Stok</h1>
    <p class="text-body-md text-on-surface-variant">Kelola daftar menu, kategori hidangan, dan penyesuaian stok harian.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <button type="button" id="btn-manage-cat" class="<?=BTN2?> px-gutter-md text-label-lg">Kelola Kategori</button>
    <button type="button" id="btn-add-menu" class="<?=BTN?>">Tambah Menu</button>
  </div>
</div>

<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex items-center gap-gutter-sm" role="tablist">
    <button type="button" role="tab" aria-selected="<?=$tab==='menu'?'true':'false'?>" data-tab="menu" class="min-h-[44px] px-gutter-lg rounded font-label text-label-lg cursor-pointer">Daftar Menu</button>
    <button type="button" role="tab" aria-selected="<?=$tab==='stok'?'true':'false'?>" data-tab="stok" class="min-h-[44px] px-gutter-lg rounded font-label text-label-lg cursor-pointer">Stok</button>
  </div>
  <div id="stock-filters" <?= $tab==='stok'?'':'hidden' ?> class="flex items-center gap-gutter-xs">
    <button type="button" data-stock-filter="all" class="min-h-[44px] px-gutter-md rounded font-label text-label-md cursor-pointer">Semua</button>
    <button type="button" data-stock-filter="low" class="min-h-[44px] px-gutter-md rounded font-label text-label-md cursor-pointer">Menipis</button>
    <button type="button" data-stock-filter="out" class="min-h-[44px] px-gutter-md rounded font-label text-label-md cursor-pointer">Habis</button>
  </div>
</div>

<div id="menu-empty" hidden class="<?=CARD?> p-gutter-xl text-center"><p class="text-body-md text-on-surface-variant">Belum ada menu pada filter ini.</p></div>

<div id="menu-table-wrap" class="hidden md:block <?=CARD?> overflow-hidden">
  <table class="w-full text-left border-collapse">
    <thead class="bg-surface-container-low border-b border-outline-variant">
      <tr>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Nama Menu</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Kategori</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Harga</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant">Stok</th>
        <th scope="col" class="px-gutter-lg py-gutter-md font-label text-label-md text-on-surface-variant text-right">Tindakan</th>
      </tr>
    </thead>
    <tbody id="menu-tbody" class="divide-y divide-outline-variant"></tbody>
  </table>
</div>
<div id="menu-cards" class="md:hidden flex flex-col gap-gutter-sm"></div>

<dialog id="dialog-menu" aria-labelledby="dialog-menu-title" class="w-full max-w-md rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <form id="form-menu" method="post" action="menu.php" class="flex flex-col gap-gutter-md" novalidate>
    <?=csrf()?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="tab" value="menu">
    <input id="menu-id" type="hidden" name="id" value="0">
    <h2 id="dialog-menu-title" class="font-headline text-headline-md text-on-surface">Tambah Menu</h2>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Nama menu</span>
      <input id="field-name" name="nama" type="text" class="<?=INP?>">
    </label>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Kategori</span>
      <select id="field-category" name="kat" class="<?=INP?>">
        <?php foreach($kat as $k) echo '<option value="'.(int)$k['id'].'">'.e($k['nama']).'</option>'; ?>
      </select>
    </label>
    <div class="grid grid-cols-2 gap-gutter-sm">
      <label class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-md">Harga (Rp)</span>
        <input id="field-price" name="harga" type="number" min="0" step="500" class="<?=INP?> tabular-nums">
      </label>
      <label class="flex flex-col gap-gutter-xs">
        <span id="field-stock-label" class="font-label text-label-md">Stok awal</span>
        <input id="field-stock" name="stok" type="number" min="0" class="<?=INP?> tabular-nums">
      </label>
    </div>
    <p id="menu-form-error" hidden class="text-body-md text-error font-label">Mohon lengkapi nama dan harga menu yang valid.</p>
    <footer class="flex justify-end gap-gutter-sm pt-gutter-sm">
      <button type="button" id="btn-menu-cancel" class="<?=BTN2?> px-gutter-lg text-label-lg">Batal</button>
      <button type="submit" class="<?=BTN?>">Simpan</button>
    </footer>
  </form>
</dialog>

<dialog id="dialog-stock" aria-labelledby="dialog-stock-title" class="w-full max-w-sm rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <form id="form-stock" method="post" action="menu.php" class="flex flex-col gap-gutter-md">
    <?=csrf()?>
    <input type="hidden" name="aksi" value="stok">
    <input type="hidden" name="tab" value="stok">
    <input id="stock-id" type="hidden" name="id" value="0">
    <h2 id="dialog-stock-title" class="font-headline text-headline-md text-on-surface">Sesuaikan Stok</h2>
    <p id="stock-item-name" class="text-body-md text-on-surface-variant"></p>
    <label class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-md">Jumlah stok baru</span>
      <input id="field-new-stock" name="stok" type="number" min="0" required class="<?=INP?> text-title-md tabular-nums">
    </label>
    <footer class="flex justify-end gap-gutter-sm">
      <button type="button" id="btn-stock-cancel" class="<?=BTN2?> px-gutter-lg text-label-lg">Batal</button>
      <button type="submit" class="<?=BTN?>">Simpan Stok</button>
    </footer>
  </form>
</dialog>

<dialog id="dialog-delete" role="alertdialog" aria-labelledby="dialog-delete-title" class="w-full max-w-sm rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <form method="post" action="menu.php" class="flex flex-col gap-gutter-lg">
    <?=csrf()?>
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="tab" value="menu">
    <input id="del-id" type="hidden" name="id" value="0">
    <h2 id="dialog-delete-title" class="font-headline text-headline-md text-on-surface">Hapus Menu?</h2>
    <p id="delete-desc" class="text-body-md text-on-surface-variant"></p>
    <footer class="flex justify-end gap-gutter-sm">
      <button type="button" id="btn-del-cancel" class="<?=BTN2?> px-gutter-lg text-label-lg">Batal</button>
      <button type="submit" class="min-h-[44px] px-gutter-lg rounded bg-error text-on-error font-label text-label-lg cursor-pointer">Hapus</button>
    </footer>
  </form>
</dialog>

<dialog id="dialog-cat" aria-labelledby="dialog-cat-title" class="w-full max-w-sm rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <div class="flex flex-col gap-gutter-md">
    <h2 id="dialog-cat-title" class="font-headline text-headline-md text-on-surface">Kelola Kategori</h2>
    <ul id="cat-list" class="flex flex-col gap-gutter-xs">
      <?php if(!$kat): ?><li class="px-gutter-md py-gutter-xs text-body-md text-on-surface-variant">Belum ada kategori.</li><?php endif; ?>
      <?php foreach($kat as $k): ?><li class="flex items-center justify-between px-gutter-md py-gutter-xs rounded bg-surface-container-low text-body-md text-on-surface"><span><?=e($k['nama'])?></span></li><?php endforeach; ?>
    </ul>
    <form id="form-cat" method="post" action="menu.php" class="flex gap-gutter-xs">
      <?=csrf()?>
      <input type="hidden" name="aksi" value="kategori">
      <input type="hidden" name="tab" value="menu">
      <input id="field-new-cat" name="nama" type="text" placeholder="Kategori baru..." required class="<?=INP?> flex-1">
      <button type="submit" class="<?=BTN?>">Tambah</button>
    </form>
    <footer class="flex justify-end"><button type="button" id="btn-cat-close" class="<?=BTN2?> px-gutter-lg text-label-lg">Tutup</button></footer>
  </div>
</dialog>

<script>
(function(){
  var MENU = <?=j($menuJs)?>;
  var KATEGORI = <?=j($katJs)?>;
  var STOK_MIN = <?=STOK_MENIPIS?>;
  var currentTab = <?=j($tab)?>, stockFilter = 'all';
  var editingId = null, stockTargetId = null, deleteTargetId = null;
  function esc(v){ return String(v).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function rp(n){ return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
  function findMenu(id){ return MENU.find(function(m){ return String(m.id) === String(id); }); }

  function applyFilterClasses(){
    document.querySelectorAll('[data-stock-filter]').forEach(function(b){
      var on = b.getAttribute('data-stock-filter') === stockFilter;
      b.className = on
        ? 'min-h-[44px] px-gutter-md rounded bg-primary-container text-on-primary-container font-label text-label-md cursor-pointer'
        : 'min-h-[44px] px-gutter-md rounded bg-surface-container border border-outline-variant text-on-surface font-label text-label-md cursor-pointer';
    });
  }
  function switchTab(tab){
    currentTab = tab;
    document.querySelectorAll('[data-tab]').forEach(function(b){
      var on = b.getAttribute('data-tab') === tab;
      b.setAttribute('aria-selected', on ? 'true' : 'false');
      b.className = on
        ? 'min-h-[44px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg cursor-pointer'
        : 'min-h-[44px] px-gutter-lg rounded bg-surface-container border border-outline-variant text-on-surface font-label text-label-lg cursor-pointer';
    });
    document.getElementById('stock-filters').hidden = tab !== 'stok';
    render();
  }
  function render(){
    var items = MENU.filter(function(m){
      if (currentTab !== 'stok') return true;
      if (stockFilter === 'low') return m.stok > 0 && m.stok <= STOK_MIN;
      if (stockFilter === 'out') return m.stok <= 0;
      return true;
    });
    var tbody = document.getElementById('menu-tbody'), cards = document.getElementById('menu-cards');
    var empty = document.getElementById('menu-empty'), wrap = document.getElementById('menu-table-wrap');
    tbody.innerHTML = ''; cards.innerHTML = '';
    var any = items.length > 0;
    empty.hidden = any; wrap.classList.toggle('md:hidden', !any); cards.hidden = !any;
    if (!any) return;
    items.forEach(function(m){
      var stockLabel = m.stok <= 0
        ? '<span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-error-container text-on-error-container">Habis (' + m.stok + ')</span>'
        : (m.stok <= STOK_MIN
            ? '<span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-warning-container text-on-warning-container">Stok menipis (' + m.stok + ')</span>'
            : '<span class="text-body-md tabular-nums">' + m.stok + '</span>');
      var actions = currentTab === 'stok'
        ? '<button type="button" data-adj="' + m.id + '" class="min-h-[44px] px-gutter-md rounded bg-primary text-on-primary font-label text-label-md cursor-pointer">Sesuaikan Stok</button>'
        : '<div class="inline-flex gap-gutter-xs"><button type="button" data-edit="' + m.id + '" class="min-h-[44px] px-gutter-md rounded border border-outline-variant bg-surface-container font-label text-label-md cursor-pointer">Ubah</button><button type="button" data-del="' + m.id + '" class="min-h-[44px] px-gutter-md rounded border border-error text-error bg-surface-container font-label text-label-md cursor-pointer">Hapus</button></div>';
      var tr = document.createElement('tr');
      tr.innerHTML = '<td class="px-gutter-lg py-gutter-md font-title text-title-md text-on-surface">' + esc(m.nama) + '</td>' +
        '<td class="px-gutter-lg py-gutter-md text-body-md text-on-surface-variant">' + esc(m.kategori) + '</td>' +
        '<td class="px-gutter-lg py-gutter-md text-right font-label text-label-lg tabular-nums">' + rp(m.harga) + '</td>' +
        '<td class="px-gutter-lg py-gutter-md">' + stockLabel + '</td>' +
        '<td class="px-gutter-lg py-gutter-md text-right">' + actions + '</td>';
      tbody.appendChild(tr);
      var card = document.createElement('article');
      card.className = 'bg-surface-container border border-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-sm';
      card.innerHTML = '<div class="flex items-start justify-between gap-gutter-sm"><div><h3 class="font-title text-title-md text-on-surface">' + esc(m.nama) + '</h3><p class="text-body-md text-on-surface-variant">' + esc(m.kategori) + '</p></div><span class="font-headline text-headline-md text-on-surface tabular-nums">' + rp(m.harga) + '</span></div>' +
        '<div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs border-t border-outline-variant">' + stockLabel + actions + '</div>';
      cards.appendChild(card);
    });
    document.querySelectorAll('[data-edit]').forEach(function(b){ b.addEventListener('click', function(){ openMenuModal(b.getAttribute('data-edit')); }); });
    document.querySelectorAll('[data-del]').forEach(function(b){ b.addEventListener('click', function(){ openDeleteModal(b.getAttribute('data-del')); }); });
    document.querySelectorAll('[data-adj]').forEach(function(b){ b.addEventListener('click', function(){ openStockModal(b.getAttribute('data-adj')); }); });
  }

  function openMenuModal(id){
    editingId = id || null;
    var nama = document.getElementById('field-name'), kat = document.getElementById('field-category'),
        harga = document.getElementById('field-price'), stok = document.getElementById('field-stock');
    document.getElementById('menu-form-error').hidden = true;
    if (editingId) {
      var m = findMenu(editingId);
      document.getElementById('dialog-menu-title').textContent = 'Ubah Menu';
      document.getElementById('menu-id').value = m.id;
      nama.value = m.nama; kat.value = String(m.id_kategori); harga.value = m.harga; stok.value = m.stok;
      document.getElementById('field-stock-label').textContent = 'Stok';
    } else {
      document.getElementById('dialog-menu-title').textContent = 'Tambah Menu';
      document.getElementById('menu-id').value = '0';
      nama.value = ''; harga.value = ''; stok.value = 10;
      if (kat.options.length) kat.selectedIndex = 0;
      document.getElementById('field-stock-label').textContent = 'Stok awal';
    }
    document.getElementById('dialog-menu').showModal();
  }
  function openStockModal(id){
    var m = findMenu(id); if (!m) return;
    stockTargetId = m.id;
    document.getElementById('stock-item-name').textContent = m.nama + ' (Stok saat ini: ' + m.stok + ')';
    document.getElementById('stock-id').value = m.id;
    document.getElementById('field-new-stock').value = m.stok;
    document.getElementById('dialog-stock').showModal();
  }
  function openDeleteModal(id){
    var m = findMenu(id); if (!m) return;
    deleteTargetId = m.id;
    document.getElementById('delete-desc').textContent = 'Menu "' + m.nama + '" akan dihapus dari daftar.';
    document.getElementById('del-id').value = m.id;
    document.getElementById('dialog-delete').showModal();
  }

  document.getElementById('btn-add-menu').addEventListener('click', function(){ openMenuModal(null); });
  document.getElementById('btn-manage-cat').addEventListener('click', function(){ document.getElementById('dialog-cat').showModal(); });
  document.getElementById('btn-cat-close').addEventListener('click', function(){ document.getElementById('dialog-cat').close(); });
  document.getElementById('btn-menu-cancel').addEventListener('click', function(){ document.getElementById('dialog-menu').close(); });
  document.getElementById('btn-stock-cancel').addEventListener('click', function(){ document.getElementById('dialog-stock').close(); });
  document.getElementById('btn-del-cancel').addEventListener('click', function(){ document.getElementById('dialog-delete').close(); });
  document.getElementById('form-menu').addEventListener('submit', function(e){
    var name = document.getElementById('field-name').value.trim(), price = Number(document.getElementById('field-price').value);
    if (!name || !(price > 0)) { e.preventDefault(); document.getElementById('menu-form-error').hidden = false; }
  });
  document.querySelectorAll('[data-tab]').forEach(function(b){ b.addEventListener('click', function(){ switchTab(b.getAttribute('data-tab')); }); });
  document.querySelectorAll('[data-stock-filter]').forEach(function(b){
    b.addEventListener('click', function(){ stockFilter = b.getAttribute('data-stock-filter'); applyFilterClasses(); render(); });
  });

  applyFilterClasses();
  switchTab(currentTab);
  try {
    var adj = new URLSearchParams(location.search).get('sesuaikan');
    if (adj && findMenu(adj)) {
      stockFilter = 'all'; applyFilterClasses(); switchTab('stok'); openStockModal(adj);
      var url = new URL(location.href); url.searchParams.delete('sesuaikan'); history.replaceState(null, '', url);
    }
  } catch(e) {}
})();
</script>
<?php bawah();
