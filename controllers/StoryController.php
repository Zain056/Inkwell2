<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/StoryModel.php';
require_once __DIR__ . '/../models/CommentModel.php';

class StoryController {
    private $storyModel;
    private $commentModel;

    public function __construct() {
        $db = Database::getConnection();
        $this->storyModel   = new StoryModel($db);
        $this->commentModel = new CommentModel($db);
    }

    private function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit();
        }
    }

    private function validateCsrf() {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die("Security Alert: CSRF Token Validation Failed!");
        }
    }

    private function allowedTags() {
        return '<p><br><b><i><strong><em><ul><li><ol><h1><h2><h3><h4><blockquote><a><img>';
    }

    // ── Cover image upload helper ─────────────────────
    private const ALLOWED_COVER_TYPES = ['image/jpeg','image/png','image/webp'];
    private const MAX_COVER_SIZE      = 5 * 1024 * 1024;
    private const ALLOWED_MUSIC_TYPES = ['audio/mpeg','audio/ogg','audio/wav','audio/mp3'];
    private const MAX_MUSIC_SIZE      = 20 * 1024 * 1024; // 20MB
    private const ALLOWED_VIDEO_TYPES = ['video/mp4','video/webm','video/quicktime'];
    private const MAX_VIDEO_SIZE      = 50 * 1024 * 1024; // 50MB

    private function handleCoverUpload($fileKey, $oldFilename = null) {
        if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES[$fileKey];
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_COVER_TYPES) || $file['size'] > self::MAX_COVER_SIZE) {
            return null;
        }
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name = 'cover_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $dest = __DIR__ . '/../uploads/covers/' . $name;

        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            if ($oldFilename) @unlink(__DIR__ . '/../uploads/covers/' . $oldFilename);
            return $name;
        }
        return null;
    }

    private function handleMusicUpload(string $fileKey, ?string $oldFilename = null): ?string {
        if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES[$fileKey];
        $mime = mime_content_type($file['tmp_name']);
        // Accept common audio types
        $allowed = ['audio/mpeg','audio/ogg','audio/wav','audio/mp3','audio/x-wav','audio/x-mpeg'];
        if (!in_array($mime, $allowed) || $file['size'] > self::MAX_MUSIC_SIZE) {
            return null;
        }
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name = 'music_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $dest = __DIR__ . '/../uploads/music/' . $name;
        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            if ($oldFilename) @unlink(__DIR__ . '/../uploads/music/' . $oldFilename);
            return $name;
        }
        return null;
    }

    private function handleVideoUpload(string $fileKey, ?string $oldFilename = null): ?string {
        if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES[$fileKey];
        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['video/mp4','video/webm','video/quicktime','video/x-mp4','video/x-m4v'];
        if (!in_array($mime, $allowed) || $file['size'] > self::MAX_VIDEO_SIZE) {
            return null;
        }
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name = 'video_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $dest = __DIR__ . '/../uploads/videos/' . $name;
        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            if ($oldFilename) @unlink(__DIR__ . '/../uploads/videos/' . $oldFilename);
            return $name;
        }
        return null;
    }

    // ── DASHBOARD ─────────────────────────────────────
    public function dashboard() {
        $this->requireLogin();
        $genres  = $this->storyModel->getAllGenres();
        $stories = $this->storyModel->getPublicStories();
        require_once __DIR__ . '/../views/dashboard.php';
    }

    // ── AJAX API — JSON feed ──────────────────────────
    public function apiGetStories() {
        header('Content-Type: application/json');
        $genreId     = isset($_GET['genre_id']) ? filter_var($_GET['genre_id'], FILTER_VALIDATE_INT) : null;
        $searchQuery = isset($_GET['search'])   ? htmlspecialchars(trim($_GET['search']), ENT_QUOTES, 'UTF-8') : null;
        echo json_encode($this->storyModel->getPublicStories($genreId, $searchQuery));
        exit();
    }

    // ── VIEW STORY ────────────────────────────────────
    public function viewStory() {
        $this->requireLogin();
        $id    = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $story = $id ? $this->storyModel->getStoryById($id) : null;

        if (!$story || ($story['status'] === 'draft' && $story['user_id'] != $_SESSION['user_id'])) {
            header("Location: index.php?action=dashboard");
            exit();
        }

        // Increment view count (silent fail if column not yet migrated)
        $this->storyModel->incrementViews($id);

        $comments       = $this->commentModel->getCommentsByStory($id);
        $ratingData     = $this->storyModel->getAvgRating($id);
        $userRating     = $this->storyModel->getUserRating($id, $_SESSION['user_id']);
        $relatedStories = $this->storyModel->getRelatedStories($id, $story['genre_id'], 3);

        require_once __DIR__ . '/../views/view_story.php';
    }

    // ── CREATE ────────────────────────────────────────
    public function create() {
        $this->requireLogin();
        $genres  = $this->storyModel->getAllGenres();
        $message = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();

            $title    = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
            $genre_id = filter_var($_POST['genre_id'] ?? 0, FILTER_VALIDATE_INT);
            $status   = in_array($_POST['status'] ?? '', ['draft','published']) ? $_POST['status'] : 'draft';
            $content  = strip_tags($_POST['content'] ?? '', $this->allowedTags());
            $cover    = $this->handleCoverUpload('cover_image');
            $music           = $this->handleMusicUpload('music_file');
            $musicStartPage  = max(1, (int)($_POST['music_start_page'] ?? 1));
            $musicEndPage    = !empty($_POST['music_end_page']) ? max(1, (int)$_POST['music_end_page']) : null;
            $video           = $this->handleVideoUpload('video_file');
            $videoPage       = max(1, (int)($_POST['video_page'] ?? 1));

            if (empty($title) || empty($content) || !$genre_id) {
                $message = "Title, genre, and story content are required.";
            } elseif ($this->storyModel->createStory($_SESSION['user_id'], $genre_id, $title, $content, $status, $cover, $music, $musicStartPage, $musicEndPage, $video, $videoPage)) {
                header("Location: index.php?action=dashboard&success=story_saved");
                exit();
            } else {
                $message = "Failed to save story. Please try again.";
            }
        }
        require_once __DIR__ . '/../views/create_story.php';
    }

    // ── EDIT ──────────────────────────────────────────
    public function edit() {
        $this->requireLogin();
        $id      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $story   = $id ? $this->storyModel->getStoryById($id) : null;
        $genres  = $this->storyModel->getAllGenres();
        $message = '';

        if (!$story || $story['user_id'] != $_SESSION['user_id']) {
            die("Security Alert: Unauthorized access!");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $title    = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
            $genre_id = filter_var($_POST['genre_id'] ?? 0, FILTER_VALIDATE_INT);
            $status   = in_array($_POST['status'] ?? '', ['draft','published']) ? $_POST['status'] : 'draft';
            $content  = strip_tags($_POST['content'] ?? '', $this->allowedTags());
            $cover    = $this->handleCoverUpload('cover_image', $story['cover_image'] ?? null);
            $music          = $this->handleMusicUpload('music_file', $story['music_file'] ?? null) ?? ($story['music_file'] ?? null);
            $musicStartPage = max(1, (int)($_POST['music_start_page'] ?? $story['music_start_page'] ?? 1));
            $musicEndPage   = !empty($_POST['music_end_page']) ? max(1,(int)$_POST['music_end_page']) : ($story['music_end_page'] ?? null);
            $video          = $this->handleVideoUpload('video_file', $story['video_file'] ?? null) ?? ($story['video_file'] ?? null);
            $videoPage      = max(1, (int)($_POST['video_page'] ?? $story['video_page'] ?? 1));

            if ($this->storyModel->updateStory($id, $_SESSION['user_id'], $genre_id, $title, $content, $status, $cover, $music, $musicStartPage, $musicEndPage, $video, $videoPage)) {
                header("Location: index.php?action=my_stories&success=updated");
                exit();
            } else {
                $message = "Failed to update. Please try again.";
            }
        }
        require_once __DIR__ . '/../views/edit_story.php';
    }

    // ── DELETE ────────────────────────────────────────
    public function delete() {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $id    = filter_var($_POST['story_id'], FILTER_VALIDATE_INT);
            $story = $this->storyModel->getStoryById($id);
            if ($story && $story['user_id'] == $_SESSION['user_id']) {
                // Delete cover file if exists
                $cover = $story['cover_image'] ?? null;
                if ($cover) @unlink(__DIR__ . '/../uploads/covers/' . $cover);
                $this->storyModel->deleteStory($id, $_SESSION['user_id']);
            }
        }
        header("Location: index.php?action=my_stories&success=deleted");
        exit();
    }

    // ── MY STORIES ────────────────────────────────────
    public function myStories() {
        $this->requireLogin();
        $stories = $this->storyModel->getUserStories($_SESSION['user_id']);
        require_once __DIR__ . '/../views/my_stories.php';
    }

    // ── RATE STORY — AJAX ─────────────────────────────
    public function rateStory() {
        header('Content-Type: application/json');
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Method not allowed']); exit();
        }
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            echo json_encode(['error' => 'Invalid CSRF token']); exit();
        }

        $storyId = filter_var($_POST['story_id'] ?? 0, FILTER_VALIDATE_INT);
        $score   = filter_var($_POST['score']    ?? 0, FILTER_VALIDATE_INT);

        if (!$storyId || !$score || $score < 1 || $score > 5) {
            echo json_encode(['error' => 'Invalid data']); exit();
        }

        $this->storyModel->upsertRating($storyId, $_SESSION['user_id'], $score);
        $data = $this->storyModel->getAvgRating($storyId);

        echo json_encode([
            'success' => true,
            'avg'     => round((float)$data['avg_rating'], 1),
            'count'   => (int)$data['rating_count'],
        ]);
        exit();
    }
}
?>
