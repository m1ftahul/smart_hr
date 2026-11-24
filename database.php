<?php
$servername = "localhost";
$username = "root"; // Gantikan dengan username database anda jika berbeza
$password = "";     // Gantikan dengan password database anda jika ada
$dbname = "smart_hr";

// Cipta sambungan
$conn = new mysqli($servername, $username, $password, $dbname);

// Semak sambungan
if ($conn->connect_error) {
    die("Sambungan Gagal: " . $conn->connect_error);
}
?>
