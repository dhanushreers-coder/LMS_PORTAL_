<?php
// dashboard/help_support.php
// Place this file in: /dashboard/help_support.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../includes/navbar.php';

$user = null;
if (function_exists('get_logged_in_user')) {
    $user = get_logged_in_user($conn);
}

// Handle "report an issue" form
$report_success = false;
$report_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_issue'])) {
    $issue_title = trim($_POST['issue_title'] ?? '');
    $issue_details = trim($_POST['issue_details'] ?? '');
    $reporter = $user['email'] ?? ($user['username'] ?? 'guest');

    if ($issue_title === '' && $issue_details === '') {
        $report_error = "Please provide a short title or some details about the issue.";
    } else {
        $logdir = __DIR__ . '/logs';

        if (!is_dir($logdir)) {
            @mkdir($logdir, 0755, true);
        }
        $logfile = $logdir . '/help_reports.txt';
        $time = date('Y-m-d H:i:s');
        $entry = "===\nTime: $time\nUser: $reporter\nTitle: " . str_replace(["\r","\n"], ['','\\n'], $issue_title) .
                 "\nDetails: " . str_replace(["\r","\n"], ['','\\n'], $issue_details) . "\n\n";
        if (@file_put_contents($logfile, $entry, FILE_APPEND | LOCK_EX) === false) {
            $report_error = "Could not save report. Check directory permissions for /logs.";
        } else {
            $report_success = true;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Help & Support - LMS Portal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .help-card { border-radius: 10px; box-shadow: 0 6px 20px rgba(0,0,0,0.05); }
    pre.small { background:#f8f9fa; padding:10px; border-radius:6px; font-size:.9rem; }
  </style>
</head>
<body>
<div class="container my-4">
  <div class="d-flex align-items-center mb-3">
    <h2 class="me-auto">Help & Support</h2>
    <a href="javascript:history.back()" class="btn btn-outline-secondary">Back</a>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card p-3 help-card mb-3">
        <h4>Summary — LMS Portal</h4>
        <p>
          This LMS (Learning Management System) centralizes course resources, announcements, assignments and live class links.
          Faculty can upload materials and assignments; students can view/download materials, submit assignments and view IA marks.
        </p>

        <h5>Key features</h5>
        <ul>
          <li>Faculty: upload materials & assignments, post announcements, manage marks.</li>
          <li>Students: access materials, submit assignments, view marks and announcements, join live classes.</li>
          <li>Role-based access and simple file-based reporting for support issues.</li>
        </ul>
      </div>

      <div class="card p-3 help-card mb-3">
        <h4>How to use the LMS — Quick Roadmap</h4>
        <ol>
          <li><strong>Login:</strong> Use registered credentials. Use forgot_password.php if needed.</li>
          <li><strong>Dashboard:</strong> Faculty dashboard shows upload actions; student dashboard shows materials and submissions.</li>
          <li><strong>Materials:</strong> Faculty → upload materials with clear subject code; Students → download/view from Materials page.</li>
          <li><strong>Assignments:</strong> Faculty create assignments & upload, students submit via assignment view.</li>
          <li><strong>Marks:</strong> Faculty enters IA marks; students view IA Marks page.</li>
          <li><strong>Live Class:</strong> Click Live Class link at scheduled time.</li>
          <li><strong>Profile:</strong> Keep your contact details updated.</li>
          <li><strong>Help & Support:</strong> Use this page to read FAQs or report issues.</li>
        </ol>
      </div>

      <div class="card p-3 help-card mb-3">
        <h4>Terms & Conditions (short)</h4>
        <p>
          Use for legitimate academic purposes. Do not share accounts. Respect copyright. Admins are not responsible for third-party links.
        </p>
      </div>

      <div class="card p-3 help-card mb-3">
        <h4>Frequently Asked Questions (FAQ)</h4>
        <div class="accordion" id="faqAcc">
          <div class="accordion-item">
            <h2 class="accordion-header" id="faq1">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1">Q1: Forgot password?</button>
            </h2>
            <div id="collapse1" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body">Use the Forgot Password link on login page or contact admin if email reset fails.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header" id="faq2">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2">Q2: File download fails?</button>
            </h2>
            <div id="collapse2" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body">Check the file exists in <code>uploads/materials/</code> and server read permissions. If other users can download it, report your browser and error details here.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header" id="faq3">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3">Q3: How to submit assignment?</button>
            </h2>
            <div id="collapse3" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body">Open Assignments → choose assignment → Upload/Submit. Follow file size/type instructions.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header" id="faq4">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4">Q4: IA marks missing?</button>
            </h2>
            <div id="collapse4" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body">Contact the faculty for the subject or report with subject code and details here.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header" id="faq5">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse5">Q5: Live class link broken?</button>
            </h2>
            <div id="collapse5" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
              <div class="accordion-body">Confirm timing and host; if still broken, submit a report with meeting time and subject code.</div>
            </div>
          </div>

        </div>
      </div>

    </div>

    <div class="col-lg-4">
      <div class="card p-3 help-card mb-3">
        <h5>Need direct help?</h5>
        <p>If urgent, email admin or use the report form below. Reports are saved to server logs and reviewed by admins.</p>

        <?php if ($report_success): ?>
          <div class="alert alert-success">Thanks — your report was submitted.</div>
        <?php elseif ($report_error): ?>
          <div class="alert alert-danger"><?=htmlspecialchars($report_error)?></div>
        <?php endif; ?>

        <form method="post" class="mb-2">
          <div class="mb-2">
            <label class="form-label">Short title</label>
            <input name="issue_title" type="text" class="form-control" placeholder="e.g., Cannot download BCS501 notes">
          </div>
          <div class="mb-2">
            <label class="form-label">Describe the issue</label>
            <textarea name="issue_details" rows="6" class="form-control" placeholder="What you did, expected behavior, screenshot filename (if any)"></textarea>
          </div>

          <input type="hidden" name="report_issue" value="1">
          <button class="btn btn-primary w-100" type="submit">Report Issue</button>
        </form>

        <hr>
        <h6>Contact</h6>
        <p class="small mb-1">Admin Email: <a href="mailto:admin@example.com">admin@example.com</a></p>
        <p class="small">Logs file: <code>/logs/help_reports.txt</code></p>
        <p class="small">Ensure <code>/uploads</code> &amp; <code>/logs</code> are writable by web server.</p>
      </div>

      <div class="card p-3 help-card">
        <h6>Quick troubleshooting</h6>
        <ul>
          <li>Clear browser cache or try incognito.</li>
          <li>Check server file permissions.</li>
          <li>Include timestamp and URL when reporting issues.</li>
        </ul>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
