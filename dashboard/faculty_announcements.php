<?php
require_once '../includes/db_connect.php';
require_once '../includes/session_check.php';

// ✅ Check user session
$user = get_logged_in_user($conn);
if (!$user || strtolower($user['role']) !== 'faculty') {
    header("Location: ../login.php");
    exit;
}

// ✅ Gemini API Key
$GEMINI_API_KEY = "AIzaSyAT6NvHCCL0wZxroMa1_K_eLhE504qKDWI";

// ✅ Function: Generate AI summary and category
function generate_ai_summary_and_category($message, $api_key) {
    $prompt = "Summarize this announcement in one short line and assign a category (Exam, Assignment, Event, General, Holiday, etc). 
    Return JSON like this: {\"summary\": \"...\", \"category\": \"...\"}. 
    Text:\n" . $message;

    $payload = [
        "contents" => [[
            "parts" => [[ "text" => $prompt ]]
        ]]
    ];

    $ch = curl_init("https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash-latest:generateContent?key=" . $api_key);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
        $json = json_decode($data['candidates'][0]['content']['parts'][0]['text'], true);
        return [
            'summary' => $json['summary'] ?? substr($message, 0, 100),
            'category' => $json['category'] ?? 'General'
        ];
    }
    return ['summary' => substr($message, 0, 100), 'category' => 'General'];
}

// ✅ Handle new announcement submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $audience = $_POST['audience'];

    // Generate AI summary
    $ai = generate_ai_summary_and_category($message, $GEMINI_API_KEY);
    $ai_summary = $ai['summary'];
    $category = $ai['category'];

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO announcements (title, message, ai_summary, category, audience, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $title, $message, $ai_summary, $category, $audience, $user['id']);
    $stmt->execute();
    $stmt->close();

    $success = "✅ Announcement posted successfully with AI summary!";
}

// ✅ Fetch announcements posted by this faculty
$result = $conn->query("SELECT * FROM announcements WHERE created_by = {$user['id']} ORDER BY created_at DESC");

// ✅ Include shared navbar + sidebar
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Announcements | LMS Portal</title>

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
.card {
  border-radius: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
.table thead {
  background: #2563eb;
  color: white;
}
.btn-primary {
  background-color: #2563eb;
  border: none;
}
.btn-primary:hover {
  background-color: #1e4ed8;
}
</style>
</head>

<body>

<div class="main-content">
  <div class="container-fluid">
    <h3 class="fw-bold text-primary mb-4">
      <i class="bi bi-megaphone"></i> Manage Announcements
    </h3>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- Create New Announcement -->
    <div class="card mb-4">
      <div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary"></i> Create New Announcement</h5>
        <form method="POST">
          <div class="mb-3">
            <input type="text" name="title" class="form-control" placeholder="Announcement Title" required>
          </div>
          <div class="mb-3">
            <textarea name="message" class="form-control" rows="3" placeholder="Enter your announcement..." required></textarea>
          </div>
          <div class="mb-3">
            <select name="audience" class="form-select">
              <option value="All">All</option>
              <option value="Student">Students</option>
              <option value="Faculty">Faculty</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Post Announcement</button>
        </form>
      </div>
    </div>

    <!-- Announcements List -->
    <div class="card">
      <div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-list-ul text-primary"></i> Your Announcements</h5>
        <table class="table table-hover align-middle">
          <thead class="table-primary">
            <tr>
              <th>#</th>
              <th>Title</th>
              <th>Category</th>
              <th>Audience</th>
              <th>AI Summary</th>
              <th>Posted On</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($result->num_rows > 0) {
                $i = 1;
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>{$i}</td>
                            <td>" . htmlspecialchars($row['title']) . "</td>
                            <td><span class='badge bg-info text-dark'>" . htmlspecialchars($row['category']) . "</span></td>
                            <td>" . htmlspecialchars($row['audience']) . "</td>
                            <td>" . htmlspecialchars($row['ai_summary']) . "</td>
                            <td>" . htmlspecialchars($row['created_at']) . "</td>
                          </tr>";
                    $i++;
                }
            } else {
                echo "<tr><td colspan='6' class='text-center text-muted'>No announcements yet.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

</body>
</html>
