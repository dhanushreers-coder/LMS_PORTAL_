<?php
include '../includes/db_connect.php';

if (isset($_GET['file'])) {
    $file = basename($_GET['file']); // Prevent directory traversal
    $filePath = "../uploads/materials/" . $file;

    if (file_exists($filePath)) {
        // Force browser to download
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        flush();
        readfile($filePath);
        exit;
    } else {
        echo "<script>alert('File not found!'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('Invalid request!'); window.history.back();</script>";
}
?>
