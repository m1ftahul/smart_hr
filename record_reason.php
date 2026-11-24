<?php
// record_reason.php (Untuk merekod sebab kelewatan/keluar awal)

header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

// =================================================================
// KONFIGURASI DAN SAMBUNGAN DATABASE
// =================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_hr"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'DB Connection failed']);
    exit;
}

// =================================================================
// TERIMA DATA DARI JAVASCRIPT
// =================================================================
$employeeId = isset($_POST['employee_id']) ? $conn->real_escape_string($_POST['employee_id']) : null;
$reason = isset($_POST['reason']) ? $conn->real_escape_string($_POST['reason']) : null;
$type = isset($_POST['type']) ? $_POST['type'] : null; // 'late' atau 'early_out'

if (!$employeeId || !$reason || !$type) {
    echo json_encode(['status' => 'error', 'message' => 'Data reason tidak lengkap.']);
    $conn->close();
    exit;
}

// Tentukan lajur yang perlu dikemaskini
$reasonColumn = ($type === 'late') ? 'late_reason' : 'early_out_reason';
$current_date = date('Y-m-d');

// Kemaskini rekod kehadiran yang paling baru pada hari ini (yang belum diisi reason)
$stmt = $conn->prepare("UPDATE attendance 
                        SET $reasonColumn = ? 
                        WHERE employee_id = ? 
                        AND DATE(check_in_time) = ? 
                        AND $reasonColumn IS NULL 
                        ORDER BY id DESC 
                        LIMIT 1");

$stmt->bind_param("sss", $reason, $employeeId, $current_date);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => "{$type} reason berjaya direkod."]);
} else {
    echo json_encode(['status' => 'error', 'message' => "Gagal merekod {$type} reason: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>