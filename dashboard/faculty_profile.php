<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// ✅ Ensure user logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id = (int)$_SESSION['user_id'];

// ✅ Always fetch the latest user data from the database
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

// ✅ Handle profile picture upload
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['profile_pic'])) {
    $targetDir = "../uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = time() . '_' . basename($_FILES["profile_pic"]["name"]);
    $targetFilePath = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

    // Allow only image types
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($fileType, $allowedTypes)) {
        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFilePath)) {
            $update = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            $update->bind_param("si", $fileName, $user['id']);
            if ($update->execute()) {
                header("Location: faculty_profile.php?updated=1");
                exit;
            } else {
                $error = "❌ Failed to update image in database.";
            }
        } else {
            $error = "❌ Failed to upload image file.";
        }
    } else {
        $error = "⚠️ Only JPG, PNG, GIF, and WEBP files are allowed.";
    }
}

// ✅ Include global navbar AFTER all redirects
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Faculty Profile | LMS Portal</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
      body {
          background-color: #f8fafc;
          font-family: 'Segoe UI', sans-serif;
      }
      .main-content {
          margin-left: var(--sidebar-width);
          padding: calc(var(--navbar-height) + 20px) 30px 30px;
      }
      body.sidebar-collapsed .main-content {
          margin-left: var(--sidebar-collapsed-width);
      }

      .profile-card {
          background: #fff;
          border-radius: 15px;
          box-shadow: 0 3px 10px rgba(0,0,0,0.1);
          padding: 30px;
          max-width: 700px;
          margin: 0 auto;
          text-align: center;
      }
      .profile-pic {
          position: relative;
          display: inline-block;
      }
      .profile-pic img {
          width: 130px;
          height: 130px;
          border-radius: 50%;
          border: 3px solid #1d4ed8;
          object-fit: cover;
      }
      .edit-icon {
          position: absolute;
          bottom: 8px;
          right: 8px;
          background: #1d4ed8;
          color: white;
          border-radius: 50%;
          padding: 6px 8px;
          cursor: pointer;
          font-size: 14px;
          transition: 0.3s;
      }
      .edit-icon:hover {
          background: #163ba5;
      }
      .profile-info {
          margin-top: 20px;
      }
      .profile-info h5 {
          color: #1d4ed8;
          font-weight: 600;
      }
      .profile-info p {
          color: #333;
      }
      .btn-edit {
          background-color: #1d4ed8;
          color: white;
          border: none;
          padding: 10px 20px;
          border-radius: 8px;
          transition: 0.3s;
      }
      .btn-edit:hover {
          background-color: #163ba5;
      }
  </style>
</head>

<body>

<div class="main-content">
    <div class="profile-card">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-success">✅ Profile picture updated successfully!</div>
        <?php endif; ?>

        <div class="profile-pic">
            <img src="<?php echo !empty($user['profile_pic']) ? '../uploads/'.htmlspecialchars($user['profile_pic']) : '../includes/images/default_avatar.png'; ?>" alt="Profile Picture">
            
            <!-- Pencil Icon for Upload -->
            <form method="POST" enctype="multipart/form-data" style="display:none;" id="uploadForm">
                <input type="file" name="profile_pic" id="profileInput" accept="image/*" onchange="document.getElementById('uploadForm').submit();">
            </form>
            <i class="bi bi-pencil edit-icon" onclick="document.getElementById('profileInput').click();"></i>
        </div>

        <h4 class="mt-3"><?= htmlspecialchars($user['name']); ?></h4>
        <p class="text-muted"><?= htmlspecialchars($user['role']); ?></p>

        <div class="profile-info text-start mt-4">
            <div class="row mb-3">
                <div class="col-5"><h5>SSN</h5></div>
                <div class="col-7"><p><?= htmlspecialchars($user['usn_ssn']); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Email</h5></div>
                <div class="col-7"><p><?= htmlspecialchars($user['email']); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Department</h5></div>
                <div class="col-7"><p><?= htmlspecialchars($user['department'] ?? '—'); ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-5"><h5>Contact</h5></div>
                <div class="col-7"><p><?= htmlspecialchars($user['contact'] ?? '—'); ?></p></div>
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
document.getElementById("toggleSidebar")?.addEventListener("click", function() {
    document.getElementById("sidebar").classList.toggle("active");
});
</script>

</body>
</html>
