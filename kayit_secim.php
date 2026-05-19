<?php include 'header.php'; ?>


<main class="max-w-4xl mx-auto px-6 py-20">
    <div class="text-center mb-16">
        <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase">Mahalleye Hoş Geldin!</h1>
        <p class="text-gray-500 mt-4 text-xl italic">Önce seni tanıyalım, hangi kapıdan giriyorsun?</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
        <a href="kayit_komsu.php" class="group relative">
            <div class="absolute -inset-2 bg-indigo-50 rounded-[3rem] rotate-2 group-hover:rotate-0 transition-transform border-2 border-dashed border-indigo-200"></div>
            <div class="relative bg-white p-10 rounded-[3rem] shadow-sm text-center border border-gray-100">
                <div class="text-7xl mb-6 transform group-hover:scale-110 transition-transform">🏡</div>
                <h2 class="text-2xl font-black text-gray-800 uppercase">Ben Komşuyum</h2>
                <p class="text-gray-500 mt-4 text-sm leading-relaxed">Sipariş vermek ve esnafla iletişim kurmak istiyorum.</p>
                <div class="mt-8 text-indigo-600 font-bold text-sm uppercase tracking-widest">Kayıt Ol →</div>
            </div>
        </a>

        <a href="kayit_esnaf.php" class="group relative">
            <div class="absolute -inset-2 bg-amber-50 rounded-[3rem] -rotate-2 group-hover:rotate-0 transition-transform border-2 border-dashed border-amber-200"></div>
            <div class="relative bg-white p-10 rounded-[3rem] shadow-sm text-center border border-gray-100">
                <div class="text-7xl mb-6 transform group-hover:scale-110 transition-transform">🏪</div>
                <h2 class="text-2xl font-black text-gray-800 uppercase">Ben Esnafım</h2>
                <p class="text-gray-500 mt-4 text-sm leading-relaxed">Dükkanımı dijitale taşıyıp satış yapmak istiyorum.</p>
                <div class="mt-8 text-amber-600 font-bold text-sm uppercase tracking-widest">Dükkan Aç →</div>
            </div>
        </a>
    </div>
</main>

<?php include 'footer.php'; ?>