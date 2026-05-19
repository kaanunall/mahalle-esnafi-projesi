<?php 
ob_start(); 
date_default_timezone_set('Europe/Istanbul');

require_once 'baglan.php';
require_once 'fonksiyonlar.php'; 

$mesaj = "";
$adim = 1;

// --- GLOBAL CSRF GÜVENLİK KONTROLÜ EKLENDİ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
}
// ---------------------------------------------

// 1. ADIM: E-posta Kontrolü ve Doğrulama Kodu Gönderimi
if (isset($_POST['kod_gonder'])) {
    $email = trim($_POST['email']);
    $user = null;
    $tip = "";

    // --- 1. Kullanıcı Tablosu Kontrolü ---
    $sorgu = $db->prepare("SELECT * FROM kullanici_giris WHERE email = ?");
    $sorgu->execute([$email]);
    if ($sorgu->rowCount() > 0) {
        $tip = "komsu";
        $user = true;
    }

    if (!$user) {
        // --- 2. Esnaf Tablosu Kontrolü ---
        $sorgu = $db->prepare("SELECT * FROM esnaf_giris WHERE email = ?");
        $sorgu->execute([$email]);
        if ($sorgu->rowCount() > 0) {
            $tip = "esnaf";
            $user = true;
        }
    }

    if (!$user) {
        // --- 3. Admin Tablosu Kontrolü ---
        $sorgu = $db->prepare("SELECT * FROM admin_giris WHERE email = ?");
        $sorgu->execute([$email]);
        if ($sorgu->rowCount() > 0) {
            $tip = "admin";
            $user = true;
        }
    }

    if ($user) {
        $kod = rand(100000, 999999);
        $son_tarih = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $tablo = ($tip == "admin") ? "admin_giris" : (($tip == "esnaf") ? "esnaf_giris" : "kullanici_giris");

        $guncelle = $db->prepare("UPDATE $tablo SET dogrulama_kod = ?, kod_durum = 0, kod_son_tarih = ? WHERE email = ?");
        
        if ($guncelle->execute([$kod, $son_tarih, $email])) {
            $mailGitti = mailGonder($email, "Şifre Sıfırlama", $kod);
            
            if ($mailGitti) {
                $_SESSION['sifre_sifirlama_data'] = [
                    'email' => $email,
                    'tip'   => $tip,
                    'tablo' => $tablo
                ];
                $adim = 2;
                $mesaj = "Şifre yenileme kodunuz e-posta adresinize başarıyla gönderildi!";
            } else {
                $mesaj = "Kod üretildi fakat e-posta gönderilemedi. Lütfen SMTP ayarlarınızı kontrol edin.";
            }
        }
    } else {
        $mesaj = "Bu e-posta adresi ile sistemde kayıtlı bir komşumuz bulunamadı!";
    }
}

// 2. ADIM: Kod Doğrulama ve Güvenli Şifre Güncelleme (Bcrypt Hash)
if (isset($_POST['sifre_guncelle'])) {
    if (isset($_SESSION['sifre_sifirlama_data'])) {
        $data = $_SESSION['sifre_sifirlama_data'];
        $girilen_kod = trim($_POST['dogrulama_kodu']);
        $yeni_sifre = $_POST['yeni_sifre'];
        $yeni_sifre_tekrar = $_POST['yeni_sifre_tekrar'];
        $su_an = date('Y-m-d H:i:s');

        if ($yeni_sifre !== $yeni_sifre_tekrar) {
            $adim = 2;
            $mesaj = "Girdiğiniz yeni şifreler birbiriyle uyuşmuyor!";
        } else {
            // Kodun geçerliliğini ve süresini kontrol et
            $kontrol = $db->prepare("SELECT * FROM {$data['tablo']} WHERE email = ? AND dogrulama_kod = ? AND kod_son_tarih > ? AND kod_durum = 0");
            $kontrol->execute([$data['email'], $girilen_kod, $su_an]);
            
            if ($kontrol->rowCount() > 0) {
                // Şifreyi en üst düzey Bcrypt hash mimarisiyle şifreliyoruz
                $yeni_hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
                
                $guncelle = $db->prepare("UPDATE {$data['tablo']} SET sifre = ?, kod_durum = 1 WHERE email = ?");
                if ($guncelle->execute([$yeni_hash, $data['email']])) {
                    unset($_SESSION['sifre_sifirlama_data']);
                    header("Location: giris.php?durum=sifre_degisti");
                    exit;
                } else {
                    $adim = 2;
                    $mesaj = "Teknik bir sorun nedeniyle şifre güncellenemedi!";
                }
            } else {
                $adim = 2;
                $mesaj = "Doğrulama kodu hatalı, geçersiz veya süresi dolmuş!";
            }
        }
    } else {
        header("Location: giris.php");
        exit;
    }
}

include 'header.php'; 
?>

<main class="max-w-md mx-auto mt-20 p-10 bg-white rounded-[3rem] shadow-2xl border border-gray-50 text-center">
    <h2 class="text-4xl font-black text-gray-900 uppercase italic tracking-tighter mb-2">Şifre Yenile</h2>
    <p class="text-indigo-500 font-bold mb-8 uppercase text-xs tracking-widest">Hesabını Güvenle Kurtar</p>

    <?php if($mesaj): ?>
        <div class="bg-indigo-50 text-indigo-700 p-4 rounded-2xl text-center mb-6 font-bold text-xs border border-indigo-100">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($adim == 1): ?>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <p class="text-gray-500 text-sm italic mb-4">Sistemde kayıtlı olan e-posta adresinizi girdiğinizde, hesabınızı doğrulamak için tek kullanımlık 6 haneli bir kod göndereceğiz.</p>
        
        <input type="email" name="email" placeholder="Kayıtlı E-posta Adresiniz" required 
               class="w-full p-5 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all font-bold text-gray-800">
        
        <button type="submit" name="kod_gonder" 
                class="w-full bg-gray-900 text-white p-5 rounded-2xl font-black hover:bg-indigo-600 transition shadow-lg uppercase tracking-tighter">
            Doğrulama Kodu Gönder →
        </button>
        
        <div class="pt-4">
            <a href="giris.php" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-indigo-600 transition">← Giriş Sayfasına Dön</a>
        </div>
    </form>

    <?php else: ?>
    <form method="POST" class="space-y-4 text-left">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <p class="text-gray-500 text-sm italic text-center mb-4">E-postanıza gelen 6 haneli kodu girip, alt taraftan güvenli yeni şifrenizi belirleyebilirsiniz.</p>
        
        <div>
            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Doğrulama Kodu</label>
            <input type="text" name="dogrulama_kodu" maxlength="6" placeholder="000000" required 
                   class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all font-bold text-gray-800 text-center text-xl tracking-widest">
        </div>

        <div>
            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Yeni Şifre</label>
            <input type="password" name="yeni_sifre" placeholder="••••••••" required 
                   class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all font-bold text-gray-800">
        </div>

        <div>
            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-4">Yeni Şifre Tekrar</label>
            <input type="password" name="yeni_sifre_tekrar" placeholder="••••••••" required 
                   class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none transition-all font-bold text-gray-800">
        </div>
        
        <button type="submit" name="sifre_guncelle" 
                class="w-full bg-indigo-600 text-white p-5 rounded-2xl font-black hover:bg-black transition shadow-xl uppercase tracking-tighter text-center mt-4">
            Şifremi Güncelle ve Giriş Yap
        </button>
    </form>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>