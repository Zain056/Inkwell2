<?php
/**
 * Inkwell Splash Screen — v6.0 "Premium Ink"
 * Shows on every first page load per session.
 * Clean, minimal, stunning.
 */
?>
<div id="iwSplash" class="iw-splash" role="status" aria-label="Loading Inkwell" aria-live="polite">

  <!-- Background ambient layers -->
  <div class="sp-bg" aria-hidden="true">
    <div class="sp-bg-orb sp-bg-orb-1"></div>
    <div class="sp-bg-orb sp-bg-orb-2"></div>
    <div class="sp-bg-orb sp-bg-orb-3"></div>
    <!-- Ruled paper lines -->
    <div class="sp-ruled">
      <div class="sp-ruled-line" style="top:20%;--d:0s"></div>
      <div class="sp-ruled-line" style="top:35%;--d:.3s"></div>
      <div class="sp-ruled-line" style="top:50%;--d:.6s"></div>
      <div class="sp-ruled-line" style="top:65%;--d:.9s"></div>
      <div class="sp-ruled-line" style="top:80%;--d:1.2s"></div>
    </div>
  </div>

  <!-- Center stage -->
  <div class="sp-stage" aria-hidden="true">

    <!-- Ink drop -->
    <div class="sp-drop-group">
      <div class="sp-drop" id="spDrop"></div>
      <div class="sp-ripple sp-ripple-1" id="spRipple1"></div>
      <div class="sp-ripple sp-ripple-2" id="spRipple2"></div>
    </div>

    <!-- Main logo text — writes on after ink lands -->
    <div class="sp-logo-wrap" id="spLogoWrap">
      <div class="sp-logo-text" id="spLogoText">
        <span style="--i:0">I</span><span style="--i:1">n</span><span
              style="--i:2">k</span><span style="--i:3">w</span><span
              style="--i:4">e</span><span style="--i:5">l</span><span
              style="--i:6">l</span>
        <span class="sp-cursor-blink" id="spCursor">|</span>
      </div>
      <!-- Animated underline -->
      <div class="sp-underline" id="spUnderline">
        <svg viewBox="0 0 320 10" preserveAspectRatio="none">
          <path id="spUnderlinePath"
            d="M0,5 Q40,2 80,6 Q120,9 160,5 Q200,1 240,6 Q280,9 320,5"
            stroke="#c9a84c" stroke-width="2" fill="none" opacity="0.7"
            stroke-dasharray="340" stroke-dashoffset="340"/>
        </svg>
      </div>
    </div>

    <!-- Tagline -->
    <p class="sp-tagline" id="spTagline">Where stories find their ink.</p>

    <!-- Mini book -->
    <div class="sp-book" id="spBook" aria-hidden="true">
      <div class="sp-book-inner">
        <div class="sp-book-left"></div>
        <div class="sp-book-spine"></div>
        <div class="sp-book-right" id="spBookPage"></div>
      </div>
    </div>

    <!-- Loading indicator -->
    <div class="sp-loader" id="spLoader">
      <div class="sp-loader-dot"></div>
      <div class="sp-loader-dot"></div>
      <div class="sp-loader-dot"></div>
    </div>

  </div>

  <!-- Skip -->
  <button class="sp-skip-btn" onclick="iwSkip()" aria-label="Skip intro">Skip</button>

</div>

<style>
/* ══════════════════════════════════════════════════════════
   SPLASH v6 — PREMIUM INK THEME
══════════════════════════════════════════════════════════ */
.iw-splash {
  position: fixed;
  inset: 0;
  z-index: 999999;
  background: #080508;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  transition: opacity 0.9s cubic-bezier(0.4,0,0.2,1), visibility 0.9s;
}
.iw-splash.sp-exit {
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
}

/* ── Background ── */
.sp-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}
.sp-bg-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(60px);
}
.sp-bg-orb-1 {
  width: 500px; height: 500px;
  top: -20%; left: -10%;
  background: radial-gradient(circle, rgba(201,168,76,0.07) 0%, transparent 70%);
  animation: orbFloat1 12s ease-in-out infinite;
}
.sp-bg-orb-2 {
  width: 400px; height: 400px;
  bottom: -15%; right: -8%;
  background: radial-gradient(circle, rgba(139,26,46,0.06) 0%, transparent 70%);
  animation: orbFloat2 14s ease-in-out infinite;
}
.sp-bg-orb-3 {
  width: 250px; height: 250px;
  top: 30%; right: 15%;
  background: radial-gradient(circle, rgba(201,168,76,0.05) 0%, transparent 70%);
  animation: orbFloat1 10s ease-in-out infinite reverse;
}
@keyframes orbFloat1 {
  0%,100% { transform: translate(0,0) scale(1); }
  50%      { transform: translate(30px,-20px) scale(1.1); }
}
@keyframes orbFloat2 {
  0%,100% { transform: translate(0,0) scale(1); }
  50%      { transform: translate(-20px,25px) scale(1.08); }
}

