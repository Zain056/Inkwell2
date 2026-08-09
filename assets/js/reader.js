/**
 * Inkwell2 Book Reader JavaScript
 * Handles page splitting, navigation, TTS, music, AI tools, and reading controls.
 */

class InkwellReader {
    constructor({ pages, container, storyId, csrfToken, startPage }) {
        this.pages = pages;
        this.container = document.querySelector(container);
        this.storyId = storyId;
        this.csrfToken = csrfToken;
        this.currentPage = startPage > 0 && startPage <= this.pages.length ? startPage - 1 : 0;
        
        // Restore from local storage if available and startPage was not explicitly given in hash
        const savedPage = localStorage.getItem(`inkwell_page_${this.storyId}`);
        if (!window.location.hash && savedPage !== null && parseInt(savedPage, 10) >= 0 && parseInt(savedPage, 10) < this.pages.length) {
            this.currentPage = parseInt(savedPage, 10);
        }

        // Initialize from URL hash if present
        if (window.location.hash.startsWith('#page-')) {
            const hashPage = parseInt(window.location.hash.replace('#page-', ''), 10) - 1;
            if (hashPage >= 0 && hashPage < this.pages.length) {
                this.currentPage = hashPage;
            }
        }

        this.init();
    }

    init() {
        this.render(this.currentPage, 'init');
        this.bindEvents();
        this.updateProgress();
    }

    render(pageIndex, direction) {
        if (!this.container) return;

        const oldContent = this.container.innerHTML;
        const newContent = this.pages[pageIndex];

        if (direction === 'next' || direction === 'prev') {
            this.container.classList.remove('page-flipping-out-r', 'page-flipping-in-r', 'page-flipping-out-l', 'page-flipping-in-l');
            
            // Trigger animation
            const outClass = direction === 'next' ? 'page-flipping-out-l' : 'page-flipping-out-r';
            const inClass = direction === 'next' ? 'page-flipping-in-r' : 'page-flipping-in-l';
            
            this.container.classList.add(outClass);
            
            setTimeout(() => {
                this.container.innerHTML = newContent;
                this.container.classList.remove(outClass);
                this.container.classList.add(inClass);
                
                setTimeout(() => {
                    this.container.classList.remove(inClass);
                }, 400); // Matches CSS transition time
            }, 200); // Halfway point of flip
        } else {
            this.container.innerHTML = newContent;
        }

        this.currentPage = pageIndex;
        localStorage.setItem(`inkwell_page_${this.storyId}`, this.currentPage);
        window.history.replaceState(null, null, `#page-${this.currentPage + 1}`);

        // Dispatch custom event for TTS and Music
        document.dispatchEvent(new CustomEvent('pageChanged', { detail: { pageIndex: this.currentPage, content: newContent } }));

        this.updateProgress();
    }

    next() {
        if (this.currentPage < this.pages.length - 1) {
            this.render(this.currentPage + 1, 'next');
        }
    }

    prev() {
        if (this.currentPage > 0) {
            this.render(this.currentPage - 1, 'prev');
        }
    }

    updateProgress() {
        // Update URL and UI
        const pageNumDisplay = document.getElementById('page-num-display');
        if (pageNumDisplay) {
            pageNumDisplay.textContent = `Page ${this.currentPage + 1} of ${this.pages.length}`;
        }

        const progressBar = document.getElementById('reading-progress-bar');
        if (progressBar) {
            const percent = ((this.currentPage + 1) / this.pages.length) * 100;
            progressBar.style.width = `${percent}%`;
        }

        // Dots
        const dotsContainer = document.getElementById('book-page-dots');
        if (dotsContainer) {
            dotsContainer.innerHTML = '';
            for (let i = 0; i < this.pages.length; i++) {
                const dot = document.createElement('span');
                dot.classList.add('book-page-dot');
                if (i === this.currentPage) {
                    dot.classList.add('active');
                }
                dot.addEventListener('click', () => {
                    if (i > this.currentPage) this.render(i, 'next');
                    else if (i < this.currentPage) this.render(i, 'prev');
                });
                dotsContainer.appendChild(dot);
            }
        }
    }

