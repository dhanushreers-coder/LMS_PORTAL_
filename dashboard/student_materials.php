<?php
include '../includes/db_connect.php';
include '../includes/session_check.php';
include '../includes/navbar.php';

$user = get_logged_in_user($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Study Materials | LMS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
      body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
      .main-content { margin-left: 260px; padding: 30px; }
      .section-card { background-color: #fff; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); padding: 20px; }
      .btn-ai { background-color: #6366f1; color: white; border: none; }
      .btn-ai:hover { background-color: #4f46e5; }
      .btn-quiz { background-color: #f97316; color: white; border: none; }
      .btn-quiz:hover { background-color: #ea580c; }
      .btn-view { background-color: #0ea5e9; color: white; border: none; }
      .btn-view:hover { background-color: #0284c7; }
  </style>
</head>
<body>

<div class="main-content">
  <h3 class="fw-bold mb-4"><i class="bi bi-journal-text text-primary"></i> Study Materials</h3>

  <div class="section-card">
    <table class="table table-hover align-middle">
      <thead class="table-primary">
        <tr>
          <th>#</th>
          <th>Material Title</th>
          <th>Subject Code</th>
          <th>Semester</th>
          <th>Uploaded By</th>
          <th>Uploaded On</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $query = "SELECT id, title, subject_code, semester, uploaded_by, uploaded_on, file_path 
                  FROM materials ORDER BY uploaded_on DESC";
        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            $i = 1;
            while ($row = mysqli_fetch_assoc($result)) {
                // raw basename for URLs
                $filename_raw = basename($row['file_path']);

                // HTML-safe values for output (use ENT_QUOTES so it is safe inside attributes)
                $filename_attr = htmlspecialchars($filename_raw, ENT_QUOTES);
                $title    = htmlspecialchars($row['title']);
                $subject  = htmlspecialchars($row['subject_code']);
                $semester = htmlspecialchars($row['semester']);
                $uploader = htmlspecialchars($row['uploaded_by']);
                $uploaded_on = htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['uploaded_on'])));

                // create URLs (pass raw filename to urlencode)
                $downloadUrl = "download.php?file=" . urlencode($filename_raw);
                $viewUrl     = "view_assignment.php?file=" . urlencode($filename_raw);

                echo "<tr>
                    <td>{$i}</td>
                    <td>{$title}</td>
                    <td>{$subject}</td>
                    <td>{$semester}</td>
                    <td>{$uploader}</td>
                    <td>{$uploaded_on}</td>
                    <td>
                        <a href='{$downloadUrl}' class='btn btn-sm btn-success'>
                            <i class='bi bi-download'></i> Download
                        </a>
                        <a href='{$viewUrl}' target='_blank' class='btn btn-sm btn-view'>
                            <i class='bi bi-eye'></i> View
                        </a>
                        <button class='btn btn-sm btn-ai' data-file=\"{$filename_attr}\" onclick='summarizeFile(this.dataset.file)'>
                            <i class='bi bi-magic'></i> Summarize
                        </button>
                        <button class='btn btn-sm btn-quiz' data-file=\"{$filename_attr}\" onclick='generateQuiz(this.dataset.file)'>
                            <i class='bi bi-lightbulb'></i> Quiz
                        </button>
                    </td>
                </tr>";
                $i++;
            }
        } else {
            echo "<tr><td colspan='7' class='text-center text-muted'>No materials available.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</div>

<script>
/**
 * Helper to POST form-encoded and return parsed JSON safely.
 * Tries to parse JSON; on failure gives a helpful error with raw text.
 */
async function postForm(url, paramsObj) {
    const body = Object.entries(paramsObj).map(([k,v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');

    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body
    });

    const text = await res.text();
    // Try parse JSON, but return raw text on failure for debugging
    try {
        return JSON.parse(text);
    } catch (err) {
        throw new Error("Invalid JSON from server: " + text);
    }
}

async function summarizeFile(filename) {
    try {
        if (!filename) throw new Error('No filename provided to summarize');

        // prefer sending file_path (server accepts file_path or file)
        const data = await postForm('../includes/ai_summary.php', { file_path: filename });

        if (!data) throw new Error('No response from server');
        if (!data.ok) throw new Error(data.error || 'Unknown server error');

        // show summary (you can replace with modal / nicer UI later)
        alert("✨ AI Summary for " + data.file + ":\n\n" + data.summary);
    } catch (err) {
        alert("Error: " + err.message);
        console.error(err);
    }
}

async function generateQuiz(filename) {
    try {
        if (!filename) throw new Error('No filename provided to generate quiz');

        // the quiz endpoint should follow same contract (ok / error / quiz)
        const data = await postForm('../includes/ai_quiz.php', { file_path: filename });

        if (!data) throw new Error('No response from server');
        if (!data.ok) throw new Error(data.error || 'Unknown server error');

        // Format the returned quiz array into readable text
        let formatted = '';
        if (Array.isArray(data.quiz)) {
            data.quiz.forEach((q, idx) => {
                const i = idx + 1;
                formatted += `Q${i}. ${q.question || '(no question text)'}\n`;
                if (Array.isArray(q.options)) {
                    q.options.forEach(opt => {
                        // show each option on its own line
                        formatted += `   ${opt}\n`;
                    });
                }
                if (q.answer) {
                    formatted += `✅ Answer: ${q.answer}\n`;
                }
                formatted += '\n';
            });
        } else {
            // fallback: stringify small objects
            formatted = JSON.stringify(data.quiz, null, 2);
        }

        alert("💡 AI Generated Quiz for " + data.file + ":\n\n" + formatted);
    } catch (err) {
        alert("Error: " + err.message);
        console.error(err);
    }
}
</script>

</body>
</html>
