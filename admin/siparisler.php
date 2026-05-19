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
        <p class="text-gray-400 font-bold text-sm mt-1 uppercase tracking-widest">Platformdaki tüm sipariş hareketleri</p>
    </div>
    
    <form method="GET" class="relative w-72">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" placeholder="Sipariş No, Müşteri Ara..." 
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
                    <th class="px-8 py-5">Sipariş Bilgisi</th>
                    <th class="px-8 py-5">Müşteri & Esnaf</th>
                    <th class="px-8 py-5">Sipariş Notu & Adres</th>
                    <th class="px-8 py-5">Tutar</th>
                    <th class="px-8 py-5 text-center">Durum & İşlem</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-sm font-bold text-gray-700">
                <?php if(count($tumSiparisler) > 0): ?>
                <?php foreach($tumSiparisler as $siparis): 
                    $durumRenk = "bg-gray-100 text-gray-600 border-gray-200";
                    if ($siparis['durum'] == 'Beklemede') $durumRenk = "bg-amber-100 text-amber-700 border-amber-200";
                    if ($siparis['durum'] == 'Hazırlanıyor') $durumRenk = "bg-blue-100 text-blue-700 border-blue-200";
                    if ($siparis['durum'] == 'Tamamlandı') $durumRenk = "bg-emerald-100 text-emerald-700 border-emerald-200";
                    if ($siparis['durum'] == 'İptal') $durumRenk = "bg-red-100 text-red-700 border-red-200";
                ?>
                <tr class="hover:bg-indigo-50/30 transition-colors group">
                    <td class="px-8 py-6">
                        <span class="text-lg font-black text-gray-900 tracking-tighter">#<?= $siparis['siparis_id'] ?></span>
                        <div class="flex flex-col mt-1">
                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">NO: <?= htmlspecialchars($siparis['siparis_no'] ?? 'Yok') ?></span>
                            <span class="text-[9px] text-indigo-400 font-bold uppercase tracking-widest"><?= date('d.m.Y H:i', strtotime($siparis['kayit_tarihi'])) ?></span>
                        </div>
                    </td>
                    <td class="px-8 py-6">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="w-5 h-5 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px]"><i class="fa-solid fa-user"></i></span>
                            <span class="font-black text-gray-900"><?= htmlspecialchars($siparis['ad_soyad'] ?? 'Bilinmeyen Müşteri') ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px]"><i class="fa-solid fa-store"></i></span>
                            <span class="font-bold text-gray-500 text-xs italic"><?= htmlspecialchars($siparis['dukkan_adi'] ?? 'Bilinmeyen Dükkan') ?></span>
                        </div>
                    </td>
                    <td class="px-8 py-6">
                        <div class="max-w-[200px]">
                            <p class="text-xs text-gray-600 font-medium truncate mb-1">
                                <span class="font-black text-gray-400 text-[9px] uppercase tracking-widest">Not:</span> 
                                <?= htmlspecialchars($siparis['siparis_notu'] ?: 'Not eklenmemiş.') ?>
                            </p>
                            <button onclick="openAddressModal('<?= addslashes(htmlspecialchars($siparis['teslimat_adresi'] ?? '')) ?>')" 
                                    class="text-indigo-500 hover:text-indigo-700 transition">
                                <i class="fa-solid fa-magnifying-glass-plus text-sm"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-8 py-6">
                        <p class="font-black text-gray-900 text-sm"><?= number_format($siparis['toplam_fiyat'], 2, ',', '.') ?> ₺</p>
                    </td>
                    <td class="px-8 py-6 text-center min-w-[250px]">
                        <span class="px-4 py-1.5 border rounded-full text-[9px] font-black uppercase tracking-tighter <?= $durumRenk ?>">
                            <?= htmlspecialchars($siparis['durum']) ?>
                        </span>
                        
                        <form action="islem.php" method="POST" class="mt-4 flex gap-2 justify-center">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="siparis_id" value="<?= $siparis['siparis_id'] ?>">
                            <select name="yeni_durum" class="bg-gray-50 border border-gray-200 rounded-lg text-xs font-bold p-2 outline-none">
                                <option value="Beklemede" <?= $siparis['durum'] == 'Beklemede' ? 'selected' : '' ?>>Beklemede</option>
                                <option value="Hazırlanıyor" <?= $siparis['durum'] == 'Hazırlanıyor' ? 'selected' : '' ?>>Hazırlanıyor</option>
                                <option value="Tamamlandı" <?= $siparis['durum'] == 'Tamamlandı' ? 'selected' : '' ?>>Tamamlandı</option>
                                <option value="İptal" <?= $siparis['durum'] == 'İptal' ? 'selected' : '' ?>>İptal</option>
                            </select>
                            <button type="submit" name="siparis_durum_guncelle" class="bg-indigo-600 text-white p-2 rounded-lg hover:bg-indigo-700 transition">
                                <i class="fa-solid fa-check"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" class="px-8 py-20 text-center text-gray-400 font-bold text-sm uppercase tracking-widest">
                        Aradığınız kritere uygun sipariş bulunamadı.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="addressModal" class="fixed inset-0 bg-gray-900/60 hidden items-center justify-center z-50 backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-md rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col">
        <div class="p-6 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <h3 class="font-black text-xl text-gray-900 uppercase italic tracking-tighter">Teslimat Adresi</h3>
            <button onclick="closeAddressModal()" class="w-8 h-8 bg-white border border-gray-100 rounded-full flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all shadow-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-8">
            <p id="modalContent" class="text-gray-700 font-medium leading-relaxed"></p>
        </div>
    </div>
</div>

<script>
// GÜVENLİK GÜNCELLEMESİ: innerHTML yerine textContent (innerText) kullanarak JS tabanlı XSS engelleniyor.
function openAddressModal(address) {
    const modal = document.getElementById('addressModal');
    const content = document.getElementById('modalContent');
    content.innerText = address; // Asla innerHTML yapma!
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeAddressModal() {
    const modal = document.getElementById('addressModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

window.onclick = function(event) {
    const modal = document.getElementById('addressModal');
    if (event.target == modal) {
        closeAddressModal();
    }
}
</script>

<?php include 'footer.php'; ?>