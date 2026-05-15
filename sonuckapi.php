<?php
ob_start();
session_start();
require_once 'baglan.php';
include 'header.php';

// 1. Giriş ve Kimlik Kontrolü
$u_id = $_SESSION['user_id'] ?? null;
$e_id = $_SESSION['esnaf_id'] ?? null;
$kimlik_id = $u_id ?: $e_id;

if (!$kimlik_id) {
    echo "<div class='max-w-4xl mx-auto my-20 p-10 bg-red-50 text-red-600 font-bold text-center border-2 border-dashed border-red-200 rounded-[3rem]'>Sipariş vermek için giriş yapmalısınız.</div>";
    include 'footer.php';
    exit;
}

// 2. Yenileme (F5) ve Doğrudan Giriş Engeli
// Eğer POST yoksa ve session'da kayıtlı bir sipariş no yoksa index'e atar
if (!isset($_POST['siparis_ver']) && !isset($_SESSION['son_siparis_no'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// 3. Veritabanı Kayıt İşlemi (Sadece Form Gönderildiyse Çalışır)
if (isset($_POST['siparis_ver']) && !empty($_SESSION['sepet'])) {
    
    $secili_urunler_id = $_POST['secili_urunler'] ?? [];
    $secili_adres = $_POST['secili_adres_metni'] ?? 'Adres Belirtilmedi';
    $siparis_notu = $_POST['siparis_notu'] ?? '';
    
    // 3.1 Müşteri Bilgisini Çek (Bildirim için)
    $musteri_sor = $db->prepare("SELECT ad_soyad, telefon, email FROM kullanici_giris WHERE user_id = ?");
    $musteri_sor->execute([$kimlik_id]);
    $musteri_bilgi = $musteri_sor->fetch(PDO::FETCH_ASSOC);
    $musteri_adi    = $musteri_bilgi['ad_soyad'] ?? 'Bir Müşteri';
    $musteri_tel    = $musteri_bilgi['telefon']  ?? 'Belirtilmemiş';
    $musteri_email  = $musteri_bilgi['email']    ?? 'Belirtilmemiş';

    // Aynı anda alınan ürünleri gruplamak için tek bir Sipariş Numarası
    $siparis_no = "K-" . rand(100000, 999999);

    try {
        $db->beginTransaction();

        foreach ($secili_urunler_id as $id) {
            if (isset($_SESSION['sepet'][$id])) {
                $urun = $_SESSION['sepet'][$id];
                
                // Veri Hazırlığı
                $adet = (int)$urun['adet'];
                $birim_fiyat = (float)$urun['fiyat'];
                $urun_toplam_fiyat = $birim_fiyat * $adet; // Adet x Fiyat
                
                // Formdan gelen veya varsayılan tarihler
                $tarih = $_POST['teslim_tarihi'][$id] ?? date('Y-m-d');
                $saat = $_POST['teslim_saati'][$id] ?? date('H:i');
                
                // Sepet tipi (ayir veya normal)
                $sepet_tipi = $urun['sepet_tipi'] ?? 'normal';
                $dukkan_id = $urun['dukkan_id'] ?? 0;

                // SENİN TABLONLA %100 UYUMLU SORGUDUR (siparis_id hariç, o otomatik artar)
                $kaydet = $db->prepare("INSERT INTO siparisler SET 
                    siparis_no = ?,
                    user_id = ?,
                    dukkan_id = ?,
                    urun_id = ?,
                    urun_adi = ?,
                    adet = ?,
                    fiyat = ?,
                    toplam_fiyat = ?,
                    teslimat_adresi = ?,
                    sepet_tipi = ?,
                    teslim_tarihi = ?,
                    teslim_saati = ?,
                    siparis_notu = ?,
                    durum = ?,
                    odeme_yontemi = ?,
                    odeme_durumu = ?
                ");
                
                $kaydet->execute([
                    $siparis_no,
                    $kimlik_id,
                    $dukkan_id,
                    $id,
                    $urun['urun_adi'] ?? ($urun['ad'] ?? 'İsimsiz Ürün'),
                    $adet,
                    $birim_fiyat,
                    $urun_toplam_fiyat,
                    $secili_adres,
                    $sepet_tipi,
                    $tarih,
                    $saat,
                    $siparis_notu,
                    'Beklemede', // durum sütunu
                    'kapida',    // odeme_yontemi (isteğine göre sabitlendi)
                    'Beklemede'  // odeme_durumu (isteğine göre sabitlendi)
                ]);

                // BİLDİRİM EKLE (Dükkan Sahibi İçin)
                $urun_adi_bildirim = $urun['urun_adi'] ?? ($urun['ad'] ?? 'İsimsiz Ürün');
                $not_satiri = !empty(trim($siparis_notu)) ? "<br><b>📝 Sipariş Notu:</b> " . htmlspecialchars($siparis_notu) : "";
                $bildirim_mesaj = json_encode([
                    'baslik'  => 'Kapıda Ödeme Siparişi',
                    'ad'      => $musteri_adi,
                    'tel'     => $musteri_tel,
                    'email'   => $musteri_email,
                    'adres'   => $secili_adres,
                    'urun'    => $urun_adi_bildirim,
                    'adet'    => $adet,
                    'not'     => trim($siparis_notu),
                ], JSON_UNESCAPED_UNICODE);
                $bildirim_ekle = $db->prepare("INSERT INTO bildirimler SET dukkan_id = ?, mesaj = ?");
                $bildirim_ekle->execute([$dukkan_id, $bildirim_mesaj]);

                // Kayıt başarılıysa ürünü sepetten sil
                unset($_SESSION['sepet'][$id]);
            }
        }

        $db->commit();

        // Başarı ekranı için bilgileri session'a al ve yönlendir (PRG yapısı)
        $_SESSION['son_siparis_no'] = $siparis_no;
        $_SESSION['son_siparis_adres'] = $secili_adres;
        
        header("Location: sonuckapi.php?islem=tamam&no=" . $siparis_no);
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        die("Kritik Hata: " . $e->getMessage());
    }
}

// 4. BAŞARI EKRANI (PRG Sonrası Gösterim)
$goster_no = $_SESSION['son_siparis_no'] ?? ($_GET['no'] ?? 'Bulunamadı');
$goster_adres = $_SESSION['son_siparis_adres'] ?? 'Adres Bilgisi Yok';

// Durumu veritabanından çekelim ki esnaf değiştirirse burası da güncellensin (DİNAMİK)
$durum_cek = $db->prepare("SELECT durum FROM siparisler WHERE siparis_no = ? LIMIT 1");
$durum_cek->execute([$goster_no]);
$guncel_durum = $durum_cek->fetchColumn() ?: 'Beklemede';

// Duruma göre renkler
$renk_class = "bg-amber-100 text-amber-700 border-amber-200";
if($guncel_durum == "Hazırlanıyor") $renk_class = "bg-blue-100 text-blue-700 border-blue-200";
if($guncel_durum == "Teslim Edildi") $renk_class = "bg-green-100 text-green-700 border-green-200";
?>

<main class="max-w-2xl mx-auto px-6 py-20">
    <div class="text-center mb-12">
        <div class="inline-flex items-center justify-center w-24 h-24 bg-indigo-100 text-indigo-600 rounded-full mb-6 shadow-sm border-4 border-white">
            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
        </div>
        <h1 class="text-5xl font-black text-gray-900 tracking-tighter mb-4 italic">Sipariş Alındı!</h1>
        <p class="text-gray-400 font-bold uppercase text-[10px] tracking-[0.3em]">Komşun hazırlıklara başladı.</p>
    </div>

    <div class="bg-white rounded-[3rem] border border-gray-100 shadow-2xl overflow-hidden">
        <div class="p-10 border-b border-gray-50 bg-gray-50/50 flex justify-between items-center">
            <div>
                <span class="text-gray-400 font-bold uppercase text-[10px] block mb-1">Takip Numarası</span>
                <span class="text-3xl font-black text-indigo-600"><?php echo htmlspecialchars($goster_no); ?></span>
            </div>
            <span class="px-4 py-2 rounded-2xl font-black text-xs uppercase tracking-tighter border <?php echo $renk_class; ?>">
                <?php echo $guncel_durum; ?>
            </span>
        </div>
        
        <div class="p-10 space-y-8">
            <div class="flex justify-between items-center">
                <span class="text-gray-500 font-bold text-sm uppercase">Ödeme Tipi</span>
                <span class="font-black text-gray-900">💵 Kapıda Ödeme</span>
            </div>

            <div class="pt-6 border-t border-gray-50">
                <p class="text-[10px] font-black text-gray-400 uppercase mb-2 tracking-widest">Teslimat Adresi</p>
                <p class="text-sm text-gray-600 leading-relaxed font-bold"><?php echo htmlspecialchars($goster_adres); ?></p>
            </div>
        </div>
    </div>

    <div class="mt-12 flex flex-col md:flex-row gap-4">
        <a href="hesabim.php" class="flex-1 bg-gray-900 text-white text-center py-5 rounded-2xl font-black shadow-lg hover:bg-indigo-600 transition">Siparişlerime Bak</a>
        <a href="index.php" class="flex-1 bg-white border border-gray-100 text-gray-900 text-center py-5 rounded-2xl font-black shadow-sm hover:bg-gray-50 transition">Alışverişe Devam</a>
    </div>
</main>

<?php include 'footer.php'; ?>