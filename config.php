<?php
// Gantikan dengan maklumat anda sendiri
$servername = "localhost"; // Jika guna XAMPP/WAMP
$username = "root";        // Nama pengguna default XAMPP/WAMP
$password = "";            // Kata laluan default XAMPP/WAMP (biasanya kosong)
$dbname = "smart_hr";      // <--- PEMBETULAN NAMA DATABASE DI SINI

// Cipta Sambungan
$conn = new mysqli($servername, $username, $password, $dbname);

// Semak Sambungan
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error); // Baris 9
}
?>