<?php
// page_6.php - Sejarah Cuti Pekerja (Dashboard)
session_start();

// Gantikan dengan nama fail sambungan DB yang betul: 'db_settings.php'
include 'db_settings.php';

// 1. PENGESAHAN KESELAMATAN (HANYA UNTUK PENGGUNA YANG LOG MASUK)
// ✅ PEMBETULAN: Semak Employee ID dari sesi, bukan user_id.
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}

// ✅ PEMBETULAN KRITIKAL 1: Guna Employee ID dari sesi
$employeeId = $_SESSION['employee_id_session']; // ID Pekerja semasa (String)

// Nilai Piawai (Default/Initial Values) - KEKAL
$DEFAULT_ANNUAL = 21;
$DEFAULT_MEDICAL = 18;
$DEFAULT_MATERNITY = 98;
$DEFAULT_PATERNITY = 7;
$DEFAULT_COMPASSIONATE = 3;
$DEFAULT_HAJJ = 40;
$DEFAULT_HOSPITALIZATION = 60;

// Set nilai awal kepada piawai - KEKAL
$annual_leave_balance = $DEFAULT_ANNUAL;
$medical_leave_balance = $DEFAULT_MEDICAL;
$maternity_leave_balance = $DEFAULT_MATERNITY;
$paternity_leave_balance = $DEFAULT_PATERNITY;
$compassionate_leave_balance = $DEFAULT_COMPASSIONATE;
$hajj_leave_balance = $DEFAULT_HAJJ;
$hospitalization_leave_balance = $DEFAULT_HOSPITALIZATION;


// --- 2. Dapatkan SEMUA baki cuti dari database (Leave Balances) ---
// ✅ PEMBETULAN 2: Query kini mencari employee_id (Baris ~43)
$balance_sql = "SELECT annual_leave_balance, medical_leave_balance, maternity_leave_balance, 
                        paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, 
                        hospitalization_leave_balance 
                  FROM leave_balances 
                  WHERE employee_id = ?"; // ✅ UBAH: leave_balances guna employee_id

$stmt_balance = $conn->prepare($balance_sql);
$stmt_balance->bind_param("s", $employeeId); // ✅ UBAH: Guna 's' untuk string Employee ID
$stmt_balance->execute();
$balance_result = $stmt_balance->get_result();

if ($balance_result->num_rows > 0) {
    // Rekod wujud: Ambil baki sedia ada - KEKAL
    $balance_row = $balance_result->fetch_assoc();
    $annual_leave_balance = $balance_row['annual_leave_balance'];
    $medical_leave_balance = $balance_row['medical_leave_balance'];
    $maternity_leave_balance = $balance_row['maternity_leave_balance'];
    $paternity_leave_balance = $balance_row['paternity_leave_balance'];
    $compassionate_leave_balance = $balance_row['compassionate_leave_balance'];
    $hajj_leave_balance = $balance_row['hajj_leave_balance'];
    $hospitalization_leave_balance = $balance_row['hospitalization_leave_balance'];
} else {
    // FIX: Rekod TIDAK wujud (Pekerja baharu): Masukkan nilai piawai
    // ✅ PEMBETULAN 3: INSERT guna employee_id
    $insert_sql = "INSERT INTO leave_balances (employee_id, annual_leave_balance, medical_leave_balance, 
                    maternity_leave_balance, paternity_leave_balance, compassionate_leave_balance, 
                    hajj_leave_balance, hospitalization_leave_balance) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"; // ✅ UBAH: leave_balances guna employee_id

    $stmt_insert = $conn->prepare($insert_sql);
    $stmt_insert->bind_param(
        "sddddddd", // ✅ UBAH: 's' untuk Employee ID (String)
        $employeeId, // ✅ Guna employeeId
        $DEFAULT_ANNUAL,
        $DEFAULT_MEDICAL,
        $DEFAULT_MATERNITY,
        $DEFAULT_PATERNITY,
        $DEFAULT_COMPASSIONATE,
        $DEFAULT_HAJJ,
        $DEFAULT_HOSPITALIZATION
    );

    if (isset($stmt_insert)) {
        $stmt_insert->execute();
        $stmt_insert->close();
    }
}
$stmt_balance->close();


// --- 3. Dapatkan semua permohonan cuti dari database (Leave History) ---
// ✅ PENTING: TAMBAH applied_on ke dalam SELECT
$applications_sql = "SELECT id, start_date, end_date, duration, leave_type, reason, status, applied_on, phone_number 
                     FROM leave_applications 
                     WHERE employee_id = ? 
                     ORDER BY applied_on DESC"; // ✅ TAMBAH applied_on

$stmt_applications = $conn->prepare($applications_sql);
$stmt_applications->bind_param("s", $employeeId); // ✅ UBAH: Guna 's'
$stmt_applications->execute();
$applications_result = $stmt_applications->get_result();
$stmt_applications->close();

// --- 4. Ambil Nama Penuh Pengguna ---
// ✅ PEMBETULAN 5: Mencari nama guna employee_id
$user_name = "Pekerja"; // Lalai
$name_sql = "SELECT u.first_name, u.last_name 
             FROM users u JOIN auth_credentials ac ON u.email = ac.email
             WHERE ac.employee_id = ?";

