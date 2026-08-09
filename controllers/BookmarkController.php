<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/BookmarkModel.php';

class BookmarkController {
    private $bookmarkModel;

    public function __construct() {
        $db = Database::getConnection();
        $this->bookmarkModel = new BookmarkModel($db);
    }

    private function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Not logged in']); exit();
        }
    }

    // AJAX POST — save bookmark
    public function save() {
        header('Content-Type: application/json');
        $this->requireLogin();

        $storyId   = filter_var($_POST['story_id']   ?? 0, FILTER_VALIDATE_INT);
        $scrollPct = filter_var($_POST['scroll_pct'] ?? 0, FILTER_VALIDATE_FLOAT);

        // Basic CSRF check (sendBeacon sends FormData)
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            echo json_encode(['error' => 'Invalid token']); exit();
        }

        if (!$storyId || $scrollPct === false) {
            echo json_encode(['error' => 'Invalid data']); exit();
        }

        $scrollPct = max(0, min(100, (float)$scrollPct));
        $ok = $this->bookmarkModel->upsertBookmark($_SESSION['user_id'], $storyId, $scrollPct);
        echo json_encode(['success' => $ok]);
        exit();
    }

    // AJAX GET — get saved bookmark
    public function get() {
        header('Content-Type: application/json');
        $this->requireLogin();

        $storyId = filter_input(INPUT_GET, 'story_id', FILTER_VALIDATE_INT);
        if (!$storyId) {
            echo json_encode(['scroll_pct' => 0]); exit();
        }

        $bookmark = $this->bookmarkModel->getBookmark($_SESSION['user_id'], $storyId);
        echo json_encode(['scroll_pct' => $bookmark ? (float)$bookmark['scroll_pct'] : 0]);
        exit();
    }
}
?>
