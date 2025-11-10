<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// ✅ Check faculty login first (before including navbar)
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

// ✅ Handle scheduling new live class
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject          = trim($_POST['subject'] ?? '');
    $meeting_id       = trim($_POST['meeting_id'] ?? '');
    $meeting_password = trim($_POST['meeting_password'] ?? '');
    $meeting_link     = trim($_POST['meeting_link'] ?? '');
    $class_date       = $_POST['class_date'] ?? '';
    $class_time       = $_POST['class_time'] ?? '';
    $recording_link   = trim($_POST['recording_link'] ?? '');
    $uploaded_by      = $user['name'] ?? '';
    $faculty_id       = $user['id'] ?? 0;

    if ($subject && $meeting_link && $class_date && $class_time) {
        $stmt = $conn->prepare("INSERT INTO live_classes 
            (subject, faculty_id, meeting_link, meeting_id, meeting_password, class_date, class_time, recording_link, uploaded_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisssssss", $subject, $faculty_id, $meeting_link, $meeting_id, $meeting_password, $class_date, $class_time, $recording_link, $uploaded_by);

        if ($stmt->execute()) {
            $success = "✅ Live class scheduled successfully!";
        } else {
            $error = "❌ Database error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "⚠️ Please fill in all required fields (Subject, Meeting Link, Date, and Time).";
    }
}

// ✅ Fetch all scheduled classes
$query = "SELECT * FROM live_classes WHERE faculty_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();

// ✅ Include global navbar + sidebar AFTER login check
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Live Classes | LMS Portal</title>

<style>
body {
  background: #f8fafc;
  font-family: "Segoe UI", sans-serif;
}
.main-content {
  margin-left: var(--sidebar-width);
  padding: calc(var(--navbar-height) + 20px) 30px 30px;
  transition: all 0.3s ease;
}
body.sidebar-collapsed .main-content {
  margin-left: var(--sidebar-collapsed-width);
}

.card {
  border-radius: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
.table thead {
  background: #2563eb;
  color: white;
}
.btn-join {
  background-color: #2563eb;
  color: white;
}
.btn-watch {
  background-color: #16a34a;
  color: white;
}
</style>
</head>

<body>

<!-- MAIN CONTENT -->
<div class="main-content">
  <div class="container-fluid">
    <h3 class="fw-bold mb-4 text-primary">
      <i class="bi bi-camera-video"></i> Faculty Live Classes
    </h3>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php elseif (!empty($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
      <h5><i class="bi bi-plus-circle text-primary"></i> Schedule New Live Class</h5>
      <form method="POST">
        <div class="row g-3 mt-2">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Subject Name *</label>
            <input type="text" name="subject" class="form-control" placeholder="Enter Subject Name" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meeting ID</label>
            <input type="text" name="meeting_id" class="form-control" placeholder="Zoom/Meet ID">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meeting Password</label>
            <input type="text" name="meeting_password" class="form-control" placeholder="Enter Meeting Password">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Meeting Link *</label>
            <input type="url" name="meeting_link" class="form-control" placeholder="https://meet.google.com/..." required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Class Date *</label>
            <input type="date" name="class_date" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Class Time *</label>
            <input type="time" name="class_time" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Recording Link</label>
            <input type="url" name="recording_link" class="form-control" placeholder="Google Drive Link after class">
          </div>
        </div>
        <button type="submit" class="btn btn-success mt-4 w-100">
          <i class="bi bi-calendar-plus"></i> Schedule Class
        </button>
      </form>
    </div>

    <div class="card p-4">
      <h5><i class="bi bi-list-ul text-primary"></i> Scheduled Classes</h5>
      <table class="table table-striped table-hover mt-3">
        <thead>
          <tr>
            <th>Subject</th>
            <th>Date</th>
            <th>Time</th>
            <th>Meeting</th>
            <th>Recording</th>
            <th>Created</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($result->num_rows > 0) {
              while ($row = $result->fetch_assoc()) {
                  echo "<tr>
                          <td>" . htmlspecialchars($row['subject']) . "</td>
                          <td>" . htmlspecialchars($row['class_date']) . "</td>
                          <td>" . htmlspecialchars($row['class_time']) . "</td>
                          <td><a href='" . htmlspecialchars($row['meeting_link']) . "' target='_blank' class='btn btn-sm btn-join'>Join</a></td>
                          <td>";
                  if (!empty($row['recording_link'])) {
                      echo "<a href='" . htmlspecialchars($row['recording_link']) . "' target='_blank' class='btn btn-sm btn-watch'>Watch</a>";
                  } else {
                      echo "<span class='text-muted'>Not Uploaded</span>";
                  }
                  echo "</td><td>" . htmlspecialchars($row['created_at']) . "</td></tr>";
              }
          } else {
              echo "<tr><td colspan='6' class='text-center text-muted'>No live classes scheduled yet.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</body>
</html>
