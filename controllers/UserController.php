<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/UserModel.php';

class UserController {
    private $userModel;

    public function __construct() {
        $db = Database::getConnection();
        $this->userModel = new UserModel($db);
    }

    // -------------------------------------------------------
    //  REGISTER
    // -------------------------------------------------------
    public function register() {
        $message = '';

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                die("Security Alert: CSRF Token Validation Failed!");
            }

            $name     = htmlspecialchars(trim($_POST['name']),  ENT_QUOTES, 'UTF-8');
            $email    = trim($_POST['email']);
            $password = $_POST['password'];

            if (empty($name) || empty($email) || empty($password)) {
                $message = "All fields are required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = "Please enter a valid email address.";
            } elseif (
                strlen($password) < 8 ||
                !preg_match("#[0-9]+#", $password) ||
                !preg_match("#[A-Z]+#", $password) ||
                !preg_match("#[a-z]+#", $password) ||
                !preg_match("#[\W]+#", $password)
            ) {
                $message = "Password must be 8+ characters with at least one uppercase letter, number, and symbol.";
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $result = $this->userModel->registerUser($name, $email, $hashed);

                if ($result === true) {
                    header("Location: index.php?action=login&success=registered");
                    exit();
                } elseif ($result === 'email_exists') {
                    $message = "That email is already in use.";
                } else {
                    $message = "Registration failed. Please try again.";
                }
            }
        }

        require_once __DIR__ . '/../views/register.php';
    }

    // -------------------------------------------------------
    //  LOGIN
    // -------------------------------------------------------
    public function login() {
        $message = '';

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                die("Security Alert: CSRF Token Validation Failed!");
            }

            $email    = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'];
            $user     = $this->userModel->getUserByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true); // Prevent session fixation
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header("Location: index.php?action=dashboard");
                exit();
            } else {
                $message = "Invalid email or password.";
            }
        }

        require_once __DIR__ . '/../views/login.php';
    }

    // -------------------------------------------------------
    //  LOGOUT
    // -------------------------------------------------------
    public function logout() {
        session_unset();
        session_destroy();
        header("Location: index.php?action=login");
        exit();
    }
}
?>
