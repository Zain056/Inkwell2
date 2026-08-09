/**
 * Inkwell — App Utilities v4.0
 * Word count, autosave, fullscreen editor, reading bookmark,
 * story save treasure popup, cursor ink trail, hamburger menu.
 */

/* ─────────────────────────────────────────────────────────────
   STORY SAVE TREASURE POPUP  (called after story publish/edit)
───────────────────────────────────────────────────────────── */
function showStorySavedPopup(message) {
    message = message || 'Your story has been sealed in the Inkwell!';
    const overlay = document.createElement('div');
    overlay.id        = 'storySavedOverlay';
    overlay.className = 'ssp-overlay';
    overlay.innerHTML = `
        <div class="ssp-card">
            <div class="ssp-chest-wrap">
                <div class="ssp-chest">
                    <div class="ssp-lid" id="sspLid"><div class="ssp-lid-arc"></div><div class="ssp-lid-band"></div></div>
                    <div class="ssp-body"><div class="ssp-body-band t"></div><div class="ssp-body-band b"></div><div class="ssp-lock"><div class="ssp-lock-bow"></div><div class="ssp-lock-shank"></div></div></div>
                </div>
                <div class="ssp-scroll" id="sspScroll">📜</div>
                <div class="ssp-sparks">
                    <span style="--d:.05s;--r:30deg;--x:-46px;--y:-40px">✦</span>
                    <span style="--d:.15s;--r:80deg;--x:24px;--y:-55px">⭐</span>
                    <span style="--d:.02s;--r:-18deg;--x:54px;--y:-32px">✦</span>
                    <span style="--d:.20s;--r:135deg;--x:-26px;--y:-50px">🌟</span>
                    <span style="--d:.10s;--r:-60deg;--x:38px;--y:-44px">✦</span>
                </div>
            </div>
            <h2 class="ssp-title">${message}</h2>
            <p class="ssp-sub">Your ink is now part of the Inkwell treasure.</p>
            <div class="ssp-bar"><div class="ssp-bar-fill"></div></div>
        </div>`;
    document.body.appendChild(overlay);

    const lid    = document.getElementById('sspLid');
    const scroll = document.getElementById('sspScroll');

    requestAnimationFrame(() => requestAnimationFrame(() => overlay.classList.add('ssp-show')));
    setTimeout(() => { if (lid)    lid.classList.add('open'); },     350);
    setTimeout(() => { if (scroll) scroll.classList.add('fly'); },   800);
    setTimeout(() => { if (lid)    lid.classList.remove('open'); if (lid) lid.classList.add('closed'); }, 1300);
    setTimeout(() => { overlay.classList.add('ssp-sparkling'); },    1450);
    setTimeout(() => { overlay.classList.add('ssp-fade-out'); setTimeout(() => overlay.remove(), 700); }, 3300);

    overlay.addEventListener('click', e => {
        if (e.target === overlay) { overlay.classList.add('ssp-fade-out'); setTimeout(() => overlay.remove(), 500); }
    });
}

/* ─────────────────────────────────────────────────────────────
   EDITOR UTILITIES  (used in create_story & edit_story)
───────────────────────────────────────────────────────────── */

/**
 * Initialise live word count + reading time display.
 * @param {Object} quill - Quill instance
 * @param {string} wcId  - id of word count element
 * @param {string} rtId  - id of reading time element
 */
function initWordCount(quill, wcId, rtId) {
    function update() {
        const text  = quill.getText().trim();
        const words = text ? text.split(/\s+/).filter(Boolean).length : 0;
        const mins  = Math.max(1, Math.ceil(words / 200));
        const wcEl  = document.getElementById(wcId);
        const rtEl  = document.getElementById(rtId);
        if (wcEl) wcEl.textContent = words.toLocaleString();
        if (rtEl) rtEl.textContent = mins;
    }
    quill.on('text-change', update);
    update(); // run immediately
}

/**
 * Quill image handler — uploads to PHP, inserts URL.
 * @param {Object} quill
 * @param {string} csrfToken
 */
