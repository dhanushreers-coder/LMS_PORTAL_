<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If user not logged in, redirect
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: http://localhost/LMSPORTAL/login.php");
    exit;
}

// Ensure role exists in session
if (!isset($_SESSION['role'])) {
    // Fetch role if not already stored
    require_once 'db_connect.php';
    $id = (int)$_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $_SESSION['role'] = $row['role'];
    } else {
        // Invalid session, logout
        session_destroy();
        header("Location: http://localhost/LMSPORTAL/login.php");
        exit;
    }
}

// Function to fetch logged-in user details
function get_logged_in_user($conn) {
    if (!isset($_SESSION['user_id'])) return null;
    $id = (int)$_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, "SELECT id, role, name, email, usn_ssn, profile_pic FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($res);
}
?>
