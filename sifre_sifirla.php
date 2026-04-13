<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'baglan.php';

if (isset($_SESSION['rol'])) { header("Location: index.php"); exit; }

$mesaj = "";
$mesaj_tipi = "";
$token_gecerli = false;
$kullanici_tipi = ""; // 'kullanici' veya 'esnaf'
$email = "";

// Token kontrolü
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    $su_an = date('Y-m-d H:i:s');
    
    // Kullanıcı tablosunda ara
    $k_sorgu = $db->prepare("SELECT email FROM kullanici_giris WHERE reset_token = ? AND reset_expires > ?");
    $k_sorgu->execute([$token, $su_an]);
    if ($k_res = $k_sorgu->fetch(PDO::FETCH_ASSOC)) {
        $token_gecerli = true;
        $kullanici_tipi = "kullanici";
        $email = $k_res['email'];
    } else {
        // Esnaf tablosunda ara
        $e_sorgu = $db->prepare("SELECT email FROM esnaf_giris WHERE reset_token = ? AND reset_expires > ?");
        $e_sorgu->execute([$token, $su_an]);
        if ($e_res = $e_sorgu->fetch(PDO::FETCH_ASSOC)) {
            $token_gecerli = true;
            $kullanici_tipi = "esnaf";
            $email = $e_res['email'];
        }
    }

    if (!$token_gecerli) {
        $mesaj = "Geçersiz veya süresi dolmuş bir bağlantı kullandınız. Lütfen tekrar şifre sıfırlama talebinde bulunun.";
        $mesaj_tipi = "hata";
    }
} else {
    header("Location: sifremi_unuttum.php");
    exit;
}

// Şifre Kaydetme İşlemi
if (isset($_POST['yeni_sifre_kaydet']) && $token_gecerli) {
    if (empty($_POST['sifre_1']) || empty($_POST['sifre_2'])) {
        $mesaj = "Lütfen tüm alanları doldurun.";
        $mesaj_tipi = "hata";
    } elseif ($_POST['sifre_1'] !== $_POST['sifre_2']) {
        $mesaj = "Şifreler uyuşmuyor, lütfen tekrar deneyin.";
        $mesaj_tipi = "hata";
    } elseif (strlen($_POST['sifre_1']) < 6) {
        $mesaj = "Şifreniz en az 6 karakter olmalıdır.";
        $mesaj_tipi = "hata";
    } else {
        // Şifreyi şifreleme ve DB güncelleme
        $yeni_hash = password_hash($_POST['sifre_1'], PASSWORD_DEFAULT);
        
        $tablo = ($kullanici_tipi == "kullanici") ? "kullanici_giris" : "esnaf_giris";
        
        // Şifreyi güncelle ve token'ı temizle
        $guncelle = $db->prepare("UPDATE $tablo SET sifre = ?, reset_token = NULL, reset_expires = NULL WHERE email = ?");
        
        if ($guncelle->execute([$yeni_hash, $email])) {
            $mesaj = "Şifreniz başarıyla güncellendi! Artık yeni şifrenizle giriş yapabilirsiniz.";
            $mesaj_tipi = "ok";
            $token_gecerli = false; // Formu gizlemek için
        } else {
            $mesaj = "Güncelleme sırasında bir hata oluştu.";
            $mesaj_tipi = "hata";
        }
    }
}

include 'header.php';
?>

<main class="max-w-md mx-auto mt-20 p-10 bg-white rounded-[3rem] shadow-2xl border border-gray-50 text-center">
    <div class="mb-6 flex justify-center">
        <div class="w-16 h-16 bg-amber-50 rounded-full flex items-center justify-center text-amber-500 text-2xl shadow-sm">
            <i class="fa-solid fa-key"></i>
        </div>
    </div>
    
    <h2 class="text-3xl font-black text-gray-900 uppercase italic tracking-tighter mb-2">Yeni Şifre</h2>
    <p class="text-gray-500 font-medium mb-8 text-sm leading-relaxed">Lütfen hesabınız için güçlü ve hatırlayabileceğiniz yeni bir şifre belirleyin.</p>

    <?php if($mesaj): ?>
        <div class="<?php echo $mesaj_tipi == 'ok' ? 'bg-green-50 text-green-700 border-green-100' : 'bg-red-50 text-red-700 border-red-100'; ?> p-4 rounded-2xl text-center mb-6 font-bold text-xs border">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($token_gecerli): ?>
    <form method="POST" class="space-y-4">
        <input type="password" name="sifre_1" placeholder="Yeni Şifre" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none transition-all">
        
        <input type="password" name="sifre_2" placeholder="Yeni Şifre (Tekrar)" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none transition-all">
        
        <button name="yeni_sifre_kaydet" 
                class="w-full bg-amber-500 text-white p-5 rounded-2xl font-black hover:bg-amber-600 transition shadow-lg uppercase tracking-widest text-sm">
            Şifremi Güncelle
        </button>
    </form>
    <?php endif; ?>
    
    <?php if(!$token_gecerli || $mesaj_tipi == "hata"): ?>
    <div class="pt-6 mt-6 border-t border-gray-100">
        <a href="giris.php" class="text-xs font-bold text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition">Giriş Ekranına Git</a>
        <br><br>
        <a href="sifremi_unuttum.php" class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition">Yeni Bağlantı İste</a>
    </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
