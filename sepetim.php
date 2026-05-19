<?php 
require_once 'baglan.php'; 
include 'header.php'; 

date_default_timezone_set('Europe/Istanbul');

$sepet = $_SESSION['sepet'] ?? [];

foreach ($sepet as $id => $urun) {
    if (isset($urun['tip']) && !isset($urun['sepet_tipi'])) {
        $sepet[$id]['sepet_tipi'] = $urun['tip'];
    }
    if (!isset($sepet[$id]['sepet_tipi'])) {
        $sepet[$id]['sepet_tipi'] = 'normal';
    }
}
$_SESSION['sepet'] = $sepet;

$ana_adres = null;
$ek_adresler = [];
$id_val = null;
$kimlik_sutun = "";

if (isset($_SESSION['user_id'])) {
    $id_val = $_SESSION['user_id'];
    $kimlik_sutun = "user_id";
    $ana_sorgu = $db->prepare("SELECT asıl_il as il, asıl_ilce as ilce, asıl_mahalle as mahalle, asıl_sokak as sokak, asıl_bina_no as bina_no FROM kullanici_giris WHERE user_id = ?");
} elseif (isset($_SESSION['esnaf_id'])) {
    $id_val = $_SESSION['esnaf_id'];
    $kimlik_sutun = "esnaf_id";
    $ana_sorgu = $db->prepare("SELECT il, ilce, mahalle, sokak, bina_no FROM esnaflar WHERE esnaf_id = ?");
}

if ($id_val) {
    $ana_sorgu->execute([$id_val]);
    $ana_adres = $ana_sorgu->fetch(PDO::FETCH_ASSOC);

    $ek_adres_sorgu = $db->prepare("SELECT * FROM kullanici_adresler WHERE $kimlik_sutun = ?");
    $ek_adres_sorgu->execute([$id_val]);
    $ek_adresler = $ek_adres_sorgu->fetchAll(PDO::FETCH_ASSOC);
}

$normal_sepet = array_filter($sepet, function($item) { return $item['sepet_tipi'] == 'normal'; });
$ayir_sepet = array_filter($sepet, function($item) { return $item['sepet_tipi'] == 'ayir'; });
?>

