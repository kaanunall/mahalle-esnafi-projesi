<?php
ob_start();

require_once 'baglan.php';

// Güvenlik: Giriş yapılmamışsa ana sayfaya at
$user_id = $_SESSION['user_id'] ?? null;
$esnaf_id = $_SESSION['esnaf_id'] ?? null;
if (!$user_id && !$esnaf_id) {
    header("Location: giris.php");
    exit;
}

// --- ETİKET ÖNERİLERİ VE YÖNLENDİRME İÇİN VERİ ÇEKİMİ ---
// Esnaf ve Ürün isimlerindeki boşlukları kaldırıp @ etiketi formatına getiriyoruz.
// Aynı zamanda tıklanınca gitmesi gereken hedef ID'leri de alıyoruz.
$tagSorgu = $db->query("
    SELECT REPLACE(dukkan_adi, ' ', '') as tag, dukkan_adi as gorunen, 'Esnaf' as tip, dukkan_id as hedef_id FROM esnaflar
    UNION 
    SELECT REPLACE(urun_adi, ' ', '') as tag, urun_adi as gorunen, 'Ürün' as tip, urun_id as hedef_id FROM urunler
");
$meydanEtiketleri = $tagSorgu->fetchAll(PDO::FETCH_ASSOC);

// Etiketleri (tag) doğrudan URL'ye çevirmek için pratik bir dizi (array) oluşturuyoruz
$tag_urls = [];
foreach($meydanEtiketleri as $etiket) {
    if ($etiket['tip'] == 'Esnaf') {
        $tag_urls[$etiket['tag']] = "dukkan.php?dukkan_id=" . $etiket['hedef_id'];
    } else {
        $tag_urls[$etiket['tag']] = "urun.php?urun_id=" . $etiket['hedef_id'];
    }
}

// --- FONKSİYONLAR ---

// İsim Sansürleme Fonksiyonu (Kaan Ünal -> K*** Ü***)
function isimSansurle($isim) {
    if (empty($isim)) return 'Gizli Komşu';
    $parcalar = explode(' ', trim($isim));
    $yeni_isim = [];
    foreach ($parcalar as $p) {
        if (mb_strlen($p, 'UTF-8') > 1) {
            $yeni_isim[] = mb_substr($p, 0, 1, 'UTF-8') . str_repeat('*', mb_strlen($p, 'UTF-8') - 1);
        } else {
            $yeni_isim[] = $p;
        }
    }
    return implode(' ', $yeni_isim);
}

// @ Etiketlerini Işınlayıcı Linke Çevirme Fonksiyonu
function etiketleriCevir($metin, $tag_urls) {
    $metin = htmlspecialchars($metin);
    // @ işareti ile başlayan kelimeleri bulur, dükkan/ürün listesinde varsa oraya ışınlar
    $metin = preg_replace_callback('/(^|\s)@([\p{L}0-9_]+)/u', function($matches) use ($tag_urls) {
        $tag = $matches[2];
        // Eğer veritabanında bu etiket varsa direkt linkini ver, yoksa meydan aramasına at
        $url = $tag_urls[$tag] ?? "meydan.php?q=@$tag";
        return $matches[1] . '<a href="' . $url . '" class="text-indigo-600 font-black hover:bg-indigo-50 px-1 rounded transition-colors duration-300">@' . $tag . '</a>';
    }, $metin);
    return nl2br($metin);
}

// --- GÖNDERİ VE YANIT KAYDETME ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- CSRF GÜVENLİK KONTROLÜ (GELİŞTİRİLDİ VE ZIRHLANDI) ---
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik ihlali (CSRF) tespit edildi! Dışarıdan yetkisiz işlem engellendi.");
    }
    // -------------------------------------

    if (isset($_POST['meydan_gonder'])) {
        $metin = trim($_POST['metin'] ?? '');
        $yanit_id = !empty($_POST['yanit_id']) ? (int)$_POST['yanit_id'] : null;

        if (!empty($metin)) {
            $ekle = $db->prepare("INSERT INTO mahalle_meydani (user_id, esnaf_id, metin, yanit_id) VALUES (?, ?, ?, ?)");
            $ekle->execute([$user_id, $esnaf_id, $metin, $yanit_id]);
        }
        header("Location: meydan.php" . ($yanit_id ? "#gonderi-$yanit_id" : ""));
        exit;
    }
}

