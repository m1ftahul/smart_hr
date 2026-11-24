<?php
// page_24_view_employee.php - Full Employee Details View (HR Admin)
session_start();
// Assumes db_settings.php contains necessary database connection variables ($conn)
include 'db_settings.php';

$message = '';
$message_type = '';
$employee = null;
$leave_balances = null;

// PINDAAN UTAMA UNTUK MEMBUKA KUNCI: Guna 'loggedin' dan 'role'
$is_admin = isset($_SESSION['loggedin']) && $_SESSION['role'] === 'HR_Admin';

// 1. SECURITY VALIDATION (HR ADMIN ONLY)
if (!$is_admin) {
    // If security fails, set error message
    $message = "Access Denied: You must be logged in as an HR Admin to view this page.";
    $message_type = 'error';
    $user_id = null; // Prevent data loading
} else {

    // 2. GET USER_ID FROM URL
    $user_id = $_GET['user_id'] ?? null;

    if (!$user_id || !is_numeric($user_id)) {
        // If ID is invalid, redirect back to the employee list
        header('Location: page_23_employee_list.php');
        exit();
    }

    // 3. RETRIEVE EMPLOYEE DETAILS AND LEAVE BALANCES USING JOIN
    try {
        // A. Get Employee Details (Menggunakan prepared statement untuk keselamatan)
        $sql_employee = "
            SELECT 
                u.id AS user_id, 
                u.first_name, 
                u.last_name, 
                u.gender,
                u.email, 
                u.phone,
                ac.role,
                ac.employee_id, /* Mengambil Employee ID untuk dipaparkan */
                lb.* FROM users u
            JOIN auth_credentials ac ON u.email = ac.email
            LEFT JOIN leave_balances lb ON u.id = lb.employee_id
            -- Ensure we only fetch non-admin employee records
            WHERE u.id = ? AND ac.role != 'HR_Admin'
        ";

        $stmt = $conn->prepare($sql_employee);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $employee_data = $result->fetch_assoc();
        $stmt->close();

        if (!$employee_data) {
            throw new Exception("Employee record not found or user is an HR Admin.");
        }

        $employee = $employee_data;

        // Separate personal details and leave balances into a display array
        $leave_balances = [
            'Annual Leave' => $employee_data['annual_leave_balance'] ?? 0,
            'Medical Leave' => $employee_data['medical_leave_balance'] ?? 0,
            'Maternity Leave (Wife)' => $employee_data['maternity_leave_balance'] ?? 0,
            'Paternity Leave (Husband)' => $employee_data['paternity_leave_balance'] ?? 0,
            'Compassionate Leave' => $employee_data['compassionate_leave_balance'] ?? 0,
            'Hajj Leave' => $employee_data['hajj_leave_balance'] ?? 0,
            'Hospitalization Leave' => $employee_data['hospitalization_leave_balance'] ?? 0,
        ];
    } catch (Exception $e) {
        $message = "Failed to load data. Error: " . $e->getMessage();
        $message_type = 'error';
    }
}

// Close database connection if it exists
if (isset($conn)) {
    $conn->close();
}

// Helper function to format gender for display
function formatGender($gender)
{
    // Assuming the database stores 'Male' or 'Female'
    if ($gender === 'Male') {
        return 'Male';
    } elseif ($gender === 'Female') {
        return 'Female';
    }
    return 'Not Specified';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Employee: <?php echo htmlspecialchars($employee['first_name'] ?? 'Employee'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* General Styles */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            padding: 30px;
            max-width: 1000px;
            margin: 20px auto;
        }

        .card {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        /* Header Styles */
        .header-title {
            border-left: 5px solid #1a73e8;
            padding-left: 15px;
            margin-bottom: 30px;
        }

        .header-title.error {
            border-left: 5px solid #dc3545;
        }

        .header-title h2 {
            margin: 0;
            color: #1a73e8;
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

        /* Section Header Styles */
        .section-header {
            font-size: 1.3rem;
            color: #ff9800;
            border-bottom: 2px solid #ff9800;
            padding-bottom: 5px;
            margin-top: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        /* Detail Group Styles */
        .detail-group {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .detail-label {
            font-weight: 500;
            color: #555;
            width: 40%;
            min-width: 150px;
        }

        .detail-value {
            font-weight: 600;
            color: #333;
            width: 60%;
        }

        /* Leave Balance Grid Styles */
        .balance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .balance-card {
            background-color: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        /* Specific balance card colors */
        .balance-card.annual {
            background-color: #e8f5e9; /* Light Green */
        }

        .balance-card.medical {
            background-color: #fff3e0; /* Light Orange */
        }

        .balance-card h4 {
            margin: 0 0 5px 0;
            font-size: 0.9rem;
            color: #1a73e8;
            font-weight: 500;
        }

        .balance-card p {
            font-size: 1.5rem;
            font-weight: 700;
            color: #00c698;
            margin: 0;
        }

        .balance-card.medical p {
            color: #ff9800;
        }
        
        /* Back Button */
        .btn-back {
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            margin-top: 20px;
            transition: background-color 0.3s;
        }

        .btn-back:hover {
            background-color: #5a6268;
        }

        /* Alert Message Styles */
        .alert-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-message.error {
             background-color: #f8d7da;
             color: #721c24;
             border-color: #f5c6cb;
        }
        .alert-message.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
    </style>
</head>

<body>
    <div class="container">

        <?php if (!$is_admin): ?>
            <div class="header-title error">
                <h2><i class="fas fa-lock"></i> Access Denied</h2>
                <p>You do not have permission to view this employee's details.</p>
            </div>
            <div class='alert-message error'><?php echo htmlspecialchars($message); ?></div>
            <p style="text-align: center; margin-top: 30px;"><a href="user_signin.php" style="color: #1a73e8; font-weight: 600;">Click here to log in.</a></p>
        <?php else: ?>

            <div class="header-title">
                <h2><i class="fas fa-id-card"></i> Employee Details (ID: <?php echo htmlspecialchars($employee['employee_id'] ?? $user_id); ?>)</h2>
                <p>Detailed view of personal information and remaining leave balance for *<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name'] ?? 'Employee'); ?>*.</p>
            </div>

            <?php if (!empty($message)) {
                // Display error message if data loading failed
                echo "<div class='alert-message {$message_type}'>" . htmlspecialchars($message) . "</div>";
            } ?>

            <?php if ($employee): ?>
                <div class="card">
                    <h3 class="section-header"><i class="fas fa-user-circle"></i> Personal Information</h3>

                    <div class="detail-group">
                        <span class="detail-label">Employee ID:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($employee['employee_id']); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">Internal User ID:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($employee['user_id']); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">Full Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">Gender:</span>
                        <span class="detail-value"><?php echo htmlspecialchars(formatGender($employee['gender'])); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($employee['email']); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">Phone Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($employee['phone']); ?></span>
                    </div>

                    <div class="detail-group">
                        <span class="detail-label">System Role:</span>
                        <span class="detail-value" style="color:#00c698;"><?php echo htmlspecialchars($employee['role']); ?></span>
                    </div>
                </div>

                <a href="page_23_employee_list.php" class="btn-back"><i class="fas fa-arrow-left"></i> Return to Employee List</a>

            <?php endif; ?>

        <?php endif; ?>

    </div>
</body>

</html>