function initImageUpload(quill, csrfToken) {
    quill.getModule('toolbar').addHandler('image', () => {
        const input = document.createElement('input');
        input.type   = 'file';
        input.accept = 'image/jpeg,image/png,image/gif,image/webp';
        input.click();
        input.onchange = async () => {
            const file = input.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                showToast('Image must be under 5 MB.', 'error');
                return;
            }
            const fd = new FormData();
            fd.append('image', file);
            fd.append('csrf_token', csrfToken);
            try {
                const res  = await fetch('index.php?action=upload_story_image', { method:'POST', body:fd });
                const data = await res.json();
                if (data.url) {
                    const range = quill.getSelection(true);
                    quill.insertEmbed(range.index, 'image', data.url);
                    quill.setSelection(range.index + 1);
                } else {
                    showToast(data.error || 'Upload failed.', 'error');
                }
            } catch (e) {
                showToast('Connection error during upload.', 'error');
            }
        };
    });
}

/**
 * Autosave draft to localStorage every 30 s.
 * @param {Object} quill
 * @param {string} draftKey - unique key per story
 */
function initAutoSave(quill, draftKey) {
    const msgEl = document.getElementById('autoSaveMsg');
    function save() {
        const data = {
            title    : (document.getElementById('storyTitle')  || {}).value || '',
            genre_id : (document.getElementById('storyGenre')  || {}).value || '',
            content  : quill.root.innerHTML,
            saved_at : new Date().toISOString()
        };
        localStorage.setItem(draftKey, JSON.stringify(data));
        if (msgEl) {
            msgEl.textContent = '✓ Auto-saved ' + new Date().toLocaleTimeString();
            clearTimeout(msgEl._t);
            msgEl._t = setTimeout(() => { msgEl.textContent = ''; }, 3000);
        }
    }
    setInterval(save, 30000);

    // Show restore banner if draft exists
    const saved = JSON.parse(localStorage.getItem(draftKey) || 'null');
    if (saved && saved.content && saved.content !== '<p><br></p>') {
        const banner = document.getElementById('restoreBanner');
        if (banner) {
            const d = new Date(saved.saved_at);
            banner.querySelector('[data-saved-time]').textContent = d.toLocaleString();
            banner.style.display = 'flex';
            banner.querySelector('[data-restore]').addEventListener('click', () => {
                quill.root.innerHTML = saved.content;
                if (saved.title && document.getElementById('storyTitle'))
                    document.getElementById('storyTitle').value = saved.title;
                if (saved.genre_id && document.getElementById('storyGenre'))
                    document.getElementById('storyGenre').value = saved.genre_id;
                banner.style.display = 'none';
                showToast('Draft restored!', 'success');
            });
            banner.querySelector('[data-discard]').addEventListener('click', () => {
                localStorage.removeItem(draftKey);
                banner.style.display = 'none';
            });
        }
    }
}

/**
 * Fullscreen editor toggle.
 * @param {string} wrapperId - id of the wrapper to fullscreen
 */
function initFullscreen(wrapperId) {
    const btn = document.getElementById('fullscreenBtn');
    const el  = document.getElementById(wrapperId);
    if (!btn || !el) return;
    btn.addEventListener('click', () => {
        const isFull = el.classList.toggle('editor-fullscreen');
        btn.textContent = isFull ? '⤡ Exit' : '⤢ Full';
        btn.title       = isFull ? 'Exit fullscreen' : 'Enter fullscreen mode';
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && el.classList.contains('editor-fullscreen')) {
            el.classList.remove('editor-fullscreen');
            btn.textContent = '⤢ Full';
        }
    });
}

/* ─────────────────────────────────────────────────────────────
   READING BOOKMARK  (used in view_story)
───────────────────────────────────────────────────────────── */

/**
 * Check for a saved bookmark and show the toast.
 * @param {number} storyId
 * @param {string} csrfToken
 */
