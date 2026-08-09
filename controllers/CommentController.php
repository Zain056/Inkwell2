<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/CommentModel.php';

class CommentController {
    private $commentModel;

    public function __construct() {
        $db = Database::getConnection();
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

    // -------------------------------------------------------
    //  ADD COMMENT
    // -------------------------------------------------------
    public function add() {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=dashboard");
            exit();
        }

        $this->validateCsrf();

        $storyId = filter_var($_POST['story_id'], FILTER_VALIDATE_INT);
        $content = htmlspecialchars(trim($_POST['content']), ENT_QUOTES, 'UTF-8');

        if ($storyId && !empty($content)) {
            $this->commentModel->addComment($storyId, $_SESSION['user_id'], $content);
        }

        // Redirect back to the story
        header("Location: index.php?action=view_story&id={$storyId}#comments");
        exit();
    }

    // -------------------------------------------------------
    //  DELETE COMMENT (own only — enforced in SQL too)
    // -------------------------------------------------------
    public function delete() {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=dashboard");
            exit();
        }

        $this->validateCsrf();

        $commentId = filter_var($_POST['comment_id'], FILTER_VALIDATE_INT);
        $storyId   = filter_var($_POST['story_id'],   FILTER_VALIDATE_INT);

        if ($commentId) {
            $this->commentModel->deleteComment($commentId, $_SESSION['user_id']);
        }

        header("Location: index.php?action=view_story&id={$storyId}#comments");
        exit();
    }
}
?>
