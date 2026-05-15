<?php 
// 1. Önce Session ve Veritabanını hazırla (Çıktı vermeden)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'fonksiyonlar.php';

// 2. KRİTİK: Giriş yapılmışsa hemen index'e gönder
if (isset($_SESSION['user_id']) || isset($_SESSION['esnaf_id'])) {
    header("Location: index.php");
    exit;
}

// 3. Görsel kısmı şimdi dahil edebiliriz
include 'header.php'; 

$mesaj = "";
$adim = 1; 

if(isset($_POST['kod_gonder'])){
    $email = trim($_POST['email']);
    $ad_soyad = htmlspecialchars(trim($_POST['ad_soyad']));
    $sifre = $_POST['sifre'];
    $ilce = htmlspecialchars(trim($_POST['ilce'] ?? ''));
    $mahalle = htmlspecialchars(trim($_POST['mahalle'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = "Lütfen geçerli bir e-posta adresi girin!";
    } else {
        $mail_kontrol = $db->prepare("SELECT email FROM kullanici_giris WHERE email = ? UNION SELECT email FROM esnaf_giris WHERE email = ?");
        $mail_kontrol->execute([$email, $email]);

        if($mail_kontrol->rowCount() > 0){
            $mesaj = "Bu e-posta adresi zaten kullanımda!";
        } else {
            do {
                $user_id = rand(100000000, 999999999); 
                $id_check = $db->prepare("SELECT user_id FROM kullanici_giris WHERE user_id = ?");
                $id_check->execute([$user_id]);
            } while($id_check->rowCount() > 0);
            
            $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
            $dogrulama_kod = rand(100000, 999999);
            $kod_son_tarih = date("Y-m-d H:i:s", strtotime('+10 minutes'));
            
            $kaydet = $db->prepare("INSERT INTO kullanici_giris SET user_id=?, ad_soyad=?, email=?, sifre=?, asıl_ilce=?, asıl_mahalle=?, dogrulama_kod=?, kod_son_tarih=?, kod_durum=0, email_dogrulandi=0");
            
            if($kaydet->execute([$user_id, $ad_soyad, $email, $sifre_hash, $ilce, $mahalle, $dogrulama_kod, $kod_son_tarih])){
                $mail_gonderildi = mailGonder($email, $ad_soyad, $dogrulama_kod);
                
                if($mail_gonderildi){
                    $_SESSION['dogrulama_user_id'] = $user_id;
                    $_SESSION['dogrulama_tipi'] = 'kayit_komsu';
                    $_SESSION['dogrulama_email'] = $email;
                    echo "<script>window.location='dogrulama.php?islem=kayit';</script>";
                    exit;
                } else {
                    $db->exec("DELETE FROM kullanici_giris WHERE user_id = $user_id");
                    $mesaj = "Doğrulama kodu gönderilemedi. Lütfen tekrar deneyin.";
                }
            } else {
                $mesaj = "Kayıt sırasında bir hata oluştu!";
            }
        }
    }
}
?>

<main class="max-w-md mx-auto mt-10 p-10 bg-white rounded-[3rem] shadow-2xl border border-gray-50">
    <div class="text-center mb-8">
        <h2 class="text-3xl font-black text-gray-900 uppercase italic tracking-tighter">Komşu Kaydı</h2>
        <p class="text-indigo-500 font-bold text-xs mt-2 uppercase tracking-widest">Mahallene hoş geldin!</p>
    </div>

    <?php if($mesaj): ?>
        <div class="bg-indigo-50 text-indigo-700 p-4 rounded-2xl text-center mb-6 font-bold text-xs border border-indigo-100">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($adim == 1): ?>
    <form method="POST" class="space-y-4">
        <input type="text" name="ad_soyad" placeholder="Ad Soyad" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none">
        <input type="email" name="email" placeholder="E-posta Adresi" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none">
        <input type="password" name="sifre" placeholder="Şifre Oluştur" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none">
        
        <div class="mt-6 mb-2 text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2 italic">Yaşadığın Mahalle (İstanbul)</div>
        
        <input type="text" value="İstanbul" readonly class="w-full p-4 bg-gray-100 text-gray-400 rounded-2xl outline-none border-none font-bold cursor-not-allowed">
        
        <select name="ilce" id="ilce-select" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none appearance-none font-semibold text-gray-700">
            <option value="">İlçe Seçiniz</option>
        </select>

        <select name="mahalle" id="mahalle-select" disabled required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 border-none appearance-none font-semibold text-gray-700 opacity-50">
            <option value="">Önce İlçe Seçiniz</option>
        </select>

        <button name="kod_gonder" class="w-full bg-indigo-600 text-white p-5 rounded-3xl font-black text-lg hover:bg-black transition-all shadow-lg mt-4 uppercase">Kayıt Ol</button>
        
        <div class="text-center pt-4">
            <a href="giris.php" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-indigo-600">Zaten üyeyim, giriş yap</a>
        </div>
    </form>
    <?php endif; ?>
</main>

<script src="js/istanbul_data.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ilceSel = document.getElementById('ilce-select');
    const mahSel = document.getElementById('mahalle-select');

    if (typeof istanbulVerisi !== 'undefined') {
        Object.keys(istanbulVerisi).sort().forEach(ilce => {
            ilceSel.add(new Option(ilce, ilce));
        });

        ilceSel.addEventListener('change', function() {
            mahSel.innerHTML = '<option value="">Mahalle Seçiniz</option>';
            if (this.value) {
                mahSel.disabled = false;
                mahSel.classList.remove('opacity-50');
                istanbulVerisi[this.value].sort().forEach(m => {
                    mahSel.add(new Option(m, m));
                });
            } else {
                mahSel.disabled = true;
                mahSel.classList.add('opacity-50');
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>