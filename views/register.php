<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head><?php $pageTitle='Join Inkwell'; $pageDesc='Create your pen name and start writing on Inkwell.'; require_once __DIR__.'/partials/head.php'; ?></head>
<body>
<div class="auth-layout">
    <div class="auth-image-side">
        <img src="assets/images/book_3d.jpg" alt="" loading="eager">
        <div class="auth-image-side-overlay">
            <p class="auth-tagline">"The blank page is not an obstacle — it is an invitation."</p>
            <p class="auth-sub">Join thousands of writers sharing their craft.</p>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-logo">Inkwell</div>
        <p class="auth-tagline-small">Choose your pen name</p>

        <div class="auth-form">
            <?php if (!empty($message)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=register" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="field-group">
                    <label for="reg-name">Pen Name</label>
                    <input type="text" id="reg-name" name="name" required autocomplete="name" placeholder="How should readers know you?">
                </div>
                <div class="field-group">
                    <label for="reg-email">Email Address</label>
                    <input type="email" id="reg-email" name="email" required autocomplete="email" placeholder="you@example.com">
                </div>
                <div class="field-group">
                    <label for="reg-pass">Password</label>
                    <input type="password" id="reg-pass" name="password" required autocomplete="new-password"
                           placeholder="8+ chars · uppercase · number · symbol"
                           pattern="(?=.*[0-9])(?=.*[A-Z])(?=.*[a-z])(?=.*[\W]).{8,}">
                    <p class="field-hint">8+ characters with at least one uppercase letter, number &amp; special character.</p>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    Start Writing →
                </button>
            </form>
            <div class="auth-link">Already a writer? <a href="index.php?action=login">Sign in</a></div>
            <div style="text-align:center;margin-top:28px;">
                <button class="theme-toggle" id="themeToggle" style="margin:auto;" title="Toggle theme">
                    <span class="icon-moon">🌙</span><span class="icon-sun">☀️</span>
                </button>
            </div>
        </div>
    </div>
</div>
<script src="assets/js/theme.js" defer></script>
</body>
</html>
