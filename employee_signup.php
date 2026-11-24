<?php
// employee_signup.php - Pendaftaran Pekerja (Menggunakan auth_credentials)
session_start();

// Fail sambungan DB
include 'db_settings.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $role = 'Employee';
    $default_annual_leave = 14;

    // Pengesahan asas
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Sila isi semua medan yang diperlukan.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Kata Laluan dan Sahkan Kata Laluan tidak sepadan.";
    } elseif (strlen($password) < 8) {
        $error_message = "Kata Laluan mesti sekurang-kurangnya 8 aksara.";
    } else {

        $conn->begin_transaction(); // Mulakan transaksi

        try {
            // 1. Semak E-mel dalam auth_credentials (mesti unik)
            $check_sql = "SELECT user_id FROM auth_credentials WHERE email = ?";
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("s", $email);
            $stmt_check->execute();
            $stmt_check->store_result();

            if ($stmt_check->num_rows > 0) {
                throw new Exception("E-mel ini telah didaftarkan. Sila cuba Log Masuk.");
            }
            $stmt_check->close();

            // 2. Hash Kata Laluan
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // 3. Simpan data peribadi ke dalam jadual 'users'
            $insert_user_sql = "INSERT INTO users (first_name, last_name) VALUES (?, ?)";
            $stmt_user = $conn->prepare($insert_user_sql);
            $stmt_user->bind_param("ss", $first_name, $last_name);
            $stmt_user->execute();

            // Dapatkan ID pengguna baru
            $new_user_id = $conn->insert_id;
            $stmt_user->close();

            // 4. Simpan Kredensial Log Masuk ke dalam 'auth_credentials'
            $insert_auth_sql = "INSERT INTO auth_credentials (user_id, email, password_hash, role) VALUES (?, ?, ?, ?)";
            $stmt_auth = $conn->prepare($insert_auth_sql);
            $stmt_auth->bind_param("isss", $new_user_id, $email, $password_hash, $role);
            $stmt_auth->execute();
            $stmt_auth->close();

            // 5. Wujudkan Baki Cuti Lalai dalam 'leave_balances'
            $balance_sql = "INSERT INTO leave_balances (user_id, annual_leave_balance) VALUES (?, ?)";
            $stmt_balance = $conn->prepare($balance_sql);
            $stmt_balance->bind_param("ii", $new_user_id, $default_annual_leave);
            $stmt_balance->execute();
            $stmt_balance->close();

            // Komit transaksi
            $conn->commit();

            // Pendaftaran berjaya, halakan ke halaman log masuk
            header('Location: user_signin.php?success=' . urlencode("Pendaftaran berjaya! Sila log masuk."));
            exit();
        } catch (Exception $e) {
            // Rollback jika ada ralat
            $conn->rollback();
            $error_message = "Ralat pendaftaran: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart HR - Pendaftaran</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a2240;
            --secondary-color: #ffc107;
            --background-light: #f5f6fa;
            --danger-color: #ff4c4c;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--background-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .signup-container {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }

        .logo {
            color: var(--primary-color);
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .logo i {
            color: var(--secondary-color);
            margin-right: 5px;
        }

        h2 {
            margin-bottom: 30px;
            color: #333;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }

        .input-icon-group {
            position: relative;
        }

        .input-icon-group input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        .input-icon-group input:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .input-icon-group .icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
        }

        .btn-signup {
            width: 100%;
            padding: 12px;
            background-color: var(--secondary-color);
            color: var(--primary-color);
            border: none;
            border-radius: 8px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-signup:hover {
            background-color: #ffb300;
        }

        .link-text {
            margin-top: 20px;
            font-size: 14px;
        }

        .link-text a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .link-text a:hover {
            text-decoration: underline;
        }

        .error-message {
            background-color: #f8d7da;
            color: var(--danger-color);
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            font-weight: 500;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="signup-container">
        <div class="logo">
            <i class="fas fa-briefcase"></i> Smart HR
        </div>
        <h2>Daftar Akaun Pekerja</h2>

        <?php
        if (!empty($error_message)) {
            echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
        }
        ?>

        <form action="employee_signup.php" method="POST">
            <div class="form-group">
                <label for="first_name">Nama Pertama</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-user"></i>
                    <input type="text" id="first_name" name="first_name" placeholder="Masukkan nama pertama" required>
                </div>
            </div>

            <div class="form-group">
                <label for="last_name">Nama Akhir</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-user"></i>
                    <input type="text" id="last_name" name="last_name" placeholder="Masukkan nama akhir" required>
                </div>
            </div>

            <div class="form-group">
                <label for="email">E-mel</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="Masukkan e-mel anda" required>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Kata Laluan (Min 8 aksara)</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Cipta kata laluan" required>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Sahkan Kata Laluan</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Sahkan kata laluan" required>
                    <i class="toggle-password fas fa-eye" id="togglePassword"></i>
                </div>
            </div>

            <button type="submit" class="btn-signup">Cipta Akaun</button>
        </form>

        <p class="link-text">
            Sudah mempunyai akaun?
            <a href="user_signin.php">Log In Di Sini</a>
        </p>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const confirmPassword = document.querySelector('#confirm_password');

        togglePassword.addEventListener('click', function(e) {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);

            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>

</html>