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
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Sistemde kayıtlı kullanıcılar ve detaylı adresleri.</p>
    </div>
    
    <form action="" method="GET" class="relative">
        <input type="text" name="search" value="<?= htmlspecialchars($arama) ?>" 
               placeholder="Ad, e-mail veya ID..." 
               class="bg-white border border-gray-100 py-3 px-5 pr-12 rounded-[2rem] shadow-sm focus:ring-2 focus:ring-indigo-500 outline-none w-80 text-sm transition-all">
        <button type="submit" class="absolute right-4 top-3.5 text-indigo-500">
            <i class="fa-solid fa-magnifying-glass text-lg"></i>
        </button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <?php foreach($kullanicilar as $user): 
        $user['ek_adresler'] = isset($tumAdresler[$user['user_id']]) ? $tumAdresler[$user['user_id']] : [];
    ?>
        <div onclick='openUserModal(<?= json_encode($user) ?>)' 
             class="bg-white p-6 rounded-[3rem] border border-gray-100 shadow-sm hover:shadow-2xl hover:-translate-y-2 transition-all cursor-pointer group relative">
            
            <div class="absolute top-6 right-8 text-[10px] font-black text-gray-200 group-hover:text-indigo-500 transition-colors">
                #<?= $user['user_id'] ?>
            </div>

            <div class="flex items-center gap-5 mb-6">
                <div class="w-20 h-20 rounded-[2rem] overflow-hidden border-4 border-gray-50 group-hover:border-indigo-100 transition-all shadow-sm bg-gray-50">
                    <img src="../img/kullanicilar/<?= $user['logo'] ?? 'default.png' ?>" 
                         class="w-full h-full object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['ad_soyad']) ?>&background=random'">
                </div>
                <div>
                    <h3 class="font-black text-gray-800 tracking-tight text-lg leading-tight group-hover:text-indigo-600 transition-colors"><?= htmlspecialchars($user['ad_soyad']) ?></h3>
                    <p class="text-xs text-gray-400 font-medium"><?= htmlspecialchars($user['email']) ?></p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 mt-4">
                <div class="bg-indigo-50/50 p-3 rounded-2xl text-center">
                    <p class="text-[8px] font-black text-indigo-400 uppercase">Kayıt Tarihi</p>
                    <p class="text-[10px] font-bold text-indigo-900"><?= date('d.m.Y', strtotime($user['kayit_tarihi'])) ?></p>
                </div>
                <div class="bg-gray-50 p-3 rounded-2xl text-center">
                    <p class="text-[8px] font-black text-gray-400 uppercase">Telefon</p>
                    <p class="text-[10px] font-bold text-gray-700">
                        <?= !empty($user['telefon']) ? $user['telefon'] : 'Yok' ?>
                    </p>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-gray-50 flex justify-center">
                <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest group-hover:scale-110 transition-transform italic">Profili Yönet <i class="fa-solid fa-chevron-right ml-1"></i></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="userModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xl z-[9999] flex items-center justify-center p-4">
    <div class="bg-white rounded-[4rem] max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl relative border border-white/20">
        
        <form action="islem.php" method="POST" enctype="multipart/form-data">
            <div class="animated-gradient p-12 text-white flex flex-col md:flex-row items-center gap-8 sticky top-0 z-10">
                <div class="relative group">
                    <div class="w-32 h-32 bg-white rounded-[3rem] p-1 shadow-2xl overflow-hidden">
                        <img id="modalUserImg" src="" class="w-full h-full object-cover rounded-[2.8rem]">
                    </div>
                    <label class="absolute -bottom-2 -right-2 bg-gray-900 w-10 h-10 rounded-full flex items-center justify-center cursor-pointer hover:bg-indigo-800 transition shadow-xl border-4 border-white/20">
                        <i class="fa-solid fa-camera text-sm text-white"></i>
                        <input type="file" name="user_logo" class="hidden">
                    </label>
                </div>
                
                <div class="text-center md:text-left flex-1">
                    <span class="bg-white/20 px-4 py-1 rounded-full text-[10px] font-black tracking-widest uppercase mb-2 inline-block">Müşteri Kartı #<span id="modalUserIdText"></span></span>
                    <input type="text" name="ad_soyad" id="modalAdSoyad" placeholder="Ad Soyad" class="block bg-transparent text-4xl font-black tracking-tighter outline-none border-b-2 border-white/20 focus:border-white w-full uppercase italic placeholder-indigo-100">
                    <input type="hidden" name="user_id" id="modalUserId">
                    <p class="text-[10px] font-bold opacity-70 mt-2 uppercase tracking-widest">Sisteme Kayıt: <span id="modalKayitTarihi"></span></p>
                </div>

                <button type="button" onclick="closeUserModal()" class="absolute top-8 right-8 text-white/50 hover:text-white transition-all text-3xl">
                    <i class="fa-solid fa-circle-xmark"></i>
                </button>
            </div>

            <div class="p-12 grid grid-cols-1 md:grid-cols-2 gap-12">
                <div class="space-y-6">
                    <h4 class="text-indigo-600 font-black uppercase tracking-tighter text-xl italic mb-4 border-l-4 border-indigo-600 pl-3">Hesap Bilgileri</h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="text-[10px] font-black text-gray-400 uppercase ml-2">E-Posta Adresi</label>
                            <input type="email" name="email" id="modalEmail" class="w-full bg-gray-50 border-none rounded-2xl py-4 px-6 font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500 transition-all">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-gray-400 uppercase ml-2">Telefon Numarası</label>
                            <input type="text" name="telefon" id="modalTelefon" class="w-full bg-gray-50 border-none rounded-2xl py-4 px-6 font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500 transition-all">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-indigo-500 uppercase ml-2 italic">Şifreyi Güncelle (Boş bırakılırsa değişmez)</label>
                            <input type="password" name="sifre" placeholder="Yeni Şifre Belirle" class="w-full bg-indigo-50 border-none rounded-2xl py-4 px-6 font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500 transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-4">
                        <div class="bg-emerald-50 p-4 rounded-3xl border border-emerald-100 text-center">
                            <p class="text-[9px] font-black text-emerald-400 uppercase mb-1">Doğrulama Kodu</p>
                            <p id="modalKod" class="text-xl font-black text-emerald-700 tracking-widest"></p>
                        </div>
                        <div class="bg-gray-900 p-4 rounded-3xl text-center">
                            <p class="text-[9px] font-black text-gray-400 uppercase mb-1">Kod Son Tarihi</p>
                            <p id="modalKodTarih" class="text-[11px] font-bold text-white"></p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <h4 class="text-fuchsia-600 font-black uppercase tracking-tighter text-xl italic mb-4 border-l-4 border-fuchsia-600 pl-3">Adres Yönetimi</h4>
                    
                    <div class="bg-fuchsia-50 p-6 rounded-[2.5rem] border border-fuchsia-100 relative">
                        <span class="absolute -top-3 left-6 bg-fuchsia-600 text-white text-[8px] font-black px-3 py-1 rounded-full uppercase">Varsayılan Ana Adres</span>
                        <p id="modalAsilAdres" class="text-sm font-bold text-fuchsia-900 leading-relaxed italic mt-2 uppercase"></p>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[10px] font-black text-gray-400 uppercase ml-2 italic">Ek Kayıtlı Adresler</p>
                        <div id="otherAddressesList" class="space-y-3 max-h-48 overflow-y-auto pr-2 custom-scrollbar">
                            </div>
                    </div>
                </div>
            </div>

            <div class="px-12 pb-12">
                <button type="submit" name="kullanici_guncelle" class="w-full py-5 bg-gray-900 text-white rounded-[2rem] font-black uppercase tracking-widest hover:bg-indigo-600 transition-all shadow-xl active:scale-95">
                    VERİLERİ VE ŞİFREYİ GÜNCELLE
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal(user) {
    const modal = document.getElementById('userModal');
    
    // Temel Bilgiler
    document.getElementById('modalUserId').value = user.user_id;
    document.getElementById('modalUserIdText').innerText = user.user_id;
    document.getElementById('modalAdSoyad').value = user.ad_soyad;
    document.getElementById('modalEmail').value = user.email;
    document.getElementById('modalTelefon').value = user.telefon || '';
    document.getElementById('modalKod').innerText = user.dogrulama_kod || '---';
    document.getElementById('modalKodTarih').innerText = user.kod_son_tarih || 'Süre Yok';
    document.getElementById('modalKayitTarihi').innerText = user.kayit_tarihi || 'Belirsiz';
    
    // Ana Adres
    const asilAdresMetni = `
        ${user.asıl_mahalle || '...'} MAH. ${user.asıl_sokak || '...'} SK. NO:${user.asıl_bina_no || ''} 
        <br> ${user.asıl_ilce || ''} / ${user.asıl_il || ''}
    `;
    document.getElementById('modalAsilAdres').innerHTML = asilAdresMetni;

    // Resim İşlemi
    const userImg = document.getElementById('modalUserImg');
    userImg.src = '../img/kullanicilar/' + (user.logo || 'default.png');
    userImg.onerror = function() {
        this.src = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(user.ad_soyad) + '&background=random';
    };

    // Adres Listeleme
    const listContainer = document.getElementById('otherAddressesList');
    listContainer.innerHTML = '';

    if(user.ek_adresler && user.ek_adresler.length > 0) {
        user.ek_adresler.forEach((adr, index) => {
            listContainer.innerHTML += `
                <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100 flex justify-between items-center group hover:bg-white transition-all">
                    <div>
                        <p class="text-[9px] font-black text-gray-400 uppercase">Ek Adres #${index + 1}</p>
                        <p class="text-[11px] font-bold text-gray-700 italic uppercase">
                            ${adr.mahalle} MAH. ${adr.sokak} SK. NO:${adr.bina_no} <br>
                            <span class="text-indigo-500">${adr.ilce} / ${adr.il}</span>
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

.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

<?php include 'footer.php'; ?>