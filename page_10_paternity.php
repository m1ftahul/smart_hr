<?php
// page_10_paternity.php - Paternity Leave Application Form
session_start();

// Replace with the correct DB connection file name
include 'db_settings.php'; // ENSURE THIS FILE CONTAINS $conn = new mysqli(...)

// 1. SECURITY VALIDATION
if (!isset($_SESSION['employee_id_session'])) {
    header('Location: user_signin.php');
    exit();
}

$employeeId = $_SESSION['employee_id_session'];

$message = '';
$message_type = '';
$current_balance = 0;

// Set Maximum Paternity Leave Eligibility (7 Calendar days)
$MAX_PATERNITY_LEAVE = 7; 
$leave_type = 'Paternity Leave';
$upload_dir = 'uploads/leave_documents/';
$return_to_work_date = '---';

// Ensure the upload directory exists and is writable
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


// --- HELPER FUNCTIONS ---

// Paternity Leave is usually calculated as CALENDAR days.
function count_calendar_days($start, $end)
{
    if (empty($start) || empty($end)) {
        return 0;
    }
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    if ($start_ts > $end_ts) {
        return 0;
    }
    // Counts ALL DAYS, including the end date
    $days = floor(($end_ts - $start_ts) / (60 * 60 * 24)) + 1; 
    return $days;
}

function calculate_return_date($end_date)
{
    // Calculates the first WORKING DAY after the leave.
    if (empty($end_date)) return '---';

    $return_ts = strtotime('+1 day', strtotime($end_date));

    while (true) {
        $day_of_week = date('N', $return_ts); // 1 (Monday) to 7 (Sunday)
        if ($day_of_week >= 1 && $day_of_week <= 5) { // Monday to Friday
            return date('Y-m-d', $return_ts);
        }
        $return_ts = strtotime('+1 day', $return_ts);
    }
}


// 2. Get Gender, Marital Status, and Paternity Leave Balance
$details_sql = "
    SELECT 
        lb.paternity_leave_balance, -- Ensure this column exists in the leave_balances table
        u.gender,
        u.marital_status 
    FROM leave_balances lb
    JOIN auth_credentials ac ON lb.employee_id = ac.employee_id 
    JOIN users u ON ac.email = u.email 
    WHERE lb.employee_id = ?
";
$stmt_details = $conn->prepare($details_sql);
$stmt_details->bind_param("s", $employeeId);
$stmt_details->execute();
$details_result = $stmt_details->get_result();
$user_details = $details_result->fetch_assoc();
$stmt_details->close();

if ($user_details) {
    $current_balance = $user_details['paternity_leave_balance'] ?? 0; 
    $user_gender = $user_details['gender'];
    $user_marital_status = $user_details['marital_status'];
} else {
    $user_gender = 'Unknown';
    $user_marital_status = 'Unknown';
}

// Check if user is MALE AND MARRIED
$is_male = (isset($user_gender) && $user_gender === 'Male');
$is_married = (isset($user_marital_status) && $user_marital_status === 'Married');

// If not male OR not married, terminate the process
if (!$is_male) {
    $message = "Sorry, you are not eligible to apply for Paternity Leave. Only married male employees are allowed.";
    $message_type = 'error';
} elseif (!$is_married) {
    $message = "Sorry, you are not eligible to apply for Paternity Leave. Eligibility is restricted to male employees with **Married** status.";
    $message_type = 'error';
}