// --- VERİLERİ ÇEKME ---
$arama = $_GET['q'] ?? '';

// Sadece ana gönderileri (yanit_id IS NULL) çekiyoruz
$sql = "SELECT m.*, 
               k.ad_soyad as musteri_adi, 
               e.dukkan_adi, e.dukkan_logo, e.esnaf_tipi
        FROM mahalle_meydani m
        LEFT JOIN kullanici_giris k ON m.user_id = k.user_id
        LEFT JOIN esnaf_giris eg ON m.esnaf_id = eg.esnaf_id
        LEFT JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id
        WHERE m.yanit_id IS NULL ";

$parametreler = [];
if (!empty($arama)) {
    $sql .= " AND m.metin LIKE ? ";
    $parametreler[] = '%' . $arama . '%';
}
$sql .= " ORDER BY m.tarih DESC";

$sorgu = $db->prepare($sql);
$sorgu->execute($parametreler);
$gonderiler = $sorgu->fetchAll(PDO::FETCH_ASSOC);

// Yanıtları getiren yardımcı sorgu hazırlığı
$yanitSorgu = $db->prepare("SELECT m.*, 
                                   k.ad_soyad as musteri_adi, 
                                   e.dukkan_adi, e.dukkan_logo, e.esnaf_tipi
                            FROM mahalle_meydani m
                            LEFT JOIN kullanici_giris k ON m.user_id = k.user_id
                            LEFT JOIN esnaf_giris eg ON m.esnaf_id = eg.esnaf_id
                            LEFT JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id
                            WHERE m.yanit_id = ? 
                            ORDER BY m.tarih ASC");

include 'header.php';
?>

<main class="max-w-4xl mx-auto px-4 md:px-6 py-12 min-h-screen">
    
    <div class="bg-indigo-600 rounded-[3rem] p-10 md:p-14 mb-10 shadow-xl relative overflow-hidden text-center md:text-left">
        <div class="absolute top-0 right-0 opacity-10 transform translate-x-10 -translate-y-10 pointer-events-none">
            <span class="text-[15rem]">🗣️</span>
        </div>
        <div class="relative z-10">
            <span class="bg-white/20 text-indigo-50 px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest mb-4 inline-block backdrop-blur-sm">Dijital Komşuluk Ağı</span>
            <h1 class="text-4xl md:text-6xl font-black text-white tracking-tighter uppercase italic mb-4">Mahalle Meydanı</h1>
            <p class="text-indigo-100 font-medium max-w-xl text-sm md:text-lg leading-relaxed">
                Şikayetlerini duyur, ürünleri öv, dükkanları etiketle! Kelimenin başına <b>@</b> koyarak etiketleme yapabilirsin. 
            </p>
        </div>
    </div>

    <div class="mb-10">
        <form method="GET" action="meydan.php" class="relative max-w-2xl mx-auto md:mx-0">
            <i class="fa-solid fa-magnifying-glass absolute left-6 top-1/2 -translate-y-1/2 text-indigo-400"></i>
            <input type="text" name="q" value="<?php echo htmlspecialchars($arama); ?>" placeholder="Meydanda Ara... (Örn: @KasapAhmet veya @TazeEkmek)" class="w-full pl-14 pr-6 py-5 bg-white border border-gray-200 rounded-full outline-none focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-bold text-gray-800 text-sm shadow-sm">
            <?php if(!empty($arama)): ?>
                <a href="meydan.php" class="absolute right-4 top-1/2 -translate-y-1/2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-full w-8 h-8 flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="bg-white border border-gray-100 rounded-[2.5rem] p-6 shadow-sm mb-12 relative z-20 focus-within:ring-4 focus-within:ring-indigo-50 transition-all">
        <form action="meydan.php" method="POST" class="flex flex-col gap-4 relative">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            
            <div class="relative">
                <textarea name="metin" rows="3" required placeholder="<?php echo $esnaf_id ? 'Müşterilerinize yeni bir ürün çıktığını duyurun...' : 'Mahallede ne var ne yok? Bir ürün veya dükkan etiketlemek için @ işareti kullan...'; ?>" class="w-full bg-transparent resize-none outline-none text-gray-800 font-medium placeholder-gray-400 text-lg px-2"></textarea>
                <div class="mention-box hidden absolute top-full left-2 mt-1 z-[100] bg-white border border-gray-100 rounded-2xl shadow-2xl w-full md:w-72 max-h-60 overflow-y-auto divide-y divide-gray-50"></div>
            </div>
            <div class="flex justify-between items-center border-t border-gray-50 pt-4">
                <?php if(!$esnaf_id): ?>
                    <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest"><i class="fa-solid fa-at"></i> Etiket Kullanabilirsin</span>
                <?php else: ?>
                    <span></span> <?php endif; ?>
                <button type="submit" name="meydan_gonder" class="bg-indigo-600 text-white px-8 py-3 rounded-full font-black text-xs uppercase tracking-widest hover:bg-gray-900 transition-colors shadow-lg hover:-translate-y-0.5 transform">
                    Meydana Duyur
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-8">
        <?php if (!empty($arama)): ?>
            <h3 class="font-black text-gray-400 uppercase tracking-widest text-xs mb-4">"<span class="text-indigo-600"><?php echo htmlspecialchars($arama); ?></span>" İÇİN SONUÇLAR</h3>
        <?php endif; ?>

        <?php if (count($gonderiler) > 0): ?>
            <?php foreach ($gonderiler as $post): 
                // Yazar belirleme mantığı
                $is_esnaf_post = !empty($post['esnaf_id']);
                $yazar_adi = $is_esnaf_post ? $post['dukkan_adi'] : isimSansurle($post['musteri_adi']);
                $yazar_logo = $is_esnaf_post && !empty($post['dukkan_logo']) && file_exists('img/dukkanlar/'.$post['dukkan_logo']) ? 'img/dukkanlar/'.$post['dukkan_logo'] : null;
                $tarih = date('d.m.Y H:i', strtotime($post['tarih']));
            ?>
                
            <div id="gonderi-<?php echo $post['id']; ?>" class="bg-white border border-gray-100 rounded-[2.5rem] p-6 md:p-8 shadow-sm hover:shadow-md transition-shadow">
                
                <div class="flex gap-4">
                    <div class="w-12 h-12 shrink-0 rounded-2xl bg-gray-100 flex items-center justify-center overflow-hidden border border-gray-200">
                        <?php if ($yazar_logo): ?>
                            <img src="<?php echo $yazar_logo; ?>" class="w-full h-full object-cover">
                        <?php elseif ($is_esnaf_post): ?>
                            <span class="text-xl">🏪</span>
                        <?php else: ?>
                            <span class="font-black text-gray-400 text-lg"><?php echo mb_substr($yazar_adi, 0, 1, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <h4 class="font-black text-gray-900 text-base"><?php echo htmlspecialchars($yazar_adi); ?></h4>
                            <?php if ($is_esnaf_post): ?>
                                <span class="bg-blue-100 text-blue-600 text-[9px] px-2 py-0.5 rounded-full font-black uppercase tracking-wider flex items-center gap-1"><i class="fa-solid fa-circle-check"></i> Esnaf</span>
                            <?php else: ?>
                                <span class="bg-gray-100 text-gray-500 text-[9px] px-2 py-0.5 rounded-full font-black uppercase tracking-wider">Mahalle Sakini</span>
                            <?php endif; ?>
                            <span class="text-gray-400 text-xs ml-auto font-medium"><?php echo $tarih; ?></span>
                        </div>
                        
                        <p class="text-gray-800 text-sm md:text-base leading-relaxed font-medium mt-2">
                            <?php 
                                // Sadece müşteri gönderilerinde etiketleri linke çevir (Esnafın normal düz metin olması istendiği için)
                                if ($is_esnaf_post) {
                                    echo nl2br(htmlspecialchars($post['metin']));
                                } else {
                                    echo etiketleriCevir($post['metin'], $tag_urls); 
                                }
                            ?>
                        </p>

                        <div class="mt-4 flex gap-4">
                            <button onclick="yanitKutusuAc(<?php echo $post['id']; ?>)" class="text-gray-400 hover:text-indigo-600 text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-regular fa-comment"></i> Yanıtla
                            </button>
                        </div>

                        <div id="yanit-form-<?php echo $post['id']; ?>" class="hidden mt-4 bg-gray-50 border border-gray-200 rounded-3xl p-4 transition-all">
                            <form action="meydan.php" method="POST" class="flex flex-col gap-3 relative">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                                
                                <input type="hidden" name="yanit_id" value="<?php echo $post['id']; ?>">
                                <div class="relative">
                                    <textarea name="metin" rows="2" required placeholder="<?php echo $esnaf_id ? 'Müşterinize çözüm odaklı bir yanıt yazın...' : 'Cevabınızı yazın...'; ?>" class="w-full bg-transparent resize-none outline-none text-gray-800 text-sm placeholder-gray-400"></textarea>
                                    <div class="mention-box hidden absolute top-full left-0 mt-1 z-[100] bg-white border border-gray-100 rounded-2xl shadow-2xl w-full max-h-48 overflow-y-auto divide-y divide-gray-50"></div>
                                </div>
                                <div class="flex justify-end mt-2">
                                    <button type="button" onclick="yanitKutusuKapat(<?php echo $post['id']; ?>)" class="text-gray-400 text-xs font-bold mr-4 hover:text-gray-600">İptal</button>
                                    <button type="submit" name="meydan_gonder" class="bg-indigo-600 text-white px-4 py-1.5 rounded-full font-black text-[10px] uppercase tracking-widest hover:bg-indigo-700 transition-colors">Gönder</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <?php 
                $yanitSorgu->execute([$post['id']]);
                $yanitlar = $yanitSorgu->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($yanitlar) > 0): ?>
                    <div class="mt-6 ml-6 md:ml-12 pl-6 border-l-2 border-indigo-100 space-y-6">
                        <?php foreach ($yanitlar as $yanit): 
                            $is_esnaf_yanit = !empty($yanit['esnaf_id']);
                            $yanit_yazar = $is_esnaf_yanit ? $yanit['dukkan_adi'] : isimSansurle($yanit['musteri_adi']);
                            $yanit_logo = $is_esnaf_yanit && !empty($yanit['dukkan_logo']) && file_exists('img/dukkanlar/'.$yanit['dukkan_logo']) ? 'img/dukkanlar/'.$yanit['dukkan_logo'] : null;
                        ?>
                            <div class="flex gap-4">
                                <div class="w-8 h-8 shrink-0 rounded-xl bg-indigo-50 flex items-center justify-center overflow-hidden border border-indigo-100">
                                    <?php if ($yanit_logo): ?>
                                        <img src="<?php echo $yanit_logo; ?>" class="w-full h-full object-cover">
                                    <?php elseif ($is_esnaf_yanit): ?>
                                        <span class="text-xs">🏪</span>
                                    <?php else: ?>
                                        <span class="font-black text-indigo-400 text-xs"><?php echo mb_substr($yanit_yazar, 0, 1, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 bg-gray-50 rounded-[2rem] rounded-tl-none p-4">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h4 class="font-black text-gray-900 text-sm"><?php echo htmlspecialchars($yanit_yazar); ?></h4>
                                        <?php if ($is_esnaf_yanit): ?>
                                            <span class="bg-blue-100 text-blue-600 text-[8px] px-1.5 py-0.5 rounded-full font-black uppercase flex items-center gap-1"><i class="fa-solid fa-circle-check"></i> Çözüm Merkezi</span>
                                        <?php endif; ?>
                                        <span class="text-gray-400 text-[10px] ml-auto font-medium"><?php echo date('d.m.Y H:i', strtotime($yanit['tarih'])); ?></span>
                                    </div>
                                    <p class="text-gray-700 text-sm leading-relaxed font-medium">
                                        <?php 
                                            // Yanıtta da aynı şekilde esnaf etiketleme yapamaz
                                            if ($is_esnaf_yanit) {
                                                echo nl2br(htmlspecialchars($yanit['metin']));
                                            } else {
                                                echo etiketleriCevir($yanit['metin'], $tag_urls); 
                                            }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-20 bg-white rounded-[3rem] border border-dashed border-gray-200">
                <span class="text-6xl mb-4 block opacity-30 grayscale">🍃</span>
                <h3 class="text-2xl font-black text-gray-800 tracking-tighter mb-2">Meydan Şimdilik Çok Sessiz...</h3>
                <p class="text-gray-500 font-medium">İlk duyuruyu yapan sen ol! Yukarıdan hemen bir şeyler yaz.</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<script>
// PHP'den esnaf kontrolünü alıyoruz, esnaf ise etiketleme JS kodunu iptal ediyoruz
const isEsnaf = <?php echo $esnaf_id ? 'true' : 'false'; ?>;

const etiketVerileri = <?php echo json_encode($meydanEtiketleri, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

document.querySelectorAll('textarea[name="metin"]').forEach(textarea => {
    textarea.addEventListener('input', function() {
        // Esnaf ise otomatik tamamlama hiç çalışmasın
        if (isEsnaf) return;

        const kutu = this.nextElementSibling;
        if(!kutu || !kutu.classList.contains('mention-box')) return;

        const cursorPozisyon = this.selectionStart;
        const yazilanMetin = this.value.substring(0, cursorPozisyon);
        const sonAtIsareti = yazilanMetin.lastIndexOf('@');

        if (sonAtIsareti !== -1) {
            const atSonrasiMetin = yazilanMetin.substring(sonAtIsareti + 1);
            if (!/\\s/.test(atSonrasiMetin)) {
                const aranan = atSonrasiMetin.toLowerCase();
                
                const eslesenler = etiketVerileri.filter(item => 
                    item.tag.toLowerCase().includes(aranan) || 
                    item.gorunen.toLowerCase().includes(aranan)
                ).slice(0, 5);

                if (eslesenler.length > 0) {
                    onerileriGoster(eslesenler, this, kutu, sonAtIsareti, atSonrasiMetin.length);
                    return;
                }
            }
        }
        kutu.classList.add('hidden');
    });
});

function onerileriGoster(eslesenler, textareaElementi, kutuElementi, atIndex, arananUzunlugu) {
    kutuElementi.innerHTML = '';
    
    eslesenler.forEach(eslesen => {
        const oge = document.createElement('div');
        oge.className = 'p-3 hover:bg-indigo-50 cursor-pointer flex items-center justify-between transition-colors';
        oge.innerHTML = `
            <div>
                <div class="text-sm font-black text-indigo-600">@${eslesen.tag}</div>
                <div class="text-[10px] text-gray-500 font-medium">${eslesen.gorunen}</div>
            </div>
            <span class="text-[8px] font-black uppercase bg-gray-100 px-2 py-1 rounded text-gray-400">${eslesen.tip}</span>
        `;
        
        oge.onclick = function() {
            const metinBasi = textareaElementi.value.substring(0, atIndex);
            const metinSonu = textareaElementi.value.substring(atIndex + 1 + arananUzunlugu);
            textareaElementi.value = metinBasi + '@' + eslesen.tag + ' ' + metinSonu;
            kutuElementi.classList.add('hidden');
            textareaElementi.focus();
        };
        kutuElementi.appendChild(oge);
    });
    
    kutuElementi.classList.remove('hidden');
}

// Boş bir yere tıklayınca öneri kutusunu kapat
document.addEventListener('click', function(e) {
    if (!e.target.closest('.relative')) {
        document.querySelectorAll('.mention-box').forEach(kutu => kutu.classList.add('hidden'));
    }
});

function yanitKutusuAc(id) {
    const form = document.getElementById('yanit-form-' + id);
    form.classList.remove('hidden');
    form.querySelector('textarea').focus();
}

function yanitKutusuKapat(id) {
    const form = document.getElementById('yanit-form-' + id);
    form.classList.add('hidden');
    form.querySelector('textarea').value = '';
    const mentionBox = form.querySelector('.mention-box');
    if(mentionBox) mentionBox.classList.add('hidden');
}
</script>

<?php include 'footer.php'; ?>