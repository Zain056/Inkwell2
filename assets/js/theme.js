/**
 * Inkwell — Theme Manager
 * Handles dark/light mode toggle and persists choice in localStorage.
 * The anti-FOUC script in head.php sets the attribute before this loads.
 */
(function () {
    const STORAGE_KEY = 'inkwell_theme';
    const ROOT        = document.documentElement;
    const BTN         = document.getElementById('themeToggle');

    function getTheme()    { return localStorage.getItem(STORAGE_KEY) || 'dark'; }
    function applyTheme(t) { ROOT.setAttribute('data-theme', t); localStorage.setItem(STORAGE_KEY, t); }

    // Sync button state on load
    if (BTN) {
        BTN.addEventListener('click', () => {
            const next = getTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            BTN.setAttribute('aria-label', next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        });
    }

    // Mobile hamburger menu
    const hamburger  = document.getElementById('menuToggle');
    const navMenu    = document.getElementById('navMenu');
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            const open = navMenu.classList.toggle('nav-open');
            hamburger.setAttribute('aria-expanded', open);
        });
        // Close menu when a link is clicked
        navMenu.querySelectorAll('a, button').forEach(el => {
            el.addEventListener('click', () => navMenu.classList.remove('nav-open'));
        });
    }
})();
