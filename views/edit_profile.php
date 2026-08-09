<?php
/**
 * Edit profile view — v3.1
 * FIXED: null coalescing on all optional profile columns
 */
$userAvatar   = $user['avatar']   ?? null;
$userBio      = $user['bio']      ?? '';
$userLocation = $user['location'] ?? '';
$userWebsite  = $user['website']  ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<?php
$pageTitle = 'Edit Profile';
$pageDesc  = 'Update your Inkwell profile, pen name, bio, and avatar.';
require_once __DIR__.'/partials/head.php';
?>
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>
<?php require_once __DIR__.'/partials/navbar.php'; ?>

<div class="edit-profile-wrap">

    <h1 class="edit-profile-title">Edit Profile</h1>

    <!-- Profile messages -->
    <?php if (!empty($message)): ?>
        <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ── Profile info form ─────────────────── -->
    <form method="POST" action="index.php?action=edit_profile" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token"  value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="form_action" value="profile">

        <!-- Avatar upload -->
        <div class="avatar-upload-row">
            <?php if ($userAvatar): ?>
                <img src="uploads/avatars/<?php echo htmlspecialchars($userAvatar); ?>"
                     alt="Your current avatar" class="avatar-preview" id="avatarPreview"
                     width="80" height="80">
            <?php else: ?>
                <!-- SVG placeholder when no photo yet -->
                <div class="avatar-preview-placeholder" id="avatarPlaceholder"
                     aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.5" width="36" height="36">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>
                <img src="" alt="" class="avatar-preview" id="avatarPreview"
                     style="display:none;" width="80" height="80">
            <?php endif; ?>

            <div class="avatar-upload-info">
                <label for="avatarInput" class="btn btn-ghost btn-sm" style="cursor:pointer;">
                    📷 Choose Photo
                </label>
                <input type="file" id="avatarInput" name="avatar" class="hidden-file"
                       accept="image/jpeg,image/png,image/webp,image/gif">
                <p class="field-hint">JPG, PNG, WebP or GIF · Max 5 MB</p>
            </div>
        </div>

        <!-- Identity section -->
        <p class="form-section-title">Identity</p>

        <div class="field-group">
            <label for="prof-name">Pen Name <span style="color:#e07070">*</span></label>
            <input type="text" id="prof-name" name="name" required maxlength="100"
                   value="<?php echo htmlspecialchars($user['name']); ?>"
                   placeholder="How readers will know you">
        </div>

        <div class="field-group">
            <label for="prof-bio">Bio</label>
            <textarea id="prof-bio" name="bio" maxlength="500" rows="4"
                      placeholder="Tell readers who you are — genres, inspirations, style…"><?php
                echo htmlspecialchars($userBio);
            ?></textarea>
            <div style="display:flex;justify-content:space-between;">
                <p class="field-hint">Shown on your public profile page.</p>
                <p class="field-hint" id="bioCount"><?php echo strlen($userBio); ?>/500</p>
            </div>
        </div>

        <!-- Details section -->
        <p class="form-section-title">Details</p>

        <div class="field-group">
            <label for="prof-location">Location</label>
            <input type="text" id="prof-location" name="location" maxlength="100"
                   value="<?php echo htmlspecialchars($userLocation); ?>"
                   placeholder="e.g. Karachi, Pakistan">
        </div>

        <div class="field-group">
            <label for="prof-website">Website or Social Link</label>
            <input type="url" id="prof-website" name="website"
                   value="<?php echo htmlspecialchars($userWebsite); ?>"
                   placeholder="https://yoursite.com">
        </div>

        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="index.php?action=profile" class="btn btn-ghost btn-sm">View Public Profile →</a>
        </div>
    </form>

    <!-- ── Change password ──────────────────── -->
    <p class="form-section-title" style="margin-top:40px;">Security</p>

    <?php if (!empty($pwStatus)): ?>
        <div class="alert <?php echo str_starts_with($pwStatus,'✓') ? 'alert-success' : 'alert-error'; ?>" style="margin-bottom:16px;">
            <?php echo htmlspecialchars($pwStatus); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=edit_profile">
        <input type="hidden" name="csrf_token"  value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="form_action" value="password">

        <div class="field-group">
            <label for="old-pass">Current Password</label>
            <input type="password" id="old-pass" name="old_password"
                   required autocomplete="current-password">
        </div>
        <div class="field-group">
            <label for="new-pass">New Password</label>
            <input type="password" id="new-pass" name="new_password" required
                   autocomplete="new-password"
                   placeholder="8+ chars · uppercase · number · symbol">
        </div>
        <div class="field-group">
            <label for="conf-pass">Confirm New Password</label>
            <input type="password" id="conf-pass" name="confirm_password"
                   required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-ghost">Update Password</button>
    </form>

</div>

<script>
    /* Live avatar preview */
    const avatarInput = document.getElementById('avatarInput');
    const avatarImg   = document.getElementById('avatarPreview');
    const placeholder = document.getElementById('avatarPlaceholder');

    avatarInput.addEventListener('change', e => {
        const f = e.target.files[0];
        if (!f) return;
        avatarImg.src   = URL.createObjectURL(f);
        avatarImg.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    });

    /* Bio character counter */
    const bioTextarea = document.getElementById('prof-bio');
    const bioCount    = document.getElementById('bioCount');
    if (bioTextarea && bioCount) {
        bioTextarea.addEventListener('input', () => {
            bioCount.textContent = bioTextarea.value.length + '/500';
        });
    }
</script>
</body>
</html>
