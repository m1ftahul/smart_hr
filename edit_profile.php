<?php
session_start();
// The database connection file is assumed to be in English as well, e.g., 'db_connect.php'
require 'db_connect.php'; // Database connection

/**
 * Function to handle redirection with an alert message
 * @param string $message The alert message to display.
 * @param string $location The URL to redirect to.
 */
function redirect_with_alert($message, $location)
{
    $safe_message = addslashes($message);
    // It's safer to use window.location.replace() to prevent the user from going back to the POST form
    echo "<script>alert('{$safe_message}'); window.location.replace('{$location}');</script>";
    exit();
}

// --- 1. AUTHENTICATION & TARGET CHECK ---
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.html");
    exit();
}

$current_user_employee_id = $_SESSION['employee_id_session'] ?? null;
// Admin can edit other users via URL: edit_profile.php?employee_id=E123
$target_employee_id = isset($_GET['employee_id']) ? $_GET['employee_id'] : $current_user_employee_id;

// *** MENGGUNAKAN PERANAN SEBENAR PENGGUNA YANG LOG MASUK ***
$current_user_actual_role = $_SESSION['role'] ?? 'employee';
$is_admin_actual = ($current_user_actual_role === 'HR_Admin' || $current_user_actual_role === 'admin');

if (!$target_employee_id) {
    redirect_with_alert('Invalid session or missing employee ID.', 'login.html');
}

// Determine if the user is viewing their own profile
$is_viewing_own_profile = ($target_employee_id === $current_user_employee_id);
// Determine if the form is editable: Actual Admin edits ANYONE, OR Regular user edits THEMSELVES.
$is_editable = $is_admin_actual || $is_viewing_own_profile;
// Determine the 'readonly' attribute for the form (unless permitted)
$read_only_attribute = $is_editable ? '' : 'readonly';


// INITIAL DATA FETCH (Required to get the Original Email before POST)
$sql_fetch_initial = "
    SELECT u.email, u.id AS user_id
    FROM users u 
    JOIN auth_credentials ac ON u.email = ac.email
    WHERE ac.employee_id = ?
";
$stmt_fetch_initial = $conn->prepare($sql_fetch_initial);
$stmt_fetch_initial->bind_param("s", $target_employee_id);
$stmt_fetch_initial->execute();
$initial_user_data = $stmt_fetch_initial->get_result()->fetch_assoc();
$stmt_fetch_initial->close();