function initBookmark(storyId, csrfToken) {
    // Fetch existing bookmark
    fetch(`index.php?action=get_bookmark&story_id=${storyId}`)
        .then(r => r.json())
        .then(data => {
            if (data.scroll_pct && data.scroll_pct > 3) {
                showBookmarkToast(data.scroll_pct, storyId, csrfToken);
            }
        })
        .catch(() => {});

    // Auto-save position every 15 s while reading
    setInterval(() => saveBookmark(storyId, csrfToken), 15000);

    // Save on page unload
    window.addEventListener('beforeunload', () => saveBookmark(storyId, csrfToken));
}

function saveBookmark(storyId, csrfToken) {
    const h   = document.documentElement.scrollHeight - window.innerHeight;
    const pct = h > 0 ? (window.scrollY / h) * 100 : 0;
    const fd  = new FormData();
    fd.append('story_id',   storyId);
    fd.append('scroll_pct', pct.toFixed(2));
    fd.append('csrf_token', csrfToken);
    navigator.sendBeacon('index.php?action=save_bookmark', fd);
}

function showBookmarkToast(pct, storyId, csrfToken) {
    const toast = document.getElementById('bookmarkToast');
    if (!toast) return;
    toast.querySelector('[data-pct]').textContent = Math.round(pct) + '%';
    toast.style.display = 'flex';

    toast.querySelector('[data-resume]').addEventListener('click', () => {
        const h = document.documentElement.scrollHeight - window.innerHeight;
        window.scrollTo({ top: h * (pct / 100), behavior: 'smooth' });
        toast.style.display = 'none';
    });
    toast.querySelector('[data-dismiss]').addEventListener('click', () => {
        toast.style.display = 'none';
    });
}

/* ─────────────────────────────────────────────────────────────
   GLOBAL TOAST
───────────────────────────────────────────────────────────── */
function showToast(msg, type = 'info') {
    let t = document.getElementById('globalToast');
    if (!t) {
        t = document.createElement('div');
        t.id = 'globalToast';
        t.className = 'global-toast';
        document.body.appendChild(t);
    }
    t.textContent = msg;
    t.className   = `global-toast toast-${type} toast-show`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('toast-show'), 3500);
}

/* ─────────────────────────────────────────────────────────────
   HAMBURGER MENU  (mobile nav toggle)
───────────────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    const toggle  = document.getElementById('menuToggle');
    const navMenu = document.getElementById('navMenu');
    if (!toggle || !navMenu) return;

    toggle.addEventListener('click', () => {
        const isOpen = navMenu.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
        document.body.style.overflow = isOpen ? 'hidden' : '';
    });

    // Close on outside click
    document.addEventListener('click', (e) => {
        if (!toggle.contains(e.target) && !navMenu.contains(e.target)) {
            navMenu.classList.remove('nav-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open menu');
            document.body.style.overflow = '';
        }
    });

    // Close on nav link click (mobile)
    navMenu.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
            navMenu.classList.remove('nav-open');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        });
    });
});

/* ─────────────────────────────────────────────────────────────
   NEW: WRITING GOALS
───────────────────────────────────────────────────────────── */
function initWritingGoals(quill) {
  const goalInput = document.getElementById('goalInput');
  const ringFill  = document.getElementById('ringFill');
  const ringLabel = document.getElementById('ringLabel');
  const goalProg  = document.getElementById('goalProgress');
  if (!goalInput || !ringFill) return;

  const circumference = 2 * Math.PI * 20; // r=20
  ringFill.style.strokeDasharray = circumference;
  ringFill.style.strokeDashoffset = circumference;

  const storageKey = 'inkwell_word_goal';
  const todayKey   = 'inkwell_words_today_' + new Date().toDateString();
  
  let goal = parseInt(localStorage.getItem(storageKey)) || 500;
  goalInput.value = goal;

  function getWordCount() {
    const text = quill.getText().trim();
    return text ? text.split(/\s+/).filter(Boolean).length : 0;
  }

  function updateRing() {
    const words   = getWordCount();
    const pct     = Math.min(1, words / goal);
    const offset  = circumference * (1 - pct);
    ringFill.style.strokeDashoffset = offset;
    ringLabel.textContent = Math.round(pct * 100) + '%';
    // Color changes: gold -> green when complete
    if (pct >= 1) {
      ringFill.style.stroke = '#66bb6a';
      if (!ringFill.dataset.celebrated) {
        ringFill.dataset.celebrated = '1';
        showToast('Daily writing goal reached! 🎉', 'success');
      }
    } else {
      ringFill.style.stroke = '';
      delete ringFill.dataset.celebrated;
    }
    localStorage.setItem(todayKey, words);
  }

  goalInput.addEventListener('change', () => {
    goal = parseInt(goalInput.value) || 500;
    localStorage.setItem(storageKey, goal);
    updateRing();
  });

  quill.on('text-change', updateRing);
  updateRing();
}