/* Ruled lines (paper texture effect) */
.sp-ruled {
  position: absolute;
  inset: 0;
}
.sp-ruled-line {
  position: absolute;
  left: 5%; right: 5%;
  height: 1px;
  background: linear-gradient(90deg, transparent 0%, rgba(201,168,76,0.06) 20%, rgba(201,168,76,0.06) 80%, transparent 100%);
  opacity: 0;
  animation: lineReveal 0.6s ease forwards var(--d, 0s);
}
@keyframes lineReveal {
  from { opacity: 0; transform: scaleX(0); }
  to   { opacity: 1; transform: scaleX(1); }
}

/* ── Center Stage ── */
.sp-stage {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0;
  position: relative;
  z-index: 2;
  width: 100%;
  max-width: 500px;
  padding: 20px;
}

/* ── Ink Drop ── */
.sp-drop-group {
  position: relative;
  width: 60px;
  height: 60px;
  margin-bottom: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.sp-drop {
  width: 16px;
  height: 24px;
  background: radial-gradient(ellipse at 40% 30%, #e8c97a, #c9a84c);
  border-radius: 50% 50% 50% 50% / 35% 35% 65% 65%;
  box-shadow: 0 0 24px rgba(201,168,76,0.6);
  opacity: 0;
  transform: translateY(-80px) scale(0.8);
  animation: dropFall 0.7s cubic-bezier(0.55,0,0.68,0.19) 0.3s forwards;
}
@keyframes dropFall {
  0%   { opacity: 0; transform: translateY(-80px) scale(0.8); }
  60%  { opacity: 1; transform: translateY(0px) scale(1); }
  75%  { transform: translateY(4px) scale(1.1, 0.85); }
  90%  { transform: translateY(-2px) scale(0.95, 1.05); }
  100% { opacity: 1; transform: translateY(0) scale(1); }
}

/* Ripple rings when drop lands */
.sp-ripple {
  position: absolute;
  top: 50%; left: 50%;
  width: 16px; height: 16px;
  border: 2px solid rgba(201,168,76,0.5);
  border-radius: 50%;
  transform: translate(-50%, -50%) scale(0);
  opacity: 0;
}
.sp-ripple-1 { animation: rippleOut 0.8s ease 1.0s forwards; }
.sp-ripple-2 { animation: rippleOut 0.8s ease 1.15s forwards; }
@keyframes rippleOut {
  0%   { transform: translate(-50%, -50%) scale(0); opacity: 0.8; }
  100% { transform: translate(-50%, -50%) scale(4); opacity: 0; }
}

/* ── Logo Text ── */
.sp-logo-wrap {
  opacity: 0;
  animation: fadeIn 0.1s ease 1.0s forwards;
  text-align: center;
  margin-bottom: 8px;
}
.sp-logo-text {
  font-family: 'Dancing Script', cursive;
  font-size: clamp(3.5rem, 14vw, 7rem);
  font-weight: 700;
  color: #c9a84c;
  text-shadow: 0 0 60px rgba(201,168,76,0.3), 0 4px 30px rgba(0,0,0,0.5);
  letter-spacing: 2px;
  line-height: 1;
  display: flex;
  align-items: flex-end;
  justify-content: center;
}
.sp-logo-text span {
  display: inline-block;
  clip-path: inset(0 100% 0 0);
  animation: writeChar 0.28s ease-out forwards;
  animation-delay: calc(1.05s + var(--i) * 0.11s);
  animation-play-state: running;
}
@keyframes writeChar {
  to { clip-path: inset(0 0% 0 0); }
}
.sp-cursor-blink {
  display: inline-block;
  color: #c9a84c;
  font-family: monospace;
  font-size: 0.65em;
  margin-left: 2px;
  clip-path: none !important;
  animation: blink 0.7s step-end infinite 1.1s;
  opacity: 0;
  vertical-align: middle;
}
@keyframes blink {
  0%,100% { opacity: 1; }
  50%      { opacity: 0; }
}
/* Hide cursor after write completes */
@keyframes cursorFadeOut { to { opacity: 0; width: 0; overflow: hidden; } }
.sp-cursor-blink { animation: blink 0.7s step-end 3 1.1s, cursorFadeOut 0.3s ease 2.5s forwards; }

/* Underline draws in */
.sp-underline {
  width: clamp(200px, 60vw, 320px);
  height: 12px;
  margin: 0 auto;
  opacity: 0;
  animation: fadeIn 0.1s ease 1.0s forwards;
}
.sp-underline svg { width: 100%; height: 100%; }
#spUnderlinePath {
  transition: stroke-dashoffset 0.9s cubic-bezier(0.22,1,0.36,1);
}

@keyframes fadeIn { to { opacity: 1; } }

/* ── Tagline ── */
.sp-tagline {
  font-family: 'Playfair Display', serif;
  font-style: italic;
  font-size: clamp(0.95rem, 3vw, 1.25rem);
  color: rgba(201,168,76,0.6);
  letter-spacing: 0.5px;
  margin-top: 12px;
  margin-bottom: 28px;
  opacity: 0;
  transform: translateY(8px);
  transition: opacity 0.7s ease, transform 0.7s ease;
}
.sp-tagline.in {
  opacity: 1;
  transform: translateY(0);
}

/* ── Mini Book ── */
.sp-book {
  opacity: 0;
  transform: translateY(10px);
  transition: opacity 0.5s ease, transform 0.5s ease;
  margin-bottom: 24px;
}
.sp-book.in {
  opacity: 1;
  transform: translateY(0);
}
.sp-book-inner {
  display: flex;
  width: 72px;
  height: 52px;
  perspective: 200px;
  transform: rotateX(18deg);
  transform-style: preserve-3d;
}
.sp-book-left {
  flex: 1;
  background: linear-gradient(135deg, #2a1f26, #1a0e15);
  border: 1px solid rgba(201,168,76,0.25);
  border-radius: 2px 0 0 2px;
}
.sp-book-spine {
  width: 8px;
  background: linear-gradient(180deg, #c9a84c 0%, #8a6a20 100%);
  box-shadow: 0 0 8px rgba(201,168,76,0.3);
}
.sp-book-right {
  flex: 1;
  background: linear-gradient(135deg, #2a1f26, #1a0e15);
  border: 1px solid rgba(201,168,76,0.25);
  border-radius: 0 2px 2px 0;
  transform-origin: left center;
  transform: rotateY(-55deg);
  transition: transform 0.8s cubic-bezier(0.34,1.56,0.64,1);
}
.sp-book-right.open { transform: rotateY(0deg); }

/* ── Loading dots ── */
.sp-loader {
  display: flex;
  gap: 7px;
  opacity: 0;
  transition: opacity 0.4s ease;
}
.sp-loader.in { opacity: 1; }
.sp-loader-dot {
  width: 6px; height: 6px;
  border-radius: 50%;
  background: rgba(201,168,76,0.4);
  animation: loaderPulse 1.2s ease-in-out infinite;
}
.sp-loader-dot:nth-child(2) { animation-delay: 0.2s; }
.sp-loader-dot:nth-child(3) { animation-delay: 0.4s; }
@keyframes loaderPulse {
  0%,100% { opacity: 0.3; transform: scale(0.8); }
  50%      { opacity: 1;   transform: scale(1.3); }
}

/* ── Skip Button ── */
.sp-skip-btn {
  position: fixed;
  bottom: max(24px, env(safe-area-inset-bottom, 24px));
  right: max(24px, env(safe-area-inset-right, 24px));
  background: rgba(201,168,76,0.07);
  border: 1px solid rgba(201,168,76,0.18);
  color: rgba(201,168,76,0.55);
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.72rem;
  letter-spacing: 1px;
  padding: 8px 16px;
  border-radius: 99px;
  cursor: pointer;
  z-index: 5;
  backdrop-filter: blur(10px);
  transition: all 0.2s ease;
  opacity: 0;
  animation: fadeIn 0.5s ease 2s forwards;
}
.sp-skip-btn:hover {
  color: #c9a84c;
  border-color: rgba(201,168,76,0.4);
  background: rgba(201,168,76,0.12);
}
</style>

<script>
/* ══════════════════════════════════════════════════════════
   SPLASH CONTROLLER v6 — "Premium Ink"
══════════════════════════════════════════════════════════ */
(function() {
  const splash = document.getElementById('iwSplash');
  if (!splash) return;

  // Show only once per session
  if (sessionStorage.getItem('iw_splash_v6')) {
    splash.remove();
    return;
  }

  const underlinePath = document.getElementById('spUnderlinePath');
  const tagline       = document.getElementById('spTagline');
  const book          = document.getElementById('spBook');
  const bookPage      = document.getElementById('spBookPage');
  const loader        = document.getElementById('spLoader');

  // Draw underline after letters write on (~1.9s)
  setTimeout(() => {
    if (underlinePath) underlinePath.style.strokeDashoffset = '0';
  }, 1900);

  // Tagline fades in
  setTimeout(() => { tagline && tagline.classList.add('in'); }, 2300);

  // Mini book appears and opens
  setTimeout(() => {
    book && book.classList.add('in');
    setTimeout(() => { bookPage && bookPage.classList.add('open'); }, 300);
  }, 2700);

  // Loading dots
  setTimeout(() => { loader && loader.classList.add('in'); }, 2900);

  // Exit
  setTimeout(() => {
    splash.classList.add('sp-exit');
    sessionStorage.setItem('iw_splash_v6', '1');
  }, 4000);

  setTimeout(() => { splash.remove(); }, 5000);
})();

function iwSkip() {
  const s = document.getElementById('iwSplash');
  if (!s) return;
  s.classList.add('sp-exit');
  sessionStorage.setItem('iw_splash_v6', '1');
  setTimeout(() => s.remove(), 700);
}
</script>