    bindEvents() {
        // Buttons
        const nextBtn = document.getElementById('btn-next-page');
        const prevBtn = document.getElementById('btn-prev-page');
        
        if (nextBtn) nextBtn.addEventListener('click', () => this.next());
        if (prevBtn) prevBtn.addEventListener('click', () => this.prev());

        // Keyboard
        document.addEventListener('keydown', (e) => {
            // Ignore if typing in input/textarea
            if (['INPUT', 'TEXTAREA'].includes(e.target.tagName)) return;
            
            if (e.key === 'ArrowRight' || e.key === ' ') {
                e.preventDefault();
                this.next();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                this.prev();
            }
        });

        // Swipe gestures
        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        document.addEventListener('touchend', e => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        const handleSwipe = () => {
            const swipeThreshold = 50;
            if (touchEndX < touchStartX - swipeThreshold) {
                this.next(); // Swipe left -> Next
            }
            if (touchEndX > touchStartX + swipeThreshold) {
                this.prev(); // Swipe right -> Prev
            }
        };
    }
}

/**
 * Splits HTML content into an array of page strings
 */
function splitIntoPages(htmlContent, wordsPerPage = 700) {
    const pages = [];
    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlContent, 'text/html');
    const body = doc.body;

    let currentPageNodes = [];
    let currentWordCount = 0;

    const createPage = () => {
        if (currentPageNodes.length === 0) return;
        const pageDiv = document.createElement('div');
        currentPageNodes.forEach(node => pageDiv.appendChild(node.cloneNode(true)));
        pages.push(pageDiv.innerHTML);
        currentPageNodes = [];
        currentWordCount = 0;
    };

    const isPageBreak = (node) => {
        if (node.nodeType === Node.COMMENT_NODE && node.nodeValue.trim() === 'PAGE BREAK') return true;
        if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'HR' && node.classList.contains('page-break')) return true;
        return false;
    };

    const isHeading = (node) => {
        return node.nodeType === Node.ELEMENT_NODE && (node.tagName === 'H1' || node.tagName === 'H2');
    };

    // Process nodes at top level
    Array.from(body.childNodes).forEach(node => {
        if (isPageBreak(node)) {
            createPage();
            return;
        }

        if (isHeading(node) && currentWordCount > 100) {
            createPage();
        }

        currentPageNodes.push(node);
        
        let text = node.textContent || "";
        let words = text.trim().split(/\s+/).filter(w => w.length > 0).length;
        currentWordCount += words;

        if (currentWordCount >= wordsPerPage) {
            createPage();
        }
    });

    createPage(); // Push final page

    if (pages.length === 0) {
        pages.push(htmlContent); // Fallback
    }

    return pages;
}

/**
 * Text to Speech Controller
 */
class TTSController {
    constructor() {
        this.synth = window.speechSynthesis;
        this.voices = [];
        this.rate = 1.0;
        this.voiceSelect = document.getElementById('tts-voice-select');
        this.rateSlider = document.getElementById('tts-rate-slider');
        this.playBtn = document.getElementById('tts-play-btn');
        this.stopBtn = document.getElementById('tts-stop-btn');
        this.ttsBar = document.querySelector('.tts-bar');
        
        this.isPlaying = false;
        this.isPaused = false;
        
        this.currentSentences = [];
        this.currentSentenceIndex = 0;
        this.currentTextNodes = [];

        this.init();
    }

