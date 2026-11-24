<?php
// db_settings.php

// Tetapan Pangkalan Data
$db_server = "localhost";
$db_user = "root";

// Jika anda TIDAK menetapkan kata laluan, biarkan rentetan ini KOSONG.
$db_password = ""; 

$db_name = "smart_hr";

// Cipta sambungan
$conn = new mysqli($db_server, $db_user, $db_password, $db_name);

// Semak sambungan
if ($conn->connect_error) {
    die("Sambungan Gagal: " . $conn->connect_error);
}
// Sambungan berjaya, teruskan.
?>