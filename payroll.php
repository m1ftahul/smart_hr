<?php
session_start();
require_once "db_connect.php";

// ✅ Pastikan user dah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = "";

// ✅ Dapatkan maklumat pengguna
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $user_name = $user['first_name'] . " " . $user['last_name'];
}
$stmt->close();

// ✅ Ambil semua rekod kehadiran user
$stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY check_in_time DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$attendance = $stmt->get_result();

// ✅ Pengiraan asas payroll
$total_days = $attendance->num_rows;
$late_days = 0;
$pay_per_day = 80; // <-- Tukar ikut gaji sebenar (contoh RM80 sehari)
$total_pay = 0;

$records = [];
while ($row = $attendance->fetch_assoc()) {
    if ($row['late']) $late_days++;
    $records[] = $row;
}
$total_pay = $total_days * $pay_per_day;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Summary</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #d1c8b9;
            font-family: 'Poppins', sans-serif;
            padding: 30px;
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        h2 {
            text-align: center;
            color: #0b1e5a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th,
        td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #0b1e5a;
            color: white;
        }

        .summary {
            margin-top: 30px;
            background-color: #172c72;
            color: white;
            border-radius: 15px;
            padding: 20px;
        }

        .summary h3 {
            margin: 0 0 10px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 15px;
            background-color: #ffc107;
            color: #0b1e5a;
            padding: 10px 25px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
        }

        .status {
            font-weight: 600;
        }

        .status.late {
            color: #d32f2f;
        }

        .status.ontime {
            color: #388e3c;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Payroll Summary for <?= htmlspecialchars($user_name) ?></h2>

        <table>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Shift</th>
                <th>Status</th>
            </tr>
            <?php if (count($records) > 0): ?>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><?= date('Y-m-d', strtotime($rec['check_in_time'])) ?></td>
                        <td><?= date('H:i:s', strtotime($rec['check_in_time'])) ?></td>
                        <td><?= htmlspecialchars($rec['shift']) ?></td>
                        <td class="status <?= $rec['late'] ? 'late' : 'ontime' ?>">
                            <?= $rec['late'] ? 'Late' : 'On Time' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">No attendance records found.</td>
                </tr>
            <?php endif; ?>
        </table>

        <div class="summary">
            <h3>Total Working Days: <?= $total_days ?></h3>
            <h3>Late Days: <?= $late_days ?></h3>
            <h3>Pay per Day: RM<?= number_format($pay_per_day, 2) ?></h3>
            <h3><b>Total Pay: RM<?= number_format($total_pay, 2) ?></b></h3>
        </div>

        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
</body>

</html>
