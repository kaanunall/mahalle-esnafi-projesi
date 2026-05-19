<?php 
include 'header.php'; 

// 1. Arama terimi ve Kullanıcıları çekme
$arama = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT * FROM kullanici_giris";
if ($arama != '') {
    $sql .= " WHERE ad_soyad LIKE :search OR email LIKE :search OR user_id = :searchID";
}
$sql .= " ORDER BY user_id DESC";

$sorgu = $db->prepare($sql);
if ($arama != '') {
    $sorgu->bindValue(':search', '%' . $arama . '%');
    $sorgu->bindValue(':searchID', $arama);
}
$sorgu->execute();
$kullanicilar = $sorgu->fetchAll(PDO::FETCH_ASSOC);

// 2. TÜM Adresleri tek seferde çekip user_id'ye göre grupluyoruz
$adresSorgu = $db->query("SELECT * FROM kullanici_adresler")->fetchAll(PDO::FETCH_ASSOC);
$tumAdresler = [];
foreach ($adresSorgu as $ad) {
    $tumAdresler[$ad['user_id']][] = $ad;
}
?>

<div class="flex justify-between items-center mb-8">
    <div>
        <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase italic">Müşteri Portföyü</h1>
        <p class="text-gray-400 font-bold text-sm mt-1 uppercase tracking-widest">Sistemdeki tüm kayıtlı mahalle sakinleri</p>
    </div>
    
    <form method="GET" class="relative w-72">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" placeholder="ID, İsim veya E-posta Ara..." 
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
                    <th class="px-8 py-5">Müşteri Profili</th>
                    <th class="px-8 py-5">İletişim Bilgileri</th>
                    <th class="px-8 py-5">Kayıtlı Asıl Adres</th>
                    <th class="px-8 py-5 text-center">İşlem</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-sm font-bold text-gray-700">
                <?php if(count($kullanicilar) > 0): ?>
                    <?php foreach($kullanicilar as $kullanici): ?>
                    <tr class="hover:bg-indigo-50/30 transition-colors group">
                        <td class="px-8 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-full animated-gradient flex items-center justify-center overflow-hidden shrink-0 border border-white shadow-sm text-white font-black text-lg">
                                    <?php if(!empty($kullanici['logo']) && file_exists('../img/kullanicilar/'.$kullanici['logo'])): ?>
                                        <img src="../img/kullanicilar/<?= htmlspecialchars($kullanici['logo']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <?= mb_substr($kullanici['ad_soyad'], 0, 1, 'UTF-8') ?>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col min-w-[150px]">
                                    <span class="text-gray-900 font-black text-sm"><?= htmlspecialchars($kullanici['ad_soyad']) ?></span>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider mt-0.5">UID: <?= $kullanici['user_id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <div class="flex flex-col gap-1">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-envelope text-gray-400 w-4"></i> <?= htmlspecialchars($kullanici['email']) ?></span>
                                <span class="flex items-center gap-2 text-xs text-gray-500"><i class="fa-solid fa-phone text-gray-400 w-4"></i> <?= htmlspecialchars($kullanici['telefon'] ?? 'Belirtilmemiş') ?></span>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <?php if(!empty($kullanici['asıl_mahalle'])): ?>
                            <div class="flex flex-col">
                                <span class="text-gray-900"><?= htmlspecialchars($kullanici['asıl_ilce']) ?> / <?= htmlspecialchars($kullanici['asıl_il']) ?></span>
                                <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-0.5 max-w-[200px] truncate">
                                    <?= htmlspecialchars($kullanici['asıl_mahalle']) ?> Mah. <?= htmlspecialchars($kullanici['asıl_sokak']) ?> Sk. No:<?= htmlspecialchars($kullanici['asıl_bina_no']) ?>
                                </span>
                            </div>
                            <?php else: ?>
                            <span class="text-xs text-amber-500 bg-amber-50 px-2 py-1 rounded-md">Adres Girilmemiş</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-8 py-4 text-center">
                            <?php 
                                $ek_adresler = $tumAdresler[$kullanici['user_id']] ?? [];
                            ?>
                            <button onclick='openUserModal(<?= json_encode($kullanici, JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= json_encode($ek_adresler, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' 
                                    class="text-indigo-500 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-xl transition-all">
                                <i class="fa-regular fa-id-card"></i> Detay
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="px-8 py-20 text-center">
                            <i class="fa-solid fa-users-slash text-4xl text-gray-200 mb-4 block"></i>
                            <p class="text-gray-400 font-medium uppercase tracking-widest text-xs">Aradığınız kritere uygun müşteri bulunamadı.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="userModal" class="fixed inset-0 bg-gray-900/60 hidden items-center justify-center z-50 backdrop-blur-sm p-4">
    <div class="bg-white w-full max-w-xl rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        
        <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full animated-gradient flex items-center justify-center text-white text-xl font-black shadow-sm shrink-0 border-2 border-white">
                    <img id="modalUserLogo" src="" class="w-full h-full object-cover rounded-full hidden">
                    <span id="modalUserInitial"></span>
                </div>
                <div>
                    <h3 id="modalAdSoyad" class="font-black text-2xl text-gray-900 uppercase italic tracking-tighter"></h3>
                    <div class="flex gap-2 mt-1">
                        <span id="modalUserId" class="bg-gray-200 text-gray-600 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider"></span>
                    </div>
                </div>
            </div>
            <button onclick="closeUserModal()" class="w-10 h-10 bg-white border border-gray-100 rounded-full flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all shadow-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-8 overflow-y-auto hide-scrollbar space-y-6 flex-1">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-gray-50 p-5 rounded-2xl border border-gray-100 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-indigo-500"><i class="fa-solid fa-envelope"></i></div>
                    <div class="overflow-hidden">
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-0.5">E-Posta</span>
                        <p id="modalEmail" class="font-bold text-gray-900 text-xs truncate"></p>
                    </div>
                </div>
                <div class="bg-gray-50 p-5 rounded-2xl border border-gray-100 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-indigo-500"><i class="fa-solid fa-phone"></i></div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-0.5">Telefon</span>
                        <p id="modalTelefon" class="font-bold text-gray-900 text-xs"></p>
                    </div>
                </div>
            </div>

            <div>
                <h4 class="text-sm font-black text-gray-800 uppercase italic mb-3">Kayıtlı Ek Adresler</h4>
                <div id="modalEkAdresler" class="space-y-3">
                    </div>
            </div>
        </div>
    </div>
