<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../baglan.php';

// Yetki Kontrolü
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['esnaf_id'])) {
    header("Location: ../giris.php");
    exit;
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['esnaf_id'];

// Veriyi dizi (array) olarak çekiyoruz
$sorgu = $db->prepare("SELECT * FROM admin_giris WHERE admin_id = ?");
$sorgu->execute([$admin_id]);
$admin = $sorgu->fetch(PDO::FETCH_ASSOC);

// --- YENİ EKLENEN ROL KONTROLÜ ---
// Eğer admin bulunamazsa veya rolü 4 ve üzeriyse (Yetkisiz erişim) engelle
if (!$admin || $admin['rol'] >= 4) {
    header("Location: ../index.php"); // Bir üst klasördeki ana sayfaya gönder
    exit;
}
// --------------------------------

// Yetki Seviyesi Kontrolü ve Renklendirme
$seviye = $admin['rol'] ?? 1; 
$unvan = "";
$unvan_renk = "";

switch ($seviye) {
    case 3:
        $unvan = "Süper Admin";
        $unvan_renk = "text-indigo-600 bg-indigo-50 border-indigo-100";
        break;
    case 2:
        $unvan = "Moderatör";
        $unvan_renk = "text-emerald-600 bg-emerald-50 border-emerald-100";
        break;
    case 1:
    default:
        $unvan = "Teknik Sorumlu";
        $unvan_renk = "text-amber-600 bg-amber-50 border-amber-100";
        break;
}

// Aktif sayfa kontrolü için fonksiyon
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="favicon.png">
    <title>esnafım.admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .sidebar-link { transition: all 0.2s; border-radius: 14px; }
        .sidebar-link:hover { background: #f1f5f9; color: #4f46e5; transform: translateX(5px); }
        .sidebar-link.active { background: #4f46e5; color: white !important; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3); }
        .glass-card { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="flex min-h-screen bg-[#fdfcf8]">

<aside class="w-72 bg-white border-r border-gray-100 flex flex-col p-6 fixed h-full z-50">
    <div class="mb-10 px-2 flex items-center justify-between">
        <a href="index.php" class="text-2xl font-black text-gray-800 italic tracking-tighter">
            esnafım<span class="text-indigo-600">.</span><span class="text-[10px] uppercase ml-1 text-gray-400 not-italic tracking-widest font-bold">Admin</span>
        </a>
    </div>

    <nav class="flex-grow space-y-1">
        <a href="index.php" class="sidebar-link <?= ($current_page == 'index.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-chart-line w-5 text-center"></i> Panel Özeti
        </a>
        <a href="siparisler.php" class="sidebar-link <?= ($current_page == 'siparisler.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-bag-shopping w-5 text-center"></i> Sipariş Yönetimi
        </a>
        <a href="urunler.php" class="sidebar-link <?= ($current_page == 'urunler.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-layer-group w-5 text-center"></i> Ürün Katalogu
        </a>
        
        <a href="mailbox.php" class="sidebar-link <?= ($current_page == 'mailbox.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-envelope-open-text w-5 text-center"></i> Mail Kutusu
        </a>

        <a href="esnaflar.php" class="sidebar-link <?= ($current_page == 'esnaflar.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-shop w-5 text-center"></i> Esnaf Rehberi
        </a>
        <a href="kullanicilar.php" class="sidebar-link <?= ($current_page == 'kullanicilar.php') ? 'active' : '' ?> flex items-center gap-3 p-3.5 text-gray-500 font-semibold">
            <i class="fa-solid fa-user-group w-5 text-center"></i> Müşteri Listesi
        </a>
    </nav>

    <div class="mt-auto border-t border-gray-50 pt-6">
        <div class="bg-gray-50 rounded-2xl p-4 flex items-center gap-3 mb-4">
            <div class="w-10 h-10 bg-white border border-gray-100 rounded-xl flex items-center justify-center text-indigo-600 font-black shadow-sm text-sm">
                <?= mb_substr($admin['kullanici_adi'] ?? 'A', 0, 1, 'UTF-8') ?>
            </div>
            <div class="flex flex-col overflow-hidden">
                <span class="text-xs font-black text-gray-800 truncate"><?= $admin['kullanici_adi'] ?></span>
                <span class="text-[9px] px-2 py-0.5 rounded-md font-black uppercase tracking-tighter border <?= $unvan_renk ?> w-fit mt-1">
                    <?= $unvan ?>
                </span>
            </div>
        </div>
        <a href="../cikis.php" class="flex items-center justify-center gap-2 p-3 text-red-500 font-bold text-xs hover:bg-red-50 rounded-xl transition w-full border border-transparent hover:border-red-100">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Oturumu Kapat
        </a>
    </div>
</aside>

<main class="ml-72 flex-grow p-10">