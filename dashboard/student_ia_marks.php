<?php
include '../includes/db_connect.php';
include '../includes/session_check.php';
include '../includes/navbar.php';

$user = get_logged_in_user($conn);
if (!$user || $user['role'] !== 'Student') {
    header("Location: ../login.php");
    exit;
}

$sid = $user['id'];
$result = $conn->query("SELECT subject_name, ia1, ia2, ia3, total FROM ia_marks WHERE student_id=$sid ORDER BY subject_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My IA Marks | LMS Portal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="main-content p-4">
    <h4>My Internal Assessment Marks</h4>

    <table class="table table-bordered table-striped mt-3">
        <thead class="table-primary">
            <tr>
                <th>Subject</th>
                <th>IA 1</th>
                <th>IA 2</th>
                <th>IA 3</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['subject_name']) ?></td>
                        <td><?= htmlspecialchars($row['ia1']) ?></td>
                        <td><?= htmlspecialchars($row['ia2']) ?></td>
                        <td><?= htmlspecialchars($row['ia3']) ?></td>
                        <td><strong><?= htmlspecialchars($row['total']) ?></strong></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted">No marks uploaded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
