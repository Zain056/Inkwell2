<?php
/**
 * Inkwell2 - Gemini AI Proxy Endpoint
 * Secure server-side proxy for Google Gemini API requests.
 */

header('Content-Type: application/json; charset=utf-8');

// 10. Security: Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Only POST requests are accepted.'
    ]);
    exit;
}

// Start session if not active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Parse request payload (supports standard POST data and JSON input)
$input = $_POST;
if (empty($input)) {
    $rawInput = file_get_contents('php://input');
    if ($rawInput) {
        $jsonInput = json_decode($rawInput, true);
        if (is_array($jsonInput)) {
            $input = $jsonInput;
        }
    }
}

// 10. Security: Validate CSRF token from session
$sessionCsrf = $_SESSION['csrf_token'] ?? $_SESSION['token'] ?? null;
if ($sessionCsrf !== null) {
    $providedCsrf = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($providedCsrf) || !hash_equals($sessionCsrf, $providedCsrf)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid CSRF token'
        ]);
        exit;
    }
}

// 3. Rate limiting: Max 10 requests per session per minute
$currentTime = time();
if (!isset($_SESSION['ai_request_timestamps']) || !is_array($_SESSION['ai_request_timestamps'])) {
    $_SESSION['ai_request_timestamps'] = [];
}

// Filter timestamps from the last 60 seconds
$_SESSION['ai_request_timestamps'] = array_filter(
    $_SESSION['ai_request_timestamps'],
    function ($timestamp) use ($currentTime) {
        return ($currentTime - $timestamp) < 60;
    }
);

if (count($_SESSION['ai_request_timestamps']) >= 10) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'error' => 'rate_limit',
        'message' => 'Rate limit exceeded. Maximum 10 requests per minute.'
    ]);
    exit;
}

// Record current request timestamp
$_SESSION['ai_request_timestamps'][] = $currentTime;

// 1. Load GEMINI_API_KEY from .env file manually
$env = [];
$envFilePath = __DIR__ . '/../.env';
if (file_exists($envFilePath)) {
    foreach (file($envFilePath) as $line) {
        $line = trim($line);
        if (!$line || str_starts_with($line, ';') || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        }
    }
}

$apiKey = $env['GEMINI_API_KEY'] ?? $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?? '';

// 7. Return error if API key is not configured
if (empty($apiKey)) {
    echo json_encode([
        'success' => false,
        'error' => 'no_key',
        'message' => 'AI features not configured'
    ]);
    exit;
}

// 2. Accept POST parameters: action, content, prompt
$action = trim($input['action'] ?? '');
$content = trim($input['content'] ?? '');
$customPrompt = trim($input['prompt'] ?? '');

if (empty($action)) {
    echo json_encode([
        'success' => false,
        'error' => 'Action parameter is required'
    ]);
    exit;
}

// Build specific user prompt according to action
$userPrompt = '';

switch ($action) {
    case 'summarize':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for summarize action']);
            exit;
        }
        $userPrompt = "Summarize the following story in 3-4 concise sentences:\n\n" . $content;
        break;

    case 'analyze_style':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for analyze_style action']);
            exit;
        }
        $userPrompt = "Analyze the writing style of the following story text. Focus on perspective/point of view, tone, pacing, mood, and literary devices used:\n\n" . $content;
        break;

    case 'quiz':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for quiz action']);
            exit;
        }
        $userPrompt = "Generate 3 multiple-choice comprehension questions based on the following story. For each question, provide 4 options (A, B, C, D) and clearly indicate the correct answer:\n\n" . $content;
        break;

    case 'next_read':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for next_read action']);
            exit;
        }
        $userPrompt = "Based on the themes, genre, tone, and character dynamics of the following story, suggest what types of stories or books the reader should read next, and briefly explain why:\n\n" . $content;
        break;

    case 'continue':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for continue action']);
            exit;
        }
        $userPrompt = "Continue the following story seamlessly from where it left off. Write approximately 200 words that match the existing writing style, tone, and narrative voice:\n\n" . $content;
        break;

    case 'improve':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for improve action']);
            exit;
        }
        $userPrompt = "Improve and polish the following text. Enhance vocabulary, sentence structure, flow, and readability while preserving the author's original message and voice:\n\n" . $content;
        break;

    case 'plot_holes':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for plot_holes action']);
            exit;
        }
        $userPrompt = "Examine the following story content for potential plot holes, logical inconsistencies, timeline errors, or unaddressed character motivations:\n\n" . $content;
        break;

    case 'chapter_title':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for chapter_title action']);
            exit;
        }
        $userPrompt = "Suggest 5 creative, compelling chapter titles based on the following content:\n\n" . $content;
        break;

    case 'dialogue':
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Story content is required for dialogue action']);
            exit;
        }
        $userPrompt = "Generate natural, engaging dialogue for the characters or scene described in the following text:\n\n" . $content;
        break;

    case 'custom':
        if (empty($customPrompt)) {
            echo json_encode(['success' => false, 'error' => 'Custom prompt is required for custom action']);
            exit;
        }
        if (!empty($content)) {
            $userPrompt = $customPrompt . "\n\nStory Content:\n" . $content;
        } else {
            $userPrompt = $customPrompt;
        }
        break;

    default:
        echo json_encode([
            'success' => false,
            'error' => "Unsupported action: '$action'"
        ]);
        exit;
}

// 8. System Context
$systemContext = 'You are a literary AI assistant for Inkwell, a creative writing platform. You help authors and readers analyze, improve, continue, and engage with literary works.';

// 5. Build request payload for Gemini 1.5 Flash API
$requestBody = [
    'system_instruction' => [
        'parts' => [
            ['text' => $systemContext]
        ]
    ],
    'contents' => [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $userPrompt]
            ]
        ]
    ]
];

// Gemini API endpoint URL
$endpointUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($apiKey);

// 9. Execute request via cURL with error handling
$ch = curl_init($endpointUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$response = curl_exec($ch);
$curlErrno = curl_errno($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Handle network or cURL errors
if ($curlErrno !== 0) {
    echo json_encode([
        'success' => false,
        'error' => "Network request to Gemini API failed: $curlError"
    ]);
    exit;
}

// Parse Gemini API JSON response
$responseData = json_decode($response, true);

if ($httpCode !== 200) {
    $apiErrorMessage = $responseData['error']['message'] ?? "HTTP error status code $httpCode";
    echo json_encode([
        'success' => false,
        'error' => "Gemini API error: $apiErrorMessage"
    ]);
    exit;
}

// 6. Extract generated result text
$resultText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? null;

if ($resultText !== null && $resultText !== '') {
    echo json_encode([
        'success' => true,
        'result' => $resultText
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'No response content returned by Gemini API'
    ]);
}
