<?php 
// 1. Önce Session ve Veritabanı (Henüz çıktı verilmedi)

require_once 'baglan.php'; // Bağlantı dosyanın adının baglan.php olduğunu varsayıyorum, değilse kendine göre düzelt
require_once 'fonksiyonlar.php'; 

// 2. KRİTİK: Giriş yapılmışsa engelle ve yönlendir
if (isset($_SESSION['user_id']) || isset($_SESSION['esnaf_id'])) {
    header("Location: index.php");
    exit;
}

// 3. Görsel dosyayı dahil etmeden önce PHP işlemlerini bitirelim
$mesaj = "";
$adim = 1; 

// --- GLOBAL CSRF GÜVENLİK KONTROLÜ EKLENDİ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
}
// ---------------------------------------------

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

        // Fonksiyona formdan gelen dükkan adı bilgisini gönderiyoruz
        if(mailGonder($email, $_POST['dukkan_adi'], $kod)){
            $adim = 2;
            $mesaj = "E-postanıza 6 haneli onay kodu gönderildi!";
        } else { 
            $mesaj = "Mail gönderilemedi! SMTP ayarlarını kontrol edin."; 
        }
    }
}

if(isset($_POST['esnaf_kaydi_tamamla'])){
    if($_POST['dogrulama_kodu'] == $_SESSION['temp_kod'] && date('Y-m-d H:i:s') < $_SESSION['temp_kod_tarih']){
        $e = $_SESSION['temp_esnaf'];
        
        // --- EŞSİZ ID ÜRETİMİ (Çakışma ihtimalini sıfırlayan döngü) ---
        do {
            $esnaf_id = rand(100000000, 999999999);
            $id_check = $db->prepare("SELECT esnaf_id FROM esnaf_giris WHERE esnaf_id = ?");
            $id_check->execute([$esnaf_id]);
        } while($id_check->rowCount() > 0);

        do {
            $dukkan_id = rand(1000000, 9999999);
            $dukkan_check = $db->prepare("SELECT dukkan_id FROM esnaflar WHERE dukkan_id = ?");
            $dukkan_check->execute([$dukkan_id]);
        } while($dukkan_check->rowCount() > 0);

        try {
            $db->beginTransaction();

            // 1. Esnafı esnaflar tablosuna ekle (HATANIN ÇÖZÜLDÜĞÜ YER: esnaf_id çıkarıldı, il='İstanbul' eklendi)
            $esnaf_ekle = $db->prepare("INSERT INTO esnaflar SET dukkan_id=?, dukkan_adi=?, esnaf_tipi=?, il='İstanbul', ilce=?, mahalle=?, dukkan_aciklama=?");
            $esnaf_ekle->execute([$dukkan_id, $e['dukkan_adi'], $e['esnaf_tipi'], $e['ilce'], $e['mahalle'], $e['dukkan_aciklama']]);

            // 2. Esnafı giriş tablosuna ekle
            $giris_ekle = $db->prepare("INSERT INTO esnaf_giris SET esnaf_id=?, dukkan_id=?, email=?, sifre=?, dogrulama_kod=?, kod_durum=1, kod_son_tarih=?");
            $giris_ekle->execute([$esnaf_id, $dukkan_id, $e['email'], $e['sifre'], $_SESSION['temp_kod'], $_SESSION['temp_kod_tarih']]);

            $db->commit();
            unset($_SESSION['temp_esnaf'], $_SESSION['temp_kod'], $_SESSION['temp_kod_tarih']);
            echo "<script>alert('Dükkanın mahalleye hayırlı olsun komşu! Şimdi giriş yapabilirsin.'); window.location='giris.php';</script>";
            exit;
        } catch (Exception $ex) {
            $db->rollBack();
            $mesaj = "Kayıt sırasında bir hata oluştu: " . $ex->getMessage();
        }
    } else { 
        $adim = 2; 
        $mesaj = "Kod hatalı veya süresi dolmuş!"; 
    }
}

// Görsel kısım başlıyor
include 'header.php'; 
?>

