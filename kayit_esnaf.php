<?php 
// 1. Önce Session ve Veritabanı (Henüz çıktı verilmedi)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'fonksiyonlar.php'; 

// 2. KRİTİK: Giriş yapılmışsa engelle ve yönlendir
if (isset($_SESSION['user_id']) || isset($_SESSION['esnaf_id'])) {
    header("Location: index.php");
    exit;
}

// 3. Görsel dosyayı dahil etmeden önce PHP işlemlerini bitirelim
$mesaj = "";
$adim = 1; 

if(isset($_POST['esnaf_kod_gonder'])){
    $email = trim($_POST['email']);
    $dukkan_adi = htmlspecialchars(trim($_POST['dukkan_adi']));
    $esnaf_tipi = htmlspecialchars(trim($_POST['esnaf_tipi']));
    $sifre = $_POST['sifre'];
    $ilce = htmlspecialchars(trim($_POST['ilce'] ?? ''));
    $mahalle = htmlspecialchars(trim($_POST['mahalle'] ?? ''));
    $sokak = htmlspecialchars(trim($_POST['sokak'] ?? ''));
    $bina_no = htmlspecialchars(trim($_POST['bina_no'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = "Lütfen geçerli bir e-posta adresi girin!";
    } else {
        $mail_kontrol = $db->prepare("SELECT email FROM kullanici_giris WHERE email = ? UNION SELECT email FROM esnaf_giris WHERE email = ?");
        $mail_kontrol->execute([$email, $email]);

        if($mail_kontrol->rowCount() > 0){
            $mesaj = "Bu e-posta adresi sistemde zaten kayıtlı!";
        } else {
            do {
                $yeni_id = rand(100000000, 999999999);
                $check = $db->prepare("SELECT dukkan_id FROM esnaflar WHERE dukkan_id = ?");
                $check->execute([$yeni_id]);
            } while($check->rowCount() > 0);

            try {
                $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
                $dogrulama_kod = rand(100000, 999999);
                $kod_son_tarih = date("Y-m-d H:i:s", strtotime('+10 minutes'));
                
                $db->beginTransaction();
                $s1 = $db->prepare("INSERT INTO esnaflar SET dukkan_id=?, dukkan_adi=?, esnaf_tipi=?, il='İstanbul', ilce=?, mahalle=?, sokak=?, bina_no=?");
                $s1->execute([$yeni_id, $dukkan_adi, $esnaf_tipi, $ilce, $mahalle, $sokak, $bina_no]);
                
                $s2 = $db->prepare("INSERT INTO esnaf_giris SET esnaf_id=?, dukkan_id=?, email=?, sifre=?, dogrulama_kod=?, kod_son_tarih=?, kod_durum=0, email_dogrulandi=0");
                $s2->execute([$yeni_id, $yeni_id, $email, $sifre_hash, $dogrulama_kod, $kod_son_tarih]);
                
                $db->commit();
                
                $mail_gonderildi = mailGonder($email, $dukkan_adi, $dogrulama_kod);
                
                if($mail_gonderildi){
                    $_SESSION['dogrulama_esnaf_id'] = $yeni_id;
                    $_SESSION['dogrulama_tipi'] = 'kayit_esnaf';
                    $_SESSION['dogrulama_email'] = $email;
                    echo "<script>window.location='dogrulama.php?islem=kayit';</script>";
                    exit;
                } else {
                    $db->exec("DELETE FROM esnaf_giris WHERE esnaf_id = $yeni_id");
                    $db->exec("DELETE FROM esnaflar WHERE dukkan_id = $yeni_id");
                    $mesaj = "Doğrulama kodu gönderilemedi. Lütfen tekrar deneyin.";
                }
            } catch (Exception $ex) { 
                $db->rollBack(); 
                $mesaj = "Hata oluştu, lütfen tekrar deneyin."; 
            }
        }
    }
}

include 'header.php'; 
?>

<main class="max-w-2xl mx-auto p-10 bg-white rounded-[3rem] shadow-xl mt-10 border border-gray-100">
    <h2 class="text-3xl font-black mb-8 text-center text-amber-600 uppercase italic tracking-tighter">Yeni Dükkan Kaydı 🏪</h2>
    
    <?php if($mesaj): ?><div class="bg-amber-50 text-amber-700 p-4 rounded-2xl text-center mb-6 font-bold text-sm"><?php echo $mesaj; ?></div><?php endif; ?>

    <?php if($adim == 1): ?>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="text" name="dukkan_adi" placeholder="Dükkan Adı" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 transition-all border-none">
        <select name="esnaf_tipi" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-600">
            <option value="Manav">Manav</option>
            <option value="Fırın">Fırın</option>
            <option value="Kasap">Kasap</option>
            <option value="Sarkuteri">Şarküteri</option>
            <option value="Terzi">Terzi</option>
            <option value="Ayakkabi">Ayakkabı</option>
            <option value="Pastane">Pastane</option>
            <option value="Kitapci">Kitapçı</option>
            <option value="Cicekci">Çiçekçi</option>
            <option value="Nalbur">Nalbur</option>
            <option value="Kırtasiye">Kırtasiye</option>
        </select>
        <input type="email" name="email" placeholder="E-posta Adresi" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none">
        <input type="password" name="sifre" placeholder="Giriş Şifreniz" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none">
        
        <div class="md:col-span-2 mt-6 mb-2 text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] ml-2 italic">Dükkanın Asıl Adresi (İstanbul)</div>
        
        <div class="relative">
            <input type="text" value="İstanbul" readonly class="w-full p-4 bg-gray-100 text-gray-400 rounded-2xl outline-none border-none cursor-not-allowed font-bold">
            <input type="hidden" name="il" value="İstanbul">
        </div>

        <select name="ilce" id="ilce-select" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-700">
            <option value="">İlçe Seçin</option>
        </select>

        <select name="mahalle" id="mahalle-select" disabled required class="md:col-span-2 w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-700 opacity-50 transition-opacity">
            <option value="">Önce İlçe Seçin</option>
        </select>

        <input type="text" name="sokak" placeholder="Sokak / Cadde" class="p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none">
        <input type="text" name="bina_no" placeholder="Bina No" class="p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none">

        <button name="esnaf_kod_gonder" class="md:col-span-2 bg-amber-500 text-white p-5 rounded-3xl font-black text-lg hover:bg-black hover:scale-[1.02] transition-all shadow-lg mt-4 uppercase">Dükkanı Aç</button>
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
            const opt = new Option(ilce, ilce);
            ilceSel.add(opt);
        });

        ilceSel.addEventListener('change', function() {
            mahSel.innerHTML = '<option value="">Mahalle Seçin</option>';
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