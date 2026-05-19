<?php 
ob_start(); 

require_once 'baglan.php'; 

$user_id = $_SESSION['user_id'] ?? null;
$esnaf_id = $_SESSION['esnaf_id'] ?? null;

if (!$user_id && !$esnaf_id) {
    header("Location: giris.php");
    exit;
}

// --- GLOBAL CSRF KONTROLÜ (HESABIM SAYFASI İÇİN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Yetkisiz işlem engellendi.");
    }
}

// --- KULLANICI PROFİL FOTOĞRAFI YÜKLEME VE SİLME (GÜVENLİ UPLOAD) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    
    // Fotoğrafı Kaldırma İşlemi
    if (isset($_POST['profil_foto_sil'])) {
        $eski_sor = $db->prepare("SELECT logo FROM kullanici_giris WHERE user_id = ?");
        $eski_sor->execute([$user_id]);
        $eski = $eski_sor->fetch(PDO::FETCH_ASSOC);
        if ($eski && !empty($eski['logo'])) {
            @unlink('img/kullanicilar/' . $eski['logo']);
        }
        $db->prepare("UPDATE kullanici_giris SET logo = NULL WHERE user_id = ?")->execute([$user_id]);
        header("Location: hesabim.php?durum=fotosilindi");
        exit;
    }
    
    // GÜVENLİ YÜKLEME: Profil Fotoğrafı Seçildiğinde (MIME Kontrolü Aktif)
    if (isset($_FILES['profil_logo']) && $_FILES['profil_logo']['error'] == 0 && $_FILES['profil_logo']['size'] > 0) {
        $uploads_dir = 'img/kullanicilar';
        if (!file_exists($uploads_dir)) { mkdir($uploads_dir, 0777, true); }
        
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['profil_logo']['name'], PATHINFO_EXTENSION));
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['profil_logo']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "user_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            
            if (move_uploaded_file($_FILES['profil_logo']['tmp_name'], $uploads_dir . '/' . $yeni_ad)) {
                $eski_sor = $db->prepare("SELECT logo FROM kullanici_giris WHERE user_id = ?");
                $eski_sor->execute([$user_id]);
                $eski = $eski_sor->fetch(PDO::FETCH_ASSOC);
                if ($eski && !empty($eski['logo'])) {
                    @unlink($uploads_dir . '/' . $eski['logo']);
                }
                
                $db->prepare("UPDATE kullanici_giris SET logo = ? WHERE user_id = ?")->execute([$yeni_ad, $user_id]);
                header("Location: hesabim.php?durum=fotoyuklendi");
                exit;
            }
        } else {
            die("<script>alert('Sadece JPG, PNG veya WEBP formatında resim yükleyebilirsiniz! Dosya içeriği reddedildi.'); window.location.href='hesabim.php';</script>");
        }
    }
}

// --- SİPARİŞ DURUM GÜNCELLEME VE AKSİYON MOTORU (GET YERİNE GÜVENLİ POST YAPILDI) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['siparis_aksiyon'])) {
    $s_no = htmlspecialchars($_POST['s_no']);
    $aksiyon = $_POST['siparis_aksiyon'];
    // Karmaşayı önlemek için sipariş tipi de gönderiliyor
    $tip = htmlspecialchars($_POST['tip'] ?? ''); 

    // Ortak İptal Mantığı: 'Tamamlandı' ve 'İptal' haricindekiler iptal edilebilir
    if ($aksiyon === 'iptal') {
        if ($user_id) {
            $guncelle = $db->prepare("UPDATE siparisler SET durum = 'İptal' WHERE siparis_no = ? AND sepet_tipi = ? AND user_id = ? AND durum != 'Tamamlandı' AND durum != 'İptal'");
            $guncelle->execute([$s_no, $tip, $user_id]);
        } elseif ($esnaf_id) {
            // Esnafın dükkan_id'sini bulalım
            $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
            $esnaf_sor->execute([$esnaf_id]);
            $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'] ?? 0;

            $guncelle = $db->prepare("UPDATE siparisler SET durum = 'İptal' WHERE siparis_no = ? AND sepet_tipi = ? AND dukkan_id = ? AND durum != 'Tamamlandı' AND durum != 'İptal'");
            $guncelle->execute([$s_no, $tip, $d_id]);
        }
        header("Location: hesabim.php?durum=iptal_ok&goruntule=1#siparisler-section");
        exit;
    }

    // Esnaf için: 'teslim_ettim' aksiyonu (Sadece ayırt etme özellikli ürünler için)
    if ($aksiyon === 'teslim_ettim' && $esnaf_id) {
        $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
        $esnaf_sor->execute([$esnaf_id]);
        $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'] ?? 0;

        // Esnaf teslim etti durumunu günceller
        $guncelle = $db->prepare("UPDATE siparisler SET esnaf_onay = 1 WHERE siparis_no = ? AND sepet_tipi = ? AND dukkan_id = ? AND sepet_tipi = 'ayir'");
        $guncelle->execute([$s_no, $tip, $d_id]);

        // Karşılıklı kontrol: Eğer müşteri de daha önce veya şimdi onayladıysa sipariş durumu 'Tamamlandı' olur
        $kontrol = $db->prepare("SELECT user_onay FROM siparisler WHERE siparis_no = ? AND sepet_tipi = ? AND dukkan_id = ? LIMIT 1");
        $kontrol->execute([$s_no, $tip, $d_id]);
        if ($kontrol->fetchColumn() == 1) {
            $db->prepare("UPDATE siparisler SET durum = 'Tamamlandı' WHERE siparis_no = ? AND sepet_tipi = ? AND dukkan_id = ?")->execute([$s_no, $tip, $d_id]);
        }

        header("Location: hesabim.php?durum=teslim_esnaf_ok&goruntule=1#siparisler-section");
        exit;
    }

    // Müşteri (Sakin) için: 'teslim_aldim' aksiyonu (Sadece ayırt etme özellikli ürünler için)
    if ($aksiyon === 'teslim_aldim' && $user_id) {
        // Müşteri teslim aldı durumunu günceller
        $guncelle = $db->prepare("UPDATE siparisler SET user_onay = 1 WHERE siparis_no = ? AND sepet_tipi = ? AND user_id = ? AND sepet_tipi = 'ayir'");
        $guncelle->execute([$s_no, $tip, $user_id]);

        // Karşılıklı kontrol: Eğer esnaf da onayladıysa sipariş durumu 'Tamamlandı' olur
        $kontrol = $db->prepare("SELECT esnaf_onay FROM siparisler WHERE siparis_no = ? AND sepet_tipi = ? AND user_id = ? LIMIT 1");
        $kontrol->execute([$s_no, $tip, $user_id]);
        if ($kontrol->fetchColumn() == 1) {
            $db->prepare("UPDATE siparisler SET durum = 'Tamamlandı' WHERE siparis_no = ? AND sepet_tipi = ? AND user_id = ?")->execute([$s_no, $tip, $user_id]);
        }

        header("Location: hesabim.php?durum=teslim_user_ok&goruntule=1#siparisler-section");
        exit;
    }
}

