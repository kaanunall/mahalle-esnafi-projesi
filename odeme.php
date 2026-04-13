<?php
ob_start();
// --- SESSION GÜVENLİK AYARI (Iyzipay Callback Sorunu İçin) ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'samesite' => 'Lax', 
        'path' => '/',
    ]);
    session_start();
}

require_once 'baglan.php';
require_once 'ayarlar.php';
require_once 'vendor/autoload.php';


// 1. Session'dan hazırlanan sipariş verilerini çekelim
$siparis_verileri = $_SESSION['siparis_hazirlik'] ?? null;
$siparis_no = $siparis_verileri['siparis_no'] ?? null;

if (!$siparis_verileri || !$siparis_no) {
    die("<div style='padding:50px; text-align:center;'><h3>Hata: Sipariş verileri bulunamadı!</h3><a href='sepetim.php'>Sepete Dön</a></div>");
}

// 2. Tutar hesaplama (Sepetteki seçili ürünler üzerinden)
$toplam_tutar = 0;
$secili_keys = $siparis_verileri['secili_urun_keys'] ?? [];

foreach ($secili_keys as $key) {
    if (isset($_SESSION['sepet'][$key])) {
        $urun = $_SESSION['sepet'][$key];
        $toplam_tutar += ($urun['fiyat'] * $urun['adet']);
    }
}

if ($toplam_tutar <= 0) {
    die("Hata: Ödenecek tutar geçersiz.");
}

$fiyat_format = number_format($toplam_tutar, 2, '.', '');

// 3. Iyzico Ayarları (Merkezi ayarlar.php'den Çekiliyor)
$options = new \Iyzipay\Options();
$options->setApiKey(trim(IYZICO_API_KEY));
$options->setSecretKey(trim(IYZICO_SECRET_KEY));
$options->setBaseUrl(IYZICO_BASE_URL);

$request = new \Iyzipay\Request\CreateCheckoutFormInitializeRequest();
$request->setLocale("tr");
$request->setConversationId((string)$siparis_no); 
$request->setPrice($fiyat_format);
$request->setPaidPrice($fiyat_format);
$request->setCurrency("TRY");
$request->setBasketId("B" . $siparis_no);
$request->setPaymentGroup("PRODUCT");

// --- CALLBACK URL DÜZELTME ---
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'];
// Proje klasör yolunu kontrol et (mahalle_esnafi ise aynen kalmalı)
$callbackUrl = SITE_URL . "/sonuc.php?siparis_no=" . $siparis_no;
$request->setCallbackUrl($callbackUrl);

// 4. Alıcı Bilgilerini Çekme
$u_id = $_SESSION['user_id'] ?? 0;
$e_id = $_SESSION['esnaf_id'] ?? 0;
$kimlik_id = $u_id ?: $e_id;

$ad_soyad = "Müşteri";
$email = "email@domain.com"; // Veritabanında varsa çekilmeli

if ($u_id) {
    $sorgu = $db->prepare("SELECT ad_soyad, email FROM kullanici_giris WHERE user_id = ?");
    $sorgu->execute([$u_id]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);
    if($user) {
        $ad_soyad = $user['ad_soyad'];
        $email = $user['email'];
    }
} elseif ($e_id) {
    $sorgu = $db->prepare("SELECT eg.email, e.dukkan_adi as ad_soyad FROM esnaf_giris eg JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.esnaf_id = ?");
    $sorgu->execute([$e_id]);
    $esnaf = $sorgu->fetch(PDO::FETCH_ASSOC);
    if($esnaf) {
        $ad_soyad = $esnaf['ad_soyad'];
        $email = $esnaf['email'];
    }
}

$buyer = new \Iyzipay\Model\Buyer();
$buyer->setId("" . $kimlik_id); 
$buyer->setName(trim($ad_soyad)); 
$buyer->setSurname("Musteri"); // Soyisim boş kalmamalı
$buyer->setGsmNumber("+905555555555"); // Telefon zorunlu olabilir
$buyer->setEmail(trim($email));
$buyer->setIdentityNumber("74300864791"); // TC Kimlik zorunlu olabilir
$buyer->setIp($_SERVER['REMOTE_ADDR']);
$buyer->setCity("Istanbul");
$buyer->setCountry("Turkey");
$buyer->setRegistrationAddress(trim($siparis_verileri['teslimat_adresi'] ?? "Adres Belirtilmedi"));
$request->setBuyer($buyer);

// Adres Bilgileri
$address = new \Iyzipay\Model\Address();
$address->setContactName(trim($ad_soyad));
$address->setCity("Istanbul");
$address->setCountry("Turkey");
$address->setAddress(trim($siparis_verileri['teslimat_adresi'] ?? "Adres Belirtilmedi"));
$request->setShippingAddress($address);
$request->setBillingAddress($address);

// Sepet Kalemleri
$basketItems = array();
$firstBasketItem = new \Iyzipay\Model\BasketItem();
$firstBasketItem->setId("BI" . $siparis_no);
$firstBasketItem->setName("Esnaf Siparis No: " . $siparis_no);
$firstBasketItem->setCategory1("Gıda/Hizmet");
$firstBasketItem->setItemType("PHYSICAL");
$firstBasketItem->setPrice($fiyat_format);
$basketItems[0] = $firstBasketItem;
$request->setBasketItems($basketItems);

// 5. Formu Oluştur
$checkoutFormInitialize = \Iyzipay\Model\CheckoutFormInitialize::create($request, $options);

if ($checkoutFormInitialize->getStatus() == "success") {
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Güvenli Ödeme | Esnafım</title>
        <style>
            body { 
                display: flex; 
                justify-content: center; 
                align-items: center; 
                min-height: 100vh; 
                background: #f1f5f9; 
                margin: 0;
                font-family: 'Inter', -apple-system, sans-serif;
            }
            #loader { width: 100%; max-width: 600px; padding: 20px; }
            .iyzipay-logo { text-align: center; margin-bottom: 20px; opacity: 0.6; font-weight: bold; color: #64748b; }
        </style>
    </head>
    <body>
        <div id="loader">
            <div class="iyzipay-logo">Güvenli Ödeme Sayfasına Yönlendiriliyorsunuz...</div>
            <div id="iyzipay-checkout-form" class="responsive"></div>
            <?php echo $checkoutFormInitialize->getCheckoutFormContent(); ?>
        </div>
    </body>
    </html>
    <?php
} else {
    echo "<div style='padding:50px; text-align:center; font-family:sans-serif;'>";
    echo "<h3 style='color:#ef4444;'>Ödeme Başlatılamadı!</h3>";
    echo "<p style='color:#64748b;'>" . $checkoutFormInitialize->getErrorMessage() . "</p>";
    echo "<br><a href='sepetim.php' style='padding:10px 20px; background:#6366f1; color:white; text-decoration:none; border-radius:8px;'>Sepete Dön</a>";
    echo "</div>";
}
ob_end_flush();
?>