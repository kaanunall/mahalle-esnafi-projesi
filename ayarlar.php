<?php
// GÜVENLİK KALKANI: Dışarıdan biri URL'ye yazıp girmeye çalışırsa sistemi anında durdur!
if (!defined('GUVENLIK_KONTROLU')) {
    die('Bu dosyaya doğrudan erişim yasaktır!');
}


define('MAIL_HOST', '');
define('MAIL_USER', '');
define('MAIL_PASS', ''); 
define('MAIL_PORT', 587);

// --- IYZICO API AYARLARI ---
define('IYZICO_API_KEY', '');
define('IYZICO_SECRET_KEY', '');
define('IYZICO_BASE_URL', '');

?>