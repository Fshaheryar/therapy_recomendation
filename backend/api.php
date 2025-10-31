<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/OpenRouterClient.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/RateLimiter.php';

apply_security_headers();

// Preflight
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Only POST JSON
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST, OPTIONS');
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>'Method not allowed']);
    exit;
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') === false) {
    http_response_code(415);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>'Content-Type must be application/json']);
    exit;
}

// Rate limit (per IP)
$limiter = new RateLimiter();
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$limiter->assertAllowed($ip);

// Parse JSON input
$raw = file_get_contents('php://input') ?: '';
$input = json_decode($raw, true);
if (!is_array($input)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>'Invalid JSON']);
    exit;
}

// Validate
try {
    $payload = Validator::validatePayload($input);
} catch (\InvalidArgumentException $e) {
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
    exit;
}

// === Read settings (now prefer hardcoded from config.php) ===
$OPENROUTER_API_KEY = get_openrouter_api_key();
$OPENROUTER_MODEL   = get_openrouter_model();
$APP_ENV            = get_app_env();

if (!$OPENROUTER_API_KEY) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>'Server not configured with OpenRouter API key']);
    exit;
}

// Build messages
$system = <<<SYS
You are a clinical decision support assistant for a mental-health triage demo. You must reply with a single, RFC8259-compliant JSON object ONLY, matching this schema:
{
  "therapy_recommendation": "string, concise e.g., 'Individual CBT' or 'Group Support'",
  "risk_level": "Low | Moderate | High",
  "rationale": "string, max 120 words, plain text",
  "key_factors": ["string", ... 3 to 6 items],
  "follow_up_actions": ["string", ... 3 to 6 items]
}
Constraints:
- Consider the inputs: age, gender, primary_diagnosis, and totals for WHO-5 (0–100), GAD-2 (0–6), PHQ-2 (0–6), PSS-4 (0–16).
- Be conservative and human-centered. This is NOT medical advice; it is a demo prioritizing safety signals.
- Keep outputs neutral and non-stigmatizing.
- STRICT: Output JSON only. No markdown, no prose outside the JSON.
SYS;

$userContent = [
    'age' => $payload['age'],
    'gender' => $payload['gender'],
    'primary_diagnosis' => $payload['primary_diagnosis'],
    'scores' => $payload['scores'],
];

$messages = [
    ['role' => 'system', 'content' => $system],
    ['role' => 'user', 'content' => json_encode($userContent, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)],
];

$client = new OpenRouterClient($OPENROUTER_API_KEY, $OPENROUTER_MODEL);

// Try with response_format JSON; fallback if unsupported
try {
    $response = $client->complete($messages, ['type' => 'json_object']);
} catch (\RuntimeException $e) {
    $response = $client->complete($messages, null);
}

// Parse assistant content
try {
    $choices = $response['choices'] ?? [];
    $content = $choices[0]['message']['content'] ?? null;
    if (!is_string($content) || $content === '') {
        throw new \RuntimeException('Empty model content');
    }
    $modelJson = json_decode($content, true);
    if (!is_array($modelJson)) {
        throw new \RuntimeException('Non-JSON content from model');
    }
    foreach (['therapy_recommendation','risk_level','rationale','key_factors','follow_up_actions'] as $k) {
        if (!array_key_exists($k, $modelJson)) {
            throw new \RuntimeException("Missing key: $k");
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['ok'=>true, 'data'=>$modelJson], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    if (($APP_ENV ?? 'development') === 'development') {
        error_log('Model parse error: ' . $e->getMessage());
    }
    http_response_code(502);
    header('Content-Type: application/json');
    echo json_encode(['ok'=>false, 'error'=>'Bad model output']);
}
