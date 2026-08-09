<?php
/**
 * ImageController — handles in-story image uploads from the Quill editor.
 * Images are stored in uploads/story_images/ with unique filenames.
 */
class ImageController {
    private const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private const MAX_SIZE      = 5 * 1024 * 1024; // 5 MB
    private const UPLOAD_DIR    = __DIR__ . '/../uploads/story_images/';
    private const PUBLIC_DIR    = 'uploads/story_images/';

    private function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Not authenticated']); exit();
        }
    }

    public function upload() {
        header('Content-Type: application/json');
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Method not allowed']); exit();
        }
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            echo json_encode(['error' => 'Invalid CSRF token']); exit();
        }
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['error' => 'No file received']); exit();
        }

        $file = $_FILES['image'];
        $mime = mime_content_type($file['tmp_name']);

        if (!in_array($mime, self::ALLOWED_TYPES)) {
            echo json_encode(['error' => 'Invalid file type. JPG, PNG, GIF, WebP only.']); exit();
        }
        if ($file['size'] > self::MAX_SIZE) {
            echo json_encode(['error' => 'File too large (max 5 MB).']); exit();
        }

        // Create upload dir if it doesn't exist
        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0755, true);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'img_' . $_SESSION['user_id'] . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = self::UPLOAD_DIR . $filename;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode(['url' => self::PUBLIC_DIR . $filename]);
        } else {
            echo json_encode(['error' => 'Failed to save image. Check folder permissions.']);
        }
        exit();
    }
}
?>
