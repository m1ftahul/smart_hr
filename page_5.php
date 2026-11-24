<?php
// page_5.php (Employee Dashboard)
// ==============================================================================
// 1. SESI DAN AUTENTIKASI
// ==============================================================================
session_start();
require 'db_connect.php'; // Gantikan dengan laluan fail anda yang sebenar

// Ambil kunci sesi
$current_employee_id = $_SESSION['employee_id_session'] ?? null;
$current_user_role = $_SESSION['role'] ?? 'employee';
$is_admin_actual = ($current_user_role === 'HR_Admin' || $current_user_role === 'admin');

if (empty($current_employee_id)) {
    header("Location: login.html");
    exit();
}

// ==============================================================================
// 3. FETCH PROFILE DATA (Diperlukan di awal untuk mendapatkan nama penuh)
// ==============================================================================
$sql_fetch_profile = "
    SELECT 
        u.first_name, u.last_name, u.designation, u.profile_picture,
        u.email, u.gender, u.qualification, u.phone 
    FROM users u 
    JOIN auth_credentials ac ON u.email = ac.email
    WHERE ac.employee_id = ?
";
$stmt_profile = $conn->prepare($sql_fetch_profile);
$stmt_profile->bind_param("s", $current_employee_id);
$stmt_profile->execute();
$result_profile = $stmt_profile->get_result();

if (!$profile_data = $result_profile->fetch_assoc()) {
    die("Error: Employee data not found or connection issue.");
}
$stmt_profile->close();

// VARIABLES FOR DISPLAY (Profile & Summary)
$full_name = htmlspecialchars($profile_data['first_name'] . ' ' . $profile_data['last_name']);
// DEBUGGING TEST:
// echo "Nama Penuh yang diambil: " . $full_name . "<br>"; 
// die(); // Hentikan skrip di sini
$designation = htmlspecialchars($profile_data['designation'] ?? 'YOUR POSITION');
$profile_pic_path = !empty($profile_data['profile_picture']) ? htmlspecialchars($profile_data['profile_picture']) : 'avatar.jpg';

// Data tambahan untuk Employee Profile Summary
$employee_email = htmlspecialchars($profile_data['email'] ?? 'N/A');
$employee_gender = htmlspecialchars($profile_data['gender'] ?? 'N/A');
$employee_qualification = htmlspecialchars($profile_data['qualification'] ?? 'Not Set');
$employee_phone = htmlspecialchars($profile_data['phone'] ?? 'N/A');

// ==============================================================================
// 4. FETCH LEAVE BALANCE DATA
// ... (Tiada perubahan, kod dikekalkan) ...
// ==============================================================================
$annual_days_total = 21;
$medical_days_total = 18;
$maternity_days_total = 98;
$paternity_days_total = 7;
$compassionate_days_total = 3;
$hajj_days_total = 40;
$hospitalization_days_total = 60;

$annual_leave_balance = $medical_leave_balance = $maternity_leave_balance = $paternity_leave_balance = $compassionate_leave_balance = $hajj_leave_balance = $hospitalization_leave_balance = 0;

$sql_fetch_leave = "
    SELECT 
        annual_leave_balance, medical_leave_balance, maternity_leave_balance, 
        paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, 
        hospitalization_leave_balance
    FROM leave_balances
    WHERE employee_id = ?
";
$stmt_leave = $conn->prepare($sql_fetch_leave);
$stmt_leave->bind_param("s", $current_employee_id);
$stmt_leave->execute();
$result_leave = $stmt_leave->get_result();

if ($leave_data = $result_leave->fetch_assoc()) {
    $annual_leave_balance = $leave_data['annual_leave_balance'];
    $medical_leave_balance = $leave_data['medical_leave_balance'];
    $maternity_leave_balance = $leave_data['maternity_leave_balance'];
    $paternity_leave_balance = $leave_data['paternity_leave_balance'];
    $compassionate_leave_balance = $leave_data['compassionate_leave_balance'];
    $hajj_leave_balance = $leave_data['hajj_leave_balance'];
    $hospitalization_leave_balance = $leave_data['hospitalization_leave_balance'];
}

