<?php
// faculty_ia_marks.php — clean & sidebar-safe version
include '../includes/db_connect.php';
include '../includes/session_check.php';

// ✅ Faculty authentication check
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

$success = $error = "";

// ✅ Ensure IA Marks table has max columns
$needed = ['max_ia1', 'max_ia2', 'max_ia3'];
foreach ($needed as $col) {
    $res = $conn->query("SHOW COLUMNS FROM ia_marks LIKE '$col'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE ia_marks ADD COLUMN `$col` INT NULL AFTER `ia3`");
    }
}

// ✅ Fetch students
$students = $conn->query("SELECT id, name, usn_ssn FROM users WHERE role='Student' ORDER BY name ASC");

// ✅ Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = intval($_POST['student_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $ia1 = $_POST['ia1'] === '' ? null : intval($_POST['ia1']);
    $ia2 = $_POST['ia2'] === '' ? null : intval($_POST['ia2']);
    $ia3 = $_POST['ia3'] === '' ? null : intval($_POST['ia3']);
    $max1 = $_POST['max_ia1'] === '' ? null : intval($_POST['max_ia1']);
    $max2 = $_POST['max_ia2'] === '' ? null : intval($_POST['max_ia2']);
    $max3 = $_POST['max_ia3'] === '' ? null : intval($_POST['max_ia3']);
    $fid = $user['id'];

    if ($student_id && $subject) {
        $stmt = $conn->prepare("SELECT id FROM ia_marks WHERE student_id=? AND subject_name=?");
        $stmt->bind_param("is", $student_id, $subject);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res->fetch_assoc();
        $stmt->close();

        $total = ($ia1 ?? 0) + ($ia2 ?? 0) + ($ia3 ?? 0);

        if ($exists) {
            $id = $exists['id'];
            $q = $conn->prepare("UPDATE ia_marks 
                                 SET ia1=?, ia2=?, ia3=?, 
                                     max_ia1=?, max_ia2=?, max_ia3=?, 
                                     total=?, faculty_id=?, updated_at=NOW() 
                                 WHERE id=?");
            $q->bind_param("iiiiiiiii", $ia1, $ia2, $ia3, $max1, $max2, $max3, $total, $fid, $id);
            $success = $q->execute() ? "Marks updated successfully!" : "Error updating marks.";
            $q->close();
        } else {
            $q = $conn->prepare("INSERT INTO ia_marks 
                (student_id, subject_name, ia1, ia2, ia3, max_ia1, max_ia2, max_ia3, total, faculty_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $q->bind_param("isiiiiiiii", $student_id, $subject, $ia1, $ia2, $ia3, $max1, $max2, $max3, $total, $fid);
            $success = $q->execute() ? "Marks added successfully!" : "Error inserting marks.";
            $q->close();
        }
    } else {
        $error = "Please select a student and subject.";
    }
}

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Faculty IA Marks | LMS Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --sidebar-width: 240px;
      --sidebar-collapsed-width: 64px;
      --navbar-height: 60px;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f6f8ff;
    }

    /* Sidebar fix */
    .sidebar {
      position: fixed;
      top: var(--navbar-height);
      left: 0;
      bottom: 0;
      width: var(--sidebar-width);
      transition: width .25s ease, transform .25s ease;
      z-index: 1000;
    }

    body.sidebar-collapsed .sidebar {
      width: var(--sidebar-collapsed-width);
    }

    /* Main content padding fix */
    .main-content {
      margin-top: calc(var(--navbar-height) + 10px);
      margin-left: var(--sidebar-width);
      padding: 24px;
      transition: margin-left .25s ease;
    }

    body.sidebar-collapsed .main-content {
      margin-left: var(--sidebar-collapsed-width);
    }

    @media (max-width: 900px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }
      .main-content {
        margin-left: 0;
        padding: 16px;
      }
      .page-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.35);
        z-index: 900;
      }
      .page-overlay.show {
        display: block;
      }
    }

    /* Page styling */
    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.05);
      padding: 24px;
      max-width: 850px;
      margin: auto;
    }

    .page-title {
      font-size: 22px;
      font-weight: 600;
      margin-bottom: 16px;
      color: #0f172a;
    }

    label {
      font-weight: 500;
      color: #1e293b;
    }

    .table th {
      background-color: #f1f5ff;
      color: #0f172a;
    }

    .warn {
      border-color: #f59e0b !important;
      box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.15);
    }

    .warn-text {
      color: #b45309;
      font-size: 13px;
    }
  </style>
</head>
<body>

