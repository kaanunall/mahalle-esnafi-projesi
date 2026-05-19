<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../baglan.php';

/* ==========================================================================
   GÜVENLİK GÜNCELLEMESİ: YETKİ SIZMASI VE ESNAF/ADMIN ID ÇAKIŞMASI ENGELLENDİ
   Admin paneline sadece gerçek admin_id oturumuna sahip yetkililer erişebilir.
   ========================================================================== */
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../giris.php?durum=yetkisiz_erisim");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Veriyi dizi (array) olarak çekiyoruz
$sorgu = $db->prepare("SELECT * FROM admin_giris WHERE admin_id = ?");
$sorgu->execute([$admin_id]);
$admin = $sorgu->fetch(PDO::FETCH_ASSOC);

// Eğer admin bulunamazsa veya rolü 4 ve üzeriyse (Yetkisiz erişim) engelle
if (!$admin || $admin['rol'] >= 4) {
    header("Location: ../index.php"); 
    exit;
}

// Yetki Seviyesi Kontrolü ve Renklendirme
$seviye = $admin['rol'] ?? 1; 
$unvan = "";
$unvan_renk = "";

switch ($seviye) {
    case 3:
        $unvan = "Süper Admin";
        $unvan_renk = "text-indigo-600 border-indigo-200 bg-indigo-50";
        break;
    case 2:
        $unvan = "Editör Admin";
        $unvan_renk = "text-emerald-600 border-emerald-200 bg-emerald-50";
        break;
    default:
        $unvan = "Standart Admin";
        $unvan_renk = "text-gray-600 border-gray-200 bg-gray-50";
        break;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esnafım - Yönetim Paneli</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .sidebar-link.active { background-color: #f3f4f6; color: #4f46e5; border-radius: 1rem; }
        .sidebar-link:hover:not(.active) { background-color: #f9fafb; color: #111827; border-radius: 1rem; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 flex min-h-screen">

<aside class="w-64 bg-white border-r border-gray-100 flex flex-col p-6 fixed h-full z-30">
    <div class="flex items-center gap-2 px-2 mb-8">
        <span class="text-2xl">🛡️</span>
        <span class="text-xl font-black text-indigo-600 tracking-tighter italic">esnafım<span class="text-gray-400 font-normal">.panel</span></span>
    </div>

    <nav class="flex flex-col gap-1.5 grow">
        <a href="index.php" class="sidebar-link <?= ($current_page == 'index.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold transition-all">
            <i class="fa-solid fa-chart-pie w-5 text-center"></i> Yönetim Merkezi
        </a>
        <a href="siparisler.php" class="sidebar-link <?= ($current_page == 'siparisler.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold transition-all">
            <i class="fa-solid fa-bag-shopping w-5 text-center"></i> Siparişler
        </a>
        <a href="urunler.php" class="sidebar-link <?= ($current_page == 'urunler.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold transition-all">
            <i class="fa-solid fa-box w-5 text-center"></i> Ürün Havuzu
        </a>
        <a href="esnaflar.php" class="sidebar-link <?= ($current_page == 'esnaflar.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold transition-all">
            <i class="fa-solid fa-store w-5 text-center"></i> Esnaf Rehberi
        </a>
        <a href="kullanicilar.php" class="sidebar-link <?= ($current_page == 'kullanicilar.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold transition-all">
            <i class="fa-solid fa-user-group w-5 text-center"></i> Müşteri Listesi
        </a>
        </nav>

    <div class="mt-auto border-t border-gray-50 pt-6">
        <div class="bg-gray-50 rounded-2xl p-4 flex items-center gap-3 mb-4">
            <div class="w-10 h-10 bg-white border border-gray-100 rounded-xl flex items-center justify-center text-indigo-600 font-black shadow-sm text-sm uppercase">
                <?= mb_substr($admin['kullanici_adi'] ?? 'A', 0, 1, 'UTF-8') ?>
            </div>
            <div class="flex flex-col overflow-hidden">
                <span class="text-xs font-black text-gray-800 truncate"><?= htmlspecialchars($admin['kullanici_adi'] ?? 'Yönetici') ?></span>
                <span class="text-[9px] px-2 py-0.5 rounded-md font-black uppercase tracking-tighter border <?= $unvan_renk ?> w-fit mt-1">
                    <?= $unvan ?>
                </span>
            </div>
        </div>
        
        <a href="cikis.php?token=<?= $_SESSION['csrf_token'] ?? '' ?>" class="flex items-center justify-center gap-2 w-full py-3.5 bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-2xl font-black text-xs uppercase tracking-widest transition-all shadow-sm">
            <i class="fa-solid fa-power-off"></i> Güvenli Çıkış
        </a>
    </div>
</aside>

<main class="flex-1 ml-64 p-8 md:p-12 min-h-screen">