<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <?php $pageTitle = 'Edit Story - ' . htmlspecialchars($story['title']); require_once __DIR__.'/partials/head.php'; ?>
  <link rel="stylesheet" href="https://cdn.quilljs.com/1.3.6/quill.snow.css">
</head>
<body class="page-animated">

<?php require_once __DIR__.'/partials/splash.php'; ?>
<?php require_once __DIR__.'/partials/navbar.php'; ?>

<div class="editor-wrap" id="editorWrap">

  <!-- Restore draft banner (hidden by default) -->
  <div class="restore-banner" id="restoreBanner" style="display:none;">
    You have an unsaved draft. <button id="restoreDraftBtn">Restore</button>
  </div>

  <!-- Editor header: title + controls row -->
  <div class="editor-header">
    <div style="flex:1">
      <h1 class="editor-page-title">Edit Your Story</h1>
      <p class="editor-page-sub">Every word is ink on the page of history.</p>
    </div>
    <!-- Right side: AI button + Focus button -->
    <div style="display:flex;gap:8px;align-items:center">
      <button type="button" class="editor-control-btn" id="focusModeBtn">🎯 Focus</button>
      <button type="button" class="editor-control-btn" id="typewriterBtn">⌨ Typewriter</button>
      <button type="button" class="editor-control-btn active" id="aiEditorBtn">🤖 AI Assist</button>
    </div>
  </div>

  <!-- Writing Goals Bar -->
  <div class="writing-goal-bar" id="writingGoalBar">
    <div class="writing-goal-wrap">
      <div class="writing-goal-ring" id="goalRing">
        <svg viewBox="0 0 48 48">
          <circle class="ring-track" cx="24" cy="24" r="20"/>
          <circle class="ring-fill" id="ringFill" cx="24" cy="24" r="20"/>
        </svg>
        <div class="ring-label" id="ringLabel">0%</div>
      </div>
      <div>
        <div style="font-size:.78rem;color:var(--text-muted)">Daily Goal</div>
        <div style="font-size:.85rem;color:var(--text)" id="goalProgress">0 / <input type="number" id="goalInput" value="500" min="100" max="5000" step="100" style="width:60px;background:none;border:none;border-bottom:1px solid var(--border);color:var(--gold);font-family:var(--ff-mono);font-size:.85rem;outline:none;text-align:center"> words</div>
      </div>
    </div>
    <!-- Ambiance sounds -->
    <div class="ambiance-row">
      <span style="font-size:.75rem;color:var(--text-muted)">Ambiance:</span>
      <button class="ambiance-btn" data-sound="rain">🌧 Rain</button>
      <button class="ambiance-btn" data-sound="cafe">☕ Café</button>
      <button class="ambiance-btn" data-sound="fire">🔥 Fire</button>
      <button class="ambiance-btn" data-sound="ocean">🌊 Ocean</button>
      <button class="ambiance-btn" data-sound="forest">🌲 Forest</button>
    </div>
  </div>

  <?php if (!empty($message)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <form id="storyForm" method="POST" action="index.php?action=edit_story&id=<?= $story['id'] ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="content" id="hiddenContent">

    <!-- Editor top bar: title + genre -->
    <div class="editor-top-bar">
      <input type="text" id="storyTitle" name="title" placeholder="Your story title…" value="<?= htmlspecialchars($story['title']) ?>" required>
      <select id="storyGenre" name="genre_id" required>
        <option value="">Select genre</option>
        <?php foreach ($genres as $g): ?>
          <option value="<?= $g['id'] ?>" <?= ($story['genre_id'] == $g['id']) ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Cover image row -->
    <div class="cover-upload-row">
      <?php if (!empty($story['cover_image'])): ?>
        <img src="<?= htmlspecialchars($story['cover_image']) ?>" alt="" class="cover-preview has-img" id="coverPreview">
      <?php else: ?>
        <img src="" alt="" class="cover-preview" id="coverPreview">
      <?php endif; ?>
      <label class="cover-upload-label" for="coverInput">🖼 Change Cover</label>
      <input type="file" id="coverInput" name="cover_image" class="hidden-file" accept="image/jpeg,image/png,image/webp">
      <span style="font-size:.76rem;color:var(--text-muted)">JPG/PNG/WebP, max 5MB</span>
    </div>

    <!-- Media section: Music + Video -->
    <div class="media-upload-section">
      <div style="width:100%;margin-bottom:8px">
        <span style="font-family:var(--ff-display);font-size:.9rem;color:var(--text-muted)">📻 Story Media</span>
        <span style="font-size:.75rem;color:var(--text-muted);margin-left:8px">(Optional: background music & video for readers)</span>
      </div>
      <!-- Music -->
      <div class="media-field">
        <label>🎵 Background Music (MP3/OGG, max 20MB)</label>
        <input type="file" name="music_file" id="musicInput" accept="audio/mpeg,audio/ogg,audio/wav">
        <?php if(!empty($story['music_file'])): ?>
          <span style="font-size:0.8rem;color:var(--gold);">Current: <?= htmlspecialchars(basename($story['music_file'])) ?></span>
        <?php endif; ?>
      </div>
      <div class="media-field">
        <label>Start on page</label>
        <input type="number" name="music_start_page" id="musicStart" value="<?= htmlspecialchars($story['music_start_page'] ?? 1) ?>" min="1">
      </div>
      <div class="media-field">
        <label>End on page</label>
        <input type="number" name="music_end_page" id="musicEnd" placeholder="Last" value="<?= htmlspecialchars($story['music_end_page'] ?? '') ?>">
      </div>
      <!-- Video -->
      <div class="media-field">
        <label>🎬 Story Video (MP4/WebM, max 50MB)</label>
        <input type="file" name="video_file" id="videoInput" accept="video/mp4,video/webm">
        <?php if(!empty($story['video_file'])): ?>
          <span style="font-size:0.8rem;color:var(--gold);">Current: <?= htmlspecialchars(basename($story['video_file'])) ?></span>
        <?php endif; ?>
      </div>
      <div class="media-field">
        <label>Show on page</label>
        <input type="number" name="video_page" id="videoPage" value="<?= htmlspecialchars($story['video_page'] ?? 1) ?>" min="1">
      </div>
    </div>

    <!-- Quill editor -->
    <div id="quillEditor"></div>

    <!-- Editor meta bar -->
    <div class="editor-meta-bar" style="margin-top:14px">
      <div class="editor-stats">
        <span><strong id="wordCount">0</strong> words</span>
        <span>~<strong id="readTime">0</strong> min read</span>
        <span><strong id="pageCount">1</strong> pages</span>
        <span class="auto-save-msg" id="autoSaveMsg"></span>
      </div>
      <div class="editor-controls">
        <button type="button" class="editor-control-btn" id="insertPageBreakBtn">📄 Page Break</button>
        <button type="button" class="editor-control-btn" id="dictateBtn">🎙 Dictate</button>
        <button type="button" class="editor-control-btn" id="fullscreenBtn">⤢ Full</button>
      </div>
    </div>

    <!-- STT Indicator -->
    <div class="stt-indicator" id="sttIndicator" style="display:none;">
      <div class="stt-pulse"></div>
      <span>Listening… speak now</span>
      <button type="button" onclick="stopDictation()" style="background:none;border:none;color:#fff;cursor:pointer;margin-left:8px">Stop</button>
    </div>

    <div class="editor-actions">
      <button type="submit" name="status" value="draft" class="btn btn-ghost">Save Draft</button>
      <button type="submit" name="status" value="published" class="btn btn-primary">Update <?= ($story['status'] == 'published') ? '& Publish' : '' ?> →</button>
    </div>
  </form>

</div>

<!-- AI Editor Panel (slide in from right) -->
<div class="ai-editor-panel" id="aiEditorPanel">
  <div class="ai-editor-panel-head">
    <div class="ai-editor-panel-title">🤖 AI Writing Assistant</div>
    <button class="ai-editor-panel-close" id="aiEditorClose">✕</button>
  </div>
  <div class="ai-editor-actions">
    <button class="ai-editor-action-btn" data-action="continue"><span class="ai-icon">✍</span>Continue Story</button>
    <button class="ai-editor-action-btn" data-action="improve"><span class="ai-icon">✨</span>Improve Selected</button>
    <button class="ai-editor-action-btn" data-action="plot_holes"><span class="ai-icon">🔍</span>Check Plot</button>
    <button class="ai-editor-action-btn" data-action="chapter_title"><span class="ai-icon">📖</span>Chapter Title</button>
    <button class="ai-editor-action-btn" data-action="dialogue"><span class="ai-icon">💬</span>Add Dialogue</button>
    <button class="ai-editor-action-btn" data-action="analyze_style"><span class="ai-icon">🎨</span>Style Analysis</button>
  </div>
  <div class="ai-editor-result" id="aiEditorResult"></div>
  <div class="ai-editor-input-row">
    <input type="text" class="ai-editor-input" id="aiEditorInput" placeholder="Custom AI prompt…">
    <button class="ai-editor-send" id="aiEditorSend">→</button>
  </div>
</div>

<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script src="assets/js/app.js"></script>
<script>
const CSRF = '<?= $_SESSION["csrf_token"] ?>';

// Quill setup with custom toolbar including page break button
const quill = new Quill('#quillEditor', {
  theme: 'snow',
  placeholder: 'Once upon a time…',
  modules: {
    toolbar: {
      container: [
        [{ header: [1,2,3,false] }],
        ['bold','italic','underline','strike','blockquote'],
        [{ list:'ordered'}, {list:'bullet'}],
        ['link','image'],
        [{ align:[] }],
        [{ color:[] }, { background:[] }],
        ['clean']
      ]
    }
  }
});

// Pre-load content
quill.root.innerHTML = <?= json_encode($story['content']) ?>;

if (typeof initImageUpload === 'function') initImageUpload(quill, CSRF);
if (typeof initWordCount === 'function') initWordCount(quill, 'wordCount', 'readTime');
if (typeof initAutoSave === 'function') initAutoSave(quill, 'inkwell_draft_<?= $story['id'] ?>');
if (typeof initFullscreen === 'function') initFullscreen('editorWrap');
if (typeof initWritingGoals === 'function') initWritingGoals(quill);
if (typeof initAIEditorPanel === 'function') initAIEditorPanel(quill, CSRF);
if (typeof initDictation === 'function') initDictation(quill);
if (typeof initAmbiance === 'function') initAmbiance();

// Form submit: copy quill content to hidden field
document.getElementById('storyForm').addEventListener('submit', () => {
  document.getElementById('hiddenContent').value = quill.root.innerHTML;
  localStorage.removeItem('inkwell_draft_<?= $story['id'] ?>');
});

// Cover image preview
document.getElementById('coverInput').addEventListener('change', e => {
  const f = e.target.files[0];
  if (!f) return;
  const p = document.getElementById('coverPreview');
  p.src = URL.createObjectURL(f);
  p.classList.add('has-img');
});

// Page break button
document.getElementById('insertPageBreakBtn').addEventListener('click', () => {
  const range = quill.getSelection(true);
  quill.insertText(range.index, '\n', 'user');
  quill.insertEmbed(range.index + 1, 'divider', true);
  quill.setSelection(range.index + 2, 'user');
});

// AI editor panel
document.getElementById('aiEditorBtn').addEventListener('click', () => {
  document.getElementById('aiEditorPanel').classList.toggle('open');
});
document.getElementById('aiEditorClose').addEventListener('click', () => {
  document.getElementById('aiEditorPanel').classList.remove('open');
});

// Focus mode
document.getElementById('focusModeBtn').addEventListener('click', () => {
  document.body.classList.toggle('focus-mode');
  document.getElementById('focusModeBtn').classList.toggle('active');
});

// Typewriter mode
document.getElementById('typewriterBtn').addEventListener('click', () => {
  document.body.classList.toggle('typewriter-mode');
  document.getElementById('typewriterBtn').classList.toggle('active');
});

// Page count update
quill.on('text-change', () => {
  const text = quill.getText();
  const words = text.trim().split(/\s+/).filter(Boolean).length;
  const pages = Math.max(1, Math.ceil(words / 700));
  const el = document.getElementById('pageCount');
  if (el) el.textContent = pages;
});
</script>
</body>
</html>
