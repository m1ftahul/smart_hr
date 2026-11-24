<?php
// hr_admin_sidebar.php (HR Admin Dashboard Sidebar)
session_start();

// Retrieving data from the session set by login.php (Assumed login.php is functional)
$user_full_name = $_SESSION['user_full_name'] ?? 'Guest User';
$user_role = $_SESSION['role'] ?? 'Unknown Role';
// Set the profile picture path. Use 'avatar.jpg' as default if no session/path is found.
$profile_pic_path = $_SESSION['profile_picture_path'] ?? 'avatar.jpg';

// Role validation (HR_Admin is required to view this dashboard)
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'HR_Admin') {
    // If you want to enforce redirection to the login page if the session is invalid,
    // uncomment the line below:
    // header("Location: login.html"); 
    // exit();
}

// Sanitize output
$safe_user_full_name = htmlspecialchars($user_full_name);
$safe_user_role = htmlspecialchars($user_role);
$safe_profile_pic_path = htmlspecialchars($profile_pic_path);

// Path to the main dashboard page
$dashboard_link = "hr_kolaj.html";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>HR Admin Sidebar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<style>
    /* General & Layout */
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #333;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        /* Important for full-screen sidebar */
        margin: 0;
    }

    .dashboard-container {
        display: flex;
        min-height: 100vh;
    }


    /* Sidebar */
    .sidebar {
        background-color: #0d1a2f;
        color: #fff;
        width: 260px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        /* Ensure the Log Out button stays at the bottom */
        box-sizing: border-box;
    }

    .logo-section {
        padding-bottom: 20px;
        margin-bottom: 20px;
        justify-items: center;
    }

    .logo {
        max-width: 150px;
        height: auto;
        display: block;
        margin-left: -15px;
    }

    .user-info {
        display: flex;
        align-items: center;
        background-color: #1a2d4a;
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 10px;
    }

    .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .user-details h3 {
        margin: 0 0 5px 0;
        font-size: 1em;
    }

    .user-details .role {
        margin: 0;
        font-size: 0.8em;
        color: #a7b1c2;
    }

    .nav-list {
        list-style: none;
        padding: 0;
        margin: 0 0 20px 0;
    }

    .nav-heading {
        color: #a7b1c2;
        font-size: 0.8em;
        text-transform: uppercase;
        margin-bottom: 10px;
        padding-left: 10px;
        font-weight: bold;
    }

    .nav-item a {
        display: flex;
        align-items: center;
        color: #fff;
        text-decoration: none;
        padding: 10px 15px;
        border-radius: 5px;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Add CSS to remove blue outline on links with target='main' */
    .nav-item a:focus,
    .logout-btn:focus {
        outline: none;
    }

    .nav-item a i {
        margin-right: 15px;
        font-size: 1.1em;
        color: #a7b1c2;
    }

    .nav-item a span {
        flex-grow: 1;
    }

    .nav-item a .notification {
        background-color: #ff4d4f;
        color: #fff;
        border-radius: 5px;
        padding: 2px 6px;
        font-size: 0.8em;
        margin-left: 10px;
    }

    .nav-item.active a {
        background-color: #ffc107;
        color: #0d1a2f;
        font-weight: bold;
    }

    .nav-item.active a i {
        color: #0d1a2f;
    }

    .nav-item:not(.active) a:hover {
        background-color: #ffc107;
        color: black;
        font-weight: bold;
    }

    /* Logout Button */
    .logout-btn {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 12px 15px;
        background-color: #ff4d4f;
        color: #fff;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1em;
        font-weight: bold;
        transition: background-color 0.3s ease;
        margin-top: auto;
        text-decoration: none;
        /* Important for link */
    }

    .logout-btn i {
        margin-right: 10px;
    }

    .logout-btn:hover {
        background-color: #e04443;
    }
</style>
</head>

<body>

    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="logo-section">
                <img src="logo.jpg" alt="smartHR Logo" class="logo">
            </div>

            <div class="user-info">
                <div class="avatar">
                    <img src="<?php echo $safe_profile_pic_path; ?>" alt="<?php echo $safe_user_full_name; ?>">
                </div>
                <div class="user-details">
                    <h3><?php echo $safe_user_full_name; ?></h3>
                    <p class="role"><?php echo $safe_user_role; ?></p>
                </div>
            </div>
            <ul class="nav-list">
                <li class="nav-heading">Features</li>
                <li class="nav-item">
                    <a href="register_face.php" target="main"><i class="fas fa-users"></i> <span>Register face for clock-IN/OUT</span></a>
                </li>
            </ul>

            <ul class="nav-list">
                <li class="nav-heading">Attendance</li>
                <li class="nav-item">
                    <a href="hr_attendance_list.php" target="main">
                        <i class="fas fa-list-alt"></i>
                        <span>Attendance List</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="hr_attendance_report.php" target="main">
                        <i class="fas fa-file-excel"></i>
                        <span>Attendance Report</span>
                    </a>
                </li>
            </ul>


            <ul class="nav-list">
                <li class="nav-heading">Organization</li>
                <li class="nav-item">
                    <a href="hr_registration_form.html" target="main"><i class="fas fa-user-plus"></i>
                        <span>Register Employee ID Payroll</span></a>
                </li>
                <li class="nav-item">
                    <a href="admin_signup.php" target="main"><i class="fas fa-user-plus"></i>
                        <span>Register HR Admin </span></a>
                </li>
                <li class="nav-item" data-page="leave-content">
                    <a href="page_21.php" target="main"><i class="fas fa-sun"></i> <span>Employee
                            Management</span></a>
                </li>
            </ul>

            <ul class="nav-list">
                <li class="nav-heading">KRIS Pay</li>
                <li class="nav-item">
                    <a href="hr_payroll_form.html" target="main"><i class="fas fa-clipboard-check"></i>
                        <span> Payroll management</span></a>
                </li>
            </ul>
            <a href="#" id="logoutButton" class="logout-btn">
                <i class="fas fa-power-off"></i> Log Out
            </a>

        </aside>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navItems = document.querySelectorAll('.nav-item a');
            const logoutBtn = document.getElementById('logoutButton'); // 🎯 Get the Log Out button

            // 1. Logic for Active Nav Item
            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    // Remove 'active' class from all items
                    document.querySelectorAll('.nav-item').forEach(li => {
                        li.classList.remove('active');
                    });

                    // Add 'active' class to the clicked item (the parent <li>)
                    this.closest('.nav-item').classList.add('active');
                });
            });

            // 2. Logic for Log Out with Confirmation and Redirecting the Main Window ⚠️
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();

                    // Display the confirmation dialog
                    if (confirm("Are you sure you want to log out?")) {
                        // IMPORTANT: Use window.top.location.href to ensure the 
                        // ENTIRE page (including the parent frame) is redirected to login.php.
                        window.top.location.href = "login.php";
                    }
                });
            }
        });
    </script>
</body>

</html>