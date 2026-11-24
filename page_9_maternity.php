<?php
// page_9_maternity.php - Borang Permohonan Cuti Bersalin (Maternity Leave)
session_start();

// Gantikan dengan nama fail sambungan DB yang betul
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
$MAX_MATERNITY_LEAVE = 98; // Tetapkan Kelayakan Maksimum Cuti Bersalin (Contoh: 98 hari)
$leave_type = 'Maternity Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---';

// Had Maksimum Permohonan Cuti Bersalin Seumur Hidup
$MAX_APPLICATION_COUNT = 4; // <--- HAD BARU DITETAPKAN

// Pastikan direktori muat naik wujud dan boleh ditulis
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


// --- FUNGSI-FUNGSI BANTUAN ---

// PENTING: Cuti Bersalin lazimnya dikira hari KALENDAR.
function count_calendar_days($start, $end)
{
    if (empty($start) || empty($end)) {
        return 0;
    }
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    if ($start_ts > $end_ts) {
        return 0;
    }
    // Mengira SEMUA HARI, termasuk hari tamat
    $days = floor(($end_ts - $start_ts) / (60 * 60 * 24)) + 1; 
    return $days;
}

function calculate_return_date($end_date)
{
    // Fungsi ini kekal OK, ia mencari HARI BEKERJA pertama selepas cuti.
    if (empty($end_date)) return '---';

    $return_ts = strtotime('+1 day', strtotime($end_date));

    while (true) {
        $day_of_week = date('N', $return_ts); // 1 (Isnin) hingga 7 (Ahad)
        if ($day_of_week >= 1 && $day_of_week <= 5) { // Isnin hingga Jumaat
            return date('Y-m-d', $return_ts);
        }
        $return_ts = strtotime('+1 day', $return_ts);
    }
}


// 2. Dapatkan Jantina, Status Perkahwinan dan Baki Cuti Bersalin
$details_sql = "
    SELECT 
        lb.maternity_leave_balance,
        u.gender,
        u.marital_status
    FROM leave_balances lb
    JOIN auth_credentials ac ON lb.employee_id = ac.employee_id 
    JOIN users u ON ac.email = u.email 
    WHERE lb.employee_id = ?
";
$stmt_details = $conn->prepare($details_sql);
$stmt_details->bind_param("s", $employeeId);
$stmt_details->execute();
$details_result = $stmt_details->get_result();
$user_details = $details_result->fetch_assoc();
$stmt_details->close();

if ($user_details) {
    $current_balance = $user_details['maternity_leave_balance'];
    $user_gender = $user_details['gender'];
    $user_marital_status = $user_details['marital_status']; 
} else {
    $user_gender = 'Unknown';
    $user_marital_status = 'Unknown';
}

// --- KIRAAN BARU: KIRA JUMLAH PERMOHONAN MATERNITY LEAVE YANG DILULUSKAN/DIAMBIL ---
$count_sql = "
    SELECT COUNT(*) AS total_approved_maternity
    FROM leave_applications
    WHERE employee_id = ? AND leave_type = 'Maternity Leave' AND (status = 'Approved' OR status = 'Taken')
";
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param("s", $employeeId);
$stmt_count->execute();
$count_result = $stmt_count->get_result();
$approved_count_data = $count_result->fetch_assoc();
$stmt_count->close();
// Pastikan $conn belum ditutup
if (isset($conn) && $conn->ping()) {
    $total_approved_maternity = $approved_count_data['total_approved_maternity'] ?? 0;
} else {
    $total_approved_maternity = 99; // Default tinggi jika gagal kiraan DB
}


// Semak sama ada pengguna wanita DAN SUDAH BERKAHWIN
$is_female = (isset($user_gender) && $user_gender === 'Female');
$is_married = (isset($user_marital_status) && $user_marital_status === 'Married');
// SEMAKAN HAD BARU
$is_within_limit = ($total_approved_maternity < $MAX_APPLICATION_COUNT); 