// 3. APPLICATION FORM PROCESS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_leave']) && $is_male && $is_married) {
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $reason = $_POST['reason'] ?? 'Paternity Leave';
    $document_filename = NULL;

    $temp_address = $_POST['temp_address'] ?? NULL;
    $contact_number = $_POST['contact_number'] ?? NULL;

    $days_requested = count_calendar_days($start_date, $end_date);
    $return_to_work_date = calculate_return_date($end_date); 

    // VALIDATION
    if (empty($start_date) || empty($end_date)) {
        $message = "Please fill in both Start Date and End Date.";
        $message_type = 'error';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $message = "Start Date cannot be after End Date.";
        $message_type = 'error';
    } elseif ($days_requested <= 0) {
        $message = "The application must cover at least 1 calendar day.";
        $message_type = 'error';
    } 
    // Max 7 days check
    elseif ($days_requested > $MAX_PATERNITY_LEAVE) { 
        $message = "Paternity Leave is limited to a maximum of **{$MAX_PATERNITY_LEAVE} calendar days**.";
        $message_type = 'error';
    }
    // Balance check
    elseif ($days_requested > $current_balance) {
         $message = "Insufficient Paternity Leave balance. Your current balance is **{$current_balance} days**.";
         $message_type = 'error';
    } 
    // REQUIRED DOCUMENT FILE VALIDATION
    elseif (!isset($_FILES['support_document']) || $_FILES['support_document']['error'] !== 0) {
        $message = "The Supporting Document (Child's Birth Certificate/Wife's Certification of Delivery) is **MANDATORY** to upload."; 
        $message_type = 'error';
    }
    // VALIDATION: Contact Number Required
    elseif (empty($contact_number)) {
        $message = "Contact Number during Leave is mandatory.";
        $message_type = 'error';
    }


    if (empty($message_type)) {
        // 4. FILE UPLOAD PROCESS
        if (isset($_FILES['support_document']) && $_FILES['support_document']['error'] === 0) {

            $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
            $file_mimetype = mime_content_type($_FILES['support_document']['tmp_name']);
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file_mimetype, $allowed_types)) {
                $message = "File type not allowed. Only PDF, JPEG, or PNG.";
                $message_type = 'error';
            } elseif ($_FILES['support_document']['size'] > $max_size) {
                $message = "File size exceeds 5MB.";
                $message_type = 'error';
            } else {
                $ext = pathinfo($_FILES['support_document']['name'], PATHINFO_EXTENSION);
                // Unique Paternity file name
                $document_filename = $employeeId . '_Paternity_' . time() . '.' . $ext; 
                $target_file = $upload_dir . $document_filename;

                if (!move_uploaded_file($_FILES['support_document']['tmp_name'], $target_file)) {
                    $message = "File upload error. Please try again.";
                    $message_type = 'error';
                    $document_filename = NULL;
                }
            }
        } else {
             $message = "File upload error. Please ensure the supporting document file is uploaded.";
             $message_type = 'error';
        }
    }

    // 5. SUBMIT TO DATABASE
    if (empty($message_type)) {
        $status = 'Pending';
        $applied_on = date('Y-m-d H:i:s');

        $insert_sql = "INSERT INTO leave_applications (employee_id, start_date, end_date, duration, leave_type, reason, support_document, status, applied_on, return_date, temp_address, phone_number) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt_insert = $conn->prepare($insert_sql);
        $stmt_insert->bind_param(
            "sssdssssssss",
            $employeeId,
            $start_date,
            $end_date,
            $days_requested,
            $leave_type,
            $reason,
            $document_filename,
            $status,
            $applied_on,
            $return_to_work_date,
            $temp_address,
            $contact_number
        );

        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            $conn->close();
            // Redirect message
            header("Location: page_6.php?alert=" . urlencode("Paternity Leave application for {$days_requested} days successfully submitted. Awaiting HR approval."));
            exit();
        } else {
            $message = "Database Error: Failed to process request. Please check column names: " . $conn->error;
            $message_type = 'error';
            $stmt_insert->close();
        }
    }
}

