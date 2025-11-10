<?php
// secret_key_reset.php
require_once __DIR__ . '/includes/db_connect.php';
ini_set('display_errors', 0); error_reporting(E_ALL);

function provided_hash($raw) { return hash('sha256', $raw); }

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $secret = trim($_POST['secret_key'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($email === '') $errors[] = 'Enter registered email.';
    if ($secret === '') $errors[] = 'Enter secret key.';
    if ($password === '' || $confirm === '') $errors[] = 'Enter and confirm a new password.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id, secret_key FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) { $errors[] = 'DB error'; }
        else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();

            if (!$row) { $errors[] = 'Invalid email or secret key.'; }
            else {
                $user_id = (int)$row['id'];
                $db_hash = $row['secret_key'] ?? '';

                if (empty($db_hash) || !preg_match('/^[0-9a-f]{64}$/i', $db_hash)) {
                    $errors[] = 'Secret key not set for this account. Contact admin.';
                } else {
                    $provided_h = provided_hash($secret);
                    if (!hash_equals(strtolower($db_hash), strtolower($provided_h))) {
                        $errors[] = 'Invalid email or secret key.';
                    } else {
                        // OK - update password
                        $pw_hash = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $upd->bind_param('si', $pw_hash, $user_id);
                        if ($upd->execute()) {
                            // optional: clear secret after reset (single-use)
                            // $clr = $conn->prepare("UPDATE users SET secret_key = NULL, secret_key_updated_at = NULL WHERE id = ?");
                            // $clr->bind_param('i', $user_id); $clr->execute(); $clr->close();

                            $success = 'Password changed. <a href="/lmsportal/login.php">Login</a>.';
                        } else {
                            $errors[] = 'Failed to update password.';
                        }
                        $upd->close();
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Reset Password — LMS Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f4f6fb; font-family: Arial, sans-serif; padding:20px; }
    .card { max-width:540px; margin:40px auto; padding:20px; border-radius:8px; }
    .muted { color:#6b7280; font-size:14px; }
    .small-hint { font-size:13px; color:#6b7280; margin-top:6px; }
    .btn-primary { background:#0d6efd; border-color:#0d6efd; }
  </style>
</head>
<body>
  <div class="card bg-white shadow-sm">
    <h4 class="mb-2">Reset password with secret key</h4>
    <p class="muted">Enter your registered email and the secret key you received, then choose a new password.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php else: ?>
      <form method="post" autocomplete="off" class="mt-3">
        <div class="mb-3">
          <label class="form-label">Registered email</label>
          <input name="email" type="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Secret key</label>
          <input name="secret_key" type="text" class="form-control" required value="<?php echo htmlspecialchars($_POST['secret_key'] ?? ''); ?>">
          <div class="small-hint">Copy the key exactly as provided (case-sensitive).</div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">New password</label>
            <div class="input-group">
              <input id="password" name="password" type="password" class="form-control" required placeholder="At least 8 characters">
              <button type="button" id="togglePw" class="btn btn-outline-secondary" aria-label="Show password">Show</button>
            </div>
            <div id="pwHint" class="small-hint">Minimum 8 characters.</div>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label">Confirm password</label>
            <input id="confirm" name="confirm" type="password" class="form-control" required>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <a href="/lmsportal/login.php" class="text-decoration-none muted">&larr; Back to login</a>
          <button type="submit" class="btn btn-primary">Reset password</button>
        </div>
      </form>
    <?php endif; ?>
  </div>

<script>
  // Simple show/hide password
  const pw = document.getElementById('password');
  const confirm = document.getElementById('confirm');
  const toggle = document.getElementById('togglePw');
  toggle?.addEventListener('click', () => {
    if (!pw) return;
    const type = pw.type === 'password' ? 'text' : 'password';
    pw.type = type;
    confirm.type = type;
    toggle.textContent = type === 'text' ? 'Hide' : 'Show';
  });

  // small password hint
  pw?.addEventListener('input', () => {
    const hint = document.getElementById('pwHint');
    if (!hint) return;
    if (pw.value.length < 8) hint.textContent = 'Too short (min 8).';
    else hint.textContent = 'Looks okay.';
  });

  // focus
  document.querySelector('input[name="email"]')?.focus();
</script>
</body>
</html>