$stmt_leave->close();


// ==============================================================================
// 5. FETCH LATEST PAYSLIP BREAKDOWN DATA
// ... (Tiada perubahan, kod dikekalkan) ...
// ==============================================================================
$latest_payslip = null;
$latest_month = "No Data";
$display_total_earnings = '0.00';
$display_total_deductions = '0.00';
$display_net_pay = '0.00';
$gaji_asas = '0.00';
$elaun = '0.00';
$cukai = '0.00';
$pencen_epf = '0.00';

$sql_fetch_payslip = "
    SELECT 
        pay_period_month, gross_pay, deductions_total, net_pay, 
        basic_salary, deduction_pcb, deduction_epf, allowances_total, pay_date
    FROM payslip_records 
    WHERE employee_id = ?
    ORDER BY pay_date DESC 
    LIMIT 1
";

$stmt_payslip = $conn->prepare($sql_fetch_payslip);
$stmt_payslip->bind_param("s", $current_employee_id);
$stmt_payslip->execute();
$result_payslip = $stmt_payslip->get_result();

if ($data = $result_payslip->fetch_assoc()) {
    $latest_payslip = $data;
    $latest_month = htmlspecialchars($latest_payslip['pay_period_month']);

    // VARIABEL UTAMA
    $display_total_earnings = number_format($latest_payslip['gross_pay'], 2);
    $display_total_deductions = number_format($latest_payslip['deductions_total'], 2);
    $display_net_pay = number_format($latest_payslip['net_pay'], 2);

    // DATA PECAHAN
    $gaji_asas = number_format($latest_payslip['basic_salary'] ?? 0, 2);
    $elaun = number_format($latest_payslip['allowances_total'] ?? 0, 2);

    // POTONGAN
    $cukai = number_format($latest_payslip['deduction_pcb'] ?? 0, 2);
    $pencen_epf = number_format($latest_payslip['deduction_epf'] ?? 0, 2);
}
$stmt_payslip->close();
// --- LOGIK LOGOUT DI SINI ---
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_unset(); // Buang semua pemboleh ubah sesi
    session_destroy(); // Musnahkan sesi
    header("Location: login.html");
    exit();
}
// --- TAMAT LOGIK LOGOUT ---
$conn->close(); // Tutup sambungan database di sini.
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS yang sedia ada dikekalkan untuk paparan */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f4f8;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(3, 1fr);
        }

        @media (max-width: 900px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                padding: 10px;
            }
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Pastikan semua item berbaris di tengah */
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
        }

        .nav-links {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            text-decoration: none;
            color: #666;
            padding: 5px 0;
            position: relative;
        }

        .nav-link.active {
            color: #000;
            font-weight: 500;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -15px;
            width: 100%;
            height: 3px;
            background-color: #f7b731;
        }

        .header-icons {
            display: flex;
            gap: 15px;
            /* Jarakkan elemen dalam header-icons */
            align-items: center;
        }

        .header-icons .material-icons {
            cursor: pointer;
        }

        .user-profile-card {
            background-color: #1a237e;
            color: #fff;
            padding: 25px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            grid-column: 1 / -1;
        }

        .user-profile-card::after {
            content: '✈️';
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 4rem;
            opacity: 0.1;
            transform: rotate(45deg);
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .profile-img-container {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #ffc107;
            border: 3px solid #fff;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .profile-details h2 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .profile-details p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .profile-actions {
            display: flex;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .admin-btn {
            background-color: #ffc107;
            color: #1a237e;
            border: none;
            padding: 12px 28px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 1rem;
            margin-right: 10px;
        }

        .admin-btn:hover {
            background-color: #ddd;
            transform: scale(1.05);
        }

        .edit-btn {
            background-color: #ffc107;
            color: #1a237e;
            border: none;
            padding: 12px 28px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 1rem;
        }

        .edit-btn:hover {
            background-color: #ddd;
            transform: scale(1.05);
        }

        .card {
            background-color: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            height: auto;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-header h3 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .card-header .material-icons {
            color: #999;
            font-size: 20px;
            cursor: pointer;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            grid-column: 1 / -1;
        }

        .action-btn {
            background-color: #e3eaf2;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 500;
            color: #555;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .action-btn:hover {
            background-color: #d1d8e0;
        }

        .leave-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding: 10px;
            border-radius: 10px;
            background-color: #f7f9fc;
        }

        .leave-item p {
            margin: 0;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .leave-item span {
            font-size: 0.8rem;
            color: #555;
            font-weight: 600;
        }

        .todo-list,
        .announcement-list,
        .birthdays-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .todo-item,
        .announcement-item,
        .birthday-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            background-color: #f7f9fc;
            margin-bottom: 10px;
        }

        .todo-item p,
        .announcement-item p,
        .birthday-item p {
            margin: 0;
            font-size: 0.9rem;
        }

        .announcement-item span {
            font-size: 0.8rem;
            color: #999;
        }

        .birthday-item .send-btn {
            background-color: #ffc107;
            color: #1a237e;
            border: none;
            padding: 8px 15px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }


        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            table-layout: fixed;
        }

        .breakdown-table th,
        .breakdown-table td {
            padding: 6px 4px;
            text-align: left;
            border-bottom: 1px solid #eee;
            overflow: hidden;
            white-space: nowrap;
        }

        .breakdown-table th:first-child,
        .breakdown-table td:first-child {
            width: 38%;
            padding-left: 10px;
            white-space: normal;
        }

        .breakdown-table th {
            font-weight: 600;
            color: #555;
            font-size: 0.8rem;
        }

        .breakdown-table td:not(:first-child) {
            text-align: right;
            width: 20.66%;
        }


        .breakdown-table tbody tr:last-child td {
            border-bottom: none;
        }

        .total-row td {
            font-weight: 700;
            border-top: 2px solid #ddd;
            color: #1a237e;
        }

        .grid-col-3 {
            grid-column: span 3;
        }

        .grid-col-1 {
            grid-column: span 1;
        }

        .message-alert {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            border-radius: 8px;
            margin-top: 15px;
            font-weight: 500;
            font-size: 0.9rem;
        }


        @media (max-width: 900px) {

            .grid-col-2,
            .grid-col-1,
            .clock-card {
                grid-column: span 1;
            }
        }

        /* === CSS LOGOUT BARU: Padu Biru, Teks Putih/Bingkai Putih === */
        .logout-btn {
            text-decoration: none;
            /* LATAR BELAKANG BIRU PADU */
            background-color: #1a237e;
            /* FONT PUTIH */
            color: #fff;
            /* BINGKAI PUTIH */
            border: 2px solid #fff;
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #0d1a61;
            color: #fff;
        }

        .logout-btn .material-icons {
            font-size: 20px;
            color: inherit;
        }

        /* ======================================================= */

        /* === CSS BARU: Butang Clock In/Out di Header === */
        .clock-action-btn {
            text-decoration: none;
            /* LATAR BELAKANG KUNING */
            background-color: #ffc107;
            /* FONT BIRU */
            color: #1a237e;
            border: 2px solid #ffc107;
            /* Border kuning supaya nampak padu */
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
            margin-right: 10px;
            /* Jarakkan dari butang logout */
        }

        .clock-action-btn:hover {
            background-color: #ffb300;
            /* Kuning yang sedikit gelap */
            color: #1a237e;
            transform: translateY(-1px);
        }

        .clock-action-btn .material-icons {
            font-size: 20px;
            color: inherit;
        }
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
            <a href="page_5_company.php" class="nav-link">Company</a>
        </nav>

        <div class="header-icons">
            <a href="dashboard.php" class="clock-action-btn">
                <span class="material-icons">schedule</span> CLOCK IN/OUT
            </a>
            <a href="page_5.php?action=logout" class="logout-btn">
                LOGOUT <span class="material-icons">logout</span>
            </a>
        </div>
    </header>

    <div class="dashboard-container">
        <div class="user-profile-card">
            <div class="profile-info">
                <div class="profile-img-container">
                    <img src="<?php echo $profile_pic_path; ?>" alt="Profile" class="profile-img">
                </div>
                <div class="profile-details">
                    <h2><?php echo $full_name; ?></h2>
                    <p><?php echo $designation; ?></p>
                </div>
            </div>

            <div class="profile-actions">
                <?php if ($is_admin_actual): ?>
                    <a href="index2.php" class="admin-btn">Admin Dashboard</a>
                <?php endif; ?>

                <a href="edit_profile.php?employee_id=<?php echo $current_employee_id; ?>" class="edit-btn">Edit Profile</a>
            </div>
        </div>

        <div class="card action-buttons">
            <a href="page_6.php" class="action-btn">Apply for Leave</a>
        </div>

        <div class="card grid-col-3">
            <div class="card-header">
                <h3><?php echo htmlspecialchars($latest_month); ?> Pay slip breakdown</h3>
                <span class="material-icons">more_vert</span>
            </div>

            <?php if ($latest_payslip): ?>
                <table class="breakdown-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Earnings (RM)</th>
                            <th>Deductions (RM)</th>
                            <th>Net Impact (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Basic Salary</td>
                            <td class="align-right">RM <?php echo $gaji_asas; ?></td>
                            <td class="align-right">-</td>
                            <td class="align-right">-</td>
                        </tr>
                        <tr>
                            <td>Allowances</td>
                            <td class="align-right">RM <?php echo $elaun; ?></td>
                            <td class="align-right">-</td>
                            <td class="align-right">-</td>
                        </tr>
                        <tr>
                            <td>Tax (PCB)</td>
                            <td class="align-right">-</td>
                            <td class="align-right">-RM <?php echo $cukai; ?></td>
                            <td class="align-right">-</td>
                        </tr>
                        <tr>
                            <td>Pension (EPF)</td>
                            <td class="align-right">-</td>
                            <td class="align-right">-RM <?php echo $pencen_epf; ?></td>
                            <td class="align-right">-</td>
                        </tr>
                        <tr class="total-row">
                            <td>**Total Paid (Net)**</td>
                            <td class="align-right">**RM <?php echo $display_total_earnings; ?>** <span style="font-size:0.75rem; color:#888;">(Gross)</span></td>
                            <td class="align-right">-**RM <?php echo $display_total_deductions; ?>**</td>
                            <td class="align-right">**RM <?php echo $display_net_pay; ?>**</td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #999;">No payslip data available for this month.</p>
            <?php endif; ?>
        </div>

        <div class="card grid-col-1">
            <div class="card-header">
                <h3>Available Leave Days</h3>
                <span class="material-icons">more_vert</span>
            </div>
            <div class="leave-item">
                <p>Annual Leave</p>
                <span><?php echo $annual_leave_balance; ?> of <?php echo $annual_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Medical</p>
                <span><?php echo $medical_leave_balance; ?> of <?php echo $medical_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Maternity Leave (Wife)</p>
                <span><?php echo $maternity_leave_balance; ?> of <?php echo $maternity_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Paternity Leave (Husband)</p>
                <span><?php echo $paternity_leave_balance; ?> of <?php echo $paternity_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Compassionate Leave</p>
                <span><?php echo $compassionate_leave_balance; ?> of <?php echo $compassionate_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Hajj Leave</p>
                <span><?php echo $hajj_leave_balance; ?> of <?php echo $hajj_days_total; ?> day(s)</span>
            </div>
            <div class="leave-item">
                <p>Hospitalization Leave</p>
                <span><?php echo $hospitalization_leave_balance; ?> of <?php echo $hospitalization_days_total; ?> day(s)</span>
            </div>
        </div>

        <div class="card grid-col-1">
            <div class="card-header">
                <h3>Employee Profile Summary</h3>
                <span class="material-icons">person_outline</span>
            </div>

            <div class="profile-summary-details">
                <div class="leave-item">
                    <p>Employee ID</p>
                    <span>**<?php echo htmlspecialchars($current_employee_id); ?>**</span>
                </div>

                <div class="leave-item">
                    <p>Designation</p>
                    <span><?php echo $designation; ?></span>
                </div>

                <div class="leave-item">
                    <p>User Role</p>
                    <span><?php echo htmlspecialchars(ucfirst($current_user_role)); ?></span>
                </div>

                <div class="leave-item">
                    <p>Email</p>
                    <span><?php echo $employee_email; ?></span>
                </div>

                <div class="leave-item">
                    <p>Phone Number</p>
                    <span><?php echo $employee_phone; ?></span>
                </div>

                <div class="leave-item">
                    <p>Gender</p>
                    <span><?php echo $employee_gender; ?></span>
                </div>

                <div class="leave-item" style="border-top: 1px solid #ddd; margin-top: 15px; padding-top: 15px;">
                    <p>Highest Qualification</p>
                    <span><?php echo $employee_qualification; ?></span>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const clockInButton = document.getElementById('clock-in-button');
            const clockInForm = document.getElementById('clock-in-form');
            const latInput = document.getElementById('latitude-input');
            const lonInput = document.getElementById('longitude-input');
            const photoInput = document.getElementById('photo-input'); // INPUT BARU UNTUK FOTO

            const webcamStream = document.getElementById('webcam-stream');
            const photoCanvas = document.getElementById('photo-canvas');
            const capturePhotoBtn = document.getElementById('capture-photo-btn');
            const photoStatus = document.getElementById('photo-status');
            let stream = null;
            let photo_captured = false;

            // A. Geolocation Logic (Pastikan anda telah ada kod ini)
            // =========================================================
            let gps_ok = false;
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        latInput.value = position.coords.latitude;
                        lonInput.value = position.coords.longitude;
                        gps_ok = true;
                        checkReady(); // Semak status kesediaan
                    },
                    function(error) {
                        console.error("Geolocation Error: " + error.message);
                        photoStatus.textContent = "GPS Gagal. Sila benarkan lokasi.";
                    }, {
                        enableHighAccuracy: true,
                        timeout: 5000,
                        maximumAge: 0
                    }
                );
            }
            // =========================================================

            // B. Camera Logic
            // =========================================================
            // Minta akses kamera
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({
                        video: true
                    })
                    .then(function(s) {
                        stream = s;
                        webcamStream.srcObject = s;
                        webcamStream.play();
                        photoStatus.textContent = "Kamera Ready!";
                        capturePhotoBtn.disabled = false;
                        checkReady(); // Semak status kesediaan
                    })
                    .catch(function(error) {
                        console.error("Kamera Access Denied: ", error);
                        photoStatus.textContent = "Akses Kamera Ditolak. FOTO GAGAL.";
                    });
            }

            // Tangkap Foto apabila butang ditekan
            capturePhotoBtn.addEventListener('click', function() {
                const context = photoCanvas.getContext('2d');

                // Lukis bingkai semasa ke canvas
                context.drawImage(webcamStream, 0, 0, photoCanvas.width, photoCanvas.height);

                // Tukar imej canvas ke format Base64 dan simpan ke input tersembunyi
                const photoDataURL = photoCanvas.toDataURL('image/jpeg', 0.8); // 80% Kualiti JPEG
                photoInput.value = photoDataURL;

                photo_captured = true;
                photoStatus.textContent = "Foto Berjaya Ditangkap!";
                photoCanvas.style.display = 'block'; // Paparkan canvas (gambar yang ditangkap)
                webcamStream.style.display = 'none'; // Sembunyikan stream video
                checkReady(); // Semak status kesediaan
            });
            // =========================================================

            // C. Function Semak Kesediaan Clock In
            // =========================================================
            function checkReady() {
                if (gps_ok && photo_captured) {
                    clockInButton.disabled = false;
                    clockInButton.textContent = "CLOCK IN (GPS & FOTO OK)";
                } else if (gps_ok && !photo_captured) {
                    clockInButton.disabled = true;
                    clockInButton.textContent = "Sila Tangkap Foto";
                } else if (!gps_ok) {
                    clockInButton.disabled = true;
                    clockInButton.textContent = "Menunggu Lokasi...";
                }
            }
            // =========================================================

            // PENTING: Hentikan stream apabila borang dihantar
            clockInForm.addEventListener('submit', function() {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
            });

        });
    </script>

</body>

</html>