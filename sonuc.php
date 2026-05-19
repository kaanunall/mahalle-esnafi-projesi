<?php
ob_start();
// O tehlikeli file_get_contents ve txt okuma kodlarını BURADAN TAMAMEN SİLDİK!

require_once 'baglan.php'; 
require_once 'iyzipay/IyzipayBootstrap.php';
IyzipayBootstrap::init();

define('GUVENLIK_KONTROLU', true);

require_once 'ayarlar.php';

$options = new \Iyzipay\Options();
$options->setApiKey(IYZICO_API_KEY);
$options->setSecretKey(IYZICO_SECRET_KEY);
$options->setBaseUrl(IYZICO_BASE_URL);

$token = isset($_POST['token']) ? $_POST['token'] : null;
$siparis_no_get = isset($_GET['siparis_no']) ? $_GET['siparis_no'] : null;
if (!$token) { die("Geçersiz işlem."); }

$request = new \Iyzipay\Request\RetrieveCheckoutFormRequest();
$request->setLocale("tr");
$request->setToken($token);
$checkoutForm = \Iyzipay\Model\CheckoutForm::retrieve($request, $options);


$siparis_no = $checkoutForm->getConversationId(); 
if (empty($siparis_no)) { $siparis_no = $siparis_no_get; }

$odeme_basarili = (strtolower($checkoutForm->getPaymentStatus()) == "success");