<main class="max-w-4xl mx-auto px-6 py-12">
    <div class="text-center mb-10">
        <h2 class="text-4xl font-black text-gray-900 uppercase italic tracking-tighter">Esnaf Kaydı</h2>
        <p class="text-amber-500 font-bold mt-2 uppercase tracking-widest">Dükkanını Mahalleye Aç!</p>
    </div>

    <?php if($mesaj): ?>
        <div class="bg-amber-50 text-amber-700 p-4 rounded-2xl text-center mb-6 font-bold text-sm border border-amber-100 max-w-md mx-auto">
            <?php echo $mesaj; ?>
        </div>
    <?php endif; ?>

    <?php if($adim == 1): ?>
    <form method="POST" class="bg-white p-10 rounded-[3rem] shadow-2xl border border-gray-50 space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <h3 class="font-black text-gray-800 uppercase tracking-widest text-xs border-b pb-2 mb-4">Dükkan Bilgileri</h3>
                <input type="text" name="dukkan_adi" placeholder="Dükkan Adı (Örn: Bizim Manav)" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none font-semibold">
                
                <select name="esnaf_tipi" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-700">
    <option value="">Ne dükkanı açıyorsun?</option>
    <option value="Manav">Manav</option>
    <option value="Fırın">Fırın & Unlu Mamül</option>
    <option value="Kasap">Kasap & Şarküteri</option>
    <option value="Terzi">Terzi & Ayakkabı Tamiri</option>
    <option value="Pastane">Pastane & Tatlıcı</option>
    <option value="Kırtasiye">Kırtasiye & Kitapçı (Sahaf)</option>
    <option value="Çiçekçi">Çiçekçi</option>
    <option value="Nalbur">Nalbur & Hırdavat</option>
</select>

                <div class="grid grid-cols-2 gap-4">
                    <input type="text" value="İstanbul" readonly class="w-full p-4 bg-gray-100 text-gray-400 rounded-2xl outline-none border-none font-bold cursor-not-allowed">
                    <select name="ilce" id="ilce-select" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-700">
                        <option value="">İlçe Seç</option>
                    </select>
                </div>
                <select name="mahalle" id="mahalle-select" disabled required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none appearance-none font-semibold text-gray-700 opacity-50">
                    <option value="">Önce İlçe Seç</option>
                </select>

                <textarea name="dukkan_aciklama" rows="3" placeholder="Dükkanını komşularına kısaca tanıt (Zorunlu değil)" class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none resize-none font-medium"></textarea>
            </div>

            <div class="space-y-4">
                <h3 class="font-black text-gray-800 uppercase tracking-widest text-xs border-b pb-2 mb-4">Giriş Bilgileri</h3>
                <input type="email" name="email" placeholder="E-posta Adresin" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none font-semibold">
                <input type="password" name="sifre" placeholder="Güçlü Bir Şifre Belirle" required class="w-full p-4 bg-gray-50 rounded-2xl outline-none focus:ring-2 focus:ring-amber-500 border-none font-semibold">
                
                <div class="bg-amber-50 p-6 rounded-2xl border border-amber-100 mt-6">
                    <h4 class="font-black text-amber-800 uppercase text-[10px] tracking-widest mb-2"><i class="fa-solid fa-shield-halved"></i> Güvenlik Adımı</h4>
                    <p class="text-xs text-amber-700 font-medium leading-relaxed">Güvenli bir alışveriş ortamı için e-posta adresinize bir doğrulama kodu göndereceğiz. Lütfen aktif olarak kullandığınız bir adresi girin.</p>
                </div>
            </div>
        </div>

        <div class="pt-6 border-t flex flex-col items-center gap-4">
            <button name="esnaf_kod_gonder" class="w-full md:w-auto px-16 py-5 bg-amber-500 text-white rounded-[2rem] font-black text-lg hover:bg-gray-900 transition-all shadow-xl uppercase tracking-tighter">
                Dükkanı Kur ve Kodu Gönder
            </button>
            <a href="giris.php" class="text-xs font-bold text-gray-400 hover:text-amber-600 transition uppercase tracking-widest">Zaten Dükkanım Var, Giriş Yap</a>
        </div>
    </form>
    
    <?php else: ?>
    <form method="POST" class="max-w-md mx-auto space-y-6 text-center bg-white p-10 rounded-[3rem] shadow-2xl border border-gray-50">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <div class="w-20 h-20 bg-amber-100 text-amber-500 rounded-full flex items-center justify-center mx-auto text-3xl mb-4"><i class="fa-solid fa-envelope-open-text"></i></div>
        <h3 class="font-black text-2xl text-gray-800 uppercase italic tracking-tighter">Son Bir Adım!</h3>
        <p class="text-gray-500 text-sm font-medium"><b><?php echo $_SESSION['temp_esnaf']['email'] ?? ''; ?></b> adresine gönderdiğimiz dükkan onay kodunu gir komşu:</p>
        
        <input type="text" name="dogrulama_kodu" maxlength="6" placeholder="000000" required class="w-full p-6 text-center text-4xl tracking-[1.5rem] font-black bg-gray-50 rounded-3xl border-2 border-amber-500 outline-none text-amber-600">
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