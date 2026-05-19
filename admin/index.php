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

<header class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
    <div>
        <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase italic">Yönetim Merkezi</h1>
        <p class="text-gray-400 font-bold text-sm mt-1 uppercase tracking-widest">Platformun genel durumu ve özet veriler</p>
    </div>
    
    <div class="flex gap-4">
        <div class="bg-white px-5 py-3 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
            <span class="text-xs font-black text-gray-600 uppercase tracking-widest">Sistem Aktif</span>
        </div>
    </div>
</header>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <div class="bg-indigo-600 rounded-[2rem] p-8 shadow-xl text-white relative overflow-hidden group">
        <div class="absolute -right-6 -top-6 text-8xl opacity-10 transform group-hover:scale-110 transition-transform duration-500">💰</div>
        <div class="relative z-10">
            <span class="text-indigo-200 font-bold text-[10px] uppercase tracking-widest block mb-2">Bugünkü Ciro</span>
            <h2 class="text-5xl font-black tracking-tighter italic"><?= number_format($gunlukCiro, 2, ',', '.') ?> ₺</h2>
            <div class="mt-4 flex items-center gap-2 text-xs font-bold text-indigo-200">
                <i class="fa-solid fa-arrow-trend-up"></i> Sadece tamamlananlar
            </div>
        </div>
    </div>

    <div class="bg-white border border-gray-100 rounded-[2rem] p-8 shadow-sm relative overflow-hidden group">
        <div class="absolute -right-6 -top-6 text-8xl opacity-5 grayscale transform group-hover:scale-110 transition-transform duration-500">🛍️</div>
        <div class="relative z-10">
            <span class="text-gray-400 font-bold text-[10px] uppercase tracking-widest block mb-2">Bekleyen Siparişler</span>
            <h2 class="text-5xl font-black tracking-tighter italic text-gray-900"><?= $bekleyenAdet ?></h2>
            <div class="mt-4 flex items-center gap-2 text-xs font-bold text-amber-500">
                <i class="fa-solid fa-clock"></i> Aksiyon bekliyor
            </div>
        </div>
    </div>

    <div class="bg-white border border-gray-100 rounded-[2rem] p-8 shadow-sm relative overflow-hidden group">
        <div class="absolute -right-6 -top-6 text-8xl opacity-5 grayscale transform group-hover:scale-110 transition-transform duration-500">🏪</div>
        <div class="relative z-10">
            <span class="text-gray-400 font-bold text-[10px] uppercase tracking-widest block mb-2">Kayıtlı Esnaf</span>
            <h2 class="text-5xl font-black tracking-tighter italic text-gray-900"><?= $esnafAdet ?></h2>
            <div class="mt-4 flex items-center gap-2 text-xs font-bold text-emerald-500">
                <i class="fa-solid fa-users"></i> Aktif dükkan sayısı
            </div>
        </div>
    </div>
</div>

<div class="bg-white border border-gray-100 rounded-[2.5rem] shadow-sm overflow-hidden mb-10">
    <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
        <div>
            <h3 class="font-black text-xl text-gray-900 uppercase italic tracking-tighter">Son 10 Sipariş</h3>
            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Platformdaki en güncel hareketler</p>
        </div>
        <a href="siparisler.php" class="text-xs font-black text-indigo-600 uppercase tracking-widest hover:text-indigo-800 transition">Tümünü Gör →</a>
    </div>
    
    <div class="overflow-x-auto hide-scrollbar">
        <table class="w-full text-left border-collapse whitespace-nowrap">
            <thead>
                <tr class="border-b border-gray-100 text-[10px] font-black uppercase tracking-widest text-gray-400">
                    <th class="px-10 py-5">Sipariş ID</th>
                    <th class="px-10 py-5">Müşteri & Adres</th>
                    <th class="px-10 py-5">Dükkan</th>
                    <th class="px-10 py-5">Tutar</th>
                    <th class="px-10 py-5 text-center">Durum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php 
                $sonSiparisler = $db->query("SELECT s.*, e.dukkan_adi, u.ad_soyad 
                                             FROM siparisler s 
                                             LEFT JOIN esnaflar e ON s.dukkan_id = e.dukkan_id
                                             LEFT JOIN kullanici_giris u ON s.user_id = u.user_id
                                             ORDER BY s.siparis_id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

                if (count($sonSiparisler) > 0): 
                    foreach($sonSiparisler as $siparis): 
                        $durumRenk = "bg-gray-100 text-gray-600 border-gray-200";
                        if ($siparis['durum'] == 'Beklemede') $durumRenk = "bg-amber-100 text-amber-700 border-amber-200";
                        if ($siparis['durum'] == 'Hazırlanıyor') $durumRenk = "bg-blue-100 text-blue-700 border-blue-200";
                        if ($siparis['durum'] == 'Tamamlandı') $durumRenk = "bg-emerald-100 text-emerald-700 border-emerald-200";
                        if ($siparis['durum'] == 'İptal') $durumRenk = "bg-red-100 text-red-700 border-red-200";
                ?>
                <tr class="hover:bg-indigo-50/30 transition-colors">
                    <td class="px-10 py-6">
                        <span class="text-lg font-black text-gray-900 tracking-tighter">#<?= $siparis['siparis_id'] ?></span>
                        <p class="text-[9px] text-gray-400 font-bold">NO: <?= htmlspecialchars($siparis['siparis_no'] ?? 'Yok') ?></p>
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
                            <?= htmlspecialchars($siparis['durum']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" class="px-10 py-16 text-center text-gray-400 font-bold text-sm uppercase tracking-widest">
                        Henüz sipariş bulunmuyor.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>