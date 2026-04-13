<?php
require_once 'baglan.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS `urun_yorumlar` (
      `yorum_id` bigint(20) NOT NULL AUTO_INCREMENT,
      `urun_id` bigint(20) NOT NULL,
      `user_id` bigint(20) NOT NULL,
      `puan` int(11) NOT NULL DEFAULT 5,
      `yorum_metni` text DEFAULT NULL,
      `tarih` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`yorum_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    
    $db->exec($sql);
    echo "Table urun_yorumlar created successfully.\n";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
