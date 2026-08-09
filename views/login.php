<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<?php $pageTitle='Sign In'; $pageDesc='Enter your vault. Sign in to Inkwell.'; require_once __DIR__.'/partials/head.php'; ?>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { background: #080508; min-height: 100dvh; overflow-x: hidden; animation: inkSpreadLogin .9s ease-out both; }
@keyframes inkSpreadLogin { 0% { clip-path: circle(0% at 30% 50%); opacity: 0; } 100% { clip-path: circle(150% at 30% 50%); opacity: 1; } }
.login-wrap { display: grid; grid-template-columns: 1fr 1fr; min-height: 100dvh; }
.login-art { position: relative; overflow: hidden; background: #06030a; }
.login-art-img { width: 100%; height: 100%; object-fit: cover; display: block; animation: artBreath 12s ease-in-out infinite alternate; filter: saturate(1.1); }
@keyframes artBreath { from { transform: scale(1); filter: brightness(0.9); } to { transform: scale(1.04); filter: brightness(1.05); } }
.login-art-overlay { position: absolute; inset: 0; background: linear-gradient(135deg, rgba(8,5,8,.5) 0%, rgba(139,26,46,.2) 60%, rgba(8,5,8,.7) 100%), linear-gradient(0deg, rgba(8,5,8,.75) 0%, transparent 50%); display: flex; flex-direction: column; justify-content: flex-end; padding: 52px; }
.art-quote { font-family: 'Playfair Display', serif; font-size: clamp(1.1rem, 2.2vw, 1.5rem); font-style: italic; color: rgba(255,255,255,.92); text-shadow: 0 2px 20px rgba(0,0,0,.7); line-height: 1.45; margin-bottom: 10px; max-width: 420px; opacity: 0; animation: quoteRise .9s ease 1.2s both; }
@keyframes quoteRise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
.art-byline { font-family: 'JetBrains Mono', monospace; font-size: .78rem; color: rgba(201,168,76,.8); letter-spacing: 2px; text-transform: uppercase; opacity: 0; animation: quoteRise .8s ease 1.5s both; }
.ink-particles { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
.ink-p { position: absolute; border-radius: 50%; background: rgba(201,168,76,.35); mix-blend-mode: screen; animation: floatParticle var(--dur,7s) ease-in-out infinite var(--del,0s); }
@keyframes floatParticle { 0% { transform: translate(0,0) scale(1); opacity: 0; } 20% { opacity: 1; } 80% { opacity: .7; } 100% { transform: translate(var(--dx,20px), var(--dy,-80px)) scale(0.4); opacity: 0; } }
.quill-svg-wrap { position: absolute; top: 24px; left: 50%; transform: translateX(-50%); width: 72px; height: 72px; opacity: .55; }
.quill-svg-wrap svg path { stroke: #c9a84c; stroke-width: 1.5; fill: none; stroke-dasharray: 300; stroke-dashoffset: 300; animation: quillDraw 2.5s ease-out .5s forwards; }
@keyframes quillDraw { to { stroke-dashoffset: 0; } }
.login-form-panel { background: #080508; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 52px clamp(28px,6vw,72px); position: relative; overflow: hidden; }
.login-form-panel::before { content: ''; position: absolute; top: -20%; right: -20%; width: 60%; height: 60%; background: radial-gradient(circle, rgba(201,168,76,.06) 0%, transparent 65%); pointer-events: none; }
.login-form-panel::after { content: ''; position: absolute; bottom: -20%; left: -20%; width: 50%; height: 50%; background: radial-gradient(circle, rgba(139,26,46,.05) 0%, transparent 65%); pointer-events: none; }
.lf-logo { font-family: 'Dancing Script', cursive; font-size: clamp(2.6rem, 5vw, 3.4rem); font-weight: 700; color: #c9a84c; text-shadow: 0 0 40px rgba(201,168,76,.35), 0 0 80px rgba(201,168,76,.15); margin-bottom: 4px; opacity: 0; animation: logoFall .7s cubic-bezier(.34,1.56,.64,1) .2s both; display: flex; align-items: center; gap: 10px; }
@keyframes logoFall { from { opacity: 0; transform: translateY(-24px) scale(.9); } to { opacity: 1; transform: none; } }
.lf-sub { font-family: 'JetBrains Mono', monospace; font-size: .77rem; color: rgba(139,125,132,.75); letter-spacing: 2.5px; text-transform: uppercase; margin-bottom: 40px; opacity: 0; animation: quoteRise .6s ease .55s both; }
.lf-form-box { width: 100%; max-width: 360px; opacity: 0; animation: formSlideUp .7s ease .45s both; }
@keyframes formSlideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
.lf-field { margin-bottom: 18px; }
.lf-label { display: block; font-family: 'JetBrains Mono', monospace; font-size: .72rem; color: rgba(139,125,132,.8); letter-spacing: 1.4px; text-transform: uppercase; margin-bottom: 8px; }
.lf-input { width: 100%; padding: 13px 18px; background: rgba(255,255,255,.035); border: 1px solid rgba(255,255,255,.09); border-radius: 10px; color: #e8e3e5; font-size: .96rem; font-family: 'DM Sans', sans-serif; transition: all .25s; outline: none; }
.lf-input:focus { border-color: #c9a84c; background: rgba(201,168,76,.05); box-shadow: 0 0 0 3px rgba(201,168,76,.1), 0 0 20px rgba(201,168,76,.08); }
.lf-input::placeholder { color: rgba(139,125,132,.5); }
.lf-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, #c9a84c, #b8942a); border: none; border-radius: 10px; color: #1a0800; font-family: 'DM Sans', sans-serif; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all .25s; margin-top: 8px; letter-spacing: .5px; }
.lf-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(201,168,76,.35); }
.lf-divider { text-align: center; margin: 22px 0 18px; position: relative; color: rgba(139,125,132,.45); font-size: .78rem; font-family: 'JetBrains Mono', monospace; }
.lf-divider::before, .lf-divider::after { content: ''; position: absolute; top: 50%; width: 38%; height: 1px; background: rgba(255,255,255,.07); }
.lf-divider::before { left: 0; } .lf-divider::after { right: 0; }
.lf-link-row { text-align: center; font-size: .88rem; color: rgba(139,125,132,.7); }
.lf-link-row a { color: #c9a84c; text-decoration: none; font-weight: 600; transition: color .2s; }
.lf-link-row a:hover { color: #e8c97a; text-decoration: underline; }
.lf-alert { padding: 11px 14px; border-radius: 8px; font-size: .86rem; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
.lf-alert.error { background: rgba(139,26,46,.18); border: 1px solid rgba(139,26,46,.35); color: #ff8a9c; }
.lf-alert.success { background: rgba(76,138,107,.15); border: 1px solid rgba(76,138,107,.3); color: #8fdab1; }
.lf-book { margin-top: 36px; width: 64px; height: 44px; perspective: 300px; animation: bookFloat 4s ease-in-out infinite; opacity: .45; }
@keyframes bookFloat { 0%,100% { transform: translateY(0) rotateY(0deg); } 50% { transform: translateY(-6px) rotateY(8deg); } }
.lf-book-body { width: 100%; height: 100%; position: relative; transform-style: preserve-3d; transform: rotateX(18deg); }
.lf-book-cover { position: absolute; inset: 0; background: linear-gradient(135deg, #2a1f26, #1a0e15); border: 1px solid rgba(201,168,76,.3); border-radius: 2px 4px 4px 2px; }
.lf-book-spine { position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: linear-gradient(90deg, #c9a84c, #8a6a20); }
.lf-book-title { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-family: 'Dancing Script', cursive; font-size: .65rem; color: rgba(201,168,76,.6); }
.lf-theme { margin-top: 28px; display: flex; align-items: center; gap: 8px; justify-content: center; font-size: .78rem; color: rgba(139,125,132,.5); cursor: pointer; border: 1px solid rgba(255,255,255,.07); border-radius: 20px; padding: 6px 14px; transition: all .2s; background: none; font-family: 'DM Sans', sans-serif; }
.lf-theme:hover { border-color: rgba(201,168,76,.3); color: rgba(201,168,76,.8); }
[data-theme='dark'] .icon-sun { display: none; } [data-theme='light'] .icon-moon { display: none; }
@media (max-width: 860px) { .login-wrap { grid-template-columns: 1fr; } .login-art { display: none; } .login-form-panel { padding: 44px 24px; } }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-art">
    <img src="assets/images/login_bg.jpg" alt="" class="login-art-img">
    <div class="ink-particles">
      <div class="ink-p" style="left:15%;bottom:10%;width:6px;height:6px;--dur:5s;--del:0s;--dx:30px;--dy:-120px"></div>
      <div class="ink-p" style="left:35%;bottom:15%;width:4px;height:4px;--dur:7s;--del:1s;--dx:-20px;--dy:-100px"></div>
      <div class="ink-p" style="left:60%;bottom:5%;width:8px;height:8px;--dur:6s;--del:2s;--dx:10px;--dy:-140px"></div>
      <div class="ink-p" style="left:80%;bottom:20%;width:5px;height:5px;--dur:8s;--del:.5s;--dx:-30px;--dy:-110px"></div>
      <div class="ink-p" style="left:50%;bottom:30%;width:3px;height:3px;--dur:4s;--del:1.5s;--dx:40px;--dy:-90px"></div>
      <div class="ink-p" style="left:25%;bottom:25%;width:7px;height:7px;--dur:9s;--del:3s;--dx:-10px;--dy:-130px;background:rgba(139,26,46,.4)"></div>
      <div class="ink-p" style="left:70%;bottom:12%;width:4px;height:4px;--dur:6s;--del:2.5s;--dx:20px;--dy:-85px"></div>
    </div>
    <div class="quill-svg-wrap">
      <svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg">
        <path d="M70 10 Q50 5 30 30 Q20 45 25 60 Q35 65 40 55 Q55 35 70 10 Z"/>
        <path d="M25 60 L15 72"/>
        <path d="M30 58 Q28 65 20 70"/>
      </svg>
    </div>
    <div class="login-art-overlay">
      <p class="art-quote">&ldquo;Every great story begins with a single word &mdash; and ends with a world.&rdquo;</p>
      <p class="art-byline">Inkwell &mdash; the writer&rsquo;s sanctuary</p>
    </div>
  </div>
  <div class="login-form-panel">
    <div class="lf-logo">
      <svg width="36" height="36" viewBox="0 0 38 38" fill="none" xmlns="http://www.w3.org/2000/svg">
        <ellipse cx="19" cy="30" rx="12" ry="6" fill="rgba(201,168,76,.15)" stroke="rgba(201,168,76,.4)" stroke-width="1"/>
        <path d="M32 10 Q24 6 14 16 Q10 22 13 29 Q18 31 21 26 Q28 16 32 10 Z" fill="rgba(201,168,76,.2)" stroke="#c9a84c" stroke-width="1.5"/>
        <path d="M13 29 L7 36" stroke="#c9a84c" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
      Inkwell
    </div>
    <p class="lf-sub">Enter your vault</p>
    <div class="lf-form-box">
      <?php if (isset($_GET['success']) && $_GET['success']==='registered'): ?>
        <div class="lf-alert success">&#10003;&nbsp; Account created! Welcome to Inkwell.</div>
      <?php endif; ?>
      <?php if (!empty($message)): ?>
        <div class="lf-alert error">&#9888;&nbsp; <?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <form method="POST" action="index.php?action=login" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="lf-field">
          <label class="lf-label" for="login-email">Email Address</label>
          <input class="lf-input" type="email" id="login-email" name="email" required autocomplete="email" placeholder="you@example.com">
        </div>
        <div class="lf-field">
          <label class="lf-label" for="login-pass">Password</label>
          <input class="lf-input" type="password" id="login-pass" name="password" required autocomplete="current-password" placeholder="Your password">
        </div>
        <button type="submit" class="lf-submit">Enter the Vault &rarr;</button>
      </form>
      <div class="lf-divider">or</div>
      <div class="lf-link-row">New to Inkwell? <a href="index.php?action=register">Create an account</a></div>
    </div>
    <div class="lf-book" aria-hidden="true">
      <div class="lf-book-body">
        <div class="lf-book-cover"></div>
        <div class="lf-book-spine"></div>
        <div class="lf-book-title">Inkwell</div>
      </div>
    </div>
    <button class="lf-theme" id="themeToggle">
      <span class="icon-moon">&#127769;</span>
      <span class="icon-sun">&#9728;&#65039;</span>
      Toggle theme
    </button>
  </div>
</div>
<script src="assets/js/theme.js" defer></script>
</body>
</html>
