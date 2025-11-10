<?php
// view_assignment.php — inline viewer for PDFs & images
require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../includes/db_connect.php';

$user = get_logged_in_user($conn);
if (!$user) { header("Location: ../login.php"); exit; }

if (empty($_GET['file'])) { http_response_code(400); exit('Missing file parameter'); }
$filename = basename($_GET['file']);

// find file under uploads recursively
$uploadsRoot = realpath(__DIR__ . '/../uploads');
if ($uploadsRoot === false) { http_response_code(500); exit('Uploads folder not found'); }

$found = null;
$iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsRoot, FilesystemIterator::SKIP_DOTS));
foreach ($iter as $f) {
    if ($f->isFile() && $f->getFilename() === $filename) { $found = $f->getPathname(); break; }
}
if (!$found) {
    http_response_code(404); exit('File not found');
}

$realFound = realpath($found);
if ($realFound === false || strpos($realFound, $uploadsRoot) !== 0) { http_response_code(403); exit('Access denied'); }
if (!is_readable($realFound)) { http_response_code(403); exit('File not readable'); }

$mime = mime_content_type($realFound) ?: 'application/octet-stream';
$inlineTypes = ['application/pdf','image/png','image/jpeg','image/gif'];

if (!in_array($mime, $inlineTypes)) {
    // Not previewable — show download link
    ?><!doctype html><html><body>
      <p>This file cannot be previewed. <a href="download.php?file=<?= urlencode($filename) ?>">Download</a></p>
    </body></html><?php
    exit;
}

// IMPORTANT: ensure no output (no BOM, no whitespace) before headers
while (ob_get_level()) ob_end_clean();

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($realFound));
header('Cache-Control: private, max-age=86400');
header('Content-Disposition: inline; filename="' . rawurlencode($filename) . '"');

// stream file
$fp = fopen($realFound, 'rb');
if ($fp) {
    while (!feof($fp)) {
        echo fread($fp, 8192);
        flush();
    }
    fclose($fp);
}
exit;
