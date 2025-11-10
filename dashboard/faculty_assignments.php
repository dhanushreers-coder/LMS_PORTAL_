<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// ✅ Get logged-in faculty
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

// Handle deletion (POST)
$successMsg = $errorMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && !empty($_POST['id'])) {
    $deleteId = intval($_POST['id']);

    // Fetch record to ensure it exists and belongs to this faculty
    $stmt = $conn->prepare("SELECT id, file_path, uploaded_by FROM assignments WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $deleteId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows === 1) {
        $row = $res->fetch_assoc();

        // Only the uploader (faculty) who created the assignment may delete it
        if ($row['uploaded_by'] !== $user['name']) {
            $errorMsg = 'You are not authorized to delete this assignment.';
        } else {
            // Try to delete the file safely
            $uploads_dir = realpath(__DIR__ . '/../uploads');
            $fileBasename = basename($row['file_path']); // sanitize
            $filePathCandidates = [];

            // likely path under uploads (uploads/<basename>)
            if ($uploads_dir !== false) {
                $filePathCandidates[] = $uploads_dir . DIRECTORY_SEPARATOR . $fileBasename;
            }
            // also try relative path stored in DB (if DB saved "../uploads/..."), resolve safely
            $maybe = __DIR__ . '/../' . ltrim($row['file_path'], '/\\');
            $filePathCandidates[] = $maybe;

            $deletedFile = false;
            foreach ($filePathCandidates as $candidate) {
                $realCandidate = realpath($candidate);
                // if realpath returns false, it might be because file doesn't exist yet
                if ($realCandidate === false) {
                    // try direct path (without realpath) if file exists
                    if (file_exists($candidate) && is_file($candidate)) {
                        if (is_readable($candidate) && @unlink($candidate)) {
                            $deletedFile = true;
                            break;
                        }
                    }
                    continue;
                }

                // ensure candidate is inside the uploads directory if we have uploads_dir
                if ($uploads_dir !== false && strpos($realCandidate, $uploads_dir) !== 0) {
                    // don't delete files outside uploads folder
                    continue;
                }

                if (is_file($realCandidate) && is_readable($realCandidate)) {
                    if (@unlink($realCandidate)) {
                        $deletedFile = true;
                        break;
                    } else {
                        // couldn't unlink due to permission
                        $errorMsg = 'File exists but could not be removed (permission issue).';
                    }
                }
            }

            // Now delete DB record (even if file deletion failed, you may choose to force DB delete - here we delete only if file removal succeeded OR file didn't exist)
            // Check if record still exists
            if (empty($errorMsg)) {
                $delStmt = $conn->prepare("DELETE FROM assignments WHERE id = ? AND uploaded_by = ? LIMIT 1");
                $delStmt->bind_param('is', $deleteId, $user['name']);
                if ($delStmt->execute()) {
                    $successMsg = 'Assignment deleted successfully.' . ($deletedFile ? '' : ' (file was not found on disk, DB record removed)');
                } else {
                    $errorMsg = 'Database error while deleting assignment: ' . $conn->error;
                }
            }
        }
    } else {
        $errorMsg = 'Assignment not found.';
    }
}

// ✅ Handle assignment upload (existing functionality)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title        = trim($_POST['title']);
    $description  = trim($_POST['description']);
    $subject_code = trim($_POST['subject_code']);
    $semester     = trim($_POST['semester']);
    $deadline     = $_POST['deadline'];
    $uploaded_by  = $user['name'];

    if (!empty($_FILES['file']['name'])) {
        $fileName = basename($_FILES['file']['name']);
        $targetDir = "../uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        // Use time prefix to avoid collisions
        $targetFilePath = "uploads/" . time() . "_" . $fileName; // relative to project root
        $fullTarget = __DIR__ . '/../' . $targetFilePath;

        if (move_uploaded_file($_FILES["file"]["tmp_name"], $fullTarget)) {
            $stmt = $conn->prepare("INSERT INTO assignments (title, description, subject_code, semester, deadline, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $title, $description, $subject_code, $semester, $deadline, $targetFilePath, $uploaded_by);
            if ($stmt->execute()) {
                $successMsg = "✅ Assignment uploaded successfully!";
            } else {
                $errorMsg = "❌ Database error: " . $conn->error;
            }
        } else {
            $errorMsg = "❌ File upload failed!";
        }
    } else {
        $errorMsg = "⚠️ Please select a file to upload.";
    }
}

