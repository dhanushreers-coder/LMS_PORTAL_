<?php
// download.php — robust downloader + preview (recursive search under uploads)
// Place in dashboard/ and call like:
//   /lmsportal/dashboard/download.php?file=FILENAME
//   /lmsportal/dashboard/download.php?file=FILENAME&inline=1

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../includes/db_connect.php';

// auth: require logged-in user
if (function_exists('get_logged_in_user')) {
    $user = get_logged_in_user($conn);
    if (!$user) { http_response_code(403); echo "ERROR: Not logged in"; exit; }
} else {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) { http_response_code(403); echo "ERROR: Not logged in"; exit; }
}

if (empty($_GET['file'])) {
    http_response_code(400); echo "ERROR: Missing 'file' parameter."; exit;
}
$needle = basename($_GET['file']);
$inline = isset($_GET['inline']) && ($_GET['inline'] === '1' || $_GET['inline'] === 'true');

// base uploads root (only files under this root are served)
$uploadsRoot = realpath(__DIR__ . '/../uploads');
if ($uploadsRoot === false) {
    http_response_code(500); echo "ERROR: uploads folder not found on server."; exit;
}

// recursive search for exact filename under uploads
$found = null;
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsRoot, FilesystemIterator::SKIP_DOTS));
foreach ($rii as $file) {
    if (!$file->isFile()) continue;
    if ($file->getFilename() === $needle) {
        $found = $file->getPathname();
        break;
    }
}

if (!$found) {
    // also try direct file in uploads root (in case DB stored 'uploads/xxx')
    $direct = $uploadsRoot . DIRECTORY_SEPARATOR . $needle;
    if (is_file($direct)) $found = realpath($direct);
}

if (!$found) {
    http_response_code(404);
    echo "ERROR: File not found under uploads: " . htmlspecialchars($needle);
    exit;
}

// final safety check: ensure the real path starts with uploadsRoot
$realFound = realpath($found);
if ($realFound === false || strpos($realFound, $uploadsRoot) !== 0) {
    http_response_code(403);
    echo "ERROR: Access denied.";
    exit;
}

if (!is_readable($realFound)) {
    http_response_code(403);
    echo "ERROR: File exists but is not readable by server.";
    exit;
}

$mime = mime_content_type($realFound) ?: 'application/octet-stream';
$size = filesize($realFound);

// clear output buffers
while (ob_get_level()) ob_end_clean();

// set disposition
$disposition = $inline ? 'inline' : 'attachment';
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($needle) . '"');
header('Content-Length: ' . $size);
header('Cache-Control: private, max-age=60');

// stream file
$fh = fopen($realFound, 'rb');
if ($fh === false) {
    http_response_code(500);
    echo "ERROR: Failed to open file.";
    exit;
}
while (!feof($fh)) {
    echo fread($fh, 8192);
    flush();
}
fclose($fh);
exit;
