<?php
class BookmarkModel {
    private $conn;

    public function __construct($db) { $this->conn = $db; }

    /** Save (or update) reading position for a user+story. */
    public function upsertBookmark($userId, $storyId, $scrollPct) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO reading_bookmarks (user_id, story_id, scroll_pct)
                 VALUES (:uid, :sid, :pct)
                 ON DUPLICATE KEY UPDATE scroll_pct = :pct2"
            );
            return $stmt->execute([
                ':uid'  => $userId,
                ':sid'  => $storyId,
                ':pct'  => $scrollPct,
                ':pct2' => $scrollPct,
            ]);
        } catch (PDOException $e) { return false; }
    }

    /** Get saved scroll position (0–100) for a user+story. Returns null if none. */
    public function getBookmark($userId, $storyId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT scroll_pct FROM reading_bookmarks
                 WHERE user_id=:uid AND story_id=:sid LIMIT 1"
            );
            $stmt->execute([':uid' => $userId, ':sid' => $storyId]);
            return $stmt->fetch();
        } catch (PDOException $e) { return null; }
    }
}
?>
