<?php 
ob_start(); 
session_start(); 
require_once 'baglan.php'; 

$user_id = $_SESSION['user_id'] ?? null;
$esnaf_id = $_SESSION['esnaf_id'] ?? null;

if (!$user_id && !$esnaf_id) {
    header("Location: giris.php");
    exit;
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

} else {
    // Esnaf hem giriş tablosundan hem dükkan tablosundan veri alır
    $sorgu = $db->prepare("SELECT eg.*, e.* FROM esnaf_giris eg LEFT JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.esnaf_id = ?");
    $sorgu->execute([$esnaf_id]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);
    
    $rol = "Mahalle Esnafı";
    $isim = $user['dukkan_adi'] ?? "Esnaf Komşumuz";
    $email = $user['email'] ?? 'E-posta yok';

    // Bildirimleri Çek (Sadece Esnaf İçin)
    $bildirim_sor = $db->prepare("SELECT * FROM bildirimler WHERE dukkan_id = ? ORDER BY tarih DESC LIMIT 10");
    $bildirim_sor->execute([$user['dukkan_id']]);
    $bildirimler = $bildirim_sor->fetchAll(PDO::FETCH_ASSOC);
}

if (!$user) {
    session_destroy();
    header("Location: giris.php");
    exit;
}
?>

<script src="js/istanbul_data.js"></script>

