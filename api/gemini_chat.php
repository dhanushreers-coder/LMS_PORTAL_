<?php
// gemini_chat.php (debug-friendly full file)
// Put this at C:\xampp\htdocs\lmsportal\api\gemini_chat.php

session_start();

// === CONFIG ===
$DEBUG = true; // set to false in production

// Preferred: read from environment variable named GEMINI_API_KEY
$GEMINI_KEY = getenv('GEMINI_API_KEY') ?: '';

// Fallback: read a simple file lmsportal/.env.gemini with line GEMINI_API_KEY=KEY
if (empty($GEMINI_KEY)) {
    $envPath = __DIR__ . '/../.env.gemini';
    if (file_exists($envPath)) {
        $text = file_get_contents($envPath);
        if (preg_match('/GEMINI_API_KEY\s*=\s*["\']?([^\s"\']+)["\']?/', $text, $m)) {
            $GEMINI_KEY = trim($m[1]);
        }
    }
}

// Debug logfile
$logfile = __DIR__ . '/../logs/gemini_debug.log';
if ($DEBUG && !is_dir(dirname($logfile))) {
    @mkdir(dirname($logfile), 0755, true);
}
function dbg($msg) {
    global $DEBUG, $logfile;
    if ($DEBUG) {
        $line = '['.date('Y-m-d H:i:s').'] '.$msg.PHP_EOL;
        @file_put_contents($logfile, $line, FILE_APPEND);
    }
}

// AUTH: require logged in user (adapt as needed)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    $err = ['error' => 'unauthorized: session user_id missing'];
    dbg("unauthorized request (no session user_id)");
    echo json_encode($err);
    exit;
}

// Read incoming request
$raw = file_get_contents('php://input');
dbg("raw request body: " . $raw);
$input = json_decode($raw, true);

if (!is_array($input) || !isset($input['message'])) {
    http_response_code(400);
    $err = ['error' => 'bad request: JSON with \"message\" required', 'received' => $input];
    dbg("bad request: missing message");
    echo json_encode($err);
    exit;
}

if (empty($GEMINI_KEY)) {
    http_response_code(500);
    $err = ['error' => 'server misconfiguration: GEMINI_API_KEY missing'];
    dbg("GEMINI_API_KEY missing");
    echo json_encode($err);
    exit;
}

$message = trim($input['message']);
dbg("user ({$_SESSION['user_id']}) message: " . $message);

// Manage session history (small)
if (!isset($_SESSION['gemini_chat_history'])) $_SESSION['gemini_chat_history'] = [];
if (!isset($_SESSION['gemini_chat_history'][$_SESSION['user_id']])) {
    $_SESSION['gemini_chat_history'][$_SESSION['user_id']] = [
        // keep this internal "system" prompt; we'll map it to 'user' for Gemini
        ['role' => 'system', 'text' => 'You are a concise LMS assistant. Answer briefly and politely.']
    ];
}
array_push($_SESSION['gemini_chat_history'][$_SESSION['user_id']], ['role' => 'user', 'text' => $message]);

// Trim history to avoid large payloads
$maxTurns = 12;
$hist = &$_SESSION['gemini_chat_history'][$_SESSION['user_id']];
if (count($hist) > $maxTurns) {
    $system = array_shift($hist);
    while (count($hist) > $maxTurns - 1) array_shift($hist);
    array_unshift($hist, $system);
}

// Build contents for Gemini: map internal roles to 'user' or 'model'
$model = 'gemini-2.5-flash'; // change to model available to your key if needed
$endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

$contents = [];
foreach ($hist as $m) {
    if ($m['role'] === 'assistant') {
        $role = 'model';
    } else {
        // both 'system' and 'user' become 'user' for Gemini REST.
        $role = 'user';
    }
    $parts_text = $m['text'] ?? '';
    $contents[] = ['role' => $role, 'parts' => [['text' => $parts_text]]];
}

$post = json_encode(['contents' => $contents]);
dbg("POST to Gemini endpoint: {$endpoint}");
dbg("POST payload: " . $post);

// cURL call to Gemini REST
$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    "x-goog-api-key: {$GEMINI_KEY}"
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

dbg("HTTP code: {$httpCode}");
if ($curlErr) dbg("cURL error: " . $curlErr);
dbg("Raw response: " . $response);

// Attempt to decode JSON
$respJson = json_decode($response, true);

// Handle non-2xx
if ($httpCode < 200 || $httpCode >= 300) {
    http_response_code(502);
    $err = ['error' => 'Gemini API call failed', 'http_code' => $httpCode, 'body' => $respJson ?: $response, 'curl_error' => $curlErr];
    dbg("Gemini API error: " . json_encode($err));
    echo json_encode($err);
    exit;
}

// ------------------- Robust extraction of assistant text -------------------
$assistantText = null;

// 1) candidates -> content is object with parts
if (!empty($respJson['candidates'][0]['content']['parts'][0]['text'])) {
    $assistantText = $respJson['candidates'][0]['content']['parts'][0]['text'];
}

// 2) candidates -> content as array
elseif (!empty($respJson['candidates'][0]['content'][0]['parts'][0]['text'])) {
    $assistantText = $respJson['candidates'][0]['content'][0]['parts'][0]['text'];
}

// 3) output -> content -> text (alternative)
elseif (!empty($respJson['output'][0]['content'][0]['text'])) {
    $assistantText = $respJson['output'][0]['content'][0]['text'];
}

// 4) fallback: search candidates for any parts[].text
else {
    if (!empty($respJson['candidates']) && is_array($respJson['candidates'])) {
        foreach ($respJson['candidates'] as $cand) {
            if (!empty($cand['content'])) {
                $cont = $cand['content'];
                if (isset($cont['parts']) && is_array($cont['parts']) && !empty($cont['parts'][0]['text'])) {
                    $assistantText = $cont['parts'][0]['text'];
                    break;
                } elseif (is_array($cont) && !empty($cont[0]['parts'][0]['text'])) {
                    $assistantText = $cont[0]['parts'][0]['text'];
                    break;
                }
            }
            if (!empty($cand['text'])) { $assistantText = $cand['text']; break; }
        }
    }
}

// If still empty, return debug info
if (!$assistantText) {
    dbg("No assistant text found in response - full JSON: " . json_encode($respJson));
    http_response_code(502);
    echo json_encode(['error' => 'No assistant text in Gemini response', 'raw' => $respJson ?: $response]);
    exit;
}

// Save assistant into session history
array_push($_SESSION['gemini_chat_history'][$_SESSION['user_id']], ['role' => 'assistant', 'text' => $assistantText]);

// Return reply
header('Content-Type: application/json');
echo json_encode(['reply' => $assistantText]);

dbg("Reply sent: " . substr($assistantText, 0, 200));
exit;
