<!DOCTYPE html>
<html lang="en" data-theme="dark" data-reading="dark">
<head>
<?php
$storyCover = $story['cover_image'] ?? null;
$pageTitle  = htmlspecialchars($story['title']);
$pageDesc   = substr(strip_tags($story['content']), 0, 155);
require_once __DIR__.'/partials/head.php';
?>
<link rel="stylesheet" href="assets/css/reader.css">
<link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,600;1,400;1,600&family=Merriweather:ital,wght@0,300;0,700;1,300&display=swap" rel="stylesheet">
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>

<!-- Reading progress bar -->
<div class="progress-rail" aria-hidden="true"><div class="progress-fill" id="readBar"></div></div>

<?php require_once __DIR__.'/partials/navbar.php'; ?>

<!-- Scroll to top -->
<button class="scroll-top-btn" id="scrollTopBtn" aria-label="Scroll to top">↑</button>

<!-- Reading Controls Bar (sticky below navbar) -->
<div class="reading-controls" id="readingControls">
  <div class="reading-controls-inner">
    <!-- Left: TTS Play, Speed -->
    <button class="rc-btn" id="ttsPlayBtn" title="Listen to this story">▶ Listen</button>
    <div class="rc-font-size">
      <button class="rc-btn" id="fontDown">A-</button>
      <span class="rc-font-val" id="fontVal">17</span>
      <button class="rc-btn" id="fontUp">A+</button>
    </div>
    <!-- Font selector -->
    <select class="rc-btn" id="fontSelect" title="Reading font">
      <option value="Lora">Lora</option>
      <option value="Merriweather">Merriweather</option>
      <option value="Georgia">Georgia</option>
    </select>
    <div class="rc-sep"></div>
    <!-- Reading modes -->
    <div class="rc-mode-btns">
      <button class="rc-btn active" data-mode="dark" id="modeDark">🌙 Dark</button>
      <button class="rc-btn" data-mode="sepia" id="modeSepia">📜 Sepia</button>
      <button class="rc-btn" data-mode="paper" id="modePaper">☀️ Paper</button>
    </div>
    <div class="rc-sep"></div>
    <!-- Focus mode + AI -->
    <button class="rc-btn" id="focusModeBtn">🎯 Focus</button>
    <button class="rc-btn" id="aiPanelBtn">🤖 AI</button>
    <div class="rc-spacer"></div>
    <!-- Page info in controls -->
    <span class="rc-speed-label" id="rcPageInfo">Page 1 of N</span>
  </div>
</div>

<!-- Book container -->
<div class="book-reader-wrap" id="bookReaderWrap">
  <div class="book-container">
    <!-- Book header with cover + title -->
    <div class="book-header">
      <a href="index.php?action=dashboard" class="back-link">← Back</a>
      <?php if ($storyCover): ?>
        <img src="uploads/covers/<?= htmlspecialchars($storyCover) ?>" class="book-cover-img" alt="">
      <?php endif; ?>
      <h1 class="book-title"><?= htmlspecialchars($story['title']) ?></h1>
      <div class="book-meta">
        <span class="genre-badge"><?= htmlspecialchars($story['genre_name']) ?></span>
        by <a href="index.php?action=profile&id=<?= (int)$story['author_id'] ?>" class="bm-author"><?= htmlspecialchars($story['author_name']) ?></a>
        <span class="bm-dot">·</span>
        <span><?= date('F j, Y', strtotime($story['created_at'])) ?></span>
        <span class="bm-dot">·</span>
        <?php $wc = str_word_count(strip_tags($story['content'])); $mins = max(1, ceil($wc/200)); ?>
        <span><?= $mins ?> min read · <?= number_format($wc) ?> words</span>
        <span class="bm-dot">·</span>
        <span id="timeLeftLabel"><?= $mins ?> min left</span>
      </div>
    </div>

    <!-- Book body: pages rendered here by reader.js -->
    <div class="book-body" id="bookBody">
      <div class="book-page-content" id="bookPageContent">
        <!-- Page content injected by reader.js -->
      </div>
    </div>

    <!-- Page navigation -->
    <div class="book-nav" id="bookNav">
      <button class="book-nav-btn" id="prevPageBtn" disabled>← Previous Page</button>
      <div style="text-align:center">
        <div class="book-page-info">
          Page <strong id="currentPageNum">1</strong> of <strong id="totalPageNum">1</strong>
        </div>
        <div class="book-page-dots" id="pageDots"></div>
      </div>
      <button class="book-nav-btn primary" id="nextPageBtn">Next Page →</button>
    </div>
  </div>
