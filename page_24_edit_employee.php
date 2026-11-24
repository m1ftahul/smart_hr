<?php
// page_24_edit_employee.php - Employee Details Edit Form (HR Admin)
session_start();
include 'db_settings.php'; // Your database connection file

$message = '';
$message_type = '';
$employee_data = null;
$user_id = null;

// PINDAAN UTAMA UNTUK MEMBUKA KUNCI: Guna 'loggedin' dan 'role'
$is_admin = isset($_SESSION['loggedin']) && $_SESSION['role'] === 'HR_Admin';

// 1. SECURITY VALIDATION (HR ADMIN ONLY)
if (!$is_admin) {
    // If security fails, stop execution here and rely on HTML to display Access Denied.
    $message = "Access Denied: You must be logged in as an HR Admin to view this page.";
    $message_type = 'error';
    // Skip all data loading and processing
} else {

    // 1. GET USER_ID FROM URL or POST
    $user_id = $_GET['user_id'] ?? ($_POST['user_id'] ?? null);

    if (!$user_id || !is_numeric($user_id)) {
        // If ID is invalid, redirect back to the employee list
        header('Location: page_23_employee_list.php');
        exit();
    }

    // 3. LOAD CURRENT EMPLOYEE DATA (Must be executed before POST to get the employee_id)
    $sql_load = "
        SELECT 
            u.id, u.first_name, u.last_name, u.gender, u.phone, u.email, 
            ac.role, ac.employee_id, 
            ac.email AS auth_email_original 
        FROM users u
        JOIN auth_credentials ac ON u.email = ac.email 
        WHERE u.id = ?
    ";

    $stmt_load = $conn->prepare($sql_load);
    $stmt_load->bind_param("i", $user_id);
    $stmt_load->execute();
    $result_load = $stmt_load->get_result();
    $employee_data = $result_load->fetch_assoc();
    $stmt_load->close();

    // If employee data not found, display error and stop form processing
    if (!$employee_data) {
        $message = "Employee not found or data linkage issue. Check if email matches in 'users' and 'auth_credentials'.";
        $message_type = 'error';
    } else {
        // Store original email to use in auth_credentials WHERE clause
        $original_auth_email = $employee_data['auth_email_original'] ?? '';
    }

    // 2. CODE TO HANDLE FORM SUBMISSION (POST REQUEST)
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_employee']) && $employee_data) {
        
        // Retrieve form data
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $gender = $_POST['gender'];
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'];

        // Get hidden fields
        $employee_id = $_POST['employee_id'] ?? null;
        $original_auth_email_post = $_POST['original_auth_email'] ?? null;

        if (!$employee_id || !$original_auth_email_post) {
            $message = "Error: Base data (Employee ID/Original Email) not found during form submission.";
            $message_type = 'error';
        } else {
            // Start Transaction
            $conn->begin_transaction();

            try {
                // A. UPDATE users table (first_name, last_name, gender, phone, email)
                $sql_update_users = "
                    UPDATE users 
                    SET first_name = ?, last_name = ?, gender = ?, phone = ?, email = ?
                    WHERE id = ?
                ";
                $stmt_users = $conn->prepare($sql_update_users);
                $stmt_users->bind_param("sssssi", $first_name, $last_name, $gender, $phone, $email, $user_id);

                if (!$stmt_users->execute()) {
                    throw new Exception("Error updating user details: " . $stmt_users->error);
                }
                $stmt_users->close();

                // B. UPDATE auth_credentials table (email and role)
                // We use employee_id in the WHERE clause, which is robust
                $sql_update_auth = "
                    UPDATE auth_credentials 
                    SET email = ?, role = ? 
                    WHERE employee_id = ? 
                ";
                $stmt_auth = $conn->prepare($sql_update_auth);
                // Using $employee_id retrieved from the hidden field
                $stmt_auth->bind_param("sss", $email, $role, $employee_id);

                if (!$stmt_auth->execute()) {
                    throw new Exception("Error updating authentication credentials: " . $stmt_auth->error);
                }
                $stmt_auth->close();

                // Commit Transaction
                $conn->commit();
                $message = "Employee Details for ID #{$employee_id} successfully updated.";
                $message_type = 'success';

                // After successful update, redirect to the view page for updated display
                header("Location: page_24_view_employee.php?user_id={$user_id}&status=success_update");
                exit();
            } catch (Exception $e) {
                $conn->rollback(); // Rollback if error occurs
                $message = "Failed to update details. Error: " . $e->getMessage();
                $message_type = 'error';
            }
        }
    }

    // IMPORTANT: Reload data if POST fails for updated form display
    // Note: If POST fails, $employee_data should be reloaded here to show current/failed input values.
    // However, since we redirect on success, the existing $employee_data from the initial load is sufficient 
    // unless the database failed to load initially, which is handled above.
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
    <title>Edit Employee: <?php echo htmlspecialchars($employee_data['first_name'] ?? 'Employee'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            padding: 30px;
            max-width: 800px;
            margin: 20px auto;
        }

        .card {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .header-title {
            border-left: 5px solid #ff9800;
            padding-left: 15px;
            margin-bottom: 30px;
        }

        .header-title.error {
            border-left: 5px solid #dc3545;
        }

        .header-title h2 {
            margin: 0;
            color: #ff9800;
            font-weight: 600;
            font-size: 1.8rem;
        }

        .header-title.error h2 {
            color: #dc3545;
        }

        .header-title p {
            color: #777;
            margin-top: 5px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #1a73e8;
            outline: none;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row>.form-group {
            flex: 1;
        }

        .btn-update {
            background-color: #00c698;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 15px;
        }

        .btn-update:hover {
            background-color: #00a684;
        }

        .btn-cancel {
            background-color: #6c757d;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin-left: 10px;
            transition: background-color 0.3s;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
        }

        .alert-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }

        .alert-message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>

<body>
    <div class="container">

        <?php if (!$is_admin): ?>
            <div class="header-title error">
                <h2><i class="fas fa-lock"></i> Access Denied</h2>
                <p>You do not have permission to access the employee edit page.</p>
            </div>
            <div class='alert-message error'><?php echo htmlspecialchars($message); ?></div>
            <p style="text-align: center; margin-top: 30px;"><a href="user_signin.php" style="color: #1a73e8; font-weight: 600;">Click here to log in.</a></p>
        <?php else: ?>

            <div class="header-title">
                <h2><i class="fas fa-edit"></i> Update Employee Details</h2>
                <p>Update personal information and system roles for *<?php echo htmlspecialchars($employee_data['first_name'] . ' ' . $employee_data['last_name'] ?? 'Employee'); ?>* (Employee ID #<?php echo htmlspecialchars($employee_data['employee_id'] ?? 'N/A'); ?>).</p>
            </div>

            <?php if (!empty($message)) {
                echo "<div class='alert-message {$message_type}'>" . $message . "</div>";
            } ?>

            <?php if($employee_data): ?>
                <div class="card">
                    <form method="POST" action="page_24_edit_employee.php">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                        <input type="hidden" name="employee_id" value="<?php echo htmlspecialchars($employee_data['employee_id'] ?? ''); ?>">
                        <input type="hidden" name="original_auth_email" value="<?php echo htmlspecialchars($employee_data['auth_email_original'] ?? ''); ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name:</label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee_data['first_name'] ?? ''); ?>" required oninput="this.value = this.value.toUpperCase()">
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name:</label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee_data['last_name'] ?? ''); ?>" required oninput="this.value = this.value.toUpperCase()">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email:</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($employee_data['email'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number:</label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    value="<?php echo htmlspecialchars($employee_data['phone'] ?? ''); ?>"
                                    required
                                    minlength="9"
                                    maxlength="10">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="gender">Gender:</label>
                                <select id="gender" name="gender" required>
                                    <option value="" <?php if (empty($employee_data['gender'])) echo 'selected'; ?> disabled>-- Select Gender --</option>
                                    <option value="Male" <?php if (($employee_data['gender'] ?? '') == 'Male') echo 'selected'; ?>>Male</option>
                                    <option value="Female" <?php if (($employee_data['gender'] ?? '') == 'Female') echo 'selected'; ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="role">System Role:</label>
                                <select id="role" name="role" required>
                                    <option value="Employee" <?php if (($employee_data['role'] ?? '') == 'Employee') echo 'selected'; ?>>Employee</option>
                                    <option value="HR_Admin" <?php if (($employee_data['role'] ?? '') == 'HR_Admin') echo 'selected'; ?>>HR Admin</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" name="update_employee" class="btn-update"><i class="fas fa-save"></i> Save Changes</button>
                        <a href="page_23_employee_list.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                    </form>
                </div>
            <?php elseif($message_type != 'error'): ?>
                 <div class="alert-message error">Employee data could not be loaded. Please ensure the user_id is valid.</div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</body>

</html>