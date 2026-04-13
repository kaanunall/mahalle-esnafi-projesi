<?php
ob_start(); 
// Siber Güvenlik İyileştirmeleri: Session / Cookie Güvenliği ve HTTP Başlıkları
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
// ini_set('session.cookie_secure', 1); // HTTPS'e geçildiğinde açılmalı

header("X-Frame-Options: SAMEORIGIN");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'baglan.php';

// --- 1. ADMIN TRAFİK KONTROLÜ ---
$a_id = $_SESSION['admin_id'] ?? null;
$rol  = $_SESSION['rol'] ?? 0;
$current_url = $_SERVER['REQUEST_URI'];

if ($a_id && $rol > 0 && strpos($current_url, '/admin/') === false) {
    if (basename($_SERVER['PHP_SELF']) != 'cikis.php') {
        header("Location: admin/index.php");
        exit;
    }
}

// --- SEPET ADET HESAPLAMA ---
$toplam_sepet_adet = 0;
if (isset($_SESSION['sepet']) && !empty($_SESSION['sepet'])) {
    foreach ($_SESSION['sepet'] as $urun) {
        $toplam_sepet_adet += (int)($urun['adet'] ?? 0);
    }
}

// Kimin giriş yaptığını kontrol edelim
$u_id = $_SESSION['user_id'] ?? null;
$e_id = $_SESSION['esnaf_id'] ?? null;
$girisYapanAd = "Hesabım";
$isEsnaf = false;
$isAdmin = false;
$hesapLink = "giris.php"; 
$adres_listesi = []; 

// --- GÜNCEL KONUMU DB'DEN ÇEKİP SESSION'A YAZALIM ---
if ($u_id || $e_id) {
    if ($u_id) {
        $konumSor = $db->prepare("SELECT son_secilen_mahalle FROM kullanici_giris WHERE user_id = ?");
        $konumSor->execute([$u_id]);
    } else {
        $konumSor = $db->prepare("SELECT son_secilen_mahalle FROM esnaf_giris WHERE esnaf_id = ?");
        $konumSor->execute([$e_id]);
    }
    $dbMahalle = $konumSor->fetchColumn();
    if ($dbMahalle) {
        $_SESSION['son_secilen_mahalle'] = $dbMahalle;
    }
}

