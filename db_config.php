<?php
// db_config.php

// 1. TETAPAN SAMBUNGAN DATABASE (Pastikan ini betul!)
$servername = "localhost";
$username = "root";       // Guna username MySQL anda
$password = "";           // Guna password MySQL anda
$dbname = "smart_hr";     // Nama database anda

// Cipta sambungan
$conn = new mysqli($servername, $username, $password, $dbname);

// Semak sambungan
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Global variable untuk mesej status (akan dipaparkan di bahagian atas dashboard)
$status_message = "";
$status_class = "";

/**
 * Fungsi untuk mengambil data yang sedia ada daripada database
 * Mengambil data asas dari jadual emp_profiles
 */
function get_employee_data($conn, $user_id)
{
    $data = [];

    // Ambil data PROFIL
    $result_profile = $conn->query("SELECT * FROM emp_profiles WHERE user_id = $user_id");
    $data['profile'] = $result_profile->fetch_assoc();

    // Ambil data CONTACT
    $result_contact = $conn->query("SELECT * FROM emp_contact_address WHERE user_id = $user_id");
    $data['contact'] = $result_contact->fetch_assoc();

    // Ambil data GUARANTOR
    $result_guarantor = $conn->query("SELECT * FROM emp_guarantors WHERE user_id = $user_id");
    $data['guarantor'] = $result_guarantor->fetch_assoc();

    // Ambil data AKADEMIK (Pelbagai rekod)
    $result_academic = $conn->query("SELECT * FROM emp_academic_records WHERE user_id = $user_id ORDER BY end_date DESC");
    $data['academic_list'] = [];
    while ($row = $result_academic->fetch_assoc()) {
        $data['academic_list'][] = $row;
    }

    // Ambil data KEWANGAN
    $result_financial = $conn->query("SELECT * FROM emp_financials WHERE user_id = $user_id");
    $data['financial'] = $result_financial->fetch_assoc();

    // Pastikan semua array mempunyai nilai lalai jika tiada rekod
    if (!$data['profile']) $data['profile'] = ['full_name' => '', 'dob' => '', 'phone' => '', 'email' => ''];
    if (!$data['contact']) $data['contact'] = ['phone1' => '', 'phone2' => '', 'residential_address' => '', 'city_residence' => ''];
    if (!$data['guarantor']) $data['guarantor'] = ['guarantor_name' => 'N/A', 'occupation' => 'N/A', 'phone_no' => 'N/A'];
    if (!$data['financial']) $data['financial'] = ['bank_name' => '', 'account_no' => '', 'account_name' => '', 'account_type' => ''];

    return $data;
}

/**
 * FUNGSI UTAMA UNTUK MENGENDALIKAN BORANG SUBMIT
 * (Anda perlu menambah handler untuk setiap borang di sini)
 */
function handle_form_submissions($conn)
{
    global $status_message, $status_class;
    $user_id = 1; // ID Pekerja tetap yang disimulasikan

    // Contoh Logik Simpan untuk PERSONAL DETAILS (emp_profiles)
    if (isset($_POST['save_profile'])) {
        $name = $conn->real_escape_string($_POST['edit-name']);
        $dob = $conn->real_escape_string($_POST['edit-dob']);
        $phone = $conn->real_escape_string($_POST['edit-phone']);
        $email = $conn->real_escape_string($_POST['edit-email']);

        $sql = "UPDATE emp_profiles SET 
                full_name = '$name', dob = '$dob', phone = '$phone', email = '$email' 
                WHERE user_id = $user_id";

        if ($conn->query($sql) === TRUE) {
            $status_message = "✅ Personal Profile updated successfully!";
            $status_class = "success";
        } else {
            $status_message = "❌ Error updating profile: " . $conn->error;
            $status_class = "error";
        }
    }

    // Contoh Logik Simpan untuk FINANCIAL DETAILS (emp_financials)
    if (isset($_POST['save_financial'])) {
        $bankName = $conn->real_escape_string($_POST['bank-name']);
        $accountNo = $conn->real_escape_string($_POST['account-no']);
        $accountName = $conn->real_escape_string($_POST['account-name']);
        $accountType = $conn->real_escape_string($_POST['account-type']);

        // Menggunakan INSERT OR UPDATE (UPSERT)
        $sql = "INSERT INTO emp_financials (user_id, bank_name, account_no, account_name, account_type) 
                VALUES ($user_id, '$bankName', '$accountNo', '$accountName', '$accountType')
                ON DUPLICATE KEY UPDATE 
                bank_name=VALUES(bank_name), account_no=VALUES(account_no), account_name=VALUES(account_name), account_type=VALUES(account_type)";

        if ($conn->query($sql) === TRUE) {
            $status_message = "✅ Financial Details updated successfully!";
            $status_class = "success";
        } else {
            $status_message = "❌ Error saving Financial Details: " . $conn->error;
            $status_class = "error";
        }
    }

    // **********************************************
    // TODO: Tambah handler untuk Contact, Kin, Academic, Guarantor, Family di sini
    // **********************************************
}

// Jalankan Handler dan Muatkan Data
handle_form_submissions($conn);
$employee_data = get_employee_data($conn, 1); // Muat semula data selepas simpan
