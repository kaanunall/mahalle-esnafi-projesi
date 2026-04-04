<?php
// 1. Veritabanı ve Ayar Dosyalarını Dahil Et
include '../baglan.php'; 
include '../ayarlar.php'; // MAIL_HOST, MAIL_USER, MAIL_PASS, MAIL_PORT sabitlerini kullanacağız

// 2. PHPMailer Dosyalarını Manuel Dahil Et
require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/* ==========================================================================
   1. KULLANICI GÜNCELLEME İŞLEMİ
   ========================================================================== */
if (isset($_POST['kullanici_guncelle'])) {
    
    $user_id = $_POST['user_id'];
    $ad_soyad = $_POST['ad_soyad'];
    $email = $_POST['email'];
    $telefon = $_POST['telefon'];
    $sifre = trim($_POST['sifre']);

    // Resim Yükleme
    if ($_FILES['user_logo']['size'] > 0) {
        $uploads_dir = '../img/kullanicilar';
        @$tmp_name = $_FILES['user_logo']['tmp_name'];
        @$name = $_FILES['user_logo']['name'];
        
        $benzersizsayi1 = rand(20000, 32000);
        $benzersizsayi2 = rand(20000, 32000);
        $resimad = $benzersizsayi1 . $benzersizsayi2 . $name;
        
        if (!file_exists($uploads_dir)) {
            mkdir($uploads_dir, 0777, true);
        }

        @move_uploaded_file($tmp_name, "$uploads_dir/$resimad");

        $eskiresim_sor = $db->prepare("SELECT logo FROM kullanici_giris WHERE user_id=:id");
        $eskiresim_sor->execute(['id' => $user_id]);
        $eski_resim = $eskiresim_sor->fetch(PDO::FETCH_ASSOC);
        
        if ($eski_resim && $eski_resim['logo'] != "" && $eski_resim['logo'] != "default.png") {
            @unlink("../img/kullanicilar/" . $eski_resim['logo']);
        }

        $logo_guncelle = $db->prepare("UPDATE kullanici_giris SET logo=:logo WHERE user_id=:id");
        $logo_guncelle->execute(['logo' => $resimad, 'id' => $user_id]);
    }

    // Bilgi Güncelleme
    $sorgu = $db->prepare("UPDATE kullanici_giris SET 
        ad_soyad = :ad, 
        email = :email, 
        telefon = :tel 
        WHERE user_id = :id");
    
    $update = $sorgu->execute([
        'ad' => $ad_soyad,
        'email' => $email,
        'tel' => $telefon,
        'id' => $user_id
    ]);

    // Şifre Değişimi
    if (!empty($sifre)) {
        $sifre_guncelle = $db->prepare("UPDATE kullanici_giris SET sifre=:sifre WHERE user_id=:id");
        $sifre_guncelle->execute([
            'sifre' => md5($sifre),
            'id' => $user_id
        ]);
    }

    if ($update) {
        header("Location: kullanicilar.php?durum=ok");
    } else {
        header("Location: kullanicilar.php?durum=no");
    }
    exit;
}

/* ==========================================================================
   2. GERÇEK MAİL GÖNDERME İŞLEMİ (PHPMailer)
   ========================================================================== */
if (isset($_POST['mail_gonder'])) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST; 
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER; 
        $mail->Password   = MAIL_PASS; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_USER, 'Esnafım. Destek Ekibi');
        $mail->addAddress($_POST['mail_alici']);

        if (isset($_FILES['mail_dosya']) && $_FILES['mail_dosya']['size'] > 0) {
            $mail->addAttachment($_FILES['mail_dosya']['tmp_name'], $_FILES['mail_dosya']['name']);
        }

        $mail->isHTML(true);
        $mail->Subject = $_POST['mail_konu'];
        $mail->Body    = nl2br($_POST['mail_mesaj']);

        $mail->send();
        header("Location: mailbox.php?durum=ok");
    } catch (Exception $e) {
        header("Location: mailbox.php?durum=no&hata=" . $mail->ErrorInfo);
    }
    exit;
}

/* ==========================================================================
   3. GERÇEK MAİL SİLME İŞLEMİ (IMAP)
   ========================================================================== */
if (isset($_GET['mail_sil'])) {
    $mail_id = $_GET['mail_sil'];
    $box = isset($_GET['box']) && $_GET['box'] == 'sent' ? "[Gmail]/Sent Mail" : "INBOX";
    $mailbox_path = "{imap.gmail.com:993/imap/ssl}" . $box;

    $mbox = imap_open($mailbox_path, MAIL_USER, MAIL_PASS);

    if ($mbox) {
        imap_delete($mbox, $mail_id); 
        imap_expunge($mbox); 
        imap_close($mbox);
        header("Location: mailbox.php?durum=silindi&box=" . ($_GET['box'] ?? 'inbox'));
    } else {
        header("Location: mailbox.php?durum=hata");
    }
    exit;
}

/* ==========================================================================
   4. MAİL OKUMA İŞLEMİ (AJAX İÇİN)
   ========================================================================== */
if (isset($_GET['mail_oku'])) {
    $mail_id = $_GET['mail_oku'];
    $box_type = (isset($_GET['box']) && $_GET['box'] == 'sent') ? "[Gmail]/Sent Mail" : "INBOX";
    $mailbox_path = "{imap.gmail.com:993/imap/ssl}" . $box_type;

    $mbox = imap_open($mailbox_path, MAIL_USER, MAIL_PASS);
    
    if ($mbox) {
        $header = imap_headerinfo($mbox, $mail_id);
        
        // Mesaj içeriğini alıyoruz (Önce 1.1 html deniyoruz, yoksa 1 düz metin)
        $body = imap_fetchbody($mbox, $mail_id, 1.1);
        if ($body == "") { $body = imap_fetchbody($mbox, $mail_id, 1); }
        
        // Encoding kontrolü ve çözme
        $structure = imap_fetchstructure($mbox, $mail_id);
        if (@$structure->encoding == 3) { $body = base64_decode($body); }
        elseif (@$structure->encoding == 4) { $body = quoted_printable_decode($body); }

        $data = [
            'subject' => isset($header->subject) ? imap_utf8($header->subject) : '(Konu Yok)',
            'body' => nl2br(htmlspecialchars($body))
        ];
        
        header('Content-Type: application/json');
        echo json_encode($data);
        imap_close($mbox);
    }
    exit;
}
?>