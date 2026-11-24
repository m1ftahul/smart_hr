<?php
// register.php (Versi yang diselaraskan dengan tabel 'users')
require 'db_connect.php';

// Fungsi untuk mengalihkan dengan amaran
function redirect_with_alert($message, $location)
{
    $safe_message = addslashes($message);
    echo "<script>alert('{$safe_message}'); window.location.replace('{$location}');</script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Dapatkan dan Bersihkan Input (Disarankan untuk keselamatan)
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL); // Bersihkan email
    $phone_number = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Basic validation
    if ($password !== $confirm_password) {
        redirect_with_alert('Passwords do not match!', 'register.html');
    }

    // Tambah Semakan Email Unik (Penting!)
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();
    if ($check_stmt->num_rows > 0) {
        $check_stmt->close();
        redirect_with_alert('Error: This email address is already registered.', 'register.html');
    }
    // JANGAN tutup $conn di sini, kita akan menggunakannya lagi
    $check_stmt->close();


    // --- 2. LOGIK PENETAPAN PERANAN (AUTO-ADMIN) ---

    // 2a. Semak kiraan pengguna sedia ada
    $count_stmt = $conn->prepare("SELECT COUNT(*) AS user_count FROM users");
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $user_count = $count_result->fetch_assoc()['user_count'];
    $count_stmt->close();

    // 2b. Tetapkan peranan
    if ($user_count == 0) {
        // Jika tiada pengguna (akaun pertama) -> Admin
        $role = 'admin';
    } else {
        // Jika ada pengguna lain -> Employee
        $role = 'employee';
    }

    // --- AKHIR LOGIK PENETAPAN PERANAN ---


    // Hash password before saving
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 3. Insert into 'users' table
    // ✅ PERUBAHAN: Tambah kolom 'role' ke dalam query INSERT
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?)");

    // ✅ PERUBAHAN: Tambah pembolehubah $role ke dalam bind_param
    // Tanda 's' tambahan untuk jenis data string 'role'
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone_number, $hashed_password, $role);

    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        // Peringatan Admin jika berjaya
        if ($role === 'admin') {
            $message = 'Registration successful! You are the first user and have been granted ADMIN privileges. Please proceed to capture your face.';
        } else {
            $message = 'Registration successful! Please proceed to capture your face.';
        }

        // Alihkan pengguna ke face_capture.php
        redirect_with_alert($message, "face_capture.php?id=" . $user_id);
    } else {
        error_log("Registration failed: " . $stmt->error); // Log error DB
        redirect_with_alert('Error during registration. Please try again. DB Error: ' . $stmt->error, 'register.html');
    }

    $stmt->close();
    $conn->close();
} else {
    redirect_with_alert('Invalid request method', 'register.html');
}