if ($odeme_basarili) {
    // --- GÜVENLİK GÜNCELLEMESİ: İDEMPOTENSİ VE ÇİFT KAYIT KORUMASI ---
    // Bu sipariş numarasının veritabanında zaten kayıtlı olup olmadığını kontrol ediyoruz
    $duplicat_kontrol = $db->prepare("SELECT COUNT(*) FROM siparisler WHERE siparis_no = ?");
    $duplicat_kontrol->execute([$siparis_no]);
    $zaten_islenmis_mi = $duplicat_kontrol->fetchColumn();

    if ($zaten_islenmis_mi > 0) {
        // Bu sipariş daha önce zaten işlenmiş ve DB'ye yazılmış! (Kullanıcı F5 atmış veya çift istek gelmiş)
        // Tekrar INSERT yapmıyoruz (Double Payment / Duplicate önlendi), direkt başarı ekranını tetikliyoruz.
        $odeme_basarili = true;
    } 
    // Eğer sipariş veritabanında yoksa ve session hazırlığı aktifse (İlk Kez Kayıt Akışı)
    else if (isset($_SESSION['siparis_hazirlik'])) {
        // Verileri sessiondan çekiyoruz
        $hazirlik = $_SESSION['siparis_hazirlik'];
        $u_id = $_SESSION['user_id'] ?? null;
        $e_id = $_SESSION['esnaf_id'] ?? null;
        $user_id = $u_id ?: $e_id;

        // Siparişleri döngü ile veritabanına kaydediyoruz
        foreach ($hazirlik['secili_urun_keys'] as $key) {
            if (isset($_SESSION['sepet'][$key])) {
                $urun = $_SESSION['sepet'][$key];
                $toplam_fiyat = $urun['fiyat'] * $urun['adet'];
                
                // Teslimat tarih ve saatlerini al
                $t_tarih = ($urun['tip'] == 'ayir') ? ($hazirlik['teslim_tarihleri'][$key] ?? null) : null;
                $t_saat  = ($urun['tip'] == 'ayir') ? ($hazirlik['teslim_saatleri'][$key] ?? null) : null;

                $siparis_ekle = $db->prepare("INSERT INTO siparisler SET 
                    siparis_no = ?, user_id = ?, dukkan_id = ?, urun_id = ?, urun_adi = ?, 
                    adet = ?, fiyat = ?, toplam_fiyat = ?, teslimat_adresi = ?, 
                    sepet_tipi = ?, teslim_tarihi = ?, teslim_saati = ?, siparis_notu = ?, 
                    durum = 'beklemede', odeme_yontemi = ?, odeme_durumu = ?");
                
                $sonuc = $siparis_ekle->execute([
                    $siparis_no, $user_id, $urun['dukkan_id'], $urun['urun_id'], $urun['ad'], 
                    $urun['adet'], $urun['fiyat'], $toplam_fiyat, $hazirlik['teslimat_adresi'], 
                    $urun['tip'], $t_tarih, $t_saat, trim($hazirlik['siparis_notu']), 
                    $hazirlik['odeme_yontemi'], 'tamamlandı'
                ]);

                if ($sonuc) {
                    // SADECE SATIN ALINAN ÜRÜNÜ SEPETTEN SİL
                    unset($_SESSION['sepet'][$key]);
                    $sutun = $u_id ? "user_id" : "esnaf_id";
                    $p = explode('_', $key);
                    $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $p[0], $p[1] ?? 'normal']);
                }
            }
        }
        // İşlem bittiği için hazırlık session'ını temizle
        unset($_SESSION['siparis_hazirlik']);
    } else {
        // Eğer sipariş veritabanında yoksa VE session da uçmuşsa ters giden bir şeyler var demektir
        $odeme_basarili = false;
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşlem Sonucu | Esnafım</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full">
        <div class="bg-white rounded-[3rem] shadow-2xl overflow-hidden border border-gray-100 transform transition-all">
            
            <?php if ($odeme_basarili): ?>
                <div class="bg-indigo-600 p-10 text-center text-white relative">
                    <div class="w-20 h-20 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur-md">
                        <span class="text-4xl text-white">✅</span>
                    </div>
                    <h3 class="text-3xl font-black tracking-tighter uppercase italic">Ödeme Tamam!</h3>
                    <p class="text-indigo-100 text-[10px] font-bold uppercase mt-2 tracking-widest">Siparişin Esnafa Düştü Komşu</p>
                </div>

                <div class="p-10 text-center space-y-6">
                    <div class="space-y-2">
                        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Sipariş Numaran</p>
                        <p class="text-4xl font-black text-gray-900 tracking-tighter">#<?php echo htmlspecialchars($siparis_no); ?></p>
                    </div>

                    <div class="bg-indigo-50 p-6 rounded-3xl border border-indigo-100 italic text-indigo-700 text-sm">
                        "Teşekkür ederiz! Hazırlamaya başladık, mahallenin taze ürünleri yola çıkmak üzere."
                    </div>

                    <a href="index.php" class="block w-full bg-gray-900 hover:bg-black text-white font-bold py-5 rounded-2xl transition-all shadow-lg hover:shadow-indigo-200 uppercase text-xs tracking-[0.2em]">
                        Ana Sayfaya Dön
                    </a>
                </div>

            <?php else: ?>
                <div class="bg-red-500 p-10 text-center text-white">
                    <div class="w-20 h-20 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="text-4xl">❌</span>
                    </div>
                    <h3 class="text-2xl font-black tracking-tighter uppercase italic">Bir Aksi Gitti!</h3>
                </div>
                <div class="p-10 text-center space-y-6">
                    <p class="text-gray-500 text-sm font-medium leading-relaxed">
                        Ödeme sırasında bir sorunla karşılaştık:<br>
                        <span class="text-red-600 font-bold"><?php echo $checkoutForm->getErrorMessage(); ?></span>
                    </p>
                    <a href="sepetim.php" class="block w-full bg-red-500 text-white font-bold py-5 rounded-2xl uppercase text-xs tracking-widest">
                        Sepete Dön ve Tekrar Dene
                    </a>
                </div>
            <?php endif; ?>

            <div class="p-8 bg-gray-50 border-t border-gray-100 flex flex-col items-center gap-3">
                <h3 class="text-2xl font-bold text-indigo-600 italic">esnafım.</h3>
                <div class="flex items-center gap-2">
                    <img src="favicon.png" alt="Logo" class="w-8 h-8 object-contain opacity-80">
                    <span class="text-gray-400 text-[10px] font-bold uppercase tracking-widest">Mahalleden sevgilerle</span>
                </div>
            </div>
        </div>

        <p class="text-center mt-8 text-gray-400 text-[10px] uppercase tracking-widest">
            &copy; 2026 Esnafım | Pixel Yazılım A.Ş.
        </p>
    </div>

</body>
</html>