</div>

<!-- After reading: share, tip jar, rating, comments, related -->
<div class="reader-wrap" id="afterReading" style="display:none">
  <div class="reader-box">
    
    <div class="after-reading-header">
      <h2>You've finished the story!</h2>
      <p>If you enjoyed it, let the author know.</p>
    </div>

    <div class="share-row">
        <a href="https://twitter.com/intent/tweet?text=<?= urlencode('I just read "'.$story['title'].'" on Inkwell!') ?>&url=<?= urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" class="btn btn-outline">🐦 Share on Twitter</a>
        <a href="https://api.whatsapp.com/send?text=<?= urlencode('I just read "'.$story['title'].'" on Inkwell! http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" class="btn btn-outline">📱 WhatsApp</a>
        <button class="btn btn-outline" id="copyLinkBtn">🔗 Copy Link</button>
    </div>

    <?php if(!empty($storyAuthor['website'])): ?>
    <div class="tip-jar-section">
      <h3>Support the Author</h3>
      <p>Enjoyed the work? Consider supporting <?= htmlspecialchars($story['author_name']) ?>!</p>
      <a href="<?= htmlspecialchars($storyAuthor['website']) ?>" target="_blank" class="btn btn-primary">☕ Tip the Author</a>
    </div>
    <?php endif; ?>

    <div class="rating-section">
      <h3>Rate this story</h3>
      <div class="star-rating" id="starRating">
        <?php for($i=1; $i<=5; $i++): ?>
          <span class="star <?= $i <= $userRating ? 'active' : '' ?>" data-value="<?= $i ?>">★</span>
        <?php endfor; ?>
      </div>
      <p id="ratingMsg" style="font-size: 0.85rem; color: var(--text-muted); margin-top: 5px;"></p>
    </div>

    <hr style="margin: 20px 0; border: none; border-top: 1px solid var(--border-color);">

    <div class="comments-section">
      <h3>Comments (<span id="commentCount"><?= count($comments) ?></span>)</h3>
      
      <?php if(isset($_SESSION['user_id'])): ?>
        <form class="comment-form" id="commentForm">
          <textarea name="comment" id="commentText" class="form-control" rows="3" placeholder="Leave a comment..." required></textarea>
          <button type="submit" class="btn btn-primary" style="margin-top: 10px;">Post Comment</button>
        </form>
      <?php else: ?>
        <p><a href="index.php?action=login">Log in</a> to leave a comment.</p>
      <?php endif; ?>

      <div class="comments-list" id="commentsList" style="margin-top: 20px;">
        <?php foreach($comments as $c): ?>
          <div class="comment-item" style="padding: 15px; border-radius: 8px; background: var(--bg-color-alt); margin-bottom: 10px;">
            <div class="comment-head" style="display: flex; justify-content: space-between; margin-bottom: 8px;">
              <strong><?= htmlspecialchars($c['username']) ?></strong>
              <small style="color: var(--text-muted);"><?= date('M j, Y', strtotime($c['created_at'])) ?></small>
            </div>
            <div class="comment-body" style="font-size: 0.95rem; line-height: 1.5;">
              <?= nl2br(htmlspecialchars($c['content'])) ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if(!empty($relatedStories)): ?>
    <hr style="margin: 30px 0; border: none; border-top: 1px solid var(--border-color);">
    <div class="related-stories">
      <h3>More like this</h3>
      <div class="story-grid">
        <?php foreach($relatedStories as $rs): ?>
          <a href="index.php?action=view_story&id=<?= $rs['id'] ?>" class="story-card">
            <?php if(!empty($rs['cover_image'])): ?>
              <img src="uploads/covers/<?= htmlspecialchars($rs['cover_image']) ?>" class="story-cover" alt="">
            <?php else: ?>
              <div class="story-cover-placeholder">📄</div>
            <?php endif; ?>
            <div class="story-info">
              <h4 class="story-title"><?= htmlspecialchars($rs['title']) ?></h4>
              <span class="story-author">By <?= htmlspecialchars($rs['author_name'] ?? 'Unknown') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<!-- AI Panel (slide-in from right) -->
