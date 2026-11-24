<?php
// page_14_history.php - Sejarah Permohonan Cuti Pekerja
session_start();

// Gantikan dengan nama fail sambungan DB yang betul
include 'db_settings.php';

// ✅ PEMBETULAN 1: Semak Employee ID dari sesi, bukan user_id.
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}

// ✅ PEMBETULAN KRITIKAL 2: Guna Employee ID dari sesi
$employeeId = $_SESSION['employee_id_session'];

// --- Dapatkan Nama Pengguna untuk paparan ---
$stmt_get_user_data = $conn->prepare("
 SELECT first_name, last_name 
 FROM auth_credentials ac
 JOIN users u ON ac.email = u.email 
 WHERE ac.employee_id = ?
");

$stmt_get_user_data->bind_param("s", $employeeId);
$stmt_get_user_data->execute();
$user_result = $stmt_get_user_data->get_result();

if ($user_data = $user_result->fetch_assoc()) {
    $userName = htmlspecialchars($user_data['first_name'] . ' ' . $user_data['last_name']);
} else {
    $userName = "Pekerja Tidak Dikenali";
}
$stmt_get_user_data->close();
// ---------------------------------------------


// ✅ KEMASKINI: Tambah lajur phone_number
$sql = "
  SELECT 
 id, 
 leave_type, 
 start_date, 
 end_date, 
 duration, 
 reason, 
 support_document, 
 status, 
 applied_on,
        phone_number  /* 💡 Tambah phone_number di sini */
 FROM leave_applications 
 WHERE employee_id = ?
 ORDER BY applied_on DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $employeeId);
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sejarah Cuti Pekerja</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS dikekalkan */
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
        }

        .header-title h2 {
            margin: 0;
            color: #1a73e8;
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

        .header-title a:hover {
            text-decoration: underline;
        }

        .application-table-container {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .application-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
            /* Lebarkan sedikit untuk lajur baru */
        }

        .application-table th,
        .application-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .application-table th {
            background-color: #f8f9fa;
            color: #555;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .application-table tr:hover {
            background-color: #f1f7fe;
        }

        /* Gaya Status */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.Pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-badge.Approved {
            background-color: #d4edda;
            color: #155724;
        }

        .status-badge.Rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .doc-link {
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .doc-link:hover {
            color: #155bb5;
            text-decoration: underline;
        }

        .no-records {
            text-align: center;
            padding: 40px;
            font-size: 1.1rem;
            color: #777;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header-title">
            <p style="float: right; font-size: 0.9em; color: #555;">Logged in as: <strong><?php echo $userName; ?></strong></p>
            <h2><i class="fas fa-history"></i> History of Leave Applications</h2>
            <p>Sorted by latest application date. You can check the status of your application here.</p>
            <a href="page_6.php"><i class="fas fa-arrow-left"></i> Return to Leave Dashboard</a>
        </div>

        <div class="application-table-container">
            <?php if (!empty($applications)): ?>
                <table class="application-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>No. of Days</th>
                            <th>No Phone</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Types of leave</th>
                            <th>Reason</th>
                            <th>Applied On</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['id']); ?></td>
                                <td><?php echo htmlspecialchars($app['duration']); ?></td>
                                <td><?php echo htmlspecialchars($app['phone_number']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($app['start_date'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($app['end_date'])); ?></td>
                                <td><?php echo htmlspecialchars($app['leave_type']); ?></td>
                                <td><?php echo htmlspecialchars(substr($app['reason'], 0, 30)) . (strlen($app['reason']) > 30 ? '...' : ''); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($app['applied_on'])); ?></td>
                                <td><span class="status-badge <?php echo htmlspecialchars($app['status']); ?>"><?php echo htmlspecialchars($app['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
            <?php endif; ?>
        </div>

    </div>
</body>

</html>