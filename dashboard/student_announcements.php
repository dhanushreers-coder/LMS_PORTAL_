<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// ✅ Run session/role check BEFORE including navbar
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'student') {
    header("Location: ../login.php");
    exit;
}

// ✅ Now include the navbar safely (HTML starts after headers)
include '../includes/navbar.php';

// Fetch announcements
$sql = "SELECT * FROM announcements 
        WHERE audience IN ('All', 'Student') 
        ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Announcements | LMS Portal</title>
<!-- navbar.php already includes Bootstrap & Icons -->
<style>
.ann-list .list-group-item {
  border-radius: 8px;
  border: 1px solid #eef2f6;
  background: #fff;
  margin-bottom: 12px;
  padding: 18px;
}
.page-title { margin-bottom: 18px; }
.announcement-meta { font-size: 0.9rem; color: #6b7280; }
.ai-summary { color: #6b7280; margin-top: 10px; }
@media (max-width: 991px) {
  .main-content { padding: 18px !important; }
}
</style>
</head>
<body class="bg-light">

<!-- MAIN CONTENT (navbar.php expects pages to use this wrapper) -->
<div class="main-content">
  <div class="container-fluid">
    <h3 class="fw-bold text-primary page-title">
      <i class="bi bi-megaphone"></i> Latest Announcements
    </h3>

    <?php if ($result && $result->num_rows > 0): ?>
      <div class="ann-list">
        <?php while ($row = $result->fetch_assoc()): ?>
          <div class="list-group-item">
            <h5 class="text-primary fw-bold mb-1"><?= htmlspecialchars($row['title']) ?></h5>
            <div class="announcement-meta mb-2">
              <?= htmlspecialchars($row['category']) ?> • <?= htmlspecialchars($row['created_at']) ?>
            </div>
            <div class="mb-2"><?= nl2br(htmlspecialchars($row['message'])) ?></div>
            <?php if (!empty($row['ai_summary'])): ?>
              <div class="ai-summary"><strong>AI Summary:</strong> <?= htmlspecialchars($row['ai_summary']) ?></div>
            <?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No announcements available yet.</div>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
