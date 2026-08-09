<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<?php $pageTitle = 'My Vault'; require_once __DIR__.'/partials/head.php'; ?>
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>
<?php $activeNav = 'vault'; require_once __DIR__.'/partials/navbar.php'; ?>

<div class="container">
    <div class="vault-header">
        <h1 class="vault-title">My Story Vault</h1>
        <a href="index.php?action=create_story" class="btn btn-primary">✦ Write New Story</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <?php $msgs = ['updated'=>'Story updated.','deleted'=>'Story deleted.']; ?>
        <?php if (isset($msgs[htmlspecialchars($_GET['success'])])): ?>
            <div class="alert alert-success" style="margin-bottom:20px;">
                <?php echo $msgs[htmlspecialchars($_GET['success'])]; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (empty($stories)): ?>
        <div class="empty-state" style="display:flex;flex-direction:column;align-items:center;padding:80px 0;">
            <img src="assets/images/book_3d.jpg" alt="">
            <h3>Your vault is empty.</h3>
            <p>Ready to write your first story?</p>
            <a href="index.php?action=create_story" class="btn btn-primary" style="margin-top:16px;">✦ Start Writing</a>
        </div>
    <?php else: ?>
        <div class="vault-list">
            <?php foreach ($stories as $s): ?>
                <div class="vault-row">
                    <?php if ($s['cover_image']): ?>
                        <img src="uploads/covers/<?php echo htmlspecialchars($s['cover_image']); ?>"
                             alt="" class="vault-cover-thumb" loading="lazy">
                    <?php endif; ?>

                    <div class="vault-info">
                        <div class="vault-row-title"><?php echo htmlspecialchars($s['title']); ?></div>
                        <div class="vault-row-meta">
                            <?php echo htmlspecialchars($s['genre_name']); ?>
                            &nbsp;·&nbsp;
                            <?php echo date('M j, Y', strtotime($s['created_at'])); ?>
                        </div>
                    </div>

                    <div class="vault-actions">
                        <span class="status-pill <?php echo $s['status']; ?>">
                            <?php echo strtoupper($s['status']); ?>
                        </span>
                        <?php if ($s['status'] === 'published'): ?>
                            <a href="index.php?action=view_story&id=<?php echo $s['id']; ?>"
                               class="btn btn-ghost btn-sm">Read</a>
                        <?php endif; ?>
                        <a href="index.php?action=edit_story&id=<?php echo $s['id']; ?>"
                           class="btn btn-ghost btn-sm">Edit</a>
                        <form method="POST" action="index.php?action=delete_story"
                              onsubmit="return confirm('Permanently delete this story?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="story_id"   value="<?php echo $s['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
