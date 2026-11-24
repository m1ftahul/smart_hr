<?php
// page_7.php - Borang Permohonan Cuti Tahunan (Annual Leave) DENGAN MUAT NAIK FAIL (Kini Pilihan)
session_start();

include 'db_settings.php';

// Semakan Sesi
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}
$employeeId = $_SESSION['employee_id_session'];

$message = '';
$message_type = '';
$current_balance = 0;

// KELAYAKAN CUTI TAHUNAN DITETAPKAN SECARA MANUAL
// Menggunakan pemboleh ubah yang sama untuk menyimpan kelayakan (entitlement)
$MAX_MEDICAL_LEAVE = 21; 

$leave_type = 'Annual Leave';
$upload_dir = 'uploads/leave_documents/';

// Pastikan direktori muat naik wujud dan boleh ditulis
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


// 1. Dapatkan baki cuti tahunan semasa
$balance_sql = "SELECT annual_leave_balance FROM leave_balances WHERE employee_id = ?";
$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId);
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    $balance_row = $balance_result->fetch_assoc();
    $current_balance = $balance_row['annual_leave_balance'];
    
    // Baris ralat yang asal telah dialih keluar
}
$stmt_balance->close();


// Fungsi untuk mengira hari bekerja (Isnin-Jumaat) - KEKAL SAMA
function count_working_days($start, $end)
{
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    $days = 0;

    while ($start_ts <= $end_ts) {
        $day_of_week = date('N', $start_ts);
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            $days++;
        }
        $start_ts = strtotime('+1 day', $start_ts);
    }
    return $days;
}

// Fungsi BARU untuk mengira Tarikh Kembali Bertugas (Working Day After End Date) - KEKAL SAMA
function calculate_return_date($end_date)
{
    // Jika tiada tarikh tamat, pulangkan '---' atau nilai lalai yang sesuai.
    if (empty($end_date)) return '---'; 

    $next_day_ts = strtotime('+1 day', strtotime($end_date));
    $return_date = date('Y-m-d', $next_day_ts);

    while (true) {
        $day_of_week = date('N', strtotime($return_date));
        // Isnin (1) hingga Jumaat (5)
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            return $return_date;
        }
        $return_date = date('Y-m-d', strtotime('+1 day', strtotime($return_date)));
    }
}