<main class="max-w-4xl mx-auto px-6 py-12 min-h-screen">
    <div class="flex items-baseline justify-between mb-10">
        <h1 class="text-5xl font-black text-gray-900 tracking-tighter">Sepetim</h1>
        <span class="handwritten text-2xl text-indigo-600"><?php echo count($sepet); ?> parça ürün</span>
    </div>

    <?php if(!empty($sepet)): ?>
        <div class="flex gap-4 mb-8 bg-gray-100 p-2 rounded-[2.5rem]">
            <button type="button" onclick="tabDegistir('normal')" id="tab-btn-normal" class="flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all bg-white shadow-sm text-indigo-600">
                🛒 Eve Sipariş (<?php echo count($normal_sepet); ?>)
            </button>
            <button type="button" onclick="tabDegistir('ayir')" id="tab-btn-ayir" class="flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all text-gray-500 hover:bg-white/50">
                🤝 Ayırt Edilenler (<?php echo count($ayir_sepet); ?>)
            </button>
        </div>

        <form action="islem.php" method="POST" id="sepetForm">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
        </form>
            
        <div class="bg-white rounded-[3rem] border border-gray-100 shadow-sm overflow-hidden mb-8">
            <div id="sepet-content-normal" class="divide-y divide-gray-50">
                <?php if(empty($normal_sepet)): ?>
                    <div class="p-20 text-center">
                        <span class="text-4xl block mb-2">🚚</span>
                        <p class="text-gray-400 font-bold uppercase text-xs tracking-widest">Eve sipariş sepeti boş.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($normal_sepet as $id => $urun): ?>
                        <?php sepetItemRender($id, $urun); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div id="sepet-content-ayir" class="divide-y divide-gray-50 hidden">
                <?php if(empty($ayir_sepet)): ?>
                    <div class="p-20 text-center">
                        <span class="text-4xl block mb-2">🤝</span>
                        <p class="text-amber-500 font-bold uppercase text-xs tracking-widest">Ayırt edilen ürünün yok komşu.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($ayir_sepet as $id => $urun): ?>
                        <?php sepetItemRender($id, $urun); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div id="adres-section" class="bg-white rounded-[2.5rem] p-8 border border-gray-100 shadow-sm mb-8">
            <h3 class="text-xl font-black text-gray-900 tracking-tighter uppercase italic mb-6">📍 Teslimat Adresi</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if($ana_adres): ?>
                <label class="relative cursor-pointer group">
                    <input type="radio" form="sepetForm" name="secili_adres_metni" value="<?php echo "{$ana_adres['il']} / {$ana_adres['ilce']} - {$ana_adres['mahalle']} Mah. {$ana_adres['sokak']} Sok. No:{$ana_adres['bina_no']}"; ?>" class="peer hidden" checked>
                    <div class="p-5 rounded-3xl border-2 border-gray-50 bg-gray-50 group-hover:bg-white peer-checked:border-indigo-500 peer-checked:bg-white transition-all h-full">
                        <span class="block font-black text-indigo-600 uppercase text-[10px] mb-1 tracking-widest">🏠 Kayıtlı Asıl Adres</span>
                        <p class="text-xs text-gray-500 font-medium"><?php echo "{$ana_adres['il']} / {$ana_adres['ilce']} <br> {$ana_adres['mahalle']} Mah. No:{$ana_adres['bina_no']}"; ?></p>
                    </div>
                </label>
                <?php endif; ?>

                <?php foreach($ek_adresler as $ek): ?>
                <label class="relative cursor-pointer group">
                    <input type="radio" form="sepetForm" name="secili_adres_metni" value="<?php echo "{$ek['adres_basligi']}: {$ek['il']} / {$ek['ilce']} - {$ek['mahalle']} Mah. {$ek['sokak']} Sok. No:{$ek['bina_no']}"; ?>" class="peer hidden">
                    <div class="p-5 rounded-3xl border-2 border-gray-50 bg-gray-50 group-hover:bg-white peer-checked:border-amber-500 peer-checked:bg-white transition-all h-full">
                        <span class="block font-black text-amber-600 uppercase text-[10px] mb-1 tracking-widest">📍 <?php echo $ek['adres_basligi']; ?></span>
                        <p class="text-xs text-gray-500 font-medium"><?php echo "{$ek['il']} / {$ek['ilce']} <br> {$ek['mahalle']} Mah. No:{$ek['bina_no']}"; ?></p>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
            <textarea form="sepetForm" name="siparis_notu" rows="2" class="w-full bg-gray-50 border border-gray-100 rounded-2xl p-4 mt-6 text-sm outline-none focus:border-indigo-500 transition" placeholder="Sipariş notunuzu buraya yazabilirsiniz..."></textarea>
        </div>

        <div id="odeme-section" class="bg-white rounded-[2.5rem] p-8 border border-gray-100 shadow-sm mb-8">
            <h3 class="text-xl font-black text-gray-900 tracking-tighter uppercase italic mb-6">💳 Ödeme Yöntemi</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="relative cursor-pointer group">
                    <input type="radio" form="sepetForm" name="odeme_yontemi" value="kapida" class="peer hidden" checked>
                    <div class="p-5 rounded-3xl border-2 border-gray-50 bg-gray-50 group-hover:bg-white peer-checked:border-green-500 peer-checked:bg-white transition-all h-full">
                        <span class="block font-black text-green-600 uppercase text-[10px] mb-1 tracking-widest">💵 Kapıda Ödeme</span>
                        <p class="text-xs text-gray-500 font-medium">Nakit veya Kartla Kapıda Ödeme</p>
                    </div>
                </label>

                <label class="relative cursor-pointer group">
                    <input type="radio" form="sepetForm" name="odeme_yontemi" value="online_kart" class="peer hidden">
                    <div class="p-5 rounded-3xl border-2 border-gray-50 bg-gray-50 group-hover:bg-white peer-checked:border-indigo-500 peer-checked:bg-white transition-all h-full">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="block font-black text-indigo-600 uppercase text-[10px] mb-1 tracking-widest">💳 Kredi / Banka Kartı</span>
                                <p class="text-xs text-gray-500 font-medium">Güvenli Online Ödeme (Iyzico)</p>
                            </div>
                            <span class="bg-indigo-100 text-indigo-600 text-[8px] px-2 py-0.5 rounded-full font-bold">IYZICO</span>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <div class="bg-gray-900 p-10 text-white rounded-[3rem] sticky bottom-6 shadow-2xl z-10">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <p class="text-gray-400 font-bold uppercase text-[10px] tracking-[0.2em] mb-1">Seçili Ürünler Toplamı</p>
                    <h2 class="text-4xl font-black italic tracking-tighter text-amber-400" id="genel-toplam">0.00 TL</h2>
                </div>
            </div>
            <div class="flex flex-col md:flex-row gap-4">
                <a href="index.php" class="flex-1 bg-white/10 hover:bg-white/20 text-center py-5 rounded-2xl font-bold transition">Alışverişe Devam</a>
                <button type="submit" form="sepetForm" name="siparis_ver" class="flex-[2] bg-indigo-600 hover:bg-indigo-500 text-center py-5 rounded-2xl font-black text-xl shadow-xl transition transform hover:-translate-y-1">
                    Seçili Ürünleri Tamamla →
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="flex flex-col items-center justify-center py-24 bg-gray-50 rounded-[4rem] border-2 border-dashed border-gray-200">
            <div class="w-32 h-32 bg-white rounded-full flex items-center justify-center shadow-sm mb-6">
                <span class="text-6xl">🛒</span>
            </div>
            <h2 class="text-3xl font-black text-gray-900 tracking-tighter mb-4">Sepetin bomboş komşu!</h2>
            <a href="index.php" class="bg-gray-900 text-white px-12 py-5 rounded-3xl font-bold hover:bg-indigo-600 transition-all shadow-lg">Dükkanlara Göz At</a>
        </div>
    <?php endif; ?>
