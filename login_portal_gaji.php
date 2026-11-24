<?php
// Start PHP session at the very top of the script
session_start();

// Include database connection file
require 'config.php';

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Collect and sanitize input
    $input_id = trim($_POST['employee_id']);
    $input_password = $_POST['password'];

    // 2. Gunakan Prepared Statement untuk keselamatan
    //    - Guna jadual 'auth_credentials' (berdasarkan imej skema anda)
    //    - Guna lajur 'password_hash' (berdasarkan imej skema anda)
    $sql = "SELECT employee_id, password_hash, role, email 
            FROM auth_credentials 
            WHERE employee_id = ?";

    $stmt = $conn->prepare($sql);

    // Check if statement was prepared successfully
    if ($stmt === false) {
        $error_message = "Database Error: Failed to prepare statement.";
    } else {
        // Bind parameter 's' (string) kepada $input_id
        $stmt->bind_param("s", $input_id);
        $stmt->execute();
        $result = $stmt->get_result();

        // 3. Check search results and process login
        if ($result && $result->num_rows == 1) {
            $row = $result->fetch_assoc();

            // Verify password against the hashed password in the database
            if (password_verify($input_password, $row['password_hash'])) {

                // Login Successful! Set SESSION
                $_SESSION['loggedin'] = true;

                // Set session data yang penting
                $_SESSION['employee_id_session'] = $row['employee_id'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['email'] = $row['email'];

                // Redirect to the payslip history page
                header("Location: payroll_history.php");
                exit;
            } else {
                // Error: Incorrect password
                $error_message = "Invalid ID or Password.";
            }
        } else {
            // Error: Employee ID not found
            $error_message = "Employee ID does not exist.";
        }

        $stmt->close();
    }

    // Pastikan connection ditutup
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Employee Payroll Portal Login</title>
    <style>
        /*
        ======================================
        GENERAL & LAYOUT STYLES
        ======================================
        */
        body {
            font-family: 'Poppins', sans-serif;
            /* Gradient Background for a modern, engaging look */
            background: linear-gradient(135deg, #f4f4f9 0%, #e0e7ff 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            /* Ensure the body scroll is hidden so the header doesn't move it */
            overflow: hidden;
            position: relative;
            /* Needed for absolute positioning of header */
        }

        /*
        ======================================
        HEADER STYLES (Kept for the existing HTML structure)
        ======================================
        */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Using a crisp white with a subtle border for the header */
            background-color: #ffffff;
            padding: 15px 50px;
            /* Increased padding */
            border-bottom: 1px solid #e0e0e0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            /* Soft shadow for lift */
            width: 100%;
            position: absolute;
            /* Changed from fixed to absolute, relative to body */
            top: 0;
            left: 0;
            z-index: 1000;
            box-sizing: border-box;
        }

        .logo-text {
            font-weight: 700;
            /* Bolder logo text */
            font-size: 22px;
            color: #333;
        }

        .nav-links {
            display: flex;
            gap: 40px;
            /* Increased gap */
        }

        .nav-link {
            text-decoration: none;
            color: #888;
            /* Softer gray for inactive links */
            padding: 5px 0;
            position: relative;
            transition: color 0.3s ease;
        }

        .nav-link.active {
            color: #333;
            font-weight: 600;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            left: 50%;
            /* Center the underline */
            transform: translateX(-50%);
            bottom: -15px;
            width: 100%;
            height: 4px;
            /* Slightly thinner underline */
            background-color: #ff9900;
            /* Brighter orange for visual interest */
            border-radius: 2px;
        }

        .nav-link:not(.active):hover {
            color: #007bff;
            /* Highlight non-active links on hover */
        }

        .header-icons {
            display: flex;
            gap: 25px;
            /* Increased gap */
            color: #666;
        }

        .header-icons .fa-solid,
        .header-icons .material-icons {
            cursor: pointer;
            font-size: 20px;
            /* Slightly larger icons */
            opacity: 0.9;
            transition: color 0.3s ease;
        }

        .header-icons .fa-solid:hover,
        .header-icons .material-icons:hover {
            color: #007bff;
        }


        /*
        ======================================
        LOGIN FORM STYLES
        ======================================
        */
        .login-container {
            /* Glassmorphism/Neumorphism inspired background */
            background: rgba(255, 255, 255, 0.95);
            padding: 50px;
            /* Increased padding */
            border-radius: 15px;
            /* Softer corners */
            /* More prominent, softer shadow */
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(255, 255, 255, 0.5);
            width: 100%;
            max-width: 400px;
            /* Slightly wider */
            text-align: center;
            /* Animation on load */
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        h2 {
            color: #007bff;
            /* Main brand blue */
            margin-bottom: 35px;
            font-weight: 600;
            font-size: 1.8em;
        }

        label {
            display: block;
            text-align: left;
            margin-bottom: 8px;
            /* Slightly more space */
            font-weight: 500;
            color: #555;
            /* Neutral dark gray */
            font-size: 0.95em;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 14px;
            /* Larger inputs for touch and sight */
            margin-bottom: 25px;
            border: 2px solid #ddd;
            /* Thicker, light border */
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.3s, box-shadow 0.3s;
            font-size: 1em;
        }

        /* Input Focus Effect */
        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            outline: none;
        }

        button {
            width: 100%;
            /* Modern Gradient Button */
            background-image: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 16px;
            /* Larger button */
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.15em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
            /* Lifted appearance */
            transition: transform 0.2s ease, box-shadow 0.3s ease;
        }

        button:hover {
            /* Subtle change on hover and a slight lift */
            background-image: linear-gradient(45deg, #0056b3, #007bff);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.4);
        }

        .error {
            color: #dc3545;
            background-color: #f8d7da;
            /* Light red background for error box */
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
            font-weight: 500;
            margin-top: -10px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9em;
        }

        /*
        ======================================
        DASHBOARD BUTTON STYLES (MATCHING LOGIN)
        ======================================
        */
        .dashboard-copy-btn {
            /* Penting: Ini meminjam semua gaya dari pemilih 'button' asal anda */
            background-image: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.15em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
            transition: transform 0.2s ease, box-shadow 0.3s ease;
            text-decoration: none;
            /* Buang garis bawah pautan */

            /* Penyesuaian Layout: Sama seperti butang blok */
            display: block;
            text-align: center;
            margin-top: 15px;
            /* Jarak dari butang Log In di atasnya */
        }

        .dashboard-copy-btn:hover {
            /* Menggunakan gaya hover yang sama seperti butang asal */
            background-image: linear-gradient(45deg, #0056b3, #007bff);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.4);
        }
    </style>
</head>

<body>

    <div class="login-container">
        <h2>Employee Login</h2>
        <form action="login_portal_gaji.php" method="POST">
            <label for="employee_id">Employee ID:</label> <input type="text" id="employee_id" name="employee_id" required oninput="this.value = this.value.toUpperCase()">

            <label for="password">Password:</label> <input type="password" id="password" name="password" required>

            <?php if (!empty($error_message)): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>

            <button type="submit">Log In</button>
        </form>
        <a href="page_5.php" class="dashboard-copy-btn">
            RETURN TO DASHBOARD
        </a>
    </div>
</body>

</html>