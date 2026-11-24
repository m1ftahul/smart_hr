<?php
// fetch_face_descriptor.php
session_start();
require_once "db_connect.php"; 
header('Content-Type: application/json');

$employee_id = $_GET['employee_id'] ?? null;

if (empty($employee_id)) {
    echo json_encode(['success' => false, 'message' => 'Employee ID required.']);
    exit;
}

// GANTIKAN DENGAN LOGIK PANGKALAN DATA ANDA
// Anggap descriptor disimpan dalam jadual 'face_templates' sebagai JSON
$stmt = $conn->prepare("SELECT descriptor FROM face_templates WHERE employee_id = ?");
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Descriptor perlu dipulihkan dari JSON string ke array PHP
    $descriptor_array = json_decode($row['descriptor'], true);
    
    echo json_encode(['success' => true, 'descriptor' => $descriptor_array]);
} else {
    echo json_encode(['success' => false, 'message' => 'No face template found for this employee.']);
}

$stmt->close();
?>