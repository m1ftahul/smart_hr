<?php
// page_13_hospital.php - Borang Permohonan Cuti Hospitalisasi (Hospitalization Leave)
session_start();
// Pastikan fail ini wujud dan berfungsi, sambungan database akan dibuka di sini
include 'db_settings.php'; 

// 1. PENGESAHAN KESELAMATAN
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}

$employeeId = $_SESSION['employee_id_session'];

$message = '';
$message_type = '';
$current_balance = 0;
// Tetapkan Kelayakan Maksimum Cuti Hospitalisasi (Contoh: 60 hari bekerja)
$MAX_HOSPITAL_LEAVE = 60; 
$leave_type = 'Hospitalization Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---'; 

// Pembolehubah untuk Sticky Form (dikosongkan dahulu)
$temp_address = '';
$contact_number = '';
$reason = '';


if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// --- FUNGSI-FUNGSI BANTUAN ---

// Fungsi untuk mengira hari bekerja (Isnin-Jumaat)
function count_working_days($start, $end)
{
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    $days = 0;
    while ($start_ts <= $end_ts) {
        $day_of_week = date('N', $start_ts);
        // Isnin (1) hingga Jumaat (5)
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            $days++;
        }
        $start_ts = strtotime('+1 day', $start_ts);
    }
    return $days;
}

// Mengira Tarikh Kembali Bertugas (Hari Bekerja Seterusnya)
function calculate_return_date_working($end_date)
{
    if (empty($end_date)) return '---';

    // Bermula sehari selepas cuti tamat
    $current_ts = strtotime('+1 day', strtotime($end_date));
    
    // Cari hari bekerja seterusnya
    while (true) {
        $day_of_week = date('N', $current_ts);
        // Isnin (1) hingga Jumaat (5)
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            // Jika hari bekerja, ia adalah tarikh kembali bertugas
            return date('Y-m-d', $current_ts);
        }
        // Jika bukan hari bekerja, pergi ke hari seterusnya
        $current_ts = strtotime('+1 day', $current_ts);
    }
}


// 2. Dapatkan Baki Cuti Hospitalisasi
$balance_sql = "SELECT hospitalization_leave_balance FROM leave_balances WHERE employee_id = ?";
$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId);
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    $current_balance = $balance_result->fetch_assoc()['hospitalization_leave_balance'];
} else {
    // Jika tiada rekod, anggap baki adalah maksimum kelayakan
    $current_balance = $MAX_HOSPITAL_LEAVE;
}
$stmt_balance->close();