<div class="ai-panel" id="aiPanel">
  <div class="ai-panel-head">
    <div class="ai-panel-title">🤖 AI Story Assistant</div>
    <button class="ai-panel-close" id="aiPanelClose">✕</button>
  </div>
  <div class="ai-actions-grid">
    <button class="ai-action-btn" data-action="summarize"><span class="ai-icon">📝</span>Summarize</button>
    <button class="ai-action-btn" data-action="analyze_style"><span class="ai-icon">🔍</span>Analyze Style</button>
    <button class="ai-action-btn" data-action="quiz"><span class="ai-icon">❓</span>Quiz Me</button>
    <button class="ai-action-btn" data-action="next_read"><span class="ai-icon">📚</span>What to Read Next</button>
  </div>
  <div class="ai-result-box" id="aiResultBox">
    <?php 
    $hasAI = !empty(trim(getenv('GEMINI_API_KEY') ?? ''));
    // Also check .env file
    $envFile = __DIR__ . '/../../.env';
    if (!$hasAI && file_exists($envFile)) {
        foreach (file($envFile) as $line) {
            $line = trim($line);
            if (str_starts_with($line, 'GEMINI_API_KEY=')) {
                $hasAI = strlen(trim(substr($line, strlen('GEMINI_API_KEY=')))) > 10;
                break;
            }
        }
    }
    if (!$hasAI): ?>
    <div style="padding:20px;text-align:center;color:var(--text-muted);">
      <div style="font-size:2rem;margin-bottom:10px">🔑</div>
      <p>Add your Gemini API key to enable AI features.</p>
      <p style="font-size:.78rem;margin-top:8px">See the <strong>Setup Guide</strong> for instructions.</p>
    </div>
    <?php endif; ?>
  </div>
  <div class="ai-custom-prompt">
    <input type="text" class="ai-prompt-input" id="aiCustomInput" placeholder="Ask anything about this story…">
    <button class="ai-prompt-send" id="aiCustomSend">→</button>
  </div>
</div>

<!-- TTS Bar -->
<div class="tts-bar" id="ttsBar">
  <button class="tts-ctrl-btn" id="ttsPrev" title="Previous sentence">⏮</button>
  <button class="tts-ctrl-btn playing" id="ttsPlayPause">⏸</button>
  <button class="tts-ctrl-btn" id="ttsStop">⏹</button>
  <span class="tts-title" id="ttsTitle"><?= htmlspecialchars($story['title']) ?></span>
  <span class="rc-speed-label">Speed:</span>
  <input type="range" class="tts-speed-slider" id="ttsSpeed" min="0.5" max="2" step="0.1" value="1">
  <span class="rc-speed-label" id="ttsSpeedVal">1x</span>
  <select id="ttsVoiceSelect" class="rc-btn" style="font-size:.72rem;padding:4px 8px;"></select>
  <button class="tts-ctrl-btn" id="ttsClose">✕</button>
</div>

<!-- Music bar -->
<?php if (!empty($story['music_file'])): ?>
<div class="music-bar" id="musicBar">
  <span>🎵</span>
  <span class="music-title" id="musicTitle"><?= htmlspecialchars($story['music_file']) ?></span>
  <button class="music-toggle" id="musicToggle">⏸</button>
  <input type="range" class="music-volume" id="musicVolume" min="0" max="1" step="0.05" value="0.6">
  <button class="music-close" id="musicClose">✕</button>
</div>
<?php endif; ?>

<!-- Bookmark toast -->
<div class="bookmark-toast" id="bookmarkToast" style="display:none; position:fixed; bottom:20px; right:20px; background:var(--primary-color); color:#fff; padding:10px 20px; border-radius:5px; z-index:9999;">
  Bookmark saved!
</div>

<script>
window.INKWELL_CONFIG = {
  storyId:        <?= (int)$story['id'] ?>,
  csrfToken:      '<?= htmlspecialchars($_SESSION['csrf_token']) ?>',
  rawContent:     <?= json_encode($story['content']) ?>,
  musicFile:      <?= json_encode($story['music_file'] ?? null) ?>,
  musicStartPage: <?= (int)($story['music_start_page'] ?? 1) ?>,
  musicEndPage:   <?= json_encode($story['music_end_page'] ?? null) ?>,
  videoFile:      <?= json_encode($story['video_file'] ?? null) ?>,
  videoPage:      <?= (int)($story['video_page'] ?? 1) ?>,
  hasAI:          <?= $hasAI ? 'true' : 'false' ?>,
  startPage:      1,
};
</script>