<div class="main-content">
  <div class="page-title">IA Marks Entry (Faculty)</div>

  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card">
    <form method="POST">
      <div class="mb-3">
        <label>Select Student</label>
        <select name="student_id" class="form-select" required>
          <option value="">-- Select Student --</option>
          <?php while ($s = $students->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['usn_ssn']) ?>)</option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="mb-3">
        <label>Subject</label>
        <input type="text" name="subject" class="form-control" required>
      </div>

      <!-- IA Marks Section -->
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label>IA 1 Maximum Marks</label>
          <input type="number" name="max_ia1" id="max1" class="form-control" min="0">
        </div>
        <div class="col-md-6">
          <label>IA 1 Marks</label>
          <input type="number" name="ia1" id="ia1" class="form-control" min="0">
          <div id="warn1" class="warn-text" style="display:none;">IA1 &gt; Max</div>
        </div>

        <div class="col-md-6">
          <label>IA 2 Maximum Marks</label>
          <input type="number" name="max_ia2" id="max2" class="form-control" min="0">
        </div>
        <div class="col-md-6">
          <label>IA 2 Marks</label>
          <input type="number" name="ia2" id="ia2" class="form-control" min="0">
          <div id="warn2" class="warn-text" style="display:none;">IA2 &gt; Max</div>
        </div>

        <div class="col-md-6">
          <label>IA 3 Maximum Marks</label>
          <input type="number" name="max_ia3" id="max3" class="form-control" min="0">
        </div>
        <div class="col-md-6">
          <label>IA 3 Marks</label>
          <input type="number" name="ia3" id="ia3" class="form-control" min="0">
          <div id="warn3" class="warn-text" style="display:none;">IA3 &gt; Max</div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Save / Update Marks</button>
    </form>
  </div>

  <hr class="mt-5">

  <h5>Recent IA Entries</h5>
  <div class="table-responsive">
    <table class="table table-bordered table-sm mt-3">
      <thead>
        <tr>
          <th>Student</th>
          <th>Subject</th>
          <th>IA1 / Max</th>
          <th>IA2 / Max</th>
          <th>IA3 / Max</th>
          <th>Total</th>
          <th>Updated</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $res = $conn->prepare("SELECT m.*, u.name, u.usn_ssn FROM ia_marks m JOIN users u ON u.id=m.student_id WHERE m.faculty_id=? ORDER BY m.updated_at DESC LIMIT 20");
        $res->bind_param('i', $user['id']);
        $res->execute();
        $rows = $res->get_result();
        if ($rows->num_rows > 0):
          while ($row = $rows->fetch_assoc()):
        ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?> (<?= htmlspecialchars($row['usn_ssn']) ?>)</td>
          <td><?= htmlspecialchars($row['subject_name']) ?></td>
          <td><?= ($row['ia1'] ?? '-') ?>/<?= ($row['max_ia1'] ?? '-') ?></td>
          <td><?= ($row['ia2'] ?? '-') ?>/<?= ($row['max_ia2'] ?? '-') ?></td>
          <td><?= ($row['ia3'] ?? '-') ?>/<?= ($row['max_ia3'] ?? '-') ?></td>
          <td><strong><?= ($row['total'] ?? '-') ?></strong></td>
          <td><?= htmlspecialchars($row['updated_at']) ?></td>
        </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="7" class="text-center text-muted">No entries yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Sidebar toggle script -->
<script>
(function(){
  const toggle = document.getElementById('toggleSidebar');
  const sidebar = document.getElementById('sidebar');
  if (!toggle || !sidebar) return;

  toggle.addEventListener('click', () => {
    if (window.matchMedia('(max-width:900px)').matches) {
      sidebar.classList.toggle('active');
      document.querySelector('.page-overlay')?.classList.toggle('show');
    } else {
      document.body.classList.toggle('sidebar-collapsed');
    }
  });

  document.addEventListener('click', (e) => {
    const overlay = document.querySelector('.page-overlay');
    if (!overlay) return;
    if (overlay.classList.contains('show') && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
      sidebar.classList.remove('active');
      overlay.classList.remove('show');
    }
  });

  if (!document.querySelector('.page-overlay')) {
    const ov = document.createElement('div');
    ov.className = 'page-overlay';
    document.body.appendChild(ov);
    ov.addEventListener('click', () => {
      sidebar.classList.remove('active');
      ov.classList.remove('show');
    });
  }
})();

function checkWarn(mark, max, warn) {
  const m = parseFloat(mark.value);
  const M = parseFloat(max.value);
  if (!isNaN(m) && !isNaN(M) && m > M) {
    mark.classList.add('warn');
    warn.style.display = 'block';
  } else {
    mark.classList.remove('warn');
    warn.style.display = 'none';
  }
}
['1','2','3'].forEach(i=>{
  const mark=document.getElementById('ia'+i),max=document.getElementById('max'+i),warn=document.getElementById('warn'+i);
  if(mark&&max&&warn){mark.addEventListener('input',()=>checkWarn(mark,max,warn));max.addEventListener('input',()=>checkWarn(mark,max,warn));}
});
</script>

</body>
</html>
