<?php
/**
 * Shared navbar partial — v3.1
 * FIXED: SVG profile icon instead of letter initial
 * FIXED: null-safe access for user_avatar session key
 */
$activeNav  = $activeNav ?? '';
$userAvatar = $_SESSION['user_avatar'] ?? null;
$userName   = $_SESSION['user_name']   ?? 'Author';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// SVG profile icon (used when no avatar is uploaded)
$profileSvg = '<svg class="nav-profile-svg" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true" focusable="false">
    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
    <circle cx="12" cy="7" r="4"/>
</svg>';
?>
<nav class="navbar" role="navigation" aria-label="Main navigation">

    <!-- Brand -->
    <a href="index.php?action=dashboard" class="navbar-brand" aria-label="Inkwell home">
        <img src="assets/images/quill_icon.jpg" alt="" class="navbar-logo" loading="lazy" width="32" height="32">
        <span class="navbar-wordmark">Inkwell</span>
    </a>

    <!-- Hamburger (mobile only) -->
    <button class="hamburger" id="menuToggle"
            aria-expanded="false" aria-controls="navMenu" aria-label="Open menu">
        <span></span><span></span><span></span>
    </button>

    <!-- Links -->
    <div class="nav-links" id="navMenu" role="menubar">

        <span class="nav-welcome" role="none">
            Hello,&nbsp;<strong><?php echo htmlspecialchars($userName); ?></strong>
        </span>

        <a href="index.php?action=create_story" class="btn btn-primary btn-sm" role="menuitem">
            ✦ Write
        </a>

        <a href="index.php?action=dashboard" role="menuitem"
           <?php if ($activeNav === 'dashboard') echo 'aria-current="page"'; ?>>
            Archives
        </a>

        <a href="index.php?action=my_stories" role="menuitem"
           <?php if ($activeNav === 'vault') echo 'aria-current="page"'; ?>>
            My Vault
        </a>

        <!-- Profile button — SVG icon when no avatar, photo when has avatar -->
        <?php if ($userAvatar): ?>
            <a href="index.php?action=profile"
               class="nav-avatar-wrap" title="My Profile" role="menuitem">
                <img src="uploads/avatars/<?php echo htmlspecialchars($userAvatar); ?>"
                     alt="Profile" class="nav-avatar" loading="lazy" width="34" height="34">
            </a>
        <?php else: ?>
            <a href="index.php?action=profile"
               class="nav-profile-btn" title="My Profile" role="menuitem"
               aria-label="View profile">
                <?php echo $profileSvg; ?>
            </a>
        <?php endif; ?>

        <!-- Theme toggle -->
        <button class="theme-toggle" id="themeToggle"
                aria-label="Switch to light mode" title="Toggle dark/light mode">
            <span class="icon-moon" aria-hidden="true">🌙</span>
            <span class="icon-sun"  aria-hidden="true">☀️</span>
        </button>

        <a href="index.php?action=logout" class="nav-danger" role="menuitem">Logout</a>
    </div>
</nav>
<script src="assets/js/theme.js" defer></script>
