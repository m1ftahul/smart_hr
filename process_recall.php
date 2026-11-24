// process_recall.php (Contoh Logik PHP)
<?php
// ... Sambungan Pangkalan Data ($conn) ...

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil data dari borang
    $applicationId = $_POST['application_id']; // Anda perlu menambahkannya dalam HTML
    $userId = $_POST['user_id'];               // Anda perlu menambahkannya dalam HTML
    $duration = $_POST['duration'];           // Anda perlu mengambil nilai "5" dari lajur Duration

    // 2. Pulihkan Baki Cuti Pekerja (Tambah semula hari cuti)
    $sql_restore_balance = "UPDATE leave_balances 
                            SET annual_leave_balance = annual_leave_balance + ? 
                            WHERE user_id = ?";

    $stmt_restore = $conn->prepare($sql_restore_balance);
    $stmt_restore->bind_param("ii", $duration, $userId);

    if ($stmt_restore->execute()) {
        // 3. Tukar Status Permohonan Cuti kepada 'Recalled' atau 'Cancelled'
        $sql_update_status = "UPDATE leave_applications 
                              SET status = 'Recalled' 
                              WHERE id = ?";

        $stmt_status = $conn->prepare($sql_update_status);
        $stmt_status->bind_param("i", $applicationId);

        if ($stmt_status->execute()) {
            echo "Leave recovery was successful. Employee's leave balance has been added back.";
        } else {
            echo "Error updating application status.";
        }
        $stmt_status->close();
    } else {
        echo "Error restoring leave balance.";
    }
    $stmt_restore->close();
}
// ... Tutup sambungan ...
?>