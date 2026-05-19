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
                <p class="text-amber-50 font-medium mt-2">Komşuların taze ürünlerini bekliyor. Dükkanını canlandır!</p>
            </div>
            <div class="absolute -right-10 -bottom-10 text-9xl opacity-20 transform -rotate-12 pointer-events-none">
                🧺
            </div>
        </div>

        <form action="islem.php" method="POST" enctype="multipart/form-data" class="p-10">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <input type="hidden" name="dukkan_id" value="<?php echo $dukkan_id; ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ürün Adı</label>
                    <input type="text" name="urun_adi" required placeholder="Örn: Amasya Domatesi" 
                           class="w-full bg-gray-50 border-none rounded-[2rem] px-6 py-5 outline-none focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800 text-lg">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Fiyat (TL)</label>
                    <input type="number" step="0.01" name="fiyat" required placeholder="0.00" 
                           class="w-full bg-gray-50 border-none rounded-[2rem] px-6 py-5 outline-none focus:ring-4 focus:ring-amber-100 transition-all font-black text-amber-600 text-2xl tracking-tighter">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Stok / Adet</label>
                    <input type="number" name="stok_miktari" required placeholder="Kaç adet/kilo var?" 
                           class="w-full bg-gray-50 border-none rounded-[2rem] px-6 py-5 outline-none focus:ring-4 focus:ring-amber-100 transition-all font-bold text-gray-800">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Tazelik Notu</label>
                    <input type="text" name="tazelik_gunu" placeholder="Örn: Bugün geldi, Taze fırından vb." 
                           class="w-full bg-gray-50 border-none rounded-[2rem] px-6 py-5 outline-none focus:ring-4 focus:ring-amber-100 transition-all font-medium text-gray-600">
                </div>

                <div class="space-y-2 col-span-full">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ürün Açıklaması</label>
                    <textarea name="urun_aciklama" rows="3" placeholder="Ürünün özelliklerini, hikayesini anlat komşu..." 
                              class="w-full bg-gray-50 border-none rounded-[2rem] px-6 py-5 outline-none focus:ring-4 focus:ring-amber-100 transition-all font-medium text-gray-600 resize-none"></textarea>
                </div>

                <div class="space-y-2 col-span-full">
                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-4">Ayırtma Özelliği</label>
                    <div class="bg-gray-50 rounded-[2rem] p-6 flex items-center gap-4">
                        <input type="checkbox" name="ayirt_edilebilir" id="ayirt" value="1" class="w-6 h-6 rounded-lg text-amber-500 focus:ring-amber-500 border-gray-300">
                        <div>
                            <label for="ayirt" class="font-black text-gray-800 cursor-pointer block">Komşular Ayırtsın</label>
                            <p class="text-xs text-gray-500 font-medium">Bu ürünü müşteriler hemen ödemek yerine gelip dükkandan teslim almak üzere ayırtabilirler.</p>
                        </div>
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

<?php include 'footer.php'; ?>