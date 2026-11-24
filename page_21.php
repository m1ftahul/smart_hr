<?php
// page_21.php - HR Admin Dashboard (Complete)
session_start();
include 'db_settings.php'; // Your database connection file

$hrAdminName = $_SESSION['user_full_name'] ?? 'HR Admin';
$message = '';
$message_type = '';

// 1. SECURITY VALIDATION CHECK (HR ADMIN ONLY)
$is_admin = isset($_SESSION['loggedin']) && $_SESSION['role'] === 'HR_Admin';

if (!$is_admin) {
    $message = "Access Denied: You must be logged in as an HR Admin to view this page.";
    $message_type = 'error';
    $pending_applications = []; 
} else {

    // CODE TO HANDLE APPLICATION APPROVAL/REJECTION
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['application_id'])) {
        $application_id = $_POST['application_id'];
        $action = $_POST['action']; // 'Approve' or 'Reject'
        
        // Dapatkan Employee ID dari sesi HR yang log masuk
        $hr_employee_id = $_SESSION['employee_id_session'] ?? null; 
        
        if (!$hr_employee_id) {
             $message = "Error: HR Admin ID not found in session.";
             $message_type = 'error';
        } else {
            
            $conn->begin_transaction();
            $success = true;

            try {
                // A. Get leave application details (leave type, duration, employee_id)
                // ✅ PEMBETULAN 1: Cari employee_id di leave_applications
                $sql_get_app = "SELECT employee_id, leave_type, duration FROM leave_applications WHERE id = ?"; 
                $stmt_get = $conn->prepare($sql_get_app);
                $stmt_get->bind_param("i", $application_id);
                $stmt_get->execute();
                $result_get = $stmt_get->get_result();
                $application = $result_get->fetch_assoc();
                $stmt_get->close();

                if ($application) {
                    $employee_id_to_deduct = $application['employee_id']; // ID Pekerja yang memohon
                    $leave_type = $application['leave_type'];
                    $duration = $application['duration'];

                    // B. Update application status
                    $new_status = ($action == 'Approve') ? 'Approved' : 'Rejected';
                    
                    // ✅ PEMBETULAN 2: Simpan employee_id HR yang melulus/menolak (Jika ada kolum hr_admin_employee_id)
                    // Kita guna 'hr_admin_id' sebagai user_id HR Admin untuk saat ini.
                    $sql_update_app = "UPDATE leave_applications SET status = ?, hr_admin_id = ? WHERE id = ?";
                    $stmt_update_app = $conn->prepare($sql_update_app);
                    $stmt_update_app->bind_param("sii", $new_status, $_SESSION['user_id'], $application_id); 
                    $stmt_update_app->execute();
                    $stmt_update_app->close();

                    // C. If APPROVED, deduct leave balance
                    if ($action == 'Approve') {
                        $balance_field = null;

                        // Determine the correct balance column to deduct (Kekal Sama)
                        switch ($leave_type) {
                            case 'Annual Leave': $balance_field = 'annual_leave_balance'; break;
                            case 'Medical Leave': $balance_field = 'medical_leave_balance'; break;
                            case 'Maternity Leave (Wife)':
                            case 'Maternity Leave': $balance_field = 'maternity_leave_balance'; break;
                            case 'Paternity Leave (Husband)':
                            case 'Paternity Leave': $balance_field = 'paternity_leave_balance'; break;
                            case 'Compassionate Leave': $balance_field = 'compassionate_leave_balance'; break;
                            case 'Hajj Leave': $balance_field = 'hajj_leave_balance'; break;
                            case 'Hospitalization Leave': $balance_field = 'hospitalization_leave_balance'; break;
                            default: $balance_field = null; break;
                        }

                        if ($balance_field) {
                            // ✅ PEMBETULAN 3: Deduct dari leave_balances guna employee_id
                            $sql_deduct_balance = "
                                UPDATE leave_balances 
                                SET {$balance_field} = {$balance_field} - ? 
                                WHERE employee_id = ?
                            ";
                            $stmt_deduct = $conn->prepare($sql_deduct_balance);
                            $stmt_deduct->bind_param("ds", $duration, $employee_id_to_deduct); // Guna 's' untuk Employee ID
                            $stmt_deduct->execute();
                            $stmt_deduct->close();
                            $message = "Application ID #{$application_id} has been **approved**. The employee's remaining leave has been deducted by **{$duration}** days.";
                        } else {
                            $message = "Application ID #{$application_id} was approved, but the leave type was **not found** for the balance deduction.";
                        }
                    } else { // If REJECTED
                        $message = "Application ID #{$application_id} has been **rejected**. No balance deduction was made.";
                    }

                    $message_type = 'success';
                } else {
                    throw new Exception("Leave application not found.");
                }

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollback();
                $message = "Failed to process application. Error: " . $e->getMessage();
                $message_type = 'error';
            }
        }
    }

    // 2. Get ALL leave applications with 'Pending' status
    // ✅ PEMBETULAN 4: Query kini menggunakan employee_id untuk JOIN ke users melalui auth_credentials
    $sql_pending = "
        SELECT 
            la.id, 
            u.first_name, 
            u.last_name, 
            la.leave_type, 
            la.start_date, 
            la.end_date, 
            la.duration, 
            la.reason,
            la.applied_on,
            la.employee_id /* Sertakan Employee ID untuk debugging */
        FROM leave_applications la
        
        JOIN auth_credentials ac ON la.employee_id = ac.employee_id /* Pautan ke auth_credentials */
        JOIN users u ON ac.email = u.email /* Pautan ke users untuk nama */
        
        WHERE la.status = 'Pending'
        ORDER BY la.applied_on ASC
    ";
    
    // Kita gunakan $conn->query() yang lama (tidak prepared) untuk query yang kompleks ini
    $result_pending = $conn->query($sql_pending);
    if ($result_pending === FALSE) {
        $message = "SQL Error during application fetch: " . $conn->error;
        $message_type = 'error';
        $pending_applications = [];
    } else {
        $pending_applications = $result_pending->fetch_all(MYSQLI_ASSOC);
    }
} // End of $is_admin check block

