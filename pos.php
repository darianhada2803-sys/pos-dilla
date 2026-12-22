<?php require 'config.php'; $u=wajib();
$kats=array_column(q('SELECT DISTINCT k.nama FROM kategori k JOIN menu m ON m.id_kategori=k.id AND m.aktif=1 ORDER BY k.nama')->fetchAll(),'nama');
$menuJs=[];
foreach(q('SELECT m.id,m.nama,m.harga,m.stok,k.nama kategori FROM menu m JOIN kategori k ON k.id=m.id_kategori WHERE m.aktif=1 ORDER BY k.nama,m.nama')->fetchAll() as $m){
  $menuJs[]=['id'=>(int)$m['id'],'nama'=>$m['nama'],'kategori'=>$m['kategori'],'harga'=>(int)$m['harga'],'stok'=>(int)$m['stok']];
}
atas('Transaksi Baru',$u,'pos.php'); ?>
<?=tampil_flash()?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_420px] gap-gutter-xl items-start pb-24 lg:pb-0">
  <section aria-labelledby="heading-menu" class="flex flex-col gap-gutter-lg min-w-0">
    <div>
      <h1 id="heading-menu" class="font-headline text-headline-lg text-on-surface">Transaksi Baru</h1>
      <p class="text-body-md text-on-surface-variant">Ketuk menu untuk menambahkan satu item ke pesanan.</p>
    </div>
    <div class="flex flex-col gap-gutter-md">
      <label class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-md text-on-surface">Cari menu</span>
        <div class="relative flex items-center">
          <?=ikon('search','text-[20px] text-on-surface-variant absolute left-3 pointer-events-none')?>
          <input id="search-menu" type="search" placeholder="Ketik nama menu..." class="<?=INP?> pl-10">
        </div>
      </label>
      <div id="category-filters" class="flex flex-wrap items-center gap-gutter-sm" role="tablist" aria-label="Filter kategori menu"></div>
    </div>
    <div id="menu-empty" hidden class="<?=CARD?> p-gutter-xl text-center"><p class="text-body-md text-on-surface-variant">Tidak ada menu yang cocok dengan pencarian Anda.</p></div>
    <div id="menu-list" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-sm"></div>
  </section>

  <aside aria-labelledby="heading-order-desktop" class="hidden lg:flex flex-col <?=CARD?> p-gutter-xl sticky top-[88px]">
    <div class="flex items-center justify-between gap-gutter-sm pb-gutter-md border-b border-outline-variant">
      <h2 id="heading-order-desktop" class="font-headline text-headline-md text-on-surface">Pesanan</h2>
      <span data-count class="font-label text-label-md text-on-surface-variant tabular-nums">0 item</span>
    </div>
    <div id="order-body-desktop" class="flex flex-col pt-gutter-md"></div>
  </aside>
</div>

<div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-surface-container border-t border-outline-variant px-gutter-lg py-gutter-md">
  <button type="button" id="btn-open-order-mobile" class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary flex items-center justify-between gap-gutter-md font-label text-label-lg transition duration-state-change">
    <span data-bar-summary class="tabular-nums">Lihat Pesanan (0 item)</span>
    <span data-bar-total class="font-headline text-headline-md tabular-nums">Rp0</span>
  </button>
</div>

<dialog id="dialog-order-mobile" aria-labelledby="heading-order-mobile" class="w-full max-w-md rounded-md bg-surface-container border border-outline-variant p-gutter-lg text-on-surface m-auto max-h-[85vh] overflow-y-auto">
  <div class="flex items-center justify-between gap-gutter-sm pb-gutter-md border-b border-outline-variant">
    <h2 id="heading-order-mobile" class="font-headline text-headline-md text-on-surface">Pesanan</h2>
    <button type="button" id="btn-close-order-mobile" aria-label="Tutup panel pesanan" class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded border border-outline-variant bg-surface-container text-on-surface"><?=ikon('close')?></button>
  </div>
  <div id="order-body-mobile" class="flex flex-col pt-gutter-md"></div>
</dialog>

<dialog id="dialog-cancel-order" role="alertdialog" aria-labelledby="cancel-dialog-title" aria-describedby="cancel-dialog-desc" class="w-full max-w-md rounded-md bg-surface-container border border-outline-variant p-gutter-xl text-on-surface m-auto">
  <div class="flex flex-col gap-gutter-lg">
    <h2 id="cancel-dialog-title" class="font-headline text-headline-md text-on-surface">Batalkan Pesanan?</h2>
    <p id="cancel-dialog-desc" class="text-body-md text-on-surface-variant">Semua item di keranjang saat ini akan dihapus dan transaksi tidak disimpan.</p>
    <footer class="flex items-center justify-end gap-gutter-sm">
      <button type="button" id="btn-cancel-abort" class="<?=BTN2?> px-gutter-lg text-label-lg">Kembali</button>
      <button type="button" id="btn-cancel-confirm" class="min-h-[44px] px-gutter-lg rounded bg-error text-on-error font-label text-label-lg cursor-pointer">Ya, Batalkan</button>
    </footer>
  </div>
