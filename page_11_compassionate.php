<?php
// page_11_compassionate.php - Borang Permohonan Cuti Ihsan (Compassionate Leave)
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
$MAX_COMPASSIONATE_LEAVE = 3; // Tetapkan Kelayakan Maksimum Cuti Ihsan (Contoh: 5 hari bekerja)
$leave_type = 'Compassionate Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---'; // Nilai awal untuk Tarikh Kembali

// ✅ PEMBETULAN: Isytiharkan $reason di awal skrip untuk mengelakkan ralat "Undefined variable"
$reason = ''; 

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


// --- FUNGSI-FUNGSI BANTUAN DIKEKALKAN ---

// Fungsi untuk mengira hari bekerja (Isnin-Jumaat)
function count_working_days($start, $end)
{
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    $days = 0;
    while ($start_ts <= $end_ts) {
        $day_of_week = date('N', $start_ts); // 1 (Isnin) hingga 7 (Ahad)
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            $days++;
        }
        $start_ts = strtotime('+1 day', $start_ts);
    }
    return $days;
}

// Fungsi untuk mengira Tarikh Kembali Bertugas (Sehari Selepas Cuti Berakhir)
function calculate_return_date($end_date)
{
    if (empty($end_date)) return '---';

    // Mulakan dari hari selepas cuti tamat
    $return_ts = strtotime('+1 day', strtotime($end_date));

    // Cari hari bekerja seterusnya (Isnin hingga Jumaat)
    while (true) {
        $day_of_week = date('N', $return_ts);
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            // Hari bekerja dijumpai
            return date('Y-m-d', $return_ts);
        }
        // Maju ke hari seterusnya
        $return_ts = strtotime('+1 day', $return_ts);
    }
}


// 2. Dapatkan Baki Cuti Ihsan
$balance_sql = "SELECT compassionate_leave_balance FROM leave_balances WHERE employee_id = ?";
$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId);
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    // Gunakan nilai dari pangkalan data
    $current_balance = $balance_result->fetch_assoc()['compassionate_leave_balance'];
} else {
    // Jika tiada rekod, anggap baki adalah maksimum kelayakan (bergantung polisi syarikat)
    $current_balance = $MAX_COMPASSIONATE_LEAVE; 
}
$stmt_balance->close();


