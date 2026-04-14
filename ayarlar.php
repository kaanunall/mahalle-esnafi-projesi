<?php
// Bu bilgiler gizli kalmalı!
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USER', 'esnaf.iletisim.demo@gmail.com');
define('MAIL_PASS', 'abcd efgh ijkl mnop'); // Lütfen kendi Google Uygulama Şifrenizi giriniz
define('MAIL_PORT', 587);

// --- IYZICO ÖDEME SİSTEMİ BİLGİLERİ ---
// Gerçek ödeme almak için Base URL: 'https://api.iyzipay.com' olmalıdır.
// Anahtarları canlı sistemden alınca başındaki 'sandbox-' ibareleri KALKACAKTIR!
define('IYZICO_BASE_URL', 'https://sandbox-api.iyzipay.com');
define('IYZICO_API_KEY', 'sandbox-M3SsARsTGTCYGlcdvOnXbHrMfMst1Ost');
define('IYZICO_SECRET_KEY', 'sandbox-SkpLTkH9V2yTF7De7lhm8SQZLHCEZ9aL'); // Lütfen Gerçek Secret Key'inizi giriniz
?>