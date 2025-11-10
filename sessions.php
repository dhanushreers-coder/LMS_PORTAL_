<?php
// sessions.php - debug-friendly, mysqli version
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
session_start();

// do not include session_check.php because that may redirect HTML -> break fetch
require_once __DIR__ . '/includes/db_connect.php'; // expects $conn (mysqli)

// Basic auth check (no redirect) - return 401 JSON if not logged in
if (!isset($_SESSION['usn_ssn'])) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized', 'message' => 'Not logged in or session expired.']);
    exit;
}

$user = $_SESSION['usn_ssn'];

try {
    $sql = "SELECT id, session_id, ip_address, user_agent,
            DATE_FORMAT(login_time, '%Y-%m-%dT%H:%i:%s.000Z') AS login_time,
            CASE WHEN logout_time IS NULL THEN NULL ELSE DATE_FORMAT(logout_time, '%Y-%m-%dT%H:%i:%s.000Z') END AS logout_time
            FROM user_sessions
            WHERE user_identifier = ?
            ORDER BY login_time DESC
            LIMIT 50";

    if (!isset($conn)) {
        http_response_code(500);
        echo json_encode(['error' => 'db_connection_missing', 'message' => 'Database connection ($conn) not found in includes/db_connect.php']);
        exit;
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'prepare_failed', 'message' => $conn->error]);
        exit;
    }

    $stmt->bind_param('s', $user);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();

    echo json_encode(['data' => $data]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'exception', 'message' => $e->getMessage()]);
    exit;
}
