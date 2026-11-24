<?php
// Mula sesi di bahagian paling atas
session_start();

// Semak status log masuk: JANGAN BENARKAN AKSES JIKA TIADA SESI
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Jika tidak log masuk, alihkan ke halaman login yang betul
    header("Location: login_portal_gaji.php"); 
    exit;
}

// ✅ PEMBETULAN KRITIKAL: Gunakan ID Pekerja dari sesi yang betul
$loggedInUserID = $_SESSION['employee_id_session'];

// Sertakan fail sambungan database
include 'config.php';

// Query untuk mendapatkan senarai bulan gaji yang tersedia untuk pekerja ini
$sql = "SELECT DISTINCT pay_period_month, pay_date FROM payslip_records 
        WHERE employee_id = ? 
        ORDER BY pay_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $loggedInUserID); // Menggunakan Employee ID (String)
$stmt->execute();
$result = $stmt->get_result();

$history = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Salary History</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* --- KOD CSS ANDA KEKAL 100% SAMA --- */
        body {
            font-family: 'Poppins', sans-serif;
            padding: 20px;
            background-color: #f7f7f7;
        }

        /*Header*/
        /* --- NEW Header Styling to match the second image --- */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Changed background to light gray from the image */
            background-color: #fff;
            padding: 15px 30px;
            border-bottom: 1px solid #e0e0e0;
            box-shadow: none;
            /* Removed shadow */
            width: 100%;
            position: fixed;
            /* Keep it at the top */
            top: 0;
            left: 0;
            z-index: 1000;
            box-sizing: border-box;
        }

        .logo-text {
            font-weight: 600;
            font-size: 20px;
        }

        .nav-links {
            /* The links are on the right side now, separated from the logo */
            display: flex;
            gap: 30px;

        }

        .nav-link {
            text-decoration: none;
            color: #666;
            padding: 5px 0;
            position: relative;
        }

        .nav-link.active {
            color: #000;
            font-weight: 500;
        }

        /* --- Active Link Indicator (The solid yellow/orange block) --- */
        .nav-link.active::after {
            content: '';
            position: absolute;
            left: 0;
            /* Adjust position to be right under the link text */
            bottom: -15px;
            width: 100%;
            height: 6px;
            /* Thick underline */
            background-color: #f7b731;
            /* Yellow/Orange color from image */
        }

        .header-icons {
            display: flex;
            gap: 15px;
            color: #666;
        }

        .header-icons .fa-solid,
        .header-icons .material-icons {
            cursor: pointer;
            font-size: 18px;
            opacity: 0.8;
        }


        .list-container {
            /* FIX: Add top margin to clear the fixed header */
            margin-top: 100px;

            max-width: 600px;
            margin-left: auto;
            /* Preserve horizontal centering */
            margin-right: auto;
            /* Preserve horizontal centering */
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #0056b3;
            border-bottom: 2px solid #b3e0ff;
            padding-bottom: 10px;
        }

        .payslip-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #e6f7ff;
            border: 1px solid #b3e0ff;
            text-decoration: none;
            color: #0056b3;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .payslip-link:hover {
            background-color: #b3e0ff;
        }

        .date-paid {
            font-size: 0.9em;
            color: #555;
        }

        .logout-btn {
            display: block;
            text-align: center;
            margin-top: 20px;
            padding: 10px;
            background-color: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>

<body>

    <div class="list-container">
        <h2>Your Payslip History</h2>
        <p>You are logged in as: <strong><?php echo htmlspecialchars($loggedInUserID); ?></strong></p>

        <?php if (!empty($history)): ?>
            <?php foreach ($history as $record): ?>
                <?php
                $month_encoded = urlencode($record['pay_period_month']);
                $date_format = date("F Y", strtotime($record['pay_date']));
                ?>

                <a href="page_5_full_payslip.php?month=<?php echo $month_encoded; ?>&id=<?php echo $loggedInUserID; ?>" class="payslip-link">
                    <span>Payslip for **<?php echo htmlspecialchars($date_format); ?>**</span>
                    <span class="date-paid">Paid on: <?php echo htmlspecialchars($record['pay_date']); ?></span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No salary records were found for you.</p>
        <?php endif; ?>

        <a href="page_5.php" class="logout-btn">Return to Dashboard</a>
    </div>
</body>

</html>