</dialog>

<form id="f-lanjut" method="post" action="pembayaran.php" hidden><?=csrf()?><input type="hidden" name="diskon" value="0"><div id="f-items"></div></form>

<script>
(function(){
  var MENU = <?=j($menuJs)?>;
  var KATEGORI = <?=j($kats)?>;
  var PAJAK = <?=PAJAK?>;
  var STOK_MIN = <?=STOK_MENIPIS?>;
  var menuById = {};
  MENU.forEach(function(m){ menuById[String(m.id)] = m; });
  var state = { cart:{}, diskon:0 };
  try {
    var s = JSON.parse(sessionStorage.getItem('dd_cart') || 'null');
    if (s && s.cart) {
      Object.keys(s.cart).forEach(function(id){
        var m = menuById[id], q = Math.min(Math.floor(Number(s.cart[id]) || 0), m ? m.stok : 0);
        if (m && q > 0) state.cart[id] = q;
      });
      state.diskon = Math.max(0, Math.floor(Number(s.diskon) || 0));
    }
  } catch(e) {}
  var activeCategory = 'Semua', searchQuery = '';

  function esc(v){ return String(v).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function rp(n){ return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
  function simpan(){
    try {
      if (Object.keys(state.cart).length === 0 && !state.diskon) sessionStorage.removeItem('dd_cart');
      else sessionStorage.setItem('dd_cart', JSON.stringify(state));
    } catch(e) {}
  }

  function renderCategories(){
    var c = document.getElementById('category-filters');
    c.innerHTML = '';
    ['Semua'].concat(KATEGORI).forEach(function(cat){
      var on = cat === activeCategory;
      var b = document.createElement('button');
      b.type = 'button'; b.setAttribute('role','tab'); b.setAttribute('aria-selected', on ? 'true' : 'false');
      b.className = on
        ? 'min-h-[44px] px-gutter-md rounded bg-primary text-on-primary font-label text-label-lg transition duration-state-change cursor-pointer'
        : 'min-h-[44px] px-gutter-md rounded bg-surface-container border border-outline-variant text-on-surface hover:bg-surface-container-low font-label text-label-lg transition duration-state-change cursor-pointer';
      b.textContent = cat;
      b.addEventListener('click', function(){ activeCategory = cat; renderCategories(); renderMenu(); });
      c.appendChild(b);
    });
  }

  function renderMenu(){
    var list = document.getElementById('menu-list'), empty = document.getElementById('menu-empty');
    empty.hidden = true; list.innerHTML = '';
    var q = searchQuery.trim().toLowerCase();
    var filtered = MENU.filter(function(m){
      return (activeCategory === 'Semua' || m.kategori === activeCategory) && m.nama.toLowerCase().indexOf(q) !== -1;
    });
    if (filtered.length === 0) { empty.hidden = false; return; }
    filtered.forEach(function(m){
      var rem = m.stok - (state.cart[String(m.id)] || 0);
      var out = rem <= 0;
      var badge = out
        ? '<span class="font-label text-label-md inline-block w-fit px-gutter-sm py-0.5 rounded-sm bg-error-container text-on-error-container">Habis</span>'
        : (rem <= STOK_MIN
            ? '<span class="font-label text-label-md inline-block w-fit px-gutter-sm py-0.5 rounded-sm bg-warning-container text-on-warning-container">Stok menipis: ' + rem + '</span>'
            : '<span class="font-label text-label-md text-on-surface-variant">Stok: ' + rem + '</span>');
      var b = document.createElement('button');
      b.type = 'button'; b.disabled = out;
      b.className = out
        ? 'text-left bg-surface-container-low border border-outline-variant rounded p-gutter-md min-h-[76px] flex items-center justify-between gap-gutter-md opacity-70 cursor-not-allowed'
        : 'text-left bg-surface-container border border-outline-variant rounded p-gutter-md min-h-[76px] flex items-center justify-between gap-gutter-md hover:border-primary active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2 transition duration-state-change cursor-pointer';
      b.innerHTML = '<div class="flex flex-col gap-gutter-xs min-w-0"><span class="font-title text-title-md text-on-surface break-words">' + esc(m.nama) + '</span>' + badge + '</div><span class="font-headline text-headline-md text-on-surface tabular-nums shrink-0">' + rp(m.harga) + '</span>';
      if (!out) b.addEventListener('click', function(){ addToCart(String(m.id)); });
      list.appendChild(b);
    });
  }

  function addToCart(id){
    var m = menuById[id]; if (!m) return;
    var cur = state.cart[id] || 0;
    if (cur >= m.stok) return;
    state.cart[id] = cur + 1; simpan(); renderMenu(); renderOrders();
  }
  function updateQty(id, delta){
    var m = menuById[id], cur = state.cart[id] || 0, n = cur + delta;
    if (n <= 0) delete state.cart[id];
    else if (!m || n > m.stok) return;
    else state.cart[id] = n;
    simpan(); renderMenu(); renderOrders();
  }
  function removeItem(id){ delete state.cart[id]; simpan(); renderMenu(); renderOrders(); }

  function buildOrderHTML(){
    var ids = Object.keys(state.cart);
    if (ids.length === 0) {
      return '<div class="py-section text-center flex flex-col items-center gap-gutter-sm">' +
        '<span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">receipt_long</span>' +
        '<p class="text-body-md text-on-surface-variant">Pilih menu untuk memulai pesanan</p></div>';
    }
    var itemsHtml = '<ul class="flex flex-col gap-gutter-sm max-h-[340px] overflow-y-auto pr-1">';
    ids.forEach(function(id){
      var m = menuById[id]; if (!m) return;
      var qty = state.cart[id], line = m.harga * qty;
      itemsHtml += '<li class="flex items-start justify-between gap-gutter-sm py-gutter-xs border-b border-outline-variant last:border-b-0">' +
        '<div class="flex flex-col gap-gutter-xs min-w-0 flex-1"><span class="font-title text-title-md text-on-surface break-words">' + esc(m.nama) + '</span>' +
        '<span class="text-body-md text-on-surface-variant tabular-nums">' + rp(m.harga) + '</span></div>' +
        '<div class="flex flex-col items-end gap-gutter-xs shrink-0"><span class="font-label text-label-lg text-on-surface tabular-nums">' + rp(line) + '</span>' +
        '<div class="flex items-center gap-gutter-xs">' +
        '<button type="button" data-qty-minus="' + id + '" aria-label="Kurangi jumlah ' + esc(m.nama) + '" class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded border border-outline-variant bg-surface-container hover:bg-surface-container-low text-on-surface font-label text-label-lg cursor-pointer">−</button>' +
        '<span class="min-w-[24px] text-center font-label text-label-lg tabular-nums">' + qty + '</span>' +
        '<button type="button" data-qty-plus="' + id + '" aria-label="Tambah jumlah ' + esc(m.nama) + '" class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded border border-outline-variant bg-surface-container hover:bg-surface-container-low text-on-surface font-label text-label-lg cursor-pointer">+</button>' +
        '<button type="button" data-qty-del="' + id + '" aria-label="Hapus ' + esc(m.nama) + '" class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded border border-outline-variant bg-surface-container hover:bg-error-container text-error cursor-pointer"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span></button>' +
        '</div></div></li>';
    });
    itemsHtml += '</ul>';
    return itemsHtml +
      '<div class="mt-gutter-lg pt-gutter-lg border-t-2 border-dashed border-outline-variant flex flex-col gap-gutter-sm">' +
        '<div class="flex justify-between text-body-md text-on-surface-variant"><span>Subtotal</span><span data-sub class="tabular-nums">Rp0</span></div>' +
        '<label class="flex items-center justify-between gap-gutter-sm text-body-md text-on-surface-variant"><span>Diskon (Rp)</span><input type="number" min="0" step="500" data-diskon value="' + (state.diskon || 0) + '" class="w-28 min-h-[44px] px-gutter-sm py-1 text-right rounded border border-outline-variant bg-surface-container text-body-md text-on-surface tabular-nums"></label>' +
        '<div class="flex justify-between text-body-md text-on-surface-variant"><span>Pajak (' + PAJAK + '%)</span><span data-pj class="tabular-nums">Rp0</span></div>' +
        '<div class="flex items-baseline justify-between pt-gutter-sm mt-gutter-xs border-t border-outline-variant"><span class="font-title text-title-lg text-on-surface">Total</span><span data-tot class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface tabular-nums">Rp0</span></div>' +
      '</div>' +
      '<div class="mt-gutter-xl flex flex-col gap-gutter-sm">' +
        '<button type="button" data-lanjut class="w-full min-h-[48px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg inline-flex items-center justify-center hover:opacity-90 transition duration-state-change cursor-pointer">Lanjut ke Pembayaran</button>' +
        '<button type="button" data-open-cancel class="w-full min-h-[44px] px-gutter-lg rounded border border-outline-variant bg-surface-container text-error hover:bg-error-container font-label text-label-lg transition duration-state-change cursor-pointer">Batalkan Pesanan</button>' +
      '</div>';
  }

  function hitung(){
    var sub = 0, count = 0;
    Object.keys(state.cart).forEach(function(id){ var m = menuById[id]; if (!m) return; sub += m.harga * state.cart[id]; count += state.cart[id]; });
    var d = Math.min(sub, Math.max(0, state.diskon || 0));
    var pj = Math.round((sub - d) * PAJAK / 100), tot = sub - d + pj;
    document.querySelectorAll('[data-sub]').forEach(function(el){ el.textContent = rp(sub); });
    document.querySelectorAll('[data-pj]').forEach(function(el){ el.textContent = rp(pj); });
    document.querySelectorAll('[data-tot]').forEach(function(el){ el.textContent = rp(tot); });
    document.querySelectorAll('[data-count]').forEach(function(el){ el.textContent = count + ' item'; });
    document.querySelectorAll('[data-bar-summary]').forEach(function(el){ el.textContent = 'Lihat Pesanan (' + count + ' item)'; });
    document.querySelectorAll('[data-bar-total]').forEach(function(el){ el.textContent = rp(tot); });
    document.querySelectorAll('[data-diskon]').forEach(function(el){ if (document.activeElement !== el) el.value = state.diskon || 0; });
  }

  function lanjutBayar(){
    var count = 0; Object.keys(state.cart).forEach(function(id){ count += state.cart[id]; });
    if (!count) return;
    simpan();
    var f = document.getElementById('f-lanjut'), box = document.getElementById('f-items');
    box.innerHTML = '';
    Object.keys(state.cart).forEach(function(id){
      var i = document.createElement('input'); i.type = 'hidden'; i.name = 'qty[' + id + ']'; i.value = state.cart[id]; box.appendChild(i);
    });
    f.diskon.value = Math.max(0, Math.floor(state.diskon || 0));
    f.submit();
  }

  function bindOrderEvents(c){
    c.querySelectorAll('[data-qty-minus]').forEach(function(b){ b.addEventListener('click', function(){ updateQty(b.getAttribute('data-qty-minus'), -1); }); });
    c.querySelectorAll('[data-qty-plus]').forEach(function(b){ b.addEventListener('click', function(){ updateQty(b.getAttribute('data-qty-plus'), 1); }); });
    c.querySelectorAll('[data-qty-del]').forEach(function(b){ b.addEventListener('click', function(){ removeItem(b.getAttribute('data-qty-del')); }); });
    c.querySelectorAll('[data-lanjut]').forEach(function(b){ b.addEventListener('click', lanjutBayar); });
    c.querySelectorAll('[data-open-cancel]').forEach(function(b){ b.addEventListener('click', function(){ document.getElementById('dialog-cancel-order').showModal(); }); });
    c.querySelectorAll('[data-diskon]').forEach(function(inp){
      inp.addEventListener('input', function(){
        state.diskon = Math.max(0, Math.floor(Number(inp.value) || 0));
        simpan();
        document.querySelectorAll('[data-diskon]').forEach(function(o){ if (o !== inp) o.value = state.diskon; });
        hitung();
      });
    });
  }

  function renderOrders(){
    var html = buildOrderHTML();
    var d = document.getElementById('order-body-desktop'), m = document.getElementById('order-body-mobile');
    d.innerHTML = html; m.innerHTML = html;
    bindOrderEvents(d); bindOrderEvents(m);
    hitung();
  }

  document.getElementById('search-menu').addEventListener('input', function(e){ searchQuery = e.target.value; renderMenu(); });
  document.getElementById('btn-open-order-mobile').addEventListener('click', function(){ document.getElementById('dialog-order-mobile').showModal(); });
  document.getElementById('btn-close-order-mobile').addEventListener('click', function(){ document.getElementById('dialog-order-mobile').close(); });
  document.getElementById('btn-cancel-abort').addEventListener('click', function(){ document.getElementById('dialog-cancel-order').close(); });
  document.getElementById('btn-cancel-confirm').addEventListener('click', function(){
    state.cart = {}; state.diskon = 0; simpan(); renderMenu(); renderOrders();
    document.getElementById('dialog-cancel-order').close();
    var md = document.getElementById('dialog-order-mobile'); if (md.open) md.close();
  });

  renderCategories();
  renderMenu();
  renderOrders();
})();
</script>
<?php bawah();
