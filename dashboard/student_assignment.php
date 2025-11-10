<?php
// student_assignment.php — view and download only

include __DIR__ . '/../includes/db_connect.php';
include __DIR__ . '/../includes/session_check.php';
include __DIR__ . '/../includes/navbar.php';

$user = get_logged_in_user($conn);
if (!$user) {
    header("Location: ../login.php");
    exit;
}

// Fetch assignments
$sql = "SELECT * FROM assignments ORDER BY uploaded_on DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Assignments - LMS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: #f8fafc;
      font-family: 'Segoe UI', sans-serif;
    }
    .main-content {
      margin-left: 260px;
      padding: 30px;
    }
    .assignment-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.08);
      padding: 20px;
      border-left: 6px solid #1d4ed8;
    }
    .btn-view, .btn-download {
      background: #1d4ed8;
      color: #fff;
      border-radius: 6px;
      padding: 6px 14px;
      text-decoration: none;
      display: inline-block;
    }
    .btn-view:hover, .btn-download:hover {
      background: #163fbf;
      color: #fff;
    }
    @media(max-width:991px) {
      .main-content {
        margin-left: 0;
        padding: 18px;
      }
    }
  </style>
</head>
<body>
<div class="main-content">
  <h3 class="fw-bold mb-4 text-primary">
    <i class="bi bi-file-earmark-text"></i> Assignments
  </h3>

  <?php if ($result && $result->num_rows > 0): ?>
    <div class="row g-4">
      <?php while ($row = $result->fetch_assoc()):
        $file_raw = basename($row['file_path']);
      ?>
      <div class="col-md-6">
        <div class="assignment-card">
          <h5><?= htmlspecialchars($row['title']) ?></h5>
          <p><?= nl2br(htmlspecialchars($row['description'])) ?></p>
          <p><strong>Subject Code:</strong> <?= htmlspecialchars($row['subject_code']) ?></p>
          <p><strong>Deadline:</strong> <?= htmlspecialchars($row['deadline']) ?></p>
          <div class="mt-3">
            <a href="view_assignment.php?file=<?= urlencode($file_raw) ?>" 
               class="btn-view" target="_blank" rel="noopener">
              <i class="bi bi-eye"></i> View
            </a>
            <a href="download.php?file=<?= urlencode($file_raw) ?>" 
               class="btn-download">
              <i class="bi bi-download"></i> Download
            </a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="alert alert-info text-center mt-4">
      No assignments available yet.
    </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
