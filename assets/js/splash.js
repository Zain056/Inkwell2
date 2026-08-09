/**
 * Inkwell — Splash Screen + Story Save Animation Controller
 * Handles: intro animation, pen writing effect, treasure chest
 */

/* ══════════════════════════════════════════════════════════
   SPLASH SCREEN
══════════════════════════════════════════════════════════ */
(function initSplash() {
    const splash = document.getElementById('iwSplash');
    if (!splash) return;

    // Only once per session
    if (sessionStorage.getItem('iw_splash_done')) {
        splash.style.display = 'none';
        return;
    }

    const pen   = splash.querySelector('.iw-pen');
    const title = splash.querySelector('.iw-title-svg text');
    const chest = splash.querySelector('.iw-chest-wrap');
    const lid   = splash.querySelector('.iw-lid');
    const textWrap = splash.querySelector('.iw-write-wrap');
    const tagline  = splash.querySelector('.iw-tagline');

    // Phase 1 — 0.4s: pen appears + starts writing
    setTimeout(() => {
        splash.classList.add('phase-write');
        if (pen) {
            pen.style.transition = 'left 2.0s cubic-bezier(.4,0,.6,1), opacity .3s ease';
            pen.style.left  = '82%';
            pen.style.opacity = '1';
        }
    }, 400);

    // Phase 2 — 2.3s: text fills gold
    setTimeout(() => {
        splash.classList.add('phase-fill');
        if (pen) pen.style.opacity = '0';
    }, 2300);

    // Phase 3 — 3.0s: chest rises
    setTimeout(() => {
        splash.classList.add('phase-chest');
    }, 3000);

    // Phase 4 — 3.8s: lid opens
    setTimeout(() => {
        splash.classList.add('phase-open');
    }, 3800);

    // Phase 5 — 4.4s: text flies into chest + lid closes
    setTimeout(() => {
        splash.classList.add('phase-swallow');
    }, 4400);

    // Phase 5b — 4.9s: lid closes
    setTimeout(() => {
        splash.classList.add('phase-close');
    }, 4900);

    // Phase 6 — 5.4s: sparkles + tagline
    setTimeout(() => {
        splash.classList.add('phase-sparkle');
    }, 5400);

    // Phase 7 — 6.6s: fade out
    setTimeout(() => {
        splash.classList.add('phase-exit');
        sessionStorage.setItem('iw_splash_done', '1');
    }, 6600);

    // Phase 8 — 7.6s: remove from DOM
    setTimeout(() => {
        splash.remove();
    }, 7700);
})();

/* ══════════════════════════════════════════════════════════
   SKIP BUTTON
══════════════════════════════════════════════════════════ */
function dismissSplash() {
    const splash = document.getElementById('iwSplash');
    if (!splash) return;
    splash.classList.add('phase-exit');
    sessionStorage.setItem('iw_splash_done', '1');
    setTimeout(() => splash.remove(), 650);
}

/* ══════════════════════════════════════════════════════════
   STORY SAVE TREASURE POPUP
   Called after a successful story save redirect
══════════════════════════════════════════════════════════ */
function showStorySavedPopup(message) {
    message = message || 'Your story has been sealed in the vault!';

    const overlay = document.createElement('div');
    overlay.id        = 'storySavedOverlay';
    overlay.className = 'ssp-overlay';
    overlay.innerHTML = `
        <div class="ssp-card">
            <!-- Animated treasure chest -->
            <div class="ssp-chest-wrap">
                <div class="ssp-chest" id="sspChest">
                    <div class="ssp-lid" id="sspLid">
                        <div class="ssp-lid-arc"></div>
                        <div class="ssp-lid-band"></div>
                    </div>
                    <div class="ssp-body">
                        <div class="ssp-body-band t"></div>
                        <div class="ssp-body-band b"></div>
                        <div class="ssp-lock">
                            <div class="ssp-lock-bow"></div>
                            <div class="ssp-lock-shank"></div>
                        </div>
                    </div>
                </div>
                <!-- Scroll flying in -->
                <div class="ssp-scroll" id="sspScroll">📜</div>
                <!-- Sparkles -->
                <div class="ssp-sparks">
                    <span style="--d:.1s;--r:30deg;--x:-40px">✦</span>
                    <span style="--d:.2s;--r:80deg;--x:20px">⭐</span>
                    <span style="--d:.05s;--r:-20deg;--x:50px">✦</span>
                    <span style="--d:.15s;--r:120deg;--x:-20px">🌟</span>
                    <span style="--d:.25s;--r:-60deg;--x:40px">✦</span>
                </div>
            </div>
            <h2 class="ssp-title">${message}</h2>
            <p class="ssp-sub">Your ink is now part of the Inkwell treasure.</p>
            <div class="ssp-bar"><div class="ssp-bar-fill"></div></div>
        </div>
    `;
    document.body.appendChild(overlay);

    // Animation timeline
    const chest = document.getElementById('sspChest');
    const lid   = document.getElementById('sspLid');
    const scroll = document.getElementById('sspScroll');

    // Step 1: chest appears + lid opens
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            overlay.classList.add('ssp-show');
        });
    });
    setTimeout(() => { lid  && lid.classList.add('open'); },   300);
    setTimeout(() => { scroll && scroll.classList.add('fly'); }, 700);
    setTimeout(() => { lid  && lid.classList.remove('open'); lid && lid.classList.add('closed'); }, 1200);
    setTimeout(() => { overlay.classList.add('ssp-sparkling'); }, 1300);

    // Auto-dismiss after 3s
    setTimeout(() => {
        overlay.classList.add('ssp-fade-out');
        setTimeout(() => overlay.remove(), 700);
    }, 3200);

    // Click to dismiss early
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.add('ssp-fade-out');
            setTimeout(() => overlay.remove(), 500);
        }
    });
}
