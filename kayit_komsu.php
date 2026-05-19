<?php 
// 1. Önce Session ve Veritabanını hazırla (Çıktı vermeden)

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

// --- GLOBAL CSRF GÜVENLİK KONTROLÜ EKLENDİ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
}
// ---------------------------------------------

if(isset($_POST['kod_gonder'])){
    $email = trim($_POST['email']);

    // --- E-POSTA KONTROLÜ (Hem esnaf hem kullanıcı tablosuna bakar) ---
    $mail_kontrol = $db->prepare("SELECT email FROM kullanici_giris WHERE email = ? UNION SELECT email FROM esnaf_giris WHERE email = ?");
    $mail_kontrol->execute([$email, $email]);

    if($mail_kontrol->rowCount() > 0){
        $mesaj = "Bu e-posta adresi zaten kullanımda!";
    } else {
        $_SESSION['temp_user'] = $_POST;
        $_SESSION['temp_user']['sifre'] = password_hash($_POST['sifre'], PASSWORD_DEFAULT);

        $kod = rand(100000, 999999);
        $_SESSION['temp_kod'] = $kod;
        $_SESSION['temp_kod_tarih'] = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Fonksiyona formdan gelen ad_soyad bilgisini gönderiyoruz
        if(mailGonder($email, $_POST['ad_soyad'], $kod)){
            $adim = 2;
            $mesaj = "E-postana 6 haneli onay kodu gönderildi!";
        } else { 
            $mesaj = "Mail gönderilemedi! SMTP ayarlarını kontrol edin."; 
        }
    }
}

if(isset($_POST['kaydi_tamamla'])){
    if($_POST['dogrulama_kodu'] == $_SESSION['temp_kod'] && date('Y-m-d H:i:s') < $_SESSION['temp_kod_tarih']){
        $u = $_SESSION['temp_user'];
        
        // --- EŞSİZ ID ÜRETİMİ (Çakışma ihtimalini sıfırlayan döngü) ---
        do {
            $user_id = rand(100000000, 999999999); 
            $id_check = $db->prepare("SELECT user_id FROM kullanici_giris WHERE user_id = ?");
            $id_check->execute([$user_id]);
        } while($id_check->rowCount() > 0);
        
        $kaydet = $db->prepare("INSERT INTO kullanici_giris SET user_id=?, ad_soyad=?, email=?, sifre=?, asıl_ilce=?, asıl_mahalle=?, dogrulama_kod=?, kod_durum=1, kod_son_tarih=?");
        
        if($kaydet->execute([$user_id, $u['ad_soyad'], $u['email'], $u['sifre'], $u['ilce'], $u['mahalle'], $_SESSION['temp_kod'], $_SESSION['temp_kod_tarih']])){
            unset($_SESSION['temp_user'], $_SESSION['temp_kod'], $_SESSION['temp_kod_tarih']);
            echo "<script>alert('Aramıza hoş geldin komşu! Şimdi giriş yapabilirsin.'); window.location='giris.php';</script>";
            exit;
        } else {
            $mesaj = "Kayıt sırasında bir hata oluştu!";
        }
    } else { 
        $adim = 2; 
        $mesaj = "Kod hatalı veya süresi dolmuş!"; 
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
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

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

        <button name="kod_gonder" class="w-full bg-indigo-600 text-white p-5 rounded-3xl font-black text-lg hover:bg-black transition-all shadow-lg mt-4 uppercase">Kodu Gönder</button>
        
        <div class="text-center pt-4">
            <a href="giris.php" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-indigo-600">Zaten üyeyim, giriş yap</a>
        </div>
    </form>
    <?php else: ?>
    <form method="POST" class="space-y-6 text-center">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <p class="text-gray-500 text-sm"><b><?php echo $_SESSION['temp_user']['email'] ?? ''; ?></b> adresine gelen kodu girin:</p>
        <input type="text" name="dogrulama_kodu" maxlength="6" placeholder="000000" required class="w-full p-6 text-center text-4xl tracking-[1.5rem] font-black bg-gray-50 rounded-3xl border-2 border-indigo-500 outline-none text-indigo-600">
        <button name="kaydi_tamamla" class="w-full bg-black text-white p-5 rounded-3xl font-black text-xl hover:bg-indigo-600 transition-all shadow-2xl uppercase">Hesabı Doğrula ve Bitir</button>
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