<?php 
require_once 'baglan.php'; 
include 'header.php'; 

// Güvenlik: Sadece esnaflar ürün ekleyebilir
if (!isset($_SESSION['esnaf_id'])) {
    header("Location: giris.php");
    exit;
}

$e_id = $_SESSION['esnaf_id'];

// Esnafın dükkan bilgisini esnaf_giris üzerinden çekiyoruz
$dukkanSor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
$dukkanSor->execute([$e_id]);
$dukkan = $dukkanSor->fetch(PDO::FETCH_ASSOC);

if (!$dukkan) {
    echo "Hata: Size ait bir dükkan kaydı bulunamadı.";
    exit;
}
$dukkan_id = $dukkan['dukkan_id'];
?>

<main class="max-w-4xl mx-auto px-6 py-20">
    <div class="bg-white rounded-[3rem] shadow-2xl overflow-hidden border border-gray-100">
        <div class="bg-amber-500 p-10 text-white relative overflow-hidden">
            <div class="relative z-10">
                <h1 class="text-4xl font-black tracking-tighter uppercase italic">Tezgaha Ürün Koy</h1>
                <p class="text-amber-50 font-medium mt-2">Komşuların için en tazesini seçtin mi?</p>
            </div>
            <span class="absolute -right-10 -bottom-10 text-[12rem] opacity-20 rotate-12 select-none">🍊</span>
        </div>

        <form action="islem.php" method="POST" enctype="multipart/form-data" class="p-10 space-y-8">
            <input type="hidden" name="dukkan_id" value="<?php echo $dukkan_id; ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ürün Adı</label>
                    <input type="text" name="urun_adi" required placeholder="Örn: Günlük Çıtır Simit" 
                           class="w-full bg-gray-50 border-none rounded-3xl p-5 focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Fiyat (TL)</label>
                    <input type="number" step="0.01" name="fiyat" id="fiyat_input" required placeholder="0.00" 
                           class="w-full bg-gray-50 border-none rounded-3xl p-5 focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Stok Miktarı</label>
                    <input type="number" name="stok_miktari" required placeholder="Örn: 50" 
                           class="w-full bg-gray-50 border-none rounded-3xl p-5 focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Tazelik Notu</label>
                    <input type="text" name="tazelik_gunu" placeholder="Örn: Fırından yeni çıktı!" 
                           class="w-full bg-gray-50 border-none rounded-3xl p-5 focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800">
                </div>

                <div class="space-y-2 col-span-full">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ürün Detaylı Açıklaması</label>
                    <textarea name="urun_aciklama" rows="4" placeholder="Ürününüzün lezzeti, yapılışı veya malzemeleri hakkında müşterilerinizi iştahlandıracak bir açıklama yazın..." 
                              class="w-full bg-gray-50 border-none rounded-3xl p-5 focus:ring-4 focus:ring-amber-100 transition-all font-medium text-gray-800 resize-none"></textarea>
                </div>

                <div class="col-span-full">
                    <div class="p-6 bg-amber-50 rounded-[2rem] border-2 border-dashed border-amber-200 flex items-center justify-between group hover:border-amber-400 transition-all">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-2xl shadow-sm">🤝</div>
                            <div>
                                <h4 class="font-black text-gray-800 text-sm uppercase tracking-tighter">Ayırt Etme Özelliği</h4>
                                <p class="text-[10px] text-amber-600 font-bold uppercase">Müşteri dükkana gelip teslim alabilsin mi?</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="ayirt_edilebilir" value="1" class="sr-only peer">
                            <div class="w-14 h-8 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-amber-500"></div>
                        </label>
                    </div>
                </div>

                <div class="space-y-2 col-span-full">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ürün Fotoğrafı (Gerçek Fotoğraf Güven Verir)</label>
                    <div class="group relative">
                        <input type="file" name="urun_foto" accept="image/*" 
                               class="w-full bg-gray-50 border-2 border-dashed border-gray-200 rounded-[2rem] p-10 focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-400 file:mr-4 file:py-2 file:px-6 file:rounded-full file:border-0 file:text-sm file:font-black file:bg-amber-600 file:text-white hover:file:bg-gray-900 cursor-pointer">
                    </div>
                </div>
            </div>

            <div class="pt-6">
                <button type="submit" name="urun_kaydet" 
                        class="w-full bg-gray-900 text-white py-6 rounded-[2rem] font-black text-xl hover:bg-amber-500 transition-all shadow-xl hover:shadow-amber-100 uppercase tracking-tighter italic">
                    Ürünü Vitrine Ekle →
                </button>
            </div>
        </form>
    </div>
</main>

<script>
document.getElementById('fiyat_input').addEventListener('blur', function(e) {
    let value = parseFloat(this.value);
    if (!isNaN(value)) {
        this.value = value.toFixed(2);
    }
});
</script>

<?php include 'footer.php'; ?>