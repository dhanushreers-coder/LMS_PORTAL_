<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
?>

<!-- navbar.php -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
  --sidebar-width: 260px;
  --sidebar-collapsed-width: 80px;
  --navbar-height: 60px;
}

/* Sidebar */
#sidebar {
  position: fixed;
  top: 0;
  left: 0;
  width: var(--sidebar-width);
  height: 100%;
  background: #ffffff;
  border-right: 1px solid #eef2f6;
  padding: 18px 14px;
  box-sizing: border-box;
  transition: width .25s ease;
  z-index: 1050;
}
body.sidebar-collapsed #sidebar,
#sidebar.collapsed { width: var(--sidebar-collapsed-width); }

#sidebar .brand {
  display:flex;
  align-items:center;
  gap:10px;
  margin-bottom: 12px;
}
#sidebar .brand i { color: #0d47a1; font-size: 1.5rem; }
#sidebar .brand .title { color: #0d47a1; font-weight:700; font-size:1.05rem; }
body.sidebar-collapsed #sidebar .brand .title,
#sidebar.collapsed .brand .title { display:none; }

#sidebar .nav-link {
  display:flex; align-items:center; gap:12px;
  color: #1f4ed8; padding: 10px;
  border-radius: 8px; text-decoration: none;
  margin-bottom: 6px; font-weight:500;
}
#sidebar .nav-link i { font-size: 1.1rem; }
body.sidebar-collapsed #sidebar .nav-link .label,
#sidebar.collapsed .nav-link .label { display:none; }
#sidebar .nav-link.active, #sidebar .nav-link:hover {
  background: #eef6ff;
}
#sidebar .bottom-links {
  position:absolute; left:14px; right:14px; bottom:20px;
}

/* Top Navbar */
#topbar {
  position:fixed; top:0; left:var(--sidebar-width); right:0;
  height:var(--navbar-height);
  background:#f8fafc;
  border-bottom:1px solid #e6eef8;
  display:flex; align-items:center; justify-content:space-between;
  padding:0 18px; z-index:1040;
  transition:left .25s ease;
}
body.sidebar-collapsed #topbar { left:var(--sidebar-collapsed-width); }

.main-content {
  margin-left:var(--sidebar-width);
  padding:calc(var(--navbar-height) + 20px) 28px 28px;
  transition:margin-left .25s ease;
}
body.sidebar-collapsed .main-content { margin-left:var(--sidebar-collapsed-width); }

@media (max-width:991px) {
  #sidebar { left:-300px; box-shadow:2px 0 12px rgba(0,0,0,0.08); }
  #sidebar.active { left:0; }
  #topbar { left:0; }
  .main-content { margin-left:0; padding-top:calc(var(--navbar-height) + 18px); }
  body.sidebar-collapsed #sidebar { left:-300px; }
}

