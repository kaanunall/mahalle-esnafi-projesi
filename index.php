<?php 
require_once 'baglan.php'; 
include 'header.php'; 

// --- FİLTRELEME MANTIĞI ---
$secilen_mahalle = $_SESSION['son_secilen_mahalle'] ?? null;
$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null; // Esnaf kontrolü için

// 1. Vitrin Esnafları (Slider için LIMIT 15 yapıldı)
if (!empty($secilen_mahalle)) {
    $esnafSorgu = $db->prepare("SELECT * FROM esnaflar WHERE mahalle = ? ORDER BY toplam_satis DESC LIMIT 15");
    $esnafSorgu->execute([$secilen_mahalle]);
} else {
    $esnafSorgu = $db->query("SELECT * FROM esnaflar ORDER BY toplam_satis DESC LIMIT 15");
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

// 3. Mahalledeki Tüm Ürünler Akışı VE SIRALAMA MANTIĞI
$sirala = $_GET['sirala'] ?? 'varsayilan';
$order_by = "ORDER BY RAND()"; // Varsayılan: Karışık sıralama

if ($sirala === 'fiyat_artan') {
    $order_by = "ORDER BY u.fiyat ASC";
} elseif ($sirala === 'fiyat_azalan') {
    $order_by = "ORDER BY u.fiyat DESC";
} elseif ($sirala === 'puan_azalan') {
    $order_by = "ORDER BY u.ortalama_puan DESC";
}

if (!empty($secilen_mahalle)) {
    $urunlerSorgu = $db->prepare("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                WHERE e.mahalle = ?
                                $order_by");
    $urunlerSorgu->execute([$secilen_mahalle]);
} else {
    $urunlerSorgu = $db->query("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.dukkan_id FROM urunler u 
                                JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                                $order_by");
}
$akistanUrunler = $urunlerSorgu->fetchAll(PDO::FETCH_ASSOC);

$emojiler = [
    'Sarkuteri' => '🥓', 'Ayakkabi' => '👞', 'Pastane' => '🍪',
    'Kitapci' => '📚', 'Cicekci' => '💐', 'Nalbur' => '🧰',
    'Manav' => '🍅', 'Fırın' => '🥖', 'Terzi' => '🧶', 
    'Kasap' => '🥩', 'Kırtasiye' => '📚', 'default' => '🏪'
];
?>

<div id="notification-container" class="fixed top-6 right-6 z-[999] flex flex-col gap-3"></div>

<main class="max-w-6xl mx-auto px-6">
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
                <a href="#dükkanlar" class="bg-gray-900 text-white px-10 py-5 rounded-[2rem] font-bold text-lg hover:bg-indigo-600 transition-all shadow-2xl">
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
                        <a href="urun.php?urun_id=<?php echo $sonUrun['urun_id']; ?>" class="block bg-indigo-50/50 p-6 rounded-3xl border-l-4 border-indigo-500 hover:bg-indigo-100 transition-colors cursor-pointer">
                             <?php if(!empty($sonUrun['urun_foto']) && file_exists('img/urunler/'.$sonUrun['urun_foto'])): ?>
                                <img src="img/urunler/<?php echo $sonUrun['urun_foto']; ?>" class="w-full h-48 object-cover rounded-2xl mb-4 shadow-sm">
                            <?php endif; ?>
                            <p class="handwritten text-3xl text-gray-700 leading-snug">
                                "Komşular, <b><?php echo $sonUrun['urun_adi']; ?></b> geldi! Fiyatı sadece <?php echo number_format($sonUrun['fiyat'], 2); ?> TL."
                            </p>
                        </a>
                        <div class="flex justify-between items-center pt-4">
                            <div class="flex flex-col">
                                <span class="text-[10px] font-black text-gray-400 uppercase tracking-tighter italic mb-1">Stok: <?php echo $sonUrun['stok_miktari']; ?> Adet</span>
                                <div class="flex items-center gap-1 text-[11px] font-black text-gray-800">
                                    <span class="text-amber-500">⭐</span> <?php echo (isset($sonUrun['ortalama_puan']) && $sonUrun['ortalama_puan'] > 0) ? number_format($sonUrun['ortalama_puan'], 1) : 'Yeni'; ?>
                                </div>
                            </div>
                            
                            <?php if(!$giren_esnaf_id): ?>
                            <button onclick="sepeteEkleAJAX(<?php echo $sonUrun['urun_id']; ?>, '<?php echo addslashes($sonUrun['urun_adi']); ?>', <?php echo $sonUrun['ayirt_edilebilir'] ?? 0; ?>)" class="flex items-center gap-2 bg-indigo-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:scale-105 transition-all shadow-lg">
                                <span id="badge-<?php echo $sonUrun['urun_id']; ?>" class="bg-white text-indigo-600 px-2 py-0.5 rounded-lg text-xs <?php echo isset($_SESSION['sepet'][$sonUrun['urun_id']]) ? 'flex' : 'hidden'; ?>">
                                    <?php echo $_SESSION['sepet'][$sonUrun['urun_id']]['adet'] ?? 0; ?>
                                </span>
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

    <section id="dükkanlar" class="mt-48 relative">
        <h2 class="absolute -top-24 left-0 text-[10rem] font-black text-gray-200/20 -z-10 select-none tracking-tighter uppercase">
            <?php echo !empty($secilen_mahalle) ? $secilen_mahalle : "KEŞFET"; ?>
        </h2>
        
        <div class="relative group">
            <button onclick="scrollDukkanlar('left')" class="absolute -left-5 md:-left-8 top-1/2 -translate-y-1/2 z-20 w-14 h-14 bg-white border border-gray-100 rounded-full shadow-xl flex items-center justify-center text-gray-800 hover:text-indigo-600 hover:scale-110 transition-all opacity-0 group-hover:opacity-100 hidden md:flex">
                <i class="fa-solid fa-chevron-left text-xl"></i>
            </button>

            <div id="dukkan-slider" class="flex gap-16 overflow-x-auto hide-scrollbar snap-x snap-mandatory py-6 px-2" style="scroll-behavior: smooth;">
                <?php if(!empty($vitrinEsnaflar)): ?>
                    <?php 
                    $count = 0;
                    foreach($vitrinEsnaflar as $esnaf): 
                        $count++;
                        $styles = [['bg' => 'bg-indigo-50', 'border' => 'border-indigo-100', 'text' => 'text-indigo-400', 'rot' => 'rotate-3'], ['bg' => 'bg-amber-50', 'border' => 'border-amber-100', 'text' => 'text-amber-500', 'rot' => '-rotate-3'], ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-100', 'text' => 'text-emerald-500', 'rot' => 'rotate-6']];
                        $s = $styles[($count-1) % 3];
                        $emoji = $emojiler[$esnaf['esnaf_tipi']] ?? $emojiler['default'];
                    ?>
                    <div class="relative group shrink-0 w-full md:w-[calc(33.333%-42.66px)] snap-center h-full flex flex-col">
                        <div class="absolute -inset-2 <?php echo $s['bg']; ?> rounded-[4rem] <?php echo $s['rot']; ?> group-hover:rotate-1 transition-transform border-2 border-dashed <?php echo $s['border']; ?>"></div>
                        <div class="relative bg-white p-10 rounded-[3rem] shadow-sm flex flex-col items-center text-center h-full w-full">
                            <div class="w-24 h-24 mb-4 transform group-hover:scale-110 transition-transform flex items-center justify-center rounded-3xl overflow-hidden bg-gray-50 shrink-0">
                                <?php if(!empty($esnaf['dukkan_logo']) && file_exists('img/dukkanlar/'.$esnaf['dukkan_logo'])): ?>
                                    <img src="img/dukkanlar/<?php echo $esnaf['dukkan_logo']; ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-6xl"><?php echo $emoji; ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-2xl font-black text-gray-800 tracking-tighter uppercase italic"><?php echo $esnaf['dukkan_adi']; ?></h3>
                            <p class="handwritten text-2xl <?php echo $s['text']; ?> mt-2"><?php echo $esnaf['esnaf_tipi']; ?></p>
                            <div class="flex-grow"></div>
                            <a href="dukkan.php?dukkan_id=<?php echo $esnaf['dukkan_id']; ?>" class="mt-8 text-[10px] font-black uppercase tracking-[0.2em] text-gray-300 hover:text-indigo-600 transition">İncele →</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <button onclick="scrollDukkanlar('right')" class="absolute -right-5 md:-right-8 top-1/2 -translate-y-1/2 z-20 w-14 h-14 bg-white border border-gray-100 rounded-full shadow-xl flex items-center justify-center text-gray-800 hover:text-indigo-600 hover:scale-110 transition-all opacity-0 group-hover:opacity-100 hidden md:flex">
                <i class="fa-solid fa-chevron-right text-xl"></i>
            </button>
        </div>
    </section>

    <section class="mt-48 mb-20">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
            <div>
                <p class="text-indigo-600 font-black uppercase tracking-widest text-[10px] mb-2">Taze ve Yerinden</p>
                <h3 class="text-4xl font-black text-gray-900 tracking-tighter">Mahallende <span class="handwritten text-5xl text-indigo-600">Neler Var?</span></h3>
            </div>
            
            <div class="relative shrink-0 md:mb-2 z-10">
                <form method="GET" action="index.php" id="siralaForm">
                    <select name="sirala" onchange="document.getElementById('siralaForm').submit();" class="bg-white border border-gray-100 text-gray-700 font-black text-[10px] uppercase tracking-widest py-3 pl-5 pr-10 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer shadow-sm transition-all hover:bg-gray-50 appearance-none w-full md:w-auto">
                        <option value="varsayilan" <?php echo ($sirala == 'varsayilan') ? 'selected' : ''; ?>>🎲 Karışık Göster</option>
                        <option value="fiyat_artan" <?php echo ($sirala == 'fiyat_artan') ? 'selected' : ''; ?>>📉 Fiyat: Artan</option>
                        <option value="fiyat_azalan" <?php echo ($sirala == 'fiyat_azalan') ? 'selected' : ''; ?>>📈 Fiyat: Azalan</option>
                        <option value="puan_azalan" <?php echo ($sirala == 'puan_azalan') ? 'selected' : ''; ?>>⭐ En Çok Puan</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
            <?php if(!empty($akistanUrunler)): ?>
                <?php foreach($akistanUrunler as $urun): ?>
                <div class="group bg-white border border-gray-100 p-5 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    
                    <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block relative aspect-square mb-5 bg-gray-50 rounded-[2rem] flex items-center justify-center overflow-hidden">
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
                    </a>

                    <div class="px-2">
                        <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="hover:text-indigo-600 transition-colors">
                            <p class="text-[9px] font-black text-indigo-500 uppercase tracking-widest mb-1"><?php echo $urun['dukkan_adi']; ?></p>
                        </a>
                        
                        <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block hover:text-indigo-600 transition">
                            <h4 class="font-bold text-gray-800 text-lg leading-tight mb-4 truncate"><?php echo $urun['urun_adi']; ?></h4>
                        </a>
                        
                        <div class="flex items-center justify-between">
                            <div class="flex flex-col">
                                <span class="text-[10px] text-gray-400 font-bold italic uppercase mb-1"><?php echo $urun['tazelik_gunu'] ?? ''; ?></span>
                                <div class="flex items-center gap-1 text-[11px] font-black text-gray-800">
                                    <span class="text-amber-500">⭐</span> <?php echo (isset($urun['ortalama_puan']) && $urun['ortalama_puan'] > 0) ? number_format($urun['ortalama_puan'], 1) : 'Yeni'; ?>
                                </div>
                            </div>
                            
                            <?php if(!$giren_esnaf_id): ?>
                            <button onclick="sepeteEkleAJAX(<?php echo $urun['urun_id']; ?>, '<?php echo addslashes($urun['urun_adi']); ?>', <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="w-10 h-10 bg-gray-900 text-white rounded-2xl flex items-center justify-center hover:bg-indigo-600 transition-all shadow-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                                </svg>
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

<script>
let secilenUrunId = null;
let secilenUrunAdi = "";

// BURASI EKLENDİ: OKLAR İÇİN KAYDIRMA FONKSİYONU
function scrollDukkanlar(direction) {
    const slider = document.getElementById('dukkan-slider');
    const card = slider.querySelector('.shrink-0');
    if (card) {
        const scrollAmount = card.offsetWidth + 64; 
        if (direction === 'left') {
            slider.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        } else {
            slider.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }
    }
}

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

// BU KISIM GÜVENLİ POST İSTEĞİ (BUNA DOKUNULMADI!)
function sepeteEkleAJAX(urunId, urunAdi, ayirtDurum, tip = 'normal') {
    if (ayirtDurum == 1 && tip === 'normal') {
        secilenUrunId = urunId;
        secilenUrunAdi = urunAdi;
        const popup = document.getElementById('ayirt-popup');
        const box = document.getElementById('popup-box');
        if(popup && box) {
            popup.classList.remove('hidden');
            setTimeout(() => {
                box.classList.remove('scale-90', 'opacity-0');
                box.classList.add('scale-100', 'opacity-100');
            }, 10);
            return; 
        }
    }

    const formData = new FormData();
    formData.append('sepet_ekle', urunId);
    formData.append('tip', tip);
    formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');

    fetch('islem.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => {
        const badges = document.querySelectorAll('#badge-' + urunId);
        badges.forEach(badge => {
            let currentCount = parseInt(badge.innerText) || 0;
            badge.innerText = currentCount + 1;
            badge.classList.remove('hidden');
            badge.classList.add('flex');
            badge.style.transform = "scale(1.4)";
            setTimeout(() => { badge.style.transform = "scale(1)"; }, 200);
        });

        const headerSepetBadge = document.getElementById('sepet-toplam-adet');
        if (headerSepetBadge) {
            let currentTotal = parseInt(headerSepetBadge.innerText) || 0;
            headerSepetBadge.innerText = currentTotal + 1;
            headerSepetBadge.classList.remove('hidden');
            headerSepetBadge.classList.add('flex');
            headerSepetBadge.style.transform = "scale(1.6)";
            setTimeout(() => { headerSepetBadge.style.transform = "scale(1)"; }, 300);
        }
        showNotification(urunAdi + ' sepete eklendi!');
    })
    .catch(error => console.error('Hata:', error));
}

function sepetiOnayla(tip) {
    if(secilenUrunId) {
        sepeteEkleAJAX(secilenUrunId, secilenUrunAdi, 0, tip);
        popupKapat();
    }
}

function popupKapat() {
    const popup = document.getElementById('ayirt-popup');
    const box = document.getElementById('popup-box');
    if(box) box.classList.add('scale-90', 'opacity-0');
    setTimeout(() => { if(popup) popup.classList.add('hidden'); }, 300);
}
</script>

<style>
@keyframes fade-in-right { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
.animate-fade-in-right { animation: fade-in-right 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
</style>

<?php include 'footer.php'; ?>