// ✅ Fetch all assignments uploaded by this faculty (refresh after possible delete/upload)
$stmt = $conn->prepare("SELECT * FROM assignments WHERE uploaded_by = ? ORDER BY uploaded_on DESC");
$stmt->bind_param("s", $user['name']);
$stmt->execute();
$result = $stmt->get_result();

// ✅ Include shared navbar & sidebar
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Faculty Assignments | LMS Portal</title>

  <style>
      body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
      .main-content {
          margin-left: var(--sidebar-width);
          padding: calc(var(--navbar-height) + 20px) 30px 30px;
      }
      body.sidebar-collapsed .main-content {
          margin-left: var(--sidebar-collapsed-width);
      }
      .section-card {
          background-color: #fff;
          border-radius: 12px;
          box-shadow: 0 2px 4px rgba(0,0,0,0.08);
          padding: 20px;
          margin-bottom: 25px;
      }
      .btn-primary {
          background-color: #0d47a1;
          border: none;
      }
      .btn-primary:hover {
          background-color: #0b3c91;
      }
      .btn-danger {
          background-color: #dc3545;
          color: #fff;
          border: none;
          padding: 6px 10px;
          border-radius: 6px;
          text-decoration: none;
      }
      .btn-danger:hover { background-color: #b02a37; }
      .btn-success {
          background-color: #198754;
          color: #fff;
          border: none;
          padding: 6px 10px;
          border-radius: 6px;
          text-decoration: none;
      }
  </style>
</head>

<body>

<div class="main-content">
  <div class="container-fluid">
    <h3 class="fw-bold mb-4 text-primary">
      <i class="bi bi-file-earmark-check"></i> Manage Assignments
    </h3>

    <?php if (!empty($successMsg)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php elseif (!empty($errorMsg)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <!-- Upload Form -->
    <div class="section-card">
      <h5 class="fw-bold mb-3"><i class="bi bi-upload"></i> Upload Assignment</h5>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="upload" value="1">
        <div class="row mb-3">
          <div class="col-md-6">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Subject Code</label>
            <input type="text" name="subject_code" class="form-control" required>
          </div>
        </div>
        <div class="row mb-3">
          <div class="col-md-6">
            <label class="form-label">Semester</label>
            <input type="text" name="semester" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Deadline</label>
            <input type="date" name="deadline" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Upload File</label>
          <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.zip,.rar" required>
        </div>
        <button type="submit" class="btn btn-primary px-4">
          <i class="bi bi-upload"></i> Upload
        </button>
      </form>
    </div>

    <!-- Uploaded Assignments -->
    <h4 class="fw-bold mb-3"><i class="bi bi-list-ul text-primary"></i> Uploaded Assignments</h4>
    <div class="section-card">
      <table class="table table-hover align-middle">
        <thead class="table-primary">
          <tr>
            <th>#</th>
            <th>Title</th>
            <th>Subject Code</th>
            <th>Semester</th>
            <th>Deadline</th>
            <th>Uploaded On</th>
            <th>File</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($result->num_rows > 0) {
            $i = 1;
            while ($row = $result->fetch_assoc()) {
                $file_basename = htmlspecialchars(basename($row['file_path']));
                // download link - uses download.php (shared)
                $downloadLink = "dashboard/download.php?file=" . urlencode($file_basename);
                echo "<tr>
                        <td>$i</td>
                        <td>" . htmlspecialchars($row['title']) . "</td>
                        <td>" . htmlspecialchars($row['subject_code']) . "</td>
                        <td>" . htmlspecialchars($row['semester']) . "</td>
                        <td>" . htmlspecialchars($row['deadline']) . "</td>
                        <td>" . htmlspecialchars($row['uploaded_on']) . "</td>
                        <td><a href='../uploads/" . $file_basename . "' class='btn btn-sm btn-success' download><i class='bi bi-download'></i> Download</a></td>
                        <td>
                          <form method='POST' style='display:inline' onsubmit=\"return confirm('Are you sure you want to delete this assignment? This will remove the file and the database record.');\">
                            <input type='hidden' name='id' value='" . intval($row['id']) . "'>
                            <button type='submit' name='delete' value='1' class='btn-danger btn btn-sm'><i class='bi bi-trash'></i> Delete</button>
                          </form>
                        </td>
                      </tr>";
                $i++;
            }
          } else {
            echo "<tr><td colspan='8' class='text-center text-muted'>No assignments uploaded yet.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</body>
</html>
