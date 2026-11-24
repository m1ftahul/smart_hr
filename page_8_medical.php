<?php
// page_8_medical.php - Borang Permohonan Cuti Sakit (Medical Leave)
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

// ✅ Tetapkan Kelayakan Maksimum Cuti Sakit (Medical Leave)
// Nilai ini bergantung kepada polisi syarikat (cth: 18 hari untuk perkhidmatan < 2 tahun)
$MAX_MEDICAL_LEAVE = 18;
$leave_type = 'Medical Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---'; // Nilai awal untuk Tarikh Kembali

// Pastikan direktori muat naik wujud dan boleh ditulis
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
        $day_of_week = date('N', $start_ts); // 1 (Isnin) hingga 7 (Ahad)
        if ($day_of_week >= 1 && $day_of_week <= 5) { // Isnin hingga Jumaat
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


// 2. Dapatkan Baki Cuti Sakit Semasa
$balance_sql = "SELECT medical_leave_balance FROM leave_balances WHERE employee_id = ?";
$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId);
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    $balance_row = $balance_result->fetch_assoc();
    $current_balance = $balance_row['medical_leave_balance'];
}
$stmt_balance->close();


// 3. PROSES BORANG PERMOHONAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave'])) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $reason = $_POST['reason'] ?? 'Sick Leave with Medical Certificate (MC)';
    $document_filename = NULL;

    // ✅ Data Borang Tambahan
    $temp_address = $_POST['temp_address'] ?? NULL;
    $contact_number = $_POST['contact_number'] ?? NULL;

    $days_requested = count_working_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date($end_date);

    // PENGESAHAN (VALIDATION)
    if (empty($start_date) || empty($end_date)) {
        $message = "Please complete the Start Date and End Date.";
        $message_type = 'error';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $message = "Start Date cannot be after End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0) {
        $message = "Application must cover at least 1 working day.";
        $message_type = 'error';
    } elseif ($days_requested > $current_balance) {
        $message = "Insufficient sick leave balance. Your balance is {$current_balance} days.";
        $message_type = 'error';
    }
    // PENGESAHAN: Dokumen sokongan (MC) adalah WAJIB untuk Cuti Sakit
    elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] !== 0) {
        $message = "Supporting documents (Sick Leave Certificate / MC) are mandatory for this application.";
        $message_type = 'error';
    }
    // PENGESAHAN: No. Telefon Wajib
    elseif (empty($contact_number)) {
        $message = "Contact Number During Leave is mandatory.";
        $message_type = 'error';
    }


    if (empty($message_type)) {
        // 4. PROSES MUAT NAIK FAIL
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
            $document_filename = $employeeId . '_MC_' . time() . '.' . $ext;
            $target_file = $upload_dir . $document_filename;

            if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                $message = "Error uploading file. Please try again.";
                $message_type = 'error';
                $document_filename = NULL;
            }
        }
    }

    // 5. HANTAR KE DATABASE (Hanya jika tiada ralat)
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');

        // ✅ INSERT statement dikemas kini dengan 3 medan baharu
        $insert_sql = "INSERT INTO leave_applications (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, temp_address, phone_number, return_date) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt_insert = $conn->prepare($insert_sql);
        // Parameter binding: sss d ssss s s s
        // UBAH: Tambah 's' untuk return_date
        // Bilangan binding yang betul: sss d ssssss = 12
        $stmt_insert->bind_param("sssdssssssss", $employeeId, $start_date, $end_date, $days_requested, $leave_type, $reason, $document_filename, $status, $applied_on, $temp_address, $phone_number, $return_to_work_date);
        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            $conn->close();
            header("Location: page_6.php?alert=" . urlencode("Sick Leave Application for {$days_requested} days has been successfully submitted with MC. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database error: Failed to process request. Error: " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

// Tutup sambungan DB
if ($conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mohon Cuti Sakit</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        /* 1. PENETAPAN ASAS DAN WARNA */
        :root {
            /* Warna Medical Leave (Gunakan Biru Navy untuk Utama, Hijau untuk Status/Success) */
            --primary-color: #1a237e;
            /* Deep Indigo (Teks & Butang Utama) */
            --accent-color: #4CAF50;
            /* Green (Untuk Focus/Aksen Medical Leave) */
            --bg-color: #f0f4f8;
            /* Light Grey Blue (Latar Belakang) */
            --card-color: #fff;
            /* White (Kad Borang) */
            --success-color: #2e7d32;
            /* Hijau Tua */
            --error-color: #721c24;
            /* Merah Tua */
            /* Warna Khusus Baki Cuti Sakit */
            --balance-bg: #e8ecf8;
            --balance-text: #1a237e;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #e7d3f8ff;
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
            /* Lebar konsisten */
            background-color: var(--card-color);
            padding: 40px;
            border-radius: 20px;
            /* Lebih bulat */
            /* Kesan Soft Shadow (Neumorphism ringkas) */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1),
                0 4px 6px rgba(0, 0, 0, 0.05);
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

        /* 4. PAPARAN RINGKASAN CUTI (Disamakan dengan page_7.php) */
        .balance-info {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 30px;
            padding: 0 !important;
            /* Override inline style */
            background-color: transparent !important;
            /* Override inline style */
        }

        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            /* Gaya Kad Neumorphism Ringan */
            background-color: var(--bg-color);
            box-shadow: inset 3px 3px 6px #d1d9e6, inset -3px -3px 6px var(--card-color);
        }

        /* Styling spesifik untuk kotak Kelayakan dan Baki */
        .balance-info>div:first-child {
            background-color: #E6E6FA;
            color: var(--balance-text);
            box-shadow: 3px 3px 8px rgba(0, 0, 0, 0.05);
            /* Shadow luar untuk menonjol */
        }

        .balance-info>div:last-child {
            background-color: #E6E6FA;
            color: var(--balance-text);
            box-shadow: 3px 3px 8px rgba(0, 0, 0, 0.05);
            /* Shadow luar untuk menonjol */
        }


        .balance-info p {
            /* Gaya P di dalam summary box */
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 5px;
        }

        .balance-info strong {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            display: block;
            /* Kekalkan display block */
            margin-top: 3px;
        }

        /* 5. ELEMEN BORANG */
        .form-group {
            margin-bottom: 25px;
            /* Lebih ruang antara kumpulan */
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
        input[type="text"],
        /* Tambah input type text jika digunakan */
        select,
        textarea {
            width: 100%;
            padding: 12px;
            /* Lebih padding */
            border: 1px solid #ddd;
            border-radius: 10px;
            /* Lebih bulat */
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
            /* Guna Hijau untuk Medical Leave Focus */
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.3);
            /* Ringan focus glow Hijau */
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* Input File Styling */
        input[type="file"] {
            padding: 12px 10px;
            background-color: #f8f8f8;
        }

        /* 6. TARIKH KEMBALI BERTUGAS */
        #return_date_display {
            /* Gaya disamakan dengan return-date-info page 7, tetapi warna Hijau */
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
            /* Saiz teks lebih besar */
        }

        #return_date_display strong {
            font-size: 1.2rem;
            color: var(--success-color) !important;
        }

        /* Menggunakan ::before untuk kekalkan format page 7 */
        #return_date_display::before {
            content: "Date of Return to Work: ";
            font-weight: 500;
            color: var(--success-color);
            display: inline !important;
        }

        /* Override style untuk memastikan ia kembali ke gaya asal jika '---' */
        .form-group>label+.balance-info {
            /* Menguruskan tajuk 'Expected Return Date' */
            /* Mengeluarkan inline style asal yang tidak digunakan */
            font-size: 1rem;
            text-align: left;
            padding: 0;
            margin-bottom: 8px;
            display: block;
        }

        .form-group>label {
            margin-bottom: 8px;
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
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
            margin-top: 30px;
            /* Jarak konsisten */
        }

        .btn-submit:hover {
            background-color: #0d123d;
            box-shadow: 0 7px 20px rgba(26, 35, 126, 0.4);
        }

        .btn-submit:active {
            transform: translateY(1px);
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
</head>

<body>
    <div class="leave-form-container">

        <div class="header-title">
            <h2>Medical Leave Application</h2>
            <p>Please ensure you upload the Medical Certificate (MC).</p>
        </div>

        <?php
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        }
        ?>

        <div class="balance-info">
            <div class="summary-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_MEDICAL_LEAVE; ?> days</strong>
            </div>
            <div class="summary-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_8_medical.php" enctype="multipart/form-data">

            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <div class="form-group">
                <label for="start_date">Start Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required onchange="calculateReturnDate()">
            </div>

            <div class="form-group">
                <label for="end_date">End Date of Leave: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required onchange="calculateReturnDate()">
            </div>

            <div class="form-group">
                <label>Return to Work Date (Working Day):</label>
                <div id="return_date_display">
                    <?php
                    // Logik PHP dipaparkan sekali semasa muat semula, selebihnya dikendalikan JS
                    echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select a date';
                    ?>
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
                <label for="reason">Reason for Application (Optional):</label>
                <textarea id="reason" name="reason" rows="4" placeholder="Example: Fever, food poisoning..."></textarea>
            </div>

            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Medical Certificate / MC): <span style="color: red;">*Mandatory*</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required>
                <small style="color: #777;">*Only PDF, JPEG, and PNG files (Max 5MB) are allowed.*</small>
            </div>

            <button type="submit" name="apply_leave" class="btn-submit">Submit Application</button>
        </form>

        <div class="back-link">
            <a href="page_6.php">Return to Leave Dashboard</a>
        </div>
    </div>
</body>

<script>
    function calculateReturnDateJS(end_date_str) {
        if (!end_date_str) return 'Please select a date';

        // Tarikh JavaScript perlu diisi sebagai YYYY-MM-DD
        let end_date = new Date(end_date_str + 'T00:00:00'); // Elak masalah timezone
        if (isNaN(end_date.getTime())) return 'Please select a date';

        let return_date = new Date(end_date);
        return_date.setDate(return_date.getDate() + 1); // Bermula dari hari selepas cuti tamat

        // Cari hari bekerja seterusnya
        while (true) {
            let day_of_week = return_date.getDay(); // 0=Ahad, 1=Isnin, ..., 6=Sabtu
            if (day_of_week >= 1 && day_of_week <= 5) { // Isnin hingga Jumaat
                // Hari bekerja dijumpai
                const day = String(return_date.getDate()).padStart(2, '0');
                const month = String(return_date.getMonth() + 1).padStart(2, '0');
                const year = return_date.getFullYear();
                return `${day}/${month}/${year}`;
            }
            return_date.setDate(return_date.getDate() + 1); // Maju ke hari seterusnya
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

    // Panggil sekali apabila halaman dimuatkan
    document.addEventListener('DOMContentLoaded', calculateReturnDate);
</script>

</html>