<?php
// record_attendance.php (Versi Penuh dengan Pembetulan Zon Masa Malaysia)

// =================================================================
// 🌟 PEMBETULAN KRITIKAL: Set zon masa kepada Malaysia (GMT+8) 🌟
// Ini memastikan masa yang direkodkan adalah 24 jam Malaysia yang tepat.
date_default_timezone_set('Asia/Kuala_Lumpur');
// =================================================================


// Tetapkan respons header sebagai JSON
header('Content-Type: application/json');

// KRITIKAL: Sekat ralat Notice/Warning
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
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal sambung ke pangkalan data: ' . $conn->connect_error]);
    exit;
}

// =================================================================
// TERIMA DATA DARI JAVASCRIPT (TERMASUK LOKASI)
// =================================================================
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['employee_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Employee ID tidak diterima (Data POST hilang).']);
    $conn->close();
    exit;
}

$employeeId = $conn->real_escape_string($_POST['employee_id']);
// Data lokasi diterima dari JS
$latitude = isset($_POST['latitude']) ? $conn->real_escape_string($_POST['latitude']) : NULL;
$longitude = isset($_POST['longitude']) ? $conn->real_escape_string($_POST['longitude']) : NULL;

// Masa dan Tarikh SEKARANG (AKAN TEPAT SELEPAS ZON MASA DISET)
$current_datetime = date('Y-m-d H:i:s');
$current_date = date('Y-m-d');
$current_time = date('H:i:s');

// =================================================================
// LOGIK SHIFT DAN LATE
// =================================================================

// SHIFT: Logik ini perlu dikembangkan untuk mendapatkan shift sebenar pekerja, 
// tetapi untuk tujuan pengujian, kita tetapkan 1 sebagai default.
$employeeShift = 1; // Default Shift
$shiftStart = ($employeeShift == 1) ? '08:00:00' : '09:00:00'; // 8:00 AM atau 9:00 AM
$shiftEnd = ($employeeShift == 1) ? '17:00:00' : '18:00:00'; // 5:00 PM atau 6:00 PM

// Status Awal
$isLate = false;
$isEarlyOut = false;


// Dapatkan NAMA PEKERJA (Logik yang dikekalkan)
$employeeName = "Pekerja ID: " . $employeeId; 
$stmt_name = $conn->prepare("SELECT u.first_name, u.last_name 
                            FROM users u 
                            JOIN auth_credentials ac ON u.email = ac.email 
                            WHERE ac.employee_id = ?");
$stmt_name->bind_param("s", $employeeId);
$stmt_name->execute();
$result_name = $stmt_name->get_result();
if ($result_name->num_rows > 0) {
    $user_row = $result_name->fetch_assoc();
    $employeeName = $user_row['first_name'] . " " . $user_row['last_name'];
}
$stmt_name->close(); 


// =================================================================
// LOGIK CHECK-IN vs CHECK-OUT
// =================================================================

// KRITIKAL FIX: Tetapkan had masa (10 saat) untuk mengelakkan Check-OUT segera (0 jam)
$past_time_limit = date('Y-m-d H:i:s', time() - 10); 

// Semak rekod CHECK-IN pada hari ini yang belum CHECK-OUT dan telah melebihi had masa (10 saat)
$stmt_check = $conn->prepare("SELECT id, check_in_time, employee_name 
                            FROM attendance 
                            WHERE employee_id = ? 
                            AND DATE(check_in_time) = ? 
                            AND check_out_time IS NULL
                            AND check_in_time < ? 
                            ORDER BY id DESC LIMIT 1");
$stmt_check->bind_param("sss", $employeeId, $current_date, $past_time_limit); 
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    // KES 1: CHECK-OUT (UPDATE REKOD SEDIA ADA)
    
    $row = $result_check->fetch_assoc();
    $attendance_id = $row['id'];
    $check_in_time_db = $row['check_in_time'];
    $employeeName = $row['employee_name']; 

    // A. Kira DURATION
    $in_timestamp = strtotime($check_in_time_db);
    $out_timestamp = strtotime($current_datetime);
    $duration_seconds = $out_timestamp - $in_timestamp;
    $duration_hours = round($duration_seconds / 3600, 2); 
    
    // B. Semak Early Out: Jika Check-OUT sebelum waktu tamat shift
    if ($current_time < $shiftEnd) {
        $isEarlyOut = true;
    }
    
    // C. UPDATE: Tetapkan check_out_time, duration, lokasi OUT, dan early_out status
    // *** LAJUR LOKASI OUT DIGUNAKAN DI SINI ***
    $update_stmt = $conn->prepare("UPDATE attendance 
                                     SET check_out_time = ?, 
                                         duration = ?, 
                                         latitude_out = ?, 
                                         longitude_out = ?, 
                                         early_out = ? 
                                     WHERE id = ?");
    
    // Pastikan 'latitude_out' dan 'longitude_out' wujud
    $update_stmt->bind_param("sddsii", $current_datetime, $duration_hours, $latitude, $longitude, $isEarlyOut, $attendance_id);
    
    if ($update_stmt->execute()) {
        $response = [
            'status' => 'success', 
            'action' => 'CHECK_OUT',
            'message' => "CHECK-OUT untuk $employeeName berjaya direkod ({$duration_hours} jam).",
            'early_out' => $isEarlyOut // Hantar status kembali ke JS
        ];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal mengemaskini rekod CHECK-OUT: ' . $update_stmt->error];
    }
    
    $update_stmt->close();
    
} else {
    // KES 2: CHECK-IN (INSERT REKOD BARU)
    
    // Semak Rekod IN yang terlalu baru (untuk menghalang Check-OUT cepat)
    $stmt_check_recent = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND DATE(check_in_time) = ? AND check_out_time IS NULL ORDER BY id DESC LIMIT 1");
    $stmt_check_recent->bind_param("ss", $employeeId, $current_date);
    $stmt_check_recent->execute();
    $result_check_recent = $stmt_check_recent->get_result();

    if ($result_check_recent->num_rows > 0) {
        // Rekod IN ditemui tetapi GAGAL Check-OUT kerana terlalu cepat
        $response = ['status' => 'error', 'message' => "Ralat: Gagal CHECK-OUT. Rekod CHECK-IN sedia ada masih terlalu baru. Sila tunggu 10 saat dan cuba lagi."];
    } else {
        // A. Semak Late: Jika Check-IN selepas waktu mula shift
        if ($current_time > $shiftStart) {
            $isLate = true;
        }

        // B. INSERT: Termasuk latitude, longitude, shift, dan late status
        // *** LAJUR LOKASI IN DIGUNAKAN DI SINI ***
        $insert_stmt = $conn->prepare("INSERT INTO attendance 
                                         (employee_id, employee_name, check_in_time, latitude, longitude, shift, late) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $insert_stmt->bind_param("sssdssi", $employeeId, $employeeName, $current_datetime, $latitude, $longitude, $employeeShift, $isLate);
        
        if ($insert_stmt->execute()) {
            $response = [
                'status' => 'success', 
                'action' => 'CHECK_IN',
                'message' => "CHECK-IN untuk $employeeName berjaya direkod pada $current_datetime.",
                'late' => $isLate // Hantar status kembali ke JS
            ];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal merekod rekod CHECK-IN: ' . $insert_stmt->error];
        }
        $insert_stmt->close();
    }
    $stmt_check_recent->close();
}

$stmt_check->close();
$conn->close();

// Hantar respons akhir
echo json_encode($response);
?>