// 3. PROSES BORANG PERMOHONAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave'])) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    
    // Ambil input untuk "sticky form"
    $temp_address = $_POST['temp_address'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $reason = $_POST['reason'] ?? 'Kemalangan/Pembedahan';

    $document_filename = NULL;
    $days_requested = count_working_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date_working($end_date);

    // PENGESAHAN
    if (empty($start_date) || empty($end_date)) {
        $message = "Please complete the Start Date and End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0 || $days_requested > $current_balance) {
        $message = "Total days of application ({$days_requested} working days) exceeds the balance ({$current_balance} days).";
        $message_type = 'error';
    } elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] !== 0) {
        $message = "Supporting document (Discharge Letter/Hospital Certificate) is mandatory.";
        $message_type = 'error';
    } elseif (empty($contact_number)) {
        $message = "Contact Number During Leave is mandatory.";
        $message_type = 'error';
    } else {
        // PROSES MUAT NAIK FAIL
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $file_mimetype = mime_content_type($_FILES['support_document']['tmp_name']);
        if (!in_array($file_mimetype, $allowed_types) || $_FILES['support_document']['size'] > 5 * 1024 * 1024) {
            $message = "File type not allowed or size exceeds 5MB.";
            $message_type = 'error';
        } else {
            $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
            $document_filename = $employeeId . '_Hospital_' . time() . '.' . $ext;
            $target_file = $upload_dir . $document_filename;
            if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                $message = "File upload error. Please try again.";
                $message_type = 'error';
                $document_filename = NULL;
            }
        }
    }

    // HANTAR KE DATABASE
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');
        
        $insert_sql = "INSERT INTO leave_applications (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, return_date, temp_address, phone_number) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; 
                        
        $stmt_insert = $conn->prepare($insert_sql);
        
        // **PEMBETULAN KRITIKAL DI SINI (Baris 149):**
        // Tukar 13 jenis ('sssdsssssssss') kepada 12 jenis ('sssdssssssss')
        $stmt_insert->bind_param("sssdssssssss", 
            $employeeId, 
            $start_date, 
            $end_date, 
            $days_requested, // d
            $leave_type, 
            $reason, 
            $document_filename, 
            $status, 
            $applied_on, 
            $return_to_work_date, 
            $temp_address, 
            $contact_number // Gunakan $contact_number, yang betul.
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            header("Location: page_6.php?alert=" . urlencode("Hospitalisation Leave Application for {$days_requested} working days has been successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database Error: Failed to process request. " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

if ($conn->ping()) {
    @$conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Apply for Hospitalisation Leave</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS Tambahan untuk display grid baki */
        /* PENGUBAHSUAIAN CSS UNTUK TAMPILAN LEBIH MENARIK (Skema Merah) */

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fcd5e9ff;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        .leave-form-container {
            width: 100%;
            max-width: 600px;
            background-color: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            margin-top: 50px;
        }

        .header-title {
            margin-bottom: 25px;
            text-align: center;
        }

        .header-title h2 {
            color: #dc3545;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-title p {
            color: #6c757d;
            font-size: 0.9em;
        }

        .balance-info-grid {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .balance-box {
            flex: 1;
            background-color: #fcebeb;
            color: #dc3545;
            border: 1px solid #f0adad;
            padding: 15px 10px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .balance-box p {
            font-size: 0.85em;
            margin: 0 0 5px 0;
            color: #a04c54; /* Warna sedikit gelap */
        }

        .balance-box strong {
            color: #c82333;
            font-size: 1.4em;
            font-weight: 700;
            display: block;
        }
        
        /* CSS BARU: Return Date Display Style */
        #return_date_display {
            display: block;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            background-color: #e3f2fd;
            /* Latar belakang biru lembut */
            border: 1px solid #bbdefb;
            color: #1e88e5;
            /* Teks biru */
            font-weight: 600;
            margin-top: 5px;
        }

        #return_date_display::before {
            content: "Date of Return to Work: ";
            font-weight: 500;
            color: #6c757d;
            display: block;
            font-size: 0.9em;
        }

        /* Form Group & Input Styling (Kekal sama) */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input[type="date"],
        .form-group input[type="file"],
        .form-group input[type="tel"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #dc3545;
            box-shadow: 0 0 5px rgba(220, 53, 69, 0.4);
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
        }

        .form-group input[type="file"] {
            padding: 10px;
            background-color: #f8f9fa;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background-color: #c82333;
            transform: translateY(-1px);
        }

        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message-box.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .back-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .back-link a {
            color: #6c757d;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .back-link a:hover {
            color: #dc3545;
        }

        .form-group label span {
            font-size: 0.9em;
        }
    </style>
</head>

<body>
    <div class="leave-form-container">
        <div class="header-title">
            <h2>Hospitalisation Leave Application 🏥</h2>
            <p>This leave is calculated as WORKING DAYS. Please attach the Discharge Letter/Hospital Certificate.</p>
        </div>
        
        <?php if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        } ?>

        <div class="balance-info-grid">
            <div class="balance-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_HOSPITAL_LEAVE; ?> days</strong>
            </div>
            <div class="balance-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> hari</strong>
            </div>
        </div>

        <form method="POST" action="page_13_hospital.php" enctype="multipart/form-data">
            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <div class="form-group">
                <label for="start_date">Leave Start Date: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required onchange="calculateReturnDate()">
            </div>
            
            <div class="form-group">
                <label for="end_date">Leave End Date: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required onchange="calculateReturnDate()">
            </div>

            <div class="form-group">
                <div id="return_date_display">
                    <?php echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select a date'; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_number">Contact Number During Leave: <span style="color: red;">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" required placeholder="Example: 012-3456789" value="<?php echo htmlspecialchars($contact_number); ?>">
            </div>

            <div class="form-group">
                <label for="temp_address">Address During Leave:</label>
                <textarea id="temp_address" name="temp_address" rows="3" placeholder="Your full address during leave..."><?php echo htmlspecialchars($temp_address); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Discharge Letter/Hospital Certificate): <span style="color: red;">*Mandatory</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required>
                <small style="color: #777;">*Only PDF, JPEG, PNG files (Max 5MB) are allowed.</small>
            </div>
            
            <div class="form-group">
                <label for="reason">Reason for Application:</label>
                <textarea id="reason" name="reason" rows="4" placeholder="E.g.: Surgery, dengue fever..."><?php echo htmlspecialchars($reason); ?></textarea>
            </div>
            
            <button type="submit" name="apply_leave" class="btn-submit">Submit Application</button>
        </form>
        
        <div class="back-link"><a href="page_6.php">Return to Leave Dashboard</a></div>
    </div>
</body>

<script>
    // Fungsi JavaScript untuk mengira Hari Kembali (client-side)
    function isWorkingDay(date) {
        const day = date.getDay();
        // 1=Isnin hingga 5=Jumaat. 0=Ahad, 6=Sabtu.
        return day >= 1 && day <= 5; 
    }

    function calculateReturnDateJS(end_date_str) {
        if (!end_date_str) return 'Please select a date';

        let endDate = new Date(end_date_str + 'T00:00:00'); 
        if (isNaN(endDate.getTime())) return 'Please select a date';

        // Bermula sehari selepas tamat cuti
        let returnDate = new Date(endDate);
        returnDate.setDate(returnDate.getDate() + 1); 
        
        // Cari hari bekerja seterusnya
        let counter = 0;
        while (!isWorkingDay(returnDate) && counter < 7) { 
            returnDate.setDate(returnDate.getDate() + 1);
            counter++; // Untuk mengelak infinite loop
        }
        
        // Format tarikh ke DD/MM/YYYY
        const day = String(returnDate.getDate()).padStart(2, '0');
        const month = String(returnDate.getMonth() + 1).padStart(2, '0');
        const year = returnDate.getFullYear();
        return `${day}/${month}/${year}`;
    }

    function calculateReturnDate() {
        const startDateInput = document.getElementById('start_date').value;
        const endDateInput = document.getElementById('end_date').value;
        const returnDateDisplay = document.getElementById('return_date_display');

        if (startDateInput && endDateInput && new Date(startDateInput) <= new Date(endDateInput)) {
            const returnDateStr = calculateReturnDateJS(endDateInput);
            returnDateDisplay.innerHTML = returnDateStr;
        } else {
            returnDateDisplay.innerHTML = 'Please select a date';
        }
    }
    
    document.addEventListener('DOMContentLoaded', calculateReturnDate);
</script>

</html>