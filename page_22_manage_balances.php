<?php
// page_22_manage_balances.php - Senarai Pekerja untuk Pengurusan Baki Cuti
session_start();
include 'db_settings.php';

// ⚠ Logik Semakan HR Admin perlu diaktifkan di sini
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'HR Admin') {
//     header('Location: user_signin.php');
//     exit();
// }

$message = '';

// Query mengambil data terus dari leave_balances untuk memastikan baki cuti dipaparkan dengan betul.
$sql = "
    SELECT 
        employee_id, 
        annual_leave_balance,
        medical_leave_balance,
        maternity_leave_balance,
        paternity_leave_balance,
        compassionate_leave_balance,
        hajj_leave_balance,
        hospitalization_leave_balance
    FROM leave_balances 
    ORDER BY employee_id ASC
";
$result = $conn->query($sql);
$employees = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Baki Cuti</title>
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
            max-width: 1200px;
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

        .header-title a {
            color: #1a73e8;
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
            min-width: 900px; /* Lebar jadual dikurangkan sedikit */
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

        .btn-edit {
            background-color: #1a73e8;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .btn-edit:hover {
            background-color: #155bb5;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header-title">
            <h2><i class="fas fa-balance-scale"></i> Employee Leave Balance Management</h2>
            <p>Click 'Adjust' to reset or update the employee's leave balance.</p>
            <a href="page_21.php"><i class="fas fa-arrow-left"></i> Return to HR Dashboard</a>
        </div>

        <div class="employee-table-container">
            <?php if (!empty($employees)): ?>
                <table class="employee-table">
                    <thead>
                        <tr>
                            <th>Employee ID</th> 
                            <th>Annual Leave</th>
                            <th>Medical Leave</th>
                            <th>Maternity Leave</th>
                            <th>Paternity Leave</th>
                            <th>Compassionate Leave</th>
                            <th>Hajj Leave</th>
                            <th>Hospitalization Leave</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($emp['employee_id']); ?></td> 

                                <td><?php echo htmlspecialchars($emp['annual_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['medical_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['maternity_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['paternity_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['compassionate_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['hajj_leave_balance']); ?></td>
                                <td><?php echo htmlspecialchars($emp['hospitalization_leave_balance']); ?></td>
                                <td>
                                    <a href="page_22_edit_balance.php?user_id=<?php echo htmlspecialchars($emp['employee_id']); ?>" class="btn-edit">Adjust</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No leave balance records were found in the database. Please adjust a balance first.</p>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>