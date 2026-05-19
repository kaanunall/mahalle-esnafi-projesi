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
        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">Ürün Havuzu</h1>
        <p class="text-gray-400 font-bold text-sm mt-1 uppercase tracking-widest">Platformdaki tüm aktif ürünler</p>
    </div>
    
    <form method="GET" class="relative w-72">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" placeholder="Ürün Adı, Dükkan Ara..." 
               class="w-full bg-white border border-gray-100 rounded-2xl py-3 pl-4 pr-12 text-sm font-bold outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-50 transition-all shadow-sm">
        <button type="submit" class="absolute right-4 top-1/2 -translate-y-1/2 text-indigo-500 hover:text-indigo-700 transition">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
    </form>
</div>

<div class="bg-white border border-gray-100 rounded-[2rem] shadow-sm overflow-hidden mb-10">
    <div class="overflow-x-auto hide-scrollbar">
        <table class="w-full text-left border-collapse whitespace-nowrap">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-100 text-[10px] font-black uppercase tracking-widest text-gray-400">
                    <th class="px-8 py-5">Ürün Bilgisi</th>
                    <th class="px-8 py-5">Satıcı Dükkan</th>
                    <th class="px-8 py-5">Fiyat</th>
                    <th class="px-8 py-5 text-center">Stok</th>
                    <th class="px-8 py-5 text-center">Özellikler</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-sm font-bold text-gray-700">
                <?php if(count($urunler) > 0): ?>
                    <?php foreach($urunler as $urun): ?>
                    <tr class="hover:bg-indigo-50/30 transition-colors group">
                        <td class="px-8 py-4">
                            <div class="flex items-center gap-4">
                                <div class="flex flex-col min-w-[150px]">
                                    <span class="text-gray-900 font-black text-sm"><?= htmlspecialchars($urun['urun_adi']) ?></span>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider mt-0.5">Ürün ID: <?= $urun['urun_id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden shrink-0">
                                    <?php if(!empty($urun['dukkan_logo']) && file_exists('../img/dukkanlar/'.$urun['dukkan_logo'])): ?>
                                        <img src="../img/dukkanlar/<?= htmlspecialchars($urun['dukkan_logo']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <span class="text-xs">🏪</span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-gray-700 font-bold text-xs"><?= htmlspecialchars($urun['dukkan_adi'] ?? 'Dükkan Silinmiş') ?></span>
                                    <span class="text-[8px] text-gray-400 font-black uppercase tracking-widest mt-0.5">Esnaf ID: <?= $urun['dukkan_id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <span class="text-indigo-600 font-black text-sm"><?= number_format($urun['fiyat'], 2, ',', '.') ?> ₺</span>
                        </td>
                        <td class="px-8 py-4 text-center">
                            <?php if($urun['stok_miktari'] > 10): ?>
                                <span class="bg-emerald-50 text-emerald-600 px-3 py-1 rounded-lg text-xs font-black"><?= $urun['stok_miktari'] ?></span>
                            <?php elseif($urun['stok_miktari'] > 0): ?>
                                <span class="bg-amber-50 text-amber-600 px-3 py-1 rounded-lg text-xs font-black"><?= $urun['stok_miktari'] ?> (Az)</span>
                            <?php else: ?>
                                <span class="bg-red-50 text-red-600 px-3 py-1 rounded-lg text-xs font-black">Tükendi</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-8 py-4">
                            <div class="flex flex-col gap-1 items-center">
                                <?php if($urun['tazelik_gunu']): ?>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-tighter">
                                        <i class="fa-solid fa-clock-rotate-left mr-1"></i><?= htmlspecialchars($urun['tazelik_gunu']) ?> 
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