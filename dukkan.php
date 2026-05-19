<?php
ob_start();
require_once 'baglan.php'; // Veritabanı ve session ayarları tamamen buradan yönetiliyor

// --- YORUM GÖNDERME İŞLEMİ (SADECE KULLANICILAR YAPABİLİR) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['yorum_kaydet'])) {
    
    // --- 1. ADIM: GÜVENLİK (CSRF) KONTROLÜ ---
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
    // ----------------------------------------

    $giden_dukkan_id = $_POST['dukkan_id'];
    $puan = (int)$_POST['puan'];
    $yorum_metni = htmlspecialchars(trim($_POST['yorum_metni']));
    $k_id = $_SESSION['user_id'] ?? null;

    if ($k_id && $puan >= 1 && $puan <= 5 && !empty($yorum_metni)) {
        // 1. Yorumu esnaf_yorumlar tablosuna ekle
        $yorum_ekle = $db->prepare("INSERT INTO esnaf_yorumlar (dukkan_id, user_id, puan, yorum_metni) VALUES (?, ?, ?, ?)");
        $yorum_ekle->execute([$giden_dukkan_id, $k_id, $puan, $yorum_metni]);

        // 2. Bu dükkanın yeni ortalama puanını ve yorum sayısını hesapla
        $hesapla = $db->prepare("SELECT AVG(puan) as ort, COUNT(yorum_id) as top FROM esnaf_yorumlar WHERE dukkan_id = ? AND onay_durumu = 1");
        $hesapla->execute([$giden_dukkan_id]);
        $istatistik = $hesapla->fetch(PDO::FETCH_ASSOC);

        $yeni_ort = $istatistik['ort'] ? number_format($istatistik['ort'], 1, '.', '') : 0;
        $yeni_top = $istatistik['top'] ? $istatistik['top'] : 0;

        // 3. Esnaflar tablosundaki vitrin puanını güncelle
        $dukkan_guncelle = $db->prepare("UPDATE esnaflar SET ortalama_puan = ?, toplam_yorum = ? WHERE dukkan_id = ?");
        $dukkan_guncelle->execute([$yeni_ort, $yeni_top, $giden_dukkan_id]);

        // Yorumlar bölümüne geri kaydır
        header("Location: dukkan.php?dukkan_id=" . $giden_dukkan_id . "&durum=yorum_eklendi#yorumlar");
        exit;
    }
}

include 'header.php'; 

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

// --- YENİ: SIRALAMA MANTIĞI ---
$sirala = $_GET['sirala'] ?? 'varsayilan';
$order_by = "ORDER BY urun_id DESC"; // Varsayılan: En yeniler

if ($sirala === 'fiyat_artan') {
    $order_by = "ORDER BY fiyat ASC";
} elseif ($sirala === 'fiyat_azalan') {
    $order_by = "ORDER BY fiyat DESC";
} elseif ($sirala === 'puan_azalan') {
    $order_by = "ORDER BY ortalama_puan DESC, urun_id DESC";
}

// 2. Bu Dükkana Ait Ürünleri Çekelim (SIRALAMA İLE BİRLİKTE)
$urun_sor = $db->prepare("SELECT * FROM urunler WHERE dukkan_id = ? $order_by");
$urun_sor->execute([$id_al]);
$urunler = $urun_sor->fetchAll(PDO::FETCH_ASSOC);

