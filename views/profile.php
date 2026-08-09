<?php
/**
 * Public author profile view — v3.1
 * FIXED: null coalescing on all new optional columns (avatar, bio, location, website)
 * These may not exist yet if the migration_v3.sql hasn't been run.
 */
$profileAvatar   = $profileUser['avatar']   ?? null;
$profileBio      = $profileUser['bio']      ?? null;
$profileLocation = $profileUser['location'] ?? null;
$profileWebsite  = $profileUser['website']  ?? null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<?php
$pageTitle = htmlspecialchars($profileUser['name']) . "'s Profile";
$pageDesc  = $profileBio
    ? htmlspecialchars(substr($profileBio, 0, 155))
    : htmlspecialchars($profileUser['name']) . ' is an author on Inkwell.';
require_once __DIR__.'/partials/head.php';
?>
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>
<?php require_once __DIR__.'/partials/navbar.php'; ?>

<!-- ── Profile hero ──────────────────────────────── -->
<div class="profile-hero">
    <div class="container">
        <div class="profile-hero-inner">

            <!-- Avatar -->
            <?php if ($profileAvatar): ?>
                <img src="uploads/avatars/<?php echo htmlspecialchars($profileAvatar); ?>"
                     alt="<?php echo htmlspecialchars($profileUser['name']); ?>"
                     class="profile-avatar-lg" loading="lazy">
            <?php else: ?>
                <div class="profile-avatar-initial-lg" aria-hidden="true">
                    <?php echo strtoupper(mb_substr($profileUser['name'], 0, 1)); ?>
                </div>
            <?php endif; ?>

            <!-- Info -->
            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($profileUser['name']); ?></h1>

                <?php if ($profileBio): ?>
                    <p class="profile-bio"><?php echo nl2br(htmlspecialchars($profileBio)); ?></p>
                <?php endif; ?>

                <div class="profile-meta">
                    <?php if ($profileLocation): ?>
                        <span>📍 <?php echo htmlspecialchars($profileLocation); ?></span>
                    <?php endif; ?>
                    <?php if ($profileWebsite): ?>
                        <a href="<?php echo htmlspecialchars($profileWebsite); ?>"
                           target="_blank" rel="noopener noreferrer">🔗 Website</a>
                    <?php endif; ?>
                    <span>🗓 Member since <?php echo date('F Y', strtotime($profileUser['created_at'])); ?></span>
                </div>

                <!-- Stats -->
                <div class="profile-stats">
                    <div class="profile-stat">
                        <strong><?php echo (int)$stats['story_count']; ?></strong>
                        <span>Stories</span>
                    </div>
                    <div class="profile-stat">
                        <strong><?php echo $stats['avg_rating'] > 0 ? round((float)$stats['avg_rating'], 1) : '—'; ?></strong>
                        <span>Avg Rating</span>
                    </div>
                    <div class="profile-stat">
                        <strong><?php echo (int)$stats['comment_count']; ?></strong>
                        <span>Discussions</span>
                    </div>
                </div>

                <?php if ($isOwnProfile): ?>
                    <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
                        <a href="index.php?action=edit_profile" class="btn btn-primary btn-sm">✎ Edit Profile</a>
                        <a href="index.php?action=my_stories"   class="btn btn-ghost btn-sm">My Vault →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── Published stories ─────────────────────────── -->
<div class="container" style="padding-top:36px;padding-bottom:60px;">
    <h2 style="font-family:var(--ff-display);font-size:1.5rem;color:var(--text);margin-bottom:22px;">
        <?php echo $isOwnProfile
            ? 'My Published Stories'
            : htmlspecialchars($profileUser['name']) . "'s Stories"; ?>
    </h2>

    <?php if (empty($authorStories)): ?>
        <div class="empty-state">
            <img src="assets/images/book_3d.jpg" alt="" loading="lazy">
            <h3><?php echo $isOwnProfile ? 'Nothing published yet.' : 'No published stories yet.'; ?></h3>
            <?php if ($isOwnProfile): ?>
                <p>Share your first story with the world.</p>
                <a href="index.php?action=create_story" class="btn btn-primary" style="margin-top:14px;">✦ Write Now</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="feed">
            <?php foreach ($authorStories as $i => $s): ?>
                <?php
                    $sCover = $s['cover_image'] ?? null;
                    $sAvg   = round((float)($s['avg_rating'] ?? 0), 1);
                    $sCnt   = (int)($s['rating_count'] ?? 0);
                    $sText  = strip_tags($s['content']);
                    $sPrev  = mb_substr($sText, 0, 120) . '…';
                    $sMins  = max(1, ceil(str_word_count($sText) / 200));
                    $sStar  = str_repeat('★', (int)round($sAvg)) . str_repeat('☆', 5 - (int)round($sAvg));
                ?>
                <a href="index.php?action=view_story&id=<?php echo $s['id']; ?>" class="card-link">
                    <article class="story-card card-animate"
                             style="animation-delay:<?php echo $i * 0.07; ?>s">
                        <?php if ($sCover): ?>
                            <img src="uploads/covers/<?php echo htmlspecialchars($sCover); ?>"
                                 class="card-cover" alt="" loading="lazy">
                        <?php endif; ?>
                        <div class="card-body">
                            <span class="genre-badge"><?php echo htmlspecialchars($s['genre_name']); ?></span>
                            <h3 class="story-title"><?php echo htmlspecialchars($s['title']); ?></h3>
                            <div class="story-meta">
                                <span><?php echo date('M j, Y', strtotime($s['created_at'])); ?></span>
                                <span class="dot">·</span>
                                <span><?php echo $sMins; ?> min read</span>
                            </div>
                            <p class="story-preview"><?php echo htmlspecialchars($sPrev); ?></p>
                            <div class="card-footer">
                                <span class="reading-time"><?php echo $sMins; ?> min</span>
                                <?php if ($sAvg > 0): ?>
                                    <div class="star-row">
                                        <span class="stars"><?php echo $sStar; ?></span>
                                        <span class="cnt"><?php echo $sAvg; ?> (<?php echo $sCnt; ?>)</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
