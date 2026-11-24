<?php
// File: hr_attendance_list.php
session_start();
require_once "db_connect.php";
date_default_timezone_set('Asia/Kuala_Lumpur');

// --- 1. ROLE VALIDATION ---
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'HR_Admin') {
    die("Access Denied: Only HR Administrators can view this page.");
}

$error_message = '';

// --- 2. SELECT DATE FILTER ---
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $selected_date)) {
    $selected_date = date('Y-m-d');
}

// --- 3. FETCH ATTENDANCE DATA (QUERY BERSIH) ---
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
    a.early_out,          /* LAJUR BARU UNTUK LOGIK ALASAN */
    a.late_reason,        /* LAJUR BARU UNTUK LOGIK ALASAN */
    a.early_out_reason,   /* LAJUR BARU UNTUK LOGIK ALASAN */
    a.latitude,
    a.longitude,
    a.photo 
FROM attendance a
WHERE DATE(a.check_in_time) = ?
ORDER BY a.check_in_time DESC
";

// Baris 40 kini sepatutnya di sini
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("s", $selected_date);
    $stmt->execute();
    $attendance_records = $stmt->get_result();
    $stmt->close();
} else {
    $error_message = "Error preparing statement: " . $conn->error;
    $attendance_records = false;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance List | HR Admin</title>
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

        .error {
            color: red;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background-color: #0b1e5a;
            color: #fff;
            font-size: 0.8em;
            text-transform: uppercase;
        }

        tr:hover {
            background-color: #f6f6f6;
        }

        .status-late {
            color: #dc3545;
            font-weight: 600;
        }
        
        /* WARNA UNTUK ALASAN KELUAR AWAL */
        .reason-early-out {
            color: #ffc107;
        }

        .status-ontime {
            color: #28a745;
            font-weight: 600;
        }

        .status-miss {
            color: #999;
            font-style: italic;
        }

        .map-link {
            color: #007bff;
            text-decoration: none;
        }

        .map-link:hover {
            text-decoration: underline;
        }

        .date-filter-container {
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }

        .date-filter-container input[type="date"] {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-right: 10px;
        }

        .date-filter-container button {
            padding: 8px 15px;
            background: #ffc107;
            color: #0d1a2f;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .date-filter-container button:hover {
            background: #e0ac00;
        }

        .photo-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }
    </style>
</head>

<body>

    <div class="date-filter-container">
        <form method="GET" action="hr_attendance_list.php">
            <label>Select Date:</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" max="<?php echo date('Y-m-d'); ?>" required>
            <button type="submit">View</button>
        </form>
    </div>

    <h2>Attendance List (<?php echo htmlspecialchars($selected_date); ?>)</h2>

    <?php if ($error_message): ?>
        <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>

    <?php if ($attendance_records && $attendance_records->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Clock-In</th>
                    <th>Clock-Out</th>
                    <th>Duration</th>
                    <th>Shift</th>
                    <th>Status</th>
                    <th>Reason</th> <th>Photo</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>

                <?php while ($row = $attendance_records->fetch_assoc()): ?>
                    <?php
                    $clock_out_display = !empty($row['check_out_time_only'])
                        ? htmlspecialchars($row['check_out_time_only'])
                        : '<span class="status-miss">AKTIF</span>';

                    // FORMAT DURATION (2 tempat perpuluhan)
                    $duration_display = !empty($row['duration'])
                        ? number_format((float)$row['duration'], 2) . ' Jam'
                        : '<span class="status-miss">—</span>';

                    // Laluan Photo
                    $photo_url = !empty($row['photo'])
                        ? htmlspecialchars($row['photo'])
                        : 'path/to/default/avatar.png';

                    $map_url = "https://www.google.com/maps/search/?api=1&query={$row['latitude']},{$row['longitude']}";
                    ?>

                    <tr>
                        <td><?php echo htmlspecialchars($row['employee_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['check_in_time_only']); ?></td>
                        <td><?php echo $clock_out_display; ?></td>
                        <td><?php echo $duration_display; ?></td>
                        <td><?php echo htmlspecialchars($row['shift']); ?></td>
                        
                        <td class="<?php echo $row['late'] ? 'status-late' : 'status-ontime'; ?>">
                            <?php echo $row['late'] ? 'LEWAT' : 'Tepat Waktu'; ?>
                        </td>
                        
                        <td>
                            <?php 
                            $reason = '—';
                            
                            // Semak jika ada alasan lewat
                            if ($row['late'] && !empty($row['late_reason'])) {
                                $reason = '<span class="status-late">Lewat:</span> ' . htmlspecialchars($row['late_reason']);
                            
                            // Semak jika ada alasan keluar awal (hanya jika ada check-out dan flag early_out adalah true)
                            } elseif (!empty($row['check_out_time_only']) && $row['early_out'] && !empty($row['early_out_reason'])) {
                                $reason = '<span class="reason-early-out">Awal:</span> ' . htmlspecialchars($row['early_out_reason']);
                            }
                            
                            echo $reason;
                            ?>
                        </td>
                        <td>
                            <?php if (!empty($row['photo'])): ?>
                                <a href="<?php echo $photo_url; ?>" target="_blank" title="View Full Photo">
                                    <img src="<?php echo $photo_url; ?>" alt="Photo" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                </a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><a href="<?php echo $map_url; ?>" target="_blank" class="map-link"><i class="fas fa-map-marker-alt"></i> Map</a></td>
                    </tr>
                <?php endwhile; ?>

            </tbody>
        </table>

    <?php else: ?>
        <p style="background:#fff3cd; padding:10px; border-radius:6px;">No records found for this date.</p>
    <?php endif; ?>

</body>

</html>