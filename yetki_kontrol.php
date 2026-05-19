<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'baglan.php';

/**
 * Sayfa Yetki Kontrol Fonksiyonu
 * @param array $izin_verilen_roller İzin verilen rol listesi (örn: [1, 2, 3])
 */
function yetkiKontrol($izin_verilen_roller = []) {
    // 1. Giriş yapılmamışsa direkt şutla
    if (!isset($_SESSION['rol'])) {
        header("Location: ../giris.php?hata=giris_gerekli");
        exit;
    }

    $mevcut_rol = (int)$_SESSION['rol'];

    // 2. Eğer mevcut rol izin verilenler listesinde yoksa şutla
    if (!in_array($mevcut_rol, $izin_verilen_roller)) {
        // Rol 0 ise (Esnaf/Kullanıcı) ana sayfaya, değilse login'e
        if ($mevcut_rol === 0) {
            header("Location: ../index.php?hata=yetkisiz_alan");
        } else {
            header("Location: ../giris.php?hata=yetkisiz_erisim");
        }
        exit;
    }
}

/**
 * Admin Bilgilerini Getir (Sadece Admin Paneli İçin)
 */
// Admin verilerini çeken fonksiyonu da yeni sütun adına göre güncelleyelim
function getAdminData($db, $admin_id) {
    $sorgu = $db->prepare("SELECT * FROM admin_giris WHERE admin_id = ?");
    $sorgu->execute([$admin_id]);
    return $sorgu->fetch(PDO::FETCH_ASSOC);
}
?>