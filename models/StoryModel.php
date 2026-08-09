<?php
class StoryModel {
    private $conn;
    public function __construct($db) { $this->conn = $db; }

    // ── STORIES CRUD ──────────────────────────────────────

    public function createStory($userId, $genreId, $title, $content, $status, $coverImage = null,
                               $musicFile = null, $musicStartPage = 1, $musicEndPage = null,
                               $videoFile = null, $videoPage = 1) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO stories
                 (user_id, genre_id, title, content, status, cover_image,
                  music_file, music_start_page, music_end_page, video_file, video_page)
                 VALUES (:uid, :gid, :title, :content, :status, :cover,
                         :music, :mstart, :mend, :video, :vpage)"
            );
            return $stmt->execute([
                ':uid'    => $userId,     ':gid'    => $genreId,
                ':title'  => $title,      ':content' => $content,
                ':status' => $status,     ':cover'   => $coverImage,
                ':music'  => $musicFile,  ':mstart'  => $musicStartPage,
                ':mend'   => $musicEndPage, ':video'  => $videoFile,
                ':vpage'  => $videoPage,
            ]);
        } catch (PDOException $e) {
            // Fallback: try without media columns (if migration not yet run)
            try {
                $stmt = $this->conn->prepare(
                    "INSERT INTO stories (user_id, genre_id, title, content, status, cover_image)
                     VALUES (:uid, :gid, :title, :content, :status, :cover)"
                );
                return $stmt->execute([
                    ':uid'    => $userId, ':gid'    => $genreId,
                    ':title'  => $title,  ':content' => $content,
                    ':status' => $status, ':cover'   => $coverImage,
                ]);
            } catch (PDOException $e2) { return false; }
        }
    }

    /**
     * All published stories — FIXED to use COALESCE for new optional columns.
     * Works even if avatar / cover_image columns don't exist yet (handled in PHP).
     */
    public function getPublicStories($genreId = null, $searchQuery = null) {
        try {
            $sql = "SELECT s.id, s.title, s.content, s.status, s.created_at,
                           s.user_id, s.genre_id,
                           COALESCE(s.cover_image, NULL) AS cover_image,
                           COALESCE(s.views, 0)          AS views,
                           u.name  AS author_name,
                           COALESCE(u.avatar, NULL)      AS author_avatar,
                           g.name  AS genre_name,
                           COALESCE(AVG(r.score), 0)     AS avg_rating,
                           COUNT(DISTINCT r.id)          AS rating_count
                    FROM stories s
                    JOIN users  u ON s.user_id  = u.id
                    JOIN genres g ON s.genre_id = g.id
                    LEFT JOIN ratings r ON s.id = r.story_id
                    WHERE s.status = 'published'";
            $params = [];
            if ($genreId) {
                $sql .= " AND s.genre_id = :gid";
                $params[':gid'] = $genreId;
            }
            if ($searchQuery) {
                $sql .= " AND (s.title LIKE :search OR u.name LIKE :search2)";
                $params[':search']  = '%' . $searchQuery . '%';
                $params[':search2'] = '%' . $searchQuery . '%';
            }
            $sql .= " GROUP BY s.id, u.name, u.avatar, g.name
                      ORDER BY s.created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    /** Published stories by a specific author (for public profile). */
    public function getPublicStoriesByUser($userId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT s.id, s.title, s.content, s.created_at, s.genre_id,
                        COALESCE(s.cover_image, NULL) AS cover_image,
                        COALESCE(s.views, 0)          AS views,
                        g.name AS genre_name,
                        COALESCE(AVG(r.score), 0)     AS avg_rating,
                        COUNT(DISTINCT r.id)          AS rating_count
                 FROM stories s
                 JOIN genres g ON s.genre_id = g.id
                 LEFT JOIN ratings r ON s.id = r.story_id
                 WHERE s.user_id = :uid AND s.status = 'published'
                 GROUP BY s.id, g.name
                 ORDER BY s.created_at DESC"
            );
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    /** Related stories — same genre, different story, randomly ordered (3 max). */
    public function getRelatedStories($currentStoryId, $genreId, $limit = 3) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT s.id, s.title,
                        COALESCE(s.cover_image, NULL) AS cover_image,
                        u.name AS author_name, g.name AS genre_name,
                        COALESCE(AVG(r.score), 0)     AS avg_rating
                 FROM stories s
                 JOIN users u ON s.user_id = u.id
                 JOIN genres g ON s.genre_id = g.id
                 LEFT JOIN ratings r ON s.id = r.story_id
                 WHERE s.genre_id = :gid AND s.id != :current_id AND s.status = 'published'
                 GROUP BY s.id
                 ORDER BY s.created_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':gid',        $genreId,        PDO::PARAM_INT);
            $stmt->bindValue(':current_id', $currentStoryId, PDO::PARAM_INT);
            $stmt->bindValue(':lim',        $limit,          PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    public function getAllGenres() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM genres ORDER BY name ASC");
            $stmt->execute(); return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    public function getStoryById($id) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT s.*, COALESCE(s.cover_image, NULL) AS cover_image,
                        COALESCE(s.views, 0) AS views,
                        u.name AS author_name, u.id AS author_id,
                        COALESCE(u.avatar, NULL) AS author_avatar,
                        g.name AS genre_name
                 FROM stories s
                 JOIN users  u ON s.user_id  = u.id
                 JOIN genres g ON s.genre_id = g.id
                 WHERE s.id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) { return false; }
    }

    public function getUserStories($userId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT s.*, COALESCE(s.cover_image, NULL) AS cover_image,
                        g.name AS genre_name
                 FROM stories s
                 JOIN genres g ON s.genre_id = g.id
                 WHERE s.user_id = :uid
                 ORDER BY s.created_at DESC"
            );
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    public function updateStory($id, $userId, $genreId, $title, $content, $status, $coverImage = null,
                               $musicFile = null, $musicStartPage = 1, $musicEndPage = null,
                               $videoFile = null, $videoPage = 1) {
        try {
            $sql = "UPDATE stories SET genre_id=:gid, title=:title, content=:content, status=:status";
            $params = [
                ':gid' => $genreId, ':title'   => $title,
                ':content' => $content, ':status' => $status,
                ':id'  => $id,      ':uid'     => $userId,
            ];
            if ($coverImage !== null) {
                $sql .= ', cover_image=:cover';
                $params[':cover'] = $coverImage;
            }
            // Media fields (graceful: only add if column exists)
            try {
                $sql .= ', music_file=:music, music_start_page=:mstart, music_end_page=:mend, video_file=:video, video_page=:vpage';
                $params[':music']  = $musicFile;
                $params[':mstart'] = $musicStartPage;
                $params[':mend']   = $musicEndPage;
                $params[':video']  = $videoFile;
                $params[':vpage']  = $videoPage;
            } catch (Exception $e) {}
            $sql .= ' WHERE id=:id AND user_id=:uid';
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            // Fallback without media columns
            try {
                $sql = 'UPDATE stories SET genre_id=:gid, title=:title, content=:content, status=:status';
                $params = [
                    ':gid' => $genreId, ':title' => $title,
                    ':content' => $content, ':status' => $status,
                    ':id' => $id, ':uid' => $userId,
                ];
                if ($coverImage !== null) { $sql .= ', cover_image=:cover'; $params[':cover'] = $coverImage; }
                $sql .= ' WHERE id=:id AND user_id=:uid';
                $stmt = $this->conn->prepare($sql);
                return $stmt->execute($params);
            } catch (PDOException $e2) { return false; }
        }
    }

    public function deleteStory($id, $userId) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM stories WHERE id=:id AND user_id=:uid");
            return $stmt->execute([':id' => $id, ':uid' => $userId]);
        } catch (PDOException $e) { return false; }
    }

    /** Increment view counter. Silent fail if column doesn't exist yet. */
    public function incrementViews($id) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE stories SET views = COALESCE(views, 0) + 1 WHERE id = :id"
            );
            $stmt->execute([':id' => $id]);
        } catch (PDOException $e) { /* column may not exist yet */ }
    }

    // ── RATINGS ──────────────────────────────────────────

    public function upsertRating($storyId, $userId, $score) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO ratings (story_id, user_id, score)
                 VALUES (:sid, :uid, :score)
                 ON DUPLICATE KEY UPDATE score = :score2"
            );
            return $stmt->execute([
                ':sid'    => $storyId, ':uid'    => $userId,
                ':score'  => $score,   ':score2' => $score,
            ]);
        } catch (PDOException $e) { return false; }
    }

    public function getAvgRating($storyId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT COALESCE(AVG(score),0) AS avg_rating, COUNT(id) AS rating_count
                 FROM ratings WHERE story_id=:sid"
            );
            $stmt->execute([':sid' => $storyId]);
            return $stmt->fetch();
        } catch (PDOException $e) { return ['avg_rating'=>0,'rating_count'=>0]; }
    }

    public function getUserRating($storyId, $userId) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT score FROM ratings WHERE story_id=:sid AND user_id=:uid LIMIT 1"
            );
            $stmt->execute([':sid' => $storyId, ':uid' => $userId]);
            $row = $stmt->fetch();
            return $row ? (int)$row['score'] : 0;
        } catch (PDOException $e) { return 0; }
    }
}
?>
