<?php
// ai_quiz.php — returns JSON MCQ quiz for uploaded materials
header('Content-Type: application/json; charset=utf-8');
ob_start();

// hide errors from output, but log them
ini_set('display_errors', 0);
error_reporting(E_ALL);

// --- Helpers -----------------------------------------------------------------
function log_error($msg) {
    $logFile = __DIR__ . '/../ai_quiz_errors.log';
    @file_put_contents($logFile, "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}
function debug_log($msg) {
    $logFile = __DIR__ . '/../ai_quiz_debug.log';
    @file_put_contents($logFile, "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}
function safe_exit_json($payload) {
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
        $rawBody = trim(file_get_contents('php://input') ?: '');
        if ($rawBody !== '') {
            $json = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && !empty($json['file_path'])) {
                $inputFile = $json['file_path'];
            }
        }
    }

    if (empty($inputFile)) throw new Exception('No file_path provided');

    $filename = basename($inputFile);
    $allowedExt = ['pdf','doc','docx','txt','md','html','htm'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) throw new Exception('Unsupported file extension: ' . $ext);

    $basePath = realpath(__DIR__ . '/../uploads/materials');
    if ($basePath === false) throw new Exception('uploads/materials/ folder not found');

    $file_path = $basePath . DIRECTORY_SEPARATOR . $filename;
    if (!file_exists($file_path)) throw new Exception('File not found: ' . $file_path);

    // --- Extract text ------------------------------------------------------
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
        $raw = @file_get_contents($file_path);
        if ($raw === false) throw new Exception('Unable to read file contents');
        if (in_array($ext, ['html','htm','md'])) {
            $text = strip_tags($raw);
        } else {
            $text = $raw;
        }
    }

    if (trim($text) === '') throw new Exception('File is empty, cannot generate quiz.');

    // Limit text length to avoid huge payloads
    $maxLen = 4000;
    $promptText = mb_substr($text, 0, $maxLen, 'UTF-8');

    // --- Prepare Ollama request ---------------------------------------------
    $ollamaUrl = "http://localhost:11434/api/chat";

    // Strong explicit prompt requesting only valid JSON array of MCQs
    $prompt = "Generate 5 multiple-choice questions (MCQs) based on the STUDY MATERIAL below. "
            . "Return VALID JSON only—exactly one JSON array of 5 objects, no extra commentary.\n\n"
            . "Each object must follow this schema:\n"
            . "{\n"
            . "  \"question\": \"...\",\n"
            . "  \"options\": [\"A) ...\", \"B) ...\", \"C) ...\", \"D) ...\"],\n"
            . "  \"answer\": \"A\"  // one of A, B, C, D\n"
            . "}\n\n"
            . "If you cannot generate 5 valid MCQs, return as many as you can in the same array format. "
            . "STUDY MATERIAL START:\n"
            . $promptText . "\n"
            . "STUDY MATERIAL END.";

    $payload = [
        "model" => "gemma2:latest",
        "stream" => false,
        "messages" => [
            ["role" => "system", "content" => "You must output valid JSON only: a single array of MCQ objects."],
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
        CURLOPT_FAILONERROR => false
    ]);

    $result = curl_exec($ch);
    $curlErr = null;
    if ($result === false) $curlErr = 'cURL error: ' . curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    debug_log("Requested model: " . $payload['model'] . " | HTTP: " . $httpCode . " | curlErr: " . ($curlErr ?? 'none'));
    debug_log("Ollama raw response: " . print_r($result, true));
    debug_log("Request headers: " . print_r(function_exists('getallheaders') ? getallheaders() : [], true));

    if ($curlErr) throw new Exception($curlErr);
    if (empty($result)) throw new Exception('Empty response from Ollama');

    // --- Decode and extract model text -------------------------------------
    $decoded = json_decode($result, true);
    $aiText = '';

    if ($decoded && is_array($decoded)) {
        if (isset($decoded['message']['content'])) {
            $aiText = trim($decoded['message']['content']);
        } elseif (isset($decoded['message'][0]['content'])) {
            $aiText = trim($decoded['message'][0]['content']);
        } elseif (isset($decoded['choices'][0]['message']['content'])) {
            $aiText = trim($decoded['choices'][0]['message']['content']);
        } elseif (isset($decoded['choices'][0]['text'])) {
            $aiText = trim($decoded['choices'][0]['text']);
        } elseif (isset($decoded['output']) && is_string($decoded['output'])) {
            $aiText = trim($decoded['output']);
        } else {
            $aiText = trim(json_encode($decoded, JSON_UNESCAPED_UNICODE));
        }
    } else {
        $aiText = trim($result);
    }

    if ($aiText === '') throw new Exception('Received empty reply from model');

    // --- Extract JSON array from aiText (robust) ----------------------------
    $first = strpos($aiText, '[');
    $last  = strrpos($aiText, ']');
    if ($first === false || $last === false || $last <= $first) {
        // try to clean common wrappers like markdown ```json ... ```
        $aiTextClean = preg_replace('/^```(?:json)?\s*/i', '', $aiText);
        $aiTextClean = preg_replace('/\s*```$/', '', $aiTextClean);
        $first = strpos($aiTextClean, '[');
        $last  = strrpos($aiTextClean, ']');
        if ($first !== false && $last !== false && $last > $first) {
            $jsonOnly = substr($aiTextClean, $first, $last - $first + 1);
        } else {
            throw new Exception("AI response not containing a JSON array. Raw reply: " . substr($aiText, 0, 1000));
        }
    } else {
        $jsonOnly = substr($aiText, $first, $last - $first + 1);
    }

    // Try decoding the extracted JSON; attempt minor cleanup if necessary
    $quizData = json_decode($jsonOnly, true);
    if ($quizData === null) {
        // remove trailing commas and control chars, then try again
        $jsonTidy = preg_replace('/,\s*([\]\}])/m', '$1', $jsonOnly); // remove trailing commas
        $jsonTidy = preg_replace('/[^\x09\x0A\x0D\x20-\x7F\x{00A0}-\x{FFFF}]/u', '', $jsonTidy);
        $quizData = json_decode($jsonTidy, true);
        debug_log("First JSON decode failed, attempted tidy. decode_error: " . json_last_error_msg());
        debug_log("Tidy JSON: " . substr($jsonTidy, 0, 2000));
        if ($quizData === null) {
            throw new Exception("Failed to decode JSON produced by AI. Error: " . json_last_error_msg());
        }
    }

    // Basic validation: ensure array of objects with required keys
    if (!is_array($quizData)) throw new Exception("Decoded quiz is not an array");
    $validQuiz = [];
    foreach ($quizData as $item) {
        if (!is_array($item)) continue;
        if (empty($item['question']) || empty($item['options'])) continue;
        // normalize answer key if present
        $answer = $item['answer'] ?? null;
        if (is_string($answer)) $answer = trim($answer);
        $validQuiz[] = [
            'question' => trim($item['question']),
            'options'  => array_values(array_map('trim', (array)$item['options'])),
            'answer'   => $answer
        ];
    }

    if (count($validQuiz) === 0) throw new Exception('No valid MCQs found in AI output');

    // --- Return success -----------------------------------------------------
    safe_exit_json([
        'ok' => true,
        'file' => $filename,
        'quiz' => $validQuiz
    ]);

} catch (Exception $e) {
    $msg = $e->getMessage();
    log_error($msg);
    debug_log("Exception trace: " . $e->getTraceAsString());
    safe_exit_json(['ok' => false, 'error' => $msg]);
}
?>