/* ─────────────────────────────────────────────────────────────
   NEW: DICTATION (Speech-to-Text)
───────────────────────────────────────────────────────────── */
function initDictation(quill) {
  const btn       = document.getElementById('dictateBtn');
  const indicator = document.getElementById('sttIndicator');
  if (!btn) return;

  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    btn.title = 'Speech recognition not supported in this browser';
    btn.style.opacity = '.4';
    btn.style.pointerEvents = 'none';
    return;
  }

  const recognition = new SpeechRecognition();
  recognition.continuous     = true;
  recognition.interimResults = true;
  recognition.lang           = 'en-US';

  let isListening  = false;
  let interimSpan  = null;

  recognition.onresult = (event) => {
    let interim = '';
    let final   = '';
    for (let i = event.resultIndex; i < event.results.length; i++) {
      const t = event.results[i][0].transcript;
      if (event.results[i].isFinal) {
        final += t + ' ';
      } else {
        interim += t;
      }
    }
    if (final) {
      const range = quill.getSelection(true) || { index: quill.getLength() - 1 };
      quill.insertText(range.index, final, 'user');
      quill.setSelection(range.index + final.length);
    }
    // Show interim result
    if (interimSpan) interimSpan.textContent = interim;
  };

  recognition.onerror = (e) => {
    if (e.error !== 'no-speech') showToast('Microphone error: ' + e.error, 'error');
    stopListening();
  };

  recognition.onend = () => { if (isListening) recognition.start(); };

  function startListening() {
    isListening = true;
    recognition.start();
    btn.classList.add('active');
    btn.textContent = '🎙 Stop';
    if (indicator) indicator.classList.add('active');
  }

  function stopListening() {
    isListening = false;
    recognition.stop();
    btn.classList.remove('active');
    btn.textContent = '🎙 Dictate';
    if (indicator) indicator.classList.remove('active');
  }

  window.stopDictation = stopListening;

  btn.addEventListener('click', () => {
    if (isListening) stopListening(); else startListening();
  });
}

