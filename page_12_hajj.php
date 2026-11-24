<?php
// page_12_hajj.php - Borang Permohonan Cuti Haji (Hajj Leave)
session_start();
include 'db_settings.php'; // Pastikan fail ini wujud dan berfungsi

// 1. PENGESAHAN KESELAMATAN
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}

$employeeId = $_SESSION['employee_id_session'];

$message = '';
$message_type = '';
$current_balance = 0;
// Tetapkan Kelayakan Maksimum Cuti Haji (Contoh: 40 hari kalendar)
$MAX_HAJJ_LEAVE = 40; 
$leave_type = 'Hajj Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---'; 

// Isytiharkan $reason dan $can_apply
$reason = $_POST['reason'] ?? ''; // Untuk sticky form
$can_apply = true; // Anggapan awal: Boleh mohon


if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


// --- FUNGSI-FUNGSI BANTUAN ---
function count_calendar_days($start, $end)
{
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    $days = round(($end_ts - $start_ts) / (60 * 60 * 24)) + 1;
    return $days;
}

function calculate_return_date_calendar($end_date)
{
    if (empty($end_date)) return '---';
    $return_ts = strtotime('+1 day', strtotime($end_date));
    return date('Y-m-d', $return_ts);
}


// 2. Dapatkan Baki Cuti Haji DAN LAKUKAN SEMAKAN UTAMA
$balance_sql = "SELECT hajj_leave_balance FROM leave_balances WHERE employee_id = ?";
$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId); 
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    // Walaupun baki ada, semakan utama adalah pada permohonan yang telah dibuat
    $current_balance = $balance_result->fetch_assoc()['hajj_leave_balance'];
} else {
    $current_balance = $MAX_HAJJ_LEAVE;
}
$stmt_balance->close();


// 🔥 SEMAKAN KELAYAKAN SEKALI SEUMUR HIDUP
// Semak sama ada pekerja pernah memohon cuti haji, tidak kira status (Pending/Approved/Rejected)
// Anda boleh tukar 'Approved' sahaja jika anda mahu membenarkan permohonan yang Ditolak dibuat semula.
$check_hajj_sql = "SELECT id, status FROM leave_applications WHERE employee_id = ? AND leave_type = 'Hajj Leave'";
$stmt_check = $conn->prepare($check_hajj_sql);
$stmt_check->bind_param("s", $employeeId);
$stmt_check->execute();
$check_result = $stmt_check->get_result();

if ($check_result->num_rows > 0) {
    // Jika terdapat sebarang rekod permohonan Cuti Haji, pekerja TIDAK boleh memohon lagi.
    $can_apply = false;
    $row = $check_result->fetch_assoc();
    $status_terdahulu = $row['status'];

    $message = "You are NOT ALLOWED to apply for Hajj Leave more than once (Once in a Lifetime). Existing application record with status '{$status_terdahulu}' found.";
    $message_type = 'error';
}
$stmt_check->close();