if (isset($conn) && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paternity Leave Application</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            /* Paternity Leave Colors (Deep Blue) */
            --primary-color: #0d47a1; 
            /* Deep Blue (Primary Text & Buttons) */
            --accent-color: #42a5f5; 
            /* Light Blue (For Focus/Accent) */
            --bg-color: #e3f2fd; 
            /* Very Light Blue (Background) */
            --card-color: #fff;
            /* White (Form Card) */
            --success-color: #4CAF50;
            /* Standard Green for Success/Return Date */
            --error-color: #721c24;
            /* Dark Red */
            /* Specific Paternity Balance Colors */
            --balance-bg: #bbdefb;
            /* Lighter Blue */
            --balance-text: #0d47a1;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            margin: 0;
            padding: 20px;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        /* 2. MAIN CARD (FORM) */
        .leave-form-container {
            width: 100%;
            max-width: 600px;
            background-color: var(--card-color);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1), 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-top: 50px;
            border: 1px solid #e0e6ed;
        }

        .leave-form-container.disabled {
            opacity: 0.6;
        }


        /* 3. TITLE */
        .header-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .header-title h2 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .header-title p {
            font-size: 1rem;
            color: #777;
        }

        /* 4. LEAVE SUMMARY DISPLAY */
        .balance-info {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 30px;
            padding: 0 !important;
            background-color: transparent !important;
        }

        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            background-color: var(--bg-color);
            box-shadow: inset 3px 3px 6px #d1d9e6, inset -3px -3px 6px var(--card-color);
        }

        /* Specific styling for Eligibility and Balance boxes (Paternity colors) */
        .balance-info>div {
            background-color: var(--balance-bg);
            color: var(--balance-text);
            box-shadow: 3px 3px 8px rgba(0, 0, 0, 0.05);
        }

        .balance-info p {
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 5px;
        }

        .balance-info strong {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            display: block;
            margin-top: 3px;
        }

        /* 5. FORM ELEMENTS */
        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--primary-color);
            font-size: 1rem;
        }

        input[type="date"],
        input[type="file"],
        input[type="tel"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: #fcfdff;
        }

        input[type="date"]:focus,
        input[type="file"]:focus,
        input[type="tel"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(66, 165, 245, 0.3); /* Light focus glow Blue */
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* 6. RETURN TO WORK DATE (Standard Green) */
        #return_date_display {
            display: block !important;
            text-align: center !important;
            padding: 18px !important;
            margin-bottom: 25px;
            border-radius: 12px !important;
            background-color: #e8f5e9 !important;
            /* Light Green Background */
            border: 1px solid #c8e6c9 !important;
            color: var(--success-color) !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            font-size: 1.2rem !important;
        }

        #return_date_display::before {
            content: "Return to Work Date: ";
            font-weight: 500;
            color: var(--success-color);
            display: inline !important;
        }

        /* 7. SUBMIT BUTTON */
        .btn-submit {
            width: 100%;
            padding: 15px;
            background-color: var(--primary-color);
            /* Deep Blue */
            color: var(--card-color);
            border: none;
            border-radius: 10px;
            font-size: 1.15rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.1s;
            box-shadow: 0 5px 15px rgba(13, 71, 161, 0.3);
            margin-top: 30px;
        }

        .btn-submit:hover:not(:disabled) {
            background-color: #083274;
            box-shadow: 0 7px 20px rgba(13, 71, 161, 0.4);
        }

        .btn-submit:disabled {
            background-color: #ccc;
            color: #666;
            cursor: not-allowed;
            box-shadow: none;
        }


        /* 8. FEEDBACK MESSAGES */
        .message-box {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .message-box.error {
            background-color: #f8d7da;
            color: var(--error-color);
            border: 1px solid #f5c6cb;
        }

        /* 9. BACK LINK */
        .back-link {
            display: block;
            text-align: center;
            margin-top: 30px;
            font-size: 0.95rem;
        }

        .back-link a {
            color: #3f51b5;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .back-link a:hover {
            text-decoration: none;
            background-color: rgba(63, 81, 181, 0.05);
        }
    </style>
</head>

<body>
    <div class="leave-form-container <?php echo ((!$is_male || !$is_married) && empty($message)) ? 'disabled' : ''; ?>">

        <div class="header-title">
            <h2>Paternity Leave Application</h2>
            <p>Please **MANDATORILY** upload supporting documents (Child's Birth Certificate/Wife's Certification of Delivery).</p>
        </div>

        <?php
        if (!empty($message)) {
            echo "<div class='message-box {$message_type}'>" . htmlspecialchars($message) . "</div>";
        }
        ?>

        <div class="balance-info">
            <div class="summary-box">
                <p>Total Maximum Entitlement:</p>
                <strong><?php echo $MAX_PATERNITY_LEAVE; ?> days</strong>
            </div>
            <div class="summary-box">
                <p>Current Leave Balance:</p>
                <strong><?php echo $current_balance; ?> days</strong>
            </div>
        </div>

        <form method="POST" action="page_10_paternity.php" enctype="multipart/form-data">

            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($leave_type); ?>">

            <div class="form-group">
                <label for="start_date">Leave Start Date: <span style="color: red;">*</span></label>
                <input type="date" id="start_date" name="start_date" required onchange="calculateReturnDate()" <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>>
            </div>

            <div class="form-group">
                <label for="end_date">Leave End Date: <span style="color: red;">*</span></label>
                <input type="date" id="end_date" name="end_date" required onchange="calculateReturnDate()" <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>>
            </div>

            <div class="form-group">
                <label>Return to Work Date (Working Day):</label>
                <div id="return_date_display">
                    <?php echo $return_to_work_date !== '---' ? date("d/m/Y", strtotime($return_to_work_date)) : 'Please select date'; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_number">Contact Number During Leave: <span style="color: red;">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" required placeholder="Example: 012-3456789" <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>>
            </div>

            <div class="form-group">
                <label for="temp_address">Address During Leave:</label>
                <textarea id="temp_address" name="temp_address" rows="3" placeholder="Your full address while on leave..." <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>></textarea>
            </div>


            <div class="form-group">
                <label for="support_document">Upload Supporting Document (Child's Birth Cert/Wife's Delivery Cert): <span style="color: red;">*Mandatory</span></label>
                <input type="file" id="support_document" name="support_document" accept=".pdf, .jpg, .jpeg, .png" required <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>> 
                <small style="color: #777;">*Only PDF, JPEG, PNG files are allowed (Max 5MB).</small>
            </div>

            <div class="form-group">
                <label for="reason">Reason for Application (Optional):</label>
                <textarea id="reason" name="reason" rows="4" placeholder="Example: Birth of child..." <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>></textarea>
            </div>

            <button type="submit" name="apply_leave" class="btn-submit" <?php echo ($is_male && $is_married) ? '' : 'disabled'; ?>>Submit Application</button>
        </form>

        <div class="back-link">
            <a href="page_6.php">Back to Leave Dashboard</a>
        </div>
    </div>
</body>

<script>
    // JAVASCRIPT FUNCTION to calculate the return to work date (working day)
    function calculateReturnDateJS(end_date_str) {
        if (!end_date_str) return 'Please select date';

        let end_date = new Date(end_date_str + 'T00:00:00');
        if (isNaN(end_date.getTime())) return 'Please select date';

        let return_date = new Date(end_date);
        return_date.setDate(return_date.getDate() + 1);

        while (true) {
            let day_of_week = return_date.getDay(); 
            // 0 (Sunday) to 6 (Saturday). Working days: 1 (Monday) to 5 (Friday)
            if (day_of_week >= 1 && day_of_week <= 5) { 
                const day = String(return_date.getDate()).padStart(2, '0');
                const month = String(return_date.getMonth() + 1).padStart(2, '0');
                const year = return_date.getFullYear();
                return `${day}/${month}/${year}`;
            }
            return_date.setDate(return_date.getDate() + 1);
        }
    }

    function calculateReturnDate() {
        const startDateInput = document.getElementById('start_date').value;
        const endDateInput = document.getElementById('end_date').value;
        const returnDateDisplay = document.getElementById('return_date_display');

        if (startDateInput && endDateInput && new Date(startDateInput) <= new Date(endDateInput)) {
            const returnDateStr = calculateReturnDateJS(endDateInput);
            returnDateDisplay.innerHTML = returnDateStr;
        } else {
            returnDateDisplay.innerHTML = 'Please select date';
        }
    }

    // Call function on load and when dates change
    document.addEventListener('DOMContentLoaded', calculateReturnDate);
</script>

</html>