    init() {
        if (!this.synth) return;

        // Populate voices
        const loadVoices = () => {
            this.voices = this.synth.getVoices();
            if (this.voiceSelect && this.voices.length > 0) {
                this.voiceSelect.innerHTML = '';
                // Take first 5 English voices or any first 5
                const selectedVoices = this.voices.filter(v => v.lang.startsWith('en')).slice(0, 5);
                if (selectedVoices.length === 0) selectedVoices.push(...this.voices.slice(0, 5));
                
                selectedVoices.forEach((voice, index) => {
                    const option = document.createElement('option');
                    option.value = voice.name;
                    option.textContent = `${voice.name} (${voice.lang})`;
                    this.voiceSelect.appendChild(option);
                });
            }
        };

        if (speechSynthesis.onvoiceschanged !== undefined) {
            speechSynthesis.onvoiceschanged = loadVoices;
        }
        loadVoices();

        // Bind UI Events
        if (this.rateSlider) {
            this.rateSlider.addEventListener('input', (e) => {
                this.rate = parseFloat(e.target.value);
            });
        }

        if (this.playBtn) {
            this.playBtn.addEventListener('click', () => {
                if (this.isPlaying) {
                    if (this.isPaused) this.resume();
                    else this.pause();
                } else {
                    this.startFromPage();
                }
            });
        }

        if (this.stopBtn) {
            this.stopBtn.addEventListener('click', () => this.stop());
        }

        document.addEventListener('pageChanged', (e) => {
            if (this.isPlaying) {
                this.stop();
            }
        });
    }

    startFromPage() {
        const contentDiv = document.querySelector('.reader-content');
        if (!contentDiv) return;

        // Extract text and map to nodes for highlighting
        // For simplicity, we just grab text content and read it.
        // A robust highlight implementation requires wrapping sentences in span.
        const text = contentDiv.textContent;
        this.play(text);
        
        if (this.ttsBar) {
            this.ttsBar.classList.add('active');
        }
    }

    play(text) {
        this.stop();
        
        // Simple sentence split
        this.currentSentences = text.match(/[^\.!\?]+[\.!\?]+/g) || [text];
        this.currentSentenceIndex = 0;
        this.isPlaying = true;
        this.isPaused = false;
        
        this.updatePlayButtonUI();
        this.readNextSentence();
    }

    readNextSentence() {
        if (this.currentSentenceIndex >= this.currentSentences.length) {
            this.stop();
            return;
        }

        const sentence = this.currentSentences[this.currentSentenceIndex];
        const utterance = new SpeechSynthesisUtterance(sentence);
        
        utterance.rate = this.rate;
        
        if (this.voiceSelect && this.voices.length > 0) {
            const selectedVoiceName = this.voiceSelect.value;
            const voice = this.voices.find(v => v.name === selectedVoiceName);
            if (voice) utterance.voice = voice;
        }

        utterance.onend = () => {
            if (this.isPlaying && !this.isPaused) {
                this.currentSentenceIndex++;
                this.readNextSentence();
            }
        };

        utterance.onerror = (e) => {
            console.error('SpeechSynthesisError', e);
            this.stop();
        };

        this.synth.speak(utterance);
    }

    pause() {
        if (this.isPlaying && !this.isPaused) {
            this.synth.pause();
            this.isPaused = true;
            this.updatePlayButtonUI();
        }
    }

    resume() {
        if (this.isPlaying && this.isPaused) {
            this.synth.resume();
            this.isPaused = false;
            this.updatePlayButtonUI();
        }
    }

    stop() {
        this.synth.cancel();
        this.isPlaying = false;
        this.isPaused = false;
        this.updatePlayButtonUI();
    }

    updatePlayButtonUI() {
        if (!this.playBtn) return;
        if (this.isPlaying && !this.isPaused) {
            this.playBtn.innerHTML = '<i class="icon-pause"></i> Pause';
        } else {
            this.playBtn.innerHTML = '<i class="icon-play"></i> Play';
        }
    }
}

/**
 * Music Player
 */
