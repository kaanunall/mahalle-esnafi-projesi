<?php
ob_start();

require_once 'baglan.php';

// Güvenlik: Eğer bekleyen bir işlem yoksa direkt hesaba at
if (!isset($_SESSION['gecici_islem'])) {
    header("Location: hesabim.php");
    exit;
}

include 'header.php';

$u_id = $_SESSION['user_id'] ?? null;
$e_id = $_SESSION['esnaf_id'] ?? null;
$islem_turu = $_GET['islem'] ?? 'guncelleme';

// Hata mesajı kontrolü
$hata = "";
if (isset($_POST['kodu_onayla'])) {
    
    // --- CSRF GÜVENLİK KONTROLÜ ---
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
    // ------------------------------

    $girilen_kod = htmlspecialchars($_POST['onay_kodu']);
    
    // Veritabanından kodu ve tarihi kontrol et
    $tablo = ($u_id) ? "kullanici_giris" : "esnaf_giris";
    $id_sutun = ($u_id) ? "user_id" : "esnaf_id";
    $id_deger = ($u_id) ? $u_id : $e_id;

    $sorgu = $db->prepare("SELECT dogrulama_kod, kod_son_tarih FROM $tablo WHERE $id_sutun = ? AND kod_durum = 0");
    $sorgu->execute([$id_deger]);
    $kontrol = $sorgu->fetch(PDO::FETCH_ASSOC);

    if ($kontrol) {
        $simdi = date('Y-m-d H:i:s');
        if ($kontrol['dogrulama_kod'] == $girilen_kod && $kontrol['kod_son_tarih'] > $simdi) {
            
            // KOD DOĞRU! Asıl güncellemeyi yapalım
            $yeni_veri = $_SESSION['gecici_islem']['veri'];
            $tur = $_SESSION['gecici_islem']['tur'];

            if ($tur == 'email_degis') {
                $guncelle = $db->prepare("UPDATE $tablo SET email = ? WHERE $id_sutun = ?");
            } elseif ($tur == 'tel_degis') {
                $guncelle = $db->prepare("UPDATE $tablo SET telefon = ? WHERE $id_sutun = ?");
            } elseif ($tur == 'sifre_degis') {
                // YENİ: Şifre ise veritabanına yazmadan önce BCRYPT ile Hashle!
                $yeni_veri = password_hash($yeni_veri, PASSWORD_DEFAULT);
                $guncelle = $db->prepare("UPDATE $tablo SET sifre = ? WHERE $id_sutun = ?");
            }

            $guncelle->execute([$yeni_veri, $id_deger]);

            // Kodun durumunu güncelle (kullanıldı yap)
            $db->prepare("UPDATE $tablo SET kod_durum = 1 WHERE $id_sutun = ?")->execute([$id_deger]);

            // Temizlik
            unset($_SESSION['gecici_islem']);
            header("Location: hesabim.php?durum=basarili");
            exit;

        } else {
            $hata = "Kod hatalı veya süresi dolmuş komşu!";
        }
    } else {
        $hata = "Geçerli bir doğrulama talebi bulunamadı.";
    }
}
?>

<main class="max-w-2xl mx-auto px-6 py-24">
    <div class="bg-white border border-gray-100 rounded-[3rem] p-12 shadow-2xl text-center">
        <div class="w-20 h-20 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center mx-auto mb-8 text-3xl">
            <i class="fa-solid fa-envelope-shield"></i>
        </div>

        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic mb-4">Son Bir Adım!</h1>
        <p class="text-gray-500 font-medium mb-10 leading-relaxed">
            Güvenliğin bizim için önemli. Kayıtlı e-posta adresine gönderdiğimiz <span class="text-indigo-600 font-bold italic">6 haneli kodu</span> aşağıya girer misin?
        </p>

        <?php if($hata): ?>
            <div class="bg-red-50 text-red-500 p-4 rounded-2xl mb-6 font-bold text-sm uppercase italic tracking-tighter">
                ⚠️ <?php echo $hata; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <input type="text" name="onay_kodu" maxlength="6" placeholder="000000" 
                   class="w-full text-center text-4xl font-black tracking-[1rem] p-6 bg-gray-50 border-2 border-transparent focus:border-indigo-600 rounded-3xl outline-none transition uppercase">
            
            <button type="submit" name="kodu_onayla" class="w-full bg-gray-900 text-white py-5 rounded-[2rem] font-black uppercase tracking-widest hover:bg-indigo-600 transition shadow-xl">
                İŞLEMİ ONAYLA
            </button>
        </form>

        <div class="mt-8">
            <a href="hesabim.php" class="text-xs font-bold text-gray-400 uppercase tracking-widest hover:text-red-500 transition">
                İptal Et ve Geri Dön
            </a>
        </div>
    </div>
</main>

<?php 
include 'footer.php'; 
ob_end_flush();
?>