</div>

<script>
// GÜVENLİK GÜNCELLEMESİ: DOM-tabanlı XSS ataklarını engellemek için metin temizleme aracı
function htmlSanitize(str) {
    if (!str) return '';
    const temp = document.createElement('div');
    temp.textContent = str;
    return temp.innerHTML;
}

function openUserModal(k, ekAdresler) {
    const modal = document.getElementById('userModal');
    
    document.getElementById('modalUserId').innerText = 'ID: ' + k.user_id;
    document.getElementById('modalAdSoyad').innerText = k.ad_soyad;
    document.getElementById('modalEmail').innerText = k.email;
    document.getElementById('modalTelefon').innerText = k.telefon || 'Belirtilmemiş';
    
    const logoImg = document.getElementById('modalUserLogo');
    const initialSpan = document.getElementById('modalUserInitial');
    
    if(k.logo) {
        logoImg.src = '../img/kullanicilar/' + k.logo;
        logoImg.classList.remove('hidden');
        initialSpan.classList.add('hidden');
    } else {
        logoImg.classList.add('hidden');
        initialSpan.classList.remove('hidden');
        initialSpan.innerText = k.ad_soyad.charAt(0).toUpperCase();
    }

    const listContainer = document.getElementById('modalEkAdresler');
    listContainer.innerHTML = ''; // Temizle

    if (ekAdresler && ekAdresler.length > 0) {
        ekAdresler.forEach(adr => {
            // GÜVENLİK GÜNCELLEMESİ: innerHTML içine basılan tüm veriler htmlSanitize ile temizlendi
            listContainer.innerHTML += `
                <div class="p-4 bg-indigo-50/50 border border-indigo-100 rounded-2xl flex justify-between items-center group hover:bg-white hover:shadow-sm transition-all">
                    <div>
                        <span class="text-[10px] font-black text-indigo-500 uppercase tracking-widest bg-white px-2 py-0.5 rounded shadow-sm border border-indigo-50 mb-1 inline-block">
                            ${htmlSanitize(adr.adres_basligi)}
                        </span>
                        <p class="text-xs text-gray-600 font-medium leading-relaxed">
                            ${htmlSanitize(adr.mahalle)} Mah. ${htmlSanitize(adr.sokak)} Sk. No:${htmlSanitize(adr.bina_no)} <br>
                            <span class="text-indigo-500">${htmlSanitize(adr.ilce)} / ${htmlSanitize(adr.il)}</span>
                        </p>
                    </div>
                    <i class="fa-solid fa-location-dot text-indigo-500 group-hover:rotate-12 transition-transform"></i>
                </div>
            `;
        });
    } else {
        listContainer.innerHTML = '<p class="text-center text-[10px] text-gray-300 italic py-4 tracking-tighter uppercase">Ek bir adres kaydı bulunamadı.</p>';
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeUserModal() {
    const modal = document.getElementById('userModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target == modal) closeUserModal();
}
</script>

<style>
.animated-gradient {
    background: linear-gradient(-45deg, #4338ca, #7c3aed, #c026d3, #2563eb);
    background-size: 400% 400%;
    animation: gradientBG 12s ease infinite;
}

@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
</style>

<?php include 'footer.php'; ?>