include 'header.php'; 

// Veri Çekme İşlemleri
if ($user_id) {
    $sorgu = $db->prepare("SELECT * FROM kullanici_giris WHERE user_id = ?");
    $sorgu->execute([$user_id]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);
    $rol = "Mahalle Sakini";
    $isim = $user['ad_soyad'] ?? 'Değerli Komşumuz';
    $email = $user['email'] ?? 'E-posta yok';

    $ekAdresSorgu = $db->prepare("SELECT * FROM kullanici_adresler WHERE user_id = ?");
    $ekAdresSorgu->execute([$user_id]);
    $ekAdresler = $ekAdresSorgu->fetchAll(PDO::FETCH_ASSOC);

    // MÜŞTERİ SİPARİŞLERİNİ ÇEKELİM
    $siparisSorgu = $db->prepare("SELECT s.*, e.dukkan_adi FROM siparisler s JOIN esnaflar e ON s.dukkan_id = e.dukkan_id WHERE s.user_id = ? ORDER BY s.siparis_id DESC");
    $siparisSorgu->execute([$user_id]);
    $tum_siparisler = $siparisSorgu->fetchAll(PDO::FETCH_ASSOC);

} else {
    // Esnaf hem giriş tablosundan hem dükkan tablosundan veri alır
    $sorgu = $db->prepare("SELECT eg.*, e.* FROM esnaf_giris eg LEFT JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.esnaf_id = ?");
    $sorgu->execute([$esnaf_id]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);
    
    $rol = "Mahalle Esnafı";
    $isim = $user['dukkan_adi'] ?? "Esnaf Komşumuz";
    $email = $user['email'] ?? 'E-posta yok';
    $d_id = $user['dukkan_id'] ?? 0;

    // ESNAFA GELEN SİPARİŞLERİ ÇEKELİM
    $siparisSorgu = $db->prepare("SELECT s.*, k.ad_soyad as musteri_adi FROM siparisler s LEFT JOIN kullanici_giris k ON s.user_id = k.user_id WHERE s.dukkan_id = ? ORDER BY s.siparis_id DESC");
    $siparisSorgu->execute([$d_id]);
    $tum_siparisler = $siparisSorgu->fetchAll(PDO::FETCH_ASSOC);

    // ESNAFIN KENDİ ÜRÜNLERİNİ ÇEKELİM
    $urunlerSorgu = $db->prepare("SELECT * FROM urunler WHERE dukkan_id = ? ORDER BY urun_id DESC");
    $urunlerSorgu->execute([$d_id]);
    $esnaf_urunleri = $urunlerSorgu->fetchAll(PDO::FETCH_ASSOC);
}

if (!$user) {
    session_destroy();
    header("Location: giris.php");
    exit;
}

// Siparişleri numaralarına ve tiplerine göre gruplayalım
$siparis_gruplari = [];
foreach ($tum_siparisler as $sip) {
    $grup_anahtari = $sip['siparis_no'] . '_' . $sip['sepet_tipi'];
    $siparis_gruplari[$grup_anahtari][] = $sip;
}
?>

<script src="js/istanbul_data.js"></script>