<main class="max-w-6xl mx-auto px-6 py-12">
    <div class="relative bg-white border border-gray-100 rounded-[3rem] p-10 shadow-sm overflow-hidden mb-12">
        <div class="absolute top-0 right-0 p-12 opacity-5 select-none pointer-events-none">
             <img src="favicon.png" alt="" class="w-64 h-64 rotate-12">
        </div>

        <div class="relative flex flex-col md:flex-row items-center gap-8">
            <div class="flex flex-col items-center">
                <div class="w-32 h-32 bg-indigo-600 rounded-full flex items-center justify-center text-white text-5xl font-black shadow-xl border-4 border-white uppercase overflow-hidden relative group">
                    <?php if($esnaf_id && !empty($user['dukkan_logo']) && file_exists('img/dukkanlar/'.$user['dukkan_logo'])): ?>
                        <img src="img/dukkanlar/<?php echo $user['dukkan_logo']; ?>" class="w-full h-full object-cover">
                    <?php elseif($user_id && !empty($user['logo']) && file_exists('img/kullanicilar/'.$user['logo'])): ?>
                        <img src="img/kullanicilar/<?php echo $user['logo']; ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <?php echo mb_substr($isim, 0, 1, 'UTF-8'); ?>
                    <?php endif; ?>
                    
                    <button onclick="modalAc('profilFotoModal')" class="absolute inset-0 bg-black/50 hidden group-hover:flex items-center justify-center transition-all duration-300">
                        <i class="fa-solid fa-camera text-2xl text-white"></i>
                    </button>
                </div>
                <button onclick="modalAc('profilFotoModal')" class="mt-3 text-[10px] font-black text-indigo-600 uppercase tracking-widest hover:underline bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100">
                    Fotoğrafı Değiştir
                </button>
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
                        <a href="#adreslerim" class="flex items-center gap-3 p-4 bg-indigo-50 text-indigo-700 rounded-2xl font-bold transition italic">📍 ADRESLERİM</a>
                    <?php else: ?>
                        <a href="#vitrin" class="flex items-center gap-3 p-4 bg-indigo-50 text-indigo-700 rounded-2xl font-bold transition italic">🖼️ DÜKKAN VİTRİNİ</a>
                        <a href="urunlerim.php" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">📦 ÜRÜNLERİM</a>
                    <?php endif; ?>

                    <a href="#" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">🛍️ <?php echo $esnaf_id ? 'SİPARİŞLER' : 'SİPARİŞLERİM'; ?></a>
                    <a href="javascript:void(0)" onclick="modalAc('guvenlikModal', 'sifre')" class="flex items-center gap-3 p-4 hover:bg-gray-50 text-gray-500 rounded-2xl font-bold transition italic">🔑 ŞİFRE DEĞİŞTİR</a>
                    <a href="cikis.php" class="flex items-center gap-3 p-4 hover:bg-red-50 text-red-500 rounded-2xl font-bold transition italic">🚪 ÇIKIŞ</a>
                </nav>
            </div>
        </div>

        <div class="md:col-span-2 space-y-8">
            <?php if($esnaf_id && !empty($bildirimler)): ?>
            <div class="bg-white border border-indigo-100 rounded-[2.5rem] p-10 shadow-xl">
                <div class="flex items-center gap-4 mb-8">
                    <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fa-solid fa-bell text-xl text-white"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-2xl text-gray-900 tracking-tighter uppercase italic">Sipariş Bildirimleri</h3>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em]"><?php echo count($bildirimler); ?> yeni bildirim</p>
                    </div>
                </div>
                <div class="space-y-5">
                    <?php foreach($bildirimler as $b):
                        $veri = json_decode($b['mesaj'], true);
                        if (!$veri) continue; // Eski format ise atla
                    ?>
                    <div class="border-2 border-indigo-50 hover:border-indigo-200 transition-all rounded-3xl overflow-hidden">
                        <!-- Başlık Bandı -->
                        <div class="bg-indigo-600 px-6 py-3 flex justify-between items-center">
                            <span class="font-black text-white text-xs uppercase tracking-widest">
                                💵 <?php echo htmlspecialchars($veri['baslik']); ?>
                            </span>
                            <span class="text-[9px] font-bold text-white/60 uppercase">
                                <?php echo date('d.m.Y H:i', strtotime($b['tarih'])); ?>
                            </span>
                        </div>
                        <!-- İçerik -->
                        <div class="p-6 grid grid-cols-1 gap-3">
                            <!-- Ürün Bilgisi -->
                            <div class="bg-indigo-50 rounded-2xl p-4 flex items-center justify-between">
                                <div>
                                    <span class="text-[9px] font-black text-indigo-400 uppercase tracking-widest block mb-1">📦 Sipariş Edilen Ürün</span>
                                    <span class="font-black text-gray-900 text-sm"><?php echo htmlspecialchars($veri['urun']); ?></span>
                                </div>
                                <span class="bg-indigo-600 text-white font-black text-sm px-4 py-2 rounded-xl">
                                    x<?php echo (int)$veri['adet']; ?>
                                </span>
                            </div>
                            <!-- Müşteri Bilgileri -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="bg-gray-50 rounded-2xl p-4">
                                    <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest block mb-1">👤 Ad Soyad</span>
                                    <span class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($veri['ad']); ?></span>
                                </div>
                                <div class="bg-gray-50 rounded-2xl p-4">
                                    <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest block mb-1">📞 Telefon</span>
                                    <span class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($veri['tel']); ?></span>
                                </div>
                                <div class="bg-gray-50 rounded-2xl p-4 md:col-span-2">
                                    <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest block mb-1">✉️ E-Posta</span>
                                    <span class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($veri['email']); ?></span>
                                </div>
                            </div>
                            <!-- Adres -->
                            <div class="bg-gray-50 rounded-2xl p-4">
                                <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest block mb-1">📍 Teslimat Adresi</span>
                                <span class="font-bold text-gray-800 text-sm leading-relaxed"><?php echo htmlspecialchars($veri['adres']); ?></span>
                            </div>
                            <!-- Sipariş Notu -->
                            <div class="<?php echo !empty($veri['not']) ? 'bg-amber-50 border border-amber-100' : 'bg-gray-50'; ?> rounded-2xl p-4">
                                <span class="text-[9px] font-black <?php echo !empty($veri['not']) ? 'text-amber-500' : 'text-gray-400'; ?> uppercase tracking-widest block mb-1">📝 Sipariş Notu</span>
                                <span class="font-bold text-sm <?php echo !empty($veri['not']) ? 'text-amber-800' : 'text-gray-400 italic'; ?>">
                                    <?php echo !empty($veri['not']) ? htmlspecialchars($veri['not']) : 'Not bırakılmadı'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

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
                            <a href="islem.php?adres_sil=<?php echo $adr['adres_id']; ?>" onclick="return confirm('Bu adresi silmek istediğine emin misin komşu?')" class="text-[10px] font-black text-red-400 uppercase tracking-widest hover:text-red-600 transition">SİL</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if($esnaf_id): ?>
            <div id="vitrin" class="bg-white border border-gray-100 rounded-[2.5rem] p-10 shadow-sm">
                <h3 class="font-black text-2xl text-gray-800 tracking-tighter uppercase italic mb-8">Dükkan Vitrin Ayarları</h3>
                <form action="islem.php" method="POST" enctype="multipart/form-data" class="space-y-6">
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
            <input type="hidden" name="islem_turu" id="islem_turu">
            <div id="inputAlani"></div>
            <p class="text-[10px] text-gray-400 font-bold px-2 italic text-center uppercase tracking-widest leading-relaxed">Güvenlik için e-posta adresine bir kod göndereceğiz komşu.</p>
            <button type="submit" name="dogrulama_iste" class="w-full bg-gray-900 text-white py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-indigo-600 transition">KOD GÖNDER</button>
            <button type="button" onclick="modalKapat('guvenlikModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase text-center block">İptal Et</button>
        </form>
    </div>
