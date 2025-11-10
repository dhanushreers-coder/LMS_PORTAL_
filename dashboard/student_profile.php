<?php
// student_profile.php — always show fresh DB data after edits
include '../includes/db_connect.php';
include '../includes/session_check.php';

// First obtain the current user (from your existing helper)
$user = get_logged_in_user($conn);
if (!$user) {
    header("Location: ../login.php");
    exit;
}

// Ensure $user['id'] exists
$uid = (int)($user['id'] ?? 0);
if ($uid <= 0) {
    header("Location: ../login.php");
    exit;
}

$error = null;

// ----------------------
// Handle profile picture upload BEFORE including navbar (no output yet)
// ----------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['profile_pic'])) {
    // Basic validation & prepare upload folder
    $targetDir = "../uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = time() . '_' . basename($_FILES["profile_pic"]["name"]);
    $targetFilePath = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($fileType, $allowedTypes)) {
        $error = "⚠️ Only JPG, PNG, GIF, and WEBP files are allowed.";
    } else {
        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFilePath)) {
            $update = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            if ($update) {
                $update->bind_param("si", $fileName, $uid);
                if ($update->execute()) {
                    // Sync session so other pages show updated profile picture
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    $_SESSION['user_id'] = $uid;
                    // refresh session user minimal fields
                    $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], ['profile_pic' => $fileName]);

                    // Successful — redirect (no output has been sent yet)
                    header("Location: student_profile.php?updated=1");
                    exit;
                } else {
                    $error = "❌ Failed to update database: " . htmlspecialchars($update->error);
                }
                $update->close();
            } else {
                $error = "❌ Database prepare failed: " . htmlspecialchars($conn->error);
            }
        } else {
            $error = "❌ Failed to move uploaded file.";
        }
    }
}

// ----------------------
// Re-fetch fresh user row from DB so view shows latest data
// ----------------------
$stmt = $conn->prepare("SELECT id, role, name, email, usn_ssn, profile_pic, contact, dob, gender, department, secret_key_updated_at FROM users WHERE id = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $fresh = $res->fetch_assoc();
    $stmt->close();
    if ($fresh) {
        $user = $fresh;
        // update session cache too so other pages stay in sync
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['user_id'] = $uid;
        $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $user);
    }
}
// ----------------------

// Now include navbar (may output HTML)
include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile | LMS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
      body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
      .main-content { margin-left: 260px; margin-top: 80px; padding: 30px; }
      .profile-card { background: #fff; border-radius: 15px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); padding: 30px; max-width: 700px; margin: 0 auto; }
      .profile-pic { position: relative; display: inline-block; }
      .profile-pic img { width: 130px; height: 130px; border-radius: 50%; border: 3px solid #1d4ed8; object-fit: cover; }
      .edit-icon { position: absolute; bottom: 8px; right: 8px; background: #1d4ed8; color: white; border-radius: 50%; padding: 6px 8px; cursor: pointer; font-size: 14px; transition: 0.3s; }
      .edit-icon:hover { background: #163ba5; }
      .profile-info { margin-top: 20px; }
      .profile-info h5 { color: #1d4ed8; font-weight: 600; }
      .profile-info p { color: #333; }
      .btn-edit { background-color: #1d4ed8; color: white; border: none; padding: 10px 20px; border-radius: 8px; transition: 0.3s; }
      .btn-edit:hover { background-color: #163ba5; }
      @media (max-width: 768px) { .main-content { margin-left: 0; margin-top: 90px; } }
  </style>
</head>

<body>

<!-- Profile Section -->
<div class="main-content">
    <div class="profile-card text-center">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-success">✅ Profile picture updated successfully!</div>
        <?php endif; ?>

        <div class="profile-pic">
            <img src="<?php echo !empty($user['profile_pic']) ? '../uploads/'.htmlspecialchars($user['profile_pic']) : '../includes/images/default_avatar.png'; ?>" alt="Profile Picture">
            
            <!-- Hidden upload form -->
            <form method="POST" enctype="multipart/form-data" style="display:none;" id="uploadForm">
                <input type="file" name="profile_pic" id="profileInput" accept="image/*" onchange="document.getElementById('uploadForm').submit();">
            </form>

            <i class="bi bi-pencil edit-icon" onclick="document.getElementById('profileInput').click();"></i>
        </div>

        <h4 class="mt-3"><?php echo htmlspecialchars($user['name'] ?? ''); ?></h4>
        <p class="text-muted"><?php echo htmlspecialchars($user['role'] ?? ''); ?></p>

        <div class="profile-info text-start mt-4">
            <div class="row mb-3">
                <div class="col-5"><h5>USN</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['usn_ssn'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Email</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['email'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Contact</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['contact'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Date of Birth</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['dob'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Gender</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['gender'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Department</h5></div>
                <div class="col-7"><p><?php echo htmlspecialchars($user['department'] ?? '—'); ?></p></div>
            </div>

            <!-- Secret key last-updated row -->
            <div class="row mb-3">
                <div class="col-5"><h5>Secret Key (last updated)</h5></div>
                <div class="col-7">
                    <p>
                        <?php
                        if (!empty($user['secret_key_updated_at'])) {
                            $dt = date_create($user['secret_key_updated_at']);
                            echo htmlspecialchars(date_format($dt, 'F j, Y \a\t g:i A'));
                        } else {
                            echo 'Never';
                        }
                        ?>
                    </p>
                </div>
            </div>

        </div>

        <div class="mt-4">
            <a href="edit_profile.php" class="btn-edit">
                <i class="bi bi-pencil-square"></i> Edit Profile
            </a>
        </div>
    </div>
</div>

<script>
const toggleBtn = document.getElementById("toggleSidebar");
const sidebarEl = document.getElementById("sidebar");
if (toggleBtn && sidebarEl) {
    toggleBtn.addEventListener("click", function() {
        sidebarEl.classList.toggle("active");
    });
}

// ensure file input auto-submits on change (works even if upload form is hidden)
document.getElementById("profileInput")?.addEventListener("change", function() {
    document.getElementById('uploadForm').submit();
});
</script>

</body>
</html>