<main class="max-w-6xl mx-auto px-6 py-12">
    <div class="relative bg-white border border-gray-100 rounded-[3rem] p-10 shadow-sm overflow-hidden mb-12">
        <div class="absolute top-0 right-0 p-12 opacity-5 select-none pointer-events-none">
             <img src="favicon.png" alt="" class="w-64 h-64 rotate-12">
        </div>

        <div class="relative flex flex-col md:flex-row items-center gap-8">
            <div class="relative">
                <div class="w-32 h-32 bg-indigo-600 rounded-full flex items-center justify-center text-white text-5xl font-black shadow-xl border-4 border-white uppercase overflow-hidden">
                    <?php if($esnaf_id && !empty($user['dukkan_logo'])): ?>
                        <img src="img/dukkanlar/<?php echo $user['dukkan_logo']; ?>" class="w-full h-full object-cover">
                    <?php elseif($user_id && !empty($user['logo']) && file_exists('img/kullanicilar/'.$user['logo'])): ?>
                        <img src="img/kullanicilar/<?php echo $user['logo']; ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <?php echo mb_substr($isim, 0, 1, 'UTF-8'); ?>
                    <?php endif; ?>
                </div>
                <?php if($user_id): ?>
                <button onclick="modalAc('profilFotoModal')" class="absolute bottom-0 right-0 bg-gray-900 text-white w-8 h-8 rounded-full flex items-center justify-center border-2 border-white shadow hover:bg-indigo-600 transition-colors z-10">
                    <i class="fa-solid fa-pen text-xs"></i>
                </button>
                <?php endif; ?>
            </div>
            
            <div class="text-center md:text-left">
                <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">
                    <?php echo htmlspecialchars($isim); ?>
                </h1>
                <p class="handwritten text-2xl text-indigo-500">
                    <?php echo ($esnaf_id) ? "Bereketli Olsun Komşu ✨" : "Mahallemizin Sakini"; ?>
                </p>
                <div class="flex gap-3 mt-4">
                    <span class="bg-gray-100 text-gray-600 px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">📍 <?php echo $rol; ?></span>
                    <span class="bg-green-100 text-green-700 px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">● Aktif</span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="space-y-4">
            <div class="bg-white border border-gray-100 rounded-[2.5rem] p-6 shadow-sm sticky top-24">
                <nav class="space-y-2">
                    <a href="index.php" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">🏠 MAHALLE</a>
                    
                    <?php if($user_id): ?>
                        <a href="javascript:void(0)" onclick="profilDetayGoster()" id="btn-profil" class="flex items-center gap-3 p-4 bg-indigo-50 text-indigo-700 rounded-2xl font-bold transition italic">📍 ADRESLERİM</a>
                    <?php elseif($esnaf_id): ?>
                        <a href="javascript:void(0)" onclick="vitrinGoster()" id="btn-vitrin" class="flex items-center gap-3 p-4 bg-indigo-50 text-indigo-700 rounded-2xl font-bold transition italic">🖼️ DÜKKAN VİTRİNİ</a>
                        <a href="javascript:void(0)" onclick="urunlerimGoster()" id="btn-urunlerim" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">📦 ÜRÜNLERİM</a>
                    <?php endif; ?>

                    <a href="javascript:void(0)" onclick="siparisleriGoster()" id="btn-siparisler" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">🛍️ <?php echo $esnaf_id ? 'SİPARİŞLER' : 'SİPARİŞLERİM'; ?></a>
                    <a href="javascript:void(0)" onclick="modalAc('guvenlikModal', 'sifre')" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">🔑 ŞİFRE DEĞİŞTİR</a>
                    <a href="cikis.php" class="flex items-center gap-3 p-4 hover:bg-red-50 text-red-500 rounded-2xl font-bold transition italic">🚪 ÇIKIŞ</a>
                </nav>
            </div>
        </div>

        <div class="md:col-span-2 space-y-8">
            
            <div id="profil-detay-section" class="space-y-8">
                <div class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm">
                    <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-6">Hesap Detayları</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center border-b border-gray-50 pb-4">
                            <div>
                                <span class="text-gray-400 font-bold uppercase text-[10px] block">E-Posta</span>
                                <span class="font-bold text-gray-700 text-sm"><?php echo $email; ?></span>
                            </div>
                            <button onclick="modalAc('guvenlikModal', 'email')" class="text-indigo-600 text-[10px] font-black uppercase tracking-widest hover:underline">Değiştir</button>
                        </div>
                        <div class="flex justify-between items-center border-b border-gray-50 pb-4">
                            <div>
                                <span class="text-gray-400 font-bold uppercase text-[10px] block">Telefon</span>
                                <span class="font-bold text-gray-700 text-sm"><?php echo $user['telefon'] ?? 'Eklenmemiş'; ?></span>
                            </div>
                            <button onclick="modalAc('guvenlikModal', 'tel')" class="text-indigo-600 text-[10px] font-black uppercase tracking-widest hover:underline">Güncelle</button>
                        </div>
                    </div>
                </div>

                <?php if($user_id): ?>
                <div id="adreslerim" class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm">
                    <div class="flex justify-between items-center mb-8">
                        <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic">Adreslerim</h3>
                        <button onclick="modalAc('adresModal')" class="bg-gray-900 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-indigo-600 transition">+ Adres Ekle</button>
                    </div>

                    <div class="grid grid-cols-1 gap-4">
                        <div class="p-6 bg-indigo-50/50 rounded-3xl border-2 border-indigo-100 relative">
                            <div class="absolute top-4 right-4 bg-indigo-600 text-white text-[8px] px-2 py-1 rounded-lg font-black tracking-widest uppercase">Asıl Adres</div>
                            <h4 class="font-black text-gray-800 uppercase italic mb-1">🏠 Evim / Ana Adres</h4>
                            <p class="text-xs text-gray-500 leading-relaxed font-medium">
                                <?php echo $user['asıl_mahalle'] . " Mh. " . $user['asıl_sokak'] . " Sk. No:" . $user['asıl_bina_no']; ?><br>
                                <?php echo $user['asıl_ilce'] . " / " . $user['asıl_il']; ?>
                            </p>
                            <div class="mt-4 flex gap-4">
                                <button onclick="modalAc('asilAdresModal')" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest">Düzenle</button>
                            </div>
                        </div>

                        <?php foreach($ekAdresler as $adr): ?>
                        <div class="p-6 bg-white border border-gray-100 rounded-3xl hover:border-indigo-200 transition relative">
                            <h4 class="font-black text-gray-800 uppercase italic mb-1">📍 <?php echo htmlspecialchars($adr['adres_basligi']); ?></h4>
                            <p class="text-xs text-gray-500 leading-relaxed font-medium">
                                <?php echo $adr['mahalle'] . " Mh. " . $adr['sokak'] . " Sk. No:" . $adr['bina_no']; ?><br>
                                <?php echo $adr['ilce'] . " / " . $adr['il']; ?>
                            </p>
                            <div class="mt-4 flex gap-4">
                                <form action="islem.php" method="POST" onsubmit="return confirm('Bu adresi silmek istediğine emin misin komşu?')" class="m-0 p-0 inline-block">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="adres_sil" value="<?php echo $adr['adres_id']; ?>">
                                    <button type="submit" class="text-[10px] font-black text-red-400 uppercase tracking-widest hover:text-red-600 transition bg-transparent border-none cursor-pointer p-0">SİL</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div id="siparisler-section" class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm scroll-mt-24 hidden">
                <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-6">
                    <?php echo $esnaf_id ? 'Dükkana Gelen Siparişler' : 'Siparişlerim'; ?>
                </h3>
                
                <div class="space-y-6">
                    <?php if (count($siparis_gruplari) > 0): ?>
                        <?php foreach ($siparis_gruplari as $grup_anahtari => $kalemler): 
                            $ilk_kalem = $kalemler[0];
                            $gercek_siparis_no = $ilk_kalem['siparis_no']; 
                            $toplam_fiyat = 0;
                            $durum = $ilk_kalem['durum'];
                            $sepet_tipi = $ilk_kalem['sepet_tipi'];
                            
                            $status_color = "bg-gray-100 text-gray-700";
                            if ($durum === 'Tamamlandı') $status_color = "bg-green-100 text-green-700";
                            if ($durum === 'İptal') $status_color = "bg-red-100 text-red-700";
                            if ($durum === 'beklemede' || $durum === 'Beklemede') $status_color = "bg-amber-100 text-amber-700";
                        ?>
                        <div class="border border-gray-100 rounded-3xl p-6 bg-gray-50/50 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-3">
                                <div>
                                    <span class="text-xs text-gray-400 font-bold uppercase block tracking-wider">Sipariş No</span>
                                    <span class="font-black text-gray-900 text-lg">#<?php echo $gercek_siparis_no; ?></span>
                                </div>
                                <div class="text-right md:text-left">
                                    <span class="text-xs text-gray-400 font-bold uppercase block tracking-wider">Tür / Yöntem</span>
                                    <span class="text-xs font-black uppercase text-indigo-600">
                                        <?php echo ($sepet_tipi === 'ayir') ? '🕒 Ayırt Etme Siparişi' : '📦 Normal Sipariş'; ?>
                                    </span>
                                </div>
                                <div>
                                    <span class="<?php echo $status_color; ?> px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest">
                                        <?php echo $durum; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <?php foreach ($kalemler as $kalem): 
                                    $toplam_fiyat += $kalem['toplam_fiyat'];
                                ?>
                                <div class="flex justify-between items-center text-sm font-medium text-gray-600">
                                    <div>
                                        <span class="font-black text-gray-900"><?php echo $kalem['adet']; ?>x</span> 
                                        <?php echo htmlspecialchars($kalem['urun_adi']); ?>
                                        <?php if ($esnaf_id): ?>
                                            <span class="text-[10px] text-gray-400 font-bold block">Alıcı: <?php echo htmlspecialchars($kalem['musteri_adi'] ?? 'Gizli Komşu'); ?></span>
                                        <?php else: ?>
                                            <span class="text-[10px] text-gray-400 font-bold block">Satıcı: <?php echo htmlspecialchars($kalem['dukkan_adi']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="font-bold text-gray-900"><?php echo number_format($kalem['toplam_fiyat'], 2); ?> TL</span>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-gray-100">
                                <div>
                                    <span class="text-xs text-gray-400 font-bold uppercase block">Genel Toplam</span>
                                    <span class="font-black text-gray-900 text-lg"><?php echo number_format($toplam_fiyat, 2); ?> TL</span>
                                </div>

                                <div class="flex gap-2">
                                    <?php if ($durum !== 'Tamamlandı' && $durum !== 'İptal'): ?>
                                        <form action="hesabim.php" method="POST" class="m-0 p-0" onsubmit="return confirm('Bu siparişi iptal etmek istediğine emin misin komşu?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="s_no" value="<?php echo $gercek_siparis_no; ?>">
                                            <input type="hidden" name="tip" value="<?php echo $sepet_tipi; ?>">
                                            <input type="hidden" name="siparis_aksiyon" value="iptal">
                                            <button type="submit" class="bg-red-50 text-red-500 px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-500 hover:text-white transition cursor-pointer border-none">Siparişi İptal Et</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($esnaf_id && $sepet_tipi === 'ayir' && ($durum === 'beklemede' || $durum === 'Beklemede')): ?>
                                        <?php if (($ilk_kalem['esnaf_onay'] ?? 0) == 0): ?>
                                            <form action="hesabim.php" method="POST" class="m-0 p-0">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="s_no" value="<?php echo $gercek_siparis_no; ?>">
                                                <input type="hidden" name="tip" value="<?php echo $sepet_tipi; ?>">
                                                <input type="hidden" name="siparis_aksiyon" value="teslim_ettim">
                                                <button type="submit" class="bg-green-600 text-white px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-green-700 transition border-none cursor-pointer">Siparişi Teslim Ettim</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="bg-gray-100 text-gray-400 px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest">Müşteri Onayı Bekleniyor</span>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if ($user_id && $sepet_tipi === 'ayir' && ($durum === 'beklemede' || $durum === 'Beklemede')): ?>
                                        <?php if (($ilk_kalem['user_onay'] ?? 0) == 0): ?>
                                            <form action="hesabim.php" method="POST" class="m-0 p-0">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="s_no" value="<?php echo $gercek_siparis_no; ?>">
                                                <input type="hidden" name="tip" value="<?php echo $sepet_tipi; ?>">
                                                <input type="hidden" name="siparis_aksiyon" value="teslim_aldim">
                                                <button type="submit" class="bg-indigo-600 text-white px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-indigo-700 transition border-none cursor-pointer">Ürünleri Teslim Aldım</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="bg-gray-100 text-gray-400 px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest">Esnaf Onayı Bekleniyor</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-10 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-100">
                            <p class="handwritten text-2xl text-gray-400">Henüz kayıtlı bir sipariş bulunamadı komşu...</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($esnaf_id): ?>
            
            <div id="urunlerim-section" class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm hidden scroll-mt-24">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-6">Ürünlerimi Yönet</h3>
                    <a href="urun_ekle.php" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-gray-900 transition shadow-md">+ Yeni Ürün Ekle</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th class="pb-4">Görsel</th>
                                <th class="pb-4">Ürün Adı</th>
                                <th class="pb-4">Fiyat</th>
                                <th class="pb-4">Stok</th>
                                <th class="pb-4 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm font-bold text-gray-700">
                            <?php if(count($esnaf_urunleri) > 0): ?>
                                <?php foreach($esnaf_urunleri as $u): ?>
                                <tr>
                                    <td class="py-4">
                                        <div class="w-12 h-12 bg-gray-50 rounded-xl overflow-hidden flex items-center justify-center border">
                                            <?php if(!empty($u['urun_foto']) && file_exists('img/urunler/'.$u['urun_foto'])): ?>
                                                <img src="img/urunler/<?php echo $u['urun_foto']; ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <span class="text-xl">📦</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-4"><?php echo htmlspecialchars($u['urun_adi']); ?></td>
                                    <td class="py-4 text-indigo-600"><?php echo number_format($u['fiyat'], 2); ?> TL</td>
                                    <td class="py-4"><?php echo $u['stok_miktari']; ?> Adet</td>
                                    <td class="py-4 text-right flex items-center justify-end gap-3">
                                        <button onclick='urunDuzenleModalAc(<?php echo json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="text-indigo-600 text-xs hover:underline uppercase font-black tracking-wider bg-transparent border-none cursor-pointer">Düzenle</button>
                                        
                                        <form action="islem.php" method="POST" onsubmit="return confirm('Bu ürünü silmek istediğine emin misin komşu?')" class="m-0 p-0 inline-block">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="urun_sil" value="<?php echo $u['urun_id']; ?>">
                                            <button type="submit" class="text-red-500 text-xs hover:underline uppercase font-black tracking-wider bg-transparent border-none cursor-pointer p-0">Sil</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-400 font-medium italic">Tezgahınızda henüz ürün bulunmuyor.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="vitrin" class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm hidden">
                <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-8">Dükkan Vitrin Ayarları</h3>
                <form action="islem.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Dükkan Adı</label>
                            <input type="text" name="dukkan_adi" value="<?php echo htmlspecialchars($user['dukkan_adi']); ?>" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-sm">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Kategori</label>
                            <select name="esnaf_tipi" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-sm">
                                <option value="Manav" <?php echo ($user['esnaf_tipi'] == 'Manav') ? 'selected' : ''; ?>>Manav</option>
                                <option value="Kasap" <?php echo ($user['esnaf_tipi'] == 'Kasap') ? 'selected' : ''; ?>>Kasap</option>
                                <option value="Fırın" <?php echo ($user['esnaf_tipi'] == 'Fırın') ? 'selected' : ''; ?>>Fırın</option>
                                <option value="Sarkuteri" <?php echo ($user['esnaf_tipi'] == 'Sarkuteri') ? 'selected' : ''; ?>>Şarküteri</option>
                                <option value="Terzi" <?php echo ($user['esnaf_tipi'] == 'Terzi') ? 'selected' : ''; ?>>Terzi</option>
                                <option value="Ayakkabı" <?php echo ($user['esnaf_tipi'] == 'Ayakkabı') ? 'selected' : ''; ?>>Ayakkabı</option>
                                <option value="Pastane" <?php echo ($user['esnaf_tipi'] == 'Pastane') ? 'selected' : ''; ?>>Pastane</option>
                                <option value="Kitapci" <?php echo ($user['esnaf_tipi'] == 'Kitapci') ? 'selected' : ''; ?>>Kitapçı</option>
                                <option value="Cicekci" <?php echo ($user['esnaf_tipi'] == 'Cicekci') ? 'selected' : ''; ?>>Çiçekçi</option>
                                <option value="Nalbur" <?php echo ($user['esnaf_tipi'] == 'Nalbur') ? 'selected' : ''; ?>>Nalbur</option>
                                <option value="Kırtasiye" <?php echo ($user['esnaf_tipi'] == 'Kırtasiye') ? 'selected' : ''; ?>>Kırtasiye</option>
                            </select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Dükkan Açıklaması</label>
                        <textarea name="dukkan_aciklama" rows="3" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-sm"><?php echo htmlspecialchars($user['dukkan_aciklama'] ?? ''); ?></textarea>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Dükkan Logosu</label>
                        <input type="file" name="dukkan_logo" class="w-full p-4 bg-gray-50 rounded-2xl text-xs font-bold">
                    </div>
                    
                    <div class="pt-4 border-t border-gray-50">
                        <h4 class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-4 ml-4">Dükkan Konumu</h4>
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <select name="ilce" id="asilIlce" onchange="mahalleDoldur(this.value, 'asilMahalle')" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600"></select>
                            <select name="mahalle" id="asilMahalle" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600"></select>
                        </div>
                    </div>

                    <button type="submit" name="esnaf_vitrin_guncelle" class="w-full bg-gray-900 text-white py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-indigo-600 transition shadow-lg">VİTRİNİ GÜNCELLE</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<div id="guvenlikModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl text-center">
        <h3 id="guvenlikBaslik" class="font-black text-2xl text-gray-800 uppercase italic mb-6 tracking-tighter">GÜNCELLEME</h3>
        <form action="islem.php" method="POST" class="space-y-4 text-left">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <input type="hidden" name="islem_turu" id="islem_turu">
            <div id="inputAlani"></div>
            <p class="text-[10px] text-gray-400 font-bold px-2 italic text-center uppercase tracking-widest leading-relaxed">Güvenlik için e-posta adresine bir kod göndereceğiz komşu.</p>
            <button type="submit" name="dogrulama_iste" class="w-full bg-gray-900 text-white py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-indigo-600 transition">KOD GÖNDER</button>
            <button type="button" onclick="modalKapat('guvenlikModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase text-center block">İptal Et</button>
        </form>
    </div>
</div>

<?php if($user_id): ?>
<div id="profilFotoModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl text-center">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6 tracking-tighter">Profil Fotoğrafı</h3>
        <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <div class="p-6 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200 text-center relative cursor-pointer hover:bg-gray-100 transition-colors">
                <input type="file" name="profil_logo" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="this.form.submit()">
                <i class="fa-solid fa-cloud-arrow-up text-3xl text-indigo-500 mb-2 block"></i>
                <span class="text-xs font-bold text-gray-600 block">Yeni Fotoğraf Seç (Anında Yüklenir)</span>
            </div>
            
            <?php if(!empty($user['logo'])): ?>
                <button type="submit" name="profil_foto_sil" class="w-full bg-red-50 text-red-500 py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-red-500 hover:text-white transition shadow-sm">Mevcut Fotoğrafı Kaldır</button>
            <?php endif; ?>
            
            <button type="button" onclick="modalKapat('profilFotoModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase text-center block">Vazgeç</button>
        </form>
    </div>
</div>

<div id="adresModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6">Yeni Adres Ekle</h3>
        <form action="islem.php" method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <input type="text" name="adres_basligi" placeholder="Adres Başlığı" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 text-sm font-bold" required>
            <div class="grid grid-cols-2 gap-3">
                <select name="il" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold cursor-not-allowed" readonly><option value="İstanbul">İstanbul</option></select>
                <select name="ilce" id="yeniIlce" onchange="mahalleDoldur(this.value, 'yeniMahalle')" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required><option value="">İlçe Seçin</option></select>
            </div>
            <select name="mahalle" id="yeniMahalle" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required><option value="">Önce İlçe Seçin</option></select>
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="sokak" placeholder="Sokak" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
                <input type="text" name="bina_no" placeholder="Bina No" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
            </div>
            <button type="submit" name="ek_adres_kaydet" class="w-full bg-indigo-600 text-white py-4 rounded-2xl font-black uppercase tracking-tighter mt-4 hover:bg-indigo-700 transition shadow-lg">ADRESİ KAYDET</button>
            <button type="button" onclick="modalKapat('adresModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase">Vazgeç</button>
        </form>
    </div>
</div>

<div id="asilAdresModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6">Asıl Adresi Düzenle</h3>
        <form action="islem.php" method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <div class="grid grid-cols-2 gap-3">
                <select name="il" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold cursor-not-allowed" readonly><option value="İstanbul">İstanbul</option></select>
                <select name="ilce" id="asilIlce" onchange="mahalleDoldur(this.value, 'asilMahalle')" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required></select>
            </div>
            <select name="mahalle" id="asilMahalle" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required></select>
            <input type="text" name="sokak" value="<?php echo $user['asıl_sokak']; ?>" placeholder="Sokak" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
            <input type="text" name="bina_no" value="<?php echo $user['asıl_bina_no']; ?>" placeholder="Bina No" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
            <button type="submit" name="asil_adres_guncelle" class="w-full bg-indigo-600 text-white py-4 rounded-2xl font-black uppercase tracking-tighter mt-4 hover:bg-indigo-700 transition shadow-lg">GÜNCELLEMEYİ KAYDET</button>
            <button type="button" onclick="modalKapat('asilAdresModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase">Vazgeç</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if($esnaf_id): ?>
<div id="urunDuzenleModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6">Ürünü Düzenle</h3>
        <form action="islem.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-left">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <input type="hidden" name="urun_id" id="edit_urun_id">
            <div>
                <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Ürün Adı</label>
                <input type="text" name="urun_adi" id="edit_urun_adi" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Fiyat (TL)</label>
                    <input type="number" step="0.01" name="fiyat" id="edit_fiyat" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border" required>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Stok Miktarı</label>
                    <input type="number" name="stok_miktari" id="edit_stok" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border" required>
                </div>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Tazelik Notu</label>
                <input type="text" name="tazelik_gunu" id="edit_tazelik" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Ürün Açıklaması</label>
                <textarea name="urun_aciklama" id="edit_aciklama" rows="3" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border resize-none"></textarea>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-2">Ürün Fotoğrafı (Değişmeyecekse Boş Bırakın)</label>
                <input type="file" name="urun_foto" class="w-full p-4 bg-gray-50 rounded-2xl text-xs font-bold border">
            </div>
            <button type="submit" name="urun_duzenle_guncelle" class="w-full bg-gray-900 text-white py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-indigo-600 transition">DEĞİŞİKLİKLERİ KAYDET</button>
            <button type="button" onclick="modalKapat('urunDuzenleModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase text-center block">Vazgeç</button>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    <?php if($user_id): ?>
        ilceleriDoldur('yeniIlce');
        const mevcutIlce = "<?php echo $user['asıl_ilce'] ?? ''; ?>";
        const mevcutMahalle = "<?php echo $user['asıl_mahalle'] ?? ''; ?>";
    <?php else: ?>
        const mevcutIlce = "<?php echo $user['ilce'] ?? ''; ?>";
        const mevcutMahalle = "<?php echo $user['mahalle'] ?? ''; ?>";
    <?php endif; ?>

    ilceleriDoldur('asilIlce', mevcutIlce);
    if(mevcutIlce !== "") {
        mahalleDoldur(mevcutIlce, 'asilMahalle', mevcutMahalle);
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('goruntule')) {
        siparisleriGoster();
    }
});

