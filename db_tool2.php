<?php
require_once 'baglan.php';

$q = $db->query("DESCRIBE kullanici_giris");
print_r($q->fetchAll(PDO::FETCH_COLUMN));
