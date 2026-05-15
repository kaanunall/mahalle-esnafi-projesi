<?php 
ob_start(); // Yönlendirme hatalarını önlemek için çıktı tamponlama
date_default_timezone_set('Europe/Istanbul');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'fonksiyonlar.php'; 

// Oturum kontrolü - Zaten giriş yapmışsa yönlendir
if (isset($_SESSION['rol'])) {
    $yonlen = ((int)$_SESSION['rol'] > 0) ? 'admin/index.php' : 'index.php';
    header("Location: $yonlen");
    exit;
}

$mesaj = "";
$adim = 1;

// 1. ADIM: E-posta ve Şifre Kontrolü
if (isset($_POST['giris_deneme'])) {
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    
    $tip = "";
    $user = null;

    // --- 1. Kullanıcı Tablosu Kontrolü ---
    $sorgu = $db->prepare("SELECT * FROM kullanici_giris WHERE email = ?");
    $sorgu->execute([$email]);
    if ($res = $sorgu->fetch()) {
        $user = $res;
        $tip = "komsu";
    }

    if (!$user) {
        // --- 2. Esnaf Tablosu Kontrolü ---
        $sorgu = $db->prepare("SELECT * FROM esnaf_giris WHERE email = ?");
        $sorgu->execute([$email]);
        if ($res = $sorgu->fetch()) {
            $user = $res;
            $tip = "esnaf";
        }
    }

    if (!$user) {
        // --- 3. Admin Tablosu Kontrolü ---
        $sorgu = $db->prepare("SELECT * FROM admin_giris WHERE email = ?");
        $sorgu->execute([$email]);
        if ($res = $sorgu->fetch()) {
            $user = $res;
            $tip = "admin";
        }
    }

    // Şifre Doğrulama (Nesne yapısı: $user->sifre)
    if ($user && password_verify($sifre, $user->sifre)) {
        
        // Email doğrulama kontrolü (admin hariç)
        if ($tip != "admin" && isset($user->email_dogrulandi) && $user->email_dogrulandi == 0) {
            $dogrulama_kod = rand(100000, 999999);
            $kod_son_tarih = date("Y-m-d H:i:s", strtotime('+10 minutes'));
            
            $tablo = ($tip == "komsu") ? "kullanici_giris" : "esnaf_giris";
            $id_sutun = ($tip == "komsu") ? "user_id" : "esnaf_id";
            $id_deger = ($tip == "komsu") ? $user->user_id : $user->esnaf_id;
            $isim = ($tip == "komsu") ? $user->ad_soyad : $user->dukkan_adi;
            
            $db->prepare("UPDATE $tablo SET dogrulama_kod = ?, kod_son_tarih = ?, kod_durum = 0 WHERE $id_sutun = ?")
               ->execute([$dogrulama_kod, $kod_son_tarih, $id_deger]);
            mailGonder($email, $isim, $dogrulama_kod);
            
            if ($tip == "komsu") {
                $_SESSION['dogrulama_user_id'] = $user->user_id;
            } else {
                $_SESSION['dogrulama_esnaf_id'] = $user->esnaf_id;
            }
            $_SESSION['dogrulama_tipi'] = 'kayit';
            $_SESSION['dogrulama_email'] = $email;
            $_SESSION['giris_email'] = $email;
            
            echo "<script>window.location='dogrulama.php?islem=kayit';</script>";
            exit;
        }
        
        // Siber Güvenlik İyileştirmesi: Oturum Sabitleme (Session Fixation) Koruması
        session_regenerate_id(true);
        
        // Doğrudan giriş işlemi
        $_SESSION['rol'] = (int)($user->rol ?? 0); 
        
        if ($tip == "admin") {
            $_SESSION['admin_id'] = $user->admin_id ?? $user->id;
        } elseif ($tip == "esnaf") {
            $_SESSION['esnaf_id'] = $user->esnaf_id;
        } else {
            $_SESSION['user_id']  = $user->user_id;
            $_SESSION['ad_soyad'] = $user->ad_soyad;
        }

        $yonlendir = ((int)$_SESSION['rol'] > 0) ? 'admin/index.php' : 'index.php';
        echo "<script>window.location.href='$yonlendir';</script>";
        exit;
    } else {
        $mesaj = "E-posta veya şifre hatalı!";
    }
}

include 'header.php'; 
?>

<main class="max-w-md mx-auto mt-20 p-10 bg-white rounded-[3rem] shadow-2xl border border-gray-50 text-center">
    <h2 class="text-4xl font-black text-gray-900 uppercase italic tracking-tighter mb-2">Giriş Yap</h2>
    <p class="text-indigo-500 font-bold mb-8 uppercase text-xs tracking-widest">Mahallene Hoş Geldin</p>

    <?php if($mesaj): ?>
        <div class="bg-indigo-50 text-indigo-700 p-4 rounded-2xl text-center mb-6 font-bold text-xs border border-indigo-100">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($adim == 1): ?>
    <form method="POST" class="space-y-4">
        <input type="email" name="email" placeholder="E-posta" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all">
        
        <input type="password" name="sifre" placeholder="Şifre" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all">
        
        <button name="giris_deneme" 
                class="w-full bg-gray-900 text-white p-5 rounded-2xl font-black hover:bg-indigo-600 transition shadow-lg uppercase tracking-tighter">
            İlerle →
        </button>
        
        <div class="pt-4 flex items-center justify-between px-2">
            <a href="sifremi_unuttum.php" class="text-[10px] font-black text-gray-400 hover:text-indigo-600 transition">Şifremi Unuttum</a>
            <a href="kayit_secim.php" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition">Hesabın yok mu? Kayıt Ol</a>
        </div>
    </form>

    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>