/* Modal */
.sessions-modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); align-items:center; justify-content:center; z-index:2000; }
.sessions-modal .modal-card { background:#fff; width:92%; max-width:600px; border-radius:10px; padding:18px; max-height:80vh; overflow:auto; box-shadow:0 8px 30px rgba(0,0,0,0.15); }
.sessions-modal .modal-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
.sessions-modal .session-row { padding:10px 0; border-bottom:1px solid #f1f5f9; }
.sessions-modal .meta { color:#6b7280; font-size:13px; margin-top:6px; }
.badge-active { color:#fff; background:#16a34a; padding:3px 8px; border-radius:8px; font-size:12px; }
</style>

<!-- SIDEBAR -->
<div id="sidebar" role="navigation">
  <div class="brand">
    <i class="bi bi-mortarboard-fill"></i>
    <div class="title">LMS Portal</div>
  </div>

  <hr>

  <?php if ($user_role === 'Student'): ?>
    <a class="nav-link" href="../dashboard/student_dashboard.php"><i class="bi bi-house-door"></i><span class="label">Home</span></a>
    <a class="nav-link" href="../dashboard/student_materials.php"><i class="bi bi-journal-text"></i><span class="label">Study Materials</span></a>
    <a class="nav-link" href="../dashboard/student_assignment.php"><i class="bi bi-file-earmark-check"></i><span class="label">Assignments</span></a>
    <a class="nav-link" href="../dashboard/student_live_class.php"><i class="bi bi-calendar-check"></i><span class="label">Live Classes</span></a>
    <a class="nav-link" href="../dashboard/student_announcements.php"><i class="bi bi-megaphone"></i><span class="label">Announcements</span></a>
    <a class="nav-link" href="../dashboard/student_ia_marks.php"><i class="bi bi-bar-chart"></i><span class="label">IA Marks</span></a>
    <div class="bottom-links">
      <a class="nav-link" href="../dashboard/student_profile.php"><i class="bi bi-person-circle"></i><span class="label">Profile</span></a>
      <a class="nav-link" href="#"><i class="bi bi-gear"></i><span class="label">Settings</span></a>
      <a class="nav-link" href="help_support.php"><i class="bi bi-question-circle"></i><span class="label">Help & Support</span></a>
      <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right"></i><span class="label">Logout</span></a>
    </div>
  <?php elseif ($user_role === 'Faculty'): ?>
    <a class="nav-link" href="../dashboard/faculty_dashboard.php"><i class="bi bi-house-door"></i><span class="label">Home</span></a>
    <a class="nav-link" href="../dashboard/faculty_material.php"><i class="bi bi-journal-text"></i><span class="label">Study Materials</span></a>
    <a class="nav-link" href="../dashboard/faculty_assignments.php"><i class="bi bi-file-earmark-check"></i><span class="label">Assignments</span></a>
    <a class="nav-link" href="../dashboard/faculty_live_class.php"><i class="bi bi-calendar-check"></i><span class="label">Live Classes</span></a>
    <a class="nav-link" href="../dashboard/faculty_announcements.php"><i class="bi bi-megaphone"></i><span class="label">Announcements</span></a>
    <a class="nav-link" href="../dashboard/faculty_ia_marks.php"><i class="bi bi-bar-chart"></i><span class="label">IA Marks</span></a>
    <div class="bottom-links">
      <a class="nav-link" href="../dashboard/faculty_profile.php"><i class="bi bi-person-circle"></i><span class="label">Profile</span></a>
      <a class="nav-link" href="#"><i class="bi bi-gear"></i><span class="label">Settings</span></a>
      <a class="nav-link" href="help_support.php"><i class="bi bi-question-circle"></i><span class="label">Help & Support</span></a>
      <a class="nav-link" href="../logout.php"><i class="bi bi-box-arrow-right"></i><span class="label">Logout</span></a>
    </div>
  <?php endif; ?>
</div>

<!-- TOP NAVBAR -->
<div id="topbar">
  <div style="display:flex;align-items:center;gap:12px;">
    <!-- 🔙 Back Button -->
    <button id="backButton" class="btn btn-link" style="color:#0d47a1;font-size:1.35rem;border:none;background:none;" title="Go Back">
      <i class="bi bi-arrow-left-circle"></i>
    </button>

    <!-- Sidebar Toggle -->
    <button id="toggleSidebar" class="btn btn-link" style="color:#0d47a1;font-size:1.35rem;border:none;background:none;">
      <i class="bi bi-list"></i>
    </button>

    <div style="font-weight:600;color:#0d47a1">Dashboard</div>
  </div>

  <!-- Right Section (User Info + Eye Icon) -->
  <div style="display:flex;align-items:center;gap:14px;">
    <?php if (!empty($_SESSION['user_name'])): ?>
      <div class="text-muted d-none d-md-inline"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
    <?php endif; ?>
    <i class="bi bi-eye" id="viewSessionsBtn" data-sessions-url="../sessions.php" title="View sign-in history" style="cursor:pointer;font-size:1.25rem;color:#0d47a1;"></i>
  </div>
</div>

<div style="height: var(--navbar-height);"></div>

<!-- Modal -->
<div class="sessions-modal" id="sessionsModal" aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="sessionsTitle">
    <div class="modal-header">
      <h5 id="sessionsTitle">Sign-in history</h5>
      <button id="sessionsClose" class="btn-close" aria-label="Close"></button>
    </div>
    <div id="sessionsContainer">
      <div style="text-align:center;color:#6b7280;padding:18px;">Loading…</div>
    </div>
  </div>
</div>

<!-- JS -->
<script>
(function(){
  const toggle = document.getElementById('toggleSidebar');
  const sidebar = document.getElementById('sidebar');
  toggle && toggle.addEventListener('click', function(){
    document.body.classList.toggle('sidebar-collapsed');
    sidebar && sidebar.classList.toggle('collapsed');
    if (window.matchMedia('(max-width:991px)').matches) {
      sidebar && sidebar.classList.toggle('active');
    }
  });
  document.addEventListener('click', function(e){
    if (!sidebar) return;
    if (window.matchMedia('(max-width:991px)').matches && sidebar.classList.contains('active')) {
      const clickInside = sidebar.contains(e.target) || (toggle && toggle.contains(e.target));
      if (!clickInside) sidebar.classList.remove('active');
    }
  });

  // 🔙 Back button function
  const backBtn = document.getElementById('backButton');
  if (backBtn) {
    backBtn.addEventListener('click', function() {
      if (document.referrer && document.referrer !== window.location.href) {
        history.back();
      } else {
        window.location.href = "../dashboard/<?php echo strtolower($user_role ?? 'student'); ?>_dashboard.php";
      }
    });
  }
})();
</script>

<!-- Sessions Modal -->
<script>
(function() {
  const btn = document.getElementById('viewSessionsBtn');
  const modal = document.getElementById('sessionsModal');
  const closeBtn = document.getElementById('sessionsClose');
  const container = document.getElementById('sessionsContainer');
  if (!btn || !modal || !container) return;

  function fmt(dtStr) {
    if (!dtStr) return '—';
    const d = new Date(dtStr);
    return isNaN(d.getTime()) ? dtStr : d.toLocaleString();
  }

  btn.addEventListener('click', async () => {
    modal.style.display = 'flex';
    container.innerHTML = '<div style="text-align:center;color:#6b7280;padding:18px;">Loading…</div>';
    const url = btn.getAttribute('data-sessions-url') || '../sessions.php';
    try {
      const res = await fetch(url, { credentials: 'same-origin' });
      if (!res.ok) throw new Error('Failed to fetch sessions: ' + res.status);
      const json = await res.json();
      const rows = Array.isArray(json.data) ? json.data : [];
      if (!rows.length) {
        container.innerHTML = '<div style="padding:18px;text-align:center;color:#6b7280;">No sign-in records found.</div>';
        return;
      }
      container.innerHTML = '';
      rows.forEach(r => {
        const loginStr = fmt(r.login_time);
        const logoutStr = r.logout_time ? fmt(r.logout_time) : '<span class="badge-active">Active</span>';
        const row = document.createElement('div');
        row.className = 'session-row';
        row.innerHTML = `
          <div style="display:flex;justify-content:space-between;">
            <strong>Login:</strong> <span>${loginStr}</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-top:6px;">
            <strong>Logout:</strong> <span>${logoutStr}</span>
          </div>
        `;
        container.appendChild(row);
      });
    } catch (err) {
      console.error(err);
      container.innerHTML = '<div style="padding:18px;color:#c026d3;text-align:center;">Error loading sessions.</div>';
    }
  });

  closeBtn.addEventListener('click', () => modal.style.display = 'none');
  modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
})();
</script>
