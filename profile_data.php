<?php
session_start();
include 'db_connect.php';

// Cek samada sesi log masuk Employee ID wujud
if (!isset($_SESSION['employee_id_session'])) {
    // Keluarkan mesej ralat JSON jika pengguna tidak log masuk
    echo json_encode(['error' => 'not_logged_in']);
    exit();
}

// ✅ PEMBETULAN KRITIKAL: Guna employee_id sebagai kunci carian
$employee_id = $_SESSION['employee_id_session'];

// Query untuk mengambil nama, jawatan (designation) dari users
// Kita JOIN users dan auth_credentials menggunakan EMEL
$query = "
    SELECT 
        u.first_name, 
        u.last_name, 
        u.designation, 
        u.profile_picture /* Tambah profile_picture */
    FROM users u
    JOIN auth_credentials ac ON u.email = ac.email
    WHERE ac.employee_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $employee_id); // Guna 's' (String)
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

if (!$user_data) {
     // Keluarkan ralat jika data tidak ditemui
    echo json_encode(['error' => 'user_data_not_found']);
    exit();
}

// Tutup sambungan
$conn->close();
// Jika tiada gambar dalam DB, guna avatar lalai
if (empty($user_data['profile_picture'])) {
    $user_data['profile_picture'] = 'avatar.jpg';
}

// ✅ JSON OUTPUT: Data yang dipaparkan di dashboard
echo json_encode($user_data);

// Nota: Anda perlu pastikan kod HTML dashboard (page_5.php) 
// kini menggunakan AJAX untuk memanggil skrip profile_data.php ini.
?>