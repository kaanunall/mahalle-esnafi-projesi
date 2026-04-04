<?php
session_start();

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