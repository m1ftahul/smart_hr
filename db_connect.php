<?php
// db_connect.php

// Pastikan maklumat ini betul!
$hostname = "localhost"; 
$username = "root";     
$password = "";         
$database = "smart_hr"; 

$conn = new mysqli($hostname, $username, $password, $database);

if ($conn->connect_error) {
    // Jika gagal, ia akan mati di sini, bukan mencetuskan 500 kemudian
    die("Sambungan Pangkalan Data Gagal: " . $conn->connect_error);
}

