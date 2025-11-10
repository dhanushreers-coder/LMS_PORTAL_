<?php
require_once 'includes/db_connect.php';
require_once 'includes/session_tracker.php';
session_start();

$errors = [];
$usn_email = '';
$selected_role = 'Student'; // default

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usn_email = trim($_POST['usn_email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = $_POST['role'] ?? '';

    // Basic validation
    if (empty($usn_email) || empty($password) || empty($selected_role)) {
        $errors[] = "All fields are required.";
    }

    // Validate role value (defensive)
    $allowed_roles = ['Student', 'Faculty'];
    if (!in_array($selected_role, $allowed_roles, true)) {
        $errors[] = "Invalid role selected.";
    }

    if (empty($errors)) {
        // Note: we intentionally restrict by role to prevent cross-role login
        $sql = "SELECT id, password, role, name, usn_ssn FROM users WHERE (email = ? OR usn_ssn = ?) AND role = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt === false) {
            $errors[] = "Database error.";
        } else {
            mysqli_stmt_bind_param($stmt, "sss", $usn_email, $usn_email, $selected_role);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($res)) {
                if (password_verify($password, $row['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['user_role'] = $row['role'];
                    $_SESSION['user_name'] = $row['name'];
                    $_SESSION['usn_ssn'] = $row['usn_ssn'];

                    if (function_exists('record_login_mysqli')) {
                        record_login_mysqli($conn, $_SESSION['usn_ssn']);
                    }

                    if ($row['role'] === 'Student') {
                        header("Location: dashboard/student_dashboard.php");
                        exit;
                    } else {
                        header("Location: dashboard/faculty_dashboard.php");
                        exit;
                    }
                } else {
                    $errors[] = "Invalid credentials.";
                }
            } else {
                // no row found for given identifier + role
                $errors[] = "No account found for the given credentials and role.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | LMS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #e3f2fd, #ffffff);
      height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      font-family: "Segoe UI", sans-serif;
      margin: 0;
    }

    /* Header */
    .header {
      position: absolute;
      top: 0;
      width: 100%;
      background-color: #f8f9fa; /* light grayish white */
      color: #0d47a1;
      text-align: center;
      padding: 15px 0;
      font-size: 1.6rem;
      font-weight: 700;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      letter-spacing: 0.5px;
    }

    .header i {
      color: #0d47a1;
      margin-right: 6px;
    }

    .login-box {
      width: 100%;
      max-width: 420px;
      background: #fff;
      padding: 36px 30px;
      border-radius: 15px;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
      text-align: center;
      margin-top: 100px; /* creates space below header */
    }

    .login-box h4 {
      color: #0d47a1;
      font-weight: 700;
      margin-bottom: 20px;
    }

    .btn-primary {
      background-color: #0d47a1;
      border: none;
      width: 100%;
      border-radius: 20px;
      padding: 10px;
      font-weight: 600;
    }

    .btn-primary:hover {
      background-color: #083b85;
    }

    .forgot-link {
      text-align: center;
      display: block;
      margin-top: 10px;
      color: #0d47a1;
      font-weight: 500;
      text-decoration: none;
    }

    .forgot-link:hover {
      text-decoration: underline;
    }

    .alert {
      font-size: 0.9rem;
    }

    .role-selector { display:flex; gap:12px; justify-content:center; margin-bottom:14px; }
    .role-selector .form-check-label { font-weight:600; color:#334155; }
  </style>
</head>
<body>

  <!-- Header -->
  <div class="header">
    <i class="bi bi-mortarboard-fill"></i> <span>LMS Portal</span>
  </div>

  <!-- Login Box -->
  <div class="login-box">
    <h4>Login</h4>

    <?php if (!empty($_SESSION['success'])): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
      <div class="mb-3 text-start">
        <label class="form-label">Email or USN/SSN</label>
        <input name="usn_email" class="form-control" required value="<?php echo htmlspecialchars($usn_email); ?>">
      </div>

      <div class="mb-3 text-start">
        <label class="form-label">Password</label>
        <input name="password" type="password" class="form-control" required>
      </div>

      <!-- Role selector -->
      <div class="role-selector" role="radiogroup" aria-label="Select role">
        <div class="form-check">
          <input class="form-check-input" type="radio" name="role" id="roleStudent" value="Student" <?php echo $selected_role === 'Student' ? 'checked' : ''; ?> required>
          <label class="form-check-label" for="roleStudent">Student</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="role" id="roleFaculty" value="Faculty" <?php echo $selected_role === 'Faculty' ? 'checked' : ''; ?> required>
          <label class="form-check-label" for="roleFaculty">Faculty</label>
        </div>
      </div>

      <button class="btn btn-primary" type="submit">Login</button>
      <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
    </form>
  </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