// 3. PROSES BORANG PERMOHONAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave'])) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    
    // Ambil nilai yang dihantar dari borang. Jika gagal, ia akan dipaparkan semula di bawah.
    $reason = $_POST['reason'] ?? 'Death of a Family Member';
    
    $document_filename = NULL;
    
    // ✅ DATA BORANG BAHARU
    $temp_address = $_POST['temp_address'] ?? NULL;
    $contact_number = $_POST['contact_number'] ?? NULL;

    $days_requested = count_working_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date($end_date); // Kira Tarikh Kembali

    // PENGESAHAN
    if (empty($start_date) || empty($end_date)) {
        $message = "Please complete the Start Date and End Date.";
        $message_type = 'error';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $message = "Start Date cannot be after End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0) {
        $message = "The application must cover at least 1 working day.";
        $message_type = 'error';
    } elseif ($days_requested > $current_balance) {
        // Guna $current_balance yang diambil dari DB
        $message = "Compassionate Leave balance is insufficient. Your balance is {$current_balance} days.";
        $message_type = 'error';
    }
    // **PERUBAHAN WAJIB FAIL**: Pengesahan Muat Naik Dokumen
    elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] === UPLOAD_ERR_NO_FILE) {
        $message = "Supporting document (e.g., Death Certificate) is mandatory for Compassionate Leave application.";
        $message_type = 'error';
    }
    // PENGESAHAN: No. Telefon Wajib
    elseif (empty($contact_number)) {
        $message = "Contact Number During Leave is mandatory.";
        $message_type = 'error';
    }
    
    if (empty($message_type)) {
        // 4. PROSES MUAT NAIK FAIL (Kini WAJIB dijalankan)
        if (isset($_FILES['support_document']) && $_FILES['support_document']['error'] === 0) {
            
            $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
            // Tambah semakan ini jika menggunakan fungsi `mime_content_type` pada fail yang dimuat naik.
            // Jika ia menyebabkan isu pada persekitaran anda, anda mungkin perlu mengalihkannya.
            if (file_exists($_FILES['support_document']['tmp_name'])) {
                $file_mimetype = mime_content_type($_FILES['support_document']['tmp_name']);
            } else {
                $file_mimetype = null; // Tidak dapat tentukan, anggap ralat
            }
            
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file_mimetype, $allowed_types) || $_FILES['support_document']['size'] > $max_size) {
                $message = "File type not allowed or size exceeds 5MB.";
                $message_type = 'error';
            } else {
                // Bina nama fail yang unik
                $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
                $document_filename = $employeeId . '_Compassion_' . time() . '.' . $ext;
                $target_file = $upload_dir . $document_filename;

                if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                    $message = "File upload error. Please try again.";
                    $message_type = 'error';
                    $document_filename = NULL;
                }
            }
        } 
        // **PERUBAHAN WAJIB FAIL**: Jika muat naik fail gagal atau mesej ralat telah ditetapkan dalam proses muat naik, tetapkan semula $message_type
        // Walaupun kita sudah semak di atas, kita semak semula untuk ralat pemprosesan file.
        // Jika `$document_filename` masih `NULL` selepas cubaan muat naik, ini juga adalah ralat, tetapi ini hanya berlaku jika ralat lain berlaku dalam `move_uploaded_file`.
        // Kami biarkan logik ralat muat naik yang sedia ada mencukupi.
    }

    // 5. HANTAR KE DATABASE (Hanya jika tiada ralat)
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');
        
        // INSERT statement
        $insert_sql = "INSERT INTO leave_applications (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, return_date, temp_address, phone_number) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; 

        $stmt_insert = $conn->prepare($insert_sql);
        
        // PARAMETER BINDING
        // **PERUBAHAN WAJIB FAIL**: Pastikan $document_filename tidak NULL di sini
        $stmt_insert->bind_param("sssdssssssss", 
            $employeeId, $start_date, $end_date, $days_requested, $leave_type, $reason, 
            $document_filename, $status, $applied_on, $return_to_work_date, $temp_address, $contact_number // Pembetulan: $phone_number kepada $contact_number
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            $conn->close();
            header("Location: page_6.php?alert=" . urlencode("Compassionate Leave Application for {$days_requested} days has been successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database Error: Failed to process request. Please check column name: " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

if ($conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Compassionate Leave</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS dikekalkan, tiada perubahan diperlukan */
        :root {
            /* Warna Compassionate Leave (Kelabu/Neutral) */
            --primary-color: #495057; 
            /* Kelabu Gelap */
            --accent-color: #3e444a;
            /* Kelabu lebih gelap (Untuk Hover/Focus) */
            --bg-color: #f0f4f8;
            /* Light Grey Blue (Latar Belakang) */
            --card-color: #fff;
            /* White (Kad Borang) */
            --error-color: #721c24; 
            /* Merah Tua */
            /* Warna Khusus Baki Cuti Ihsan */
            --balance-bg: #f7f7f7; 
            /* Kelabu muda */
            --balance-text: #495057;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #b6b5b3ff;
            margin: 0;
            padding: 20px;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        /* 2. KAD UTAMA (BORANG) */
        .leave-form-container {
            width: 100%;
            max-width: 600px;
            background-color: var(--card-color);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-top: 50px;
            border: 1px solid #e0e6ed;
        }

        /* 3. TAJUK */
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

        /* 4. PAPARAN RINGKASAN CUTI */
        .balance-info {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 30px;
            padding: 0 !important;
            background-color: transparent !important;
        }

        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            background-color: var(--balance-bg);
            color: var(--balance-text);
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
            display: block; 
            margin-top: 3px;
        }
        
        /* 5. ELEMEN BORANG */
        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 1rem;
        }

        input[type="date"],
        input[type="file"],
        input[type="tel"],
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

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--primary-color); 
            box-shadow: 0 0 0 3px rgba(73, 80, 87, 0.3); /* Kelabu gelap focus shadow */
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        /* 6. TARIKH KEMBALI BERTUGAS */
        #return_date_display {
            display: block !important;
            text-align: center !important;
            padding: 18px !important;
            margin-bottom: 25px;
            border-radius: 12px !important;
            background-color: #e6e9eb !important; /* Light Grey Background */
            border: 1px solid #c8d7e6 !important;
            color: var(--primary-color) !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            font-size: 1.2rem !important;
        }

        #return_date_display::before {
            content: "Date of Return to Work: ";
            font-weight: 500;
            color: #6c757d;
            display: inline !important;
        }
        
        /* 7. BUTANG HANTAR */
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
            box-shadow: 0 5px 15px rgba(73, 80, 87, 0.3);
            margin-top: 30px;
        }

        .btn-submit:hover:not(:disabled) {
            background-color: var(--accent-color);
            box-shadow: 0 7px 20px rgba(73, 80, 87, 0.4);
        }
        
        /* 8. MESEJ MAKLUM BALAS */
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

        /* 9. PAUTAN KEMBALI */
        .back-link {
            display: block;
            text-align: center;
            margin-top: 30px;
            font-size: 0.95rem;
        }

        .back-link a {
            color: #6c757d; 
            text-decoration: none;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .back-link a:hover {
            text-decoration: none;
            background-color: rgba(73, 80, 87, 0.05);
        }
    </style>
</head>

<body>
    <div class="leave-form-container">
        <div class="header-title">
            <h2>Compassionate Leave Application</h2>
            <p>Please attach the Death Certificate as a mandatory supporting document.</p>
        </div>

        <?php
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        }
        ?>

        <div class="balance-info">
            <div class="summary-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_COMPASSIONATE_LEAVE; ?> days</strong>
            </div>
            <div class="summary-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_11_compassionate.php" enctype="multipart/form-data">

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
                <label>Return to Work Date (Working Day):</label>
                <div id="return_date_display">
                    <?php echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select a date'; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_number">Phone Number During Leave: <span style="color: red;">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" required placeholder="Example: 012-3456789">
            </div>

            <div class="form-group">
                <label for="temp_address">Address During Leave:</label>
                <textarea id="temp_address" name="temp_address" rows="3" placeholder="Your full address during leave..."></textarea>
            </div>

            <div class="form-group">
                <label for="reason">Reason for Application (Family Member): <span style="color: red;">*Mandatory</span></label>
                <textarea id="reason" name="reason" rows="4" placeholder="Example: Death of grandfather/grandmother/siblings" required><?php echo htmlspecialchars($reason); ?></textarea>
            </div>

            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Death Certificate): <span style="color: red;">*</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required>
                <small style="color: #777;">*Only PDF, JPEG, PNG files (Max 5MB) are allowed.</small>
            </div>

            <button type="submit" name="apply_leave" class="btn-submit">Submit Application</button>
        </form>

        <div class="back-link">
            <a href="page_6.php">Return to Leave Dashboard</a>
        </div>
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

        // Cari hari bekerja seterusnya (Isnin hingga Jumaat)
        while (true) {
            let day_of_week = return_date.getDay(); // 0=Ahad, 1=Isnin, ..., 6=Sabtu
            if (day_of_week >= 1 && day_of_week <= 5) { 
                const day = String(return_date.getDate()).padStart(2, '0');
                const month = String(return_date.getMonth() + 1).padStart(2, '0');
                const year = return_date.getFullYear();
                return `${day}/${month}/${year}`;
            }
            return_date.setDate(return_date.getDate() + 1);
        }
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