// 3. PROSES BORANG PERMOHONAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave'])) {
    
    // Hentikan pemprosesan jika tidak layak
    if (!$can_apply) {
        // Mesej ralat sedia ada di atas akan dipaparkan
        // Hentikan proses lebih lanjut
        goto end_processing;
    }

    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    
    // KEKALKAN: Ambil nilai reason dari POST, supaya ia "sticky" jika ada ralat lain.
    $reason = $_POST['reason'] ?? '';
    
    $document_filename = NULL;

    // INPUT BARU
    $temp_address = $_POST['temp_address'] ?? NULL;
    $contact_number = $_POST['contact_number'] ?? NULL; // Ambil contact number
    
    $days_requested = count_calendar_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date_calendar($end_date); 

    // PENGESAHAN
    if (empty($start_date) || empty($end_date)) {
        $message = "Please complete the Start Date and End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0 || $days_requested > $current_balance) {
        $message = "Total days of application ({$days_requested} days) exceeds the balance ({$current_balance} days).";
        $message_type = 'error';
    } elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] !== 0) {
        $message = "Supporting document (Hajj Offer Letter) is mandatory.";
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
            // Bina nama fail yang unik
            $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
            $document_filename = $employeeId . '_Hajj_' . time() . '.' . $ext;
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
            $contact_number // Gunakan $contact_number, yang betul
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            // JANGAN TUTUP $conn SEHINGGA REDIRECTION SELESAI
            header("Location: page_6.php?alert=" . urlencode("Hajj Leave Application for {$days_requested} days (Calendar) has been successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database Error: Failed to process request. " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

end_processing:
// Tutup connection hanya jika tiada redirection
if (isset($conn) && $conn->ping()) {
    @$conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Hajj Leave</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS tambahan untuk disabled state */
        .btn-submit[disabled] {
            background-color: #A9A9A9 !important; /* Kelabu */
            cursor: not-allowed;
            transform: none !important;
        }

        .form-group input[disabled],
        .form-group textarea[disabled] {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        /* CSS dikekalkan */
        :root {
            /* Warna Hajj Leave (Emas/Kuning Air) */
            --primary-color: #D4AF37; 
            --accent-color: #C0A04C;
            --bg-color: #f0f4f8;
            --card-color: #fff;
            --error-color: #721c24; 
            --balance-bg: #fff8e1;
            --balance-text: #9A7B4F;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8ebbfff;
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
            background-color: var(--card-color);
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
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 0.5px 0.5px 1px rgba(0, 0, 0, 0.2);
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
            background-color: var(--balance-bg);
            color: var(--balance-text);
            border: 1px solid #ffecb3;
            padding: 15px 10px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .balance-box p {
            font-size: 0.85em;
            margin: 0 0 5px 0;
            color: var(--balance-text);
        }

        .balance-box strong {
            color: var(--primary-color);
            font-size: 1.4em;
            font-weight: 700;
            display: block;
        }

        #return_date_display {
            display: block;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            background-color: #f0f4f8;
            border: 1px solid #e0e6ed;
            color: #333;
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
            border-color: var(--primary-color);
            box-shadow: 0 0 5px rgba(212, 175, 55, 0.4);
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
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
            margin-top: 10px;
        }

        .btn-submit:hover:not([disabled]) {
            background-color: var(--primary-color);
            transform: translateY(-1px);
        }

        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }

        .message-box.error {
            background-color: #f8d7da;
            color: var(--error-color);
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
            color: var(--accent-color);
        }

        .form-group label span {
            font-size: 0.9em;
        }
    </style>
</head>

<body>
    <div class="leave-form-container">
        <div class="header-title">
            <h2>Hajj Leave Application 🕋</h2>
            <p>This leave is calculated as CALENDAR DAYS and is once in a lifetime.</p>
        </div>
        
        <?php 
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . $message . "</div>";
        } 
        ?>

        <div class="balance-info-grid">
            <div class="balance-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_HAJJ_LEAVE; ?> days</strong>
            </div>
            <div class="balance-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_12_hajj.php" enctype="multipart/form-data">
            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <div class="form-group">
                <label for="start_date">Leave Start Date: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required onchange="calculateReturnDate()" <?php echo !$can_apply ? 'disabled' : ''; ?> value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="end_date">Leave End Date: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required onchange="calculateReturnDate()" <?php echo !$can_apply ? 'disabled' : ''; ?> value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>">
            </div>

            <div class="form-group">
                <div id="return_date_display">
                    <?php echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select a date'; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_number">Contact Number During Leave: <span style="color: red;">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" required placeholder="Example: 012-3456789" <?php echo !$can_apply ? 'disabled' : ''; ?> value="<?php echo isset($_POST['contact_number']) ? htmlspecialchars($_POST['contact_number']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="temp_address">Address During Leave:</label>
                <textarea id="temp_address" name="temp_address" rows="3" placeholder="Your full address during leave..." <?php echo !$can_apply ? 'disabled' : ''; ?>><?php echo isset($_POST['temp_address']) ? htmlspecialchars($_POST['temp_address']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Hajj Offer Letter): <span style="color: red;">*Mandatory</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required <?php echo !$can_apply ? 'disabled' : ''; ?>>
                <small style="color: #777;">*Only PDF, JPEG, PNG files (Max 5MB) are allowed.</small>
            </div>
            
            <div class="form-group">
                <label for="reason">Reason for Application:</label>
                <textarea id="reason" name="reason" rows="4" placeholder="Contoh: Menunaikan Fardu Haji..." <?php echo !$can_apply ? 'disabled' : ''; ?>><?php echo htmlspecialchars($reason); ?></textarea>
            </div>
            
            <button type="submit" name="apply_leave" class="btn-submit" <?php echo !$can_apply ? 'disabled' : ''; ?>>Submit Application</button>
        </form>
        
        <div class="back-link"><a href="page_6.php">Return to Leave Dashboard</a></div>
    </div>
</body>

<script>
    // Fungsi JavaScript dikekalkan
    function calculateReturnDateJS(end_date_str) {
        if (!end_date_str) return 'Please select a date';

        let end_date = new Date(end_date_str + 'T00:00:00'); 
        if (isNaN(end_date.getTime())) return 'Please select a date';

        let return_date = new Date(end_date);
        return_date.setDate(return_date.getDate() + 1); 
        
        const day = String(return_date.getDate()).padStart(2, '0');
        const month = String(return_date.getMonth() + 1).padStart(2, '0');
        const year = return_date.getFullYear();
        return `${day}/${month}/${year}`;
    }

    function calculateReturnDate() {
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        const returnDateDisplay = document.getElementById('return_date_display');
        
        // Hentikan pengiraan jika borang dilumpuhkan
        if (startDateInput.disabled || endDateInput.disabled) {
             returnDateDisplay.innerHTML = 'Please select a date';
             return;
        }

        if (startDateInput.value && endDateInput.value && new Date(startDateInput.value) <= new Date(endDateInput.value)) {
            const returnDateStr = calculateReturnDateJS(endDateInput.value);
            returnDateDisplay.innerHTML = returnDateStr;
        } else {
            returnDateDisplay.innerHTML = 'Please select a date';
        }
    }
    
    document.addEventListener('DOMContentLoaded', calculateReturnDate);
</script>

</html>