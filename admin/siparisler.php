<?php 
include 'header.php'; 

$arama = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT s.*, e.dukkan_adi, u.ad_soyad 
        FROM siparisler s 
        LEFT JOIN esnaflar e ON s.dukkan_id = e.dukkan_id
        LEFT JOIN kullanici_giris u ON s.user_id = u.user_id";

if ($arama != '') {
    $sql .= " WHERE u.ad_soyad LIKE :search 
              OR s.siparis_no LIKE :search 
              OR s.siparis_id = :searchID 
              OR s.user_id = :searchID";
}

$sql .= " ORDER BY s.siparis_id DESC";

$sorgu = $db->prepare($sql);
if ($arama != '') {
    $sorgu->bindValue(':search', '%' . $arama . '%');
    $sorgu->bindValue(':searchID', $arama);
}
$sorgu->execute();
$tumSiparisler = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex justify-between items-center mb-8">
    <div>
        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">Sipariş Yönetimi</h1>
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Adres detayları için büyüteç ikonuna tıkla.</p>
    </div>
    
    <form action="" method="GET" class="relative">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" 
               placeholder="Müşteri adı, ID veya No..." 
               class="bg-white border border-gray-100 py-2.5 px-4 pr-10 rounded-2xl shadow-sm focus:ring-2 focus:ring-indigo-500 outline-none w-72 text-sm transition-all">
        <button type="submit" class="absolute right-3 top-3 text-indigo-500">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
    </form>
</div>

<div id="addressModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-[9999] flex items-center justify-center p-4">
    <div class="bg-white rounded-[2rem] max-w-md w-full p-8 shadow-2xl transform transition-all">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-black text-gray-900 italic uppercase">Teslimat Adresi</h3>
            <button onclick="closeAddressModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-circle-xmark text-2xl"></i>
            </button>
        </div>
        <div id="modalContent" class="text-gray-600 leading-relaxed font-medium bg-gray-50 p-6 rounded-2xl border border-gray-100">
        </div>
    </div>
</div>

<div class="bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50/50 text-[9px] uppercase tracking-[0.15rem] text-gray-400 font-black border-b border-gray-50">
                    <th class="px-8 py-5">Sipariş Bilgisi</th>
                    <th class="px-8 py-5">Müşteri</th>
                    <th class="px-8 py-5">Adres</th>
                    <th class="px-8 py-5">Tutar</th>
                    <th class="px-8 py-5 text-center">Durum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach($tumSiparisler as $siparis): 
                    $durumRenk = "bg-gray-50 text-gray-500 border-gray-100";
                    if($siparis['durum'] == "Beklemede") $durumRenk = "bg-amber-50 text-amber-600 border-amber-100";
                    if($siparis['durum'] == "Yolda") $durumRenk = "bg-blue-50 text-blue-600 border-blue-100";
                    if($siparis['durum'] == "Tamamlandı") $durumRenk = "bg-green-50 text-green-600 border-green-100";
                ?>
                <tr class="hover:bg-gray-50/80 transition">
                    <td class="px-8 py-6">
                        <span class="text-xs font-black text-indigo-600">ID: #<?= $siparis['siparis_id'] ?></span><br>
                        <span class="text-[10px] text-gray-400 font-bold tracking-tighter">NO: <?= $siparis['siparis_no'] ?></span>
                    </td>
                    <td class="px-8 py-6">
                        <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($siparis['ad_soyad'] ?? 'Müşteri') ?></p>
                        <p class="text-[9px] text-indigo-400 font-black">User ID: #<?= $siparis['user_id'] ?></p>
                    </td>
                    <td class="px-8 py-6">
                        <div class="flex items-center gap-2">
                            <p class="text-[11px] text-gray-500 font-medium truncate max-w-[120px]">
                                <?= htmlspecialchars($siparis['teslimat_adresi'] ?? 'Adres Yok') ?>
                            </p>
                            <button onclick="openAddressModal('<?= addslashes(htmlspecialchars($siparis['teslimat_adresi'])) ?>')" 
                                    class="text-indigo-500 hover:text-indigo-700 transition">
                                <i class="fa-solid fa-magnifying-glass-plus text-sm"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-8 py-6">
                        <p class="font-black text-gray-900 text-sm"><?= number_format($siparis['toplam_fiyat'], 2, ',', '.') ?> ₺</p>
                    </td>
                    <td class="px-8 py-6 text-center">
                        <span class="px-4 py-1.5 border rounded-full text-[9px] font-black uppercase tracking-tighter <?= $durumRenk ?>">
                            <?= $siparis['durum'] ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function openAddressModal(address) {
    const modal = document.getElementById('addressModal');
    const content = document.getElementById('modalContent');
    content.innerText = address;
    modal.classList.remove('hidden');
}

function closeAddressModal() {
    document.getElementById('addressModal').classList.add('hidden');
}

window.onclick = function(event) {
    const modal = document.getElementById('addressModal');
    if (event.target == modal) {
        closeAddressModal();
    }
}
</script>

<?php include 'footer.php'; ?>