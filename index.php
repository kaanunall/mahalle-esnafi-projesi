<?php 
require_once 'baglan.php'; 
include 'header.php'; 

// --- FİLTRELEME MANTIĞI ---
$secilen_mahalle = $_SESSION['son_secilen_mahalle'] ?? null;
$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null;

// 1. Dükkanlar (Kayar Liste İçin Tümünü Çekiyoruz)
if (!empty($secilen_mahalle)) {
    $esnafSorgu = $db->prepare("SELECT * FROM esnaflar WHERE mahalle = ? ORDER BY toplam_satis DESC");
    $esnafSorgu->execute([$secilen_mahalle]);
} else {
    $esnafSorgu = $db->query("SELECT * FROM esnaflar ORDER BY toplam_satis DESC");
}
$vitrinEsnaflar = $esnafSorgu->fetchAll(PDO::FETCH_ASSOC);

// 2. En Son Eklenen Ürün
if (!empty($secilen_mahalle)) {
    $sonUrunSorgu = $db->prepare("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id, e.dukkan_logo FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                WHERE e.mahalle = ?
                                ORDER BY u.urun_id DESC LIMIT 1");
    $sonUrunSorgu->execute([$secilen_mahalle]);
} else {
    $sonUrunSorgu = $db->query("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id, e.dukkan_logo FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                ORDER BY u.urun_id DESC LIMIT 1");
}
$sonUrun = $sonUrunSorgu->fetch(PDO::FETCH_ASSOC);

// 3. Mahalledeki Tüm Ürünler Akışı
if (!empty($secilen_mahalle)) {
    $urunlerSorgu = $db->prepare("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                WHERE e.mahalle = ?
                                ORDER BY RAND()");
    $urunlerSorgu->execute([$secilen_mahalle]);
} else {
    $urunlerSorgu = $db->query("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                ORDER BY RAND()");
}
$akistanUrunler = $urunlerSorgu->fetchAll(PDO::FETCH_ASSOC);

$emojiler = [
    'Sarkuteri' => '🥓', 'Ayakkabi' => '👞', 'Pastane' => '🍪',
    'Kitapci' => '📚', 'Cicekci' => '💐', 'Nalbur' => '🧰',
    'Manav' => '🍅', 'Fırın' => '🥖', 'Terzi' => '🧶', 
    'Kasap' => '🥩', 'Kırtasiye' => '📚', 'default' => '🏪'
];
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<div id="notification-container" class="fixed top-6 right-6 z-[999] flex flex-col gap-3"></div>

<main class="max-w-6xl mx-auto px-6 overflow-x-hidden">
    <section class="flex flex-col md:flex-row items-center gap-12 py-10">
        <div class="flex-1 space-y-8">
            <div class="inline-flex items-center gap-2 bg-amber-50 text-amber-700 px-4 py-2 rounded-2xl border border-amber-100">
                <span class="text-lg">👋</span>
                <span class="text-[10px] font-black uppercase tracking-widest leading-none">
                    <?php echo isset($_SESSION['ad_soyad']) ? "Hoş geldin, " . explode(' ', $_SESSION['ad_soyad'])[0] . "!" : "Hoş geldin komşu!"; ?>
                </span>
            </div>
            
            <h1 class="text-5xl md:text-7xl font-extrabold text-gray-900 leading-tight tracking-tighter">
                esnafım. <br> <span class="text-indigo-600 handwritten text-6xl md:text-8xl">çevrimiçi!</span>
            </h1>
            
            <p class="text-gray-500 text-lg leading-relaxed max-w-md font-medium">
                Süpermarketler değil, mahallemiz kazansın. Komşun senin için en tazesini ayırsın.
            </p>

            <div class="flex flex-wrap gap-5 pt-4">
                <a href="#dukkanlar-section" class="bg-gray-900 text-white px-10 py-5 rounded-[2rem] font-bold text-lg hover:bg-indigo-600 transition-all shadow-2xl">
                    Dükkanları Gez
                </a>
            </div>
        </div>

        <div class="flex-1 relative">
            <div class="note-card bg-white p-10 rotate-2 hover:rotate-0 transition-transform duration-500 border border-gray-100 shadow-sm rounded-br-[40px]">
                <?php if($sonUrun): ?>
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-indigo-100 rounded-full flex items-center justify-center text-2xl overflow-hidden border-2 border-white shadow-sm">
                            <?php if(!empty($sonUrun['dukkan_logo']) && file_exists('img/dukkanlar/'.$sonUrun['dukkan_logo'])): ?>
                                <img src="img/dukkanlar/<?php echo $sonUrun['dukkan_logo']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?php echo $emojiler[$sonUrun['esnaf_tipi']] ?? '✨'; ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="dukkan.php?dukkan_id=<?php echo $sonUrun['dukkan_id']; ?>" class="group">
                                <h4 class="font-black text-xl tracking-tight uppercase group-hover:text-indigo-600 transition"><?php echo $sonUrun['dukkan_adi']; ?></h4>
                                <p class="text-[10px] text-indigo-500 font-black uppercase tracking-widest underline decoration-2 underline-offset-4">Dükkanı Gör →</p>
                            </a>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="bg-indigo-50/50 p-6 rounded-3xl border-l-4 border-indigo-500">
                             <?php if(!empty($sonUrun['urun_foto']) && file_exists('img/urunler/'.$sonUrun['urun_foto'])): ?>
                                <img src="img/urunler/<?php echo $sonUrun['urun_foto']; ?>" class="w-full h-48 object-cover rounded-2xl mb-4 shadow-sm">
                            <?php endif; ?>
                            <p class="handwritten text-3xl text-gray-700 leading-snug">
                                "Komşular, <b><?php echo $sonUrun['urun_adi']; ?></b> geldi! Fiyatı sadece <?php echo number_format($sonUrun['fiyat'], 2); ?> TL."
                            </p>
                        </div>
                        <div class="flex justify-between items-center pt-4">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-tighter italic">Stok: <?php echo $sonUrun['stok_miktari']; ?> Adet</span>
                            <?php if(!$giren_esnaf_id): ?>
                            <button onclick="sepeteEkleAJAX(<?php echo $sonUrun['urun_id']; ?>, '<?php echo addslashes($sonUrun['urun_adi']); ?>', <?php echo $sonUrun['ayirt_edilebilir'] ?? 0; ?>)" class="flex items-center gap-2 bg-indigo-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:scale-105 transition-all shadow-lg">
                                Hemen Al! →
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="handwritten text-2xl text-gray-400">Bu mahallede henüz paylaşım yapan esnafımız olmadı.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="dukkanlar-section" class="mt-48 relative">
        <div class="flex items-center justify-between mb-10">
            <h2 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">
                <?php echo !empty($secilen_mahalle) ? $secilen_mahalle . " Esnafları" : "Tüm Esnaflar"; ?>
            </h2>
            <div class="flex gap-2">
                <button class="swiper-prev-btn w-12 h-12 rounded-full border-2 border-gray-200 flex items-center justify-center hover:bg-gray-900 hover:text-white transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button class="swiper-next-btn w-12 h-12 rounded-full border-2 border-gray-200 flex items-center justify-center hover:bg-gray-900 hover:text-white transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        <div class="swiper dukkanSwiper !pb-20">
            <div class="swiper-wrapper">
                <?php if(!empty($vitrinEsnaflar)): ?>
                    <?php 
                    $count = 0;
                    foreach($vitrinEsnaflar as $esnaf): 
                        $count++;
                        $styles = [['bg' => 'bg-indigo-50', 'border' => 'border-indigo-100', 'text' => 'text-indigo-400', 'rot' => 'rotate-3'], ['bg' => 'bg-amber-50', 'border' => 'border-amber-100', 'text' => 'text-amber-500', 'rot' => '-rotate-3'], ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-100', 'text' => 'text-emerald-500', 'rot' => 'rotate-6']];
                        $s = $styles[($count-1) % 3];
                        $emoji = $emojiler[$esnaf['esnaf_tipi']] ?? $emojiler['default'];
                    ?>
                    <div class="swiper-slide px-4">
                        <div class="relative group h-full">
                            <div class="absolute -inset-2 <?php echo $s['bg']; ?> rounded-[4rem] <?php echo $s['rot']; ?> group-hover:rotate-1 transition-transform border-2 border-dashed <?php echo $s['border']; ?>"></div>
                            <div class="relative bg-white p-10 rounded-[3rem] shadow-sm flex flex-col items-center text-center h-full">
                                <div class="w-24 h-24 mb-4 transform group-hover:scale-110 transition-transform flex items-center justify-center rounded-3xl overflow-hidden bg-gray-50 border border-gray-100">
                                    <?php if(!empty($esnaf['dukkan_logo']) && file_exists('img/dukkanlar/'.$esnaf['dukkan_logo'])): ?>
                                        <img src="img/dukkanlar/<?php echo $esnaf['dukkan_logo']; ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <span class="text-6xl"><?php echo $emoji; ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-2xl font-black text-gray-800 tracking-tighter uppercase italic line-clamp-1"><?php echo $esnaf['dukkan_adi']; ?></h3>
                                <p class="handwritten text-2xl <?php echo $s['text']; ?> mt-2"><?php echo $esnaf['esnaf_tipi']; ?></p>
                                <a href="dukkan.php?dukkan_id=<?php echo $esnaf['dukkan_id']; ?>" class="mt-8 text-[10px] font-black uppercase tracking-[0.2em] text-gray-300 hover:text-indigo-600 transition">İncele →</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="swiper-pagination !-bottom-2"></div>
        </div>
    </section>

    <section class="mt-32 mb-20">
        <div class="flex items-end justify-between mb-12">
            <div>
                <p class="text-indigo-600 font-black uppercase tracking-widest text-[10px] mb-2">Taze ve Yerinden</p>
                <h3 class="text-4xl font-black text-gray-900 tracking-tighter">Mahallende <span class="handwritten text-5xl text-indigo-600">Neler Var?</span></h3>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
            <?php if(!empty($akistanUrunler)): ?>
                <?php foreach($akistanUrunler as $urun): ?>
                <div class="group bg-white border border-gray-100 p-5 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    <div class="relative aspect-square mb-5 bg-gray-50 rounded-[2rem] flex items-center justify-center overflow-hidden">
                        <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                            <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                        <?php else: ?>
                            <span class="text-5xl transform group-hover:scale-125 transition-transform duration-500"><?php echo $emojiler[$urun['esnaf_tipi']] ?? '📦'; ?></span>
                        <?php endif; ?>

                        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm border border-gray-50">
                            <span class="text-xs font-black text-gray-900"><?php echo number_format($urun['fiyat'], 2); ?> TL</span>
                        </div>

                        <?php if(!$giren_esnaf_id): ?>
                        <div id="badge-<?php echo $urun['urun_id']; ?>" class="absolute bottom-3 left-3 bg-indigo-600 text-white w-8 h-8 rounded-full flex items-center justify-center text-xs font-black shadow-lg animate-bounce <?php echo isset($_SESSION['sepet'][$urun['urun_id']]) ? 'flex' : 'hidden'; ?>">
                            <?php echo $_SESSION['sepet'][$urun['urun_id']]['adet'] ?? 0; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="px-2">
                        <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="hover:text-indigo-600 transition-colors">
                            <p class="text-[9px] font-black text-indigo-500 uppercase tracking-widest mb-1"><?php echo $urun['dukkan_adi']; ?></p>
                        </a>
                        <h4 class="font-bold text-gray-800 text-lg leading-tight mb-4 truncate"><?php echo $urun['urun_adi']; ?></h4>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] text-gray-400 font-bold italic uppercase"><?php echo $urun['tazelik_gunu']; ?></span>
                            <?php if(!$giren_esnaf_id): ?>
                            <button onclick="sepeteEkleAJAX(<?php echo $urun['urun_id']; ?>, '<?php echo addslashes($urun['urun_adi']); ?>', <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="w-10 h-10 bg-gray-900 text-white rounded-2xl flex items-center justify-center hover:bg-indigo-600 transition-all shadow-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" /></svg>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
    const swiper = new Swiper('.dukkanSwiper', {
        slidesPerView: 1,
        spaceBetween: 20,
        loop: false,
        grabCursor: true,
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
            dynamicBullets: true,
        },
        navigation: {
            nextEl: '.swiper-next-btn',
            prevEl: '.swiper-prev-btn',
        },
        breakpoints: {
            640: { slidesPerView: 2 },
            1024: { slidesPerView: 3, spaceBetween: 40 }
        }
    });

    // --- AJAX Sepet Fonksiyonları ---
    function showNotification(mesaj) {
        const container = document.getElementById('notification-container');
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

    function sepeteEkleAJAX(urunId, urunAdi, ayirtDurum, tip = 'normal') {
        fetch(`islem.php?sepet_ekle=${urunId}&tip=${tip}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            const badges = document.querySelectorAll('#badge-' + urunId);
            badges.forEach(badge => {
                let currentCount = parseInt(badge.innerText) || 0;
                badge.innerText = currentCount + 1;
                badge.classList.remove('hidden');
                badge.classList.add('flex');
            });
            showNotification(urunAdi + ' sepete eklendi!');
        })
        .catch(error => console.error('Hata:', error));
    }
</script>

<style>
    @keyframes fade-in-right { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
    .animate-fade-in-right { animation: fade-in-right 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
    
    /* Swiper Özel Tasarımı */
    .swiper-pagination-bullet-active { background: #4f46e5 !important; }
    .swiper-button-disabled { opacity: 0.3; cursor: not-allowed; }
</style>

<?php include 'footer.php'; ?>