</main>

<?php 
function sepetItemRender($id, $urun) {
    $ad = $urun['urun_adi'] ?? $urun['ad'] ?? 'Bilinmeyen Ürün';
    $foto = $urun['urun_foto'] ?? $urun['foto'] ?? 'default.jpg';
    $fiyat = (float)($urun['fiyat'] ?? 0);
    $adet = (int)($urun['adet'] ?? 1);
    $ara_toplam = $fiyat * $adet;
    $s_tipi = $urun['sepet_tipi'] ?? $urun['tip'] ?? 'normal';
    $renk = ($s_tipi == 'ayir') ? 'amber' : 'indigo';
    
    $bugun = date('Y-m-d');
    $suan_saat = (int)date('H');
    $suan_dakika = (int)date('i');
    ?>
    <div class="p-8 flex flex-col md:flex-row items-center gap-6 sepet-kart" 
         data-fiyat="<?php echo $fiyat; ?>" 
         data-adet="<?php echo $adet; ?>" 
         data-tip="<?php echo $s_tipi; ?>">
        
        <div class="relative flex items-center justify-center">
            <input type="checkbox" form="sepetForm" name="secili_urunler[]" value="<?php echo $id; ?>" checked onchange="toplamHesapla()" class="urun-checkbox w-8 h-8 rounded-xl border-2 border-gray-200 transition-all cursor-pointer accent-indigo-600">
        </div>

        <div class="w-20 h-20 bg-gray-100 rounded-2xl overflow-hidden shrink-0 border border-gray-50">
            <img src="img/urunler/<?php echo $foto; ?>" class="w-full h-full object-cover">
        </div>

        <div class="flex-1">
            <p class="text-[10px] font-black text-<?php echo $renk; ?>-500 uppercase tracking-widest mb-1"><?php echo $urun['dukkan_adi'] ?? 'Esnaf'; ?></p>
            <h3 class="text-lg font-bold text-gray-900 leading-tight"><?php echo $ad; ?></h3>
            
            <?php if($s_tipi == 'ayir'): ?>
                <div class="mt-3 flex gap-2">
                    <select form="sepetForm" name="teslim_tarihi[<?php echo $id; ?>]" onchange="saatGuncelle(this, 'saat-<?php echo $id; ?>')" data-bugun="<?php echo $bugun; ?>" class="bg-amber-50 border border-amber-100 text-amber-800 text-[10px] font-bold rounded-lg px-2 py-1 date-selector">
                        <?php for($i=0; $i<=3; $i++) {
                            $t = date('Y-m-d', strtotime("+$i days"));
                            $d = ($i==0) ? "Bugün" : (($i==1) ? "Yarın" : date('d.m', strtotime($t)));
                            echo "<option value='$t'>$d</option>";
                        } ?>
                    </select>
                    <select form="sepetForm" id="saat-<?php echo $id; ?>" name="teslim_saati[<?php echo $id; ?>]" class="bg-amber-50 border border-amber-100 text-amber-800 text-[10px] font-bold rounded-lg px-2 py-1 hour-selector">
                        <?php for($h=10; $h<=19; $h++) {
                            $is_past_h = ($h < $suan_saat);
                            $dis_h = ($is_past_h) ? "disabled" : "";
                            $label_h = ($is_past_h) ? "$h:00 (Geçti)" : "$h:00";
                            echo "<option value='$h:00' $dis_h data-h='$h' data-m='0'>$label_h</option>";
                            if($h < 19) {
                                $is_past_m = ($h < $suan_saat || ($h == $suan_saat && $suan_dakika >= 30));
                                $dis_m = ($is_past_m) ? "disabled" : "";
                                $label_m = ($is_past_m) ? "$h:30 (Geçti)" : "$h:30";
                                echo "<option value='$h:30' $dis_m data-h='$h' data-m='30'>$label_m</option>";
                            }
                        } ?>
                    </select>
                </div>
            <?php else: ?>
                <p class="text-xs text-gray-400 font-bold italic mt-1"><?php echo number_format($fiyat, 2); ?> TL / Adet</p>
            <?php endif; ?>
        </div>

        <div class="flex items-center gap-3 bg-gray-100 p-1.5 rounded-2xl">
            <form action="islem.php" method="POST" class="m-0 p-0 flex">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="sepet_azalt" value="<?php echo $id; ?>">
                <button type="submit" class="w-7 h-7 flex items-center justify-center bg-white rounded-lg shadow-sm hover:text-red-500 transition font-bold border-none cursor-pointer">-</button>
            </form>
            
            <span class="font-black text-gray-900 w-5 text-center text-sm"><?php echo $adet; ?></span>
            
            <form action="islem.php" method="POST" class="m-0 p-0 flex">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="sepet_artir" value="<?php echo $id; ?>">
                <button type="submit" class="w-7 h-7 flex items-center justify-center bg-white rounded-lg shadow-sm hover:text-green-500 transition font-bold border-none cursor-pointer">+</button>
            </form>
        </div>

        <div class="text-right min-w-[100px]">
            <p class="font-black text-gray-900 text-lg"><?php echo number_format($ara_toplam, 2); ?> TL</p>
            <form action="islem.php" method="POST" class="m-0 p-0 inline-block mt-1">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="sepet_sil" value="<?php echo $id; ?>">
                <button type="submit" class="text-[10px] font-black text-red-300 uppercase hover:text-red-600 transition tracking-tighter bg-transparent border-none cursor-pointer p-0">Kaldır</button>
            </form>
        </div>
    </div>
<?php } ?>