$old_email = $initial_user_data['email'] ?? null;
$target_user_id = $initial_user_data['user_id'] ?? null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // SECURITY CHECK: Only allow POST if it is editable
    if (!$is_editable) {
        redirect_with_alert('Access denied. You do not have permission to modify this profile.', 'edit_profile.php' . ($is_admin_actual && !$is_viewing_own_profile ? '?employee_id=' . urlencode($target_employee_id) : ''));
    }

    // --- POST Data Collection & Sanitation ---
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $kin_name = trim($_POST['kin_name'] ?? '');
    $kin_phone = trim($_POST['kin_phone'] ?? '');
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : null;
    $new_email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $designation = trim($_POST['designation'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $institution = trim($_POST['institution'] ?? '');

    // 🟢 TAMBAHAN BARU UNTUK FAMILY DETAILS
    $marital_status = trim($_POST['marital_status'] ?? '');
    $number_of_children = filter_var(trim($_POST['number_of_children'] ?? 0), FILTER_SANITIZE_NUMBER_INT);


    $email_changed = ($old_email !== $new_email);

    // --- Admin-Only Data (Only retrieve if Admin submits) ---
    // Menggunakan $is_admin_actual untuk memastikan hanya Admin log masuk yang boleh menghantar data ini
    $new_role = $is_admin_actual && isset($_POST['role']) ? trim($_POST['role']) : null;
    $salary = $is_admin_actual && isset($_POST['salary']) ? filter_var(trim($_POST['salary']), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : null;

    $picture_path_db = null;

    // --- Profile Picture Handling Logic (Activated if there is an upload) ---
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $upload_dir = 'profile_images/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed_exts)) {
            // Get the target user's existing profile picture path to delete it later, if needed
            $sql_get_old_pic = "SELECT profile_picture FROM users WHERE id = ?";
            $stmt_old_pic = $conn->prepare($sql_get_old_pic);
            $stmt_old_pic->bind_param("i", $target_user_id);
            $stmt_old_pic->execute();
            $old_pic_path = $stmt_old_pic->get_result()->fetch_assoc()['profile_picture'] ?? null;
            $stmt_old_pic->close();

            $new_file_name = 'profile_' . $target_user_id . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
                $picture_path_db = $file_path;
                // Delete old file if it exists and is not the default
                if ($old_pic_path && $old_pic_path !== 'default_profile.png' && file_exists($old_pic_path)) {
                    // Note: We skip actual deletion for safety in this example. Use `unlink($old_pic_path);` if confirmed.
                }
            } else {
                redirect_with_alert('Error uploading profile image.', 'edit_profile.php' . ($is_admin_actual && !$is_viewing_own_profile ? '?employee_id=' . urlencode($target_employee_id) : ''));
            }
        } else {
            redirect_with_alert('Invalid file type. Only JPG, JPEG, PNG, GIF allowed.', 'edit_profile.php' . ($is_admin_actual && !$is_viewing_own_profile ? '?employee_id=' . urlencode($target_employee_id) : ''));
        }
    }

    // UPDATE CODE
    $conn->begin_transaction();

    try {
        // A. Create a dynamic list of fields to UPDATE users
        // KOD INI BERFUNGSI DENGAN BAIK SELAGI LAJUR qualification DAN institution ADA DALAM DB
        // 🟢 TAMBAH marital_status dan number_of_children di sini
        $sql_parts = [
            "first_name=?",
            "last_name=?",
            "phone=?",
            "kin_name=?",
            "kin_phone=?",
            "designation=?",
            "qualification=?",
            "institution=?",
            "marital_status=?",
            "number_of_children=?"
        ];
        $params = [
            &$first_name,
            &$last_name,
            &$phone,
            &$kin_name,
            &$kin_phone,
            &$designation,
            &$qualification,
            &$institution,
            &$marital_status,
            &$number_of_children // 🟢 Data baharu
        ];
        $types = "sssssssssi"; // s: string (9), i: integer (1)

        // Add other fields dynamically (if they exist/change)
        if ($email_changed) {
            $sql_parts[] = "email=?";
            $params[] = &$new_email;
            $types .= "s";
        }
        if ($picture_path_db !== null) {
            $sql_parts[] = "profile_picture=?";
            $params[] = &$picture_path_db;
            $types .= "s";
        }
        if ($gender !== null) {
            $sql_parts[] = "gender=?";
            // Pastikan nilai gender dihantar jika select box disabled
            $params[] = &$gender;
            $types .= "s";
        }

        // --- Admin-Only Updates (Salary and Role) ---
        if ($is_admin_actual) { // MENGGUNAKAN $is_admin_actual
            if ($salary !== null) {
                $sql_parts[] = "salary=?";
                $params[] = &$salary;
                $types .= "s";
            }
            if ($new_role !== null) {
                $sql_parts[] = "role=?";
                $params[] = &$new_role;
                $types .= "s";

                // *** KEMASKINI PERANAN AUTH_CREDENTIALS JUGA ***
                $sql_auth_role_update = "UPDATE auth_credentials SET role = ? WHERE employee_id = ?";
                $stmt_auth_role = $conn->prepare($sql_auth_role_update);
                $stmt_auth_role->bind_param("ss", $new_role, $target_employee_id);
                if (!$stmt_auth_role->execute()) {
                    throw new Exception("Failed to update role in authentication records.");
                }
                $stmt_auth_role->close();

                // Update the session only if the Admin is editing THEIR OWN role.
                if ($is_viewing_own_profile) {
                    $_SESSION['role'] = $new_role;
                }
            }
        }

        // B. Execute UPDATE on the users table
        $sql_users = "UPDATE users SET " . implode(', ', $sql_parts) . " WHERE id=?";
        $params[] = &$target_user_id; // Target the users record using user_id
        $types .= "i";

        $stmt_users = $conn->prepare($sql_users);

        // Dynamic binding (requires references)
        array_unshift($params, $types);
        call_user_func_array([$stmt_users, 'bind_param'], $params);

        if (!$stmt_users->execute()) {
            throw new Exception("Failed to update user table: " . $stmt_users->error);
        }
        $stmt_users->close();

        // C. UPDATE auth_credentials (Required if email changes)
        if ($email_changed) {
            $sql_auth_update = "UPDATE auth_credentials SET email = ? WHERE employee_id = ?";
            $stmt_auth = $conn->prepare($sql_auth_update);
            $stmt_auth->bind_param("ss", $new_email, $target_employee_id);
            if (!$stmt_auth->execute()) {
                throw new Exception("Failed to update email in authentication records.");
            }
            $stmt_auth->close();

            // Jika email Admin diubah, kemas kini sesi email
            if ($is_viewing_own_profile) {
                $_SESSION['email'] = $new_email;
            }
        }

        $conn->commit();

        // Determine redirect location
        $redirect_location = 'edit_profile.php';
        if ($is_admin_actual && !$is_viewing_own_profile) {
            // Redirect ke halaman yang sama untuk pengguna yang sedang diedit
            $redirect_location = 'edit_profile.php?employee_id=' . urlencode($target_employee_id);
        }

        redirect_with_alert('Profile updated successfully!', $redirect_location);
    } catch (Exception $e) {
        $conn->rollback();
        $redirect_location_fail = 'edit_profile.php' . ($is_admin_actual && !$is_viewing_own_profile ? '?employee_id=' . urlencode($target_employee_id) : '');
        redirect_with_alert('Failed to update profile. DB Error: ' . $e->getMessage(), $redirect_location_fail);
    }
}
// --- 3. FETCH DATA FOR DISPLAY ---
$sql_fetch = "
    SELECT 
        u.*, 
        ac.employee_id, 
        ac.role AS auth_role, -- Guna peranan dari auth_credentials
        ac.hr_verified 
    FROM users u 
    JOIN auth_credentials ac ON u.email = ac.email
    WHERE ac.employee_id = ?
