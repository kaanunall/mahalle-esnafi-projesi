<?php 
include 'header.php'; 

// Arama terimi
$arama = isset($_GET['search']) ? trim($_GET['search']) : '';

// Sorgu: Ürünleri esnaflar tablosuyla birleştiriyoruz
$sql = "SELECT u.*, e.dukkan_adi, e.dukkan_logo 
        FROM urunler u 
        LEFT JOIN esnaflar e ON u.dukkan_id = e.dukkan_id";

// Gelişmiş Arama Filtresi (Ad, Dükkan Adı veya ID)
if ($arama != '') {
    $sql .= " WHERE u.urun_adi LIKE :search 
              OR e.dukkan_adi LIKE :search 
              OR u.urun_id = :searchID 
              OR u.dukkan_id = :searchID";
}

$sql .= " ORDER BY u.urun_id DESC";

$sorgu = $db->prepare($sql);

if ($arama != '') {
    $sorgu->bindValue(':search', '%' . $arama . '%');
    $sorgu->bindValue(':searchID', $arama); // ID aramaları için tam eşleşme
}

$sorgu->execute();
$urunler = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex justify-between items-center mb-8">
    <div>
        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">Ürün Kataloğu</h1>
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Ürün adı, dükkan veya ID ile arama yapabilirsiniz.</p>
    </div>
    
    <form action="" method="GET" class="relative">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" 
               placeholder="Ürün, Dükkan veya ID ara..." 
               class="bg-white border border-gray-100 py-2.5 px-4 pr-10 rounded-2xl shadow-sm focus:ring-2 focus:ring-indigo-500 outline-none w-72 text-sm transition-all">
        <button type="submit" class="absolute right-3 top-3 text-indigo-500">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
    </form>
</div>

<div class="bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50/50 text-[9px] uppercase tracking-[0.15rem] text-gray-400 font-black border-b border-gray-50">
                    <th class="px-8 py-5">Ürün Görseli & Adı</th>
                    <th class="px-8 py-5">Satıcı Dükkan</th>
                    <th class="px-8 py-5">Fiyat</th>
                    <th class="px-8 py-5">Stok Durumu</th>
                    <th class="px-8 py-5 text-center">Özellikler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (count($urunler) > 0): ?>
                    <?php foreach($urunler as $urun): 
                        // Stok durumuna göre renk belirleme
                        $stok = $urun['stok_miktari'];
                        $stokRenk = "text-emerald-500 bg-emerald-50";
                        if($stok <= 5) $stokRenk = "text-rose-500 bg-rose-50";
                        else if($stok <= 20) $stokRenk = "text-amber-500 bg-amber-50";
                    ?>
                    <tr class="hover:bg-gray-50/80 transition">
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl overflow-hidden border border-gray-100 bg-gray-50 flex-shrink-0">
                                    <img src="../img/urunler/<?= $urun['urun_foto'] ?>" 
                                         class="w-full h-full object-cover" 
                                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($urun['urun_adi']) ?>&background=random'">
                                </div>
                                <div>
                                    <p class="text-sm font-black text-gray-800 tracking-tight"><?= htmlspecialchars($urun['urun_adi']) ?></p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-tighter italic">Ürün ID: #<?= $urun['urun_id'] ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-2">
                                <img src="../img/esnaflar/<?= $urun['dukkan_logo'] ?>" 
                                     class="w-6 h-6 rounded-lg object-cover border border-gray-100"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($urun['dukkan_adi']) ?>&size=32'">
                                <div>
                                    <p class="text-xs font-bold text-gray-600 italic leading-none"><?= htmlspecialchars($urun['dukkan_adi'] ?? 'Dükkan #'.$urun['dukkan_id']) ?></p>
                                    <p class="text-[8px] text-gray-400 font-black uppercase tracking-tighter">Esnaf ID: #<?= $urun['dukkan_id'] ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-6 font-black text-gray-900 text-sm">
                            <?= number_format($urun['fiyat'], 2, ',', '.') ?> ₺
                        </td>
                        <td class="px-8 py-6">
                            <span class="px-3 py-1 rounded-full text-[10px] font-black <?= $stokRenk ?>">
                                <?= $stok ?> Adet
                            </span>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <div class="flex flex-col gap-1 items-center">
                                <?php if($urun['tazelik_gunu']): ?>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-tighter">
                                        <i class="fa-solid fa-clock-rotate-left mr-1"></i><?= $urun['tazelik_gunu'] ?> 
                                    </span>
                                <?php endif; ?>
                                <?php if($urun['ayirt_edilebilir']): ?>
                                    <span class="text-[9px] text-indigo-500 font-black uppercase tracking-tighter">
                                        <i class="fa-solid fa-bookmark mr-1"></i>Ayırtılabilir
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-8 py-20 text-center">
                            <i class="fa-solid fa-box-open text-4xl text-gray-100 mb-4 block"></i>
                            <p class="text-gray-400 font-medium uppercase tracking-widest text-xs">Aradığınız kriterde ürün bulunamadı.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>