<script>
function saatGuncelle(dateEl, hourSelectId) {
    const selectedDate = dateEl.value;
    const bugunTarih = dateEl.getAttribute('data-bugun');
    const hourSelect = document.getElementById(hourSelectId);
    const options = hourSelect.options;
    const simdi = new Date();
    const suanH = simdi.getHours();
    const suanM = simdi.getMinutes();
    let ilkUygunIndex = -1;

    for (let i = 0; i < options.length; i++) {
        const h = parseInt(options[i].getAttribute('data-h'));
        const m = parseInt(options[i].getAttribute('data-m'));
        if (selectedDate === bugunTarih) {
            const gecmisMi = (h < suanH) || (h === suanH && m <= suanM);
            options[i].disabled = gecmisMi;
            options[i].text = gecmisMi ? options[i].value + " (Geçti)" : options[i].value;
        } else {
            options[i].disabled = false;
            options[i].text = options[i].value;
        }
        if (!options[i].disabled && ilkUygunIndex === -1) ilkUygunIndex = i;
    }
    if (options[hourSelect.selectedIndex].disabled && ilkUygunIndex !== -1) hourSelect.selectedIndex = ilkUygunIndex;
}

function toplamHesapla() {
    let toplam = 0;
    document.querySelectorAll('.sepet-kart').forEach(kart => {
        const checkbox = kart.querySelector('.urun-checkbox');
        if (checkbox && checkbox.checked) {
            toplam += parseFloat(kart.getAttribute('data-fiyat')) * parseInt(kart.getAttribute('data-adet'));
        }
    });
    document.getElementById('genel-toplam').innerText = toplam.toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + " TL";
}

function tabDegistir(tip) {
    const isNormal = tip === 'normal';
    document.getElementById('sepet-content-normal').classList.toggle('hidden', !isNormal);
    document.getElementById('sepet-content-ayir').classList.toggle('hidden', isNormal);
    document.getElementById('adres-section').classList.toggle('hidden', !isNormal);
    document.getElementById('odeme-section').classList.toggle('hidden', !isNormal);
    
    document.getElementById('tab-btn-normal').className = isNormal ? "flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all bg-white shadow-sm text-indigo-600" : "flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all text-gray-500 hover:bg-white/50";
    document.getElementById('tab-btn-ayir').className = !isNormal ? "flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all bg-white shadow-sm text-amber-600" : "flex-1 py-4 rounded-[2rem] font-black text-sm uppercase tracking-tighter transition-all text-gray-500 hover:bg-white/50";
    toplamHesapla();
}

window.onload = function() {
    toplamHesapla();
    document.querySelectorAll('.date-selector').forEach(el => {
        const match = el.getAttribute('onchange').match(/'([^']+)'/);
        if(match) saatGuncelle(el, match[1]);
    });
    
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab') || 'normal';
    tabDegistir(activeTab);
};
</script>

<?php include 'footer.php'; ?>