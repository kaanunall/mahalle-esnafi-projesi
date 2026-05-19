<?php
require_once 'baglan.php'; 

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// --- GÜVENLİK KİLİDİNİ AÇIYORUZ ---
// ayarlar.php'ye erişebilmek için özel anahtarımızı tanımlıyoruz
if (!defined('GUVENLIK_KONTROLU')) {
    define('GUVENLIK_KONTROLU', true);
}
require_once 'ayarlar.php'; 
// ----------------------------------

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function mailGonder($alici_mail, $alici_ad, $kod) {
    global $db;

    // --- SADECE İSİM ÇEKME KISMI EKLENDİ ---
    $isim = "";
    // Kullanıcı tablosuna bak
    $sorgu = $db->prepare("SELECT ad_soyad FROM kullanici_giris WHERE email = ? LIMIT 1");
    $sorgu->execute([$alici_mail]);
    $kullanici = $sorgu->fetch(PDO::FETCH_ASSOC);

    if ($kullanici) {
        $isim = $kullanici['ad_soyad'];
    } else {
        // Esnaf tablosuna bak
        $sorgu2 = $db->prepare("SELECT e.dukkan_adi FROM esnaf_giris eg JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.email = ? LIMIT 1");
        $sorgu2->execute([$alici_mail]);
        $esnaf = $sorgu2->fetch(PDO::FETCH_ASSOC);
        // Veritabanında varsa onu, yoksa fonksiyona gelen $alici_ad'ı kullan
        $isim = $esnaf ? $esnaf['dukkan_adi'] : $alici_ad;
    }
    // ---------------------------------------

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_USER, 'Esnafım.');
        $mail->addAddress($alici_mail, $isim);

        $mail->isHTML(true);
        $mail->Subject = $kod . ' Doğrulama Kodun - Esnafım.';
        
        $mail->Body = "
        <div style='background-color: #f9fafb; padding: 40px; font-family: sans-serif;'>
            <div style='max-width: 500px; margin: 0 auto; background-color: #ffffff; border-radius: 24px; padding: 40px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #f3f4f6;'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <h1 style='color: #4f46e5; margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -1px;'>Esnafım.</h1>
                    <p style='color: #6b7280; font-size: 14px; margin-top: 5px;'>Güvenli Giriş Paneli</p>
                </div>
                
                <div style='text-align: center; padding: 20px; background-color: #f5f3ff; border-radius: 20px; margin-bottom: 30px;'>
                    <p style='color: #4338ca; font-size: 14px; font-weight: 600; margin-bottom: 10px; text-transform: uppercase;'>Doğrulama Kodun</p>
                    <h2 style='color: #111827; font-size: 42px; margin: 0; font-weight: 900; letter-spacing: 8px;'>$kod</h2>
                </div>
                
                <p style='color: #4b5563; font-size: 15px; line-height: 24px; text-align: center;'>
                    Merhaba <strong>$isim</strong>,<br>
                    Hesabına erişmek için yukarıdaki kodu kullanabilirsin. Bu kod 10 dakika boyunca geçerlidir.
                </p>
                
                <hr style='border: 0; border-top: 1px solid #f3f4f6; margin: 30px 0;'>
                
                <p style='color: #9ca3af; font-size: 12px; text-align: center;'>
                    © 2026 Esnafım. Platformu
                </p>
            </div>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>