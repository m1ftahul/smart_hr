<?php
// admin_signup.php - HR Admin Registration
session_start();

include 'db_settings.php'; // Ensure this file contains the $conn connection

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $employeeId = trim($_POST['employee_id'] ?? ''); // ✅ CAPTURE EMPLOYEE ID FROM THE FORM
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $phone = '';
    $role = 'HR_Admin';
    
    // --- NILAI BAKI CUTI BARU (Sila pastikan jadual leave_balances sepadan) ---
    $default_annual_leave = 21;
    $default_medical_leave = 18;
    $default_maternity_leave = 98; // Cuti Bersalin (Isteri)
    $default_paternity_leave = 7; // Cuti Paterniti (Suami)
    $default_compassionate_leave = 3;
    $default_hajj_leave = 40;
    $default_hospitalization_leave = 60;
    // --------------------------------------------------------------------------

    // --- Basic Form Validation ---
    if (empty($first_name) || empty( $last_name) || empty($email) || empty($employeeId) || empty($password) || empty($confirm_password)) {
        $error_message = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Password and Confirm Password do not match.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password cannot be less than 8 characters.";
    } else {

        // 2. Hash Password (Dilakukan di sini untuk digunakan dalam kedua-dua jadual)
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $conn->begin_transaction();

        try {
            // 1A. Check Email in auth_credentials 
            $check_auth_sql = "SELECT email FROM auth_credentials WHERE email = ?";
            $stmt_check_auth = $conn->prepare($check_auth_sql);
            $stmt_check_auth->bind_param("s", $email);
            $stmt_check_auth->execute();
            $stmt_check_auth->store_result();
            if ($stmt_check_auth->num_rows > 0) {
                throw new Exception("This email is already registered in the HR system. Please try to Log In.");
            }
            $stmt_check_auth->close();

            // 1B. Check Email in users
            $check_user_sql = "SELECT id FROM users WHERE email = ?";
            $stmt_check_user = $conn->prepare($check_user_sql);
            $stmt_check_user->bind_param("s", $email);
            $stmt_check_user->execute();
            $stmt_check_user->store_result();
            if ($stmt_check_user->num_rows > 0) {
                throw new Exception("This email is already registered in the existing users table. Please use a different email.");
            }
            $stmt_check_user->close();
            
            // 1C. Check if the entered Employee ID already exists
            $check_id_sql = "SELECT employee_id FROM auth_credentials WHERE employee_id = ?";
            $stmt_check_id = $conn->prepare($check_id_sql);
            $stmt_check_id->bind_param("s", $employeeId);
            $stmt_check_id->execute();
            $stmt_check_id->store_result();
            if ($stmt_check_id->num_rows > 0) {
                throw new Exception("This Admin ID ('" . htmlspecialchars($employeeId) . "') is already in use. Please try another ID.");
            }
            $stmt_check_id->close();
            // -------------------------------------------------------------

            // 3. Save personal data into the 'users' table
            $insert_user_sql = "INSERT INTO users (first_name, last_name, email, password, phone, role) 
                                 VALUES (?, ?, ?, ?, ?, ?)"; 
            $stmt_user = $conn->prepare($insert_user_sql);
            $stmt_user->bind_param("ssssss", $first_name, $last_name, $email, $password_hash, $phone, $role);
            $stmt_user->execute();

            $new_user_id = $conn->insert_id;
            $stmt_user->close();

            // 4. Save Login Credentials into 'auth_credentials'
            $insert_auth_sql = "INSERT INTO auth_credentials (employee_id, email, password_hash, role) VALUES (?, ?, ?, ?)";
            $stmt_auth = $conn->prepare($insert_auth_sql);

            $stmt_auth->bind_param("ssss", $employeeId, $email, $password_hash, $role); 
            $stmt_auth->execute();
            $stmt_auth->close();

            // 5. Create Default Leave Balance in 'leave_balances' (DIKEMASKINI)
            // ✅ KEMASKINI SQL: Sertakan semua kolom cuti baru
            $balance_sql = "INSERT INTO leave_balances (employee_id, annual_leave_balance, medical_leave_balance, maternity_leave_balance, paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, hospitalization_leave_balance) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_balance = $conn->prepare($balance_sql);

            // ✅ KEMASKINI bind_param: Pastikan bilangan jenis data dan pemboleh ubah sepadan ('s' untuk string/employee_id, 'i' untuk integer/cuti)
            $stmt_balance->bind_param("siiiiiii", 
                                      $employeeId, 
                                      $default_annual_leave, 
                                      $default_medical_leave, 
                                      $default_maternity_leave, 
                                      $default_paternity_leave, 
                                      $default_compassionate_leave, 
                                      $default_hajj_leave, 
                                      $default_hospitalization_leave
                                     ); 
            $stmt_balance->execute();
            $stmt_balance->close();

            $conn->commit();

            header('Location: user_signin.php?success=' . urlencode("HR Admin registration successful! Please log in."));
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Registration error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart HR - Admin Registration</title>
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

        .admin-title {
            color: var(--danger-color);
            font-weight: 700;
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
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-signup:hover {
            background-color: #111a33;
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
        <h2>Register <span class="admin-title">HR Admin</span> Account</h2>

        <?php
        if (!empty($error_message)) {
            echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
        }
        ?>

        <form action="admin_signup.php" method="POST">
            <div class="form-group">
                <label for="first_name">First Name</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-user"></i>
                    <input type="text" id="first_name" name="first_name" placeholder="Enter first name" required oninput="this.value = this.value.toUpperCase()">
                </div>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-user"></i>
                    <input type="text" id="last_name" name="last_name" placeholder="Enter last name" required oninput="this.value = this.value.toUpperCase()">
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
            </div>

            <div class="form-group">
                <label for="employee_id">HR Admin ID</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-id-badge"></i> <input type="text" id="employee_id" name="employee_id" placeholder="Example: HR001 or ADMIN001" required oninput="this.value = this.value.toUpperCase()">
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password (Min 8 characters)</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Create password" required>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="input-icon-group">
                    <i class="icon fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                    <i class="toggle-password fas fa-eye" id="togglePassword"></i>
                </div>
            </div>

            <button type="submit" class="btn-signup">Create Admin Account</button>
        </form>

        <p class="link-text">
            Already have an account?
            <a href="user_signin.php">Log In Here</a>
        </p>
    </div>

    <script>
        // JavaScript for password toggle function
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