class MusicPlayer {
    constructor({ musicFile, startPage, endPage }) {
        this.musicFile = musicFile;
        this.startPage = startPage ? parseInt(startPage, 10) - 1 : 0;
        this.endPage = endPage ? parseInt(endPage, 10) - 1 : Infinity;
        
        this.audio = new Audio(this.musicFile);
        this.audio.loop = true;
        
        this.volumeControl = document.getElementById('music-volume-slider');
        if (this.volumeControl) {
            this.audio.volume = parseFloat(this.volumeControl.value) || 0.5;
            this.volumeControl.addEventListener('input', (e) => {
                this.audio.volume = parseFloat(e.target.value);
            });
        }
        
        this.isPlaying = false;
        
        document.addEventListener('pageChanged', (e) => {
            this.checkPage(e.detail.pageIndex);
        });
    }

    checkPage(pageIndex) {
        if (!this.musicFile) return;

        const shouldPlay = pageIndex >= this.startPage && pageIndex <= this.endPage;

        if (shouldPlay && !this.isPlaying) {
            this.fadeIn();
        } else if (!shouldPlay && this.isPlaying) {
            this.fadeOut();
        }
    }

    fadeIn() {
        this.audio.play().then(() => {
            this.isPlaying = true;
            this.audio.volume = 0;
            const targetVolume = this.volumeControl ? parseFloat(this.volumeControl.value) : 0.5;
            let vol = 0;
            const fade = setInterval(() => {
                vol += 0.05;
                if (vol >= targetVolume) {
                    this.audio.volume = targetVolume;
                    clearInterval(fade);
                } else {
                    this.audio.volume = vol;
                }
            }, 100);
        }).catch(err => console.log('Audio autoplay prevented', err));
    }

    fadeOut() {
        if (!this.isPlaying) return;
        let vol = this.audio.volume;
        const fade = setInterval(() => {
            vol -= 0.05;
            if (vol <= 0) {
                this.audio.volume = 0;
                this.audio.pause();
                this.isPlaying = false;
                clearInterval(fade);
            } else {
                this.audio.volume = vol;
            }
        }, 100);
    }
}

/**
 * AI Panel Controller
 */
class AIPanel {
    constructor(storyId, csrfToken) {
        this.storyId = storyId;
        this.csrfToken = csrfToken;
        this.panel = document.querySelector('.ai-panel');
        this.toggleBtn = document.getElementById('btn-toggle-ai');
        this.closeBtn = document.getElementById('btn-close-ai');
        this.resultBox = document.querySelector('.ai-result-box');
        this.promptInput = document.getElementById('ai-custom-prompt');
        this.sendBtn = document.getElementById('btn-send-ai');
        this.actionButtons = document.querySelectorAll('.ai-action-btn');

        this.init();
    }

    init() {
        if (!this.panel) return;

        if (this.toggleBtn) {
            this.toggleBtn.addEventListener('click', () => this.toggle());
        }
        
        if (this.closeBtn) {
            this.closeBtn.addEventListener('click', () => this.close());
        }

        this.actionButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.action;
                this.ask(action);
            });
        });

        if (this.sendBtn && this.promptInput) {
            const sendCustom = () => {
                const prompt = this.promptInput.value.trim();
                if (prompt) {
                    this.ask('custom', prompt);
                    this.promptInput.value = '';
                }
            };

            this.sendBtn.addEventListener('click', sendCustom);
            this.promptInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    sendCustom();
                }
            });
        }
    }

    toggle() {
        this.panel.classList.toggle('active');
    }

    open() {
        this.panel.classList.add('active');
    }

    close() {
        this.panel.classList.remove('active');
    }

    async ask(action, customPrompt = '') {
        this.open();
        
        if (this.resultBox) {
            this.resultBox.innerHTML = '<div class="ai-loading"><div class="spinner"></div> Thinking...</div>';
            this.resultBox.classList.add('loading');
        }

        // Get current page content context
        const contentDiv = document.querySelector('.reader-content');
        let storyContent = contentDiv ? contentDiv.textContent : '';
        storyContent = storyContent.substring(0, 3000); // Truncate to 3000 chars

        try {
            const formData = new FormData();
            formData.append('csrf_token', this.csrfToken);
            formData.append('story_id', this.storyId);
            formData.append('action_type', action);
            formData.append('story_context', storyContent);
            if (customPrompt) {
                formData.append('custom_prompt', customPrompt);
            }

            const response = await fetch('index.php?action=ai_proxy', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (this.resultBox) {
                this.resultBox.classList.remove('loading');
                if (data.success) {
                    this.resultBox.innerHTML = `<div class="ai-response">${data.result.replace(/\n/g, '<br>')}</div>`;
                } else {
                    this.resultBox.innerHTML = `<div class="ai-error">${data.error || 'Failed to get AI response. Please check your API key setup.'}</div>`;
                }
            }
        } catch (error) {
            if (this.resultBox) {
                this.resultBox.classList.remove('loading');
                this.resultBox.innerHTML = `<div class="ai-error">Network error. Please try again.</div>`;
            }
        }
    }
}

