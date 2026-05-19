<?php
ob_start();
require_once 'baglan.php'; // Çerez ayarları ve session_start artık tamamen buradan yönetiliyor.
require_once 'iyzipay/IyzipayBootstrap.php'; 
IyzipayBootstrap::init();

define('GUVENLIK_KONTROLU', true);

require_once 'ayarlar.php';

// 1. Session'dan hazırlanan sipariş verilerini çekelim
$siparis_verileri = $_SESSION['siparis_hazirlik'] ?? null;
$siparis_no = $siparis_verileri['siparis_no'] ?? null;

if (!$siparis_verileri || !$siparis_no) {
    die("Hata: Sipariş oturum verileri bulunamadı! Lütfen sepetten tekrar deneyin.");
}

// 2. Tutar hesaplama (Veritabanı yerine sepet session'ından yapıyoruz)
$toplam_tutar = 0;
$secili_keys = $siparis_verileri['secili_urun_keys'];

foreach ($secili_keys as $key) {
    if (isset($_SESSION['sepet'][$key])) {
        $urun = $_SESSION['sepet'][$key];
        $toplam_tutar += ($urun['fiyat'] * $urun['adet']);
    }
}

if ($toplam_tutar <= 0) {
    die("Hata: Ödenecek tutar sıfır veya geçersiz.");
}

$fiyat_format = number_format($toplam_tutar, 2, '.', ''); // Örn: 150.50

// Iyzipay Ayarları
$options = new \Iyzipay\Options();
$options->setApiKey(IYZICO_API_KEY);
$options->setSecretKey(IYZICO_SECRET_KEY);
$options->setBaseUrl(IYZICO_BASE_URL);

$request = new \Iyzipay\Request\CreateCheckoutFormInitializeRequest();
$request->setLocale("tr");
$request->setConversationId((string)$siparis_no); 
$request->setPrice($fiyat_format);
$request->setPaidPrice($fiyat_format);
$request->setCurrency("TRY");
$request->setBasketId("B" . $siparis_no);
$request->setPaymentGroup("PRODUCT");

// --- GÜVENLİK GÜNCELLEMESİ: SESSION ID URL'DEN KALDIRILDI ---
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'];
$base_dir = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
// odeme.php içindeki o satırı bulup sadece bununla değiştir:
$callbackUrl = $protocol . "://" . $domain . $base_dir . "/sonuc.php?siparis_no=" . $siparis_no;
$request->setCallbackUrl("https://mahallesnafim.com/sonuc.php?siparis_no=" . $siparis_no);

// Alıcı Bilgileri
$u_id = $_SESSION['user_id'] ?? 0;
$buyer = new \Iyzipay\Model\Buyer();
$buyer->setId("BY" . $u_id . "_" . time()); 
$buyer->setName("Müşteri");
$buyer->setSurname("Soyadı");
$buyer->setGsmNumber("+905000000000");
$buyer->setEmail("email@domain.com");
$buyer->setIdentityNumber("11111111111");
$buyer->setIp($_SERVER['REMOTE_ADDR']);
$buyer->setCity("Istanbul");
$buyer->setCountry("Turkey");
$buyer->setRegistrationAddress($siparis_verileri['teslimat_adresi']);
$request->setBuyer($buyer);

// Adres Bilgileri
$address = new \Iyzipay\Model\Address();
$address->setContactName("Müşteri Ad Soyad");
$address->setCity("Istanbul");
$address->setCountry("Turkey");
$address->setAddress($siparis_verileri['teslimat_adresi']);
$request->setShippingAddress($address);
$request->setBillingAddress($address);

// Sepet Kalemleri
$basketItems = array();
$firstBasketItem = new \Iyzipay\Model\BasketItem();
$firstBasketItem->setId("BI" . $siparis_no);
$firstBasketItem->setName("Mahalle Esnafi Toplu Siparis");
$firstBasketItem->setCategory1("Genel");
$firstBasketItem->setItemType("PHYSICAL");
$firstBasketItem->setPrice($fiyat_format);
$basketItems[0] = $firstBasketItem;
$request->setBasketItems($basketItems);

$checkoutFormInitialize = \Iyzipay\Model\CheckoutFormInitialize::create($request, $options);

if ($checkoutFormInitialize->getStatus() == "success") {
    // Formun düzgün görünmesi için basit bir HTML yapısı ekliyoruz
    echo '<!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Güvenli Ödeme</title>
        <style>body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #f3f4f6; padding: 20px; }</style>
    </head>
    <body>';
    echo $checkoutFormInitialize->getCheckoutFormContent();
    echo '<div id="iyzipay-checkout-form" class="responsive"></div>';
    echo '</body></html>';
} else {
    echo "<h3>Ödeme Başlatılamadı:</h3>";
    echo $checkoutFormInitialize->getErrorMessage();
    echo '<br><a href="sepetim.php">Sepete Dön</a>';
}
ob_end_flush();
?>