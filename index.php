<?php
session_start();

header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/StoryController.php';
require_once __DIR__ . '/controllers/CommentController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/BookmarkController.php';
require_once __DIR__ . '/controllers/ImageController.php';
require_once __DIR__ . '/controllers/AiController.php';

$action = isset($_GET['action']) ? trim($_GET['action']) : 'dashboard';

switch ($action) {

    // --- Auth ---
    case 'register':      (new UserController())->register();           break;
    case 'login':         (new UserController())->login();              break;
    case 'logout':        (new UserController())->logout();             break;

    // --- Stories ---
    case 'dashboard':     (new StoryController())->dashboard();         break;
    case 'api_stories':   (new StoryController())->apiGetStories();     break;
    case 'view_story':    (new StoryController())->viewStory();         break;
    case 'create_story':  (new StoryController())->create();            break;
    case 'edit_story':    (new StoryController())->edit();              break;
    case 'delete_story':  (new StoryController())->delete();            break;
    case 'my_stories':    (new StoryController())->myStories();         break;
    case 'rate_story':    (new StoryController())->rateStory();         break;

    // --- Comments ---
    case 'add_comment':   (new CommentController())->add();             break;
    case 'delete_comment':(new CommentController())->delete();          break;

    // --- Profile ---
    case 'profile':       (new ProfileController())->show();            break;
    case 'edit_profile':  (new ProfileController())->edit();            break;

    // --- Bookmarks (AJAX) ---
    case 'save_bookmark': (new BookmarkController())->save();           break;
    case 'get_bookmark':  (new BookmarkController())->get();            break;

    // --- Image upload (AJAX, Quill editor) ---
    case 'upload_story_image': (new ImageController())->upload();       break;

    // --- AI Proxy (Gemini API) ---
    case 'ai_proxy':      (new AiController())->proxy();               break;
    case 'ai_assist':     (new AiController())->assist();              break;

    // --- Fallback ---
    default:              (new UserController())->login();              break;
}
?>
