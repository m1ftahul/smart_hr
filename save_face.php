<?php
// save_face.php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<script>alert('Invalid request'); window.location.href='register.html';</script>";
    exit();
}

$staff_id = isset($_POST['staff_id']) ? intval($_POST['staff_id']) : 0;
$image_data = isset($_POST['image_data']) ? $_POST['image_data'] : '';

if ($staff_id <= 0 || empty($image_data)) {
    echo "<script>alert('Missing data'); window.history.back();</script>";
    exit();
}

// verify staff exists (optional but recommended)
// ✅ PEMBETULAN: Tukar 'register' kepada 'users'
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close(); // Tutup statement selepas selesai guna

if ($res->num_rows !== 1) {
    echo "<script>alert('Staff not found'); window.location.href='register.html';</script>";
    exit();
}

// decode base64 (expected "data:image/jpeg;base64,...." or png)
// normalize
if (preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $image_data, $type)) {
    $image_data = substr($image_data, strpos($image_data, ',') + 1);
    $image_data = base64_decode($image_data);
    if ($image_data === false) {
        echo "<script>alert('Base64 decode failed'); window.history.back();</script>";
        exit();
    }
} else {
    // try fallback: if it doesn't contain data URI prefix, assume base64 raw
    $image_data = base64_decode($image_data);
    if ($image_data === false) {
        echo "<script>alert('Invalid image data'); window.history.back();</script>";
        exit();
    }
}

// prepare folder
$folder = __DIR__ . DIRECTORY_SEPARATOR . 'hr_kolaj_faces' . DIRECTORY_SEPARATOR;
if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        echo "<script>alert('Failed to create image folder'); window.history.back();</script>";
        exit();
    }
}

// create filename (use staff id)
$filename = $folder . 'staff_' . $staff_id . '.jpg';

// write file
if (file_put_contents($filename, $image_data) === false) {
    // Tambah logging ralat fail (disyorkan)
    error_log("File write failed for staff ID " . $staff_id);
    echo "<script>alert('Failed to save image file'); window.history.back();</script>";
    exit();
}

// success -> redirect to login page
echo "<script>alert('Face saved successfully. Please log in.'); window.location.href='login.html';</script>";
exit();