</div>

<div id="profilFotoModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl text-center">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6 tracking-tighter">FOTOĞRAFI GÜNCELLE</h3>
        <form action="islem.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-left">
            <p class="text-[10px] text-gray-400 font-bold px-2 italic text-center uppercase tracking-widest leading-relaxed mb-4">Kendine yakışan güzel bir resim seç komşu!</p>
            <div class="space-y-2">
                <input type="file" name="profil_foto" accept="image/*" class="w-full p-4 bg-gray-50 rounded-2xl text-xs font-bold border-2 border-indigo-100 focus:border-indigo-600" required>
            </div>
            <button type="submit" name="profil_foto_guncelle" class="w-full bg-indigo-600 text-white py-4 rounded-2xl font-black uppercase tracking-tighter hover:bg-black transition mt-4 shadow-lg">FOTOĞRAFI YÜKLE</button>
            <button type="button" onclick="modalKapat('profilFotoModal')" class="w-full text-gray-400 font-bold py-2 text-[10px] uppercase text-center block">İptal Et</button>
        </form>
    </div>
</div>

<?php if($user_id): // Sadece sakin için adres modalları ?>
<div id="adresModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-[100] backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[3rem] p-10 shadow-2xl">
        <h3 class="font-black text-2xl text-gray-800 uppercase italic mb-6">Yeni Adres Ekle</h3>
        <form action="islem.php" method="POST" class="space-y-3">
            <input type="text" name="adres_basligi" placeholder="Adres Başlığı" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-600 text-sm font-bold" required>
            <div class="grid grid-cols-2 gap-3">
                <select name="il" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold cursor-not-allowed" readonly><option value="İstanbul">İstanbul</option></select>
                <select name="ilce" id="yeniIlce" onchange="mahalleDoldur(this.value, 'yeniMahalle')" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required><option value="">İlçe Seçin</option></select>
            </div>
            <select name="mahalle" id="yeniMahalle" class="w-full p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold border-2 border-transparent focus:border-indigo-600" required><option value="">Önce İlçe Seçin</option></select>
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="sokak" placeholder="Sokak" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
                <input type="text" name="bina_no" placeholder="Bina No" class="p-4 bg-gray-50 rounded-2xl outline-none text-sm font-bold">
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

<script>
// --- İSTANBUL ADRES MOTORU ---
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
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php 
include 'footer.php'; 
ob_end_flush();
?>