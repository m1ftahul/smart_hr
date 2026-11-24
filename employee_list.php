<?php
session_start();
require 'db_connect.php'; // Database connection

// Security Restriction: Only Admin can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// 1. Fetch data for all users
$sql = "SELECT id, first_name, last_name, email, role, designation FROM users ORDER BY last_name ASC";
$result = $conn->query($sql);
$users = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Employee Management (Admin)</title>
    <style>
        /* --- Root Variables for easy color changes --- */
        :root {
            --primary-color: #0b1e5a;
            /* Dark Blue */
            --accent-color: #17a2b8;
            /* Cyan Blue */
            --background-color: #f8f9fa;
            /* Light Gray */
            --table-header-bg: #e9ecef;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--background-color);
            padding: 20px;
            color: #343a40;
            /* Dark text */
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        h2 {
            color: var(--primary-color);
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 10px;
            margin-bottom: 30px;
            font-size: 1.8em;
            font-weight: 600;
        }

        /* --- Table Styles --- */
        table {
            width: 100%;
            border-collapse: separate;
            /* Use separate for rounded corners on cells */
            border-spacing: 0;
            margin-top: 20px;
            overflow: hidden;
            /* Important for border radius on the container */
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            border: none;
            /* Remove individual cell borders */
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
            /* Light separator line */
        }

        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        /* Highlight alternating rows for readability */
        tbody tr:nth-child(even) {
            background-color: var(--table-header-bg);
        }

        tbody tr:hover {
            background-color: #e2f4ff;
            /* Light hover color */
            cursor: default;
        }

        /* --- Action Button Styles --- */
        .edit-btn {
            display: inline-block;
            padding: 8px 15px;
            background-color: var(--accent-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
            transition: background-color 0.3s, transform 0.1s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .edit-btn:hover {
            background-color: #138496;
            /* Darker accent on hover */
            transform: translateY(-1px);
        }

        /* --- Back to Dashboard Link --- */
        .dashboard-link {
            display: inline-block;
            margin-top: 25px;
            padding: 10px 0;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .dashboard-link:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Employee Management List (Admin Access)</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Designation</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (empty($users)):
                ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No employees found in the database.</td>
                    </tr>
                    <?php
                else:
                    foreach ($users as $user):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['designation'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                            <td>
                                <a href="edit_profile.php?id=<?php echo $user['id']; ?>" class="edit-btn">Edit Details</a>
                            </td>
                        </tr>
                <?php
                    endforeach;
                endif;
                ?>
            </tbody>
        </table>
        <p><a href="page_5.html" class="dashboard-link">&larr; Back to Dashboard</a></p>
    </div>
</body>

</html>