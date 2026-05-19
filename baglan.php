<?php
// ==========================================================================
// ESNAFIM MERKEZİ BAĞLANTI VE GÜVENLİK DOSYASI (Nihai Production Sürümü V2)
// ==========================================================================

// 1. Hataları kullanıcıya gösterme, arka planda log dosyasına yaz
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// 2. Session (Oturum) Güvenlik Ayarları
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'secure' => true,      // Sadece HTTPS (Kilitli) bağlantılarda çalışır
        'httponly' => true,    // Tarayıcıdan Javascript ile çerez çalınmasını (XSS) engeller
        'samesite' => 'None'    // CSRF korumasını artırır (İyzico dönüşünde sorun çıkarsa 'None' yaparsın)
    ]);
    session_start();
}

// 3. User-Agent (Tarayıcı) Parmak İzi Kontrolü (Session Hijacking Koruması)
if (isset($_SESSION['user_agent'])) {
    if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
        session_unset();
        session_destroy();
        header("Location: giris.php?durum=guvenlik_ihlali");
        exit;
    }
} else {
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
}

// 4. Sitelere Arası İstek Sahteciliği (CSRF) İçin Global Token Üretimi
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 5. Config Dosyasını Sağlam Yol (Absolute Path) ile Dahil Et
// ChatGPT Önerisi: Include zincirlerinde yolun bozulmasını tamamen engeller.
require_once __DIR__ . '/config.php';

// 6. Güvenli PDO Veritabanı Bağlantısı (utf8mb4 Desteği ve Bilgi İfşası Engeli)
try {
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
} catch (PDOException $e) {
    // Kritik veritabanı şifrelerini ekrana basma, gizlice error_log'a kaydet!
    error_log($e->getMessage());
    die("Sistem bağlantı hatası oluştu. Lütfen daha sonra tekrar deneyiniz.");
}
?>