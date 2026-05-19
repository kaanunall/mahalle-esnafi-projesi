<?php 
include 'header.php'; 

// Arama terimi
$arama = isset($_GET['search']) ? trim($_GET['search']) : '';

// Sorgu: esnaflar tablosu ile esnaf_giris tablosunu dukkan_id üzerinden bağlıyoruz
$sql = "SELECT e.*, eg.telefon 
        FROM esnaflar e 
        LEFT JOIN esnaf_giris eg ON e.dukkan_id = eg.dukkan_id";

if ($arama != '') {
    // Arama kısmında dükkan adı, tipi veya ID'ye göre filtreleme yapıyoruz
    $sql .= " WHERE e.dukkan_adi LIKE :search 
              OR e.esnaf_tipi LIKE :search 
              OR e.dukkan_id = :searchID";
}

$sql .= " ORDER BY e.dukkan_id DESC";

$sorgu = $db->prepare($sql);
if ($arama != '') {
    $sorgu->bindValue(':search', '%' . $arama . '%');
    $sorgu->bindValue(':searchID', $arama);
}
$sorgu->execute();
$esnaflar = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex justify-between items-center mb-8">
    <div>
        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">Esnaf Rehberi</h1>
        <p class="text-gray-400 font-bold text-sm mt-1 uppercase tracking-widest">Sistemdeki tüm kayıtlı esnaflar</p>
    </div>
    
    <form method="GET" class="relative w-72">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" placeholder="ID, Dükkan Adı veya Tip Ara..." 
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
                    <th class="px-8 py-5">Esnaf / Dükkan</th>
                    <th class="px-8 py-5">Kategori</th>
                    <th class="px-8 py-5">Bölge</th>
                    <th class="px-8 py-5 text-center">Toplam Satış</th>
                    <th class="px-8 py-5 text-center">İşlem</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-sm font-bold text-gray-700">
                <?php if(count($esnaflar) > 0): ?>
                    <?php foreach($esnaflar as $esnaf): ?>
                    <tr class="hover:bg-indigo-50/30 transition-colors group">
                        <td class="px-8 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden shrink-0">
                                    <?php if(!empty($esnaf['dukkan_logo']) && file_exists('../img/dukkanlar/'.$esnaf['dukkan_logo'])): ?>
                                        <img src="../img/dukkanlar/<?= htmlspecialchars($esnaf['dukkan_logo']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <span class="text-xl">🏪</span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col min-w-[150px]">
                                    <span class="text-gray-900 font-black text-sm truncate max-w-[200px]"><?= htmlspecialchars($esnaf['dukkan_adi']) ?></span>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider mt-0.5">UID: <?= $esnaf['dukkan_id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <span class="bg-indigo-50 text-indigo-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-tighter">
                                <?= htmlspecialchars($esnaf['esnaf_tipi']) ?>
                            </span>
                        </td>
                        <td class="px-8 py-4">
                            <div class="flex flex-col">
                                <span class="text-gray-900"><?= htmlspecialchars($esnaf['ilce']) ?></span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-0.5"><?= htmlspecialchars($esnaf['mahalle']) ?> Mah.</span>
                            </div>
                        </td>
                        <td class="px-8 py-4 text-center">
                            <span class="font-black text-emerald-600 bg-emerald-50 px-3 py-1 rounded-lg">
                                <?= (int)$esnaf['toplam_satis'] ?> Sipariş
                            </span>
                        </td>
                        <td class="px-8 py-4 text-center">
                            <button onclick='openEsnafModal(<?= json_encode($esnaf, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' 
                                    class="text-indigo-500 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-xl transition-all">
                                <i class="fa-solid fa-eye"></i> İncele
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-8 py-20 text-center">
                            <i class="fa-solid fa-store-slash text-4xl text-gray-200 mb-4 block"></i>
                            <p class="text-gray-400 font-medium uppercase tracking-widest text-xs">Aradığınız kritere uygun esnaf bulunamadı.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="esnafModal" class="fixed inset-0 bg-gray-900/60 hidden items-center justify-center z-50 backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-2xl rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        
        <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white border border-gray-100 flex items-center justify-center overflow-hidden shadow-sm shrink-0">
                    <img id="modalLogo" src="" class="w-full h-full object-cover">
                </div>
                <div>
                    <h3 id="modalDukkanAdi" class="font-black text-2xl text-gray-900 uppercase italic tracking-tighter"></h3>
                    <div class="flex gap-2 mt-1">
                        <span id="modalEsnafTipi" class="bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider"></span>
                        <span id="modalDukkanId" class="bg-gray-200 text-gray-600 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider"></span>
                    </div>
                </div>
            </div>
            <button onclick="closeEsnafModal()" class="w-10 h-10 bg-white border border-gray-100 rounded-full flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all shadow-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-8 overflow-y-auto hide-scrollbar space-y-6 flex-1">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-gray-50 p-5 rounded-2xl border border-gray-100">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-1">İletişim Bilgisi</span>
                    <p id="modalTelefon" class="font-bold text-gray-900 text-sm"></p>
                </div>
                <div class="bg-gray-50 p-5 rounded-2xl border border-gray-100">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-1">Hizmet Bölgesi</span>
                    <p id="modalBolge" class="font-bold text-gray-900 text-sm"></p>
                </div>
                <div class="bg-emerald-50 p-5 rounded-2xl border border-emerald-100 md:col-span-2 flex justify-between items-center">
                    <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 block mb-1">Platform Performansı</span>
                    <p id="modalSatis" class="font-black text-emerald-700 text-xl"></p>
                </div>
                <div class="bg-gray-50 p-5 rounded-2xl border border-gray-100 md:col-span-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Açık Adres</span>
                    <p id="modalAdres" class="font-bold text-gray-600 text-sm leading-relaxed"></p>
                </div>
                <div class="bg-indigo-50/50 p-5 rounded-2xl border border-indigo-100 md:col-span-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400 block mb-2">Dükkan Açıklaması</span>
                    <p id="modalAciklama" class="font-bold text-gray-700 text-sm leading-relaxed italic"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openEsnafModal(esnaf) {
    const modal = document.getElementById('esnafModal');
    
    // JS Tarafında da güvenliği sağlamak için textContent / innerText kullanıyoruz (innerHTML KULLANMIYORUZ)
    document.getElementById('modalDukkanId').innerText = 'ID: ' + esnaf.dukkan_id;
    document.getElementById('modalDukkanAdi').innerText = esnaf.dukkan_adi;
    document.getElementById('modalEsnafTipi').innerText = esnaf.esnaf_tipi || 'Genel Esnaf';
    document.getElementById('modalTelefon').innerText = esnaf.telefon || 'Telefon belirtilmemiş';
    document.getElementById('modalAciklama').innerText = esnaf.dukkan_aciklama || 'Açıklama belirtilmemiş.';
    document.getElementById('modalBolge').innerText = (esnaf.ilce || '') + ' / ' + (esnaf.il || '');
    document.getElementById('modalSatis').innerText = (esnaf.toplam_satis || 0) + ' Sipariş';
    document.getElementById('modalAdres').innerText = (esnaf.mahalle || '') + ' Mah. ' + (esnaf.sokak || '') + ' Sk. No:' + (esnaf.bina_no || '');
    
    const logoImg = document.getElementById('modalLogo');
    // Eğer görsel yoksa UI-Avatars kullanarak isimden logo üret
    logoImg.src = '../img/dukkanlar/' + (esnaf.dukkan_logo || '');
    logoImg.onerror = function() {
        this.src = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(esnaf.dukkan_adi) + '&background=f3f4f6&color=4f46e5&size=128&bold=true';
    };

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEsnafModal() {
    const modal = document.getElementById('esnafModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Dışarı tıklayınca kapatma
window.onclick = function(event) {
    const modal = document.getElementById('esnafModal');
    if (event.target == modal) {
        closeEsnafModal();
    }
}
</script>

<?php include 'footer.php'; ?>