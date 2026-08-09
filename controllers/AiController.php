<?php
/**
 * AiController.php — v1.0
 * Proxies requests to Google Gemini API.
 * Keeps the API key server-side (never exposed to browser).
 *
 * Actions:
 *   ai_assist  — writing assistance (continue, fix grammar, etc.)
 *   ai_speak   — future: TTS via AI voice
 */
class AiController {

    private function getApiKey(): string {
        // Priority 1: environment variable (Railway, Vercel, etc.)
        $key = getenv('GEMINI_API_KEY');
        if ($key) return $key;

        // Priority 2: .env file
        $envPath = __DIR__ . '/../.env';
        if (file_exists($envPath)) {
            $env = parse_ini_file($envPath);
            $key = $env['GEMINI_API_KEY'] ?? '';
        }
        return $key;
    }

    public function assist(): void {
        // CSRF check
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405); echo json_encode(['error' => 'POST required']); return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            http_response_code(400); echo json_encode(['error' => 'Invalid JSON']); return;
        }

        $apiKey  = $this->getApiKey();
        $action  = $data['action']  ?? 'continue';
        $storyText = trim($data['story']   ?? '');
        $selected  = trim($data['selected'] ?? '');
        $custom    = trim($data['custom']  ?? '');

        // Build the prompt based on action
        switch ($action) {
            case 'continue':
                $prompt = "You are a creative writing assistant for the Inkwell storytelling platform. "
                        . "Continue the following story naturally. Write 1-2 paragraphs that match the tone and style. "
                        . "Do not add any prefix like 'Here is...' — just write the continuation directly.\n\n"
                        . "Story so far:\n" . mb_substr($storyText, -1500);
                break;

            case 'grammar':
                $text = $selected ?: mb_substr($storyText, -800);
                $prompt = "You are a professional editor. Fix the grammar, punctuation, and flow of this text. "
                        . "Keep the same voice and style. Return ONLY the corrected text, nothing else:\n\n" . $text;
                break;

            case 'title':
                $prompt = "You are a creative writing expert. Based on this story excerpt, suggest 5 compelling "
                        . "book titles. Each on its own line, no numbering, no explanations. Just the titles:\n\n"
                        . mb_substr($storyText, 0, 1200);
                break;

            case 'summarize':
                $prompt = "Summarize the following story in 2-3 sentences. Make it intriguing like a book blurb:\n\n"
                        . mb_substr($storyText, 0, 3000);
                break;

            case 'expand':
                $text = $selected ?: mb_substr($storyText, -400);
                $prompt = "Expand and enrich this paragraph with more vivid sensory details, deeper emotion, "
                        . "and stronger imagery. Keep the same voice. Return only the expanded text:\n\n" . $text;
                break;

            case 'custom':
                $prompt = $custom . "\n\nStory context:\n" . mb_substr($storyText, -1000);
                break;

            default:
                $prompt = $custom ?: 'Help me with my story.';
        }

        if (!$apiKey) {
            // Return helpful setup message if no API key
            header('Content-Type: application/json');
            echo json_encode([
                'result' => "⚙️ To enable AI features, add your free Gemini API key to the .env file:\n\n"
                          . "GEMINI_API_KEY=your_key_here\n\n"
                          . "Get a free key at: https://aistudio.google.com/app/apikey",
                'setup_required' => true
            ]);
            return;
        }

        // Call Gemini API
        $url  = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash-latest:generateContent?key=" . urlencode($apiKey);
        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'maxOutputTokens' => 600,
                'temperature'     => 0.85,
                'topP'            => 0.95,
            ]
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => $body,
                'timeout' => 20,
                'ignore_errors' => true,
            ]
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        header('Content-Type: application/json');

        if ($raw === false) {
            echo json_encode(['error' => 'Could not reach Gemini API. Check your internet connection.']);
            return;
        }

        $resp = json_decode($raw, true);
        $text = $resp['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$text) {
            $errMsg = $resp['error']['message'] ?? 'Unexpected response from Gemini API.';
            echo json_encode(['error' => $errMsg]);
            return;
        }

        echo json_encode(['result' => trim($text)]);
    }

    /**
     * proxy() — unified AI action handler for the new reader/editor AI panel
     * Called via index.php?action=ai_proxy (POST)
     * Accepts form data: action, content, selected, prompt, csrf_token
     */
    public function proxy(): void {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'POST required']);
            return;
        }

        // Session rate limiting: max 10 requests per 60 seconds
        if (!isset($_SESSION['ai_rate_log'])) $_SESSION['ai_rate_log'] = [];
        $now = time();
        $_SESSION['ai_rate_log'] = array_filter($_SESSION['ai_rate_log'], fn($t) => ($now - $t) < 60);
        if (count($_SESSION['ai_rate_log']) >= 10) {
            http_response_code(429);
            echo json_encode(['success' => false, 'error' => 'Rate limit exceeded. Please wait a moment.']);
            return;
        }
        $_SESSION['ai_rate_log'][] = $now;

        $apiKey  = $this->getApiKey();
        if (!$apiKey) {
            echo json_encode([
                'success' => false,
                'error'   => 'no_key',
                'message' => 'AI features not configured. Add GEMINI_API_KEY to your .env file.'
            ]);
            return;
        }

        $action   = trim($_POST['action']   ?? 'custom');
        $content  = mb_substr(trim($_POST['content']  ?? ''), 0, 3500);
        $selected = mb_substr(trim($_POST['selected'] ?? ''), 0, 1500);
        $custom   = trim($_POST['prompt']   ?? '');

        $sysPreamble = 'You are a literary AI assistant for Inkwell, a creative writing platform. Be insightful, helpful, and concise. Respond in plain text (no markdown headers).';

        switch ($action) {
            case 'summarize':
                $prompt = $sysPreamble . '\n\nSummarize the following story in 3-4 compelling sentences, like a book blurb:\n\n' . $content;
                break;
            case 'analyze_style':
                $prompt = $sysPreamble . '\n\nAnalyze the writing style of this story. Cover: narrative perspective, tone/mood, sentence rhythm, vocabulary level, key literary devices used, and overall strengths. Be specific with examples:\n\n' . $content;
                break;
            case 'quiz':
                $prompt = $sysPreamble . '\n\nCreate 3 multiple choice questions about this story to test comprehension. Format each as:\nQ: [question]\nA) [option]  B) [option]  C) [option]  D) [option]\nAnswer: [letter]\n\n' . $content;
                break;
            case 'next_read':
                $prompt = $sysPreamble . '\n\nBased on the themes, mood, and style of this story, suggest 3 types of books or stories this reader would enjoy. Be specific about why:\n\n' . $content;
                break;
            case 'continue':
                $prompt = $sysPreamble . '\n\nContinue this story naturally for about 200 words. Match the author\'s voice, tone, and style exactly. Do not add any prefix — just write the continuation:\n\n' . mb_substr($content, -1500);
                break;
            case 'improve':
                $text = $selected ?: mb_substr($content, -600);
                $prompt = $sysPreamble . '\n\nImprove this passage: enhance word choice, flow, sensory details, and emotional impact while preserving the author\'s voice. Return only the improved text:\n\n' . $text;
                break;
            case 'plot_holes':
                $prompt = $sysPreamble . '\n\nReview this story for plot holes, logical inconsistencies, or continuity issues. List each issue and a brief suggestion to fix it:\n\n' . $content;
                break;
            case 'chapter_title':
                $prompt = $sysPreamble . '\n\nSuggest 5 creative chapter titles based on the content and themes of this story. One per line, no numbering:\n\n' . $content;
                break;
            case 'dialogue':
                $prompt = $sysPreamble . '\n\nWrite a natural, character-revealing dialogue scene (8-12 lines) that fits this story. Include brief action beats between lines:\n\n' . mb_substr($content, -1000);
                break;
            case 'custom':
                $prompt = $sysPreamble . '\n\n' . $custom . '\n\nStory context:\n' . mb_substr($content, -1000);
                break;
            default:
                $prompt = $sysPreamble . '\n\nHelp with this story:\n' . mb_substr($content, -1000);
        }

        $url  = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($apiKey);
        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'maxOutputTokens' => 700,
                'temperature'     => 0.85,
                'topP'            => 0.95,
            ]
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => 'Content-Type: application/json',
                'content'       => $body,
                'timeout'       => 25,
                'ignore_errors' => true,
            ]
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            echo json_encode(['success' => false, 'error' => 'Could not reach Gemini API.']);
            return;
        }

        $resp = json_decode($raw, true);
        $text = $resp['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$text) {
            $errMsg = $resp['error']['message'] ?? 'Unexpected API response.';
            echo json_encode(['success' => false, 'error' => $errMsg]);
            return;
        }

        echo json_encode(['success' => true, 'result' => trim($text)]);
    }
}
?>
