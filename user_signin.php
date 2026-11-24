<?php
// user_signin.php - Log Masuk Pengguna (Pekerja dan HR Admin)
session_start();

require_once 'db_settings.php';

$error_message = '';
$employee_id_input = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input_value = trim($_POST['employee_id_input'] ?? '');
    $password_input = $_POST['password'] ?? '';
    $employee_id_input = $input_value;

    if (empty($input_value) || empty($password_input)) {
        $error_message = "Please enter Employee ID/Email and Password.";
    } else {
        $is_email = filter_var($input_value, FILTER_VALIDATE_EMAIL);

        $auth_data = null;

        // Tentukan klausa WHERE berdasarkan jenis input
        $where_clause = $is_email ? "ac.email = ?" : "ac.employee_id = ?";

        // 1. Cari Rekod Log Masuk Berdasarkan Employee ID atau Email
        // Gantikan SQL anda dengan ini:
        $sql_auth = "
    SELECT 
        ac.employee_id,        /* <--- TAMBAH KOLUM INI! */
        ac.password_hash, 
        ac.role,
        u.id AS user_id, 
        u.first_name,
        u.last_name
    FROM auth_credentials ac
    JOIN users u ON ac.email = u.email
    WHERE {$where_clause} 
";
        $stmt_auth = $conn->prepare($sql_auth);
        $stmt_auth->bind_param("s", $input_value);

        if ($stmt_auth->execute()) {
            $result_auth = $stmt_auth->get_result();
            $auth_data = $result_auth->fetch_assoc();
            $stmt_auth->close();
        } else {
            $error_message = "Database Error.";
        }

        if ($auth_data) {
            $hashed_password = $auth_data['password_hash'];

            // 2. Sahkan Kata Laluan
            if (password_verify($password_input, $hashed_password)) {

                // 3. Kata Laluan SAH. TETAPKAN SESI

                $_SESSION['loggedin'] = true; // <-- PINDAAN 1: Tambah penanda 'loggedin'

                $_SESSION['employee_id_session'] = $auth_data['employee_id'];
                $_SESSION['user_id'] = $auth_data['user_id'];
                $_SESSION['first_name'] = $auth_data['first_name'];
                // Tambah Full Name untuk sidebar2.php
                $_SESSION['user_full_name'] = $auth_data['first_name'] . ' ' . $auth_data['last_name'];
                $_SESSION['role'] = $auth_data['role'];

                // Arahkan ke dashboard yang betul
                if ($_SESSION['role'] === 'HR_Admin') {
                    // PINDAAN 2: Arahkan ke rangka utama frameset
                    header('Location: index2.php');
                    exit();
                } else {
                    header('Location: dasboard.php'); // Dashboard Pekerja
                    exit();
                }
            } else {
                $error_message = "Incorrect Employee ID/Email or Password.";
            }
        } else {
            $error_message = "Employee ID/Email is not registered.";
        }
    }
}

if (isset($conn)) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Smart HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS anda kekal sama */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-card {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .logo {
            color: #ff9800;
            font-size: 2.5rem;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 30px;
            font-weight: 600;
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .input-field {
            position: relative;
        }

        .input-field input {
            width: 100%;
            padding: 12px 15px;
            padding-right: 40px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        .input-field input:focus {
            border-color: #1a73e8;
            outline: none;
        }

        .input-field i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            cursor: pointer;
        }

        .btn-login {
            width: 100%;
            background-color: #1a73e8;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        .btn-login:hover {
            background-color: #155bb5;
        }

        .signup-text {
            margin-top: 25px;
            color: #777;
            font-size: 0.9rem;
        }

        .signup-text a {
            color: #ff9800;
            text-decoration: none;
            font-weight: 600;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            font-size: 0.9rem;
        }
    </style>
    <script>
        function togglePasswordVisibility() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</head>

<body>
    <div class="login-card">
        <div class="logo"><i class="fas fa-briefcase"></i> Smart HR</div>
        <h1>Log In to Your Account</h1>

        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form method="POST" action="user_signin.php">
            <div class="input-group">
                <label for="employee_id_input">Emel</label>
                <div class="input-field">
                    <input type="text" id="employee_id_input" name="employee_id_input" value="<?php echo htmlspecialchars($employee_id_input); ?>" required>
                </div>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="input-field">
                    <input type="password" id="password" name="password" required>
                    <i class="fas fa-eye" id="togglePassword" onclick="togglePasswordVisibility()"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">Log In</button>
        </form>

        <p class="signup-text">
            Don't have an account yet? <a href="page_15_register_employee.php">Register Now</a>
        </p>
    </div>
</body>

</html>