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

// Yorumları Çek
$yorum_sor = $db->prepare("SELECT y.*, k.ad_soyad FROM dukkan_yorumlar y JOIN kullanici_giris k ON y.user_id = k.user_id WHERE y.dukkan_id = ? ORDER BY y.tarih DESC");
$yorum_sor->execute([$id_al]);
$yorumlar = $yorum_sor->fetchAll(PDO::FETCH_ASSOC);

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
                
                <div class="bg-gray-50/50 p-6 rounded-3xl border-l-4 border-indigo-500 max-w-2xl mb-6">
                    <p class="text-gray-600 font-medium leading-relaxed italic">
                        "<?php echo nl2br(htmlspecialchars($dukkan['dukkan_aciklama'] ?? 'Mahallemize en taze ürünleri sunmak için buradayız. Her zaman bekleriz!')); ?>"
                    </p>
                </div>

                <div class="flex gap-8 items-center bg-white p-4 rounded-2xl shadow-sm inline-flex border border-gray-100">
                    <div class="text-center">
                        <span class="block text-3xl font-black text-indigo-600 mb-1"><?php echo $dukkan['toplam_satis']; ?>+</span>
                        <span class="text-[10px] text-gray-400 font-bold tracking-widest uppercase">Toplam Satış</span>
                    </div>
                    <div class="w-px h-12 bg-gray-100"></div>
                    <div class="text-center">
                        <span class="block text-3xl font-black text-amber-500 mb-1">⭐ <?php echo number_format($dukkan['ortalama_puan'], 1); ?></span>
                        <span class="text-[10px] text-gray-400 font-bold tracking-widest uppercase"><?php echo $dukkan['toplam_yorum']; ?> Yorum</span>
                    </div>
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

    <!-- YORUMLAR BÖLÜMÜ -->
    <div class="mt-20">
        <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic mb-8">Müşteri Değerlendirmeleri</h3>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-1">
                <div class="bg-white p-8 rounded-[3rem] shadow-sm border border-gray-100 sticky top-10">
                    <h4 class="font-black text-xl mb-4 text-gray-800 tracking-tighter">Esnafı Değerlendir</h4>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="islem.php" method="POST" class="space-y-4">
                            <input type="hidden" name="dukkan_id" value="<?php echo $id_al; ?>">
                            <select name="puan" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none font-semibold text-gray-600">
                                <option value="5">⭐⭐⭐⭐⭐ Mükemmel</option>
                                <option value="4">⭐⭐⭐⭐ Çok İyi</option>
                                <option value="3">⭐⭐⭐ İdare Eder</option>
                                <option value="2">⭐⭐ Kötü</option>
                                <option value="1">⭐ Çok Kötü</option>
                            </select>
                            <textarea name="yorum_metni" rows="4" placeholder="Esnafımız hakkında ne düşünüyorsun?" class="w-full p-4 bg-gray-50 rounded-2xl outline-none resize-none font-medium text-sm"></textarea>
                            <button name="yorum_kaydet" class="w-full bg-amber-500 hover:bg-black text-white p-4 rounded-2xl font-black uppercase tracking-widest text-[10px] transition-all">Yorumu Gönder</button>
                        </form>
                    <?php else: ?>
                        <div class="bg-gray-50 p-6 rounded-2xl text-center border border-gray-100">
                            <p class="text-xs font-semibold text-gray-500 mb-4 mt-2">Sadece giriş yapan mahalleliler yorum bırakabilir.</p>
                            <a href="giris.php" class="inline-block bg-gray-900 text-white px-6 py-3 rounded-full text-[10px] tracking-widest font-bold uppercase hover:bg-amber-500 transition-all">Giriş Yap</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="md:col-span-2 space-y-4">
                <?php if (!empty($yorumlar)): ?>
                    <?php foreach ($yorumlar as $y): ?>
                        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex gap-5">
                            <div class="w-14 h-14 bg-amber-100 rounded-full flex items-center justify-center font-black text-amber-600 text-xl shrink-0">
                                <?php echo mb_substr($y['ad_soyad'], 0, 1, 'UTF-8'); ?>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-gray-900"><?php echo htmlspecialchars($y['ad_soyad']); ?></span>
                                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest"><?php echo date('d.m.Y', strtotime($y['tarih'])); ?></span>
                                </div>
                                <div class="text-amber-400 text-sm mb-3"><?php echo str_repeat('⭐', $y['puan']); ?></div>
                                <p class="text-gray-600 text-sm font-medium leading-relaxed"><?php echo nl2br(htmlspecialchars($y['yorum_metni'] ?? '')); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center p-12 bg-gray-50 rounded-[3rem] border border-dashed border-gray-200">
                        <p class="handwritten text-3xl text-gray-400 mb-2">Sessizlik...</p>
                        <p class="text-sm font-medium text-gray-500">Bu esnafa henüz yorum yapılmamış. İlk değerlendiren sen ol!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</main>

<?php include 'footer.php'; ?>