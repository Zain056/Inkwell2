<?php
class UserModel {
    private $conn;

    public function __construct($db) { $this->conn = $db; }

    // --- AUTH ---
    public function registerUser($name, $email, $hashedPassword) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO users (name, email, password) VALUES (:name, :email, :password)"
            );
            $stmt->execute([':name' => $name, ':email' => $email, ':password' => $hashedPassword]);
            return true;
        } catch (PDOException $e) {
            return ($e->getCode() == 23000) ? 'email_exists' : false;
        }
    }

    public function getUserByEmail($email) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) { return false; }
    }

    public function getUserById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) { return false; }
    }

    // --- PROFILE ---

    /** Update basic profile info (name, bio, location, website). */
    public function updateProfile($id, $name, $bio, $location, $website) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE users SET name=:name, bio=:bio, location=:location, website=:website
                 WHERE id=:id"
            );
            return $stmt->execute([
                ':id'       => $id,
                ':name'     => $name,
                ':bio'      => $bio,
                ':location' => $location,
                ':website'  => $website,
            ]);
        } catch (PDOException $e) { return false; }
    }

    /** Update just the avatar filename. */
    public function updateAvatar($id, $filename) {
        try {
            $stmt = $this->conn->prepare("UPDATE users SET avatar=:avatar WHERE id=:id");
            return $stmt->execute([':id' => $id, ':avatar' => $filename]);
        } catch (PDOException $e) { return false; }
    }

    /**
     * Change password — verifies old password first for security.
     * Returns 'wrong_old' | true | false
     */
    public function changePassword($id, $oldPassword, $newHashed) {
        $user = $this->getUserById($id);
        if (!$user) return false;
        if (!password_verify($oldPassword, $user['password'])) return 'wrong_old';
        try {
            $stmt = $this->conn->prepare("UPDATE users SET password=:pw WHERE id=:id");
            return $stmt->execute([':pw' => $newHashed, ':id' => $id]);
        } catch (PDOException $e) { return false; }
    }

    /** Get author stats (stories published, avg rating). */
    public function getAuthorStats($userId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT
                    COUNT(DISTINCT s.id)        AS story_count,
                    COALESCE(AVG(r.score), 0)   AS avg_rating,
                    COUNT(DISTINCT c.id)        AS comment_count
                 FROM stories s
                 LEFT JOIN ratings  r ON r.story_id = s.id
                 LEFT JOIN comments c ON c.story_id = s.id
                 WHERE s.user_id = :uid AND s.status = 'published'"
            );
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return ['story_count' => 0, 'avg_rating' => 0, 'comment_count' => 0];
        }
    }
}
?>
