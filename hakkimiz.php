<?php
ob_start();

// Veritabanı bağlantısı (Gerekirse diye ekliyoruz, header için şart olabilir)
require_once 'baglan.php';
include 'header.php';
?>

<main class="max-w-6xl mx-auto px-6 py-12 min-h-screen">
    
    <div class="bg-indigo-600 rounded-[3rem] p-10 md:p-20 mb-16 shadow-xl relative overflow-hidden text-center flex flex-col items-center justify-center">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
            <div class="absolute -top-20 -left-20 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 -right-20 w-80 h-80 bg-black opacity-10 rounded-full blur-3xl"></div>
        </div>
        
        <div class="relative z-10">
            <span class="bg-white/20 text-indigo-50 px-5 py-2 rounded-full text-[10px] font-black uppercase tracking-[0.3em] mb-6 inline-block backdrop-blur-sm">
                Biz Kimiz?
            </span>
            <h1 class="text-4xl md:text-7xl font-black text-white tracking-tighter uppercase italic mb-6 leading-tight">
                Süpermarketlere İnat, <br> <span class="text-amber-300">Yaşasın Mahalle!</span>
            </h1>
            <p class="text-indigo-100 font-medium max-w-2xl mx-auto text-lg leading-relaxed">
                Soğuk raflar, barkodlu yüzler ve kilometrelerce uzaktan gelen ürünler yerine; sabahları hal hatır soran komşularımızı ve taptaze tezgahları dijitale taşıyoruz.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mb-20 items-center">
        <div class="order-2 md:order-1 relative">
            <div class="absolute inset-0 bg-amber-100 rounded-[3rem] transform -rotate-3 scale-105 -z-10"></div>
            <div class="bg-white p-10 md:p-12 rounded-[3rem] border border-gray-100 shadow-sm relative z-10">
                <div class="text-4xl mb-6">🤝</div>
                <h3 class="font-black text-3xl text-gray-800 tracking-tighter uppercase italic mb-4">Hikayemiz</h3>
                <p class="text-gray-600 leading-relaxed font-medium mb-6">
                    Her şey, "Nerede o eski mahalle kültürü?" sorusuyla başladı. Eskiden bakkalımız ekmeğin en sıcak olanını bizim için ayırır, manavımız en taze domatesi seçer, kasabımız eti tam istediğimiz gibi hazırlardı. 
                </p>
                <p class="text-gray-600 leading-relaxed font-medium">
                    Zamanla büyük market zincirleri bu samimiyeti unutturdu. Biz de dedik ki; teknolojiyi neden komşuluğu öldürmek için değil de, onu <b>yeniden canlandırmak</b> için kullanmıyoruz? İşte <span class="text-indigo-600 font-black italic">esnafım.</span> böyle doğdu.
                </p>
            </div>
        </div>
        
        <div class="order-1 md:order-2 space-y-6">
            <h2 class="text-4xl md:text-5xl font-black text-gray-900 tracking-tighter leading-tight">
                Tezgahı <span class="handwritten text-indigo-600 text-6xl">Senin Ekranına</span> Getirdik.
            </h2>
            <p class="text-gray-500 font-medium text-lg">
                Amacımız sadece bir e-ticaret sitesi kurmak değil, mahalle ekonomisini canlandırmak. Komşun kazansın, senin sofrana en tazesi gelsin.
            </p>
            <ul class="space-y-4 pt-4">
                <li class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-green-50 text-green-600 flex items-center justify-center text-xl shrink-0"><i class="fa-solid fa-leaf"></i></div>
                    <div>
                        <h4 class="font-black text-gray-800 text-sm uppercase tracking-wide">Günlük ve Taze</h4>
                        <p class="text-xs text-gray-500 font-medium">Depolarda aylarca beklemiş değil, o sabah tezgahtaki ürünler.</p>
                    </div>
                </li>
                <li class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0"><i class="fa-solid fa-hand-holding-heart"></i></div>
                    <div>
                        <h4 class="font-black text-gray-800 text-sm uppercase tracking-wide">Adil Kazanç</h4>
                        <p class="text-xs text-gray-500 font-medium">Aracıları aradan çıkararak mahalle esnafının ayakta kalmasını sağlıyoruz.</p>
                    </div>
                </li>
                <li class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-xl shrink-0"><i class="fa-solid fa-comments"></i></div>
                    <div>
                        <h4 class="font-black text-gray-800 text-sm uppercase tracking-wide">Dijital Komşuluk</h4>
                        <p class="text-xs text-gray-500 font-medium">Meydan üzerinden sipariş verebilir, ayırttırabilir ve komşularınla sohbet edebilirsin.</p>
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-20">
        <div class="bg-gray-50 p-8 rounded-[2rem] text-center border-2 border-transparent hover:border-indigo-100 transition-colors">
            <div class="text-4xl text-indigo-500 mb-2 font-black">100%</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Yerel Esnaf</div>
        </div>
        <div class="bg-gray-50 p-8 rounded-[2rem] text-center border-2 border-transparent hover:border-indigo-100 transition-colors">
            <div class="text-4xl text-amber-500 mb-2 font-black">0</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Soğuk Hava Deposu</div>
        </div>
        <div class="bg-gray-50 p-8 rounded-[2rem] text-center border-2 border-transparent hover:border-indigo-100 transition-colors">
            <div class="text-4xl text-green-500 mb-2 font-black">Sıfır</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">İsraf (Akşam Pazarı)</div>
        </div>
        <div class="bg-gray-50 p-8 rounded-[2rem] text-center border-2 border-transparent hover:border-indigo-100 transition-colors">
            <div class="text-4xl text-pink-500 mb-2 font-black">∞</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Komşuluk Bağı</div>
        </div>
    </div>

    <div class="bg-gray-900 rounded-[3rem] p-12 md:p-16 text-center shadow-2xl relative overflow-hidden">
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[url('favicon.png')] bg-center bg-no-repeat opacity-5 blur-sm scale-150"></div>
        <div class="relative z-10">
            <h2 class="text-3xl md:text-5xl font-black text-white tracking-tighter uppercase italic mb-6">
                Sen de <span class="text-indigo-400">Mahalleye</span> Katıl!
            </h2>
            <p class="text-gray-400 font-medium max-w-xl mx-auto mb-10 text-lg">
                İster tezgahını dijitale taşımak isteyen bir esnaf ol, ister taze ürün arayan bir komşu. Kapımız herkese açık.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="kayit_secim.php" class="w-full sm:w-auto bg-indigo-600 text-white px-10 py-5 rounded-[2rem] font-black uppercase tracking-widest text-xs hover:bg-indigo-500 transition-colors shadow-xl">
                    Hemen Kayıt Ol
                </a>
                <a href="index.php" class="w-full sm:w-auto bg-white/10 text-white px-10 py-5 rounded-[2rem] font-black uppercase tracking-widest text-xs hover:bg-white/20 transition-colors border border-white/20 backdrop-blur-sm">
                    Vitrini İncele
                </a>
            </div>
        </div>
    </div>

</main>

<?php include 'footer.php'; ?>