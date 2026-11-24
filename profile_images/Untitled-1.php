$upload_dir = 'profile_images/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        redirect_with_alert('Failed to create image folder.', 'dashboard.php');
    }
}
