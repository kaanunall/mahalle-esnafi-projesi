<?php
ob_start();
require_once 'baglan.php';
include 'header.php'; // Session hatası yok, her şey güvenli

// Gelen Arama ve Sıralama Verileri
$sorgu = $_GET['q'] ?? '';
$siralama = $_GET['sirala'] ?? 'ucuz'; // Varsayılan: ucuz (En düşük fiyat)

$sonuclar = [];
$en_ucuz_fiyat = 999999;
$en_yuksek_puan = 0;

$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null;
$giren_admin_id = $_SESSION['admin_id'] ?? null;

if (!empty($sorgu)) {
    // Güvenli arama kelimesi oluşturma
    $q = '%' . trim(htmlspecialchars($sorgu)) . '%';
    
    // Sıralama mantığı (DÜZELTİLDİ: Artık e.ortalama_puan değil, u.ortalama_puan kullanılıyor)
    $order_by = 'u.fiyat ASC'; 
    if ($siralama === 'puan') {
        $order_by = 'u.ortalama_puan DESC, u.fiyat ASC';
    } elseif ($siralama === 'yeni') {
        $order_by = 'u.urun_id DESC';
    }
    
    // SQL Sorgusu
    $sql = "SELECT u.*, u.ortalama_puan AS urun_puan, e.dukkan_adi, e.ortalama_puan as dukkan_puan, e.toplam_yorum, e.mahalle, e.esnaf_tipi 
            FROM urunler u 
            JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
            WHERE u.urun_adi LIKE ? 
            ORDER BY $order_by";
            
    $stmt = $db->prepare($sql);
    $stmt->execute([$q]);
    $sonuclar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kıyaslama için en iyi değerleri bulma (Rozetler için)
    foreach ($sonuclar as $urun) {
        if ($urun['fiyat'] < $en_ucuz_fiyat) $en_ucuz_fiyat = $urun['fiyat'];
        if ($urun['urun_puan'] > $en_yuksek_puan) $en_yuksek_puan = $urun['urun_puan'];
    }
}
?>

