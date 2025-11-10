<?php
// temp_add_user.php - temporary user creation script
// IMPORTANT: remove this file after use!

// config: set a strong random secret key (change before use)
const SECRET_KEY = 'secret';

// adjust DB include path if needed
require_once __DIR__ . '/includes/db_connect.php';
session_start();

if (!isset($_GET['key']) || $_GET['key'] !== SECRET_KEY) {
    http_response_code(403);
    echo "<h2>Forbidden</h2><p>Invalid or missing key. Provide ?key=YOUR_SECRET</p>";
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    $usn_ssn = trim($_POST['usn_ssn'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($role === '' || $usn_ssn === '' || $name === '' || $password === '') {
        $errors[] = 'Role, USN/SSN, Name and Password are required.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
    if (!in_array($role, ['Student','Faculty'], true)) {
        $errors[] = 'Invalid role.';
    }

    // check duplicates
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE usn_ssn = ? OR (email = ? AND email <> '') LIMIT 1");
        $stmt->bind_param('ss', $usn_ssn, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = 'A user with this USN/SSN or email already exists.';
        $stmt->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (role, usn_ssn, name, email, contact, department, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('sssssss', $role, $usn_ssn, $name, $email, $contact, $department, $hash);
            if ($stmt->execute()) {
                $success = "User created successfully (USN/SSN: " . htmlspecialchars($usn_ssn) . ")";
                // clear POST values
                $_POST = [];
            } else {
                $errors[] = "Insert failed: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = "DB error: " . $conn->error;
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Temporary Add User</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width:760px;margin-top:40px">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">Temporary Add User (Protected)</h4>

      <?php if ($success): ?>
        <div class="alert alert-success"><?=htmlspecialchars($success)?></div>
      <?php endif; ?>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="Student" <?= (($_POST['role']??'')==='Student')?'selected':'' ?>>Student</option>
              <option value="Faculty" <?= (($_POST['role']??'')==='Faculty')?'selected':'' ?>>Faculty</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">USN / SSN</label>
            <input name="usn_ssn" class="form-control" value="<?=htmlspecialchars($_POST['usn_ssn'] ?? '')?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Name</label>
            <input name="name" class="form-control" value="<?=htmlspecialchars($_POST['name'] ?? '')?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" value="<?=htmlspecialchars($_POST['email'] ?? '')?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Contact</label>
            <input name="contact" class="form-control" value="<?=htmlspecialchars($_POST['contact'] ?? '')?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Department</label>
            <input name="department" class="form-control" value="<?=htmlspecialchars($_POST['department'] ?? '')?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Password</label>
            <input name="password" type="password" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <input name="confirm" type="password" class="form-control" required>
          </div>

          <div class="col-12 mt-2">
            <button class="btn btn-primary">Create User</button>
            <a href="javascript:alert('Remember to delete this file after use');" class="btn btn-outline-secondary">Notes</a>
          </div>
        </div>
      </form>

      <hr>
      <div class="small text-muted">
        <strong>Security:</strong> This page is protected by a single secret-key GET parameter. Remove this file after use.
      </div>
    </div>
  </div>
</div>
</body>
</html>
