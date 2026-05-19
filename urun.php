<?php
ob_start();

require_once 'baglan.php';

// --- ÜRÜN YORUM GÖNDERME İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['urun_yorumu_kaydet'])) {
    
    // GÜVENLİK: CSRF Zırhı Eklendi!
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Yorum reddedildi.");
    }

    $giden_urun_id = $_POST['urun_id'];
    $puan = (int)$_POST['puan'];
    $yorum_metni = htmlspecialchars(trim($_POST['yorum_metni']));
    $k_id = $_SESSION['user_id'] ?? null;

    if ($k_id && $puan >= 1 && $puan <= 5 && !empty($yorum_metni)) {
        // Yorumu ekle
        $yorum_ekle = $db->prepare("INSERT INTO urun_yorumlar (urun_id, user_id, puan, yorum_metni) VALUES (?, ?, ?, ?)");
        $yorum_ekle->execute([$giden_urun_id, $k_id, $puan, $yorum_metni]);

        // Ürünün yeni puan ortalamasını hesapla
        $hesapla = $db->prepare("SELECT AVG(puan) as ort, COUNT(yorum_id) as top FROM urun_yorumlar WHERE urun_id = ? AND onay_durumu = 1");
        $hesapla->execute([$giden_urun_id]);
        $istatistik = $hesapla->fetch(PDO::FETCH_ASSOC);

        $yeni_ort = $istatistik['ort'] ? number_format($istatistik['ort'], 1, '.', '') : 0;
        $yeni_top = $istatistik['top'] ? $istatistik['top'] : 0;

        // Ürün tablosunu güncelle
        $urun_guncelle = $db->prepare("UPDATE urunler SET ortalama_puan = ?, toplam_yorum = ? WHERE urun_id = ?");
        $urun_guncelle->execute([$yeni_ort, $yeni_top, $giden_urun_id]);

        header("Location: urun.php?urun_id=" . $giden_urun_id . "&durum=yorum_eklendi#yorumlar");
        exit;
    }
}

include 'header.php'; 