// 2. PROSES BORANG PERMOHONAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave'])) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $reason = $_POST['reason'] ?? '';
    $application_type = $_POST['application_type'] ?? 'Domestic'; // Not used in insert, but kept for context
    $current_address = $_POST['current_address'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';

    $document_filename = NULL; // Tetapkan kepada NULL secara lalai

    $days_requested = count_working_days($start_date, $end_date);
    $return_date = calculate_return_date($end_date);


    // PENGESAHAN ASAS 
    if (empty($start_date) || empty($end_date) || empty($reason) || empty($current_address) || empty($phone_number)) {
        $message = "Please complete all required fields.";
        $message_type = 'error';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $message = "Start Date cannot be after End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0) {
        $message = "The application must include at least one working day.";
        $message_type = 'error';
    } elseif ($days_requested > $current_balance) {
        $message = "Insufficient annual leave balance. Your remaining balance is {$current_balance} days.";
        $message_type = 'error';
    } 
    // BARIS KOD UNTUK MENJADIKAN DOKUMEN WAJIB TELAH DIBUANG.
    
    
    // Lanjutkan dengan proses muat naik fail hanya jika tiada ralat pengesahan
    // Muat naik hanya akan dilakukan JIKA terdapat fail yang dimuat naik (error == 0)
    if (empty($message_type)) {
        
        // Proses muat naik fail - HANYA jika fail telah dimuat naik tanpa ralat (pilihan)
        if (isset($_FILES['support_document']) && $_FILES['support_document']['error'] == 0) {
            $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
            // Guna 'tmp_name' untuk pastikan mime-type check berfungsi pada fail yang dimuat naik
            $file_mimetype = mime_content_type($_FILES['support_document']['tmp_name']); 
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file_mimetype, $allowed_types)) {
                $message = "File type not allowed. Only PDF, JPEG, or PNG are permitted.";
                $message_type = 'error';
            } elseif ($_FILES['support_document']['size'] > $max_size) {
                $message = "File size exceeds 5MB.";
                $message_type = 'error';
            } else {
                $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
                $document_filename = $employeeId . '_' . time() . '.' . $ext;
                $target_file = $upload_dir . $document_filename;

                if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                    $message = "File upload error. Please try again.";
                    $message_type = 'error';
                    $document_filename = NULL;
                }
            }
        } 
        // TIADA blok 'else' di sini, membenarkan borang dihantar tanpa fail
    }

    // HANTAR KE DATABASE
    // Hanya teruskan jika tiada ralat pengesahan atau ralat muat naik
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');

        $insert_sql = "INSERT INTO leave_applications 
                         (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, current_address, phone_number, return_date) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; 

        $stmt_insert = $conn->prepare($insert_sql);

        // Binding: 12 placeholders '?' memerlukan 12 pemboleh ubah
        $stmt_insert->bind_param(
            "sssdssssssss", // 12 aksara
            $employeeId,
            $start_date,
            $end_date,
            $days_requested, // d (double)
            $leave_type,
            $reason,
            $document_filename, // NULL jika tiada fail dimuat naik
            $status,
            $applied_on,
            $current_address,
            $phone_number,
            $return_date
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            // Hanya tutup sambungan jika kita berjaya redirect
            if (isset($conn) && $conn->ping()) {
                @$conn->close();
            }
            header("Location: page_6.php?alert=" . urlencode("Annual leave application for {$days_requested} days has been successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database error: Failed to process request:" . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

// Hanya tutup sambungan jika belum ditutup selepas redirect
if (isset($conn) && $conn->ping()) {
    @$conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Annual Leave</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a237e;
            --accent-color: #f7b731;
            --bg-color: #f0f4f8;
            --card-color: #fff;
            --success-color: #1e7048;
            --error-color: #721c24;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #bde4d6ff;
            margin: 0;
            padding: 20px;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        .leave-form-container {
            width: 100%;
            max-width: 600px;
            background-color: var(--card-color);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1), 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-top: 50px;
            border: 1px solid #e0e6ed;
        }

        .header-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .header-title h2 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .header-title p {
            font-size: 1rem;
            color: #777;
        }

        .leave-summary {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            background-color:rgba(182, 233, 208, 1);
            box-shadow: inset 3px 3px 6px #d1d9e6, inset -3px -3px 6px var(--card-color);
        }

        .balance-box {
            background-color: rgba(182, 233, 208, 1);
            color: var(--primary-color);
            box-shadow: 3px 3px 8px rgba(0, 0, 0, 0.05);
        }

        .summary-box p {
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 5px;
        }

        .summary-box strong {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--primary-color);
            font-size: 1rem;
        }

        input[type="date"],
        input[type="file"],
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: #fcfdff;
        }

        input[type="date"]:focus,
        input[type="file"]:focus,
        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(247, 183, 49, 0.3);
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        input[type="file"] {
            padding: 12px 10px;
            background-color: #f8f8f8;
        }

        .return-date-info {
            text-align: center;
            padding: 18px;
            margin-bottom: 25px;
            border-radius: 12px;
            background-color: #e8f5e9;
            border: 1px solid #c8e6c9;
            color: var(--success-color);
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .return-date-info strong {
            color: var(--success-color);
            font-size: 1.2rem;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background-color: var(--primary-color);
            color: var(--card-color);
            border: none;
            border-radius: 10px;
            font-size: 1.15rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.1s;
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
        }

        .btn-submit:hover {
            background-color: #0d123d;
            box-shadow: 0 7px 20px rgba(26, 35, 126, 0.4);
        }

        .btn-submit:active {
            transform: translateY(1px);
        }

        .message-box {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .message-box.error {
            background-color: #f8d7da;
            color: var(--error-color);
            border: 1px solid #f5c6cb;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 30px;
            font-size: 0.95rem;
        }

        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .back-link a:hover {
            text-decoration: none;
            background-color: rgba(26, 35, 126, 0.05);
        }
    </style>
    <script>
        function countWorkingDays(startDate, endDate) {
            let start = new Date(startDate);
            let end = new Date(endDate);
            let days = 0;

            if (isNaN(start) || isNaN(end) || start > end) {
                return 0;
            }

            let current = new Date(start);
            while (current <= end) {
                const dayOfWeek = current.getDay();
                // 0=Ahad, 6=Sabtu
                if (dayOfWeek !== 0 && dayOfWeek !== 6) { 
                    days++;
                }
                current.setDate(current.getDate() + 1);
            }
            return days;
        }

        function calculateReturnDate(endDate) {
            let end = new Date(endDate);
            if (isNaN(end)) return 'N/A';
            
            // Perlu menggunakan tarikh esok pada waktu midnight (00:00:00)
            let nextDay = new Date(endDate + 'T00:00:00'); 
            nextDay.setDate(nextDay.getDate() + 1);

            while (true) {
                const dayOfWeek = nextDay.getDay();
                // 0=Ahad, 6=Sabtu. 1=Isnin hingga 5=Jumaat.
                if (dayOfWeek !== 0 && dayOfWeek !== 6) { 
                    const year = nextDay.getFullYear();
                    const month = String(nextDay.getMonth() + 1).padStart(2, '0');
                    const day = String(nextDay.getDate()).padStart(2, '0');
                    // Pulangkan format YYYY-MM-DD
                    return `${year}-${month}-${day}`;
                }
                nextDay.setDate(nextDay.getDate() + 1);
            }
        }

        function updateDurationAndReturnDate() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const returnDateDisplay = document.getElementById('return_date_display');

            const startDate = startDateInput.value;
            const endDate = endDateInput.value;

            if (startDate && endDate) {
                const days = countWorkingDays(startDate, endDate);
                const returnDate = calculateReturnDate(endDate);
                
                // Format tarikh kembali untuk paparan pengguna (DD/MM/YYYY)
                const dateParts = returnDate.split('-');
                const formattedReturnDate = `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`;


                returnDateDisplay.innerHTML = `Return to Work Date: <strong>${formattedReturnDate}</strong>`;

            } else {
                returnDateDisplay.innerHTML = `Return to Work Date: <strong>Please select a date</strong>`;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');

            startDateInput.addEventListener('change', updateDurationAndReturnDate);
            endDateInput.addEventListener('change', updateDurationAndReturnDate);
            
            // Panggil sekali untuk menetapkan paparan awal (jika sticky form digunakan)
            updateDurationAndReturnDate();
        });
    </script>
</head>

<body>
    <div class="leave-form-container">

        <div class="header-title">
            <h2>Annual Leave Application</h2>
            <p>Please fill out the form below. Include supporting documents **if any** (Optional).</p> 
        </div>

        <?php
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        }
        ?>

        <div class="leave-summary">
            <div class="summary-box">
                <p>Total Maximum Entitlement</p>
                <strong><?php echo $MAX_MEDICAL_LEAVE; ?> days</strong>
            </div>
            <div class="summary-box balance-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_7.php" enctype="multipart/form-data">

            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <div class="form-group">
                <label for="start_date">Start Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="end_date">End Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>">
            </div>

            <div class="return-date-info" id="return_date_display">
                Return to Work Date: <strong>Please select a date</strong>
            </div>

            <div class="form-group">
                <label for="current_address">Address During Leave: <span style="color: red;">*</span></label>
                <textarea id="current_address" name="current_address" rows="3" placeholder="Your full address during leave..." required><?php echo isset($_POST['current_address']) ? htmlspecialchars($_POST['current_address']) : ''; ?></textarea>
            </div>

            <div class="form-group">
                <label for="phone_number">Phone Number During Leave: <span style="color: red;">*</span></label>
                <input type="text" id="phone_number" name="phone_number" placeholder="Example: 012-3456789" required value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="reason">Reason for Application: <span style="color: red;">*</span></label>
                <textarea id="reason" name="reason" rows="4" placeholder="Example: Leave for rest/personal activities..." required><?php echo isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : ''; ?></textarea>
            </div>

            <div class="form-group">
                <label for="support_document">Upload Supporting Document: <span style="color: red; font-weight: 700;">*Optional</span></label> 
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png">
                <small style="color: #777;">*Only PDF, JPEG, and PNG files (Max 5MB) are allowed.*</small>
            </div>

            <button type="submit" name="apply_leave" class="btn-submit">Submit Application</button>
        </form>

        <div class="back-link">
            <a href="page_6.php">Return to Leave Dashboard</a>
        </div>
    </div>
</body>

</html>