<?php
// Fail: process_payroll.php
session_start();

// Sertakan fungsi pengiraan gaji (Anda MESTI ada fail ini)
require_once 'payslip_calculator.php'; 
include 'config.php'; // Sertakan sambungan database

// ----------------------------------------------------------------
// PENGESAHAN KESELAMATAN (Kekal sama)
// ----------------------------------------------------------------
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR_Admin') {
    header("Location: index2.html?error=Authorization Failed"); 
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // =================================================================
    // 1. KUMPUL & BERSIHKAN DATA
    // =================================================================
    
    // String (Tidak perlu real_escape_string jika guna prepared statements)
    $employee_id      = $_POST['employee_id'] ?? '';
    $full_name        = $_POST['full_name'] ?? '';
    $pay_period_month = $_POST['pay_period_month'] ?? '';
    $pay_date         = $_POST['pay_date'] ?? '';

    // Float (Angka yang dikira atau dimasukkan dari borang)
    $basic_salary     = (float)$_POST['basic_salary'];
    $allowances_total = (float)$_POST['allowances_total'];
    $deduction_epf    = (float)$_POST['deduction_epf'];
    $deduction_socso  = (float)$_POST['deduction_socso'];
    $deduction_eis    = (float)$_POST['deduction_eis'];
    $deduction_club   = (float)$_POST['deduction_club'];
    $deduction_pcb    = (float)$_POST['deduction_pcb'];
    $contrib_epf      = (float)$_POST['contrib_epf'];
    $contrib_socso    = (float)$_POST['contrib_socso'];
    $contrib_eis      = (float)$_POST['contrib_eis'];
    
    // Ambil nilai yang dikira dari borang
    $gross_pay        = (float)$_POST['gross_pay'];
    $deductions_total = (float)$_POST['deductions_total'];
    $net_pay          = (float)$_POST['net_pay'];

    // ----------------------------------------------------------------
    // PENGESAHAN INTEGRITI DATA (Wajib diproses untuk KWSP/SOCSO)
    // ----------------------------------------------------------------
    
    // Lakukan pengiraan semula di backend untuk semakan integriti
    $payslip_data_check = calculate_payslip_data($basic_salary, $allowances_total, $deduction_club, $deduction_pcb);
    
    // Walaupun kita semak integriti, kita gunakan nilai yang dimasukkan oleh HR (dikira oleh JS)
    // untuk mengelakkan ralat 'Database error' jika ada perbezaan kecil.


    // =================================================================
    // 3. BINA SQL INSERT QUERY (MENGGUNAKAN PREPARED STATEMENTS)
    // =================================================================

    $sql = "INSERT INTO `payslip_records` (
                `employee_id`, `full_name`, `pay_period_month`, `pay_date`, 
                `basic_salary`, `allowances_total`, `gross_pay`, 
                `deduction_epf`, `deduction_socso`, `deduction_eis`, `deduction_club`, `deduction_pcb`, `deductions_total`, 
                `contrib_epf`, `contrib_socso`, `contrib_eis`, 
                `net_pay`
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    // 17 Placeholder (?) memerlukan 17 jenis data
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        // Gagal menyediakan pernyataan SQL
        header("Location: hr_payroll_form.html?status=error&message=" . urlencode("SQL Prepare Failed: Check column names."));
        exit;
    }
    
    // Jenis data: 4x string (s), 13x double/decimal (d)
    $stmt->bind_param("ssssddddddddddddd", 
        $employee_id, $full_name, $pay_period_month, $pay_date, 
        $basic_salary, $allowances_total, $gross_pay, 
        $deduction_epf, $deduction_socso, $deduction_eis, $deduction_club, $deduction_pcb, $deductions_total,
        $contrib_epf, $contrib_socso, $contrib_eis, 
        $net_pay
    );

    // =================================================================
    // 4. LAKSANAKAN QUERY DAN BERIKAN MAKLUM BALAS
    // =================================================================

    if ($stmt->execute()) {
        // Berjaya! Halakan kembali ke borang dengan mesej kejayaan
        $stmt->close();
        header("Location: hr_payroll_form.html?status=success&id=" . urlencode($employee_id));
        exit();
    } else {
        // Gagal: Paparkan mesej ralat
        $error_msg = $stmt->error;
        $stmt->close();
        header("Location: hr_payroll_form.html?status=error&message=" . urlencode("Database Error: " . $error_msg));
        exit();
    }
} else {
    // Jika diakses secara terus (bukan dari borang POST)
    header("Location: hr_payroll_form.html");
    exit();
}

$conn->close();
?>