if (isset($conn)) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* --- KOD CSS ANDA KEKAL SAMA --- */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            padding: 30px;
            max-width: 1400px;
            margin: 20px auto;
        }

        .header-title {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            border-left: 5px solid #00c698;
        }

        .header-title h2 {
            margin: 0;
            color: #00c698;
            font-weight: 600;
            font-size: 1.8rem;
        }

        .header-title p {
            color: #777;
            margin-top: 5px;
        }

        .hr-management-section {
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .hr-action-btn {
            background-color: #1a73e8;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
        }

        .hr-action-btn:hover {
            background-color: #155bb5;
        }

        .dashboard-section {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            overflow-x: auto;
        }

        .dashboard-section h3 {
            font-size: 1.5rem;
            color: #ff9800;
            margin-bottom: 20px;
            border-bottom: 2px solid #ff9800;
            padding-bottom: 5px;
        }

        .pending-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .pending-table th,
        .pending-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
        }

        .pending-table th {
            background-color: #f8f9fa;
            color: #555;
            font-weight: 600;
            text-transform: uppercase;
        }

        .pending-table tr:hover {
            background-color: #fef3e6;
        }

        .action-form {
            display: flex;
            gap: 5px;
        }

        .btn-approve {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            font-size: 0.9rem;
        }

        .btn-approve:hover {
            background-color: #1e7e34;
        }

        .btn-reject {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            font-size: 0.9rem;
        }

        .btn-reject:hover {
            background-color: #c82333;
        }

        .alert-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
            margin-top: 20px;
            /* Added spacing for visibility */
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

        <div class="header-title">
            <h2><i class="fas fa-user-shield"></i> HR Admin Dashboard</h2>
           <p>Welcome, **<?php echo htmlspecialchars($hrAdminName); ?>**. Control leave applications and company employee affairs here.</p>

            <?php if (!empty($message) && $message_type !== 'error'): // Show success/warning messages only if not a critical error 
            ?>
                <div class="alert-message <?php echo $message_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($is_admin): // Only show buttons and table if the user is a valid HR Admin 
            ?>
                <div class="hr-management-section">
                    <a href="page_15_register_employee.php" class="hr-action-btn" style="background-color: #00c698;">
                        <i class="fas fa-user-plus"></i> Register New Employees
                    </a>

                    <a href="page_22_manage_balances.php" class="hr-action-btn" style="background-color: #ff9800;">
                        <i class="fas fa-balance-scale"></i> Manage Leave Balance
                    </a>

                    <a href="page_23_employee_list.php" class="hr-action-btn" style="background-color: #1a73e8;">
                        <i class="fas fa-users"></i> Employee List
                    </a>
                </div>

                <div class="dashboard-section">
                    <h3><i class="fas fa-clock"></i> Pending Leave Applications</h3>

                    <?php if (!empty($pending_applications)): ?>
                        <table class="pending-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Employee Name</th>
                                    <th>Leave Type</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>No. Days</th>
                                    <th>Reason</th>
                                    <th>Requested On</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_applications as $app): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($app['id']); ?></td>
                                        <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($app['leave_type']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($app['start_date'])); ?></td>
                                        <td><?php echo date('d M Y', strtotime($app['end_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($app['duration']); ?></td>
                                        <td><?php echo htmlspecialchars($app['reason']); ?></td>
                                        <td><?php echo date('d M Y H:i:s', strtotime($app['applied_on'])); ?></td>
                                        <td>
                                            <div class="action-form">
                                                <form method="POST" action="page_21.php" onsubmit="return confirm('You definitely want to APPROVE the application ID #<?php echo $app['id']; ?>? This action cannot be undone.');">
                                                    <input type="hidden" name="application_id" value="<?php echo htmlspecialchars($app['id']); ?>">
                                                    <input type="hidden" name="action" value="Approve">
                                                    <button type="submit" class="btn-approve"><i class="fas fa-check"></i> Approve</button>
                                                </form>
                                                <form method="POST" action="page_21.php" onsubmit="return confirm('Are you sure you want to REJECT the application ID #<?php echo $app['id']; ?>?');">
                                                    <input type="hidden" name="application_id" value="<?php echo htmlspecialchars($app['id']); ?>">
                                                    <input type="hidden" name="action" value="Reject">
                                                    <button type="submit" class="btn-reject"><i class="fas fa-times"></i> Reject</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #777;"><i class="fas fa-check-circle"></i> There are no pending leave applications at this time.</p>
                    <?php endif; ?>
                </div>

            <?php else: // Display access denied message if not admin 
            ?>
                <div class="alert-message error"><?php echo $message; ?></div>
                <p style="text-align: center; margin-top: 30px;"><a href="user_signin.php" style="color: #1a73e8; font-weight: 600;">Click here to log in.</a></p>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>