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
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Kayıtlı tüm dükkanlar ve iletişim bilgileri.</p>
    </div>
    
    <form action="" method="GET" class="relative">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" 
               placeholder="Dükkan adı, tip veya ID..." 
               class="bg-white border border-gray-100 py-2.5 px-4 pr-10 rounded-2xl shadow-sm focus:ring-2 focus:ring-indigo-500 outline-none w-72 text-sm transition-all">
        <button type="submit" class="absolute right-3 top-3 text-indigo-500">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach($esnaflar as $esnaf): ?>
        <div onclick='openEsnafModal(<?= json_encode($esnaf) ?>)' 
             class="bg-white p-6 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all cursor-pointer group relative overflow-hidden">
            
            <div class="absolute top-0 right-0 bg-gray-50 px-4 py-2 rounded-bl-2xl text-[10px] font-black text-gray-300 group-hover:text-indigo-500 transition-colors">
                #<?= $esnaf['dukkan_id'] ?>
            </div>

            <div class="flex items-center gap-4 mb-4">
                <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-indigo-50 group-hover:border-indigo-500 transition-colors bg-gray-50 flex-shrink-0">
                    <img src="../img/dukkanlar/<?= $esnaf['dukkan_logo'] ?>" 
                         class="w-full h-full object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($esnaf['dukkan_adi']) ?>&background=random'">
                </div>
                <div>
                    <h3 class="font-black text-gray-800 tracking-tight leading-tight group-hover:text-indigo-600 transition-colors"><?= htmlspecialchars($esnaf['dukkan_adi']) ?></h3>
                    <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest italic"><?= htmlspecialchars($esnaf['esnaf_tipi'] ?? 'Esnaf') ?></span>
                </div>
            </div>
            
            <div class="space-y-2 mb-4">
                <div class="flex justify-between text-xs font-medium">
                    <span class="text-gray-400">Konum:</span>
                    <span class="text-gray-600"><?= htmlspecialchars($esnaf['ilce']) ?>, <?= htmlspecialchars($esnaf['il']) ?></span>
                </div>
                <div class="flex justify-between text-xs font-medium">
                    <span class="text-gray-400">Telefon:</span>
                    <span class="text-gray-600 font-bold"><?= htmlspecialchars($esnaf['telefon'] ?? 'Belirtilmemiş') ?></span>
                </div>
            </div>
            
            <div class="pt-4 border-t border-gray-50 flex justify-center">
                <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest group-hover:text-indigo-500 transition-colors">Kimliği Görüntüle <i class="fa-solid fa-arrow-right ml-1"></i></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="esnafModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-md z-[9999] flex items-center justify-center p-4">
    <div class="bg-white rounded-[3rem] max-w-sm w-full overflow-hidden shadow-2xl transform transition-all border border-white/20">
        <div class="bg-indigo-600 p-10 flex flex-col items-center relative">
            <div class="absolute top-6 left-8 bg-white/10 px-3 py-1 rounded-full text-[9px] font-black text-white/80 tracking-widest">
                ID: #<span id="modalDukkanId"></span>
            </div>

            <button onclick="closeEsnafModal()" class="absolute top-6 right-6 text-white/50 hover:text-white transition">
                <i class="fa-solid fa-circle-xmark text-2xl"></i>
            </button>
            <div class="w-24 h-24 bg-white rounded-[2rem] p-1 shadow-xl mb-4 overflow-hidden">
                <img id="modalLogo" src="" class="w-full h-full object-cover rounded-[1.8rem]">
            </div>
            <h2 id="modalDukkanAdi" class="text-white text-xl font-black tracking-tighter text-center uppercase"></h2>
            <p id="modalEsnafTipi" class="text-indigo-200 text-[10px] font-black uppercase tracking-[0.2em] italic"></p>
        </div>
        
        <div class="p-8 bg-white">
            <div class="space-y-4">
                <div class="flex items-center gap-4 bg-emerald-50 p-4 rounded-2xl border border-emerald-100">
                    <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-emerald-600 shadow-sm">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div>
                        <p class="text-[8px] font-black text-emerald-400 uppercase tracking-widest">İletişim Hattı</p>
                        <p id="modalTelefon" class="text-sm font-black text-emerald-700"></p>
                    </div>
                </div>

                <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                    <p class="text-[9px] font-black text-indigo-400 uppercase tracking-widest mb-1">Dükkan Açıklaması</p>
                    <p id="modalAciklama" class="text-sm text-gray-600 font-medium leading-relaxed italic"></p>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-gray-50 p-3 rounded-2xl border border-gray-100 text-center">
                        <p class="text-[8px] font-black text-gray-400 uppercase">Bölge</p>
                        <p id="modalBolge" class="text-xs font-bold text-gray-800"></p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-2xl border border-gray-100 text-center">
                        <p class="text-[8px] font-black text-gray-400 uppercase">Toplam Satış</p>
                        <p id="modalSatis" class="text-xs font-black text-indigo-600"></p>
                    </div>
                </div>

                <div class="bg-indigo-50 p-4 rounded-2xl border border-indigo-100">
                    <p class="text-[9px] font-black text-indigo-400 uppercase tracking-widest mb-1">Tam Adres</p>
                    <p id="modalAdres" class="text-[11px] text-indigo-900 font-bold"></p>
                </div>
            </div>
            
            <button onclick="closeEsnafModal()" class="w-full mt-6 py-4 bg-gray-900 text-white rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-indigo-600 transition-colors shadow-lg">
                KAPAT
            </button>
        </div>
    </div>
</div>

<script>
function openEsnafModal(esnaf) {
    const modal = document.getElementById('esnafModal');
    
    // Verileri doldur
    document.getElementById('modalDukkanId').innerText = esnaf.dukkan_id;
    document.getElementById('modalDukkanAdi').innerText = esnaf.dukkan_adi;
    document.getElementById('modalEsnafTipi').innerText = esnaf.esnaf_tipi || 'Genel Esnaf';
    document.getElementById('modalTelefon').innerText = esnaf.telefon || 'Telefon belirtilmemiş';
    document.getElementById('modalAciklama').innerText = esnaf.dukkan_aciklama || 'Açıklama belirtilmemiş.';
    document.getElementById('modalBolge').innerText = (esnaf.ilce || '') + ' / ' + (esnaf.il || '');
    document.getElementById('modalSatis').innerText = (esnaf.toplam_satis || 0) + ' Sipariş';
    document.getElementById('modalAdres').innerText = (esnaf.mahalle || '') + ' Mah. ' + (esnaf.sokak || '') + ' Sk. No:' + (esnaf.bina_no || '');
    
    const logoImg = document.getElementById('modalLogo');
    logoImg.src = '../img/dukkanlar/' + esnaf.dukkan_logo;
    logoImg.onerror = function() {
        this.src = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(esnaf.dukkan_adi) + '&background=random&size=128';
    };

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEsnafModal() {
    const modal = document.getElementById('esnafModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

window.onclick = function(event) {
    const modal = document.getElementById('esnafModal');
    if (event.target == modal) closeEsnafModal();
}
</script>

<?php include 'footer.php'; ?>