function ilceleriDoldur(selectId, seciliIlce = "") {
    const select = document.getElementById(selectId);
    if(!select) return;
    Object.keys(istanbulVerisi).forEach(ilce => {
        let opt = document.createElement("option");
        opt.value = ilce;
        opt.text = ilce;
        if(ilce === seciliIlce) opt.selected = true;
        select.appendChild(opt);
    });
}

function mahalleDoldur(secilenIlce, mahalleSelectId, seciliMahalle = "") {
    const mahalleSelect = document.getElementById(mahalleSelectId);
    if(!mahalleSelect) return;
    mahalleSelect.innerHTML = '<option value="">Mahalle Seçin</option>';
    if (secilenIlce && istanbulVerisi[secilenIlce]) {
        istanbulVerisi[secilenIlce].forEach(mahalle => {
            let opt = document.createElement("option");
            opt.value = mahalle;
            opt.text = mahalle;
            if(mahalle === seciliMahalle) opt.selected = true;
            mahalleSelect.appendChild(opt);
        });
    }
}

function modalAc(id, tur = '') {
    const modal = document.getElementById(id);
    if(!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    if(id === 'guvenlikModal') {
        let baslik = document.getElementById('guvenlikBaslik');
        let turInput = document.getElementById('islem_turu');
        let alan = document.getElementById('inputAlani');
        if(tur === 'email') {
            baslik.innerText = 'E-POSTA DEĞİŞTİR';
            turInput.value = 'email_degis';
            alan.innerHTML = '<input type="email" name="yeni_veri" placeholder="Yeni E-Posta" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 text-sm font-bold" required>';
        } else if(tur === 'tel') {
            baslik.innerText = 'TELEFON GÜNCELLE';
            turInput.value = 'tel_degis';
            alan.innerHTML = '<input type="text" name="yeni_veri" placeholder="Yeni Telefon" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 text-sm font-bold" required>';
        } else if(tur === 'sifre') {
            baslik.innerText = 'ŞİFREYİ YENİLE';
            turInput.value = 'sifre_degis';
            alan.innerHTML = '<input type="password" name="yeni_veri" placeholder="Yeni Şifre" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 text-sm font-bold" required>';
        }
    }
}

function modalKapat(id) {
    const modal = document.getElementById(id);
    if(modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function urunDuzenleModalAc(urun) {
    document.getElementById('edit_urun_id').value = urun.urun_id;
    document.getElementById('edit_urun_adi').value = urun.urun_adi;
    document.getElementById('edit_fiyat').value = urun.fiyat;
    document.getElementById('edit_stok').value = urun.stok_miktari;
    document.getElementById('edit_tazelik').value = urun.tazelik_gunu;
    document.getElementById('edit_aciklama').value = urun.urun_aciklama;
    modalAc('urunDuzenleModal');
}

function profilDetayGoster() {
    const profilDetay = document.getElementById('profil-detay-section');
    const siparis = document.getElementById('siparisler-section');
    
    if(siparis) siparis.classList.add('hidden');
    if (profilDetay) profilDetay.classList.remove('hidden');

    document.getElementById('btn-profil')?.classList.add('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-profil')?.classList.remove('text-gray-500', 'hover:bg-gray-50');
    document.getElementById('btn-siparisler')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-siparisler')?.classList.add('text-gray-500', 'hover:bg-gray-50');
}

function siparisleriGoster() {
    const siparis = document.getElementById('siparisler-section');
    const vitrin = document.getElementById('vitrin');
    const urunlerim = document.getElementById('urunlerim-section');
    const profilDetay = document.getElementById('profil-detay-section');
    
    if(vitrin) vitrin.classList.add('hidden');
    if(urunlerim) urunlerim.classList.add('hidden');
    if(profilDetay) profilDetay.classList.add('hidden');
    if(siparis) siparis.classList.remove('hidden');

    document.getElementById('btn-siparisler')?.classList.add('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-siparisler')?.classList.remove('text-gray-500', 'hover:bg-gray-50');
    
    document.getElementById('btn-profil')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-profil')?.classList.add('text-gray-500', 'hover:bg-gray-50');
    document.getElementById('btn-vitrin')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-vitrin')?.classList.add('text-gray-500', 'hover:bg-gray-50');
    document.getElementById('btn-urunlerim')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-urunlerim')?.classList.add('text-gray-500', 'hover:bg-gray-50');

    siparis?.scrollIntoView({ behavior: 'smooth' });
}

function vitrinGoster() {
    const siparis = document.getElementById('siparisler-section');
    const vitrin = document.getElementById('vitrin');
    const urunlerim = document.getElementById('urunlerim-section');
    const profilDetay = document.getElementById('profil-detay-section');
    
    if(siparis) siparis.classList.add('hidden');
    if(urunlerim) urunlerim.classList.add('hidden');
    if(profilDetay) profilDetay.classList.add('hidden');
    if(vitrin) vitrin.classList.remove('hidden');

    document.getElementById('btn-vitrin')?.classList.add('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-vitrin')?.classList.remove('text-gray-500', 'hover:bg-gray-50');
    
    document.getElementById('btn-siparisler')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-siparisler')?.classList.add('text-gray-500', 'hover:bg-gray-50');
    document.getElementById('btn-urunlerim')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-urunlerim')?.classList.add('text-gray-500', 'hover:bg-gray-50');

    vitrin?.scrollIntoView({ behavior: 'smooth' });
}

function urunlerimGoster() {
    const siparis = document.getElementById('siparisler-section');
    const vitrin = document.getElementById('vitrin');
    const urunlerim = document.getElementById('urunlerim-section');
    const profilDetay = document.getElementById('profil-detay-section');
    
    if(siparis) siparis.classList.add('hidden');
    if(vitrin) vitrin.classList.add('hidden');
    if(profilDetay) profilDetay.classList.add('hidden');
    if(urunlerim) urunlerim.classList.remove('hidden');

    document.getElementById('btn-urunlerim')?.classList.add('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-urunlerim')?.classList.remove('text-gray-500', 'hover:bg-gray-50');
    
    document.getElementById('btn-siparisler')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-siparisler')?.classList.add('text-gray-500', 'hover:bg-gray-50');
    document.getElementById('btn-vitrin')?.classList.remove('bg-indigo-50', 'text-indigo-700');
    document.getElementById('btn-vitrin')?.classList.add('text-gray-500', 'hover:bg-gray-50');

    urunlerim?.scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php 
include 'footer.php'; 
ob_end_flush();
?>