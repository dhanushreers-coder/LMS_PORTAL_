<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "lmsportal";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    // Return JSON instead of HTML
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit;
}
?>