// Giriş tipine göre verileri doldur
if ($u_id) {
    $girisYapanAd = htmlspecialchars($_SESSION['ad_soyad'] ?? 'Kullanıcı');
    $hesapLink = "hesabim.php";

    // Asıl Adresi Çek
    $asilSorgu = $db->prepare("SELECT asıl_mahalle, asıl_ilce FROM kullanici_giris WHERE user_id = ?");
    $asilSorgu->execute([$u_id]);
    $asil = $asilSorgu->fetch(PDO::FETCH_ASSOC);
    if($asil && !empty($asil['asıl_mahalle'])) {
        $adres_listesi[] = ['baslik' => 'Ana Adresim', 'mahalle' => $asil['asıl_mahalle'], 'ikon' => 'fa-house'];
    }

    // Ek Adresleri Çek
    $ekSorgu = $db->prepare("SELECT adres_basligi, mahalle FROM kullanici_adresler WHERE user_id = ?");
    $ekSorgu->execute([$u_id]);
    $ekler = $ekSorgu->fetchAll(PDO::FETCH_ASSOC);
    foreach($ekler as $ek) {
        $adres_listesi[] = ['baslik' => $ek['adres_basligi'], 'mahalle' => $ek['mahalle'], 'ikon' => 'fa-location-dot'];
    }
} elseif ($e_id) {
    $girisYapanAd = "Dükkanım";
    $isEsnaf = true;
    $hesapLink = "hesabim.php";
    
    // Esnafın kendi müşteri adreslerini de çekelim
    $ekSorgu = $db->prepare("SELECT adres_basligi, mahalle FROM kullanici_adresler WHERE esnaf_id = ?");
    $ekSorgu->execute([$e_id]);
    $ekler = $ekSorgu->fetchAll(PDO::FETCH_ASSOC);
    foreach($ekler as $ek) {
        $adres_listesi[] = ['baslik' => $ek['adres_basligi'], 'mahalle' => $ek['mahalle'], 'ikon' => 'fa-location-dot'];
    }
} elseif ($a_id) {
    $girisYapanAd = "Yönetici";
    $isAdmin = true;
    $hesapLink = "admin/index.php";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>esnafım - Mahallemiz</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Caveat:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #fdfcf8; color: #2d3436; margin: 0; }
        .handwritten { font-family: 'Caveat', cursive; }
        .nav-link { font-size: 13px; font-weight: 600; color: #4b5563; padding-bottom: 10px; position: relative; transition: 0.2s; white-space: nowrap; }
        .nav-link:hover { color: #4f46e5; }
        .nav-link:hover::after { content: ''; position: absolute; bottom: 0; left: 0; width: 100%; height: 3px; background: #4f46e5; border-radius: 10px 10px 0 0; }
        .search-box { background: #f3f4f6; border: 2px solid transparent; }
        .search-box:focus-within { background: #fff; border-color: #4f46e5; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body>

<header class="fixed w-full z-50 shadow-sm bg-white">
    <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between gap-10">
        <a href="index.php" class="text-3xl font-black text-gray-800 italic shrink-0 tracking-tighter">
            esnafım<span class="text-indigo-600">.</span>
        </a>
        
        <div class="flex-grow max-w-2xl hidden md:block">
            <form action="kiyasla.php" method="GET" class="search-box flex items-center px-5 py-2.5 rounded-xl">
                <input type="text" name="q" placeholder="Esnaf, ürün veya dükkan ara..." class="bg-transparent w-full outline-none text-sm font-medium">
                <button type="submit"><i class="fa-solid fa-magnifying-glass text-indigo-600"></i></button>
            </form>
        </div>

        <div class="flex items-center gap-6 shrink-0 text-gray-500">
            
            <div class="relative group hidden sm:flex flex-col items-center">
                <div class="flex items-center gap-2 cursor-pointer group-hover:text-indigo-600 transition">
                    <i class="fa-solid fa-location-dot text-xl <?php echo !empty($_SESSION['son_secilen_mahalle']) ? 'text-indigo-600' : ''; ?>"></i>
                    <div class="flex flex-col leading-none">
                        <span class="text-[9px] font-bold uppercase tracking-tighter">Konum</span>
                        <span class="text-[10px] font-black text-gray-800 uppercase truncate max-w-[70px]">
                            <?php echo htmlspecialchars($_SESSION['son_secilen_mahalle'] ?? 'Tümü'); ?>
                        </span>
                    </div>
                </div>

                <div class="absolute right-0 mt-12 w-56 bg-white border border-gray-100 rounded-3xl shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-[60] p-3">
                    <div class="space-y-1">
                        <a href="islem.php?mahalle_sec=tum" class="flex items-center gap-3 p-3 hover:bg-indigo-50 rounded-2xl transition">
                            <span class="text-lg">🌍</span>
                            <span class="text-[11px] font-black text-gray-800 uppercase italic">Tüm Mahalleler</span>
                        </a>
                        
                        <?php if(!empty($adres_listesi)): ?>
                            <div class="border-t border-gray-50 my-2"></div>
                            <?php foreach($adres_listesi as $adr): ?>
                            <a href="islem.php?mahalle_sec=<?php echo urlencode($adr['mahalle']); ?>" class="flex items-center gap-3 p-3 hover:bg-gray-50 rounded-2xl transition">
                                <i class="fa-solid <?php echo $adr['ikon']; ?> text-indigo-400 text-sm"></i>
                                <div class="leading-tight">
                                    <p class="text-[11px] font-black text-gray-800 uppercase italic"><?php echo htmlspecialchars($adr['baslik']); ?></p>
                                    <p class="text-[9px] font-bold text-gray-400 truncate"><?php echo htmlspecialchars($adr['mahalle']); ?> Mh.</p>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <a href="<?php echo $hesapLink; ?>" class="flex flex-col items-center group">
                <i class="fa-regular fa-user text-xl group-hover:text-indigo-600 transition <?php echo (isset($_SESSION['user_id']) || isset($_SESSION['esnaf_id']) || isset($_SESSION['admin_id'])) ? 'text-indigo-600' : ''; ?>"></i>
                <span class="text-[10px] font-bold mt-1 uppercase tracking-tighter"><?php echo $girisYapanAd; ?></span>
            </a>
            
            <?php if(!$isAdmin && !$isEsnaf): ?>
            <a href="sepetim.php" class="flex flex-col items-center group relative">
                <i class="fa-solid fa-basket-shopping text-xl group-hover:text-indigo-600 transition"></i>
                <span id="sepet-toplam-adet" 
                      class="<?php echo ($toplam_sepet_adet > 0) ? 'flex' : 'hidden'; ?> absolute -top-1 -right-2 bg-indigo-600 text-white text-[9px] w-4 h-4 rounded-full items-center justify-center font-bold">
                    <?php echo $toplam_sepet_adet; ?>
                </span>
                <span class="text-[10px] font-bold mt-1 uppercase tracking-tighter">Sepetim</span>
            </a>
            <?php endif; ?>

            <?php if(isset($_SESSION['user_id']) || isset($_SESSION['esnaf_id']) || isset($_SESSION['admin_id'])): ?>
                <a href="cikis.php" class="flex flex-col items-center group text-red-400">
                    <i class="fa-solid fa-arrow-right-from-bracket text-xl transition"></i>
                    <span class="text-[10px] font-bold mt-1 uppercase tracking-tighter">Çıkış</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="border-t border-gray-50 px-6 hidden lg:block overflow-x-auto hide-scrollbar">
        <div class="max-w-7xl mx-auto flex gap-8 pt-3">
            <a href="index.php" class="nav-link">Tüm Esnaflar</a>
            <a href="kategori.php?tip=Manav" class="nav-link uppercase">Manav</a>
            <a href="kategori.php?tip=Fırın" class="nav-link uppercase">Fırın & Unlu Mamül</a>
            <a href="kategori.php?tip=Kasap" class="nav-link uppercase">Kasap & Şarküteri</a>
            <a href="kategori.php?tip=Terzi" class="nav-link uppercase">Terzi & Ayakkabı</a>
            <a href="kategori.php?tip=Pastane" class="nav-link uppercase">Pastane & Tatlı</a>
            <a href="kategori.php?tip=Kırtasiye" class="nav-link uppercase">Kırtasiye & Kitap</a>
            <a href="kategori.php?tip=Cicekci" class="nav-link uppercase">Çiçekçi</a>
            <a href="kategori.php?tip=Nalbur" class="nav-link uppercase">Nalbur</a>
            
            <?php if($isEsnaf): ?>
                <a href="urun_ekle.php" class="nav-link text-indigo-600 font-bold uppercase underline">Ürün Ekle +</a>
            <?php endif; ?>

            <a href="kiyasla.php" class="nav-link text-amber-500 font-bold uppercase underline tracking-wider">🔍 Ürün Kıyasla</a>
        </div>
    </div>
</header>

<div class="pt-40">