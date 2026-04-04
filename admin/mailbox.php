<?php 
include 'header.php'; 
include '../ayarlar.php'; // MAIL_USER, MAIL_PASS burada tanımlı

// IMAP Bağlantı Yolu
$mailbox_path = "{imap.gmail.com:993/imap/ssl}INBOX";
if(isset($_GET['box']) && $_GET['box'] == 'sent') {
    $mailbox_path = "{imap.gmail.com:993/imap/ssl}[Gmail]/Sent Mail";
}

// Gmail'e Bağlan (Sabitleri kullanıyoruz)
$mbox = imap_open($mailbox_path, MAIL_USER, MAIL_PASS) or die('Bağlantı Hatası: ' . imap_last_error());

// Mailleri Çek
$mailler = imap_search($mbox, 'ALL');
if($mailler) {
    rsort($mailler);
    $limitli_mailler = array_slice($mailler, 0, 15); // Son 15 mail
}
?>

<div class="flex flex-col lg:flex-row gap-8 p-4">
    <div class="w-full lg:w-64 space-y-4">
        <button onclick="openMailModal()" class="w-full py-4 bg-indigo-600 text-white rounded-3xl font-bold uppercase tracking-widest hover:bg-indigo-700 shadow-lg transition-all">
            <i class="fa-solid fa-pen-nib mr-2"></i> YENİ MAİL
        </button>

        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
            <ul class="space-y-2 font-bold text-gray-500">
                <a href="mailbox.php?box=inbox" class="block">
                    <li class="p-3 rounded-xl transition-all flex items-center gap-3 <?= !isset($_GET['box']) || $_GET['box'] == 'inbox' ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-gray-50' ?>">
                        <i class="fa-solid fa-inbox"></i> Gelen Kutusu
                    </li>
                </a>
                <a href="mailbox.php?box=sent" class="block">
                    <li class="p-3 rounded-xl transition-all flex items-center gap-3 <?= @$_GET['box'] == 'sent' ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-gray-50' ?>">
                        <i class="fa-solid fa-paper-plane"></i> Gönderilenler
                    </li>
                </a>
            </ul>
        </div>
    </div>

    <div class="flex-1 bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-8 border-b border-gray-50 flex justify-between items-center">
            <h2 class="text-2xl font-black italic uppercase text-gray-800">
                <?= @$_GET['box'] == 'sent' ? 'Gönderilenler' : 'Gelen Kutusu' ?>
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-[10px] font-black uppercase tracking-widest text-gray-400">
                    <tr>
                        <th class="px-8 py-4">Kimden/Kime</th>
                        <th class="px-8 py-4">Konu</th>
                        <th class="px-8 py-4">Tarih</th>
                        <th class="px-8 py-4 text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-sm">
                    <?php 
                    if($mailler) {
                        foreach($limitli_mailler as $mail_id) {
                            $header = imap_headerinfo($mbox, $mail_id);
                            $konu = isset($header->subject) ? imap_utf8($header->subject) : '(Konu Yok)';
                            $kimden = isset($header->fromaddress) ? $header->fromaddress : (isset($header->toaddress) ? $header->toaddress : 'Bilinmiyor');
                            $tarih = date("d.m.Y H:i", $header->udate);
                    ?>
                    <tr onclick="readMail(<?= $mail_id ?>, '<?= @$_GET['box'] ?>')" class="hover:bg-indigo-50/50 transition-all cursor-pointer">
                        <td class="px-8 py-6 font-bold text-gray-700"><?= htmlspecialchars($kimden) ?></td>
                        <td class="px-8 py-6 text-gray-600"><?= $konu ?></td>
                        <td class="px-8 py-6 text-xs text-gray-400"><?= $tarih ?></td>
                        <td class="px-8 py-6 text-right">
                            <a href="islem.php?mail_sil=<?= $mail_id ?>&box=<?= @$_GET['box'] ?>" onclick="event.stopPropagation(); return confirm('Silmek istediğine emin misin?');" class="text-gray-300 hover:text-red-600">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo '<tr><td colspan="4" class="p-20 text-center font-bold text-gray-400">Gösterilecek mail bulunamadı.</td></tr>';
                    }
                    imap_close($mbox);
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="readModal" class="hidden fixed inset-0 bg-slate-900/70 backdrop-blur-md z-[9999] flex items-center justify-center p-4">
    <div class="bg-white rounded-[3rem] max-w-3xl w-full shadow-2xl relative overflow-hidden">
        <div class="p-8 bg-gray-50 border-b flex justify-between items-center">
            <h3 id="m_sub" class="font-black uppercase italic text-gray-800"></h3>
            <button onclick="closeReadModal()" class="text-gray-400 hover:text-red-500 text-2xl"><i class="fa-solid fa-circle-xmark"></i></button>
        </div>
        <div id="m_body" class="p-10 max-h-[60vh] overflow-y-auto text-gray-700 leading-relaxed"></div>
    </div>
</div>

<div id="mailModal" class="hidden fixed inset-0 bg-slate-900/70 backdrop-blur-md z-[9999] flex items-center justify-center p-4">
    <div class="bg-white rounded-[3rem] max-w-2xl w-full shadow-2xl overflow-hidden">
        <form action="islem.php" method="POST" enctype="multipart/form-data">
            <div class="p-8 bg-indigo-600 text-white flex justify-between items-center">
                <h3 class="font-black uppercase">Yeni Mesaj Oluştur</h3>
                <button type="button" onclick="closeMailModal()" class="text-white/50 hover:text-white text-2xl"><i class="fa-solid fa-circle-xmark"></i></button>
            </div>
            <div class="p-8 space-y-4">
                <input type="email" name="mail_alici" placeholder="Alıcı Adresi" required class="w-full p-4 bg-gray-50 rounded-2xl border-none font-bold">
                <input type="text" name="mail_konu" placeholder="Konu" required class="w-full p-4 bg-gray-50 rounded-2xl border-none font-bold">
                <textarea name="mail_mesaj" rows="5" placeholder="Mesajınız..." class="w-full p-4 bg-gray-50 rounded-2xl border-none font-bold"></textarea>
                <input type="file" name="mail_dosya">
            </div>
            <div class="p-8 pt-0">
                <button type="submit" name="mail_gonder" class="w-full py-4 bg-indigo-600 text-white rounded-2xl font-black uppercase shadow-lg">GÖNDER</button>
            </div>
        </form>
    </div>
</div>

<script>
function openMailModal() { document.getElementById('mailModal').classList.replace('hidden', 'flex'); }
function closeMailModal() { document.getElementById('mailModal').classList.replace('flex', 'hidden'); }
function closeReadModal() { document.getElementById('readModal').classList.replace('flex', 'hidden'); }

function readMail(id, box) {
    document.getElementById('readModal').classList.replace('hidden', 'flex');
    document.getElementById('m_body').innerHTML = "Yükleniyor...";
    fetch('islem.php?mail_oku=' + id + '&box=' + box)
        .then(res => res.json())
        .then(data => {
            document.getElementById('m_sub').innerText = data.subject;
            document.getElementById('m_body').innerHTML = data.body;
        });
}
</script>

<?php include 'footer.php'; ?>