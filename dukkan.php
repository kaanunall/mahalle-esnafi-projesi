<?php
ob_start();
session_start();
require_once 'baglan.php'; // Veritabanı bağlantısı şart
include 'header.php';     // Tasarımın bozulmaması için header

// URL'den dukkan_id alalım
$id_al = $_GET['dukkan_id'] ?? null;

if (!$id_al) {
    header("Location: index.php?durum=gecersiz-id");
    exit;
}

// 1. Dükkan Bilgilerini Çekelim
$dukkan_sor = $db->prepare("SELECT * FROM esnaflar WHERE dukkan_id = ?");
$dukkan_sor->execute([$id_al]);
$dukkan = $dukkan_sor->fetch(PDO::FETCH_ASSOC);

if (!$dukkan) {
    header("Location: index.php?durum=dukkan-bulunamadi");
    exit;
}

// 2. Bu Dükkana Ait Ürünleri Çekelim
$urun_sor = $db->prepare("SELECT * FROM urunler WHERE dukkan_id = ? ORDER BY urun_id DESC");
$urun_sor->execute([$id_al]);
$urunler = $urun_sor->fetchAll(PDO::FETCH_ASSOC);

// Emoji Listesi (Esnaf tipine göre)
$emojiler = [
    'Manav' => '🍅', 'Kasap' => '🥩', 'Fırın' => '🥖', 
    'Pastane' => '🍪', 'Sarkuteri' => '🥓', 'default' => '🏪'
];
$vitrin_emoji = $emojiler[$dukkan['esnaf_tipi']] ?? $emojiler['default'];
?>

<main class="max-w-6xl mx-auto px-6 py-10">
    
    <div class="relative bg-white border border-gray-100 rounded-[3rem] p-8 md:p-12 shadow-sm overflow-hidden mb-12">
        <?php if(!empty($dukkan['dukkan_logo'])): ?>
            <div class="absolute -top-10 -right-10 opacity-5 select-none pointer-events-none">
                <img src="img/dukkanlar/<?php echo $dukkan['dukkan_logo']; ?>" class="w-80 h-80 rotate-12">
            </div>
        <?php endif; ?>

        <div class="relative flex flex-col md:flex-row items-center gap-10">
            <div class="w-40 h-40 bg-indigo-50 rounded-[3rem] flex items-center justify-center border-8 border-white shadow-xl overflow-hidden shrink-0">
                <?php if(!empty($dukkan['dukkan_logo'])): ?>
                    <img src="img/dukkanlar/<?php echo $dukkan['dukkan_logo']; ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="text-6xl"><?php echo $vitrin_emoji; ?></span>
                <?php endif; ?>
            </div>

            <div class="text-center md:text-left flex-1">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 mb-4">
                    <h1 class="text-5xl font-black text-gray-900 tracking-tighter uppercase italic">
                        <?php echo htmlspecialchars($dukkan['dukkan_adi']); ?>
                    </h1>
                    <span class="bg-indigo-600 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest">
                        <?php echo htmlspecialchars($dukkan['esnaf_tipi']); ?>
                    </span>
                </div>
                
                <p class="handwritten text-2xl text-indigo-500 mb-4">
                    📍 <?php echo htmlspecialchars($dukkan['mahalle']); ?> Mahallesi'nin emektarı
                </p>
                
                <div class="bg-gray-50/50 p-6 rounded-3xl border-l-4 border-indigo-500 max-w-2xl">
                    <p class="text-gray-600 font-medium leading-relaxed italic">
                        "<?php echo nl2br(htmlspecialchars($dukkan['dukkan_aciklama'] ?? 'Mahallemize en taze ürünleri sunmak için buradayız. Her zaman bekleriz!')); ?>"
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between mb-8 px-4">
        <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic">Tezgahtaki Ürünler</h3>
        <span class="bg-amber-100 text-amber-700 px-4 py-2 rounded-2xl text-[10px] font-black uppercase tracking-widest">
            Toplam <?php echo count($urunler); ?> Ürün
        </span>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
        <?php if(!empty($urunler)): ?>
            <?php foreach($urunler as $urun): ?>
                <div class="group bg-white border border-gray-100 p-4 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    <div class="relative aspect-square mb-4 bg-gray-50 rounded-[2rem] overflow-hidden flex items-center justify-center">
                        <?php if(!empty($urun['urun_foto'])): ?>
                            <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                        <?php else: ?>
                            <span class="text-5xl opacity-20"><?php echo $vitrin_emoji; ?></span>
                        <?php endif; ?>

                        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm">
                            <span class="text-sm font-black text-gray-900"><?php echo number_format($urun['fiyat'], 2); ?> TL</span>
                        </div>
                    </div>

                    <div class="px-2 text-center">
                        <h4 class="font-bold text-gray-800 text-lg leading-tight mb-2 truncate"><?php echo $urun['urun_adi']; ?></h4>
                        <p class="text-[10px] text-gray-400 font-bold italic uppercase mb-4"><?php echo $urun['tazelik_gunu']; ?></p>
                        
                        <?php if(!$isAdmin && !$isEsnaf): ?>
                        <button onclick="sepetKontrol(<?php echo $urun['urun_id']; ?>, <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="w-full bg-gray-900 text-white py-3 rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] hover:bg-indigo-600 transition-colors shadow-lg">
                            Sepete Ekle
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-full py-20 text-center bg-gray-50 rounded-[3rem] border-2 border-dashed border-gray-200">
                <p class="handwritten text-3xl text-gray-400">Esnafımız henüz tezgahı kurmadı...</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<?php include 'footer.php'; ?>