// 3. Bu Dükkana Ait Onaylı Yorumları Çekelim
$yorum_sor = $db->prepare("SELECT y.*, k.ad_soyad FROM esnaf_yorumlar y JOIN kullanici_giris k ON y.user_id = k.user_id WHERE y.dukkan_id = ? AND y.onay_durumu = 1 ORDER BY y.yorum_id DESC");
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
                
                <div class="flex items-center justify-center md:justify-start gap-3 mb-4">
                    <div class="flex items-center gap-1 bg-amber-50 border border-amber-100 px-3 py-1.5 rounded-xl">
                        <span class="text-amber-500 text-lg">⭐</span>
                        <span class="font-black text-gray-900 text-lg"><?php echo number_format($dukkan['ortalama_puan'] ?? 0, 1); ?></span>
                    </div>
                    <a href="#yorumlar" class="text-xs font-bold text-gray-400 hover:text-indigo-600 transition underline decoration-2 underline-offset-4">
                        (<?php echo $dukkan['toplam_yorum'] ?? 0; ?> Değerlendirme)
                    </a>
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

    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 px-4 gap-4">
        <div>
            <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic">Tezgahtaki Ürünler</h3>
            <span class="inline-block mt-2 bg-amber-100 text-amber-700 px-4 py-1.5 rounded-2xl text-[10px] font-black uppercase tracking-widest">
                Toplam <?php echo count($urunler); ?> Ürün
            </span>
        </div>
        
        <div class="relative shrink-0 z-10">
            <form method="GET" action="dukkan.php" id="siralaForm">
                <input type="hidden" name="dukkan_id" value="<?php echo htmlspecialchars($id_al); ?>">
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

    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-20">
        <?php if(!empty($urunler)): ?>
            <?php foreach($urunler as $urun): ?>
                <div class="group bg-white border border-gray-100 p-4 rounded-[2.5rem] hover:shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    
                    <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="relative aspect-square mb-4 bg-gray-50 rounded-[2rem] overflow-hidden flex items-center justify-center block">
                        <?php if(!empty($urun['urun_foto'])): ?>
                            <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500">
                        <?php else: ?>
                            <span class="text-5xl opacity-20"><?php echo $vitrin_emoji; ?></span>
                        <?php endif; ?>

                        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm">
                            <span class="text-sm font-black text-gray-900"><?php echo number_format($urun['fiyat'], 2); ?> TL</span>
                        </div>
                    </a>

                    <div class="px-2 text-center">
                        <a href="urun.php?urun_id=<?php echo $urun['urun_id']; ?>" class="block hover:text-indigo-600 transition">
                            <h4 class="font-bold text-gray-800 text-lg leading-tight mb-2 truncate"><?php echo htmlspecialchars($urun['urun_adi']); ?></h4>
                        </a>
                        
                        <div class="mb-4">
                            <p class="text-[10px] text-gray-400 font-bold italic uppercase mb-1"><?php echo htmlspecialchars($urun['tazelik_gunu']); ?></p>
                            <div class="flex items-center justify-center gap-1 text-[11px] font-black text-gray-800">
                                <span class="text-amber-500">⭐</span> <?php echo (isset($urun['ortalama_puan']) && $urun['ortalama_puan'] > 0) ? number_format($urun['ortalama_puan'], 1) : 'Yeni'; ?>
                            </div>
                        </div>
                        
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

    <section id="yorumlar" class="bg-white rounded-[3rem] border border-gray-100 shadow-sm p-8 md:p-12 scroll-mt-24">
        <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic mb-8 border-b border-gray-50 pb-6">
            Müşteri <span class="text-indigo-600">Yorumları</span>
        </h3>

        <div class="flex flex-col md:flex-row gap-12">
            
            <div class="flex-1 space-y-6">
                <?php if(count($yorumlar) > 0): ?>
                    <?php foreach($yorumlar as $yorum): 
                        // İsim maskeleme algoritması (Örn: İbrahim Kaan Ünal -> İ*** K*** Ü***)
                        $isim_parcalari = explode(' ', trim($yorum['ad_soyad']));
                        $maskeli_isim_dizisi = [];
                        foreach ($isim_parcalari as $parca) {
                            if (mb_strlen($parca, 'UTF-8') > 0) {
                                // Türkçe karakter uyumlu ilk harfi al ve yanına *** koy
                                $maskeli_isim_dizisi[] = mb_substr($parca, 0, 1, 'UTF-8') . '***';
                            }
                        }
                        $gosterilecek_isim = implode(' ', $maskeli_isim_dizisi);
                    ?>
                        <div class="bg-gray-50 rounded-[2rem] p-6 border border-gray-100 relative">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h5 class="font-black text-gray-900 tracking-tighter uppercase text-sm"><?php echo htmlspecialchars($gosterilecek_isim); ?></h5>
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest"><?php echo date('d.m.Y H:i', strtotime($yorum['tarih'])); ?></span>
                                </div>
                                <div class="bg-white px-3 py-1 rounded-xl shadow-sm border border-gray-100">
                                    <span class="text-amber-400 text-xs">
                                        <?php echo str_repeat('⭐', $yorum['puan']); ?>
                                    </span>
                                </div>
                            </div>
                            <p class="text-gray-600 text-sm font-medium leading-relaxed italic">
                                "<?php echo nl2br(htmlspecialchars($yorum['yorum_metni'])); ?>"
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-10 px-6 bg-indigo-50/50 rounded-[2.5rem] border border-indigo-100">
                        <span class="text-4xl mb-4 block">💬</span>
                        <h4 class="font-black text-gray-800 text-lg uppercase tracking-tight">İlk Yorumu Sen Yap!</h4>
                        <p class="text-gray-500 text-sm mt-2">Bu dükkana henüz bir değerlendirme yapılmamış.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="w-full md:w-96 shrink-0">
                <div class="bg-indigo-600 p-8 rounded-[2.5rem] shadow-xl text-white sticky top-28">
                    <h4 class="font-black text-2xl tracking-tighter uppercase italic mb-2">Esnafı Değerlendir</h4>
                    <p class="text-indigo-200 text-xs font-medium mb-6">Deneyimini paylaş, mahalleliye yol göster.</p>

                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if(isset($_GET['durum']) && $_GET['durum'] == 'yorum_ok'): ?>
                            <div class="bg-green-500/20 border border-green-400 text-green-100 p-4 rounded-2xl mb-6 text-sm font-bold text-center">
                                ✅ Yorumun başarıyla eklendi!
                            </div>
                        <?php endif; ?>

                        <form action="dukkan.php?dukkan_id=<?php echo $id_al; ?>" method="POST" class="space-y-4">
                            <input type="hidden" name="dukkan_id" value="<?php echo $id_al; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-indigo-200 mb-2">Puanın</label>
                                <select name="puan" required class="w-full bg-white/10 border border-white/20 text-white rounded-2xl px-4 py-3 outline-none focus:ring-2 focus:ring-white/50 font-bold appearance-none">
                                    <option value="" disabled selected class="text-gray-900">Puan Seç...</option>
                                    <option value="5" class="text-gray-900">⭐⭐⭐⭐⭐ Harika</option>
                                    <option value="4" class="text-gray-900">⭐⭐⭐⭐ Çok İyi</option>
                                    <option value="3" class="text-gray-900">⭐⭐⭐ İdare Eder</option>
                                    <option value="2" class="text-gray-900">⭐⭐ Kötü</option>
                                    <option value="1" class="text-gray-900">⭐ Çok Kötü</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-indigo-200 mb-2">Yorumun</label>
                                <textarea name="yorum_metni" rows="3" required placeholder="Ürünler taze miydi? Esnaf güler yüzlü müydü?" class="w-full bg-white/10 border border-white/20 text-white rounded-2xl px-4 py-3 outline-none focus:ring-2 focus:ring-white/50 font-medium text-sm resize-none placeholder-indigo-300"></textarea>
                            </div>

                            <button type="submit" name="yorum_kaydet" class="w-full bg-white text-indigo-600 font-black py-4 rounded-2xl shadow-lg hover:bg-gray-50 transition transform hover:-translate-y-1 uppercase tracking-widest text-[10px]">
                                Yorumu Gönder
                            </button>
                        </form>
                    <?php elseif(isset($_SESSION['esnaf_id'])): ?>
                        <div class="bg-white/10 border border-white/20 p-6 rounded-3xl text-center">
                            <span class="text-3xl block mb-2">🏪</span>
                            <p class="text-sm font-bold">Esnaf hesapları yorum yapamaz.</p>
                        </div>
                    <?php else: ?>
                        <div class="bg-white/10 border border-white/20 p-6 rounded-3xl text-center">
                            <p class="text-sm font-bold mb-4 leading-relaxed">Yorum yapabilmek için müşteri girişi yapmalısın.</p>
                            <a href="giris.php" class="inline-block w-full bg-white text-indigo-600 font-black py-3 rounded-xl uppercase tracking-widest text-[10px] hover:bg-gray-50 transition">
                                Giriş Yap
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </section>

</main>

<?php include 'footer.php'; ?>