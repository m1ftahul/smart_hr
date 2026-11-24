<?php
// TIGA BARIS INI DITAMBAH untuk menunjukkan mesej ralat sebenar (HAPUSKAN selepas ujian)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Fail: hr_registration_form.php (Digunakan untuk Pendaftaran PENUH ATAU Tindakan HR Ringkas)

require_once 'db_settings.php'; 

// --- FUNGSI UTAMA UNTUK PAPARAN CSS MODEN ---

/**
 * Memaparkan mesej ralat dalam kad bergaya moden.
 * @param string $message Mesej ralat untuk dipaparkan.
 */
function displayError($message) {
    echo "
        <!DOCTYPE html>
        <html lang='ms'>
        <head>
            <meta charset='UTF-8'>
            <title>Ralat Proses</title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
                body {
                    font-family: 'Poppins', sans-serif;
                    background-color: #f4f7f6;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                    margin: 0;
                }
                .error-card {
                    background-color: #ffffff;
                    padding: 40px;
                    border-radius: 15px;
                    box-shadow: 0 10px 30px rgba(220, 53, 69, 0.15); 
                    text-align: center;
                    max-width: 450px;
                    width: 90%;
                    border-left: 8px solid #dc3545; 
                }
                .error-card h2 {
                    color: #dc3545; 
                    font-size: 2em;
                    margin-bottom: 15px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .error-card h2::before {
                    content: '❌'; /* Emoji Ralat */
                    margin-right: 10px;
                    font-size: 1.2em;
                }
                .error-card p {
                    color: #6c757d;
                    line-height: 1.6;
                    margin-bottom: 15px;
                    font-weight: 500;
                }
                .back-link {
                    display: inline-block;
                    margin-top: 20px;
                    padding: 10px 20px;
                    background-color: #6c757d;
                    color: white;
                    text-decoration: none;
                    border-radius: 8px;
                    transition: background-color 0.3s;
                }
                .back-link:hover {
                    background-color: #495057;
                }
            </style>
        </head>
        <body>
            <div class='error-card'>
                <h2>Processing ERROR!</h2>
                <p><strong>Error Detected:</strong> " . htmlspecialchars($message) . "</p>
                <a href='page_21.php' class='back-link'>Return to HR Dashboard</a>
            </div>
        </body>
        </html>
    ";
    exit;
}

/**
 * Memaparkan mesej kejayaan dalam kad bergaya moden.
 */
function displaySuccess($employeeId, $fullName, $isHRProcess = false) {
    $title = $isHRProcess ? "HR Process Completed!" : "Employee Registration Successful!";
    $color = $isHRProcess ? "#007bff" : "#28a745"; // Biru untuk HR, Hijau untuk Pendaftaran
    $emoji = $isHRProcess ? "⚙️" : "✅"; 
    $message1 = $isHRProcess ? 
        "Employee ID <strong class='highlight'>" . htmlspecialchars($employeeId) . "</strong> successfully processed." :
        "Account for <strong class='highlight'>" . htmlspecialchars($fullName) . "</strong> has been created.";
    $message2 = $isHRProcess ?
        "Action: HR Status has been updated." :
        "Employee ID: <strong class='highlight'>" . htmlspecialchars($employeeId) . "</strong>. Can log in now.";

    echo "
        <!DOCTYPE html>
        <html lang='ms'>
        <head>
            <meta charset='UTF-8'>
            <title>$title</title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
                
                body {
                    font-family: 'Poppins', sans-serif;
                    background-color: #f4f7f6;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                    margin: 0;
                }
                .success-card {
                    background-color: #ffffff;
                    padding: 40px;
                    border-radius: 15px; 
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); 
                    text-align: center;
                    max-width: 450px;
                    width: 90%;
                    border-top: 8px solid $color;
                }
                .success-card h2 {
                    color: $color; 
                    font-size: 2em;
                    margin-bottom: 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .success-card h2::before {
                    content: '$emoji'; 
                    margin-right: 10px;
                    font-size: 1.2em;
                }
                .success-card p {
                    color: #495057;
                    line-height: 1.6;
                    margin-bottom: 15px;
                    font-weight: 500;
                }
                .highlight {
                    color: $color;
                    font-weight: 700;
                }
                .btn-hr {
                    display: inline-block;
                    margin-top: 30px;
                    padding: 12px 25px;
                    background-color: $color;
                    color: white;
                    text-decoration: none;
                    border-radius: 50px; 
                    transition: all 0.3s ease;
                    font-weight: 600;
                    letter-spacing: 0.5px;
                }
                .btn-hr:hover {
                    background-color: " . ($isHRProcess ? "#0056b3" : "#1e7e34") . ";
                    transform: translateY(-2px); 
                    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
                }
            </style>
        </head>
        <body>
            <div class='success-card'>
                <h2>$title</h2>
                <p>$message1</p>
                <p>$message2</p>
                <a href='page_21.php' class='btn-hr'>Return to HR Dashboard</a>
            </div>
        </body>
        </html>
    ";
    exit;
}

// --- LOGIK UTAMA ---

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // ----------------------------------------------------
    // PEMERIKSAAN UTAMA: Adakah ini borang PENDAFTARAN PENUH (dari page_15)?
    // ----------------------------------------------------
    if (isset($_POST['first_name'])) {
        
        // --- BLOK KOD 1: LOGIK PENDAFTARAN PENUH (INSERT BARU) ---
        
        $firstName = $_POST['first_name'] ?? displayError("First Name is missing.");
        $lastName = $_POST['last_name'] ?? displayError("Last Name is missing.");
        $email = $_POST['email'] ?? displayError("Email is missing.");
        $employeeId = $_POST['employee_id'] ?? displayError("Employee ID is missing.");
        $phone = $_POST['phone'] ?? '';
        $gender = $_POST['gender'] ?? 'Unknown'; 
        $raw_password = $_POST['password'] ?? displayError("Password is missing.");

        // Tetapan asas (default leave balances)
        $defaultAnnual = 21; $defaultMedical = 18; $defaultMaternity = 98;
        $defaultPaternity = 7; $defaultCompassionate = 3; $defaultHajj = 40;
        $defaultHospitalization = 60; $activeStatus = 1;

        $full_name = trim($firstName . ' ' . $lastName); 
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
        $role = 'Employee';
        
        // Mulakan Transaksi
        $conn->begin_transaction();

        try {
            // A. Semak jika ID Pekerja/Email sudah wujud
            $check_sql = "SELECT employee_id FROM auth_credentials WHERE employee_id = ? OR email = ?";
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("ss", $employeeId, $email);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $stmt_check->close();
                throw new Exception("Employee ID or Email already exists! (Duplication)");
            }
            $stmt_check->close();

            // B. INSERT KE JADUAL 'users' 
            $sql_user = "INSERT INTO users (first_name, last_name, email, phone, password, gender) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("ssssss", $firstName, $lastName, $email, $phone, $hashed_password, $gender);

            if (!$stmt_user->execute()) {
                 throw new Exception("Ralat INSERT ke users: " . $stmt_user->error);
            }
            $newUserId = $stmt_user->insert_id; 
            $stmt_user->close();

            // C. INSERT KE JADUAL 'auth_credentials' 
            $sql_auth = "INSERT INTO auth_credentials (employee_id, email, password_hash, role) VALUES (?, ?, ?, ?)";
            $stmt_auth = $conn->prepare($sql_auth);
            $stmt_auth->bind_param("ssss", $employeeId, $email, $hashed_password, $role);
            
            if (!$stmt_auth->execute()) {
                throw new Exception("Ralat INSERT ke auth_credentials: " . $stmt_auth->error);
            }
            $stmt_auth->close();

            // D. INSERT KE JADUAL 'employee_credentials'
            $sql_emp_cred = "INSERT INTO employee_credentials (employee_id, password, full_name) VALUES (?, ?, ?)";
            $stmt_emp_cred = $conn->prepare($sql_emp_cred);
            $stmt_emp_cred->bind_param("sss", $employeeId, $hashed_password, $full_name); 

            if (!$stmt_emp_cred->execute()) {
                throw new Exception("Ralat INSERT ke employee_credentials: " . $stmt_emp_cred->error);
            }
            $stmt_emp_cred->close();
            
            // E. INSERT KE JADUAL 'leave_balances'
            $sql_balance = "
                INSERT INTO leave_balances (
                    user_id, annual_leave_balance, medical_leave_balance, maternity_leave_balance, 
                    paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, 
                    hospitalization_leave_balance, annual_leave_active, medical_leave_active, 
                    maternity_leave_active, paternity_leave_active, compassionate_leave_active, 
                    hajj_leave_active, hospitalization_leave_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt_balance = $conn->prepare($sql_balance);
            $stmt_balance->bind_param(
                "iiiiiiiiiiiiiii",
                $newUserId, $defaultAnnual, $defaultMedical, $defaultMaternity, 
                $defaultPaternity, $defaultCompassionate, $defaultHajj, 
                $defaultHospitalization, $activeStatus, $activeStatus, 
                $activeStatus, $activeStatus, $activeStatus, 
                $activeStatus, $activeStatus
            );

            if (!$stmt_balance->execute()) {
                throw new Exception("Ralat INSERT ke leave_balances: " . $stmt_balance->error);
            }
            $stmt_balance->close();


            // Commit Transaksi jika semua berjaya
            $conn->commit();
            $conn->close();
            
            // PAPARAN KEJAYAAN PENDAFTARAN
            displaySuccess($employeeId, $full_name, false);

        } catch (Exception $e) {
            $conn->rollback();
            $conn->close();
            $error_message = strpos($e->getMessage(), 'Duplication') !== false 
                             ? "Employee ID or Email has already been registered." 
                             : $e->getMessage();
                             
            // PAPARAN RALAT
            displayError("DB Error: " . $error_message);
        }
    
    // ----------------------------------------------------
    // JIKA BUKAN PENDAFTARAN PENUH: Ini adalah borang ringkas HR (Hanya ada Employee ID)
    // ----------------------------------------------------
    } else {
        
        // --- BLOK KOD 2: LOGIK TINDAKAN HR (SELECT/UPDATE) ---
        
        $employeeId = $_POST['employee_id'] ?? displayError("Employee ID is missing.");
        $employeeId_safe = $conn->real_escape_string($employeeId); 

        try {
            // A. Mencari rekod pekerja berdasarkan ID
            $sql_select = "SELECT t1.employee_id, t2.first_name, t2.last_name 
                            FROM auth_credentials t1 
                            JOIN users t2 ON t1.email = t2.email 
                            WHERE t1.employee_id = ?";
            
            $stmt_select = $conn->prepare($sql_select);
            $stmt_select->bind_param("s", $employeeId_safe);
            $stmt_select->execute();
            $result = $stmt_select->get_result();
            
            if ($result->num_rows == 0) {
                $stmt_select->close();
                throw new Exception("Employee ID <strong>" . htmlspecialchars($employeeId) . "</strong> not found. Please complete the full registration first.");
            }
            
            // B. Jika ID ditemui, lakukan tindakan HR (UPDATE)
            $employee_data = $result->fetch_assoc();
            $stmt_select->close(); // Tutup statement SELECT
            $full_name = $employee_data['first_name'] . ' ' . $employee_data['last_name'];


            // C. LAKUKAN TINDAKAN HR (CONTOH: KEMAS KINI STATUS PENGESAHAN)
            $sql_update = "UPDATE auth_credentials SET hr_verified = 1 WHERE employee_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("s", $employeeId_safe);
            $stmt_update->execute();
            $stmt_update->close(); // Tutup statement UPDATE

            $conn->close();
            
            // PAPARAN KEJAYAAN PROSES HR
            displaySuccess($employeeId, $full_name, true);

        } catch (Exception $e) {
            $conn->close();
            // PAPARAN RALAT PROSES HR
            displayError($e->getMessage());
        }
    }
    
} else {
    // Jika akses bukan melalui POST, redirect
    header("Location: page_21.php");
    exit;
}
?>