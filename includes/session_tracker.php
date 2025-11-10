<?php
// includes/session_tracker.php (mysqli)
// Put this file in your includes/ folder

// Record login: call after session is set (record_login_mysqli($conn, $user_identifier))
function record_login_mysqli($conn, string $user_identifier) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $session_id = session_id();
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $now = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

    $sql = "INSERT INTO user_sessions (user_identifier, session_id, ip_address, user_agent, login_time, last_activity)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return; // graceful
    $stmt->bind_param('ssssss', $user_identifier, $session_id, $ip, $ua, $now, $now);
    $stmt->execute();
    $stmt->close();
}

// Record logout: call before session_destroy()
function record_logout_mysqli($conn, ?string $user_identifier = null) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $session_id = session_id();
    $now = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

    $sql = "UPDATE user_sessions SET logout_time = ?, last_activity = ? WHERE session_id = ? AND logout_time IS NULL";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('sss', $now, $now, $session_id);
        $stmt->execute();
        $stmt->close();
    }

    if ($user_identifier) {
        $sql2 = "UPDATE user_sessions SET logout_time = ?, last_activity = ? WHERE user_identifier = ? AND logout_time IS NULL";
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->bind_param('sss', $now, $now, $user_identifier);
            $stmt2->execute();
            $stmt2->close();
        }
    }
}

// Update last activity on protected pages
function update_last_activity_mysqli($conn) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $session_id = session_id();
    $now = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

    $sql = "UPDATE user_sessions SET last_activity = ? WHERE session_id = ? AND logout_time IS NULL";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ss', $now, $session_id);
        $stmt->execute();
        $stmt->close();
    }
}
