<?php
// login.php - Reviewed and Streamlined

session_start();
require_once 'db_connect.php';

global $conn;

/**
 * Redirects the user to a specified location after showing a JavaScript alert.
 * * @param string $message The message to display in the alert.
 * @param string $location The URL to redirect to.
 */
function redirect_with_alert($message, $location)
{
    // Escapes single quotes for safe embedding in JavaScript string
    $safe_message = addslashes($message);
    echo "<script>alert('{$safe_message}'); window.location.href='{$location}';</script>";
    exit();
}

// Check for database connection failure immediately
if (!isset($conn) || $conn->connect_error) {
    redirect_with_alert("Database connection error.", 'login.html'); // English Text
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize email input
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // 1. Fetch authentication data using Prepared Statement
    $sql = "SELECT employee_id, password_hash, role FROM auth_credentials WHERE email = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        // Log the preparation error for debugging
        error_log("SQL Prepare Failed: " . $conn->error); // English Text
        redirect_with_alert('Login system error (SQL Prepare Failed).', 'login.html'); // English Text
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $auth_data = $result->fetch_assoc();
        $stmt->close();

        // 2. Verify password
        if (password_verify($password, $auth_data['password_hash'])) {

            // 3. Fetch Name and Picture from the 'users' table
            $q = $conn->prepare("SELECT first_name, last_name, profile_picture FROM users WHERE email = ?");
            $q->bind_param("s", $email);
            $q->execute();
            $user_data = $q->get_result()->fetch_assoc();
            $q->close();

            // 4. Set Session Variables
            $_SESSION['loggedin'] = true;
            $_SESSION['user_email'] = $email;
            $_SESSION['role'] = $auth_data['role'];
            $_SESSION['employee_id_session'] = $auth_data['employee_id'];

            $full_name = trim($user_data['first_name'] . " " . $user_data['last_name']);
            $_SESSION['user_full_name'] = $full_name;

            $pic_path = !empty($user_data['profile_picture']) ? $user_data['profile_picture'] : 'avatar.jpg';
            $_SESSION['profile_picture_path'] = $pic_path;


            // ***************************************************************
            // 5. NEW REDIRECTION BASED ON USER REQUEST
            // HR Admin & Employee will go to page_5.php
            // ***************************************************************
            header("Location: dashboard.php");
            exit();
        } else {
            redirect_with_alert('Invalid password.', 'login.html'); // English Text
        }
    } else {
        $stmt->close();
        redirect_with_alert('Email not found.', 'login.html'); // English Text
    }
} else {
    // If the page is accessed via GET request (not POST), redirect to login page
    header("Location: login.html");
    exit();
}
