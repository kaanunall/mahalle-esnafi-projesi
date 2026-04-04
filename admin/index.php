<?php 
include 'header.php'; 

// --- VERİ ÇEKME İŞLEMLERİ ---

// 1. Bekleyen Sipariş Sayısı
$bekleyenSorgu = $db->prepare("SELECT COUNT(*) as adet FROM siparisler WHERE durum = 'Beklemede'");
$bekleyenSorgu->execute();
$bekleyenAdet = $bekleyenSorgu->fetch(PDO::FETCH_ASSOC)['adet'];

// 2. Günlük Ciro (Güncellendi: Hem ödeme hem sipariş durumu "Tamamlandı" olmalı)
$bugun = date('Y-m-d'); 
$ciroSorgu = $db->prepare("SELECT SUM(toplam_fiyat) as toplam FROM siparisler 
                           WHERE (LOWER(odeme_durumu) = 'tamamlandı' OR LOWER(odeme_durumu) = 'tamamlandi') 
                           AND durum = 'Tamamlandı'
                           AND kayit_tarihi LIKE ?");
$ciroSorgu->execute([$bugun . '%']);
$gunlukCiro = $ciroSorgu->fetch(PDO::FETCH_ASSOC)['toplam'] ?? 0;

// 3. Aktif Dükkan Sayısı
$esnafSorgu = $db->prepare("SELECT COUNT(*) as adet FROM esnaflar");
$esnafSorgu->execute();
$esnafAdet = $esnafSorgu->fetch(PDO::FETCH_ASSOC)['adet'];
?>

<header class="mb-10 flex justify-between items-center">
    <div>
        <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">
            <?php 
                // Admin değişkeni objeyse veya diziyse hata vermemesi için güvenli çekim
                $kadi = is_object($admin) ? $admin->kullanici_adi : $admin['kullanici_adi'];
                echo "SELAM, " . explode(' ', $kadi)[0];
            ?>! 👋
        </h1>
        <p class="text-gray-500 font-medium text-sm">İşte mahalledeki son durum ve veriler.</p>
    </div>
    
    <div class="flex gap-3">
        <div class="text-right hidden sm:block">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Sistem Durumu</p>
            <p class="text-xs font-black text-green-500 uppercase italic">Aktif & Güvenli</p>
        </div>
        <div class="w-10 h-10 bg-white border border-gray-100 rounded-xl flex items-center justify-center shadow-sm">
            <i class="fa-solid fa-bell text-gray-400"></i>
        </div>
    </div>
</header>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <div class="bg-white p-6 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between mb-4">
            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <span class="text-[10px] font-black text-indigo-400 uppercase tracking-tighter">Canlı</span>
        </div>
        <h3 class="text-gray-400 text-[10px] font-black uppercase tracking-widest">Bekleyen Sipariş</h3>
        <p class="text-2xl font-black text-gray-800 tracking-tighter"><?= $bekleyenAdet ?> Adet</p>
    </div>

    <div class="bg-white p-6 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between mb-4">
            <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <span class="text-[10px] font-black text-emerald-500 uppercase tracking-tighter">Bugün</span>
        </div>
        <h3 class="text-gray-400 text-[10px] font-black uppercase tracking-widest">Günlük Ciro</h3>
        <p class="text-2xl font-black text-gray-800 tracking-tighter"><?= number_format($gunlukCiro, 2, ',', '.') ?> ₺</p>
    </div>

    <div class="bg-white p-6 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between mb-4">
            <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-store"></i>
            </div>
            <span class="text-[10px] font-black text-amber-500 uppercase tracking-tighter">Kayıtlı</span>
        </div>
        <h3 class="text-gray-400 text-[10px] font-black uppercase tracking-widest">Dükkan Sayısı</h3>
        <p class="text-2xl font-black text-gray-800 tracking-tighter"><?= $esnafAdet ?> Esnaf</p>
    </div>

    <div class="bg-white p-6 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between mb-4">
            <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-heart"></i>
            </div>
        </div>
        <h3 class="text-gray-400 text-[10px] font-black uppercase tracking-widest">Müşteri Memnuniyeti</h3>
        <p class="text-2xl font-black text-gray-800 tracking-tighter">%98.4</p>
    </div>
</div>

<div class="bg-white rounded-[3rem] border border-gray-100 shadow-sm overflow-hidden">
    <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-white">
        <h2 class="font-black text-gray-800 tracking-tighter uppercase italic">Son Siparişler</h2>
        <a href="siparisler.php" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest hover:underline">Tümünü İncele →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50/50 text-[9px] uppercase tracking-[0.15rem] text-gray-400 font-black">
                    <th class="px-10 py-5">Sipariş ID & No</th>
                    <th class="px-10 py-5">Kullanıcı & Adres</th>
                    <th class="px-10 py-5">Esnaf</th>
                    <th class="px-10 py-5">Tutar</th>
                    <th class="px-10 py-5 text-center">Durum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php
                // LEFT JOIN ile esnaf adını ve kullanıcı adını alıyoruz (Sadece son 5 adet)
                $sonSiparisler = $db->prepare("SELECT s.*, e.dukkan_adi, u.ad_soyad 
                                               FROM siparisler s 
                                               LEFT JOIN esnaflar e ON s.dukkan_id = e.dukkan_id 
                                               LEFT JOIN kullanici_giris u ON s.user_id = u.user_id
                                               ORDER BY s.siparis_id DESC LIMIT 5");
                $sonSiparisler->execute();
                while($siparis = $sonSiparisler->fetch(PDO::FETCH_ASSOC)):
                    $durumRenk = "bg-gray-50 text-gray-500 border-gray-100";
                    if($siparis['durum'] == "Beklemede") $durumRenk = "bg-amber-50 text-amber-600 border-amber-100";
                    if($siparis['durum'] == "Yolda") $durumRenk = "bg-blue-50 text-blue-600 border-blue-100";
                    if($siparis['durum'] == "Tamamlandı") $durumRenk = "bg-green-50 text-green-600 border-green-100";
                ?>
                <tr class="hover:bg-gray-50/80 transition cursor-default">
                    <td class="px-10 py-6">
                        <p class="text-xs font-black text-indigo-600">ID: #<?= $siparis['siparis_id'] ?></p>
                        <p class="text-[10px] text-gray-400 font-bold">NO: <?= $siparis['siparis_no'] ?? 'Yok' ?></p>
                    </td>
                    <td class="px-10 py-6">
                        <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($siparis['ad_soyad'] ?? 'Müşteri') ?> <span class="text-[9px] text-gray-400 font-normal">(UID: <?= $siparis['user_id'] ?>)</span></p>
                        <p class="text-[10px] text-gray-400 font-medium truncate max-w-[150px]"><?= htmlspecialchars($siparis['teslimat_adresi'] ?? 'Adres Yok') ?></p>
                    </td>
                    <td class="px-10 py-6">
                        <span class="text-xs font-bold text-gray-600 bg-gray-100 px-2 py-1 rounded-lg italic">
                            <?= htmlspecialchars($siparis['dukkan_adi'] ?? 'Dükkan #'.$siparis['dukkan_id']) ?>
                        </span>
                    </td>
                    <td class="px-10 py-6 font-black text-gray-900 text-sm"><?= number_format($siparis['toplam_fiyat'], 2, ',', '.') ?> ₺</td>
                    <td class="px-10 py-6 text-center">
                        <span class="px-4 py-1.5 border rounded-full text-[9px] font-black uppercase tracking-tighter <?= $durumRenk ?>">
                            <?= $siparis['durum'] ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>