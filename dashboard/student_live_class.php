<?php
include '../includes/db_connect.php';
include '../includes/session_check.php';
include '../includes/navbar.php';

$user = get_logged_in_user($conn);
if (!$user || $user['role'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

// ✅ Fetch all scheduled classes (visible to all students)
$query = "SELECT lc.*, u.name AS faculty_name 
          FROM live_classes lc 
          LEFT JOIN users u ON lc.faculty_id = u.id 
          ORDER BY lc.class_date DESC, lc.class_time DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Classes | LMS Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../includes/style.css">
    <style>
        body { background: #f8fafc; font-family: "Segoe UI", sans-serif; }
        .main-content { margin-left: 260px; padding: 30px; transition: all 0.3s ease; }
        .card { border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        .table thead { background: #2563eb; color: white; }
        .btn-join { background-color: #2563eb; color: white; }
        .btn-watch { background-color: #16a34a; color: white; }
        .toggle-btn { position: fixed; top: 15px; left: 15px; z-index: 2000; border-radius: 6px; }
        @media (min-width: 992px){ .toggle-btn{ display:none; } }
        @media (max-width: 991px){
            .sidebar{ left:-260px; transition:left .3s ease; }
            .sidebar.active{ left:0; }
            .main-content{ margin-left:0!important; }
        }
    </style>
</head>
<body>

<!-- Sidebar Toggle Button -->
<button class="btn btn-primary toggle-btn"><i class="bi bi-list"></i></button>

<!-- Main Page Content -->
<div class="main-content">
    <h3 class="fw-bold mb-4"><i class="bi bi-camera-video text-primary"></i> Live Classes</h3>

    <div class="card p-4">
        <h5><i class="bi bi-list-ul text-primary"></i> Available Classes</h5>
        <table class="table table-striped table-hover mt-3">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Faculty</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Meeting</th>
                    <th>Recording</th>
                    <th>Uploaded</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                                <td>{$row['subject']}</td>
                                <td>".($row['faculty_name'] ?? 'N/A')."</td>
                                <td>{$row['class_date']}</td>
                                <td>{$row['class_time']}</td>
                                <td><a href='{$row['meeting_link']}' target='_blank' class='btn btn-sm btn-join'>Join</a></td>
                                <td>";
                        if (!empty($row['recording_link'])) {
                            echo "<a href='{$row['recording_link']}' target='_blank' class='btn btn-sm btn-watch'>Watch</a>";
                        } else {
                            echo "<span class='text-muted'>Not Uploaded</span>";
                        }
                        echo "</td>
                              <td>{$row['created_at']}</td>
                            </tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' class='text-center text-muted'>No live classes scheduled yet.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const sidebar = document.querySelector(".sidebar");
    const toggleBtn = document.querySelector(".toggle-btn");
    toggleBtn.addEventListener("click", () => sidebar.classList.toggle("active"));
    sidebar.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", () => {
            if (window.innerWidth < 992) sidebar.classList.remove("active");
        });
    });
});
</script>

</body>
</html>
