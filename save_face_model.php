<?php
// Simpan fail ini sebagai save_face_model.php

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $data['user_id'] ?? null;
$descriptors = $data['descriptors'] ?? null;

// Semak data yang diperlukan
if (!$user_id || !is_array($descriptors) || count($descriptors) === 0) {
    echo json_encode(["status" => "error", "message" => "Missing User ID or Face Descriptors."]);
    exit;
}

// ✅ Laluan penyimpanan fail anda
$save_dir = __DIR__ . '/face_models/labels/';
$file_path = $save_dir . intval($user_id) . '.json';

// Pastikan folder wujud
if (!is_dir($save_dir)) {
    mkdir($save_dir, 0777, true);
}

// Simpan array descriptors ke dalam fail JSON
$json_content = json_encode($descriptors);

if (file_put_contents($file_path, $json_content) !== false) {
    echo json_encode(["status" => "ok", "message" => "Face model saved successfully."]);
} else {
    // Ini mungkin berlaku jika kebenaran folder tidak betul (pastikan 777 atau kebenaran menulis)
    echo json_encode(["status" => "error", "message" => "Failed to write file. Check folder permissions for: " . $save_dir]);
}

?>