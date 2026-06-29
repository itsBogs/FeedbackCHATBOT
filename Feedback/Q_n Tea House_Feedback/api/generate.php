<?php
// Server-side proxy to call Google Generative Language (Gemini) API
// Keeps the API key on the server instead of exposing it to the browser.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$message = trim($body['message'] ?? '');

if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => 'No message provided']);
    exit;
}

$cfg = @include __DIR__ . '/config.php';
if (!is_array($cfg)) $cfg = [];
$apiKey = $cfg['GEMINI_API_KEY'] ?? '';
$model = $cfg['MODEL'] ?? 'gemini-1.5';
$timeout = intval($cfg['TIMEOUT'] ?? 10);

if (!$apiKey || $apiKey === 'AIzaSyAFeHIHyIHHSbWqTc7oz-CIglTjARnC9tw') {
    http_response_code(500);
    echo json_encode(['error' => 'API key not configured on server. Edit api/config.php to add your key.']);
    exit;
}

// Build system prompt + user message
$system = "You are the AI Assistant for Q'n Tea House. Be concise and helpful. Use emojis where appropriate.";
$payload = [
    'contents' => [[
        'parts' => [[ 'text' => $system . "\n\nUser Question: " . $message ]]
    ]]
];

$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
curl_setopt($ch, CURLOPT_TIMEOUT, $timeout + 5);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$resp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($resp === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Network error when contacting AI provider', 'details' => $curlErr]);
    exit;
}

$data = json_decode($resp, true);
if ($httpCode >= 400 || !is_array($data)) {
    http_response_code(502);
    echo json_encode(['error' => 'AI provider returned error', 'http_code' => $httpCode, 'response' => $data]);
    exit;
}

$text = '';
if (!empty($data['candidates']) && is_array($data['candidates'])) {
    $first = $data['candidates'][0] ?? null;
    if ($first && isset($first['content']['parts'][0]['text'])) {
        $text = $first['content']['parts'][0]['text'];
    }
}

if ($text === '') {
    // fallback generic message
    $text = "I couldn't come up with a response just now. Please try again.";
}

echo json_encode(['text' => $text, 'raw' => $data]);
