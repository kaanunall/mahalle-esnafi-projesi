<?php
require_once 'baglan.php';

try {
    $db->beginTransaction();

    // Sileceğimiz mock dükkan ID'leri
    $mock_ids = [101, 102, 103, 999999998, 999999999, 135779319];
    $mock_in = implode(',', $mock_ids);

    // Ürünleri sil (bu dükkanlara ait olanlar ve diğer dummy ler)
    $db->exec("DELETE FROM urunler WHERE dukkan_id IN ($mock_in)");
    
    // Yorumları sil (sadece bu dükkanlar)
    $db->exec("DELETE FROM dukkan_yorumlar WHERE dukkan_id IN ($mock_in)");

    // Esnaf tablolarından sil
    $db->exec("DELETE FROM esnaf_giris WHERE dukkan_id IN ($mock_in)");
    $db->exec("DELETE FROM esnaflar WHERE dukkan_id IN ($mock_in)");

    // Kalan gerçek esnaflar için sahte satış ve puan sayılarını SIFIRLA
    // Sistem organik yorumlarla tekrar yükseltecek
    $db->exec("UPDATE esnaflar SET toplam_satis = 0, ortalama_puan = 0, toplam_yorum = 0");

    $db->commit();
    echo "Fake data wiped successfully.\n";

} catch (PDOException $e) {
    if($db->inTransaction()) {
        $db->rollBack();
    }
    echo "Error: " . $e->getMessage();
}
