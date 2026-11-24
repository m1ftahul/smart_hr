<?php
// forgot_password.php - All-in-One: Display Form & Process Email
session_start();
require 'db_connect.php'; 
date_default_timezone_set('Asia/Kuala_Lumpur');

// --- 1. REQUIRE PHPMailer LIBRARY ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// WARNING: Ensure these file paths are CORRECT relative to this file's location.
require 'PHPMailer/src/Exception.php'; 
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Simple alert and redirect function
function redirect_with_alert($message, $location)
{
    $safe_message = addslashes($message);
    // Uses $location to redirect after displaying the alert
    echo "<script>alert('{$safe_message}'); window.location.href='{$location}';</script>";
    exit();
}

global $conn;
$alert_message = '';
$alert_location = '';

// ==============================================================================
// 2. POST PROCESS: RECEIVE EMAIL & SEND LINK
// ==============================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $alert_location = 'forgot_password.php'; // Default redirect location

    // Check if email exists in auth_credentials
    $stmt = $conn->prepare("SELECT employee_id FROM auth_credentials WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user_data = $result->fetch_assoc();
        $stmt->close();

        // 3. Generate Security Token
        $token = bin2hex(random_bytes(50));
        $expires = date("Y-m-d H:i:s", time() + 3600); // Token expires in 1 hour

        // 4. Save Token to 'password_resets' table
        $sql_insert_token = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)";
        
        $stmt_token = $conn->prepare($sql_insert_token);
        $stmt_token->bind_param("sss", $email, $token, $expires);
        $stmt_token->execute();
        $stmt_token->close();

        // 5. Build Reset Link
        $base_url = 'http://localhost/smart_hr/'; // <<-- CHANGE TO YOUR ACTUAL DOMAIN URL
        $reset_link = $base_url . 'reset_password.php?token=' . $token . '&email=' . urlencode($email);

        // 6. Send Email using PHPMailer
        $mail = new PHPMailer(true);
        try {
            // Server Settings (MUST BE CHANGED)
            $mail->isSMTP();
            $mail->Host       = 'YOUR_SMTP_HOST'; // e.g., smtp.gmail.com
            $mail->SMTPAuth   = true;
            $mail->Username   = 'YOUR_EMAIL';      
            $mail->Password   = 'YOUR_PASSWORD';   
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
            $mail->Port       = 587; 

            // Recipients and Email Content
            $mail->setFrom('YOUR_EMAIL', 'HR System Support');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'HR System Password Reset Request';
            $mail->Body    = "
                <h1>Reset Your Password</h1>
                <p>We received a request to reset your password. Please click the link below to proceed:</p>
                <p><a href=\"{$reset_link}\">CLICK HERE TO RESET PASSWORD</a></p>
                <p>This link will expire in 1 hour.</p>
            ";

            $mail->send();
            
            $alert_message = "A reset link has been sent to: {$email}. Please check your email (including spam folder).";
            $alert_location = 'login.html'; // Redirect to login after successful email send

        } catch (Exception $e) {
            error_log("Email sending failed. Mailer Error: {$mail->ErrorInfo}");
            $alert_message = "Failed to send email. Please contact IT support. Mailer Error: {$mail->ErrorInfo}";
            $alert_location = 'forgot_password.php';
        }

    } else {
        // Email does not exist (Standard security practice: hide specific error)
        $alert_message = "If this email exists in our system, a reset link has been sent.";
        $alert_location = 'login.html';
    }
    
    // Execute alert and redirect after POST processing
    redirect_with_alert($alert_message, $alert_location);
}
// ==============================================================================
// 3. FORM DISPLAY (GET REQUEST)
// ==============================================================================
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS Copied from your login.html */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            display: flex;
            width: 90%;
            max-width: 1200px;
            background-color: #fff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }

        .left-panel {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .left-panel h1 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .left-panel p {
            font-size: 1rem;
            color: #777;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 1rem;
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 1rem;
        }

        .sign-in-btn {
            width: 100%;
            padding: 15px;
            background-color: #0b1e5a;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .sign-in-btn:hover {
            background-color: #172c72;
        }

        .right-panel {
            flex: 1;
            background-image: url('hr.jpg'); 
            background-size: cover;
            background-position: center;
            padding: 40px;
            color: #fff;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            text-align: center;
        }

        .right-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1;
        }

        .right-content {
            position: relative;
            z-index: 2;
        }

        .right-content h2 {
            font-size: 2.2rem;
            font-weight: 600;
            margin: 0;
            line-height: 1.3;
        }

        .right-content h2 span {
            font-weight: 700;
            color: #ffc107;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }

            .left-panel {
                padding: 30px;
            }

            .right-panel {
                min-height: 250px;
            }

            .right-content h2 {
                font-size: 1.8rem;
            }
        }

        .back-to-login {
            display: block;
            margin-top: 15px;
            text-align: center;
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="left-panel">
            <h1>Reset Password</h1>
            <p>Enter your email address. We will send you a link to set a new password.</p>
            
            <form action="forgot_password.php" method="POST">
                <div class="form-group">
                    <label for="email">E-mail Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <button type="submit" class="sign-in-btn">Send Reset Link</button>

                <a href="login.html" class="back-to-login">Back to Login</a>
            </form>
        </div>

        <div class="right-panel">
            <div class="right-content">
                <h2>
                    Manage all <span class="highlight">HR Operations</span> s in one Centralized Office Hub.
                </h2>
            </div>
        </div>
    </div>

</body>

</html>