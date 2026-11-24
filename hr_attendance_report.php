<?php
// Fail: hr_attendance_report.php (Report Generation and Export to CSV)
session_start();
require_once "db_connect.php";

// Tetapkan zona waktu yang sama seperti attendance.php
date_default_timezone_set('Asia/Kuala_Lumpur');

// --- 1. PENGESAHAN PERANAN ---
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'HR_Admin') {
    die("Access Denied: Only HR Administrators can view this page.");
}

$report_data = [];
$error_message = '';
// Nilai lalai untuk julat tarikh
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Hari pertama bulan semasa
$end_date = $_GET['end_date'] ?? date('Y-m-d'); 

// --- 2. LOGIK PENJANAAN LAPORAN (QUERY BERSIH) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['generate'])) {
    // Sanitize input
    $safe_start_date = htmlspecialchars($start_date);
    $safe_end_date = htmlspecialchars($end_date);

    $sql = "
    SELECT 
        a.employee_id,
        a.employee_name,
        DATE(a.check_in_time) AS attendance_date,
        TIME(a.check_in_time) AS check_in_time_only,
        TIME(a.check_out_time) AS check_out_time_only,
        a.duration,
        a.shift,
        a.late,
        a.early_out,            /* LAJUR BARU */
        a.late_reason,          /* LAJUR BARU */
        a.early_out_reason,     /* LAJUR BARU */
        a.latitude,
        a.longitude,
        a.photo 
    FROM attendance a
    WHERE DATE(a.check_in_time) BETWEEN ? AND ? 
    ORDER BY attendance_date ASC, check_in_time_only ASC
";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ss", $safe_start_date, $safe_end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $report_data[] = $row;
        }
        $stmt->close();
    } else {
        $error_message = "Database query error: " . $conn->error;
    }
}

// --- 3. LOGIK EXPORT CSV (DITAMBAH LAJUR ALASAN) ---
if (isset($_GET['export']) && count($report_data) > 0) {

    $filename = "HR_Attendance_Report_{$start_date}_to_{$end_date}.csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Header CSV (DITAMBAH LAJUR ALASAN & EARLY OUT)
    fputcsv($output, [
        'ID Pekerja',
        'Nama Pekerja',
        'Tarikh',
        'Masa Clock-In',
        'Masa Clock-Out',
        'Durasi (Jam)',
        'Shift',
        'Status Lewat (1=Ya)',
        'Status Keluar Awal (1=Ya)', // BARU
        'Alasan Lewat',              // BARU
        'Alasan Keluar Awal',        // BARU
        'Latitude',
        'Longitude',
        'Laluan Foto'
    ]);

    // Data Baris
    foreach ($report_data as $row) {
        fputcsv($output, [
            $row['employee_id'],
            $row['employee_name'],
            $row['attendance_date'],
            $row['check_in_time_only'],
            $row['check_out_time_only'],
            $row['duration'],
            $row['shift'],
            $row['late'],
            $row['early_out'],
            $row['late_reason'],
            $row['early_out_reason'],
            $row['latitude'],
            $row['longitude'],
            $row['photo']
        ]);
    }
    fclose($output);
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report | HR Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            padding: 20px;
            background: #f4f7f6;
        }

        h2 {
            color: #0d1a2f;
            margin-bottom: 20px;
            border-bottom: 2px solid #0d1a2f;
            padding-bottom: 5px;
        }

        .form-container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        input[type="date"],
        button {
            padding: 10px;
            margin-right: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-family: inherit;
        }

        button[name="generate"] {
            background-color: #0d1a2f;
            color: #fff;
            cursor: pointer;
            border: none;
        }

        button[name="generate"]:hover {
            background-color: #1a2d4a;
        }

        .export-btn {
            background-color: #28a745;
            color: #fff;
        }

        .export-btn:hover {
            background-color: #1e7e34;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            margin-top: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        th,
        td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 0.9em;
        }

        th {
            background-color: #0b1e5a;
            color: #fff;
            text-transform: uppercase;
        }

        .status-late {
            color: #dc3545;
            font-weight: 600;
        }

        .status-ontime {
            color: #28a745;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <h2>Attendance Report Generation</h2>

    <div class="form-container">
        <form method="GET" action="hr_attendance_report.php">
            <label for="start_date">Start Date:</label>
            <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>

            <label for="end_date">End Date:</label>
            <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>

            <button type="submit" name="generate">
                <i class="fas fa-search"></i> Generate Report
            </button>

            <?php if (count($report_data) > 0): ?>
                <button type="submit" name="export" class="export-btn">
                    <i class="fas fa-file-csv"></i> Export to CSV
                </button>
                <input type="hidden" name="generate" value="1"> 
            <?php endif; ?>
        </form>
        <?php if ($error_message): ?>
            <p style="color: red; margin-top: 10px;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['generate']) && count($report_data) > 0): ?>
        <h3><?php echo count($report_data); ?> Records Found (<?php echo htmlspecialchars($start_date) . ' to ' . htmlspecialchars($end_date); ?>)</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Pekerja</th>
                    <th>Nama Pekerja</th>
                    <th>Tarikh</th>
                    <th>Clock-In</th>
                    <th>Clock-Out</th>
                    <th>Durasi (Jam)</th>
                    <th>Shift</th>
                    <th>Status</th>
                    <th>Alasan</th> </tr>
            </thead>
            <tbody>
                <?php foreach ($report_data as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['employee_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['check_in_time_only']); ?></td>

                        <td><?php echo !empty($row['check_out_time_only']) ? htmlspecialchars($row['check_out_time_only']) : '<span class="status-late">AKTIF</span>'; ?></td>
                        <td><?php echo !empty($row['duration']) ? number_format((float)$row['duration'], 2) . ' Jam' : '—'; ?></td>

                        <td><?php echo htmlspecialchars($row['shift']); ?></td>
                        <td class="<?php echo ($row['late'] || $row['early_out']) ? 'status-late' : 'status-ontime'; ?>">
                            <?php 
                                $status_text = 'ON TIME';
                                if ($row['late']) {
                                    $status_text = 'TERLAMBAT';
                                } elseif ($row['early_out'] && !empty($row['check_out_time_only'])) {
                                    // Jika bukan lewat, semak jika keluar awal
                                    $status_text = 'AWAL KELUAR';
                                }
                                echo $status_text; 
                            ?>
                        </td>
                        
                        <td>
                            <?php 
                            $reason_text = '—';
                            if ($row['late'] && !empty($row['late_reason'])) {
                                $reason_text = '<span style="color: #dc3545;">Lewat:</span> ' . htmlspecialchars($row['late_reason']);
                            } elseif ($row['early_out'] && !empty($row['early_out_reason'])) {
                                $reason_text = '<span style="color: #ffc107;">Awal:</span> ' . htmlspecialchars($row['early_out_reason']);
                            }
                            echo $reason_text;
                            ?>
                        </td>
                        </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif (isset($_GET['generate']) && count($report_data) === 0): ?>
        <p style="padding: 15px; background: #ffffcc; border: 1px solid #ffeb3b; border-radius: 4px;">Tiada rekod kehadiran ditemui dalam julat tarikh yang dipilih.</p>
    <?php endif; ?>
</body>

</html>