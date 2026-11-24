<?php
// page_25_view_support_doc.php - Skrip untuk memaparkan Dokumen Sokongan Cuti
session_start();
include 'db_settings.php';

// PENGESAHAN KESELAMATAN (HANYA UNTUK HR ADMIN)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'HR Admin') {
    header('Location: user_signin.php');
    exit();
}

$leave_id = $_GET['leave_id'] ?? null;
$error_message = '';
$file_path = '';
$file_name = ''; // Tambah pemboleh ubah ini

if (!$leave_id || !is_numeric($leave_id)) {
    $error_message = "Error: Leave Application ID is invalid or missing.";
} else {
    // 1. Dapatkan nama fail dari pangkalan data
    $sql = "SELECT support_document FROM leave_applications WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $application = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    if ($application) {
        $file_name = $application['support_document']; // Isi pemboleh ubah $file_name

        // Semak jika ada nama fail, dan nama fail itu bukan 'Tiada'
        if (!empty($file_name) && $file_name !== 'Tiada') {

            // Tentukan direktori muat naik. Pastikan folder ini wujud di server anda!
            $upload_dir = 'uploads/documents/';
            $file_path = $upload_dir . $file_name;

            // 2. Semak jika fail wujud di server
            if (!file_exists($file_path)) {
                $error_message = "The supporting document file was not found on the server: *" . htmlspecialchars($file_name) . "*";
                $file_path = ''; // Kosongkan path jika fail tiada
            }
        } else {
            $error_message = "No supporting documents were uploaded for this application ID #{$leave_id}**.";
        }
    } else {
        $error_message = "Leave request ID #{$leave_id}** not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Sokongan | Smart HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .card {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            text-align: center;
        }

        .icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .error-card .icon {
            color: #dc3545;
        }

        .success-card .icon {
            color: #00c698;
        }

        h2 {
            margin-top: 0;
            font-size: 1.8rem;
            font-weight: 600;
            color: #333;
        }

        p {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .btn-back {
            background-color: #1a73e8;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .btn-back:hover {
            background-color: #155bb5;
        }

        .file-link {
            color: #ff9800;
            text-decoration: none;
            font-weight: 600;
            display: block;
            margin: 15px 0;
            font-size: 1.1rem;
        }

        .file-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="card <?php echo $file_path ? 'success-card' : 'error-card'; ?>">
            <?php if ($file_path): ?>
                <div class="icon"><i class="fas fa-file-alt"></i></div>
                <h2>Document Found</h2>
                <p>Please click the link below to view or download supporting documents for ID Application #<?php echo htmlspecialchars($leave_id); ?>.</p>

                <a href="<?php echo htmlspecialchars($file_path); ?>" target="_blank" class="file-link">
                    <i class="fas fa-eye"></i> View Document: <?php echo htmlspecialchars($file_name); ?>
                </a>

                <a href="page_21.php" class="btn-back"><i class="fas fa-arrow-left"></i> Return to HR Dashboard</a>

            <?php else: ?>
                <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                <h2>Document None</h2>
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <a href="page_21.php" class="btn-back"><i class="fas fa-arrow-left"></i> Return to HR Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>