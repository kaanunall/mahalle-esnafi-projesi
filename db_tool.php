<?php
require_once 'baglan.php';

echo "kullanici_giris_columns:\n";
$q = $db->query("DESCRIBE kullanici_giris");
print_r($q->fetchAll(PDO::FETCH_ASSOC));

echo "\nesnaflar_columns:\n";
$q = $db->query("DESCRIBE esnaflar");
print_r($q->fetchAll(PDO::FETCH_ASSOC));

echo "\nfake_users:\n";
$q = $db->query("SELECT user_id, ad_soyad FROM kullanici_giris");
print_r($q->fetchAll(PDO::FETCH_ASSOC));

echo "\nfake_shops:\n";
$q = $db->query("SELECT dukkan_id, dukkan_adi FROM esnaflar");
print_r($q->fetchAll(PDO::FETCH_ASSOC));

echo "\nfake_products:\n";
$q = $db->query("SELECT urun_id, urun_adi, dukkan_id FROM urunler");
print_r($q->fetchAll(PDO::FETCH_ASSOC));
