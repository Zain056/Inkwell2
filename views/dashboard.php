<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<?php $pageTitle='The Archives'; $pageDesc='Discover published stories from writers around the world.'; require_once __DIR__.'/partials/head.php'; ?>
<style>
.author-badge {
  width: 28px; height: 28px; border-radius: 50%;
  background: linear-gradient(135deg, var(--gold), var(--crimson, #8b1a2e));
  display: flex; align-items: center; justify-content: center;
  font-family: var(--ff-display); font-size: .75rem; font-weight: 700;
  color: #fff; flex-shrink: 0;
}
.story-card-featured {
  grid-column: 1 / -1;
}
@media (min-width: 600px) {
  .story-card-featured { grid-column: span 2; }
  .story-card-featured .card-cover,
  .story-card-featured .card-cover-title { height: 260px; }
}
</style>
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>
<?php $activeNav = 'dashboard'; require_once __DIR__.'/partials/navbar.php'; ?>

<!-- Reading progress rail -->
<div class="progress-rail" aria-hidden="true"><div class="progress-fill" id="readBar"></div></div>

<!-- Hero -->
<div class="dash-hero">
  <!-- CSS-only animated background art (no Vanta, no external canvas) -->
  <div class="dash-hero-vanta" aria-hidden="true">
    <!-- Floating ink orbs -->
    <div class="hero-orb" style="width:340px;height:340px;top:-80px;right:8%;--delay:0s;--scale:1"></div>
    <div class="hero-orb hero-orb-2" style="width:200px;height:200px;bottom:20%;right:30%;--delay:2s;--scale:0.7"></div>
    <div class="hero-orb hero-orb-3" style="width:120px;height:120px;top:15%;right:50%;--delay:4s;--scale:0.5"></div>
    <!-- Quill SVG accent -->
    <div class="hero-quill-accent" aria-hidden="true">
      <svg viewBox="0 0 120 180" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M60 0 C90 25 110 70 105 125 L60 180 L15 125 C10 70 30 25 60 0Z" fill="url(#heroQGrad)" opacity="0.18"/>
        <path d="M60 90 L60 180" stroke="#c9a84c" stroke-width="2" opacity="0.22"/>
        <defs>
          <linearGradient id="heroQGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#e8c97a"/>
            <stop offset="100%" stop-color="#7a5a1a"/>
          </linearGradient>
        </defs>
      </svg>
    </div>
    <!-- Floating dots field -->
    <div class="hero-dots-field">
      <div class="hero-dot" style="left:72%;top:22%;width:3px;height:3px;--dur:4s;--del:0s"></div>
      <div class="hero-dot" style="left:85%;top:55%;width:5px;height:5px;--dur:6s;--del:1s"></div>
      <div class="hero-dot" style="left:68%;top:75%;width:2px;height:2px;--dur:5s;--del:2s"></div>
      <div class="hero-dot" style="left:92%;top:35%;width:4px;height:4px;--dur:7s;--del:0.5s"></div>
      <div class="hero-dot" style="left:55%;top:65%;width:3px;height:3px;--dur:5.5s;--del:3s"></div>
      <div class="hero-dot" style="left:78%;top:12%;width:6px;height:6px;--dur:8s;--del:1.5s;background:rgba(139,26,46,.4)"></div>
      <div class="hero-dot" style="left:62%;top:45%;width:2px;height:2px;--dur:4.5s;--del:2.5s"></div>
      <div class="hero-dot" style="left:88%;top:80%;width:4px;height:4px;--dur:6.5s;--del:4s"></div>
    </div>
  </div>
  <!-- Animated paper lines -->
  <div class="dash-hero-lines" aria-hidden="true">
    <div class="dash-hero-line" style="top:25%;--dur:6s;--del:0s"></div>
    <div class="dash-hero-line" style="top:40%;--dur:8s;--del:1s"></div>
    <div class="dash-hero-line" style="top:55%;--dur:5s;--del:2s"></div>
    <div class="dash-hero-line" style="top:70%;--dur:7s;--del:.5s"></div>
    <div class="dash-hero-line" style="top:15%;--dur:9s;--del:1.5s"></div>
    <div class="dash-hero-line" style="top:80%;--dur:6s;--del:3s"></div>
  </div>
  <div class="dash-hero-grad"></div>
  <div class="dash-hero-content">
    <div class="hero-eyebrow">✦ Literary Platform</div>
    <h1 class="dash-hero-title">The <span>Archives</span></h1>
    <p class="dash-hero-sub" id="heroQuote">Where stories find their ink.</p>
  </div>
</div>

<!-- Main -->
<div class="container">

  <!-- Success messages handled here -->
  <?php if (isset($_GET['success'])): ?>
    <?php $sc = $_GET['success']; ?>
    <?php if ($sc === 'story_saved' || $sc === 'updated'): ?>
      <!-- Success handling done in JS below -->
    <?php elseif ($sc === 'deleted'): ?>
      <!-- Success handling done in JS below -->
    <?php endif; ?>
  <?php endif; ?>

  <div class="controls">
    <div class="search-wrap">
      <span class="search-icon">⌕</span>
      <input type="search" id="searchInput" class="search-bar" placeholder="Search stories, authors…" aria-label="Search stories">
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <div class="filters" id="genreFilters" role="group" aria-label="Genre filters">
        <button class="filter-btn active" data-id="">All Genres</button>
        <?php foreach ($genres as $g): ?>
          <button class="filter-btn" data-id="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></button>
        <?php endforeach; ?>
      </div>
      <select id="sortSelect" class="filter-btn" style="min-height:36px;padding:6px 14px;cursor:pointer">
        <option value="newest">Newest First</option>
        <option value="top_rated">Top Rated</option>
        <option value="most_read">Most Read</option>
      </select>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;padding:4px 0">
      <span style="font-size:.78rem;color:var(--text-muted)" id="storyCount"></span>
    </div>
  </div>

  <div class="feed" id="storyFeed" role="list"></div>

</div>

<button class="scroll-top-btn" id="scrollTopBtn" title="Back to top" aria-label="Scroll to top">↑</button>

<script>
// Rotating quotes
const quotes = [
  'Where stories find their ink.',
  'Every writer has a universe inside them.',
  'The page is where the soul speaks.',
  'Stories are the maps of the human heart.',
];
let qi = 0;
const heroQuote = document.getElementById('heroQuote');
if (heroQuote) {
  setInterval(() => {
    heroQuote.style.opacity = '0';
    setTimeout(() => {
      qi = (qi + 1) % quotes.length;
      heroQuote.textContent = quotes[qi];
      heroQuote.style.opacity = '1';
    }, 500);
  }, 5000);
  heroQuote.style.transition = 'opacity .5s ease';
}

// Story feed
const searchInput = document.getElementById('searchInput');
const filterBtns  = document.querySelectorAll('.filter-btn[data-id]');
const sortSelect  = document.getElementById('sortSelect');
const feed        = document.getElementById('storyFeed');
let currentGenre  = '';
let currentSort   = 'newest';
let searchTimer   = null;

function starsHtml(avg) {
  const r = Math.round(avg || 0);
  return '★'.repeat(r) + '☆'.repeat(5 - r);
}

async function fetchStories() {
  const q = searchInput.value.trim();
  let url = 'index.php?action=api_stories';
  if (q)            url += `&search=${encodeURIComponent(q)}`;
  if (currentGenre) url += `&genre_id=${currentGenre}`;
  if (currentSort)  url += `&sort=${currentSort}`;

  feed.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:60px 0;color:var(--text-muted);font-family:var(--ff-display);font-style:italic;animation:pageEnterInk .6s ease;">Loading stories…</div>';

  try {
    const stories = await (await fetch(url)).json();
    feed.innerHTML = '';

    const countEl = document.getElementById('storyCount');
    if (countEl) countEl.textContent = stories.length ? `${stories.length} ${stories.length === 1 ? 'story' : 'stories'} found` : '';

    if (!stories.length) {
      feed.innerHTML = `<div class="empty-state">
        <div style="font-size:4rem;margin-bottom:16px;opacity:.5">📖</div>
        <h3>The ink is dry here.</h3>
        <p>No stories match your search. Try a different filter.</p>
      </div>`;
      return;
    }

    stories.forEach((s, i) => {
      const text  = new DOMParser().parseFromString(s.content,'text/html').body.textContent || '';
      const prev  = text.slice(0, 120) + '…';
      const date  = new Date(s.created_at).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
      const mins  = Math.max(1, Math.ceil(text.trim().split(/\s+/).length / 200));
      const avg   = parseFloat(s.avg_rating)  || 0;
      const cnt   = parseInt(s.rating_count)  || 0;
      const initials = s.author_name ? s.author_name.charAt(0).toUpperCase() : '?';

      // Cover: image or title-as-cover
      const cover = s.cover_image
        ? `<img src="uploads/covers/${s.cover_image}" class="card-cover" alt="" loading="lazy">`
        : `<div class="card-cover-title"><div class="card-cover-title-text">${s.title}</div></div>`;

      // Genre accent color strip
      const genreColors = {
        'Fantasy':'#7c3aed','Romance':'#ec4899','Horror':'#ef4444',
        'Mystery':'#f59e0b','Science Fiction':'#06b6d4','Thriller':'#8b5cf6',
        'Adventure':'#10b981'
      };
      const accentColor = genreColors[s.genre_name] || 'var(--gold)';

      const isFeatured = i === 0;
      const delay = isFeatured ? 0 : (i * 0.07);

      feed.insertAdjacentHTML('beforeend', `
        <a href="index.php?action=view_story&id=${s.id}" class="card-link" role="listitem">
          <article class="story-card card-animate${isFeatured ? ' story-card-featured' : ''}"
                   style="animation-delay:${delay}s;--accent:${accentColor}"
                   data-tilt data-tilt-max="8" data-tilt-speed="500"
                   data-tilt-glare="true" data-tilt-max-glare="0.15">
            ${cover}
            <div class="card-genre-strip" style="background:linear-gradient(90deg,${accentColor},transparent)"></div>
            <div class="card-body">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                <span class="genre-badge">${s.genre_name}</span>
                <div class="author-badge">${initials}</div>
              </div>
              <h2 class="story-title">${s.title}</h2>
              <div class="story-meta">
                <a href="index.php?action=profile&id=${s.user_id}" class="author-link" onclick="event.stopPropagation()">✍︎ ${s.author_name}</a>
                <span class="dot">·</span>
                <span>${date}</span>
              </div>
              <p class="story-preview">${prev}</p>
              <div class="card-footer">
                <span class="reading-time">⏱ ${mins} min read</span>
                ${avg > 0 ? `<div class="star-row"><span class="stars">${starsHtml(avg)}</span><span class="cnt">${avg.toFixed(1)} (${cnt})</span></div>` : '<span class="star-row" style="color:var(--text-muted);font-size:.7rem">No ratings</span>'}
              </div>
            </div>
          </article>
        </a>`);
    });

    requestAnimationFrame(() => {
      if (typeof VanillaTilt !== 'undefined') {
        VanillaTilt.init(feed.querySelectorAll('[data-tilt]'), {
          max: 8, speed: 500, glare: true, 'max-glare': 0.15, perspective: 900, scale: 1.02
        });
      }
    });

  } catch(e) {
    feed.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Failed to load stories. Please refresh.</div>';
  }
}

searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(fetchStories, 320);
});

filterBtns.forEach(btn => btn.addEventListener('click', e => {
  filterBtns.forEach(b => b.classList.remove('active'));
  e.currentTarget.classList.add('active');
  currentGenre = e.currentTarget.dataset.id;
  fetchStories();
}));

if (sortSelect) {
  sortSelect.addEventListener('change', () => {
    currentSort = sortSelect.value;
    fetchStories();
  });
}

fetchStories();

// Hero ambient animation — CSS-only, no Vanta needed

// Scroll to top
const scrollBtn = document.getElementById('scrollTopBtn');
window.addEventListener('scroll', () => scrollBtn.classList.toggle('visible', window.scrollY > 300), { passive: true });
scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

// Reading bar
const readBar = document.getElementById('readBar');
window.addEventListener('scroll', () => {
  const h = document.documentElement.scrollHeight - document.documentElement.clientHeight;
  readBar.style.width = h > 0 ? (scrollY / h * 100) + '%' : '100%';
}, { passive: true });

// Cursor trail REMOVED — normal cursor active

// Success popup
<?php if (isset($_GET['success'])): ?>
  <?php $sc = $_GET['success']; ?>
  <?php if ($sc === 'story_saved' || $sc === 'updated'): ?>
setTimeout(() => {
  if (typeof showStorySavedPopup === 'function') {
    showStorySavedPopup(<?= $sc === 'updated' ? "'Story updated in the vault!'" : "'Your story has been sealed in the Inkwell!'" ?>);
  }
}, 4200);
  <?php elseif ($sc === 'deleted'): ?>
setTimeout(() => { if (typeof showToast === 'function') showToast('Story removed from your vault.', 'success'); }, 500);
  <?php endif; ?>
<?php endif; ?>
</script>

<script src="assets/js/app.js" defer></script>
</body>
</html>
