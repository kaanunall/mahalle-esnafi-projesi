</div> <footer class="bg-white border-t border-gray-100 mt-24 py-16">
    <div class="max-w-6xl mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-12">
        <div>
            <h3 class="text-2xl font-bold text-indigo-600 mb-4 italic">esnafım.</h3>
            <p class="text-gray-500 leading-relaxed text-sm">
                Mahallenin samimiyetini dijitalin gücüyle birleştirdik. 
                Esnafın tezgahı, senin ekranın.
            </p>
        </div>
        
        <div class="flex flex-col gap-3">
            <h4 class="font-bold text-gray-800">Hızlı Linkler</h4>
            <a href="meydan.php" class="text-gray-500 hover:text-indigo-600 text-sm transition">Meydan</a>
            <a href="hakkimiz.php" class="text-gray-500 hover:text-indigo-600 text-sm transition">Hakkımızda</a>
        </div>

        <div class="flex flex-col gap-6">
            <div class="bg-indigo-50 p-6 rounded-[2rem] border border-indigo-100">
                <div class="flex items-center gap-3 mb-2">
                    <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                    <p class="text-indigo-900 font-bold text-sm">Canlı Mahalle Hattı</p>
                </div>
                <p class="text-indigo-600 text-xs">Bugün semtinde yeni ve taze ürünler var!</p>
            </div>

            <div class="flex flex-col items-end gap-2 pr-4 group">
                <span class="handwritten text-indigo-400 text-lg italic leading-none">Mahalleden sevgilerle</span>
                <img src="favicon.png" alt="Esnafım İkon" class="w-16 h-16 object-contain drop-shadow-md group-hover:rotate-6 transition-transform">
            </div>
        </div>
    </div>
    
    <div class="text-center mt-20 text-gray-400 text-[10px] uppercase tracking-widest">
        &copy; 2026 Esnafım | Pixel Yazılım A.Ş.
    </div>
</footer>

<div id="ayirt-popup" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[9999] hidden flex items-center justify-center p-4">
    <div id="popup-box" class="bg-white w-full max-w-sm rounded-[3rem] overflow-hidden shadow-2xl transform transition-all scale-90 opacity-0 duration-300 border border-gray-100">
        <div class="bg-amber-500 p-8 text-center text-white relative">
            <div class="text-5xl mb-4">🤝</div>
            <h3 class="text-2xl font-black tracking-tighter uppercase italic">Nasıl Alacaksın?</h3>
            <p class="text-amber-100 text-[10px] font-bold uppercase mt-1 tracking-widest leading-tight">Bu ürün için iki seçeneğin var komşu!</p>
        </div>

        <div class="p-8 space-y-4">
            <button onclick="sepetiOnayla('normal')" class="w-full group bg-gray-50 hover:bg-gray-900 p-5 rounded-3xl flex items-center gap-4 transition-all border border-gray-100 hover:border-gray-900 shadow-sm text-left">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-2xl group-hover:scale-110 transition-transform shadow-sm">🛒</div>
                <div>
                    <span class="block font-black text-gray-800 group-hover:text-white uppercase text-sm tracking-tighter">Normal Sepet</span>
                    <span class="block text-[10px] text-gray-400 group-hover:text-gray-300 font-bold uppercase">Kapıma Gelsin</span>
                </div>
            </button>

            <button onclick="sepetiOnayla('ayir')" class="w-full group bg-amber-50 hover:bg-amber-500 p-5 rounded-3xl flex items-center gap-4 transition-all border border-amber-100 hover:border-amber-500 shadow-sm text-left">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-2xl group-hover:scale-110 transition-transform shadow-sm">📦</div>
                <div>
                    <span class="block font-black text-amber-600 group-hover:text-white uppercase text-sm tracking-tighter">Ayırt Et</span>
                    <span class="block text-[10px] text-amber-400 group-hover:text-amber-100 font-bold uppercase">Dükkandan Alacağım</span>
                </div>
            </button>

            <button onclick="popupKapat()" class="w-full text-gray-400 text-[10px] font-black uppercase tracking-[0.2em] pt-4 hover:text-red-500 transition-colors">
                ✕ Vazgeç, Ekleme
            </button>
        </div>
    </div>
</div>

<script>
let secilenUrunId = null;

// Ürün kartındaki artı butonuna basıldığında bu fonksiyon çağrılacak
function sepetKontrol(urunId, ayirtDurum) {
    if (ayirtDurum == 1) {
        // Eğer ayırt edilebilir ise popup aç
        secilenUrunId = urunId;
        const popup = document.getElementById('ayirt-popup');
        const box = document.getElementById('popup-box');
        
        popup.classList.remove('hidden');
        setTimeout(() => {
            box.classList.remove('scale-90', 'opacity-0');
            box.classList.add('scale-100', 'opacity-100');
        }, 10);
    } else {
        // Normal ürünse popup göstermeden direkt 'normal' tipinde ekle
        direktEkle(urunId, 'normal');
    }
}

function sepetiOnayla(tip) {
    direktEkle(secilenUrunId, tip);
    popupKapat();
}

function direktEkle(urunId, tip) {
    // Tarayıcı üzerinden islem.php'ye göndermek için güvenli bir form datası hazırlıyoruz
    const formData = new FormData();
    formData.append('sepet_ekle', urunId);
    formData.append('tip', tip);
    // Arka planda baglan.php'nin ürettiği CSRF token'ı buraya enjekte ediyoruz
    formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');

    // İstediğimizi GET yerine tamamen gizli ve güvenli bir POST isteği olarak fırlatıyoruz
    fetch('islem.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => {
        // İşlem tamamlanınca sayfayı yenileyelim ki header'daki sepet sayısı güncellensin
        location.reload(); 
    });
}

function popupKapat() {
    const popup = document.getElementById('ayirt-popup');
    const box = document.getElementById('popup-box');
    box.classList.add('scale-90', 'opacity-0');
    setTimeout(() => popup.classList.add('hidden'), 300);
}
</script>

</body>
</html>