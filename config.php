<?php
date_default_timezone_set('Asia/Jakarta');
const PAJAK = 0;          // persen
const STOK_MENIPIS = 5;
const REKENING_TUJUAN = 'Bank BCA · 1234 5678 90 a.n. Dilla Dish'; // ganti sesuai rekening toko
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax']);
$db = new PDO('mysql:host=localhost;port=3307;dbname=pos_dilla;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function q($sql,$p=[]){global $db;$s=$db->prepare($sql);$s->execute($p);return $s;}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function rp($n){return 'Rp'.number_format((int)$n,0,',','.');}
function pergi($u){header("Location: $u");exit;}
function j($v){return json_encode($v, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE);}
function flash($teks,$tipe='error'){ $_SESSION['flash'][]=['tipe'=>$tipe,'teks'=>$teks]; }
function tampil_flash(){
  if(empty($_SESSION['flash'])) return '';
  $h='';
  foreach($_SESSION['flash'] as $f){
    $cls = $f['tipe']==='ok' ? 'bg-primary-container text-on-primary-container' : 'bg-error-container text-on-error-container';
    $ic = $f['tipe']==='ok' ? 'check_circle' : 'error';
    $h.='<p role="alert" class="flex items-center gap-gutter-sm rounded p-gutter-md font-label text-body-md '.$cls.'"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">'.$ic.'</span><span>'.e($f['teks']).'</span></p>';
  }
  unset($_SESSION['flash']);
  return $h;
}
$BULAN=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$BULAN_PANJANG=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
function tanggal_id($dt){ global $BULAN; $ts=is_numeric($dt)?(int)$dt:strtotime($dt); return date('j',$ts).' '.$BULAN[(int)date('n',$ts)-1].' '.date('Y',$ts); }
function tanggal_waktu($dt){ return tanggal_id($dt).', '.date('H:i',strtotime($dt)); }
function nomor_transaksi($id,$tanggal){ return 'DD-'.date('Ymd',strtotime($tanggal)).'-'.str_pad((string)$id,3,'0',STR_PAD_LEFT); }
function label_metode($m){ return ['tunai'=>'Tunai','qris'=>'QRIS','transfer'=>'Transfer'][$m] ?? ucfirst((string)$m); }
function label_status($s){ return $s==='lunas' ? 'Berhasil' : ucfirst((string)$s); }
function label_peran($p){ return $p==='admin' ? 'Admin' : 'Kasir'; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
function csrf(){return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';}
if(($_SERVER['REQUEST_METHOD']??'')==='POST' && !hash_equals($_SESSION['csrf'],$_POST['csrf']??'')){http_response_code(403);exit('Sesi kedaluwarsa, muat ulang halaman.');}
function wajib($peran=null){
  $u=q('SELECT * FROM pengguna WHERE id=? AND aktif=1',[$_SESSION['uid']??0])->fetch();
  if(!$u) pergi('index.php');
  if($peran && $u['peran']!==$peran){http_response_code(403);exit('Akses ditolak.');}
  return $u;
}
$__shell='app';
function ikon($n,$kelas='text-[20px]'){ return '<span class="material-symbols-outlined '.$kelas.'" aria-hidden="true">'.$n.'</span>'; }
const INP='min-h-[44px] px-gutter-md rounded bg-surface-container border border-outline-variant text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary w-full';
const BTN='min-h-[44px] px-gutter-lg rounded bg-primary text-on-primary font-label text-label-lg hover:opacity-90 cursor-pointer transition duration-state-change inline-flex items-center justify-center gap-gutter-xs';
const BTN2='min-h-[44px] px-gutter-md rounded border border-outline-variant bg-surface-container text-on-surface hover:bg-surface-container-low font-label text-label-md cursor-pointer transition duration-state-change inline-flex items-center justify-center gap-gutter-xs';
const CARD='bg-surface-container border border-outline-variant rounded-md';

function atas($judul,$u=null,$aktif=''){
  global $__shell;
  $judul=e($judul);
  $__shell = $u===null ? 'auth' : 'app';
  ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$judul?> — Dilla Dish POS</title>
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: {
    'surface':'#F6F1E7','surface-container':'#FFFCF5','surface-container-low':'#F5F0E6','surface-container-high':'#E7E2D8',
    'on-surface':'#252820','on-surface-variant':'#494740',
    'primary':'#31543A','on-primary':'#FFFFFF','primary-container':'#D7E7D6','on-primary-container':'#143720',
    'outline':'#7A776F','outline-variant':'#CAC6BD',
    'error':'#9E2A2B','on-error':'#FFFFFF','error-container':'#FFDAD7','on-error-container':'#410004',
    'warning':'#9B4500','on-warning':'#FFFFFF','warning-container':'#FFDBCA','on-warning-container':'#331200'
  },
  borderRadius: {'sm':'4px',DEFAULT:'8px',md:'12px',lg:'16px',full:'9999px'},
  spacing: {'gutter-xs':'4px','gutter-sm':'8px','gutter-md':'12px','gutter-lg':'16px','gutter-xl':'24px','section':'32px','page-margin':'24px'},
  fontFamily: {display:['"Barlow Semi Condensed"','sans-serif'],headline:['"Barlow Semi Condensed"','sans-serif'],title:['"Instrument Sans"','sans-serif'],body:['"Instrument Sans"','sans-serif'],label:['"Instrument Sans"','sans-serif']},
  fontSize: {
    'display-lg':['40px',{lineHeight:'44px',letterSpacing:'-0.5px',fontWeight:'700'}],
    'display-lg-mobile':['32px',{lineHeight:'36px',letterSpacing:'-0.25px',fontWeight:'700'}],
    'headline-lg':['28px',{lineHeight:'34px',letterSpacing:'-0.25px',fontWeight:'700'}],
    'headline-md':['22px',{lineHeight:'28px',letterSpacing:'0px',fontWeight:'600'}],
    'title-lg':['18px',{lineHeight:'24px',letterSpacing:'0px',fontWeight:'600'}],
    'title-md':['16px',{lineHeight:'22px',letterSpacing:'0px',fontWeight:'600'}],
    'body-lg':['16px',{lineHeight:'24px',letterSpacing:'0px',fontWeight:'400'}],
    'body-md':['14px',{lineHeight:'20px',letterSpacing:'0px',fontWeight:'400'}],
    'label-lg':['14px',{lineHeight:'20px',letterSpacing:'0.1px',fontWeight:'600'}],
    'label-md':['12px',{lineHeight:'16px',letterSpacing:'0.2px',fontWeight:'600'}],
    'label-sm':['12px',{lineHeight:'14px',letterSpacing:'0.3px',fontWeight:'600'}]
  },
  transitionDuration: {'state-change':'100ms','surface-enter':'150ms'},
  transitionTimingFunction: {'state-change':'ease-out','surface-enter':'cubic-bezier(0.2, 0, 0, 1)'}
}}};
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL@20..48,100..700,0..1&display=swap" rel="stylesheet">
<style>
.material-symbols-outlined{display:inline-block;width:1em;height:1em;line-height:1 !important;box-sizing:content-box;overflow:hidden;white-space:nowrap;direction:ltr;vertical-align:middle}
[hidden]{display:none !important}
dialog::backdrop{background-color:rgba(37,40,32,.45)}
@media print{body{background:#fff !important}}
</style>
</head>
<?php
  if($u===null){
    echo '<body class="bg-surface text-on-surface font-body min-h-screen flex items-center justify-center p-gutter-lg">';
    return;
  }
  if($aktif==='bayar'){
    echo '<body class="bg-surface text-on-surface font-body min-h-screen flex flex-col">';
    ?>
<header class="bg-surface-container border-b border-outline-variant sticky top-0 z-30 print:hidden">
  <div class="max-w-[1440px] mx-auto px-gutter-lg lg:px-page-margin min-h-[64px] grid grid-cols-[1fr_auto_1fr] items-center gap-gutter-sm">
    <a href="pos.php" class="min-h-[44px] inline-flex items-center gap-gutter-xs text-on-surface hover:text-primary font-label text-label-md sm:text-label-lg justify-self-start"><?=ikon('arrow_back')?><span>Kembali ke Pesanan</span></a>
    <span class="font-display text-headline-lg text-on-surface">Dilla Dish</span>
    <span class="hidden sm:block" aria-hidden="true"></span>
  </div>
</header>
<main class="flex-1 max-w-2xl w-full mx-auto px-gutter-lg py-gutter-xl flex flex-col gap-gutter-lg">
<?php
    return;
  }
  if($aktif==='struk'){
    echo '<body class="bg-surface text-on-surface font-body min-h-screen flex flex-col">';
    ?>
<header class="bg-surface-container border-b border-outline-variant print:hidden">
  <div class="max-w-[1440px] mx-auto px-gutter-lg lg:px-page-margin min-h-[64px] flex items-center justify-between gap-gutter-md">
    <a href="pos.php" class="font-display text-headline-lg text-on-surface">Dilla Dish</a>
    <a href="riwayat.php" class="<?=BTN2?>">Riwayat Transaksi</a>
  </div>
</header>
<main class="flex-1 max-w-md w-full mx-auto px-gutter-lg py-gutter-xl flex flex-col gap-gutter-lg print:p-0">
<?php
    return;
  }
  $admin = $u['peran']==='admin';
  $links = [['pos.php','Transaksi Baru'],['riwayat.php','Riwayat Transaksi']];
  if($admin) $links = array_merge($links,[['dasbor.php','Dasbor'],['menu.php','Menu & Stok'],['laporan.php','Laporan'],['users.php','Pengguna']]);
  $nav = function($href,$label,$mobile=false) use ($aktif){
    $on = $aktif===$href;
    $cur = $on ? ' aria-current="page"' : '';
    if($mobile){
      $c = $on ? 'bg-primary-container text-on-primary-container' : 'text-on-surface hover:bg-surface-container-low';
      return '<a href="'.$href.'" class="min-h-[44px] px-gutter-md flex items-center rounded font-label text-label-lg '.$c.'"'.$cur.'>'.e($label).'</a>';
    }
    $c = $on ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition duration-state-change';
    return '<a href="'.$href.'" class="min-h-[44px] px-gutter-md inline-flex items-center rounded font-label text-label-lg '.$c.'"'.$cur.'>'.e($label).'</a>';
  };
  echo '<body class="bg-surface text-on-surface font-body min-h-screen flex flex-col">';
  ?>
<header class="bg-surface-container border-b border-outline-variant sticky top-0 z-30">
  <div class="max-w-[1440px] mx-auto px-gutter-lg lg:px-page-margin min-h-[64px] flex items-center justify-between gap-gutter-md">
    <div class="flex items-center gap-gutter-md">
      <a href="pos.php" class="font-display text-headline-lg text-on-surface tracking-tight">Dilla Dish</a>
    </div>
    <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-gutter-xs">
      <?php foreach($links as [$h,$t]) echo $nav($h,$t); ?>
    </nav>
    <div class="flex items-center gap-gutter-sm">
      <div class="hidden sm:flex items-center gap-gutter-sm text-right">
        <span class="font-label text-label-md text-on-surface"><?=e($u['nama'])?></span>
        <span class="font-label text-label-sm px-gutter-sm py-0.5 rounded-sm bg-surface-container-high text-on-surface-variant"><?=e(label_peran($u['peran']))?></span>
      </div>
      <form method="post" action="logout.php" class="hidden lg:block"><?=csrf()?><button type="submit" class="<?=BTN2?>"><?=ikon('logout','text-[18px]')?><span>Keluar</span></button></form>
      <button type="button" id="btn-mobile-menu" aria-label="Buka menu navigasi" aria-expanded="false" class="lg:hidden inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded border border-outline-variant bg-surface-container text-on-surface"><?=ikon('menu','text-[22px]')?></button>
    </div>
  </div>
  <div id="mobile-nav-drawer" hidden class="lg:hidden border-t border-outline-variant bg-surface-container px-gutter-lg py-gutter-md">
    <nav aria-label="Navigasi ponsel" class="flex flex-col gap-gutter-xs">
      <?php foreach($links as [$h,$t]) echo $nav($h,$t,true); ?>
      <form method="post" action="logout.php" class="mt-gutter-xs border-t border-outline-variant pt-gutter-sm"><?=csrf()?><button type="submit" class="min-h-[44px] px-gutter-md flex items-center gap-gutter-sm w-full rounded text-error hover:bg-error-container font-label text-label-lg"><?=ikon('logout','text-[18px]')?><span>Keluar</span></button></form>
    </nav>
  </div>
</header>
<main class="flex-1 w-full max-w-[1440px] mx-auto px-gutter-lg lg:px-page-margin py-gutter-lg lg:py-gutter-xl flex flex-col gap-gutter-lg">
<script>
document.getElementById('btn-mobile-menu').addEventListener('click',function(){
  var d=document.getElementById('mobile-nav-drawer'),exp=!d.hidden;d.hidden=exp;this.setAttribute('aria-expanded',exp?'false':'true');
});
</script>
<?php
}
function bawah(){
  global $__shell;
  echo $__shell==='app' ? "</main>\n</body>\n</html>" : "</body>\n</html>";
}