/* ─────────────────────────────────────────────────────────────
   NEW: AMBIANCE (Web Audio API)
───────────────────────────────────────────────────────────── */
function initAmbiance() {
  const btns = document.querySelectorAll('.ambiance-btn');
  if (!btns.length) return;

  let ctx        = null;
  let activeNodes = [];
  let activeSound = null;

  function getCtx() {
    if (!ctx) ctx = new (window.AudioContext || window.webkitAudioContext)();
    return ctx;
  }

  function stopAll() {
    activeNodes.forEach(n => { try { n.stop(); } catch(e) {} });
    activeNodes = [];
  }

  function createRain() {
    const ac = getCtx();
    // White noise buffer
    const bufferSize = ac.sampleRate * 2;
    const buffer = ac.createBuffer(1, bufferSize, ac.sampleRate);
    const data   = buffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) data[i] = Math.random() * 2 - 1;
    const source = ac.createBufferSource();
    source.buffer = buffer;
    source.loop   = true;
    const gain  = ac.createGain();
    gain.gain.value = 0.12;
    const filter = ac.createBiquadFilter();
    filter.type = 'bandpass'; filter.frequency.value = 800; filter.Q.value = 0.5;
    source.connect(filter);
    filter.connect(gain);
    gain.connect(ac.destination);
    source.start();
    return [source];
  }

  function createCafe() {
    const ac  = getCtx();
    const nodes = [];
    // Low hum background
    const osc = ac.createOscillator();
    osc.type = 'sine'; osc.frequency.value = 60;
    const gainNode = ac.createGain(); gainNode.gain.value = 0.04;
    osc.connect(gainNode); gainNode.connect(ac.destination);
    osc.start(); nodes.push(osc);
    // White noise for chatter
    const bufferSize = ac.sampleRate;
    const buf  = ac.createBuffer(1, bufferSize, ac.sampleRate);
    const data = buf.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) data[i] = Math.random() * 2 - 1;
    const src  = ac.createBufferSource();
    src.buffer = buf; src.loop = true;
    const g2   = ac.createGain(); g2.gain.value = 0.06;
    const f    = ac.createBiquadFilter();
    f.type = 'lowpass'; f.frequency.value = 2000;
    src.connect(f); f.connect(g2); g2.connect(ac.destination);
    src.start(); nodes.push(src);
    return nodes;
  }

  function createFire() {
    const ac  = getCtx();
    const bufferSize = ac.sampleRate * 3;
    const buf  = ac.createBuffer(1, bufferSize, ac.sampleRate);
    const data = buf.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) data[i] = Math.random() * 2 - 1;
    const src  = ac.createBufferSource();
    src.buffer = buf; src.loop = true;
    const g = ac.createGain(); g.gain.value = 0.08;
    const f = ac.createBiquadFilter();
    f.type = 'lowpass'; f.frequency.value = 500;
    src.connect(f); f.connect(g); g.connect(ac.destination);
    src.start();
    return [src];
  }

  function createOcean() {
    const ac  = getCtx();
    const bufferSize = ac.sampleRate * 4;
    const buf  = ac.createBuffer(1, bufferSize, ac.sampleRate);
    const data = buf.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) data[i] = Math.random() * 2 - 1;
    const src  = ac.createBufferSource();
    src.buffer = buf; src.loop = true;
    const g = ac.createGain(); g.gain.value = 0.1;
    // LFO for wave rhythm
    const lfo  = ac.createOscillator();
    const lfoG = ac.createGain();
    lfo.frequency.value = 0.3; lfoG.gain.value = 0.05;
    lfo.connect(lfoG); lfoG.connect(g.gain);
    lfo.start();
    const f = ac.createBiquadFilter();
    f.type = 'lowpass'; f.frequency.value = 400;
    src.connect(f); f.connect(g); g.connect(ac.destination);
    src.start();
    return [src, lfo];
  }

  function createForest() {
    const ac  = getCtx();
    const nodes = [];
    // Birds: random high-freq pings
    function chirp() {
      if (!activeNodes.includes(chirpRef)) return;
      const o = ac.createOscillator();
      const g = ac.createGain();
      o.frequency.value = 3000 + Math.random() * 2000;
      o.type = 'sine';
      g.gain.setValueAtTime(0, ac.currentTime);
      g.gain.linearRampToValueAtTime(0.04, ac.currentTime + 0.05);
      g.gain.linearRampToValueAtTime(0, ac.currentTime + 0.3);
      o.connect(g); g.connect(ac.destination);
      o.start(); o.stop(ac.currentTime + 0.35);
      setTimeout(chirp, 500 + Math.random() * 3000);
    }
    const chirpRef = { stop: () => {} };
    nodes.push(chirpRef);
    chirp();
    // Wind
    const bufferSize = ac.sampleRate * 2;
    const buf = ac.createBuffer(1, bufferSize, ac.sampleRate);
    const data = buf.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) data[i] = Math.random() * 2 - 1;
    const src = ac.createBufferSource();
    src.buffer = buf; src.loop = true;
    const g2 = ac.createGain(); g2.gain.value = 0.05;
    const f  = ac.createBiquadFilter();
    f.type = 'bandpass'; f.frequency.value = 600; f.Q.value = 0.3;
    src.connect(f); f.connect(g2); g2.connect(ac.destination);
    src.start(); nodes.push(src);
    return nodes;
  }

  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      const sound = btn.dataset.sound;
      if (activeSound === sound) {
        // Toggle off
        stopAll();
        activeSound = null;
        btns.forEach(b => b.classList.remove('active'));
        return;
      }
      stopAll();
      btns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeSound = sound;
      if (sound === 'rain')   activeNodes = createRain();
      if (sound === 'cafe')   activeNodes = createCafe();
      if (sound === 'fire')   activeNodes = createFire();
      if (sound === 'ocean')  activeNodes = createOcean();
      if (sound === 'forest') activeNodes = createForest();
      showToast('🎵 ' + sound.charAt(0).toUpperCase() + sound.slice(1) + ' ambiance on', 'success');
    });
  });
}

