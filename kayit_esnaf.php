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
    $email = $_POST['email'];

    // --- EKLEME: E-POSTA KONTROLÜ (Hem esnaf hem kullanıcı tablosuna bakar) ---
    $mail_kontrol = $db->prepare("SELECT email FROM kullanici_giris WHERE email = ? UNION SELECT email FROM esnaf_giris WHERE email = ?");
    $mail_kontrol->execute([$email, $email]);

    if($mail_kontrol->rowCount() > 0){
        $mesaj = "Bu e-posta adresi sistemde zaten kayıtlı!";
    } else {
        $_SESSION['temp_esnaf'] = $_POST;
        $_SESSION['temp_esnaf']['sifre'] = password_hash($_POST['sifre'], PASSWORD_DEFAULT);
        $kod = rand(100000, 999999);
        $_SESSION['temp_kod'] = $kod;
        $_SESSION['temp_kod_tarih'] = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Fonksiyona formdan gelen dukkan_adi bilgisini gönderiyoruz
        if(mailGonder($email, $_POST['dukkan_adi'], $kod)){
            $adim = 2;
            $mesaj = "Doğrulama kodu e-postanıza gönderildi.";
        } else { $mesaj = "Mail gönderim hatası!"; }
    }
}

if(isset($_POST['esnaf_kaydi_tamamla'])){
    if($_POST['dogrulama_kodu'] == $_SESSION['temp_kod'] && date('Y-m-d H:i:s') < $_SESSION['temp_kod_tarih']){
        $e = $_SESSION['temp_esnaf'];
        
        // --- EKLEME: EŞSİZ DÜKKAN ID ÜRETİMİ ---
        do {
            $yeni_id = rand(100000000, 999999999);
            $check = $db->prepare("SELECT dukkan_id FROM esnaflar WHERE dukkan_id = ?");
            $check->execute([$yeni_id]);
        } while($check->rowCount() > 0);

        try {
            $db->beginTransaction();
            $s1 = $db->prepare("INSERT INTO esnaflar SET dukkan_id=?, dukkan_adi=?, esnaf_tipi=?, il='İstanbul', ilce=?, mahalle=?, sokak=?, bina_no=?");
            $s1->execute([$yeni_id, $e['dukkan_adi'], $e['esnaf_tipi'], $e['ilce'], $e['mahalle'], $e['sokak'], $e['bina_no']]);
            
            $s2 = $db->prepare("INSERT INTO esnaf_giris SET esnaf_id=?, dukkan_id=?, email=?, sifre=?, dogrulama_kod=?, kod_durum=1, kod_son_tarih=?");
            $s2->execute([$yeni_id, $yeni_id, $e['email'], $e['sifre'], $_SESSION['temp_kod'], $_SESSION['temp_kod_tarih']]);
            
            $db->commit();
            unset($_SESSION['temp_esnaf'], $_SESSION['temp_kod']);
            echo "<script>alert('Dükkan başarıyla açıldı!'); window.location='giris.php';</script>";
            exit;
        } catch (Exception $ex) { 
            $db->rollBack(); 
            $mesaj = "Hata oluştu, lütfen tekrar deneyin."; 
        }
    } else { $adim = 2; $mesaj = "Kod hatalı veya süresi dolmuş!"; }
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

        <button name="esnaf_kod_gonder" class="md:col-span-2 bg-amber-500 text-white p-5 rounded-3xl font-black text-lg hover:bg-black hover:scale-[1.02] transition-all shadow-lg mt-4 uppercase">Doğrulama Kodu Gönder</button>
    </form>
    <?php else: ?>
    <form method="POST" class="space-y-6 text-center">
        <p class="text-gray-500 font-medium">E-postana gelen 6 haneli kodu gir:</p>
        <input type="text" name="dogrulama_kodu" maxlength="6" placeholder="000000" required class="w-full p-6 text-center text-5xl tracking-[1.5rem] font-black bg-gray-50 rounded-3xl border-2 border-amber-500 outline-none text-amber-600">
        <button name="esnaf_kaydi_tamamla" class="w-full bg-black text-white p-5 rounded-3xl font-black text-xl hover:bg-amber-600 transition-all shadow-2xl uppercase">Dükkanı Onayla ve Aç</button>
        <div class="pt-4"><a href="kayit_esnaf.php" class="text-xs font-bold text-gray-400 underline">Bilgileri Düzenle</a></div>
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