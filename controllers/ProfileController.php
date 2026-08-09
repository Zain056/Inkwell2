<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/UserModel.php';

class ProfileController {
    private $userModel;

    // Allowed avatar MIME types
    private const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    private const MAX_AVATAR_SIZE = 5 * 1024 * 1024; // 5 MB

    public function __construct() {
        $db = Database::getConnection();
        $this->userModel = new UserModel($db);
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
    //  PUBLIC PROFILE  (view any author's page)
    // -------------------------------------------------------
    public function show() {
        $this->requireLogin();

        $profileUserId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$profileUserId) {
            // Default to own profile
            $profileUserId = $_SESSION['user_id'];
        }

        $profileUser = $this->userModel->getUserById($profileUserId);
        if (!$profileUser) {
            header("Location: index.php?action=dashboard");
            exit();
        }

        // Fetch author stats and their published stories
        require_once __DIR__ . '/../models/StoryModel.php';
        $storyModel = new StoryModel(Database::getConnection());
        $authorStories = $storyModel->getPublicStoriesByUser($profileUserId);
        $stats         = $this->userModel->getAuthorStats($profileUserId);
        $isOwnProfile  = ($profileUserId == $_SESSION['user_id']);

        require_once __DIR__ . '/../views/profile.php';
    }

    // -------------------------------------------------------
    //  EDIT PROFILE (GET = form, POST = save)
    // -------------------------------------------------------
    public function edit() {
        $this->requireLogin();
        $message  = '';
        $success  = false;
        $pwStatus = '';

        // Re-generate CSRF if not set
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $user = $this->userModel->getUserById($_SESSION['user_id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();

            $action = $_POST['form_action'] ?? 'profile';

            // ── Change password ──────────────────────────────────
            if ($action === 'password') {
                $oldPw   = $_POST['old_password']     ?? '';
                $newPw   = $_POST['new_password']     ?? '';
                $confirm = $_POST['confirm_password'] ?? '';

                if (empty($oldPw) || empty($newPw) || empty($confirm)) {
                    $pwStatus = "All password fields are required.";
                } elseif ($newPw !== $confirm) {
                    $pwStatus = "New passwords do not match.";
                } elseif (
                    strlen($newPw) < 8 ||
                    !preg_match('#[0-9]#', $newPw) ||
                    !preg_match('#[A-Z]#', $newPw) ||
                    !preg_match('#[a-z]#', $newPw) ||
                    !preg_match('#[\W]#', $newPw)
                ) {
                    $pwStatus = "Password must be 8+ chars with uppercase, number, and symbol.";
                } else {
                    $hashed = password_hash($newPw, PASSWORD_BCRYPT);
                    $result = $this->userModel->changePassword($_SESSION['user_id'], $oldPw, $hashed);
                    if ($result === 'wrong_old')   $pwStatus = "Your current password is incorrect.";
                    elseif ($result)               $pwStatus = "✓ Password updated successfully.";
                    else                           $pwStatus = "Failed to update password. Try again.";
                }
            }

            // ── Avatar upload ────────────────────────────────────
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $file     = $_FILES['avatar'];
                $mimeType = mime_content_type($file['tmp_name']);

                if (!in_array($mimeType, self::ALLOWED_TYPES)) {
                    $message = "Avatar must be a JPG, PNG, WebP, or GIF image.";
                } elseif ($file['size'] > self::MAX_AVATAR_SIZE) {
                    $message = "Avatar must be under 5 MB.";
                } else {
                    $ext        = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename   = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . strtolower($ext);
                    $uploadPath = __DIR__ . '/../uploads/avatars/' . $filename;

                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        // Delete old avatar file if it exists
                        if ($user['avatar'] && file_exists(__DIR__ . '/../uploads/avatars/' . $user['avatar'])) {
                            @unlink(__DIR__ . '/../uploads/avatars/' . $user['avatar']);
                        }
                        $this->userModel->updateAvatar($_SESSION['user_id'], $filename);
                        $_SESSION['user_avatar'] = $filename;
                        $user['avatar']          = $filename;
                        $success = true;
                    } else {
                        $message = "Failed to upload avatar. Check folder permissions.";
                    }
                }
            }

            // ── Profile fields ────────────────────────────────────
            if ($action === 'profile') {
                $name     = htmlspecialchars(trim($_POST['name']     ?? ''), ENT_QUOTES, 'UTF-8');
                $bio      = htmlspecialchars(trim($_POST['bio']      ?? ''), ENT_QUOTES, 'UTF-8');
                $location = htmlspecialchars(trim($_POST['location'] ?? ''), ENT_QUOTES, 'UTF-8');
                $website  = filter_var(trim($_POST['website'] ?? ''), FILTER_SANITIZE_URL);

                if (empty($name)) {
                    $message = "Pen name cannot be empty.";
                } elseif ($website && !filter_var($website, FILTER_VALIDATE_URL)) {
                    $message = "Please enter a valid website URL (include https://).";
                } else {
                    if ($this->userModel->updateProfile($_SESSION['user_id'], $name, $bio, $location, $website)) {
                        $_SESSION['user_name'] = $name;
                        $user['name']     = $name;
                        $user['bio']      = $bio;
                        $user['location'] = $location;
                        $user['website']  = $website;
                        $success = true;
                        if (empty($message)) $message = "Profile updated successfully!";
                    } else {
                        $message = "Failed to update profile. Please try again.";
                    }
                }
            }
        }

        require_once __DIR__ . '/../views/edit_profile.php';
    }
}
?>