$urun_id = $_GET['urun_id'] ?? null;
if (!$urun_id) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// 1. Ürün ve Dükkan Bilgilerini Çek
$urunSorgu = $db->prepare("SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.mahalle, e.dukkan_logo 
                           FROM urunler u 
                           JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
                           WHERE u.urun_id = ?");
$urunSorgu->execute([$urun_id]);
$urun = $urunSorgu->fetch(PDO::FETCH_ASSOC);

if (!$urun) {
    echo "<div class='text-center py-20 font-bold text-2xl'>Ürün bulunamadı!</div>";
    include 'footer.php';
    exit;
}

// 2. Yorumları Çek
$yorumSorgu = $db->prepare("SELECT y.*, k.ad_soyad 
                            FROM urun_yorumlar y 
                            JOIN kullanici_giris k ON y.user_id = k.user_id 
                            WHERE y.urun_id = ? AND y.onay_durumu = 1 
                            ORDER BY y.tarih DESC");
$yorumSorgu->execute([$urun_id]);
$yorumlar = $yorumSorgu->fetchAll(PDO::FETCH_ASSOC);

$giren_esnaf_id = $_SESSION['esnaf_id'] ?? null;
$giren_admin_id = $_SESSION['admin_id'] ?? null;
$is_musteri = isset($_SESSION['user_id']);
?>

<div id="notification-container" class="fixed top-6 right-6 z-[999] flex flex-col gap-3"></div>

<main class="max-w-5xl mx-auto px-6 py-12 min-h-screen">
    
    <div class="mb-8 flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-gray-400">
        <a href="index.php" class="hover:text-indigo-600 transition">Ana Sayfa</a> 
        <span>/</span>
        <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="hover:text-indigo-600 transition"><?php echo $urun['dukkan_adi']; ?></a>
        <span>/</span>
        <span class="text-indigo-600"><?php echo $urun['urun_adi']; ?></span>
    </div>

    <div class="bg-white rounded-[3rem] p-6 md:p-10 shadow-sm border border-gray-100 flex flex-col md:flex-row gap-10 mb-16">
        
        <div class="w-full md:w-[400px] h-[400px] shrink-0 bg-gray-50 rounded-[2rem] border-4 border-white shadow-md flex items-center justify-center overflow-hidden">
            <?php if(!empty($urun['urun_foto']) && file_exists('img/urunler/'.$urun['urun_foto'])): ?>
                <img src="img/urunler/<?php echo $urun['urun_foto']; ?>" class="w-full h-full object-cover">
            <?php else: ?>
                <span class="text-9xl opacity-20">📦</span>
            <?php endif; ?>
        </div>

        <div class="flex-1 flex flex-col">
            <div class="flex items-center gap-3 mb-4">
                <span class="bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">
                    <?php echo $urun['esnaf_tipi']; ?>
                </span>
                <?php if(!empty($urun['tazelik_gunu'])): ?>
                    <span class="text-xs font-bold text-amber-500 uppercase tracking-wider">
                        <i class="fa-regular fa-clock"></i> <?php echo $urun['tazelik_gunu']; ?>
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="text-4xl md:text-5xl font-black text-gray-900 tracking-tighter mb-4">
                <?php echo htmlspecialchars($urun['urun_adi']); ?>
            </h1>

            <div class="flex items-center gap-2 mb-6">
                <div class="flex items-center gap-1 bg-amber-50 px-3 py-1 rounded-lg">
                    <span class="text-amber-500 text-sm">⭐</span>
                    <span class="font-black text-gray-900"><?php echo ($urun['ortalama_puan'] > 0) ? number_format($urun['ortalama_puan'], 1) : 'Yeni'; ?></span>
                </div>
                <a href="#yorumlar" class="text-xs font-bold text-gray-400 hover:text-indigo-600 transition underline underline-offset-4">
                    (<?php echo $urun['toplam_yorum'] ?? 0; ?> Değerlendirme)
                </a>
            </div>

            <div class="text-4xl font-black text-indigo-600 mb-6">
                <?php echo number_format($urun['fiyat'], 2); ?> <span class="text-2xl text-gray-400">TL</span>
            </div>

            <div class="bg-gray-50 p-6 rounded-3xl mb-8 grow">
                <p class="text-gray-600 font-medium leading-relaxed italic text-sm">
                    <?php echo !empty($urun['urun_aciklama']) ? nl2br(htmlspecialchars($urun['urun_aciklama'])) : "Bu ürün tezgaha taze düştü, esnafımız henüz uzun bir açıklama yazmamış ancak kalitesine güveniyor!"; ?>
                </p>
            </div>

            <div class="flex items-center justify-between border-t border-gray-100 pt-6 mt-auto">
                <div class="flex flex-col">
                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Satıcı Esnaf</span>
                    <a href="dukkan.php?dukkan_id=<?php echo $urun['dukkan_id']; ?>" class="font-black text-gray-800 text-sm hover:text-indigo-600 transition truncate max-w-[200px]">
                        <i class="fa-solid fa-store"></i> <?php echo $urun['dukkan_adi']; ?>
                    </a>
                </div>

                <?php if(!$giren_esnaf_id && !$giren_admin_id): ?>
                    <button onclick="sepeteEkleAJAX(<?php echo $urun['urun_id']; ?>, '<?php echo addslashes($urun['urun_adi']); ?>', <?php echo $urun['ayirt_edilebilir'] ?? 0; ?>)" class="bg-gray-900 text-white flex items-center gap-3 font-black text-xs uppercase tracking-[0.2em] px-8 py-5 rounded-[2rem] hover:bg-indigo-600 hover:shadow-xl hover:-translate-y-1 transition-all shadow-md">
                        Sepete At <i class="fa-solid fa-bag-shopping"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section id="yorumlar" class="bg-white rounded-[3rem] p-8 md:p-12 shadow-sm border border-gray-100 scroll-mt-24">
        <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic mb-8 border-b border-gray-50 pb-6">
            Ürün <span class="text-indigo-600">Değerlendirmeleri</span>
        </h3>

        <div class="flex flex-col md:flex-row gap-12">
            <div class="flex-1 space-y-4">
                <?php if(count($yorumlar) > 0): ?>
                    <?php foreach($yorumlar as $yorum): 
                        $isim_parcalari = explode(' ', trim($yorum['ad_soyad']));
                        $maskeli_isim_dizisi = [];
                        foreach ($isim_parcalari as $parca) {
                            if (mb_strlen($parca, 'UTF-8') > 0) {
                                $maskeli_isim_dizisi[] = mb_substr($parca, 0, 1, 'UTF-8') . '***';
                            }
                        }
                        $gosterilecek_isim = implode(' ', $maskeli_isim_dizisi);
                    ?>
                        <div class="bg-gray-50 rounded-3xl p-6 border border-gray-100">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h5 class="font-black text-gray-900 tracking-tighter uppercase text-sm"><?php echo htmlspecialchars($gosterilecek_isim); ?></h5>
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest"><?php echo date('d.m.Y', strtotime($yorum['tarih'])); ?></span>
                                </div>
                                <span class="text-amber-400 text-xs bg-white px-2 py-1 rounded-lg border border-gray-100">
                                    <?php echo str_repeat('⭐', $yorum['puan']); ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm font-medium leading-relaxed italic">
                                "<?php echo nl2br(htmlspecialchars($yorum['yorum_metni'])); ?>"
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-10 bg-indigo-50/50 rounded-3xl border border-indigo-100">
                        <span class="text-4xl block mb-3">💬</span>
                        <p class="font-black text-gray-800 text-lg uppercase tracking-tight">İlk Yorumu Sen Yap!</p>
                        <p class="text-gray-500 text-sm">Bu ürüne henüz bir yorum yapılmamış.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="w-full md:w-80 shrink-0">
                <div class="bg-indigo-600 p-8 rounded-[2.5rem] shadow-xl text-white sticky top-28">
                    <h4 class="font-black text-2xl tracking-tighter uppercase italic mb-2">Ürünü Puanla</h4>
                    <p class="text-indigo-200 text-xs font-medium mb-6">Satın aldığın bu ürün nasıldı?</p>

                    <?php if(isset($_GET['durum']) && $_GET['durum'] == 'yorum_eklendi'): ?>
                        <div class="bg-green-500/20 border border-green-400 text-green-100 p-3 rounded-xl mb-4 text-xs font-bold text-center">
                            ✅ Değerlendirmen eklendi!
                        </div>
                    <?php endif; ?>

                    <?php if($is_musteri): ?>
                        <form action="urun.php?urun_id=<?php echo $urun_id; ?>" method="POST" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            <input type="hidden" name="urun_id" value="<?php echo $urun_id; ?>">
                            
                            <div>
                                <select name="puan" required class="w-full bg-white/10 border border-white/20 text-white rounded-2xl px-4 py-3 outline-none font-bold text-sm appearance-none">
                                    <option value="" disabled selected class="text-gray-900">Puan Ver...</option>
                                    <option value="5" class="text-gray-900">⭐⭐⭐⭐⭐ Çok Taze</option>
                                    <option value="4" class="text-gray-900">⭐⭐⭐⭐ Güzel</option>
                                    <option value="3" class="text-gray-900">⭐⭐⭐ İdare Eder</option>
                                    <option value="2" class="text-gray-900">⭐⭐ Kötü</option>
                                    <option value="1" class="text-gray-900">⭐ Çok Kötü</option>
                                </select>
                            </div>
                            <div>
                                <textarea name="yorum_metni" rows="3" required placeholder="Ürün tazeliği ve lezzeti nasıldı?" class="w-full bg-white/10 border border-white/20 text-white rounded-2xl px-4 py-3 outline-none font-medium text-sm resize-none placeholder-indigo-300"></textarea>
                            </div>
                            <button type="submit" name="urun_yorumu_kaydet" class="w-full bg-white text-indigo-600 font-black py-4 rounded-2xl shadow-lg hover:bg-gray-50 transition transform hover:-translate-y-1 uppercase tracking-widest text-[10px]">
                                Gönder
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="bg-white/10 border border-white/20 p-6 rounded-2xl text-center">
                            <p class="text-xs font-bold mb-4">Değerlendirme yapmak için giriş yapmalısın.</p>
                            <a href="giris.php" class="block w-full bg-white text-indigo-600 font-black py-3 rounded-xl uppercase tracking-widest text-[10px]">Giriş Yap</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

</main>

<script>
let secilenUrunId = null;
let secilenUrunAdi = "";

function showNotification(mesaj) {
    const container = document.getElementById('notification-container');
    const notif = document.createElement('div');
    notif.className = "bg-gray-900 text-white px-6 py-4 rounded-[2rem] shadow-2xl flex items-center gap-3 border border-white/10 animate-fade-in-right transition-all duration-500";
    notif.innerHTML = `<span class="text-xl">✅</span><span class="font-bold text-sm tracking-tight">${mesaj}</span>`;
    container.appendChild(notif);
    setTimeout(() => {
        notif.style.opacity = "0";
        notif.style.transform = "translateX(50px)";
        setTimeout(() => notif.remove(), 500);
    }, 3000);
}

function sepeteEkleAJAX(urunId, urunAdi, ayirtDurum, tip = 'normal') {
    if (ayirtDurum == 1 && tip === 'normal') {
        secilenUrunId = urunId;
        secilenUrunAdi = urunAdi;
        const popup = document.getElementById('ayirt-popup');
        const box = document.getElementById('popup-box');
        if(popup && box) {
            popup.classList.remove('hidden');
            setTimeout(() => {
                box.classList.remove('scale-90', 'opacity-0');
                box.classList.add('scale-100', 'opacity-100');
            }, 10);
            return; 
        }
    }

    const formData = new FormData();
    formData.append('sepet_ekle', urunId);
    formData.append('tip', tip);
    formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');

    fetch('islem.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => {
        const headerSepetBadge = document.getElementById('sepet-toplam-adet');
        if (headerSepetBadge) {
            let currentTotal = parseInt(headerSepetBadge.innerText) || 0;
            headerSepetBadge.innerText = currentTotal + 1;
            headerSepetBadge.classList.remove('hidden');
            headerSepetBadge.classList.add('flex');
            headerSepetBadge.style.transform = "scale(1.6)";
            setTimeout(() => { headerSepetBadge.style.transform = "scale(1)"; }, 300);
        }
        showNotification(urunAdi + ' sepete eklendi!');
    })
    .catch(error => console.error('Hata:', error));
}

function sepetiOnayla(tip) {
    if(secilenUrunId) {
        sepeteEkleAJAX(secilenUrunId, secilenUrunAdi, 0, tip);
        popupKapat();
    }
}

function popupKapat() {
    const popup = document.getElementById('ayirt-popup');
    const box = document.getElementById('popup-box');
    if(box) box.classList.add('scale-90', 'opacity-0');
    setTimeout(() => { if(popup) popup.classList.add('hidden'); }, 300);
}
</script>

<style>
@keyframes fade-in-right { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
.animate-fade-in-right { animation: fade-in-right 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
</style>

<?php include 'footer.php'; ?>