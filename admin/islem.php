<?php

define('GUVENLIK_KONTROLU', true);

// 1. Veritabanı Dosyasını Dahil Et
include '../baglan.php'; 

// --- KRİTİK GÜVENLİK: YETKİ SIZMASI (IDOR / BROKEN ACCESS CONTROL) KORUMASI ---
// Sadece oturum açmış adminlerin bu dosyada işlem yapmasına izin ver
if (!isset($_SESSION['admin_id'])) {
    die("Kritik Güvenlik İhlali: Bu işlemi yapmaya yetkiniz yok. Erişim loglandı.");
}
// -------------------------------------------------------------------------------

// --- SİTELER ARASI İSTEK SAHTECİLİĞİ (CSRF) KONTROLÜ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
}
// ------------------------------------------------------

/* ==========================================================================
   1. KULLANICI GÜNCELLEME İŞLEMİ (MIME KORUMALI YÜKLEME)
   ========================================================================== */
if (isset($_POST['kullanici_guncelle'])) {
    
    $user_id = $_POST['user_id'];
    $ad_soyad = $_POST['ad_soyad'];
    $email = $_POST['email'];
    $telefon = $_POST['telefon'];
    $sifre = trim($_POST['sifre']);

    // Güvenli Resim Yükleme (MIME Korumalı)
    if (isset($_FILES['user_logo']) && $_FILES['user_logo']['error'] == 0 && $_FILES['user_logo']['size'] > 0) {
        $uploads_dir = '../img/kullanicilar';
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['user_logo']['name'], PATHINFO_EXTENSION));

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['user_logo']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "user_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            
            if (move_uploaded_file($_FILES['user_logo']['tmp_name'], $uploads_dir . '/' . $yeni_ad)) {
                // Eski resmi bul ve sil
                $eski_sorgu = $db->prepare("SELECT logo FROM kullanici_giris WHERE user_id = ?");
                $eski_sorgu->execute([$user_id]);
                $eski_resim = $eski_sorgu->fetch(PDO::FETCH_ASSOC)['logo'];
                if ($eski_resim && file_exists($uploads_dir . '/' . $eski_resim)) {
                    unlink($uploads_dir . '/' . $eski_resim);
                }

                $sorgu = $db->prepare("UPDATE kullanici_giris SET ad_soyad = ?, email = ?, telefon = ?, logo = ? WHERE user_id = ?");
                $sorgu->execute([$ad_soyad, $email, $telefon, $yeni_ad, $user_id]);
            }
        } else {
            die("Güvenlik İhlali: Zararlı veya desteklenmeyen dosya türü engellendi.");
        }
    } else {
        $sorgu = $db->prepare("UPDATE kullanici_giris SET ad_soyad = ?, email = ?, telefon = ? WHERE user_id = ?");
        $sorgu->execute([$ad_soyad, $email, $telefon, $user_id]);
    }

    // Şifre güncellenmişse
    if (!empty($sifre)) {
        $hashli_sifre = password_hash($sifre, PASSWORD_DEFAULT);
        $db->prepare("UPDATE kullanici_giris SET sifre = ? WHERE user_id = ?")->execute([$hashli_sifre, $user_id]);
    }

    header("Location: kullanicilar.php?durum=ok");
    exit;
}

/* ==========================================================================
   2. ESNAF GÜNCELLEME İŞLEMİ (MIME KORUMALI YÜKLEME)
   ========================================================================== */
if (isset($_POST['esnaf_guncelle'])) {
    
    $dukkan_id = $_POST['dukkan_id'];
    $dukkan_adi = $_POST['dukkan_adi'];
    $esnaf_tipi = $_POST['esnaf_tipi'];
    $telefon = $_POST['telefon'];
    $ilce = $_POST['ilce'];
    $mahalle = $_POST['mahalle'];
    $sokak = $_POST['sokak'];
    $bina_no = $_POST['bina_no'];
    $dukkan_aciklama = $_POST['dukkan_aciklama'];

    // Güvenli Logo Yükleme (MIME Korumalı)
    if (isset($_FILES['dukkan_logo']) && $_FILES['dukkan_logo']['error'] == 0 && $_FILES['dukkan_logo']['size'] > 0) {
        $uploads_dir = '../img/dukkanlar';
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['dukkan_logo']['name'], PATHINFO_EXTENSION));

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['dukkan_logo']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "dukkan_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            
            if (move_uploaded_file($_FILES['dukkan_logo']['tmp_name'], $uploads_dir . '/' . $yeni_ad)) {
                $eski_sorgu = $db->prepare("SELECT dukkan_logo FROM esnaflar WHERE dukkan_id = ?");
                $eski_sorgu->execute([$dukkan_id]);
                $eski_resim = $eski_sorgu->fetch(PDO::FETCH_ASSOC)['dukkan_logo'];
                if ($eski_resim && file_exists($uploads_dir . '/' . $eski_resim)) {
                    unlink($uploads_dir . '/' . $eski_resim);
                }

                $sorgu = $db->prepare("UPDATE esnaflar SET dukkan_adi = ?, esnaf_tipi = ?, ilce = ?, mahalle = ?, sokak = ?, bina_no = ?, dukkan_aciklama = ?, dukkan_logo = ? WHERE dukkan_id = ?");
                $sorgu->execute([$dukkan_adi, $esnaf_tipi, $ilce, $mahalle, $sokak, $bina_no, $dukkan_aciklama, $yeni_ad, $dukkan_id]);
            }
        } else {
            die("Güvenlik İhlali: Zararlı veya desteklenmeyen dosya türü engellendi.");
        }
    } else {
        $sorgu = $db->prepare("UPDATE esnaflar SET dukkan_adi = ?, esnaf_tipi = ?, ilce = ?, mahalle = ?, sokak = ?, bina_no = ?, dukkan_aciklama = ? WHERE dukkan_id = ?");
        $sorgu->execute([$dukkan_adi, $esnaf_tipi, $ilce, $mahalle, $sokak, $bina_no, $dukkan_aciklama, $dukkan_id]);
    }

    // Telefon Güncelleme (esnaf_giris tablosunda)
    $db->prepare("UPDATE esnaf_giris SET telefon = ? WHERE dukkan_id = ?")->execute([$telefon, $dukkan_id]);

    header("Location: esnaflar.php?durum=ok");
    exit;
}

/* ==========================================================================
   3. SİPARİŞ DURUMU GÜNCELLEME
   ========================================================================== */
if (isset($_POST['siparis_durum_guncelle'])) {
    $siparis_id = $_POST['siparis_id'];
    $durum = $_POST['yeni_durum'];

    $sorgu = $db->prepare("UPDATE siparisler SET durum = ? WHERE siparis_id = ?");
    $sorgu->execute([$durum, $siparis_id]);

    header("Location: siparisler.php?durum=ok");
    exit;
}

?>