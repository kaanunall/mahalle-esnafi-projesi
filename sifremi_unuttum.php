<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

if (isset($_SESSION['rol'])) { header("Location: index.php"); exit; }

$mesaj = "";
$mesaj_tipi = ""; // ok, hata

if (isset($_POST['sifre_sifirlama_talebi'])) {
    $email = trim($_POST['email']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = "Geçerli bir e-posta adresi girmelisiniz.";
        $mesaj_tipi = "hata";
    } else {
        // Tablolarda ara
        $kullanici = $db->prepare("SELECT user_id, ad_soyad FROM kullanici_giris WHERE email = ?");
        $kullanici->execute([$email]);
        $k_bilgi = $kullanici->fetch(PDO::FETCH_ASSOC);

        $esnaf = null;
        if(!$k_bilgi) {
            $esnaf_sorgu = $db->prepare("SELECT e.esnaf_id, d.dukkan_adi FROM esnaf_giris e JOIN esnaflar d ON e.dukkan_id = d.dukkan_id WHERE e.email = ?");
            $esnaf_sorgu->execute([$email]);
            $esnaf = $esnaf_sorgu->fetch(PDO::FETCH_ASSOC);
        }

        if ($k_bilgi || $esnaf) {
            $token = bin2hex(random_bytes(32));
            $expires = date("Y-m-d H:i:s", strtotime('+1 hour'));
            $isim = $k_bilgi ? $k_bilgi['ad_soyad'] : $esnaf['dukkan_adi'];
            
            // Veritabanını güncelle
            if ($k_bilgi) {
                $up = $db->prepare("UPDATE kullanici_giris SET reset_token = ?, reset_expires = ? WHERE email = ?");
            } else {
                $up = $db->prepare("UPDATE esnaf_giris SET reset_token = ?, reset_expires = ? WHERE email = ?");
            }
            
            if ($up->execute([$token, $expires, $email])) {
                // Email Gönder
                if (mailSifreSifirla($email, $isim, $token)) {
                    $mesaj = "Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.";
                    $mesaj_tipi = "ok";
                } else {
                    $mesaj = "Mail gönderiminde bir sorun oluştu. Lütfen daha sonra tekrar deneyin.";
                    $mesaj_tipi = "hata";
                }
            } else {
                $mesaj = "Sistemde geçici bir hata oluştu.";
                $mesaj_tipi = "hata";
            }
        } else {
            // Güvenlik: Email olmasa bile aynı başarılı mesajı veriyoruz ki sistemde hangi maillerin kayıtlı olduğu belli olmasın.
            $mesaj = "Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.";
            $mesaj_tipi = "ok";
        }
    }
}
include 'header.php';
?>

<main class="max-w-md mx-auto mt-20 p-10 bg-white rounded-[3rem] shadow-2xl border border-gray-50 text-center">
    <div class="mb-6 flex justify-center">
        <div class="w-16 h-16 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-600 text-2xl shadow-sm">
            <i class="fa-solid fa-lock"></i>
        </div>
    </div>
    
    <h2 class="text-3xl font-black text-gray-900 uppercase italic tracking-tighter mb-2">Şifremi Unuttum</h2>
    <p class="text-gray-500 font-medium mb-8 text-sm leading-relaxed">Hesabınıza ait e-posta adresini girin, size şifrenizi güvenle sıfırlayabileceğiniz bir bağlantı gönderelim.</p>

    <?php if($mesaj): ?>
        <div class="<?php echo $mesaj_tipi == 'ok' ? 'bg-green-50 text-green-700 border-green-100' : 'bg-red-50 text-red-700 border-red-100'; ?> p-4 rounded-2xl text-center mb-6 font-bold text-xs border">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($mesaj_tipi != 'ok'): ?>
    <form method="POST" class="space-y-4">
        <input type="email" name="email" placeholder="Kayıtlı E-posta Adresiniz" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all">
        
        <button name="sifre_sifirlama_talebi" 
                class="w-full bg-indigo-600 text-white p-5 rounded-2xl font-black hover:bg-indigo-700 transition shadow-lg uppercase tracking-widest text-sm">
            Sıfırlama Linki Gönder
        </button>
    </form>
    <?php endif; ?>
    
    <div class="pt-6 mt-6 border-t border-gray-100">
        <a href="giris.php" class="text-xs font-bold text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition"><i class="fa-solid fa-arrow-left mr-1"></i> Giriş Ekranına Dön</a>
    </div>
</main>

<?php include 'footer.php'; ?>
