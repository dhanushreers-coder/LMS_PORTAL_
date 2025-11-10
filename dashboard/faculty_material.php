<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

/**
 * Configuration constants
 *
 * UPLOAD_DIR: absolute server path where files are stored (used for move_uploaded_file & unlink)
 * UPLOAD_WEB_PATH: path saved in DB and used in href for downloads (web-accessible)
 */
define('UPLOAD_DIR', realpath(__DIR__ . '/../uploads/materials') . DIRECTORY_SEPARATOR); // absolute
define('UPLOAD_WEB_PATH', 'uploads/materials/'); // web path stored in DB

// Ensure upload directory exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Initialize messages
$success = $error = "";

// ----------------- Handle file upload -----------------
if (isset($_POST['upload'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $subject_code = trim($_POST['subject_code']);
    $semester = trim($_POST['semester']);

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $error = "⚠️ No file uploaded or upload error.";
    } else {
        $file = $_FILES['file'];
        $originalName = basename($file['name']);
        // sanitize filename (basic)
        $originalName = preg_replace('/[^A-Za-z0-9_\-\. ]/', '', $originalName);
        $timestamped = time() . "_" . $originalName;

        $serverPath = UPLOAD_DIR . $timestamped;            // absolute server path
        $dbPath = UPLOAD_WEB_PATH . $timestamped;          // path to store in DB and use in links

        if (move_uploaded_file($file['tmp_name'], $serverPath)) {
            $stmt = $conn->prepare("INSERT INTO materials (title, description, subject_code, semester, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssssss", $title, $description, $subject_code, $semester, $dbPath, $user['usn_ssn']);
                if ($stmt->execute()) {
                    $success = "✅ Material uploaded successfully!";
                } else {
                    $error = "❌ Database error: " . $stmt->error;
                    // remove moved file on DB failure
                    @unlink($serverPath);
                }
                $stmt->close();
            } else {
                $error = "❌ Database prepare error: " . $conn->error;
                @unlink($serverPath);
            }
        } else {
            $error = "⚠️ Failed to move uploaded file to destination.";
        }
    }
}

// ----------------- Handle delete (robust) -----------------
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Fetch file_path using bind_result (mysqlnd NOT required)
    $stmt = $conn->prepare("SELECT file_path FROM materials WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($file_path_from_db);
        $stmt->fetch();
        $stmt->close();

        if (!empty($file_path_from_db)) {
            // Convert DB web path (uploads/materials/...) to server absolute path
            // We only use the basename to avoid path-escaping issues.
            $filename = basename($file_path_from_db);
            $absPath = UPLOAD_DIR . $filename;

            if (file_exists($absPath)) {
                if (!@unlink($absPath)) {
                    // Log an error but attempt DB delete anyway
                    error_log("Failed to unlink file: " . $absPath . " | PHP error: " . json_encode(error_get_last()));
                }
            } else {
                // File not found — log and continue
                error_log("Delete requested but file not found: " . $absPath);
            }
        }

        // Delete DB row
        $del = $conn->prepare("DELETE FROM materials WHERE id = ?");
        if ($del) {
            $del->bind_param("i", $id);
            $del->execute();
            $del->close();
        } else {
            error_log("Failed to prepare delete statement: " . $conn->error);
        }
    } else {
        error_log("Failed to prepare select statement for delete: " . $conn->error);
    }

    // Redirect back to avoid re-execution on refresh
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ----------------- Fetch uploaded materials -----------------
$materials = $conn->query("SELECT * FROM materials ORDER BY uploaded_on DESC");

// Include shared navbar + sidebar
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Materials | LMS Portal</title>

<!-- (optional) include Bootstrap & icons if your navbar relies on it -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
  --navbar-height: 60px;
  --sidebar-width: 260px;
  --sidebar-collapsed-width: 80px;
}
body {
  background-color: #f8fafc;
  font-family: 'Segoe UI', sans-serif;
  margin: 0;
}
.main-content {
  margin-left: var(--sidebar-width);
  padding: calc(var(--navbar-height) + 20px) 30px 30px;
}
body.sidebar-collapsed .main-content {
  margin-left: var(--sidebar-collapsed-width);
}
.card {
  background-color: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.06);
  padding: 20px;
  margin-bottom: 25px;
}
.table thead {
  background: #2563eb;
  color: #fff;
}
.btn-primary {
  background-color: #2563eb;
  border: none;
}
.btn-primary:hover {
  background-color: #1e4ed8;
}
.alert {
  border-radius: 8px;
  padding: 10px 14px;
}
</style>
</head>

<body>

<div class="main-content">
  <div class="container-fluid">
    <h3 class="fw-bold text-primary mb-4"><i class="bi bi-journal-text"></i> Manage Study Materials</h3>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif (!empty($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Upload Form -->
    <div class="card">
      <h5 class="fw-bold mb-3"><i class="bi bi-upload"></i> Upload New Material</h5>
      <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Material Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Subject Code (optional)</label>
            <input type="text" name="subject_code" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label">Semester</label>
            <input type="text" name="semester" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Upload File</label>
            <input type="file" name="file" class="form-control" required>
          </div>
          <div class="col-12">
            <button type="submit" name="upload" class="btn btn-primary mt-2">
              <i class="bi bi-upload"></i> Upload Material
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- Uploaded Materials -->
    <div class="card">
      <h5 class="fw-bold mb-3"><i class="bi bi-collection"></i> Uploaded Materials</h5>
      <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-primary">
          <tr>
            <th>#</th>
            <th>Title</th>
            <th>Subject</th>
            <th>Semester</th>
            <th>Uploaded On</th>
            <th>File</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($materials && $materials->num_rows > 0) {
              $i = 1;
              while ($row = $materials->fetch_assoc()) {
                  $downloadUrl = htmlspecialchars($row['file_path']);
                  echo "<tr>
                          <td>{$i}</td>
                          <td>" . htmlspecialchars($row['title']) . "</td>
                          <td>" . htmlspecialchars($row['subject_code']) . "</td>
                          <td>" . htmlspecialchars($row['semester']) . "</td>
                          <td>" . htmlspecialchars($row['uploaded_on']) . "</td>
                          <td><a href='" . $downloadUrl . "' target='_blank' class='btn btn-sm btn-success'><i class='bi bi-download'></i> Download</a></td>
                          <td><a href='?delete={$row['id']}' onclick='return confirm(\"Delete this material?\")' class='btn btn-sm btn-danger'><i class='bi bi-trash'></i> Delete</a></td>
                        </tr>";
                  $i++;
              }
          } else {
              echo "<tr><td colspan='7' class='text-center text-muted'>No materials uploaded yet.</td></tr>";
          }
          ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>

<!-- (optional) bootstrap JS if needed by navbar -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