<main class="max-w-6xl mx-auto px-6 py-12 min-h-screen">
    
    <div class="bg-gray-900 rounded-[3rem] p-10 md:p-14 mb-12 shadow-2xl relative overflow-hidden">
        <div class="absolute top-0 right-0 opacity-10 transform translate-x-10 -translate-y-10">
            <i class="fa-solid fa-scale-balanced text-[15rem]"></i>
        </div>
        
        <div class="relative z-10">
            <h1 class="text-4xl md:text-5xl font-black text-white tracking-tighter uppercase italic mb-4">Mahallede Kıyasla 🔍</h1>
            <p class="text-gray-400 font-medium mb-10 max-w-2xl text-lg">Aradığın ürünü kim daha ucuza satıyor? Kimin puanı daha yüksek? Komşularının tezgahlarını anında karşılaştır.</p>
            
            <form method="GET" action="kiyasla.php" class="flex flex-col md:flex-row gap-4 max-w-4xl">
                <div class="flex-1 relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-6 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></i>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($sorgu); ?>" placeholder="Örn: Domates, Salça, Ekmek..." required class="w-full pl-16 pr-6 py-6 bg-white rounded-3xl outline-none focus:ring-4 focus:ring-indigo-500/50 transition-all font-bold text-gray-800 text-lg shadow-inner">
                </div>
                
                <div class="shrink-0 relative">
                    <select name="sirala" onchange="this.form.submit()" class="h-full w-full md:w-auto px-8 py-6 bg-white/10 text-white border border-white/20 rounded-3xl outline-none font-bold appearance-none cursor-pointer hover:bg-white/20 transition-all">
                        <option value="ucuz" class="text-gray-900" <?php if($siralama == 'ucuz') echo 'selected'; ?>>En Uygun Fiyat</option>
                        <option value="puan" class="text-gray-900" <?php if($siralama == 'puan') echo 'selected'; ?>>En Yüksek Puan</option>
                        <option value="yeni" class="text-gray-900" <?php if($siralama == 'yeni') echo 'selected'; ?>>En Yeni Eklenenler</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-6 top-1/2 -translate-y-1/2 text-white pointer-events-none"></i>
                </div>
                
                <button type="submit" class="bg-indigo-600 text-white font-black py-6 px-10 rounded-3xl uppercase tracking-widest text-sm hover:bg-indigo-500 transition-all shadow-xl hover:-translate-y-1">
                    Bul Getir
                </button>
            </form>
        </div>
    </div>

    <?php if (!empty($sorgu)): ?>
        <div class="mb-8 flex items-center justify-between">
            <h3 class="font-black text-2xl text-gray-800 tracking-tighter">
                "<span class="text-indigo-600"><?php echo htmlspecialchars($sorgu); ?></span>" için <?php echo count($sonuclar); ?> sonuç bulundu
            </h3>
        </div>
        
        <?php if (count($sonuclar) > 0): ?>
            <div class="space-y-6">
                <?php foreach ($sonuclar as $index => $urun): ?>
                    <?php 
                        // Rozet (Badge) Mantığı (DÜZELTİLDİ: u.ortalama_puan kullanılarak rozet veriliyor)
                        $rozet_html = '';
                        $border_class = 'border-gray-100';
                        $bg_class = 'bg-white';

                        if ($urun['fiyat'] == $en_ucuz_fiyat && $siralama == 'ucuz') {
                            $rozet_html = '<div class="absolute -top-3 -left-3 bg-green-500 text-white text-[10px] font-black uppercase tracking-widest px-4 py-2 rounded-full shadow-lg border-2 border-white z-10">💰 En Ucuz</div>';
                            $border_class = 'border-green-200';
                            $bg_class = 'bg-green-50/30';
                        } elseif ($urun['urun_puan'] == $en_yuksek_puan && $en_yuksek_puan > 0 && $siralama == 'puan') {
                            $rozet_html = '<div class="absolute -top-3 -left-3 bg-amber-500 text-white text-[10px] font-black uppercase tracking-widest px-4 py-2 rounded-full shadow-lg border-2 border-white z-10">⭐ Esnaf Tavsiyesi</div>';
                            $border_class = 'border-amber-200';
                            $bg_class = 'bg-amber-50/30';
                        }
                    ?>
                    
                    <div class="card-entrance relative <?php echo $bg_class; ?> p-6 md:p-8 rounded-[2.5rem] shadow-sm hover:shadow-xl transition-all duration-300 border <?php echo $border_class; ?> flex flex-col md:flex-row items-center gap-8 group" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                        <?php echo $rozet_html; ?>
                        
                        <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block w-40 h-40 bg-gray-50 rounded-[2rem] overflow-hidden shrink-0 flex items-center justify-center border-4 border-white shadow-md relative cursor-pointer">
                            <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                                <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                            <?php else: ?>
                                <i class="fa-solid fa-box-open text-5xl text-gray-300 group-hover:scale-110 transition-transform duration-500"></i>
                            <?php endif; ?>
                            
                            <?php if(!empty($urun['tazelik_gunu'])): ?>
                                <div class="absolute bottom-2 right-2 bg-white/90 backdrop-blur text-[9px] font-black uppercase px-2 py-1 rounded-md text-gray-800">
                                    <?php echo $urun['tazelik_gunu']; ?>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="flex-1 text-center md:text-left">
                            <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="inline-flex items-center gap-2 text-indigo-600 font-black hover:text-gray-900 transition mb-2 bg-indigo-50 px-3 py-1 rounded-lg text-xs uppercase tracking-widest">
                                <i class="fa-solid fa-store"></i> <?php echo htmlspecialchars($urun['dukkan_adi']); ?>
                            </a>
                            
                            <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block">
                                <h4 class="text-3xl font-black text-gray-900 mb-2 tracking-tight group-hover:text-indigo-600 transition-colors cursor-pointer">
                                    <?php echo htmlspecialchars($urun['urun_adi']); ?>
                                </h4>
                            </a>
                            
                            <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 mt-4">
                                <div class="flex items-center gap-1.5 bg-gray-50 px-3 py-1.5 rounded-xl border border-gray-100">
                                    <span class="text-amber-400 text-sm">⭐</span>
                                    <span class="font-black text-gray-800 text-sm"><?php echo (isset($urun['urun_puan']) && $urun['urun_puan'] > 0) ? number_format($urun['urun_puan'], 1) : 'Yeni'; ?></span>
                                </div>
                                <div class="flex items-center gap-1.5 bg-gray-50 px-3 py-1.5 rounded-xl border border-gray-100">
                                    <i class="fa-solid fa-location-dot text-gray-400 text-xs"></i>
                                    <span class="font-bold text-gray-600 text-[11px] uppercase"><?php echo $urun['mahalle']; ?> Mah.</span>
                                </div>
                                <div class="flex items-center gap-1.5 bg-gray-50 px-3 py-1.5 rounded-xl border border-gray-100">
                                    <span class="font-bold text-gray-600 text-[11px] uppercase">Stok: <?php echo $urun['stok_miktari']; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="w-full md:w-auto text-center md:text-right border-t md:border-t-0 md:border-l border-gray-100 pt-6 md:pt-0 md:pl-8 flex flex-col justify-center items-center md:items-end">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Satış Fiyatı</span>
                            <span class="block text-4xl font-black text-gray-900 mb-6"><?php echo number_format($urun['fiyat'], 2); ?> <span class="text-xl text-gray-400">₺</span></span>
                            
                            <?php if(!$giren_esnaf_id && !$giren_admin_id): ?>
                                <button onclick="sepetKontrol(<?php echo $urun['urun_id']; ?>, <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="bg-gray-900 w-full md:w-auto text-white px-8 py-4 rounded-2xl text-[11px] uppercase tracking-[0.2em] font-black hover:bg-indigo-600 transition-all shadow-xl hover:-translate-y-1">
                                    Sepete At
                                </button>
                            <?php else: ?>
                                <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="bg-gray-100 w-full md:w-auto text-gray-600 px-8 py-4 rounded-2xl text-[11px] uppercase tracking-[0.2em] font-black hover:bg-gray-200 transition-all">
                                    Dükkana Git
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        <?php else: ?>
            <div class="text-center py-20 flex flex-col items-center justify-center">
                <div class="relative w-48 h-48 mb-8 mx-auto flex justify-center items-center">
                    <div class="absolute inset-0 bg-indigo-50/50 rounded-full scale-animation z-0"></div>
                    <svg class="relative z-10 w-full h-full p-8 float-animation text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        <path class="text-indigo-400 drop-animation" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-3xl font-black text-gray-800 tracking-tighter mb-4 text-gradient">Hiçbir Sonuç Bulunamadı!</h3>
                <p class="text-gray-500 font-medium text-lg max-w-md mx-auto leading-relaxed">
                    Mahallede <span class="font-bold text-gray-800">"<?php echo htmlspecialchars($sorgu); ?>"</span> bulamadık. Komşularımıza haber verelim de tezgahlarına koysunlar!
                </p>
                <a href="index.php" class="mt-8 bg-indigo-600/10 text-indigo-600 font-bold px-8 py-4 rounded-full text-sm uppercase tracking-widest hover:bg-indigo-600 hover:text-white transition-all duration-300">
                    Vitrini Gezmeye Devam Et
                </a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center py-20 opacity-50">
            <i class="fa-solid fa-arrow-up text-4xl text-gray-300 mb-4 block animate-bounce"></i>
            <p class="text-gray-400 font-black uppercase tracking-widest">Kıyaslamak istediğin ürünü yukarıdan ara.</p>
        </div>
    <?php endif; ?>

</main>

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

    .card-entrance {
        opacity: 0;
        transform: translateY(30px);
        animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    
    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<?php include 'footer.php'; ?>