<?php
// Sentiasa set header untuk memberitahu JavaScript bahawa respons adalah JSON
header('Content-Type: application/json');

// --- Konfigurasi Database ---
$servername = "localhost";
$username = "root";       // Gantikan jika username anda bukan 'root'
$password = "";           // Gantikan jika anda menggunakan password
$dbname = "smart_hr";     // NAMA DATABASE ANDA
$employee_id = 1;         // Kita kemas kini rekod ID 1 yang telah anda cipta

// Cipta Sambungan
$conn = new mysqli($servername, $username, $password, $dbname);

// Semak Sambungan
if ($conn->connect_error) {
    // Jika sambungan gagal, hantar ralat ke JavaScript
    echo json_encode(['status' => 'error', 'message' => 'Database Connection Error: ' . $conn->connect_error]);
    exit();
}

// Semak jika permintaan adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Dapatkan ID Borang yang dihantar dari JavaScript
    $formId = $_POST['formId'] ?? null;

    if (!$formId) {
        echo json_encode(['status' => 'error', 'message' => 'Unrecognized Form ID.']);
        $conn->close();
        exit();
    }

    $sql = "";
    $stmt = null;
    $success_message = "Changes successfully saved to database.!";

    // --- Logik UPDATE untuk setiap Borang menggunakan Prepared Statements ---

    if ($formId === 'personalForm') {
        // Data dari Personal Details
        $legalName = $_POST['legalName'] ?? '';
        $dob = $_POST['dob'] ?? '';
        $nationality = $_POST['nationality'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $taxId = $_POST['taxId'] ?? '';

        $sql = "UPDATE employees SET legalName=?, dob=?, nationality=?, gender=?, taxId=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        // 'sssssi' = 5 string, 1 integer (ID)
        $stmt->bind_param("sssssi", $legalName, $dob, $nationality, $gender, $taxId, $employee_id);
    } elseif ($formId === 'contactForm') {
        // Data dari Contact Details
        $phone = $_POST['phone'] ?? '';
        $personalEmail = $_POST['personalEmail'] ?? '';
        $address = $_POST['address'] ?? '';

        $sql = "UPDATE employees SET phone=?, personalEmail=?, address=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        // 'sssi' = 3 string, 1 integer (ID)
        $stmt->bind_param("sssi", $phone, $personalEmail, $address, $employee_id);
    } elseif ($formId === 'financialForm') {
        // Data dari Financial Details
        $bankName = $_POST['bankName'] ?? '';
        $accountType = $_POST['accountType'] ?? '';
        $accountNum = $_POST['accountNum'] ?? '';
        $routingNum = $_POST['routingNum'] ?? '';

        $sql = "UPDATE employees SET bankName=?, accountType=?, accountNum=?, routingNum=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        // 'ssssi' = 4 string, 1 integer (ID)
        $stmt->bind_param("ssssi", $bankName, $accountType, $accountNum, $routingNum, $employee_id);
    }

    // --- Laksanakan Query ---

    if (isset($stmt) && $stmt !== false) {
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => $success_message]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database Error (Execute): ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid form or error in SQL preparation.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}

$conn->close();
