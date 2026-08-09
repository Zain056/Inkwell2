<?php
class CommentModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /** Add a comment to a story. */
    public function addComment($storyId, $userId, $content) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO comments (story_id, user_id, content)
                 VALUES (:story_id, :user_id, :content)"
            );
            return $stmt->execute([
                ':story_id' => $storyId,
                ':user_id'  => $userId,
                ':content'  => $content
            ]);
        } catch (PDOException $e) { return false; }
    }

    /** Fetch all comments for a story, oldest first, joined with author name. */
    public function getCommentsByStory($storyId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT c.*, u.name AS author_name
                 FROM comments c
                 JOIN users u ON c.user_id = u.id
                 WHERE c.story_id = :story_id
                 ORDER BY c.created_at ASC"
            );
            $stmt->execute([':story_id' => $storyId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    /**
     * Delete a comment — the WHERE user_id clause ensures
     * a user can only delete their OWN comments (authorization check in SQL).
     */
    public function deleteComment($commentId, $userId) {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM comments WHERE id=:id AND user_id=:user_id"
            );
            return $stmt->execute([':id' => $commentId, ':user_id' => $userId]);
        } catch (PDOException $e) { return false; }
    }
}
?>
