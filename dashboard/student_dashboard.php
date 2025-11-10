<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// Include the shared navbar + sidebar (LMS Portal header + layout)
include '../includes/navbar.php';


$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role'] ?? '') !== 'student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $user['id'];

// --- Fetch Data ---
// Total Courses
$total_courses = 0;
$res = mysqli_query($conn, "SELECT COUNT(DISTINCT subject_code) AS total FROM materials");
if ($res) {
    $r = mysqli_fetch_assoc($res);
    $total_courses = (int)$r['total'];
}

// Total Assignments
$total_assignments = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM assignments");
if ($res) {
    $r = mysqli_fetch_assoc($res);
    $total_assignments = (int)$r['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Student Dashboard | LMS Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- navbar.php already includes Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* Page-specific styling */
    body {
      background: #f8fafc;
      font-family: "Segoe UI", sans-serif;
    }

    .main-content {
      margin-left: 260px;
      padding: 80px 28px 28px 28px;
      transition: margin-left .25s ease;
    }

    @media (max-width: 991px) {
      .main-content {
        margin-left: 0;
        padding: 78px 18px 18px 18px;
      }
    }

    .card-box {
      background: linear-gradient(180deg, #3f62d9, #3453c6);
      color: #fff;
      border-radius: 10px;
      padding: 20px;
      text-align: center;
      transition: transform .18s ease;
      min-height: 120px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .card-box h5 {
      font-size: 14px;
      color: #cbd5e1;
      margin-bottom: 6px;
    }

    .card-box h3 {
      font-size: 28px;
      font-weight: 700;
      margin: 0;
    }
  </style>
</head>
<body>

<!-- MAIN CONTENT -->
<div class="main-content">
  <div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h3 class="fw-bold text-primary mb-0">
        <i class="bi bi-speedometer2"></i> Dashboard
      </h3>
    </div>

    <div class="row g-4">
      <div class="col-md-6 col-lg-4">
        <div class="card-box">
          <h5>Total Courses</h5>
          <h3><?= $total_courses ?></h3>
        </div>
      </div>

      <div class="col-md-6 col-lg-4">
        <div class="card-box">
          <h5>Total Assignments</h5>
          <h3><?= $total_assignments ?></h3>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS (if navbar.php didn’t include it) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php if(isset($_SESSION['user_id'])) include '../includes/chat_widget.php'; ?>