/**
 * Reading Controls Initialization
 */
function initReadingControls() {
    // Theme toggle
    const themeSelect = document.getElementById('reading-theme-select');
    if (themeSelect) {
        const savedTheme = localStorage.getItem('inkwell_theme') || 'light';
        document.documentElement.setAttribute('data-reading', savedTheme);
        themeSelect.value = savedTheme;

        themeSelect.addEventListener('change', (e) => {
            const theme = e.target.value;
            document.documentElement.setAttribute('data-reading', theme);
            localStorage.setItem('inkwell_theme', theme);
        });
    }

    // Font size controls
    const increaseFontBtn = document.getElementById('btn-font-increase');
    const decreaseFontBtn = document.getElementById('btn-font-decrease');
    const rootHtml = document.documentElement;
    
    let currentSize = parseInt(localStorage.getItem('inkwell_font_size')) || 16;
    rootHtml.style.fontSize = `${currentSize}px`;

    if (increaseFontBtn) {
        increaseFontBtn.addEventListener('click', () => {
            if (currentSize < 24) {
                currentSize++;
                rootHtml.style.fontSize = `${currentSize}px`;
                localStorage.setItem('inkwell_font_size', currentSize);
            }
        });
    }

    if (decreaseFontBtn) {
        decreaseFontBtn.addEventListener('click', () => {
            if (currentSize > 13) {
                currentSize--;
                rootHtml.style.fontSize = `${currentSize}px`;
                localStorage.setItem('inkwell_font_size', currentSize);
            }
        });
    }

    // Focus mode
    const focusToggle = document.getElementById('btn-focus-mode');
    if (focusToggle) {
        focusToggle.addEventListener('click', () => {
            document.body.classList.toggle('focus-mode');
        });
    }
}

/**
 * Main Initialization
 */
document.addEventListener('DOMContentLoaded', () => {
    const config = window.INKWELL_CONFIG;
    if (!config) {
        console.error("INKWELL_CONFIG is missing!");
        return;
    }

    // 1. Process HTML content into pages
    const pages = splitIntoPages(config.rawContent || '', 700);

    // 2. Init Reading Controls
    initReadingControls();

    // 3. Init Reader
    const reader = new InkwellReader({
        pages: pages,
        container: '.reader-content',
        storyId: config.storyId,
        csrfToken: config.csrfToken,
        startPage: config.startPage || 1
    });

    // 4. Init TTS
    const tts = new TTSController();

    // 5. Init Music Player
    if (config.musicFile) {
        const musicPlayer = new MusicPlayer({
            musicFile: config.musicFile,
            startPage: config.musicStartPage,
            endPage: config.musicEndPage
        });
        
        // Initial check in case we start on a page that should play music
        musicPlayer.checkPage(reader.currentPage);
    }

    // 6. Init AI Panel
    if (config.hasAI) {
        const aiPanel = new AIPanel(config.storyId, config.csrfToken);
    }
});
