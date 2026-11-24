<?php
session_start();
require 'db_connect.php'; // Database connection file

// --- ACCESS CONTROL: Only allow logged-in HR Admin or Admin roles ---
if (
    !isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true ||
    !in_array($_SESSION['role'] ?? 'employee', ['HR_Admin', 'admin'])
) {
    header("Location: login.html");
    exit();
}

/**
 * Function to handle redirection with an alert message (Copied from edit_profile.php)
 * @param string $message The alert message to display.
 * @param string $location The URL to redirect to.
 */
function redirect_with_alert($message, $location)
{
    $safe_message = addslashes($message);
    echo "<script>alert('{$safe_message}'); window.location.replace('{$location}');</script>";
    exit();
}

// --- FETCH EMPLOYEE DATA ---
// Get a list of all users from auth_credentials
$sql_fetch_all = "
    SELECT 
        ac.employee_id, 
        ac.email,
        ac.role,
        u.first_name,
        u.last_name
    FROM auth_credentials ac
    LEFT JOIN users u ON ac.email = u.email
    ORDER BY ac.employee_id ASC
";

$result_all = $conn->query($sql_fetch_all);
$employees = [];
if ($result_all) {
    while ($row = $result_all->fetch_assoc()) {
        $employees[] = $row;
    }
} else {
    redirect_with_alert('Database error fetching employee list.', 'dashboard.php'); // Replace with your main page
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management List</title>
    <style>
        :root {
            --primary-color: #0b1e5a;
            --secondary-color: #f4f4f4;
            --accent-color: #17a2b8;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--secondary-color);
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: var(--primary-color);
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: var(--primary-color);
            color: white;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .btn-edit {
            padding: 8px 12px;
            background-color: #ffc107;
            /* Yellow */
            color: #333;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }

        .btn-edit:hover {
            background-color: #e0a800;
        }

        .role-admin {
            font-weight: bold;
            color: #dc3545;
            /* Red */
        }

        .role-employee {
            color: #007bff;
            /* Blue */
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Employee Management List (Admin Tool)</h2>
        <p>You can view all user accounts and click 'Edit' to modify their profiles, including their user role and salary.</p>
        <a href="edit_profile.php" class="btn-edit" style="background: #17a2b8; color: white; display: inline-block; margin-bottom: 20px;">Edit Your Own Profile</a>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($employees)): ?>
                        <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($employee['employee_id']); ?></td>
                                <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                <td>
                                    <?php
                                    $role_class = ($employee['role'] === 'HR_Admin' || $employee['role'] === 'admin') ? 'role-admin' : 'role-employee';
                                    echo "<span class='{$role_class}'>" . htmlspecialchars(ucwords(str_replace('_', ' ', $employee['role']))) . "</span>";
                                    ?>
                                </td>
                                <td>
                                    <a href="edit_profile.php?employee_id=<?php echo urlencode($employee['employee_id']); ?>" class="btn-edit">Edit Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No employee records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>