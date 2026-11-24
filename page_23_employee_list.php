<?php
// page_23_employee_list.php - Full Employee List (HR Admin)
session_start();
include 'db_settings.php'; // Your database connection file

$message = '';
$message_type = '';
$employees = []; // Initialize as empty array

// 1. SECURITY VALIDATION (HR ADMIN ONLY) - PINDAAN UTAMA UNTUK MENGATASI 'ACCESS DENIED'
// Guna 'loggedin' dan 'role' untuk semakan yang lebih kukuh
$is_admin = isset($_SESSION['loggedin']) && $_SESSION['role'] === 'HR_Admin';

if (!$is_admin) {
    // Access is denied. Set a message and stop further database interaction.
    $message = "Access Denied: You must be logged in as an HR Admin to view this page.";
    $message_type = 'error';
    // The script execution for data retrieval is stopped here, but the HTML will load to show the error.
} else {

    // 2. Retrieve ALL user data that are NOT HR Admin
    $sql = "
    SELECT 
        u.id AS user_id, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone, 
        u.gender,
        ac.role,
        ac.employee_id /* <--- DITAMBAH UNTUK DIPAPARKAN */
    FROM users u
    JOIN auth_credentials ac ON u.email = ac.email
    WHERE ac.role != 'HR_Admin' 
    ORDER BY u.id ASC
    ";

    $result = $conn->query($sql);

    if ($result) {
        $employees = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $message = "Database query failed: " . $conn->error;
        $message_type = 'error';
    }
} // End of $is_admin check block

// Close connection if it was successfully opened
if (isset($conn)) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee List | HR Admin</title>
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
            max-width: 1400px;
            margin: 20px auto;
        }

        .header-title {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            border-left: 5px solid #1a73e8;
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

        .header-title a {
            color: #00c698;
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            margin-top: 10px;
        }

        .employee-table-container {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .employee-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .employee-table th,
        .employee-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .employee-table th {
            background-color: #f8f9fa;
            color: #555;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .employee-table tr:hover {
            background-color: #f1f7fe;
        }

        .btn-action {
            background-color: #ff9800;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            margin-right: 5px;
            transition: background-color 0.3s;
        }

        .btn-action:hover {
            background-color: #e68900;
        }

        .btn-view {
            background-color: #1a73e8;
        }

        .btn-view:hover {
            background-color: #155bb5;
        }

        .role-badge {
            background-color: #e3f2fd;
            color: #1a73e8;
            padding: 4px 8px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 0.75rem;
        }

        .alert-message.error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            font-weight: 500;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="container">

        <?php if (!$is_admin): // Display Access Denied Block 
        ?>
            <div class="header-title error">
                <h2><i class="fas fa-lock"></i> Access Denied</h2>
                <p>You do not have permission to view this page.</p>
            </div>
            <div class='alert-message error'><?php echo htmlspecialchars($message); ?></div>
            <p style="text-align: center; margin-top: 30px;"><a href="user_signin.php" style="color: #1a73e8; font-weight: 600;">Click here to log in.</a></p>
        <?php else: // Display Content Block 
        ?>

            <div class="header-title">
                <h2><i class="fas fa-users"></i> List of Registered Employees</h2>
                <p>Comprehensive view of all employees (not HR Admin) registered in the system.</p>
                <a href="page_21.php"><i class="fas fa-arrow-left"></i> Return to HR Dashboard</a>
            </div>

            <?php if (!empty($message) && $message_type === 'error'): ?>
                <div class="alert-message error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div class="employee-table-container">
                <?php if (!empty($employees)): ?>
                    <table class="employee-table">
                        <thead>
                            <tr>
                                <th>Employee ID</th> <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone No.</th>
                                <th>Gender</th>
                                <th>Role</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($emp['employee_id']); ?></td> <td><?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['gender']); ?></td>
                                    <td><span class="role-badge"><?php echo htmlspecialchars($emp['role']); ?></span></td>
                                    <td>
                                        <a href="page_24_view_employee.php?user_id=<?php echo htmlspecialchars($emp['user_id']); ?>" class="btn-action btn-view"><i class="fas fa-eye"></i> View</a>

                                        <a href="page_24_edit_employee.php?user_id=<?php echo htmlspecialchars($emp['user_id']); ?>" class="btn-action"><i class="fas fa-edit"></i> Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #777;">No employees (not HR Admin) were found in the system.</p>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </div>
</body>

</html>