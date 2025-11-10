<?php
// ai_summary.php — returns JSON summary for uploaded materials
header('Content-Type: application/json; charset=utf-8');
ob_start();

// hide errors from output, but log them
ini_set('display_errors', 0);
error_reporting(E_ALL);

// --- Helpers -----------------------------------------------------------------
function log_error($msg) {
    $logFile = __DIR__ . '/../ai_summary_errors.log';
    @file_put_contents($logFile, "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}
function debug_log($msg) {
    $logFile = __DIR__ . '/../ai_summary_debug.log';
    @file_put_contents($logFile, "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}
function safe_exit_json($payload) {
    // clear any buffered output and return JSON
    if (ob_get_length()) { @ob_end_clean(); }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// --- Load Composer ----------------------------------------------------------
try {
    $vendorPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($vendorPath)) throw new Exception('Composer autoload missing at ' . $vendorPath);
    require_once $vendorPath;
} catch (Exception $e) {
    log_error($e->getMessage());
    safe_exit_json(['ok' => false, 'error' => $e->getMessage()]);
}

use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordIO;

// --- Read input robustly ---------------------------------------------------
try {
    // Accept form-encoded 'file_path' or 'file', or JSON body { "file_path": "..." }
    $inputFile = null;

    if (!empty($_POST['file_path'])) {
        $inputFile = $_POST['file_path'];
    } elseif (!empty($_POST['file'])) {
        $inputFile = $_POST['file'];
    } else {
        // try JSON raw body
        $rawBody = trim(file_get_contents('php://input') ?: '');
        if ($rawBody !== '') {
            $json = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && !empty($json['file_path'])) {
                $inputFile = $json['file_path'];
            }
        }
    }

    if (empty($inputFile)) throw new Exception('No file_path provided');

    // Only accept filenames, not arbitrary paths
    $filename = basename($inputFile);

    // allowed extensions (restrict to safe types)
    $allowedExt = ['pdf','doc','docx','txt','md','html','htm'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) throw new Exception('Unsupported file extension: ' . $ext);

    // base folder where materials are stored
    $basePath = realpath(__DIR__ . '/../uploads/materials');
    if ($basePath === false) throw new Exception('uploads/materials/ folder not found');

    $file_path = $basePath . DIRECTORY_SEPARATOR . $filename;
    if (!file_exists($file_path)) throw new Exception('File not found: ' . $file_path);

    // read/extract text
    $text = '';

    if ($ext === 'pdf') {
        $parser = new PdfParser();
        $pdf = $parser->parseFile($file_path);
        $text = $pdf->getText();
    } elseif (in_array($ext, ['doc','docx'])) {
        $phpWord = WordIO::load($file_path);
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $el) {
                if (method_exists($el, 'getText')) {
                    $text .= $el->getText() . "\n";
                }
            }
        }
    } else {
        // safe fallback for text/html files
        $raw = @file_get_contents($file_path);
        if ($raw === false) throw new Exception('Unable to read file contents');
        // if HTML-ish, strip tags
        if (in_array($ext, ['html','htm','md'])) {
            $text = strip_tags($raw);
        } else {
            $text = $raw;
        }
    }

    if (trim($text) === '') throw new Exception('File content empty, cannot summarize');

    // limit text length sent to model (avoid very large payloads)
    $maxLen = 3000; // characters to send to model (adjust if needed)
    $promptText = mb_substr($text, 0, $maxLen, 'UTF-8');

    // --- Prepare Ollama request ---------------------------------------------
    $ollamaUrl = "http://localhost:11434/api/chat";

    // ------ STRONGER PROMPT (forces meaningful bullets) ---------------------
    $prompt = "You are an educational assistant. Read the STUDY MATERIAL below and create exactly 5 concise bullet points (one short sentence each). "
            . "Each bullet must describe a key concept, topic, or takeaway. Do NOT return empty bullets or decorative symbols.\n\n"
            . "--- STUDY MATERIAL START ---\n"
            . $promptText . "\n"
            . "--- STUDY MATERIAL END ---\n\n"
            . "Return plain text with one bullet per line (no JSON or extra commentary).";
    // ------------------------------------------------------------------------

    $payload = [
        "model" => "gemma2:latest",
        "stream" => false,
        "messages" => [
            ["role" => "system", "content" => "You are a helpful AI that summarizes study materials concisely."],
            ["role" => "user", "content" => $prompt]
        ]
    ];

    $ch = curl_init($ollamaUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 120,
        CURLOPT_CONNECTTIMEOUT => 10,
        // prevent cURL from failing on non-2xx so we can inspect response body
        CURLOPT_FAILONERROR => false
    ]);

    $result = curl_exec($ch);
    $curlErr = null;
    if ($result === false) $curlErr = 'cURL error: ' . curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // log raw response and metadata
    debug_log("Requested model: " . $payload['model'] . " | HTTP: " . $httpCode . " | curlErr: " . ($curlErr ?? 'none'));
    debug_log("Ollama raw response: " . print_r($result, true));
    debug_log("Request headers: " . print_r(function_exists('getallheaders') ? getallheaders() : [], true));

    if ($curlErr) throw new Exception($curlErr);
    if (empty($result)) throw new Exception('Empty response from Ollama');

    // --- Decode JSON safely & extract content -------------------------------
    $decoded = json_decode($result, true);
    $summary = '';

    if ($decoded && is_array($decoded)) {
        // common variants in LLM APIs / Ollama outputs
        if (isset($decoded['message']['content'])) {
            $summary = trim($decoded['message']['content']);
        } elseif (isset($decoded['message'][0]['content'])) {
            $summary = trim($decoded['message'][0]['content']);
        } elseif (isset($decoded['choices'][0]['message']['content'])) {
            $summary = trim($decoded['choices'][0]['message']['content']);
        } elseif (isset($decoded['choices'][0]['text'])) {
            $summary = trim($decoded['choices'][0]['text']);
        } elseif (isset($decoded['output']) && is_string($decoded['output'])) {
            $summary = trim($decoded['output']);
        } else {
            // fallback: convert the JSON to string representation
            $possible = json_encode($decoded, JSON_UNESCAPED_UNICODE);
            $summary = trim($possible);
        }
    } else {
        // If it's not JSON, treat raw response as the model text output
        $summary = trim($result);
    }

    if ($summary === '') throw new Exception('Received empty summary from model');

    // --- Normalize summary into up to 5 meaningful bullets (best-effort) -----
    $lines = preg_split('/\r?\n/', $summary);
    $cleanLines = [];

    // collect non-empty, non-decorative lines
    foreach ($lines as $line) {
        $line = trim($line);
        // remove common leading bullet chars and numbering
        $line = preg_replace('/^[\-\*\u2022\•\s]*\d{0,2}[\.:\)\-\s]*/u', '', $line);
        // skip lines that are effectively empty or only punctuation
        if ($line === '' || strlen(preg_replace('/[[:punct:]\s]/u', '', $line)) < 3) continue;
        $cleanLines[] = $line;
        if (count($cleanLines) >= 5) break;
    }

    // If not enough lines, try splitting into sentences
    if (count($cleanLines) < 1) {
        $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9])/u', $summary);
        foreach ($sentences as $s) {
            $s = trim($s);
            if ($s === '' || strlen(preg_replace('/[[:punct:]\s]/u', '', $s)) < 3) continue;
            $cleanLines[] = $s;
            if (count($cleanLines) >= 5) break;
        }
    }

    $cleanLines = array_slice($cleanLines, 0, 5);
    if (count($cleanLines) === 0) $cleanLines = [trim($summary)];

    // prepare final bullet string
    $finalBullets = array_map(function($l){ return "- " . $l; }, $cleanLines);
    $finalText = implode("\n", $finalBullets);
    // ------------------------------------------------------------------------

    // --- Return success JSON ------------------------------------------------
    safe_exit_json([
        'ok' => true,
        'file' => $filename,
        'summary' => $finalText
    ]);

} catch (Exception $e) {
    // Log and return safe JSON error
    $msg = $e->getMessage();
    log_error($msg);
    debug_log("Exception trace: " . $e->getTraceAsString());
    safe_exit_json(['ok' => false, 'error' => $msg]);
}
?>