// Jika bukan wanita ATAU belum berkahwin ATAU telah mencapai had, tamatkan proses
if (!$is_female) {
    $message = "Sorry, you are not eligible to apply for Maternity Leave. Only female employees are allowed.";
    $message_type = 'error';
} elseif (!$is_married) {
    $message = "Sorry, you are not eligible to apply for Maternity Leave. Eligibility is limited to female employees with the status of Married.";
    $message_type = 'error';
} elseif (!$is_within_limit) { // <--- SEMAKAN HAD BAHARU
    $message = "Sorry, you are not eligible to apply for Maternity Leave. You have already utilized the maximum limit of **{$MAX_APPLICATION_COUNT} times**.";
    $message_type = 'error';
}


// 3. PROSES BORANG PERMOHONAN
// Hanya benarkan POST jika melepasi ketiga-tiga kelayakan (Wanita, Berkahwin & Belum Mencapai Had)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave']) && $is_female && $is_married && $is_within_limit) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $reason = $_POST['reason'] ?? 'Maternity Leave';
    $document_filename = NULL;

    // DATA BORANG BAHARU
    $temp_address = $_POST['temp_address'] ?? NULL;
    $contact_number = $_POST['contact_number'] ?? NULL;

    // PENTING: Gunakan fungsi kira hari kalendar yang telah diubah
    $days_requested = count_calendar_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date($end_date); // Kira Tarikh Kembali

    // PENGESAHAN (VALIDATION)
    if (empty($start_date) || empty($end_date)) {
        $message = "Please complete the Start Date and End Date.";
        $message_type = 'error';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $message = "The Start Date cannot be after the End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0) {
        // Semakan days_requested berdasarkan hari kalendar
        $message = "The application must cover at least 1 calendar day.";
        $message_type = 'error';
    } elseif ($days_requested > $current_balance) {
        $message = "Maternity Leave balance is insufficient. Your remaining balance is... {$current_balance} days.";
        $message_type = 'error';
    } 
    // ✅ PENGESAHAN FAIL DOKUMEN WAJIB
    elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] !== 0) {
        $message = "Supporting Documents (Doctor's Letter/Birth Certificate) are **MANDATORY** to upload.";
        $message_type = 'error';
    }
    // PENGESAHAN: No. Telefon Wajib
    elseif (empty($contact_number)) {
        $message = "Contact Number During Leave is mandatory.";
        $message_type = 'error';
    }


    if (empty($message_type)) {
        // 4. PROSES MUAT NAIK FAIL (Kini pasti ada fail jika validation lulus)
        if (isset($_FILES['support_document']) && $_FILES['support_document']['error'] === 0) {

            $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
            $file_mimetype = mime_content_type($_FILES['support_document']['tmp_name']);
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file_mimetype, $allowed_types)) {
                $message = "File type not allowed. Only PDF, JPEG, or PNG.";
                $message_type = 'error';
            } elseif ($_FILES['support_document']['size'] > $max_size) {
                $message = "File size exceeds 5MB.";
                $message_type = 'error';
            } else {
                // Bina nama fail yang unik
                $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
                $document_filename = $employeeId . '_Maternity_' . time() . '.' . $ext;
                $target_file = $upload_dir . $document_filename;

                if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                    $message = "File upload error. Please try again.";
                    $message_type = 'error';
                    $document_filename = NULL;
                }
            }
        } else {
             $message = "File upload error. Please ensure that the supporting document file is uploaded.";
             $message_type = 'error';
        }
    }

    // 5. HANTAR KE DATABASE (Hanya jika tiada ralat)
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');

        $insert_sql = "INSERT INTO leave_applications (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, return_date, temp_address, phone_number) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt_insert = $conn->prepare($insert_sql);

        // Binding: s s s d s s s s s s s s (12 huruf)
        $stmt_insert->bind_param(
            "sssdssssssss",
            $employeeId,
            $start_date,
            $end_date,
            $days_requested,
            $leave_type,
            $reason,
            $document_filename,
            $status,
            $applied_on,
            $return_to_work_date,
            $temp_address,
            $contact_number
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            $conn->close();
            header("Location: page_6.php?alert=" . urlencode("Maternity Leave Application for {$days_requested} days has been successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database Error: Failed to process request. Please check column name: " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

// Hanya tutup sambungan jika belum ditutup selepas redirect
if (isset($conn) && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Maternity Leave</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        /* CSS yang lain dikekalkan... */
        :root {
            /* Warna Maternity Leave (Pink/Magenta) */
            --primary-color: #880e4f;
            /* Deep Magenta/Maroon (Teks & Butang Utama) */
            --accent-color: #d81b60;
            /* Pink (Untuk Focus/Aksen) */
            --bg-color: #f0f4f8;
            /* Light Grey Blue (Latar Belakang) */
            --card-color: #fff;
            /* White (Kad Borang) */
            --success-color: #4CAF50;
            /* Hijau Standard untuk Success/Return Date */
            --error-color: #721c24;
            /* Merah Tua */
            /* Warna Khusus Baki Cuti Bersalin */
            --balance-bg: #fce4ec;
            /* Light Pink */
            --balance-text: #880e4f;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fcd5e9ff;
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
            /* Kesan Soft Shadow (Neumorphism ringkas) */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1),
                0 4px 6px rgba(0, 0, 0, 0.05);
            margin-top: 50px;
            border: 1px solid #e0e6ed;
        }

        /* Gaya apabila borang dilumpuhkan */
        .leave-form-container.disabled {
            opacity: 0.6;
            /* pointer-events: none; - Dibuang untuk membenarkan link "Kembali" diklik */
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

        /* 4. PAPARAN RINGKASAN CUTI (Disamakan dengan page_7/8.php) */
        .balance-info {
            display: flex;
            justify-content: space-between;
            gap: 10px; /* Diubah kepada 10px untuk 3 kotak */
            margin-bottom: 30px;
            padding: 0 !important;
            background-color: transparent !important;
        }

        .summary-box {
            flex: 1;
            padding: 15px 5px; /* Padding dikurangkan */
            border-radius: 12px;
            text-align: center;
            /* Gaya Kad Neumorphism Ringan */
            background-color: var(--bg-color);
            box-shadow: inset 3px 3px 6px #d1d9e6, inset -3px -3px 6px var(--card-color);
        }

        /* Styling spesifik untuk kotak Kelayakan dan Baki (Menggunakan warna Maternity) */
        .balance-info>div {
            /* Apply to all boxes within balance-info */
            background-color: var(--balance-bg);
            color: var(--balance-text);
            box-shadow: 3px 3px 8px rgba(0, 0, 0, 0.05);
        }

        .balance-info p {
            /* Gaya P di dalam summary box */
            font-size: 0.75rem; /* Saiz Font dikurangkan untuk muat 3 kotak */
            color: #555;
            margin-bottom: 5px;
        }

        .balance-info strong {
            font-size: 1.2rem; /* Saiz Font dikurangkan untuk muat 3 kotak */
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
            color: var(--primary-color);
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

        input[type="date"]:focus,
        input[type="file"]:focus,
        input[type="tel"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(216, 27, 96, 0.3);
            /* Ringan focus glow Pink */
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* 6. TARIKH KEMBALI BERTUGAS (Hijau Standard) */
        #return_date_display {
            display: block !important;
            text-align: center !important;
            padding: 18px !important;
            margin-bottom: 25px;
            border-radius: 12px !important;
            background-color: #e8f5e9 !important;
            /* Light Green Background */
            border: 1px solid #c8e6c9 !important;
            color: var(--success-color) !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            font-size: 1.2rem !important;
        }

        #return_date_display::before {
            content: "Date of Return to Work: ";
            font-weight: 500;
            color: var(--success-color);
            display: inline !important;
        }

        /* 7. BUTANG HANTAR */
        .btn-submit {
            width: 100%;
            padding: 15px;
            background-color: var(--primary-color);
            /* Deep Magenta */
            color: var(--card-color);
            border: none;
            border-radius: 10px;
            font-size: 1.15rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.1s;
            box-shadow: 0 5px 15px rgba(136, 14, 79, 0.3);
            margin-top: 30px;
        }

        .btn-submit:hover:not(:disabled) {
            background-color: #5d0735;
            box-shadow: 0 7px 20px rgba(136, 14, 79, 0.4);
        }

        .btn-submit:disabled {
            background-color: #ccc;
            color: #666;
            cursor: not-allowed;
            box-shadow: none;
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
            color: #3f51b5;
            /* Biru standard */
            text-decoration: none;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .back-link a:hover {
            text-decoration: none;
            background-color: rgba(63, 81, 181, 0.05);
        }
    </style>
</head>

<body>
    <div class="leave-form-container <?php echo ((!$is_female || !$is_married || !$is_within_limit) && empty($message)) ? 'disabled' : ''; ?>">

        <div class="header-title">
            <h2>Maternity Leave Application</h2>
            <p>Please MUST upload supporting documents (Doctor's Letter/Birth Certificate).</p>
        </div>

        <?php
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        }
        ?>

        <div class="balance-info">
            <div class="summary-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_MATERNITY_LEAVE; ?> days</strong>
            </div>
            <div class="summary-box">
                <p>Application Limit (Lifetime):</p>
                <strong><?php echo $total_approved_maternity; ?> / <?php echo $MAX_APPLICATION_COUNT; ?> times</strong>
            </div>
            <div class="summary-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_9_maternity.php" enctype="multipart/form-data">

            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <?php $input_disabled = ($is_female && $is_married && $is_within_limit) ? '' : 'disabled'; ?>

            <div class="form-group">
                <label for="start_date">Start Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required onchange="calculateReturnDate()" <?php echo $input_disabled; ?>>
            </div>

            <div class="form-group">
                <label for="end_date">End Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required onchange="calculateReturnDate()" <?php echo $input_disabled; ?>>
            </div>

            <div class="form-group">
                <label>Return to Work Date (Working Day):</label>
                <div id="return_date_display">
                    <?php echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select a date'; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_number">Phone Number During Leave: <span style="color: red;">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" required placeholder="Example: 012-3456789" <?php echo $input_disabled; ?>>
            </div>

            <div class="form-group">
                <label for="temp_address">Address During Leave:</label>
                <textarea id="temp_address" name="temp_address" rows="3" placeholder="Your full address during leave..." <?php echo $input_disabled; ?>></textarea>
            </div>


            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Doctor's Letter/Birth Certificate): <span style="color: red;">*Mandatory</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required <?php echo $input_disabled; ?>> 
                <small style="color: #777;">*Only PDF, JPEG, PNG files (Max 5MB) are allowed.</small>
            </div>

            <div class="form-group">
                <label for="reason">Reason for Application (Optional):</label>
                <textarea id="reason" name="reason" rows="4" placeholder="Example: Birth of a child..." <?php echo $input_disabled; ?>></textarea>
            </div>

            <button type="submit" name="apply_leave" class="btn-submit" <?php echo $input_disabled; ?>>Submit Application</button>
        </form>

        <div class="back-link">
            <a href="page_6.php">Return to Leave Dashboard</a>
        </div>
    </div>
</body>

<script>
    // FUNGSI JAVASCRIPT DIKEKALKAN
    function calculateReturnDateJS(end_date_str) {
        if (!end_date_str) return 'Please select a date';

        // Menambah 'T00:00:00' untuk mengelakkan isu timezone pada tarikh tertentu
        let end_date = new Date(end_date_str + 'T00:00:00');
        if (isNaN(end_date.getTime())) return 'Please select a date';

        let return_date = new Date(end_date);
        return_date.setDate(return_date.getDate() + 1);

        while (true) {
            let day_of_week = return_date.getDay(); 
            // 0=Ahad, 1=Isnin, ..., 5=Jumaat, 6=Sabtu
            if (day_of_week >= 1 && day_of_week <= 5) { // Isnin hingga Jumaat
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