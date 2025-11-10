<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
if (!isset($_SESSION['usn_ssn'])) { http_response_code(401); echo 'Unauthorized'; exit; }

$user = $_SESSION['usn_ssn'];
$current_session = session_id();

$sql = "UPDATE user_sessions
        SET logout_time = UTC_TIMESTAMP(), last_activity = UTC_TIMESTAMP()
        WHERE user_identifier = ? AND session_id != ? AND logout_time IS NULL";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user, $current_session]);

echo 'ok';