/* ─────────────────────────────────────────────────────────────
   NEW: AI EDITOR PANEL
───────────────────────────────────────────────────────────── */
function initAIEditorPanel(quill, csrfToken) {
  const panel      = document.getElementById('aiEditorPanel');
  const resultBox  = document.getElementById('aiEditorResult');
  const inputEl    = document.getElementById('aiEditorInput');
  const sendBtn    = document.getElementById('aiEditorSend');
  if (!panel) return;

  function showThinking() {
    resultBox.innerHTML = \`<div class="ai-thinking">
      <span></span><span></span><span></span>
      <span style="margin-left:4px;font-family:var(--ff-body);font-size:.82rem;">AI is thinking…</span>
    </div>\`;
  }

  function showResult(text) {
    resultBox.innerHTML = \`<div class="ai-editor-result-card">\${text.replace(/\\n/g,'<br>')}</div>\`;
  }

  async function askAI(action, customPrompt) {
    showThinking();
    const content   = quill.root.innerHTML.replace(/<[^>]*>/g,' ').slice(0, 3000);
    const selected  = quill.getSelection();
    const selectedText = selected && selected.length > 0
      ? quill.getText(selected.index, selected.length)
      : '';
    const fd = new FormData();
    fd.append('action',     action);
    fd.append('content',    content);
    fd.append('selected',   selectedText);
    fd.append('csrf_token', csrfToken);
    if (customPrompt) fd.append('prompt', customPrompt);
    try {
      const resp = await fetch('index.php?action=ai_proxy', { method: 'POST', body: fd });
      const data = await resp.json();
      if (data.error === 'no_key') {
        showResult('🔑 AI not configured. Add your GEMINI_API_KEY to the .env file.');
      } else if (data.success) {
        showResult(data.result);
        // For 'continue' action, offer to insert into editor
        if (action === 'continue' && data.result) {
          const insertBtn = document.createElement('button');
          insertBtn.className = 'editor-control-btn';
          insertBtn.style.marginTop = '8px';
          insertBtn.textContent = '➕ Insert into Story';
          insertBtn.addEventListener('click', () => {
            const range = quill.getSelection(true) || { index: quill.getLength() - 1 };
            quill.insertText(range.index, '\\n' + data.result.replace(/<[^>]*>/g,''), 'user');
            showToast('AI text inserted!', 'success');
          });
          resultBox.querySelector('.ai-editor-result-card').appendChild(insertBtn);
        }
      } else {
        showResult('⚠️ Error: ' + (data.error || 'Unknown error'));
      }
    } catch (e) {
      showResult('⚠️ Connection error. Check your internet connection.');
    }
  }

  document.querySelectorAll('.ai-editor-action-btn').forEach(btn => {
    btn.addEventListener('click', () => askAI(btn.dataset.action));
  });

  function handleCustom() {
    const prompt = inputEl.value.trim();
    if (!prompt) return;
    askAI('custom', prompt);
    inputEl.value = '';
  }

  sendBtn.addEventListener('click', handleCustom);
  inputEl.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); handleCustom(); }
  });
}
