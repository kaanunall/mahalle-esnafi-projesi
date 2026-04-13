<?php
require_once 'baglan.php';

try {
    $q = $db->query("DESCRIBE urun_yorumlar");
    print_r($q->fetchAll(PDO::FETCH_COLUMN));
} catch (PDOException $e) {
    echo "NO_TABLE";
}
