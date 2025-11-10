<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// Auth check BEFORE any output
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role'] ?? '') !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

// include shared navbar/sidebar (must be after auth checks)
include '../includes/navbar.php';

// use faculty identifier (usn_ssn) for queries
$faculty_id = $conn->real_escape_string($user['usn_ssn'] ?? '');

// Counts (prepared statements)
$materialCount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM materials WHERE uploaded_by = ?");
$stmt->bind_param("s", $faculty_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) $materialCount = (int)$row['total'];
$stmt->close();

$assignmentCount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM assignments WHERE uploaded_by = ?");
$stmt->bind_param("s", $faculty_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) $assignmentCount = (int)$row['total'];
$stmt->close();

// Recent uploads
$escapedFaculty = $conn->real_escape_string($faculty_id);
$recentUploadsSql = "
    (SELECT title AS name, 'Material' AS type, uploaded_on AS date 
     FROM materials WHERE uploaded_by='{$escapedFaculty}')
    UNION
    (SELECT title AS name, 'Assignment' AS type, uploaded_on AS date 
     FROM assignments WHERE uploaded_by='{$escapedFaculty}')
    ORDER BY date DESC LIMIT 5
";
$recentUploads = $conn->query($recentUploadsSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Faculty Dashboard | LMS Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <style>
    /* Page-specific styles */
    .main-content {
      margin-left: var(--sidebar-width);
      padding: calc(var(--navbar-height) + 20px) 28px 28px;
      transition: margin-left .25s ease;
      box-sizing: border-box;
    }
    body.sidebar-collapsed .main-content { margin-left: var(--sidebar-collapsed-width); }

    .card {
      border: none;
      border-radius: 12px;
      background-color: #fff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      padding: 18px;
    }
    .stats-card h6 { color:#6b7280; font-weight:500; }
    .stats-card h3 { font-weight:700; color:#1e3a8a; }
    .recent-list li { border-bottom: 1px solid #f1f5f9; }
    .recent-list li:last-child { border-bottom: none; }
    @media (max-width:991px) {
      .main-content { padding: calc(var(--navbar-height) + 12px) 14px 14px; }
    }
  </style>
</head>
<body>

<div class="main-content" id="mainContent">
  <div class="container-fluid">

    <!-- Dashboard Counters -->
    <div class="row g-4 mb-3">
      <div class="col-md-3">
        <div class="card stats-card text-center">
          <h6>Total Materials</h6>
          <h3><?= $materialCount ?></h3>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card stats-card text-center">
          <h6>Total Assignments</h6>
          <h3><?= $assignmentCount ?></h3>
        </div>
      </div>
    </div>

    <!-- Recent Activity Only -->
    <div class="row g-4">
      <div class="col-lg-8 col-md-10">
        <div class="card">
          <h5 class="mb-3">Recent Activity</h5>
          <ul class="list-group recent-list">
            <?php if ($recentUploads && $recentUploads->num_rows > 0): ?>
              <?php while ($r = $recentUploads->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <i class="bi bi-file-earmark-text text-primary"></i>
                    <strong class="ms-1"><?= htmlspecialchars($r['name']) ?></strong>
                    <span class="badge bg-light text-dark ms-2"><?= htmlspecialchars($r['type']) ?></span>
                  </div>
                  <small class="text-muted"><?= date('d M, h:i A', strtotime($r['date'])) ?></small>
                </li>
              <?php endwhile; ?>
            <?php else: ?>
              <li class="list-group-item text-muted">No recent uploads.</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </div>

  </div>
</div>

<?php if(isset($_SESSION['user_id'])) include '../includes/chat_widget.php'; ?>

</body>
</html>
