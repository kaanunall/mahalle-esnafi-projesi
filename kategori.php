<?php
ob_start();
require_once 'baglan.php';
include 'header.php';

// 1. Kategori URL Eşleştirmesi ve Tasarım Verileri
$k_slug = $_GET['k'] ?? '';

$kategori_map = [
    'manav' => ['isim' => 'Manav', 'emoji' => '🍅', 'bg' => 'bg-green-50', 'text' => 'text-green-600', 'border' => 'border-green-200'],
    'firin' => ['isim' => 'Fırın', 'emoji' => '🥖', 'bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'border' => 'border-amber-200'],
    'kasap' => ['isim' => 'Kasap', 'emoji' => '🥩', 'bg' => 'bg-red-50', 'text' => 'text-red-600', 'border' => 'border-red-200'],
    'terzi' => ['isim' => 'Terzi', 'emoji' => '🧶', 'bg' => 'bg-indigo-50', 'text' => 'text-indigo-600', 'border' => 'border-indigo-200'],
    'pastane' => ['isim' => 'Pastane', 'emoji' => '🍪', 'bg' => 'bg-pink-50', 'text' => 'text-pink-600', 'border' => 'border-pink-200'],
    'kirtasiye' => ['isim' => 'Kırtasiye', 'emoji' => '📚', 'bg' => 'bg-blue-50', 'text' => 'text-blue-600', 'border' => 'border-blue-200'],
    'cicekci' => ['isim' => 'Cicekci', 'emoji' => '💐', 'bg' => 'bg-fuchsia-50', 'text' => 'text-fuchsia-600', 'border' => 'border-fuchsia-200'],
    'nalbur' => ['isim' => 'Nalbur', 'emoji' => '🧰', 'bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'border' => 'border-gray-300']
];

// Eğer geçersiz bir kategori linkiyle gelinirse anasayfaya yolla
if (!array_key_exists($k_slug, $kategori_map)) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$kat_bilgi = $kategori_map[$k_slug];
$esnaf_tipi = $kat_bilgi['isim'];

$secilen_mahalle = $_SESSION['son_secilen_mahalle'] ?? null;
$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null;

// 2. Veritabanından Bu Kategoriye Ait Dükkanları Çek
if (!empty($secilen_mahalle)) {
    $dukkanSorgu = $db->prepare("SELECT * FROM esnaflar WHERE esnaf_tipi = ? AND mahalle = ? ORDER BY ortalama_puan DESC");
    $dukkanSorgu->execute([$esnaf_tipi, $secilen_mahalle]);
} else {
    $dukkanSorgu = $db->prepare("SELECT * FROM esnaflar WHERE esnaf_tipi = ? ORDER BY ortalama_puan DESC");
    $dukkanSorgu->execute([$esnaf_tipi]);
}
$dukkanlar = $dukkanSorgu->fetchAll(PDO::FETCH_ASSOC);

// --- YENİ: SIRALAMA MANTIĞI EKLENDİ ---
$sirala = $_GET['sirala'] ?? 'varsayilan';
$order_by = "ORDER BY u.urun_id DESC"; // Varsayılan: En yeniler

if ($sirala === 'fiyat_artan') {
    $order_by = "ORDER BY u.fiyat ASC";
} elseif ($sirala === 'fiyat_azalan') {
    $order_by = "ORDER BY u.fiyat DESC";
} elseif ($sirala === 'puan_azalan') {
    $order_by = "ORDER BY u.ortalama_puan DESC, u.urun_id DESC";
}

// 3. Veritabanından Bu Kategoriye Ait Ürünleri Çek (SIRALAMA DEĞİŞKENİ İLE BİRLİKTE)
if (!empty($secilen_mahalle)) {
    $urunSorgu = $db->prepare("SELECT u.*, u.ortalama_puan AS urun_puan, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id, e.ortalama_puan AS dukkan_puan, e.toplam_yorum, e.mahalle 
                                FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                WHERE e.esnaf_tipi = ? AND e.mahalle = ? 
                                $order_by");
    $urunSorgu->execute([$esnaf_tipi, $secilen_mahalle]);
} else {
    $urunSorgu = $db->prepare("SELECT u.*, u.ortalama_puan AS urun_puan, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id, e.ortalama_puan AS dukkan_puan, e.toplam_yorum, e.mahalle 
                                FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                WHERE e.esnaf_tipi = ? 
                                $order_by");
    $urunSorgu->execute([$esnaf_tipi]);
}
$urunler = $urunSorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<div id="notification-container" class="fixed top-6 right-6 z-[999] flex flex-col gap-3"></div>

<main class="max-w-6xl mx-auto px-6 py-12 min-h-screen">
    
    <div class="<?php echo $kat_bilgi['bg']; ?> <?php echo $kat_bilgi['border']; ?> border-2 rounded-[3rem] p-10 md:p-14 mb-16 shadow-sm relative overflow-hidden flex flex-col items-center text-center">
        <div class="text-7xl md:text-9xl mb-6 transform hover:scale-110 transition-transform duration-500">
            <?php echo $kat_bilgi['emoji']; ?>
        </div>
        <h1 class="text-4xl md:text-6xl font-black <?php echo $kat_bilgi['text']; ?> tracking-tighter uppercase italic mb-4">
            <?php echo $kat_bilgi['isim']; ?> <span class="text-gray-900">Vitrinleri</span>
        </h1>
        <p class="text-gray-500 font-medium max-w-2xl text-lg">
            <?php echo !empty($secilen_mahalle) ? "<b>{$secilen_mahalle}</b> mahallesindeki en iyi " : "Mahalledeki en iyi "; ?>
            <?php echo mb_strtolower($kat_bilgi['isim']); ?> komşularımız ve tezgahlarındaki taptaze ürünler.
        </p>
    </div>

    <?php if(count($dukkanlar) > 0): ?>
    <section class="mb-20">
        <div class="flex items-center justify-between mb-10">
            <h2 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">
                Açık <span class="<?php echo $kat_bilgi['text']; ?>">Dükkanlar</span>
            </h2>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php foreach($dukkanlar as $dukkan): ?>
            <a href="dukkan.php?dukkan_id=<?php echo $dukkan['dukkan_id']; ?>" class="group block bg-white p-6 rounded-[2.5rem] shadow-sm hover:shadow-xl transition-all duration-300 border border-gray-100 hover:-translate-y-2 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-gray-50 rounded-2xl overflow-hidden border-2 border-white shadow-inner flex items-center justify-center">
                    <?php if(!empty($dukkan['dukkan_logo']) && file_exists('img/dukkanlar/'.$dukkan['dukkan_logo'])): ?>
                        <img src="img/dukkanlar/<?php echo $dukkan['dukkan_logo']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform">
                    <?php else: ?>
                        <span class="text-4xl"><?php echo $kat_bilgi['emoji']; ?></span>
                    <?php endif; ?>
                </div>
                <h3 class="font-black text-gray-800 text-lg uppercase tracking-tight truncate"><?php echo htmlspecialchars($dukkan['dukkan_adi']); ?></h3>
                <div class="mt-2 flex items-center justify-center gap-1">
                    <span class="text-amber-400 text-xs">⭐</span>
                    <span class="text-[11px] font-bold text-gray-600"><?php echo number_format($dukkan['ortalama_puan'], 1); ?></span>
                </div>
                <span class="inline-block mt-4 text-[9px] font-black uppercase tracking-widest text-indigo-500 bg-indigo-50 px-3 py-1 rounded-full group-hover:bg-indigo-600 group-hover:text-white transition-colors">Tezgaha Git →</span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="mb-20">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-4">
            <h2 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">
                Tezgahtaki <span class="<?php echo $kat_bilgi['text']; ?>">Ürünler</span>
            </h2>
            <div class="relative shrink-0 z-10">
                <form method="GET" action="kategori.php" id="siralaForm">
                    <input type="hidden" name="k" value="<?php echo htmlspecialchars($k_slug); ?>">
                    
                    <select name="sirala" onchange="document.getElementById('siralaForm').submit();" class="bg-white border border-gray-100 text-gray-700 font-black text-[10px] uppercase tracking-widest py-3 pl-5 pr-10 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer shadow-sm transition-all hover:bg-gray-50 appearance-none w-full md:w-auto">
                        <option value="varsayilan" <?php echo ($sirala == 'varsayilan') ? 'selected' : ''; ?>>🕒 En Yeniler</option>
                        <option value="fiyat_artan" <?php echo ($sirala == 'fiyat_artan') ? 'selected' : ''; ?>>📉 Fiyat: Artan</option>
                        <option value="fiyat_azalan" <?php echo ($sirala == 'fiyat_azalan') ? 'selected' : ''; ?>>📈 Fiyat: Azalan</option>
                        <option value="puan_azalan" <?php echo ($sirala == 'puan_azalan') ? 'selected' : ''; ?>>⭐ En Çok Puan</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                </form>
            </div>
        </div>

        <?php if(count($urunler) > 0): ?>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
            <?php foreach($urunler as $urun): ?>
            <div class="group bg-white border border-gray-100 p-5 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                
                <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block relative aspect-square mb-5 bg-gray-50 rounded-[2rem] flex items-center justify-center overflow-hidden cursor-pointer">
                    <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                        <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                    <?php else: ?>
                        <span class="text-6xl transform group-hover:scale-125 transition-transform duration-500 opacity-50"><?php echo $kat_bilgi['emoji']; ?></span>
                    <?php endif; ?>

                    <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm border border-gray-50">
                        <span class="text-xs font-black text-gray-900"><?php echo number_format($urun['fiyat'], 2); ?> ₺</span>
                    </div>
                </a>

                <div class="px-2">
                    <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="hover:text-indigo-600 transition-colors">
                        <p class="text-[9px] font-black <?php echo $kat_bilgi['text']; ?> uppercase tracking-widest mb-1 truncate">
                            <i class="fa-solid fa-store mr-1"></i><?php echo $urun['dukkan_adi']; ?>
                        </p>
                    </a>
                    
                    <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block">
                        <h4 class="font-bold text-gray-800 text-lg leading-tight mb-4 truncate cursor-pointer hover:text-indigo-600">
                            <?php echo htmlspecialchars($urun['urun_adi']); ?>
                        </h4>
                    </a>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="text-[10px] text-gray-400 font-bold italic uppercase mb-1">
                                Stok: <?php echo $urun['stok_miktari']; ?>
                                <?php if(!empty($urun['tazelik_gunu'])): ?>
                                    <span class="text-amber-500 ml-1"><?php echo $urun['tazelik_gunu']; ?></span>
                                <?php endif; ?>
                            </span>
                            <div class="flex items-center gap-1 text-[11px] font-black text-gray-800">
                                <span class="text-amber-500">⭐</span> <?php echo (isset($urun['urun_puan']) && $urun['urun_puan'] > 0) ? number_format($urun['urun_puan'], 1) : 'Yeni'; ?>
                            </div>
                        </div>
                        
                        <?php if(!$giren_esnaf_id): ?>
                        <button onclick="sepetKontrol(<?php echo $urun['urun_id']; ?>, <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="w-12 h-12 bg-gray-900 text-white rounded-[1.2rem] flex items-center justify-center hover:bg-indigo-600 transition-all shadow-lg hover:shadow-xl hover:scale-105">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="text-center py-20 bg-white rounded-[3rem] shadow-sm border-2 border-dashed border-gray-100 flex flex-col items-center">
                <div class="text-6xl mb-4 opacity-50 grayscale">🛒</div>
                <h3 class="text-2xl font-black text-gray-800 tracking-tighter mb-2">Henüz Ürün Yok</h3>
                <p class="text-gray-500 font-medium">Bu mahalledeki <?php echo mb_strtolower($kat_bilgi['isim']); ?> komşularımız henüz tezgaha ürün eklememiş.</p>
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
function showNotification(mesaj) {
    const container = document.getElementById('notification-container');
    if(!container) return;
    const notif = document.createElement('div');
    notif.className = "bg-gray-900 text-white px-6 py-4 rounded-[2rem] shadow-2xl flex items-center gap-3 border border-white/10 animate-fade-in-right transition-all duration-500";
    notif.innerHTML = `<span class="text-xl">✅</span><span class="font-bold text-sm tracking-tight">${mesaj}</span>`;
    container.appendChild(notif);
    setTimeout(() => {
        notif.style.opacity = "0";
        notif.style.transform = "translateX(50px)";
        setTimeout(() => notif.remove(), 500);
    }, 3000);
}
</script>

<style>
@keyframes fade-in-right { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
.animate-fade-in-right { animation: fade-in-right 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
</style>

<?php include 'footer.php'; ?>