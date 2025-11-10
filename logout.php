<?php
// logout.php
// Records logout time into user_sessions, then destroys the session and redirects to login.

session_start();

// grab the identifier before we remove session data
$user_identifier = $_SESSION['usn_ssn'] ?? null;
$session_id_before = session_id();

// include DB and tracker (adjust path if your includes folder is elsewhere)
require_once __DIR__ . '/includes/db_connect.php';        // must provide $conn (mysqli)
require_once __DIR__ . '/includes/session_tracker.php';   // provides record_logout_mysqli()

// attempt to record logout (graceful if function or conn missing)
if (isset($conn) && function_exists('record_logout_mysqli')) {
    // pass the user identifier (may be null) so fallback update by identifier will also run
    record_logout_mysqli($conn, $user_identifier);
} else {
    // fallback: try a direct update if $conn exists and function missing
    if (isset($conn)) {
        $now = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $stmt = $conn->prepare("UPDATE user_sessions SET logout_time = ?, last_activity = ? WHERE session_id = ? AND logout_time IS NULL");
        if ($stmt) {
            $stmt->bind_param('sss', $now, $now, $session_id_before);
            $stmt->execute();
            $stmt->close();
        }
        if ($user_identifier) {
            $stmt2 = $conn->prepare("UPDATE user_sessions SET logout_time = ?, last_activity = ? WHERE user_identifier = ? AND logout_time IS NULL");
            if ($stmt2) {
                $stmt2->bind_param('sss', $now, $now, $user_identifier);
                $stmt2->execute();
                $stmt2->close();
            }
        }
    }
}

// finally clear session and redirect
session_unset();
session_destroy();

// optionally regenerate session id for safety on next session
if (function_exists('session_regenerate_id')) {
    session_regenerate_id(true);
}

header("Location: login.php");
exit;