<script src="assets/js/app.js" defer></script>
<script src="assets/js/reader.js" defer></script>
<script defer>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof initBookmark === 'function') {
      initBookmark(<?= (int)$story['id'] ?>, '<?= htmlspecialchars($_SESSION['csrf_token']) ?>');
  }
  
  // Reading progress bar
  const readBar = document.getElementById('readBar');
  const scrollBtn = document.getElementById('scrollTopBtn');
  window.addEventListener('scroll', () => {
    const h = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const pct = h > 0 ? (scrollY / h * 100) : 100;
    if(readBar) readBar.style.width = pct + '%';
    if(scrollBtn) scrollBtn.classList.toggle('visible', scrollY > 400);
  }, { passive: true });
  
  if(scrollBtn) {
    scrollBtn.addEventListener('click', () => window.scrollTo({ top:0, behavior:'smooth' }));
  }

  // Share link copy
  const copyLinkBtn = document.getElementById('copyLinkBtn');
  if (copyLinkBtn) {
    copyLinkBtn.addEventListener('click', () => {
      navigator.clipboard.writeText(window.location.href).then(() => {
        const oldText = copyLinkBtn.innerText;
        copyLinkBtn.innerText = '✅ Copied!';
        setTimeout(() => copyLinkBtn.innerText = oldText, 2000);
      });
    });
  }

  // Star Rating
  const stars = document.querySelectorAll('#starRating .star');
  const ratingMsg = document.getElementById('ratingMsg');
  
  stars.forEach(star => {
    star.addEventListener('click', async () => {
      const val = parseInt(star.dataset.value);
      
      // Update UI visually immediately
      stars.forEach(s => {
        if(parseInt(s.dataset.value) <= val) {
          s.classList.add('active');
        } else {
          s.classList.remove('active');
        }
      });
      
      try {
        const res = await fetch('index.php?action=rate_story', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `story_id=<?= (int)$story['id'] ?>&rating=${val}&csrf_token=${window.INKWELL_CONFIG.csrfToken}`
        });
        const data = await res.json();
        if(data.success) {
          ratingMsg.innerText = 'Rating saved! Thanks for your feedback.';
          ratingMsg.style.color = 'var(--success-color, #28a745)';
        } else {
          ratingMsg.innerText = data.error || 'Failed to save rating.';
          ratingMsg.style.color = 'var(--danger-color, #dc3545)';
        }
      } catch (err) {
        ratingMsg.innerText = 'Network error. Please try again.';
        ratingMsg.style.color = 'var(--danger-color, #dc3545)';
      }
    });
  });

  // Comment submission
  const commentForm = document.getElementById('commentForm');
  if (commentForm) {
    commentForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = document.getElementById('commentText').value;
      const submitBtn = commentForm.querySelector('button[type="submit"]');
      submitBtn.disabled = true;
      submitBtn.innerText = 'Posting...';

      try {
        const res = await fetch('index.php?action=add_comment', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `story_id=<?= (int)$story['id'] ?>&content=${encodeURIComponent(text)}&csrf_token=${window.INKWELL_CONFIG.csrfToken}`
        });
        const data = await res.json();
        if(data.success) {
          // Append new comment to list
          const list = document.getElementById('commentsList');
          const dateStr = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
          const newComment = document.createElement('div');
          newComment.className = 'comment-item';
          newComment.style.cssText = 'padding: 15px; border-radius: 8px; background: var(--bg-color-alt); margin-bottom: 10px;';
          newComment.innerHTML = `
            <div class="comment-head" style="display: flex; justify-content: space-between; margin-bottom: 8px;">
              <strong>You</strong>
              <small style="color: var(--text-muted);">${dateStr}</small>
            </div>
            <div class="comment-body" style="font-size: 0.95rem; line-height: 1.5;">
              ${text.replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, "<br>")}
            </div>
          `;
          list.prepend(newComment);
          
          document.getElementById('commentText').value = '';
          const countSpan = document.getElementById('commentCount');
          countSpan.innerText = parseInt(countSpan.innerText) + 1;
        } else {
          alert(data.error || 'Failed to post comment.');
        }
      } catch(err) {
        alert('Network error while posting comment.');
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerText = 'Post Comment';
      }
    });
  }
});
</script>

</body>
</html>