$stmt_name = $conn->prepare($name_sql);
$stmt_name->bind_param("s", $employeeId); // ✅ UBAH: Guna 's'
$stmt_name->execute();
$name_result = $stmt_name->get_result();

if ($name_result->num_rows > 0) {
    $name_row = $name_result->fetch_assoc();
    $user_name = htmlspecialchars($name_row['first_name'] . ' ' . $name_row['last_name']);
}
$stmt_name->close();


// Popup alert dari redirect (jika ada) - KEKAL
$alert_message = "";
if (isset($_GET['alert'])) {
    $alert_message = htmlspecialchars($_GET['alert']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Application Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS anda kekal sama, tiada perubahan */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f4f8;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #fff;
            border-bottom: 1px solid #ddd;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        /* === CSS BARU: Kawalan Saiz Logo === */
        .logo img {
            height: 40px;
            /* Saiz yang lebih besar */
            width: auto;
            vertical-align: middle;
        }

        .logo {
            font-weight: 600;
            font-size: 20px;
            flex-basis: 150px;
            /* Tetapkan lebar untuk menyeimbangkan ruang */
            flex-shrink: 0;
            text-align: left;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            justify-content: center;
            /* PENTING: Memusatkan pautan di tengah */
            flex-grow: 1;
            /* Benarkan mengambil ruang yang tersisa */
        }

        .header-icons {
            display: flex;
            gap: 15px;
            color: #666;
            flex-basis: 150px;
            /* Tetapkan lebar yang sama dengan logo */
            flex-shrink: 0;
            justify-content: flex-end;
            /* Tolak ikon ke kanan */
        }

        .header-icons .material-icons {
            cursor: pointer;
        }

        .title-and-breadcrumbs {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .breadcrumbs {
            font-size: 0.9rem;
            color: #777;
            margin: 0;
            background-color: white;
            margin-bottom: 20px;
            padding-block: 1%;
        }

        .breadcrumbs a {
            color: #1a73e8;
            text-decoration: none;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .page-title .material-icons {
            vertical-align: middle;
            margin-right: 5px;
        }

        .leave-cards-container {
            display: flex;
            gap: 20px;
            overflow-x: auto;
            padding-bottom: 10px;
            margin-bottom: 30px;
            scrollbar-width: thin;
            scrollbar-color: #ccc transparent;
        }

        .leave-card {
            min-width: 200px;
            background-color: #1a237e;
            color: #fff;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .leave-card h2 {
            font-size: 3rem;
            font-weight: 600;
            margin: 0;
        }

        .leave-card p {
            font-size: 0.9rem;
            margin: 0;
            opacity: 0.8;
        }

        .apply-btn {
            background-color: #ffc107;
            color: #1a237e;
            border: none;
            padding: 8px 25px;
            border-radius: 20px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
            transition: background-color 0.3s ease;
        }

        .apply-btn a {
            text-decoration: none;
        }

        .apply-btn:hover {
            background-color: #e0ac00;
        }

        .leave-history-section {
            background-color: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }

        /* UBAHSUAI GAYA UNTUK BUTANG LIHAT SEMUA */
        .view-all-btn {
            background-color: #1a73e8;
            /* Warna Biru Baru */
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            /* Penting untuk tag <a> */
            transition: background-color 0.3s;
        }

        .view-all-btn:hover {
            background-color: #155bb5;
        }

        /* TAMAT UBAHSUAI GAYA */

        .filter-btn {
            background-color: #fff;
            border: 1px solid #ddd;
            padding: 8px;
            border-radius: 50%;
            margin-right: 10px;
            cursor: pointer;
        }

        .leave-table {
            width: 100%;
            border-collapse: collapse;
        }

        .leave-table th,
        .leave-table td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #eef1f4;
            font-size: 0.9rem;
        }

        .leave-table th {
            font-weight: 600;
            color: #555;
        }

        .leave-table td {
            color: #777;
        }

        .actions-btn {
            background-color: #1a237e;
            color: #fdfdff;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* Gaya baru untuk butang Cancel (hanya untuk Pending) */
        .actions-btn.cancel-btn {
            background-color: #dc3545;
            /* Merah */
            color: white;
            text-decoration: none;
            display: inline-flex;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
        }

        .actions-btn.cancel-btn:hover {
            background-color: #c82333;
        }

        /* Gaya untuk butang View Details (Approved/Rejected) */
        .actions-btn.view-btn {
            background-color: #6c757d;
            /* Kelabu */
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .actions-btn.view-btn:hover {
            background-color: #5a6268;
        }

        /* Pastikan semua <td> align-left kecuali status */
        .leave-table th:nth-child(2),
        /* No. of Days */
        .leave-table td:nth-child(2) {
            text-align: center;
        }

        /* --- Gaya Status BARU --- */
        .status-pending {
            font-weight: 600;
            color: #856404;
            background-color: #fff3cd;
            padding: 4px 8px;
            border-radius: 10px;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }

        .status-approved {
            font-weight: 600;
            color: #155724;
            background-color: #d4edda;
            padding: 4px 8px;
            border-radius: 10px;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }

        .status-rejected {
            font-weight: 600;
            color: #721c24;
            background-color: #f8d7da;
            padding: 4px 8px;
            border-radius: 10px;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }

        /* Perataan tengah untuk kolom Status */
        .leave-table th:last-child,
        .leave-table td:last-child {
            text-align: center;
        }

        /* TAMAT CSS */
    </style>
</head>

<body>

    <header class="header">
        <div class="logo">
            <img src="logo.jpg" alt="Company Logo">
        </div>
        <nav class="nav-links">
            <a href="page_5.php" class="nav-link active">Dashboard</a>
            <a href="login_portal_gaji.php" class="nav-link">Payroll</a>
            <a href="page_5_company.html" class="nav-link">Company</a>
        </nav>
    </header>

    <div class="container">
        <div class="leave-history-section">
            <div class="title-and-breadcrumbs">
                <h2 class="page-title">
                    <span class="material-icons">assignment</span>
                    Leave Application
                </h2>
                <p class="breadcrumbs">Welcome, <strong><?php echo $user_name; ?></strong>!</p>
            </div>

            <?php if (!empty($alert_message)): ?>
                <script>
                    alert('<?php echo $alert_message; ?>');
                </script>
            <?php endif; ?>

            <div class="leave-cards-container">
                <div class="leave-card">
                    <h2 id="annual-leave-balance"><?php echo $annual_leave_balance; ?></h2>
                    <p>Annual Leave</p>
                    <button class="apply-btn"><a href="page_7.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card">
                    <h2><?php echo $medical_leave_balance; ?></h2>
                    <p>Medical Leave (Does not need to be hospitalized)</p>
                    <button class="apply-btn"><a href="page_8_medical.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card" style="background-color: #791c81;">
                    <h2><?php echo $maternity_leave_balance; ?></h2>
                    <p>Maternity Leave (Wife)</p>
                    <button class="apply-btn"><a href="page_9_maternity.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card" style="background-color: #5d0f62;">
                    <h2><?php echo $paternity_leave_balance; ?></h2>
                    <p>Paternity Leave (Husband)</p>
                    <button class="apply-btn"><a href="page_10_paternity.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card">
                    <h2><?php echo $compassionate_leave_balance; ?></h2>
                    <p>Compassionate Leave</p>
                    <button class="apply-btn"><a href="page_11_compassionate.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card">
                    <h2><?php echo $hajj_leave_balance; ?></h2>
                    <p>Hajj Leave</p>
                    <button class="apply-btn"><a href="page_12_hajj.php" style="color: #1a237e;">Apply</a></button>
                </div>

                <div class="leave-card">
                    <h2><?php echo $hospitalization_leave_balance; ?></h2>
                    <p>Hospitalization Leave (Needs to be admitted to the hospital for treatment/surgery)</p>
                    <button class="apply-btn"><a href="page_13_hospital.php" style="color: #1a237e;">Apply</a></button>
                </div>
            </div>

            <div class="section-header">
                <h3>Leave History</h3>
                <div class="view-all-container">
                    <button class="filter-btn"><span class="material-icons" style="color: #555;">filter_list</span></button>

                    <a href="page_14_history.php" class="view-all-btn">
                        See All
                        <span class="material-icons">history</span>
                    </a>
                </div>
            </div>

            <table class="leave-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>No. of Days</th>
                        <th>No Phone</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Types of leave</th>
                        <th>Reason</th>
                        <th>Applied On</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($applications_result && $applications_result->num_rows > 0):
                        while ($row = $applications_result->fetch_assoc()):
                            $status_lower = strtolower($row['status']);
                            $status_class = 'status-pending';

                            if ($status_lower == 'approved') {
                                $status_class = 'status-approved';
                                $action_button = '<button class="actions-btn view-btn" title="Lihat Butiran">View Details</button>';
                            } elseif ($status_lower == 'rejected') {
                                $status_class = 'status-rejected';
                                $action_button = '<button class="actions-btn view-btn rejected-btn" title="Lihat Butiran">View Details</button>';
                            } else {
                                // Status Pending - Benarkan Batal (Cancel)
                                $action_button = '<a href="cancel_leave.php?id=' . $row['id'] . '" class="actions-btn cancel-btn" onclick="return confirm(\'Adakah anda pasti mahu membatalkan permohonan ini?\')" title="Batal Permohonan">Cancel</a>';
                            }
                    ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id']); ?></td>
                                <td><?php echo htmlspecialchars($row['duration']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($row['start_date'])); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($row['end_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['leave_type']); ?></td>
                                <td><?php echo htmlspecialchars(substr($row['reason'], 0, 30)) . (strlen($row['reason']) > 30 ? '...' : ''); ?></td>

                                <td style="color: #555;"><?php echo date("d/m/Y", strtotime($row['applied_on'])); ?></td>

                                <td>
                                    <span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #777;">There is no leave application on record.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>

<?php
// Tutup sambungan DB di akhir fail setelah data dipaparkan
$conn->close();
?>