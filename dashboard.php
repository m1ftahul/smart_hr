<?php
session_start();
require_once "db_connect.php";
date_default_timezone_set('Asia/Kuala_Lumpur');

// 1. Check if user is logged in
if (!isset($_SESSION['employee_id_session'])) {
    header("Location: login.html");
    exit();
}

$employee_id = $_SESSION['employee_id_session'];

// KOD LOGIK ATTENDANCE (CLOCK-IN/OUT) DIBUANG.
// $has_checked_in = false;
// $current_date = date('Y-m-d');
// Query check-in DIBUANG.

// 2. Fetch user data
$stmt_get_user_data = $conn->prepare("
    SELECT u.id AS user_id, u.first_name, u.last_name
    FROM auth_credentials ac
    JOIN users u ON ac.email = u.email
    WHERE ac.employee_id = ?
");
$stmt_get_user_data->bind_param("s", $employee_id);
$stmt_get_user_data->execute();
$user_result = $stmt_get_user_data->get_result();

if (!$user = $user_result->fetch_assoc()) {
    die("Error: User data not found.");
}
$user_id = $user['user_id'];
$stmt_get_user_data->close();

// 3. Fetch profile picture
$stmt_pic = $conn->prepare("
    SELECT u.profile_picture
    FROM users u
    JOIN auth_credentials ac ON u.email = ac.email 
    WHERE ac.employee_id = ?
");
$stmt_pic->bind_param("s", $employee_id);
$stmt_pic->execute();
$res_pic = $stmt_pic->get_result();
$pic_data = $res_pic->fetch_assoc();
$stmt_pic->close();

$profile_pic_path = !empty($pic_data['profile_picture']) ? $pic_data['profile_picture'] : 'avatar.jpg';

// 4. Fetch Employee Tasks
$stmt = $conn->prepare("SELECT title, description, due_date FROM tasks WHERE employee_id = ? ORDER BY due_date ASC");
$stmt->bind_param("s", $employee_id);
$stmt->execute();
$tasks = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        /* CSS yang berkaitan dengan modal kehadiran dan butang clock-in DIBUANG */
        body {
            background-color: #d1c8b9;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            width: 90%;
            max-width: 10000px;
            text-align: center;
        }

        .tabs {
            background-color: #ececec;
            border-radius: 30px;
            display: flex;
            padding: 5px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 50px;
        }

        .tab {
            flex: 1;
            padding: 10px 0;
            border-radius: 25px;
            font-weight: 500;
            color: #555;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab.active {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            font-weight: 600;
        }

        /* Preview popup */
        .tab-preview {
            position: absolute;
            top: 55px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            padding: 10px;
            width: 250px;
            z-index: 100;
            display: none;
        }

        .tab-preview img {
            width: 100%;
            border-radius: 8px;
        }

        .profile-card {
            background-color: #0b1e5a;
            border-radius: 20px;
            padding: 30px 20px;
            color: #fff;
            position: relative;
            margin-bottom: 20px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .profile-img-container {
            pointer-events: none;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #ffc107;
            border: 5px solid #fff;
            position: absolute;
            top: -50px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .profile-img {
            width: 100%;
            height: auto;
            object-fit: cover;
        }

        .profile-name {
            margin-top: 60px;
            font-size: 1.5rem;
            font-weight: 600;
        }

        /* .check-in-btn CSS DIBUANG */

        .greeting-card {
            background-color: #172c72;
            color: #fff;
            padding: 20px;
            border-radius: 20px;
            text-align: left;
            margin-bottom: 20px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .greeting-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }

        .greeting-text {
            font-size: 0.9rem;
            margin: 5px 0 0;
            }

        /* --- NEW REMINDER/TO-DO CARD STYLES --- */
        .card {
            background-color: #fff;
            border-radius: 20px;
            padding: 20px;
            text-align: left;
            margin-bottom: 40px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-header h3 {
            margin: 0;
            font-size: 1.2rem;
            color: #0b1e5a;
            font-weight: 600;
        }

        .card-header .material-icons {
            color: #0b1e5a;
            cursor: pointer;
            font-size: 28px;
        }

        .todo-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .todo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
            color: #555;
            font-size: 0.95rem;
        }

        .todo-item:last-child {
            border-bottom: none;
        }

        .todo-item p {
            margin: 0;
            flex-grow: 1;
            padding-right: 10px;
        }

        .calendar-circle {
            background-color: #8bb1b8;
            color: #fff;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            margin: 0 auto 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .calendar-month {
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .calendar-day {
            font-size: 1.5rem;
            font-weight: 600;
        }
        .attendance-wrapper {
    background: #ffdf7e; /* honey yellow */
    border-radius: 20px;
    padding: 20px;
    margin: 20px 0;
    border: 2px solid #e3c15f;
    box-shadow: 0 8px 15px rgba(0,0,0,0.15);
}


        /* Semua CSS Modal dan Toast Notification DIBUANG */
    </style>
</head>

<body>
<div class="container">

<div class="tabs">
    <div class="tab active">Dashboard</div>
    <div class="tab">Company</div>
    <div class="tab-preview" id="tab-preview"></div>
</div>

<div class="profile-card">
    <div class="profile-img-container">
        <img src="<?php echo htmlspecialchars($profile_pic_path) . '?v=' . time(); ?>" class="profile-img">
    </div>
    <div class="profile-name" data-employee-id="<?= htmlspecialchars($employee_id); ?>">
        <?= htmlspecialchars($user['first_name'] . " " . $user['last_name']); ?>
    </div>
</div>

<!-- Face Attendance Scanner -->
<div class="attendance-wrapper">
    <?php include "attendance.php"; ?>
</div>

<div class="greeting-card">
    <h2 class="greeting-title">Good Morning, <?= htmlspecialchars($user['first_name']); ?></h2>
    <p class="greeting-text">Have a productive day!</p>
</div>

<div class="calendar-circle">
    <div class="calendar-month" id="month"></div>
    <div class="calendar-day" id="day"></div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Reminders</h3>
        <a href="page_2.html"><span class="material-icons">add_circle_outline</span></a>
    </div>

    <ul class="todo-list">
        <li class="todo-item">Upload complete onboarding documents</li>
        <li class="todo-item">Follow up with client regarding documents</li>
        <li class="todo-item">Wireframe design for LMS</li>
        <li class="todo-item">Prepare case study for next IT project</li>
        <li class="todo-item">Follow up with customer</li>

        <?php if ($tasks->num_rows > 0): ?>
            <?php while ($task = $tasks->fetch_assoc()): ?>
                <li class="todo-item">
                    <?= htmlspecialchars($task['title']); ?>
                    <?php if (!empty($task['due_date'])): ?>
                        <small>(<?= htmlspecialchars($task['due_date']); ?>)</small>
                    <?php endif; ?>
                </li>
            <?php endwhile; ?>
        <?php else: ?>
            <li class="todo-item">No extra reminders yet.</li>
        <?php endif; ?>
    </ul>
</div>
</div>

<script>
// Calendar display
const date = new Date();
document.getElementById('month').textContent = date.toLocaleDateString('en-US',{weekday:'short'}).toUpperCase();
document.getElementById('day').textContent = date.getDate();

// Tab preview and navigation
const previews = {
    "Dashboard": "dashboard_preview.png",
    "Company": "company_preview.png"
};

const previewBox = document.getElementById('tab-preview');
const tabs = document.querySelectorAll('.tab');

tabs.forEach(tab => {
    tab.addEventListener('mouseenter', () => {
        const tabName = tab.textContent.trim();
        if (previews[tabName]) {
            previewBox.innerHTML = `<img src="${previews[tabName]}" alt="${tabName} preview">`;
            previewBox.style.left = (tab.offsetLeft + tab.offsetWidth / 2 - 125) + "px";
            previewBox.style.display = 'block';
        }
    });

    tab.addEventListener('mouseleave', () => previewBox.style.display = 'none');

    tab.addEventListener('click', () => {
        const tabName = tab.textContent.trim();
        window.location.href = tabName === "Dashboard" 
            ? "page_5.php" 
            : "page_5_company.php";

        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
    });
});
</script>

</body>
</html>