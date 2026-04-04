<?php 
require_once 'baglan.php'; 
include 'header.php'; 

// 1. URL'den kategori tipini, Session'dan seçili mahalleyi alalım
$kategori_tipi = isset($_GET['tip']) ? htmlspecialchars($_GET['tip']) : '';
$secilen_mahalle = $_SESSION['son_secilen_mahalle'] ?? null; // Konum özelliği buradan geliyor
$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null;

if (empty($kategori_tipi)) {
    header("Location: index.php");
    exit;
}

// --- SQL MANTIĞI: Konum seçiliyse sadece o mahalleyi, değilse her yeri getir ---

// 2. O KATEGORİYE AİT ESNAFLAR (Konum filtreli)
if (!empty($secilen_mahalle)) {
    $esnafSor = $db->prepare("SELECT * FROM esnaflar WHERE esnaf_tipi = ? AND mahalle = ? ORDER BY dukkan_id DESC");
    $esnafSor->execute([$kategori_tipi, $secilen_mahalle]);
} else {
    $esnafSor = $db->prepare("SELECT * FROM esnaflar WHERE esnaf_tipi = ? ORDER BY dukkan_id DESC");
    $esnafSor->execute([$kategori_tipi]);
}
$esnaflar = $esnafSor->fetchAll(PDO::FETCH_ASSOC);

// 3. O KATEGORİYE AİT ÜRÜNLER (Konum filtreli)
if (!empty($secilen_mahalle)) {
    $urunSor = $db->prepare("
        SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id 
        FROM urunler u 
        INNER JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
        WHERE e.esnaf_tipi = ? AND e.mahalle = ? 
        ORDER BY u.urun_id DESC
    ");
    $urunSor->execute([$kategori_tipi, $secilen_mahalle]);
} else {
    $urunSor = $db->prepare("
        SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id 
        FROM urunler u 
        INNER JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
        WHERE e.esnaf_tipi = ? 
        ORDER BY u.urun_id DESC
    ");
    $urunSor->execute([$kategori_tipi]);
}
$urunler = $urunSor->fetchAll(PDO::FETCH_ASSOC);

// Emojiler
$emojiler = [
    'Sarkuteri' => '🥓', 'Ayakkabi' => '👞', 'Pastane' => '🍪',
    'Kitapci' => '📚', 'Cicekci' => '💐', 'Nalbur' => '🧰',
    'Manav' => '🍅', 'Fırın' => '🥖', 'Terzi' => '🧶', 
    'Kasap' => '🥩', 'Kırtasiye' => '📚', 'default' => '📦'
];
?>

<main class="max-w-6xl mx-auto px-6 pb-20 mt-10">
    
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="text-indigo-600 font-black uppercase tracking-widest text-[10px]">Kategori</span>
                <?php if($secilen_mahalle): ?>
                    <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-tighter">
                        📍 <?php echo $secilen_mahalle; ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">
                <?php echo $kategori_tipi; ?><span class="handwritten text-5xl text-indigo-600">.</span>
            </h1>
        </div>
        <div class="bg-indigo-50 px-4 py-2 rounded-2xl border border-indigo-100 self-start">
            <span class="text-indigo-600 font-bold text-sm"><?php echo count($urunler); ?> Ürün Bulundu</span>
        </div>
    </div>

    <?php if (count($esnaflar) > 0): ?>
    <div class="mb-16">
        <h2 class="text-sm font-black text-gray-400 uppercase tracking-widest mb-6 flex items-center gap-2">
            <i class="fa-solid fa-store"></i> <?php echo $secilen_mahalle ? $secilen_mahalle . " Esnafları" : "Tüm Esnaflar"; ?>
        </h2>
        <div class="flex gap-6 overflow-x-auto hide-scrollbar pb-4">
            <?php foreach ($esnaflar as $esnaf): ?>
                <a href="dukkan.php?dukkan_id=<?php echo $esnaf['dukkan_id']; ?>" class="shrink-0 group">
                    <div class="flex items-center gap-4 bg-white border border-gray-100 p-4 rounded-[2rem] hover:shadow-lg transition-all">
                        <div class="w-12 h-12 rounded-2xl overflow-hidden bg-gray-50 border border-gray-100">
                            <?php if(!empty($esnaf['dukkan_logo']) && file_exists('img/dukkanlar/'.$esnaf['dukkan_logo'])): ?>
                                <img src="img/dukkanlar/<?php echo $esnaf['dukkan_logo']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-xl">
                                    <?php echo $emojiler[$esnaf['esnaf_tipi']] ?? '🏪'; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h3 class="font-black text-gray-800 text-sm group-hover:text-indigo-600 transition"><?php echo $esnaf['dukkan_adi']; ?></h3>
                            <p class="text-[10px] font-bold text-gray-400 uppercase italic"><?php echo $esnaf['mahalle']; ?> Mh.</p>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
        <?php if (count($urunler) > 0): ?>
            <?php foreach ($urunler as $urun): ?>
                <div class="group bg-white border border-gray-100 p-5 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    <div class="relative aspect-square mb-5 bg-gray-50 rounded-[2rem] flex items-center justify-center overflow-hidden">
                        <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                            <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                        <?php else: ?>
                            <span class="text-5xl transform group-hover:scale-125 transition-transform duration-500">
                                <?php echo $emojiler[$urun['esnaf_tipi']] ?? '📦'; ?>
                            </span>
                        <?php endif; ?>

                        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm border border-gray-50">
                            <span class="text-xs font-black text-gray-900"><?php echo number_format($urun['fiyat'], 2); ?> TL</span>
                        </div>
                    </div>

                    <div class="px-2">
                        <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="hover:text-indigo-600 transition-colors">
                            <p class="text-[9px] font-black text-indigo-500 uppercase tracking-widest mb-1"><?php echo $urun['dukkan_adi']; ?></p>
                        </a>
                        <h4 class="font-bold text-gray-800 text-lg leading-tight mb-4 truncate"><?php echo $urun['urun_adi']; ?></h4>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] text-gray-400 font-bold italic uppercase">
                                <?php echo $urun['tazelik_gunu']; ?>
                            </span>

                            <?php if(!$giren_esnaf_id): ?>
                                <button onclick="sepetKontrol(<?php echo $urun['urun_id']; ?>, <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" 
                                        class="w-10 h-10 bg-gray-900 text-white rounded-2xl flex items-center justify-center hover:bg-indigo-600 transition-all shadow-lg">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                                    </svg>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-full bg-white border-2 border-dashed border-gray-100 rounded-[3rem] p-20 text-center">
                <div class="text-6xl mb-4">📍</div>
                <h3 class="text-xl font-black text-gray-800 uppercase italic tracking-tighter">
                    <?php echo $secilen_mahalle ? $secilen_mahalle . " Mahallesinde" : "Burada"; ?> Ürün Yok!
                </h3>
                <p class="text-gray-400 font-medium text-sm">Bu mahallede henüz bu kategoride bir paylaşım yapılmadı.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>