";

$stmt = $conn->prepare($sql_fetch);
$stmt->bind_param("s", $target_employee_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Ganti 'page_5.php' dengan 'edit_details.php' (halaman senarai pekerja)
    redirect_with_alert('User profile not found.', 'edit_details.php');
}

$user = $result->fetch_assoc();
$stmt->close();
// PENTING: Jangan tutup sambungan DB di sini jika POST gagal sebelum ini, tetapi ia telah ditutup dalam Catch blok.
// Jika POST berjaya, sambungan telah ditutup. Oleh itu, kita hanya tutup jika kita berada dalam GET request
// atau jika ada masalah dalam fetch data.
// Kita akan pastikan kita hanya tutup jika fetch data berjaya.
if (isset($conn) && $conn->ping()) {
    $conn->close();
}


// *** KAWALAN AKSES PAPARAN BORANG PERBETULAN KRITIKAL ***
// Peranan pengguna yang diedit
$target_user_role = $user['auth_role'];

// Tentukan jika borang boleh diedit (sama seperti di atas, tetapi diulang untuk kejelasan)
$is_editable = $is_admin_actual || $is_viewing_own_profile;
$read_only_attribute = $is_editable ? '' : 'readonly';

$profile_pic_path = !empty($user['profile_picture']) ? $user['profile_picture'] : 'default_profile.png';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - <?php echo htmlspecialchars($user['first_name']); ?></title>
    <style>
        :root {
            --primary-color: #0b1e5a;
            --secondary-color: #f4f4f4;
            --accent-color: #17a2b8;
            --shadow-color: rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--secondary-color);
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-color);
        }

        /* NEW STYLE: Container for Back Button */
        .top-action-bar {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            /* Button is on the left */
        }

        .back-button {
            padding: 8px 15px;
            background: #6c757d;
            /* Grey color for "Back" */
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: background 0.3s;
        }

        .back-button:hover {
            background: #5a6268;
        }

        /* END NEW STYLE */


        h2 {
            color: var(--primary-color);
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary-color);
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent-color);
            outline: none;
        }

        /* Visual indicator for read-only */
        input[readonly],
        select[disabled],
        /* Menggunakan disabled untuk select */
        textarea[readonly] {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        /* Pastikan input type="file" juga nampak disabled */
        input[type="file"]:disabled {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        /* Admin Button Style */
        .admin-toolbar {
            text-align: right;
            margin-bottom: 20px;
            padding: 10px;
            background: #f0f8ff;
            border-radius: 8px;
            border: 1px solid #cceeff;
        }

        .admin-tool-button {
            padding: 10px 15px;
            background: #28a745;
            /* Green */
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: background 0.3s;
        }

        .admin-tool-button:hover {
            background: #218838;
        }


        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 20px;
            font-weight: bold;
            transition: background 0.3s;
        }

        button[type="submit"]:hover {
            background: #007bff;
        }

        /* Collapsible/Accordion Styles */
        .section-header {
            background: var(--primary-color);
            color: white;
            padding: 15px 20px;
            margin-top: 25px;
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px var(--shadow-color);
        }

        .section-content {
            padding: 20px;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 8px 8px;
            background: #fafafa;
            display: none;
        }

        .section-content.active {
            display: block;
            border-radius: 0 0 8px 8px;
        }

        .section-header.active {
            border-radius: 8px 8px 0 0;
        }

        .profile-pic-container {
            text-align: center;
            margin-bottom: 25px;
        }

        .profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--accent-color);
            box-shadow: 0 0 0 4px #fff, 0 0 10px var(--shadow-color);
        }

        .arrow {
            font-size: 1.5em;
            transition: transform 0.3s;
        }

        .section-header.active .arrow {
            transform: rotate(90deg);
        }

        .admin-warning {
            color: red;
            font-weight: bold;
            padding: 10px;
            background: #ffe0e0;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .restricted-info {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .editable-info {
            background: #ccf8ff;
            color: #0c5460;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="top-action-bar">
            <a href="page_5.php" class="back-button">← Back to Dashboard</a>
        </div>
        <?php
        // 1. ADDITION: DISPLAY ADMIN TOOLBAR
        if ($is_admin_actual): // Menggunakan peranan Admin sebenar
        ?>
            <div class="admin-toolbar">
                <a href="edit_details.php" class="admin-tool-button">Go to Employee Management List (Admin Tool)</a>
                <?php if (!$is_viewing_own_profile): ?>
                    <p style="color:#0b1e5a; margin-top:10px;">⚠️ **ADMIN MODE:** You are currently editing the profile for ID: **<?php echo htmlspecialchars($target_employee_id); ?>**.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h2>Edit Profile: <?php echo htmlspecialchars($user['first_name']); ?></h2>

        <?php
        // DISPLAY READ-ONLY WARNING if a regular user views another profile
        if (!$is_editable && !$is_viewing_own_profile): ?>
            <div class="admin-warning" style="background: #ffe6cc; color: #cc6600;">
                ⚠️ You are viewing someone else's profile. All fields are **Read-Only**.
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_profile.php<?php echo !$is_viewing_own_profile ? '?employee_id=' . urlencode($target_employee_id) : ''; ?>" enctype="multipart/form-data">

            <div class="section-header active" data-target="personal-details">Personal Details <span class="arrow">></span></div>
            <div class="section-content active" id="personal-details">

                <div class="profile-pic-container">
                    <img src="<?php echo htmlspecialchars($profile_pic_path); ?>" class="profile-pic" alt="Profile Picture">
                    <p>Upload New Profile Picture:</p>
                    <?php if ($is_editable): ?>
                        <input type="file" name="profile_picture" accept="image/*">
                    <?php else: ?>
                        <input type="file" name="profile_picture" accept="image/*" disabled>
                        <p class="restricted-info" style="margin-top:5px;">Profile picture update is disabled (Read-Only).</p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" placeholder="Enter your first name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" placeholder="Enter your last name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required <?php echo $read_only_attribute; ?>>
                </div>

                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required <?php echo $is_editable ? '' : 'disabled'; ?>>
                        <option value="">-- Select Gender --</option>
                        <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                    <?php if (!$is_editable && $user['gender']): ?>
                        <input type="hidden" name="gender" value="<?php echo htmlspecialchars($user['gender']); ?>">
                    <?php endif; ?>
                </div>
            </div>

            <div class="section-header" data-target="contact-details">Contact Details <span class="arrow">></span></div>
            <div class="section-content" id="contact-details">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="ali123@gmail.com" value="<?php echo htmlspecialchars($user['email']); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="0123456789" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
            </div>

            <div class="section-header" data-target="kin-details">Next of Kin Details <span class="arrow">></span></div>
            <div class="section-content" id="kin-details">
                <div class="form-group">
                    <label for="kin_name">Next of Kin Name</label>
                    <input type="text" id="kin_name" name="kin_name" placeholder="Miss/Mr/Ms" value="<?php echo htmlspecialchars($user['kin_name'] ?? ''); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
                <div class="form-group">
                    <label for="kin_phone">Next of Kin Phone</label>
                    <input type="tel" id="kin_phone" name="kin_phone" placeholder="0123456789" value="<?php echo htmlspecialchars($user['kin_phone'] ?? ''); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
            </div>

            <div class="section-header" data-target="education-details">Education Qualifications <span class="arrow">></span></div>
            <div class="section-content" id="education-details">
                <p class="editable-info">Note: Employees can edit this section.</p>
                <div class="form-group">
                    <label for="qualification">Highest Qualification</label>
                    <input type="text" id="qualification" name="qualification" placeholder="Bachelor of Computer Science (Sofware Engineering)" value="<?php echo htmlspecialchars($user['qualification'] ?? ''); ?>" <?php echo $read_only_attribute; ?>>
                </div>
                <div class="form-group">
                    <label for="institution">Institution</label>
                    <input type="text" id="institution" name="institution" placeholder="Universiti Teknologi Malaysia" value="<?php echo htmlspecialchars($user['institution'] ?? ''); ?>" <?php echo $read_only_attribute; ?>>
                </div>
            </div>

            <div class="section-header" data-target="family-details">Family Details <span class="arrow">></span></div>
            <div class="section-content" id="family-details">
                <p class="editable-info">Note: Please keep your family details updated.</p>

                <div class="form-group">
                    <label for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status" <?php echo $is_editable ? '' : 'disabled'; ?>>
                        <option value="">-- Select Status --</option>
                        <option value="Single" <?php echo ($user['marital_status'] ?? '') == 'Single' ? 'selected' : ''; ?>>Single</option>
                        <option value="Married" <?php echo ($user['marital_status'] ?? '') == 'Married' ? 'selected' : ''; ?>>Married</option>
                        <option value="Divorced" <?php echo ($user['marital_status'] ?? '') == 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                        <option value="Widowed" <?php echo ($user['marital_status'] ?? '') == 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                    </select>
                    <?php if (!$is_editable && ($user['marital_status'] ?? '')): ?>
                        <input type="hidden" name="marital_status" value="<?php echo htmlspecialchars($user['marital_status']); ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="number_of_children">Number of Children</label>
                    <input type="number" id="number_of_children" name="number_of_children" placeholder="0"
                        value="<?php echo htmlspecialchars($user['number_of_children'] ?? 0); ?>"
                        min="0"
                        <?php echo $read_only_attribute; ?>>
                </div>
            </div>

            <div class="section-header" data-target="job-details-public">Job Details <span class="arrow">></span></div>
            <div class="section-content" id="job-details-public">
                <p class="editable-info">Note: You can update your designation here.</p>

                <div class="form-group">
                    <label for="designation">Designation</label>
                    <input type="text" id="designation" name="designation" placeholder="YOUR POSITION"
                        value="<?php echo htmlspecialchars($user['designation'] ?? ''); ?>" required <?php echo $read_only_attribute; ?>>
                </div>
            </div>


            <div class="section-header <?php echo $is_admin_actual ? 'active' : ''; ?>" data-target="financial-details-admin">Financial Details and Admin Role <span class="arrow">></span></div>
            <div class="section-content <?php echo $is_admin_actual ? 'active' : ''; ?>" id="financial-details-admin">

                <?php if ($is_admin_actual): ?>
                    <p class="admin-warning">You have **Admin access** to edit Financial and Role data.</p>
                <?php elseif ($is_viewing_own_profile): ?>
                    <p class="editable-info">This section shows your private financial data (Read-Only).</p>
                <?php else: ?>
                    <p class="restricted-info">This section is **restricted** for other employees.</p>
                <?php endif; ?>

                <?php if ($is_admin_actual || $is_viewing_own_profile): ?>
                    <div class="form-group">
                        <label for="salary">Salary (RM)</label>
                        <input type="text" id="salary" name="salary"
                            value="<?php echo htmlspecialchars($user['salary'] ?? 'Confidential'); ?>"
                            <?php echo $is_admin_actual ? '' : 'readonly'; ?>>
                    </div>
                <?php endif; ?>

                <hr>

                <?php if ($is_admin_actual): // MENGGUNAKAN PERANAN ADMIN SEBENAR 
                ?>
                    <div class="form-group">
                        <label for="role">User Role</label>
                        <select id="role" name="role">
                            <option value="employee" <?php echo ($target_user_role ?? '') == 'employee' ? 'selected' : ''; ?>>Employee</option>
                            <option value="HR_Admin" <?php echo ($target_user_role ?? '') == 'HR_Admin' || ($target_user_role ?? '') == 'admin' ? 'selected' : ''; ?>>HR Admin</option>
                        </select>
                    </div>
                <?php else: ?>
                    <p>Current Role: **<?php echo htmlspecialchars(ucfirst($target_user_role ?? 'Employee')); ?>**</p>
                    <?php if (!$is_viewing_own_profile): ?>
                        <p class="restricted-info" style="margin-top:10px;">Role editing is **restricted** to HR Admin only.</p>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

            <?php
            // 2. HIDE SUBMIT BUTTON if Read-Only (Another user is viewing)
            if ($is_editable): ?>
                <button type="submit">Save Changes</button>
            <?php endif; ?>
        </form>
    </div>
    <script>
        // JavaScript for Collapsible/Accordion functionality (Unchanged)
        const headers = document.querySelectorAll('.section-header');

        headers.forEach(header => {
            header.addEventListener('click', () => {
                const targetId = header.getAttribute('data-target');
                const content = document.getElementById(targetId);
                const arrow = header.querySelector('.arrow');

                const isActive = header.classList.toggle('active');
                content.classList.toggle('active');

                if (isActive) {
                    content.style.display = 'block';
                    if (arrow) arrow.style.transform = 'rotate(90deg)';
                } else {
                    content.style.display = 'none';
                    if (arrow) arrow.style.transform = 'rotate(0deg)';
                }
            });
        });

        document.querySelectorAll('.section-header.active').forEach(header => {
            const arrow = header.querySelector('.arrow');
            if (arrow) {
                arrow.style.transform = 'rotate(90deg)';
            }
            const content = document.getElementById(header.getAttribute('data-target'));
            if (content) {
                content.style.display = 'block';
            }
        });
    </script>
</body>

</html>