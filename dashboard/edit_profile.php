<?php
// edit_profile.php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// Get current user
$user = get_logged_in_user($conn);
if (!$user) {
    header("Location: ../login.php");
    exit;
}

$error = $secret_message = "";
$raw_secret_to_show = null;

// helpers
function secret_hash($raw) { return hash('sha256', $raw); }
function generate_raw_secret($bytes = 8) { return bin2hex(random_bytes($bytes)); }

function column_exists($conn, $table, $column) {
    $sql = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return !empty($row) && intval($row['c']) > 0;
}

// Best-effort: do we have the timestamp column?
$has_secret_timestamp = column_exists($conn, 'users', 'secret_key_updated_at');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $department = trim($_POST['department'] ?? '');

        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, contact=?, dob=?, gender=?, department=? WHERE id=?");
        if (!$stmt) {
            $error = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("ssssssi", $name, $email, $contact, $dob, $gender, $department, $user['id']);
            if ($stmt->execute()) {
                // Sync session so profile page shows updated data immediately
                if (session_status() === PHP_SESSION_NONE) session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], [
                    'name' => $name, 'email' => $email, 'contact' => $contact,
                    'dob' => $dob, 'gender' => $gender, 'department' => $department
                ]);

                header("Location: student_profile.php?update=success");
                exit;
            } else {
                $error = "Execute failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }

    // --- Secret key operations ---
    elseif ($action === 'generate_secret') {
        try { $raw = generate_raw_secret(8); } catch (Exception $e) { $raw = null; }
        if (!$raw) {
            $secret_message = "Failed to generate secret.";
        } else {
            $hash = secret_hash($raw);
            if ($has_secret_timestamp) {
                $stmt = $conn->prepare("UPDATE users SET secret_key = ?, secret_key_updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('si', $hash, $user['id']);
            } else {
                // fallback: only secret_key if column exists
                if (column_exists($conn, 'users', 'secret_key')) {
                    $stmt = $conn->prepare("UPDATE users SET secret_key = ? WHERE id = ?");
                    $stmt->bind_param('si', $hash, $user['id']);
                } else $stmt = false;
            }
            if ($stmt) {
                if ($stmt->execute()) {
                    $raw_secret_to_show = $raw;
                    $secret_message = "New secret generated. Copy it now (shown only once).";
                    // update session timestamp if possible
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    if ($has_secret_timestamp) $_SESSION['user']['secret_key_updated_at'] = date('Y-m-d H:i:s');
                } else {
                    $secret_message = "DB error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $secret_message = "Secret feature not available (DB column missing).";
            }
        }
    }

    elseif ($action === 'set_custom_secret') {
        $provided = trim($_POST['custom_secret'] ?? '');
        if ($provided === '' || strlen($provided) < 6) {
            $secret_message = "Custom secret must be at least 6 characters.";
        } else {
            $hash = secret_hash($provided);
            if ($has_secret_timestamp) {
                $stmt = $conn->prepare("UPDATE users SET secret_key = ?, secret_key_updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('si', $hash, $user['id']);
            } else {
                if (column_exists($conn, 'users', 'secret_key')) {
                    $stmt = $conn->prepare("UPDATE users SET secret_key = ? WHERE id = ?");
                    $stmt->bind_param('si', $hash, $user['id']);
                } else $stmt = false;
            }
            if ($stmt) {
                if ($stmt->execute()) {
                    $secret_message = "Custom secret saved. Keep it safe.";
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    if ($has_secret_timestamp) $_SESSION['user']['secret_key_updated_at'] = date('Y-m-d H:i:s');
                } else {
                    $secret_message = "DB error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $secret_message = "Secret feature not available (DB column missing).";
            }
        }
    }

    elseif ($action === 'clear_secret') {
        if ($has_secret_timestamp) {
            $stmt = $conn->prepare("UPDATE users SET secret_key = NULL, secret_key_updated_at = NULL WHERE id = ?");
            $stmt->bind_param('i', $user['id']);
        } else {
            if (column_exists($conn, 'users', 'secret_key')) {
                $stmt = $conn->prepare("UPDATE users SET secret_key = NULL WHERE id = ?");
                $stmt->bind_param('i', $user['id']);
            } else $stmt = false;
        }
        if ($stmt) {
            if ($stmt->execute()) {
                $secret_message = "Secret cleared.";
                if (session_status() === PHP_SESSION_NONE) session_start();
                unset($_SESSION['user']['secret_key_updated_at']);
            } else {
                $secret_message = "DB error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $secret_message = "Secret feature not available (DB column missing).";
        }
    }
}

// include navbar at the end of logic (like your structure)
include '../includes/navbar.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Profile</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  body { background:#f8fafc; font-family: 'Segoe UI', sans-serif; }
  .main-content { margin-left: var(--sidebar-width); padding: calc(var(--navbar-height)+20px) 30px; }
  .profile-card { background:#fff; padding:28px; border-radius:12px; max-width:820px; margin:0 auto; box-shadow:0 3px 10px rgba(0,0,0,.06); }
  .btn-primary-custom { background:#1d4ed8; color:#fff; border:none; border-radius:8px; padding:10px 20px; }
  .raw-box { background:#f8fafc; padding:10px; border-radius:6px; font-family:monospace; display:inline-block; }
</style>
</head>
<body>
<div class="main-content">
  <div class="profile-card">
    <h4 class="text-center text-primary mb-3">Edit Your Profile</h4>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="action" value="update_profile">
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"></div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Contact</label>
          <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($user['contact'] ?? ''); ?>"></div>
        <div class="col-md-6"><label class="form-label">Date of Birth</label>
          <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>"></div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">Select Gender</option>
            <option value="Male" <?php if(($user['gender'] ?? '')==='Male') echo 'selected'; ?>>Male</option>
            <option value="Female" <?php if(($user['gender'] ?? '')==='Female') echo 'selected'; ?>>Female</option>
            <option value="Other" <?php if(($user['gender'] ?? '')==='Other') echo 'selected'; ?>>Other</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Department</label>
          <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>"></div>
      </div>

      <div class="text-center">
        <button type="submit" class="btn-primary-custom"><i class="bi bi-save"></i> Save Changes</button>
      </div>
    </form>

    <div class="mt-4" style="margin-top:24px;">
      <h5>Secret Key (for password reset)</h5>
      <p class="text-muted">You may generate a new secret (shown once) or set your own. The system stores only a hash.</p>

      <?php if ($secret_message): ?><div class="alert alert-info"><?php echo htmlspecialchars($secret_message); ?></div><?php endif; ?>

      <?php if ($raw_secret_to_show): ?>
        <p><strong>Your new secret (copy now):</strong></p>
        <div class="raw-box" id="rawSecret"><?php echo htmlspecialchars($raw_secret_to_show); ?></div>
        <p><button class="btn-primary-custom" onclick="navigator.clipboard.writeText(document.getElementById('rawSecret').textContent).then(()=>alert('Copied!'));">Copy</button></p>
      <?php endif; ?>

      <div class="d-flex flex-wrap gap-2">
        <form method="post"><input type="hidden" name="action" value="generate_secret"><button class="btn-primary-custom" type="submit">Generate New</button></form>

        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="action" value="set_custom_secret">
          <input type="text" name="custom_secret" class="form-control" placeholder="Custom secret (min 6 chars)" style="width:220px;">
          <button type="submit" class="btn-primary-custom">Save</button>
        </form>

        <form method="post" onsubmit="return confirm('Clear existing secret?');">
          <input type="hidden" name="action" value="clear_secret">
          <button type="submit" class="btn btn-danger">Clear Secret</button>
        </form>
      </div>
    </div>

  </div>
</div>
</body>
</html>
