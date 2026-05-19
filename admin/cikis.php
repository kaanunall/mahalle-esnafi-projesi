<?php
ob_start();

// GÜVENLİK GÜNCELLEMESİ: Raw session_start yerine merkezi zırhımız olan baglan.php'yi çağırıyoruz
require_once '../baglan.php';

/* ==========================================================================
   CSRF GÜVENLİK KONTROLÜ (FORCED LOGOUT ENGELİ)
   Kötü niyetli kişilerin gizli linklerle admini habersizce sistemden atmasını engeller.
   ========================================================================== */
if (!isset($_GET['token']) || !hash_equals($_SESSION['csrf_token'], $_GET['token'])) {
    header("Location: index.php?durum=gecersiz_token");
    exit;
}

// 1. Tüm session (oturum) değişkenlerini temizle
$_SESSION = array();

// 2. Eğer oturum çerezleri varsa onları da imha et
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Oturumu tamamen sonlandır
session_destroy();

// 4. Kullanıcıyı giriş sayfasına yönlendir
header("Location: ../giris.php?durum=cikis");
exit;
?>