<?php
ob_start();
session_start();
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

$esnaf_id = $_SESSION['esnaf_id'] ?? null;

if (!$esnaf_id) {
    header("Location: giris.php");
    exit;
}

// Esnaf ve dükkan bilgisini çek
$esnaf_sor = $db->prepare("SELECT e.* FROM esnaflar e JOIN esnaf_giris eg ON e.dukkan_id = eg.dukkan_id WHERE eg.esnaf_id = ?");
$esnaf_sor->execute([$esnaf_id]);
$esnaf = $esnaf_sor->fetch(PDO::FETCH_ASSOC);

if (!$esnaf) {
    header("Location: index.php");
    exit;
}

// Ürün Silme İşlemi
if (isset($_GET['urun_sil'])) {
    $silinecek_id = (int)$_GET['urun_sil'];
    // Önce ürünün bu esnafa ait olduğundan emin ol
    $kontrol = $db->prepare("SELECT * FROM urunler WHERE urun_id = ? AND dukkan_id = ?");
    $kontrol->execute([$silinecek_id, $esnaf['dukkan_id']]);
    
    if ($kontrol->rowCount() > 0) {
        $db->prepare("DELETE FROM urunler WHERE urun_id = ?")->execute([$silinecek_id]);
        header("Location: urunlerim.php?durum=silindi");
        exit;
    }
}

// Ürünleri Çek
$urunlerSorgu = $db->prepare("SELECT * FROM urunler WHERE dukkan_id = ? ORDER BY urun_id DESC");
$urunlerSorgu->execute([$esnaf['dukkan_id']]);
$urunler = $urunlerSorgu->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<main class="max-w-6xl mx-auto px-6 py-12">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">📦 Ürünlerim</h1>
        <a href="urun_ekle.php" class="bg-indigo-600 text-white px-6 py-3 rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-black transition-all shadow-lg">+ Yeni Ürün Ekle</a>
    </div>

    <?php if(isset($_GET['durum']) && $_GET['durum'] == 'silindi'): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-2xl mb-8 font-bold text-sm border border-red-100 flex items-center justify-between">
            <span>Seçili ürün dükkanından kaldırıldı.</span>
            <button onclick="this.parentElement.remove()" class="text-red-800"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <?php if(count($urunler) > 0): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php foreach($urunler as $urun): ?>
        <div class="bg-white border border-gray-100 p-4 rounded-[2rem] shadow-sm hover:shadow-xl transition-all flex flex-col relative group">
            
            <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity z-10 flex gap-2">
                <a href="urunlerim.php?urun_sil=<?php echo $urun['urun_id']; ?>" onclick="return confirm('Bu ürünü silmek istediğine emin misin?')" class="bg-red-500 text-white w-8 h-8 rounded-full flex items-center justify-center hover:bg-red-700 shadow-md">
                    <i class="fa-solid fa-trash text-xs"></i>
                </a>
            </div>

            <div class="aspect-square bg-gray-50 rounded-[1.5rem] flex items-center justify-center overflow-hidden mb-4 relative">
                <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                    <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="text-5xl opacity-50">🛍️</span>
                <?php endif; ?>
                <div class="absolute bottom-2 left-2 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-[10px] font-black uppercase text-indigo-600 shadow-sm border border-gray-50">
                    <?php echo number_format($urun['fiyat'], 2); ?> TL
                </div>
            </div>

            <div class="flex flex-col flex-grow px-2">
                <h3 class="font-bold text-gray-800 text-lg leading-tight mb-2 truncate"><?php echo htmlspecialchars($urun['urun_adi']); ?></h3>
                <div class="flex justify-between items-center mt-auto pt-4 border-t border-gray-50">
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Stok: <?php echo $urun['stok_miktari']; ?></span>
                    <span class="text-[10px] font-bold text-indigo-400 uppercase italic whitespace-nowrap overflow-hidden text-ellipsis max-w-[80px]"><?php echo htmlspecialchars($urun['tazelik_gunu']); ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="bg-white border border-gray-100 p-12 rounded-[3rem] text-center shadow-sm">
        <div class="text-6xl mb-4 opacity-50">🏪</div>
        <h2 class="text-2xl font-black text-gray-800 tracking-tighter uppercase mb-2">Henüz Ürün Eklemedin</h2>
        <p class="text-gray-500 mb-6 font-medium text-sm max-w-sm mx-auto">Tezgahın şu an boş duruyor komşu, mahalleliye taze ürünlerini sunmak için hemen bir ürün ekle!</p>
        <a href="urun_ekle.php" class="inline-block bg-indigo-600 text-white px-8 py-4 rounded-[2rem] font-black uppercase tracking-widest hover:bg-black transition-all shadow-xl">İLK ÜRÜNÜNÜ EKLE</a>
    </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
