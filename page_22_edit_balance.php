<?php
// page_22_edit_balance.php - Borang untuk melaraskan baki cuti individu
session_start();
include 'db_settings.php';

// ⚠ Logik Semakan HR Admin perlu diaktifkan di sini

$message = '';
$message_type = '';
// ID kini adalah string berasaskan teks
$userId = $_GET['user_id'] ?? null;
$balanceData = null;

// Gantikan employeeData dengan placeholder kerana kita tidak boleh membaca nama dari users
$employeeData = [
    'first_name' => 'Employee ID',
    'last_name' => '',
];


if ($userId) {
    // 1. Cuba dapatkan baki semasa (dari leave_balances)
    // PERHATIAN: Kita guna 's' (string) untuk bind_param
    $sql_balance = "SELECT * FROM leave_balances WHERE employee_id = ?";
    $stmt_balance = $conn->prepare($sql_balance);
    $stmt_balance->bind_param("s", $userId); // 💡 DITUKAR: Dari "i" ke "s"
    $stmt_balance->execute();
    $result_balance = $stmt_balance->get_result();
    $balanceData = $result_balance->fetch_assoc();
    $stmt_balance->close();

    // Jika tiada rekod baki, sediakan nilai lalai (0 atau nilai standard permulaan)
    if (!$balanceData) {
        $balanceData = [
            'annual_leave_balance' => 0,
            'medical_leave_balance' => 0,
            'maternity_leave_balance' => 0,
            'paternity_leave_balance' => 0,
            'compassionate_leave_balance' => 0,
            'hajj_leave_balance' => 0,
            'hospitalization_leave_balance' => 0,
            'is_new' => true // Penanda untuk tahu kita perlu INSERT
        ];
    }
} else {
    $message = "Invalid Employee ID provided.";
    $message_type = 'error';
}

// 2. LOGIK KEMAS KINI BAKI (selepas POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_balance'])) {
    $userId = $_POST['user_id'] ?? null;

    if (!$userId) {
        $message = "Error: Employee ID not available for update.";
        $message_type = 'error';
    } else {
        // Ambil semua nilai baki dari borang
        $annual = $_POST['annual'] ?? 0;
        $medical = $_POST['medical'] ?? 0;
        $maternity = $_POST['maternity'] ?? 0;
        $paternity = $_POST['paternity'] ?? 0;
        $compassionate = $_POST['compassionate'] ?? 0;
        $hajj = $_POST['hajj'] ?? 0;
        $hospitalization = $_POST['hospitalization'] ?? 0;

        // Tentukan sama ada UPDATE atau INSERT
        // PERHATIAN: Kita guna 's' (string) untuk bind_param
        $check_sql = "SELECT employee_id FROM leave_balances WHERE employee_id = ?";
        $stmt_check = $conn->prepare($check_sql);
        $stmt_check->bind_param("s", $userId); // 💡 DITUKAR: Dari "i" ke "s"
        $stmt_check->execute();
        $is_existing = $stmt_check->get_result()->num_rows > 0;
        $stmt_check->close();

        // Parameter binding string gabungan untuk baki: "iiiiiii"
        // Parameter binding untuk ID: "s"

        // Gabungan binding: "iiiiiiis" untuk UPDATE (baki diikuti oleh ID string)
        // Gabungan binding: "siiiiiii" untuk INSERT (ID string diikuti oleh baki)

        $balance_types = "iiiiiii"; // Baki cuti adalah integer (7 jenis cuti)

        if ($is_existing) {
            // Lakukan UPDATE
            $sql = "UPDATE leave_balances SET annual_leave_balance = ?, medical_leave_balance = ?, maternity_leave_balance = ?, paternity_leave_balance = ?, compassionate_leave_balance = ?, hajj_leave_balance = ?, hospitalization_leave_balance = ? WHERE employee_id = ?";

            $stmt_action = $conn->prepare($sql);
            $stmt_action->bind_param(
                $balance_types . "s", // 💡 DITUKAR: Parameter binding kini termasuk 's' di hujung
                $annual,
                $medical,
                $maternity,
                $paternity,
                $compassionate,
                $hajj,
                $hospitalization,
                $userId // ID string di hujung
            );
        } else {
            // Lakukan INSERT
            $sql = "INSERT INTO leave_balances (employee_id, annual_leave_balance, medical_leave_balance, maternity_leave_balance, paternity_leave_balance, compassionate_leave_balance, hajj_leave_balance, hospitalization_leave_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt_action = $conn->prepare($sql);
            $stmt_action->bind_param(
                "s" . $balance_types, // 💡 DITUKAR: Parameter binding kini bermula dengan 's'
                $userId, // ID string di awal
                $annual,
                $medical,
                $maternity,
                $paternity,
                $compassionate,
                $hajj,
                $hospitalization
            );
        }

        if ($stmt_action->execute()) {
            $message = "Employee ID leave balance #{$userId} has been successfully updated.";
            $message_type = 'success';

            // Muat semula data selepas kemas kini
            header("Location: page_22_edit_balance.php?user_id={$userId}&alert=success");
            exit();
        } else {
            $message = "Database error while processing balance: " . $conn->error;
            $message_type = 'error';
        }
        $stmt_action->close();
    }
}

