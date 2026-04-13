<?php
ob_start();
session_start();
require_once 'baglan.php';
include 'header.php';

$sorgu = $_GET['q'] ?? '';
$siralama = $_GET['sirala'] ?? 'ucuz'; // ucuz, puan

$sonuclar = [];
if (!empty($sorgu)) {
    // Arama Kelimesini Temizle
    $q = '%' . htmlspecialchars($sorgu) . '%';
    
    $order_by = 'u.fiyat ASC'; // Varsayılan: En ucuz
    if ($siralama === 'puan') {
        $order_by = 'e.ortalama_puan DESC'; // En yüksek dükkan puanı
    }
    
    // Hem ürün adına hem de etiketlere/açıklamalara bakılarak ürünler ve satan dükkanlar çekiliyor
    $sql = "SELECT u.*, e.dukkan_adi, e.ortalama_puan, e.toplam_yorum, e.toplam_satis 
            FROM urunler u 
            JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
            WHERE u.urun_adi LIKE ? 
            ORDER BY $order_by";
            
    $stmt = $db->prepare($sql);
    $stmt->execute([$q]);
    $sonuclar = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="max-w-6xl mx-auto px-6 py-10 min-h-screen">
    
    <div class="text-center mb-10">
        <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic mb-3">🔍 Ürün Kıyasla</h1>
        <p class="text-gray-500 font-medium">Aradığın ürünü hangi komşun ne kadara satıyor, kimin puanı daha yüksek anında gör.</p>
    </div>

    <!-- ARAMA BAR -->
    <div class="bg-white p-6 md:p-8 rounded-[3rem] shadow-sm border border-gray-100 flex flex-col md:flex-row gap-4 items-center justify-between mb-12">
        <form method="GET" action="kiyasla.php" class="w-full flex-1 flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
                <i class="fa-solid fa-magnifying-glass absolute left-6 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($sorgu); ?>" placeholder="Ne arıyoruz? (Örn: Domates, Salça, Ekmek)" required class="w-full pl-14 pr-6 py-5 bg-gray-50 rounded-[2rem] outline-none focus:ring-4 focus:ring-amber-500/20 focus:bg-white transition-all font-bold text-gray-700">
            </div>
            
            <div class="shrink-0 flex items-center bg-gray-50 rounded-[2rem] px-4 py-2 border border-gray-100">
                <span class="text-[10px] font-black uppercase text-gray-400 tracking-widest mr-3">Sırala:</span>
                <select name="sirala" onchange="this.form.submit()" class="bg-transparent border-none outline-none font-bold text-indigo-600 text-sm cursor-pointer pr-4 appearance-none">
                    <option value="ucuz" <?php if($siralama == 'ucuz') echo 'selected'; ?>>En Ucuz Fiyat</option>
                    <option value="puan" <?php if($siralama == 'puan') echo 'selected'; ?>>En Yüksek Esnaf Puanı</option>
                </select>
                <i class="fa-solid fa-chevron-down text-indigo-600 text-xs pointer-events-none -ml-2"></i>
            </div>
            
            <button type="submit" class="bg-gray-900 text-white font-black py-5 px-10 rounded-[2rem] uppercase shrink-0 tracking-widest text-[11px] hover:bg-amber-500 transition-colors">
                Bul ve Kıyasla
            </button>
        </form>
    </div>

    <!-- SONUÇLAR -->
    <?php if (!empty($sorgu)): ?>
        <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-6">"<?php echo htmlspecialchars($sorgu); ?>" Arama Sonuçları</h3>
        
        <?php if (count($sonuclar) > 0): ?>
            <div class="space-y-4">
                <?php foreach ($sonuclar as $index => $urun): ?>
                    <div class="bg-white p-6 md:p-8 rounded-[2.5rem] shadow-sm border <?php echo ($index === 0 && $siralama === 'ucuz') ? 'border-green-400 bg-green-50/10' : (($index === 0 && $siralama === 'puan') ? 'border-amber-400 bg-amber-50/10' : 'border-gray-100'); ?> flex flex-col md:flex-row items-center gap-6 hover:shadow-lg transition-all">
                        
                        <!-- Görsel -->
                        <div class="w-32 h-32 bg-gray-50 rounded-[2rem] overflow-hidden shrink-0 flex items-center justify-center border-4 border-white shadow-sm">
                            <?php if(!empty($urun['urun_foto'])): ?>
                                <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fa-solid fa-basket-shopping text-3xl text-gray-200"></i>
                            <?php endif; ?>
                        </div>

                        <!-- Ürün ve Esnaf Bilgisi -->
                        <div class="flex-1 text-center md:text-left">
                            <?php if($index === 0 && $siralama === 'ucuz'): ?>
                                <span class="bg-green-100 text-green-700 font-black text-[10px] px-3 py-1 rounded-full uppercase tracking-widest mb-2 inline-block">✨ En Uygun Fiyat</span>
                            <?php elseif($index === 0 && $siralama === 'puan'): ?>
                                <span class="bg-amber-100 text-amber-700 font-black text-[10px] px-3 py-1 rounded-full uppercase tracking-widest mb-2 inline-block">🏆 En Yüksek Puanlı Esnaf</span>
                            <?php endif; ?>
                            
                            <h4 class="text-2xl font-black text-gray-800 truncate mb-1">
                                <?php echo htmlspecialchars($urun['urun_adi']); ?>
                            </h4>
                            
                            <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="text-indigo-600 font-bold hover:underline mb-2 inline-block uppercase text-xs tracking-widest">
                                🏬 <?php echo htmlspecialchars($urun['dukkan_adi']); ?>
                            </a>
                            
                            <div class="flex items-center justify-center md:justify-start gap-4 mt-2">
                                <span class="text-sm font-medium text-gray-600 bg-gray-100 px-3 py-1 rounded-full text-[10px]">
                                    <span class="text-amber-500">⭐ <?php echo number_format($urun['ortalama_puan'], 1); ?></span>
                                    (<?php echo $urun['toplam_yorum']; ?> Yorum)
                                </span>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                    Satış: <?php echo $urun['toplam_satis']; ?>+
                                </span>
                            </div>
                        </div>

                        <!-- Fiyat ve Sepet -->
                        <div class="text-center md:text-right border-t md:border-t-0 md:border-l border-gray-100 pt-6 md:pt-0 md:pl-8 flex flex-col justify-center items-center md:items-end w-full md:w-auto">
                            <span class="block text-3xl font-black text-gray-900 mb-4"><?php echo number_format($urun['fiyat'], 2); ?> ₺</span>
                            
                            <?php if(!isset($_SESSION['esnaf_id']) && !isset($_SESSION['admin_id'])): ?>
                                <button onclick="sepetKontrol(<?php echo $urun['urun_id']; ?>, <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="bg-indigo-600 w-full md:w-auto text-white px-8 py-4 rounded-2xl text-[10px] uppercase tracking-[0.2em] font-black hover:bg-black transition-all shadow-md">
                                    Sepete At
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-20 bg-white rounded-[3rem] shadow-sm border border-gray-100 flex flex-col items-center justify-center">
                <div class="relative w-48 h-48 mb-8">
                    <!-- Boş Sepet Animasyonu SVG -->
                    <div class="absolute inset-0 bg-gray-50 rounded-full scale-animation z-0"></div>
                    <svg class="relative z-10 w-full h-full p-8 float-animation text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        <path class="text-indigo-400 drop-animation" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-3xl font-black text-gray-800 tracking-tighter mb-4 text-gradient">Hiçbir Sonuç Bulunamadı!</h3>
                <p class="text-gray-500 font-medium text-lg max-w-md mx-auto leading-relaxed">
                    Aradığın <span class="font-bold text-gray-800">"<?php echo htmlspecialchars($sorgu); ?>"</span> mahallemizde henüz satılmıyor. Komşularımıza haber verelim, tezgahlarına koysunlar!
                </p>
                <a href="index.php" class="mt-8 bg-indigo-600/10 text-indigo-600 font-bold px-8 py-4 rounded-full text-sm uppercase tracking-widest hover:bg-indigo-600 hover:text-white transition-all duration-300">
                    Vitrini Gezmeye Devam Et
                </a>
            </div>

            <style>
                .float-animation { animation: float 6s ease-in-out infinite; }
                .scale-animation { animation: pulseBg 3s ease-in-out infinite; }
                .drop-animation { animation: dropTear 2.5s ease-in-out infinite; transform-origin: top; }
                .text-gradient { background: linear-gradient(135deg, #4f46e5 0%, #111827 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
                
                @keyframes float {
                    0% { transform: translateY(0px) rotate(0deg); }
                    50% { transform: translateY(-15px) rotate(3deg); }
                    100% { transform: translateY(0px) rotate(0deg); }
                }
                @keyframes pulseBg {
                    0% { transform: scale(1); opacity: 0.5; }
                    50% { transform: scale(1.1); opacity: 0.2; }
                    100% { transform: scale(1); opacity: 0.5; }
                }
                @keyframes dropTear {
                    0% { transform: scale(0) translateY(0); opacity: 0; }
                    50% { transform: scale(1) translateY(10px); opacity: 1; }
                    100% { transform: scale(0.5) translateY(25px); opacity: 0; }
                }
            </style>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php include 'footer.php'; ?>
