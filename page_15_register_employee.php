<?php
// page_15_register_employee.php - New Employee Registration Form (Used by HR Admin)
session_start();
// Ensure this file exists and provides $conn
include 'db_settings.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_employee'])) {
    // 1. Fetch and sanitize data
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $employeeId = trim($_POST['employee_id'] ?? ''); // CAPTURE EMPLOYEE ID FROM THE FORM
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $designation = trim($_POST['designation'] ?? ''); // Added designation capture

    // Set default leave balances
    $defaultAnnual = 21;
    $defaultMedical = 18;
    $defaultMaternity = 98;
    $defaultPaternity = 7;
    $defaultCompassionate = 3;
    $defaultHajj = 8;
    $defaultHospitalization = 60;
    $activeStatus = 1;

    // BASIC VALIDATION
    if (empty($firstName) || empty($lastName) || empty($email) || empty($employeeId) || empty($password) || empty($gender)) {
        $message = "Please complete all mandatory fields.";
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email format is invalid.";
        $message_type = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = "Password and Confirm Password do not match.";
        $message_type = 'error';
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
        $message_type = 'error';
    } else {
        // DB VALIDATION: Check if EMPLOYEE ID or Email already exists
        $sql_check_auth = "SELECT employee_id FROM auth_credentials WHERE employee_id = ? OR email = ?";
        $stmt_check_auth = $conn->prepare($sql_check_auth);
        $stmt_check_auth->bind_param("ss", $employeeId, $email);
        $stmt_check_auth->execute();
        $stmt_check_auth->store_result();

        if ($stmt_check_auth->num_rows > 0) {
            $message = "Registration error: Employee ID or Email already exists.";
            $message_type = 'error';
            $stmt_check_auth->close();
            goto end_of_registration;
        }
        $stmt_check_auth->close();

        $conn->begin_transaction();

        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Employee';

            // 2. INSERT INTO 'users' TABLE (Note: password column in users is often kept for legacy/simplicity)
            $sql_user = "INSERT INTO users (first_name, last_name, email, phone, password, gender, role, designation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("ssssssss", $firstName, $lastName, $email, $phone, $passwordHash, $gender, $role, $designation);

            if (!$stmt_user->execute()) {
                throw new Exception("User error (users): " . $stmt_user->error);
            }
            $newUserId = $stmt_user->insert_id;
            $stmt_user->close();

            // 3. INSERT INTO 'auth_credentials' TABLE
            $sql_auth = "INSERT INTO auth_credentials (employee_id, email, password_hash, role) VALUES (?, ?, ?, ?)";
            $stmt_auth = $conn->prepare($sql_auth);
            $stmt_auth->bind_param("ssss", $employeeId, $email, $passwordHash, $role);

            if (!$stmt_auth->execute()) {
                throw new Exception("Credential error (auth_credentials): " . $stmt_auth->error);
            }
            $stmt_auth->close();

            // 4. INSERT INTO 'employee_credentials' TABLE (For redundant sync/lookup purposes)
            $fullName = $firstName . ' ' . $lastName;
            $sql_emp_cred = "INSERT INTO employee_credentials (employee_id, password, full_name) VALUES (?, ?, ?)";
            $stmt_emp_cred = $conn->prepare($sql_emp_cred);
            $stmt_emp_cred->bind_param("sss", $employeeId, $passwordHash, $fullName);

            if (!$stmt_emp_cred->execute()) {
                throw new Exception("Employee ID sync error (employee_credentials): " . $stmt_emp_cred->error);
            }
            $stmt_emp_cred->close();

            // 5. INSERT INTO 'leave_balances' TABLE
            // CRITICAL FIX: Ensure 'employee_id' is used
            $sql_balance = "
                INSERT INTO leave_balances (
                    employee_id, annual_leave_balance, medical_leave_balance, maternity_leave_balance, 
                    paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, 
                    hospitalization_leave_balance, annual_leave_active, medical_leave_active, 
                    maternity_leave_active, paternity_leave_active, compassionate_leave_active, 
                    hajj_leave_active, hospitalization_leave_active
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )
            ";
            $stmt_balance = $conn->prepare($sql_balance);
            $stmt_balance->bind_param(
                "siiiiiiiiiiiiii", // Use 's' for Employee ID (STRING)
                $employeeId, // 👈 Use Employee ID
                $defaultAnnual,
                $defaultMedical,
                $defaultMaternity,
                $defaultPaternity,
                $defaultCompassionate,
                $defaultHajj,
                $defaultHospitalization,
                $activeStatus,
                $activeStatus,
                $activeStatus,
                $activeStatus,
                $activeStatus,
                $activeStatus,
                $activeStatus
            );

            if (!$stmt_balance->execute()) {
                throw new Exception("Leave balance error: " . $stmt_balance->error);
            }
            $stmt_balance->close();

            $conn->commit();
            $message = "Employee " . htmlspecialchars($firstName) . " " . htmlspecialchars($lastName) . " successfully registered with Employee ID: {$employeeId}.";
            $message_type = 'success';
        } catch (Exception $e) {
            $conn->rollback();

            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $message = "Registration error: Employee ID or Email already registered.";
            } else {
                $message = "Registration error: " . $e->getMessage();
            }
            $message_type = 'error';
        }
    }

    end_of_registration:
    if (isset($conn) && $conn->ping()) {
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Employee</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            width: 100%;
            max-width: 500px;
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo h1 {
            color: #1a73e8;
            font-size: 2rem;
            margin: 0;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="tel"],
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        input:focus,
        select:focus {
            border-color: #1a73e8;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.2);
        }

        .btn-register {
            width: 100%;
            padding: 15px;
            background-color: #1a73e8;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        .btn-register:hover {
            background-color: #155bb5;
        }

        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }

        .message-box.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message-box.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .gender-options {
            display: flex;
            justify-content: space-around;
        }

        .gender-options label {
            margin-right: 20px;
            font-weight: 400;
            color: #333;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="logo">
            <h1><i class="fas fa-briefcase"></i> Smart HR</h1>
        </div>
        <h2>Register New Employees</h2>

        <?php if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . $message . "</div>";
        } ?>


        <form method="POST" action="page_15_register_employee.php">
            <div class="form-group"><label for="first_name">First Name:</label>
                <input type="text" id="first_name" name="first_name" required oninput="this.value = this.value.toUpperCase()">
            </div>
            <div class="form-group"><label for="last_name">Last Name:</label>
                <input type="text" id="last_name" name="last_name" required oninput="this.value = this.value.toUpperCase()">
            </div>
            <div class="form-group"><label for="email">Email (Used for Login):</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="employee_id">Employee ID (Required for Payroll):</label>
                <!-- UPDATE: Ensures uppercase input -->
                <input type="text" id="employee_id" name="employee_id" placeholder="Example: EMP1001" required oninput="this.value = this.value.toUpperCase()">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number (Optional):</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    pattern="[0-9]{9,10}" minlength="9" maxlength="10" title="Phone number must be between 9 and 10 digits">
            </div>
            <div class="form-group">
                <label for="designation">Designation:</label>
                <!-- UPDATE: Placeholder translated -->
                <input type="text" id="designation" name="designation" placeholder="Example: Intern, UI/UX Designer">
            </div>

            <div class="form-group">
                <label>Gender:</label>
                <div class="gender-options">
                    <input type="radio" id="male" name="gender" value="Male" required>
                    <label for="male"><i class="fas fa-mars"></i> Male</label>
                    <input type="radio" id="female" name="gender" value="Female" required>
                    <label for="female"><i class="fas fa-venus"></i> Female</label>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password (Min 8 characters):</label>
                <!-- UPDATE: minlength="8" added for client-side hint -->
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <!-- UPDATE: minlength="8" added for client-side hint -->
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>

            <button type="submit" name="register_employee" class="btn-register">Register Employee</button>
        </form>
        <div class="back-link"><a href="page_21.php">Return to HR Dashboard</a></div>
    </div>
</body>

</html>