// Paparkan mesej alert dari header (selepas redirect)
if (isset($_GET['alert']) && $_GET['alert'] == 'success') {
    $message = "Employee leave balance has been successfully updated.";
    $message_type = 'success';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laraskan Baki Cuti</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            margin: 0;
            padding-top: 50px;
        }

        .container {
            width: 100%;
            max-width: 700px;
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #1a73e8;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .employee-info {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-bottom: 2px solid #eee;
        }

        .employee-info p {
            margin: 5px 0;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 1rem;
        }

        .btn-update {
            width: 100%;
            padding: 15px;
            background-color: #00c698;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 20px;
        }

        .btn-update:hover {
            background-color: #00a87f;
        }

        .message-box {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }

        .message-box.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message-box.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2><i class="fas fa-edit"></i> Adjust Leave Balance</h2>

        <?php if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . $message . "</div>";
        } ?>

        <?php if ($userId): // Gantikan semakan $employeeData dengan semakan $userId
        ?>
            <div class="employee-info">
                <p>Employee: **<?php echo htmlspecialchars($userId); ?>**</p>
                <p>Employee ID: **#<?php echo htmlspecialchars($userId); ?>**</p>
            </div>

            <form method="POST" action="page_22_edit_balance.php">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($userId); ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="annual">Annual Leave (Days):</label>
                        <input type="number" id="annual" name="annual" value="<?php echo htmlspecialchars($balanceData['annual_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="medical">Medical Leave (Days):</label>
                        <input type="number" id="medical" name="medical" value="<?php echo htmlspecialchars($balanceData['medical_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="maternity">Maternity Leave (Days):</label>
                        <input type="number" id="maternity" name="maternity" value="<?php echo htmlspecialchars($balanceData['maternity_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="paternity">Paternity Leave (Days):</label>
                        <input type="number" id="paternity" name="paternity" value="<?php echo htmlspecialchars($balanceData['paternity_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="compassionate">Compassionate Leave (Days):</label>
                        <input type="number" id="compassionate" name="compassionate" value="<?php echo htmlspecialchars($balanceData['compassionate_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="hajj">Hajj Leave (Days):</label>
                        <input type="number" id="hajj" name="hajj" value="<?php echo htmlspecialchars($balanceData['hajj_leave_balance']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="hospitalization">Hospitalization Leave (Days):</label>
                        <input type="number" id="hospitalization" name="hospitalization" value="<?php echo htmlspecialchars($balanceData['hospitalization_leave_balance']); ?>" required>
                    </div>
                    <div></div>
                </div>

                <button type="submit" name="update_balance" class="btn-update"><i class="fas fa-save"></i> Save Balance Update</button>
            </form>
        <?php endif; ?>

        <div class="back-link"><a href="page_22_manage_balances.php">Return to Employee List</a></div>
    </div>
</body>

</html>