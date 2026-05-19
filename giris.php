<?php 
ob_start(); // Yönlendirme hatalarını önlemek için çıktı tamponlama
date_default_timezone_set('Europe/Istanbul');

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
    
    // --- CSRF GÜVENLİK KONTROLÜ ---
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan giriş engellendi.");
    }
    // ------------------------------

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
        $kod = rand(100000, 999999);
        $son_tarih = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $tablo = ($tip == "admin") ? "admin_giris" : (($tip == "esnaf") ? "esnaf_giris" : "kullanici_giris");

        $guncelle = $db->prepare("UPDATE $tablo SET dogrulama_kod = ?, kod_durum = 0, kod_son_tarih = ? WHERE email = ?");
        
        if($guncelle->execute([$kod, $son_tarih, $email])){
            // E-posta gönderimi
            mailGonder($email, "Giriş Onayı", $kod);

            // Veritabanı sütun isimlerine göre ID'leri belirle
            if ($tip == "admin") {
                $giris_id = $user->admin_id ?? $user->id;
                $giris_ad = "Yönetici";
            } elseif ($tip == "esnaf") {
                $giris_id = $user->esnaf_id;
                $giris_ad = "Esnaf";
            } else {
                $giris_id = $user->user_id;
                $giris_ad = $user->ad_soyad;
            }

            // ÖNEMLİ: header.php'nin hata vermemesi için bilgileri geçici bir session'da tutuyoruz
            $_SESSION['gecici_giris_data'] = [
                'email' => $email,
                'tip'   => $tip,
                'id'    => $giris_id,
                'ad'    => $giris_ad
            ];
            $adim = 2;
            $mesaj = "Güvenlik kodu e-posta adresinize gönderildi!";
        }
    } else {
        $mesaj = "E-posta veya şifre hatalı!";
    }
}

// 2. ADIM: Kod Doğrulama
if (isset($_POST['kodu_onayla'])) {
    
    // --- CSRF GÜVENLİK KONTROLÜ ---
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan kod onayı engellendi.");
    }
    // ------------------------------

    $girilen_kod = $_POST['dogrulama_kodu'];
    
    if (isset($_SESSION['gecici_giris_data'])) {
        $gecici = $_SESSION['gecici_giris_data'];
        $tablo = ($gecici['tip'] == "admin") ? "admin_giris" : (($gecici['tip'] == "esnaf") ? "esnaf_giris" : "kullanici_giris");
        $su_an = date('Y-m-d H:i:s');
        
        $kontrol = $db->prepare("SELECT * FROM $tablo WHERE email = ? AND dogrulama_kod = ? AND kod_son_tarih > ?");
        $kontrol->execute([$gecici['email'], $girilen_kod, $su_an]);
        $onay = $kontrol->fetch();

        if ($onay) {
            // --- GÜVENLİK HAMLESİ: SESSION HIJACKING KORUMASI ---
            session_regenerate_id(true); // Eski çalınabilir oturumu anında siler, temiz kimlik verir!

            // Başarılı giriş: Şimdi header.php'nin beklediği sessionları doldurabiliriz
            $_SESSION['rol'] = (int)$onay->rol; 
            
            if ($gecici['tip'] == "admin") {
                $_SESSION['admin_id'] = $gecici['id'];
            } elseif ($gecici['tip'] == "esnaf") {
                $_SESSION['esnaf_id'] = $gecici['id'];
            } else {
                $_SESSION['user_id']  = $gecici['id'];
                $_SESSION['ad_soyad'] = $gecici['ad'];
            }

            // Yönlendirme mantığı
            $yonlendir = ((int)$_SESSION['rol'] > 0) ? 'admin/index.php' : 'index.php';
            
            unset($_SESSION['gecici_giris_data']); // Geçici veriyi temizle
            echo "<script>window.location.href='$yonlendir';</script>";
            exit;
        } else {
            $adim = 2;
            $mesaj = "Doğrulama kodu hatalı veya süresi dolmuş!";
        }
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
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <input type="email" name="email" placeholder="E-posta" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all">
        
        <input type="password" name="sifre" placeholder="Şifre" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all">
        
        <button name="giris_deneme" 
                class="w-full bg-gray-900 text-white p-5 rounded-2xl font-black hover:bg-indigo-600 transition shadow-lg uppercase tracking-tighter">
            İlerle →
        </button>
        
        <div class="pt-4 flex flex-col gap-3">
            <a href="sifremi_unuttum.php" class="text-[10px] font-black text-indigo-400 uppercase tracking-widest hover:text-indigo-600 transition">Şifremi Unuttum</a>
            <a href="kayit_secim.php" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition">Hesabın yok mu? Kayıt Ol</a>
        </div>
        
    </form>

    <?php else: ?>
    <form method="POST" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <p class="text-gray-500 text-sm italic">E-postanıza gönderilen 6 haneli kodu aşağıya giriniz.</p>
        
        <input type="text" name="dogrulama_kodu" maxlength="6" placeholder="000000" required 
               class="w-full p-6 text-center text-5xl tracking-[1rem] font-black bg-gray-50 rounded-3xl border-2 border-indigo-500 outline-none text-indigo-600">
        
        <button name="kodu_onayla" 
                class="w-full bg-indigo-600 text-white p-5 rounded-2xl font-black hover:bg-black transition shadow-xl uppercase tracking-tighter">
            Doğrula ve Gir
        </button>
        
        <div class="pt-4">
            <a href="giris.php" class="text-xs font-bold text-gray-400 underline hover:text-gray-600">Bilgileri Güncelle</a>
        </div>
    </form>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>