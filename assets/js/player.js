document.addEventListener('DOMContentLoaded', function () {
    // -- 0. Admin config (injected by PHP) ------------------------------------
    const playerConfig = window.softgmAiAudioPlayerConfig || {};

    // -- 0a. Analytics tracker ------------------------------------------------
    (function initTracker() {
        var cfg = window.softgmAiAudioPlayerConfig || {};
        if (!cfg.trackNonce || !cfg.ajaxurl) return;

        var postId = (document.getElementById('ai-audio-player-root') || {}).dataset;
        var pid = postId ? (parseInt(postId.postId, 10) || 0) : 0;
        if (!pid) return;

        var AJAXURL   = cfg.ajaxurl;
        var NONCE     = cfg.trackNonce;
        var lastEvent = {}; // throttle: ثبت آخرین زمان هر event_type
        var THROTTLE  = 2000; // ms
        var playStart = 0;
        var totalListened = 0;

        function sendEvent(eventType, data) {
            var now = Date.now();
            // throttle: یک event_type در هر THROTTLE ms یک‌بار
            if (lastEvent[eventType] && (now - lastEvent[eventType]) < THROTTLE) return;
            lastEvent[eventType] = now;

            var fd = new FormData();
            fd.append('action',     'softgm_ai_audio_track_event');
            fd.append('nonce',      NONCE);
            fd.append('post_id',    pid);
            fd.append('event_type', eventType);
            if (data) fd.append('event_data', JSON.stringify(data));

            // Fire-and-forget با priority=background
            if (navigator.sendBeacon) {
                navigator.sendBeacon(AJAXURL, fd);
            } else {
                fetch(AJAXURL, { method: 'POST', body: fd, keepalive: true }).catch(function(){});
            }
        }

        // --- view: وقتی پلیر وارد viewport شد ---
        var viewSent = false;
        var playerEl = document.getElementById('ai-audio-player-root');
        if (playerEl && 'IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting && !viewSent) {
                        viewSent = true;
                        sendEvent('view', {});
                        observer.disconnect();
                    }
                });
            }, { threshold: 0.2 });
            observer.observe(playerEl);
        } else if (playerEl) {
            // fallback: فوری ثبت کن
            sendEvent('view', {});
        }

        // --- play, pause, complete ---
        var audioEl = document.getElementById('ai-audio-element');
        if (audioEl) {
            // playSent: فقط یک بار در هر page load ثبت می‌شه
            // اگه ریلود بشه JS reset می‌شه و دوباره یه play جدید حساب می‌شه
            var playSent = false;

            audioEl.addEventListener('play', function() {
                playStart = Date.now();
                if (!playSent) {
                    playSent = true;
                    sendEvent('play', {});
                }
            });
            audioEl.addEventListener('pause', function() {
                if (playStart > 0) {
                    totalListened += (Date.now() - playStart) / 1000;
                    playStart = 0;
                }
                // pause رو ذخیره نمی‌کنیم — فقط برای محاسبه زمان گوش دادن بود
            });
            audioEl.addEventListener('timeupdate', function() {
                if (!audioEl.duration) return;
                var pct = (audioEl.currentTime / audioEl.duration) * 100;
                if (pct >= 95 && !window._aadCompleteSent) {
                    window._aadCompleteSent = true;
                    var listened = totalListened + (playStart > 0 ? (Date.now() - playStart) / 1000 : 0);
                    sendEvent('complete', { listened_seconds: Math.round(listened) });
                }
            });
        }


        // --- speed_change ---
        document.addEventListener('click', function(e) {
            var btn = e.target.closest ? e.target.closest('.ai-audio-speed-btn') : null;
            if (!btn) return;
            var speed = parseFloat(btn.dataset.speed || '1');
            lastEvent['speed_change'] = 0; // reset throttle برای speed
            sendEvent('speed_change', { speed: speed });
        }, true);

        // --- hl_color ---
        document.addEventListener('click', function(e) {
            var swatch = e.target.closest ? e.target.closest('.ai-audio-hl-swatch') : null;
            if (!swatch) return;
            var color = swatch.dataset.hl || '';
            lastEvent['hl_color'] = 0; // reset throttle
            sendEvent('hl_color', { color: color });
        }, true);
    })();


    // -- 1. Element references ------------------------------------------------
    const playerRoot = document.getElementById('ai-audio-player-root');
    const dataElement = document.getElementById('ai-audio-chunks-data');
    const audio = document.getElementById('ai-audio-element');

    if (!playerRoot || !audio) return;

    function isValidContentWrapper(el) {
        if (!el || el === document.body) return false;
        // هرگز هدر، فوتر، منو یا آیتم‌های اسلایدر/لوپ را به عنوان کانتینر متن مقاله قبول نکن
        if (el.closest('header, footer, nav, [data-elementor-type="header"], [data-elementor-type="footer"], [data-elementor-type="loop-item"], .elementor-location-header, .elementor-location-footer, .swiper-slide')) {
            return false;
        }
        if (el.matches && el.matches('header, footer, nav, .elementor-location-header, .elementor-location-footer, .swiper-slide, [data-elementor-type="header"], [data-elementor-type="footer"], [data-elementor-type="loop-item"]')) {
            return false;
        }
        return true;
    }

    let rawWrapper = document.getElementById('ai-audio-content-wrapper');
    let contentWrapper = null;

    if (rawWrapper && isValidContentWrapper(rawWrapper)) {
        contentWrapper = rawWrapper;
    }

    if (!contentWrapper) {
        const candidates = document.querySelectorAll(
            '.elementor-widget-theme-post-content, .elementor-location-single, .entry-content, .post-content, .woocommerce-product-details__short-description, article, main'
        );
        for (let i = 0; i < candidates.length; i++) {
            if (isValidContentWrapper(candidates[i])) {
                contentWrapper = candidates[i];
                break;
            }
        }
    }

    if (!contentWrapper) {
        contentWrapper = document.body;
    }

    if (contentWrapper && contentWrapper !== document.body) {
        // اگر کانتینر درون المنتور است، به کانتینر سینگل المنتور گسترش یابد (اما هرگز هدر یا فوتر نباشد)
        const elemContainer = contentWrapper.closest('.elementor[data-elementor-id]:not(.elementor-location-header):not(.elementor-location-footer):not([data-elementor-type="header"]):not([data-elementor-type="footer"]):not([data-elementor-type="loop-item"])');
        if (elemContainer && !elemContainer.contains(playerRoot) && isValidContentWrapper(elemContainer)) {
            if (elemContainer.classList.contains('elementor-location-single') || elemContainer.classList.contains('type-post') || elemContainer.classList.contains('type-page')) {
                contentWrapper = elemContainer;
            }
        }
    }

    // -- 2. Parse timing data -------------------------------------------------
    let wordsData = [];
    if (dataElement && dataElement.textContent) {
        try {
            const parsed = JSON.parse(dataElement.textContent);
            if (Array.isArray(parsed)) {
                wordsData = parsed;
            } else if (parsed && Array.isArray(parsed.chunks)) {
                wordsData = parsed.chunks;
            }
        } catch (e) {
            console.error('AI Audio: failed to parse timing data', e);
        }
    }

    // -- 3. Control elements --------------------------------------------------
    const fabBtn = document.getElementById('ai-audio-fab-btn');
    const stopBtn = document.getElementById('ai-audio-stop-btn');
    const closeBtn = document.getElementById('ai-audio-close-btn');
    const playPauseBtn = document.getElementById('ai-audio-play-pause-btn');
    const progressContainer = document.getElementById('ai-audio-progress-container');
    const progressFill = document.getElementById('ai-audio-progress-fill');
    const progressHandle = document.getElementById('ai-audio-progress-handle');
    const timerText = document.getElementById('ai-audio-timer');
    const durationText = document.getElementById('ai-audio-duration');
    const themeToggleBtn = document.getElementById('ai-audio-theme-toggle-btn');
    const seekBackBtn = document.getElementById('ai-audio-seek-back');
    const seekFwdBtn = document.getElementById('ai-audio-seek-fwd');
    const barOpenerBtn = document.getElementById('ai-audio-bar-opener');
    const highlightToggle = document.getElementById('ai-audio-highlight-toggle');
    const scrollToggle = document.getElementById('ai-audio-scroll-toggle');
    const ctaBanner = document.getElementById('ai-audio-cta-banner');
    const ctaPlayBtn = document.getElementById('ai-audio-cta-play-btn');
    const speedBtns = document.querySelectorAll('.ai-audio-speed-btn');
    const hlSwatches = document.querySelectorAll('.ai-audio-hl-swatch');
    const barSpeedBtn = document.getElementById('ai-audio-bar-speed-btn');
    const speedValDisplay = document.getElementById('ai-audio-speed-val-display');
    const drawerToggleBtn = document.getElementById('ai-audio-drawer-toggle-btn');
    const drawerCloseBtn = document.getElementById('ai-audio-drawer-close-btn');
    const accordionDrawer = document.getElementById('ai-audio-accordion-drawer');

    const playIcon = playPauseBtn ? playPauseBtn.querySelector('.play-icon') : null;
    const pauseIcon = playPauseBtn ? playPauseBtn.querySelector('.pause-icon') : null;

    // -- 4. Persist user settings (LocalStorage) ------------------------------
    const storedHighlight = localStorage.getItem('ai-audio-highlight');
    const storedScroll = localStorage.getItem('ai-audio-scroll');
    const storedSpeed = parseFloat(localStorage.getItem('ai-audio-speed') || '1');

    if (storedHighlight !== null && highlightToggle) highlightToggle.checked = storedHighlight === 'true';
    if (storedScroll !== null && scrollToggle) scrollToggle.checked = storedScroll === 'true';

    // -- 4a. Player Dark Mode Engine (Auto, User toggle, Site sync) -----------
    function detectSiteDarkMode() {
        const darkClasses = [
            'dark', 'dark-mode', 'theme-dark', 'is-dark',
            'wp-dark-mode-active', 'night', 'night-mode', 'elementor-dark'
        ];
        const docEl = document.documentElement;
        const bodyEl = document.body;
        for (let i = 0; i < darkClasses.length; i++) {
            const cls = darkClasses[i];
            if ((docEl && docEl.classList.contains(cls)) || (bodyEl && bodyEl.classList.contains(cls))) {
                return true;
            }
        }

        const themeAttr = (docEl && docEl.getAttribute('data-theme')) ||
                          (bodyEl && bodyEl.getAttribute('data-theme')) ||
                          (docEl && docEl.getAttribute('data-bs-theme')) ||
                          (bodyEl && bodyEl.getAttribute('data-bs-theme')) ||
                          (docEl && docEl.getAttribute('data-color-mode')) ||
                          (bodyEl && bodyEl.getAttribute('data-color-mode'));
        if (themeAttr && (themeAttr === 'dark' || themeAttr === 'night')) {
            return true;
        }

        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return true;
        }

        return false;
    }

    function applyPlayerTheme(mode) {
        let isDark = false;
        if (mode === 'dark') {
            isDark = true;
        } else if (mode === 'light') {
            isDark = false;
        } else {
            isDark = detectSiteDarkMode();
        }

        if (isDark) {
            playerRoot.classList.add('aap-dark');
            playerRoot.setAttribute('data-aap-theme', 'dark');
        } else {
            playerRoot.classList.remove('aap-dark');
            playerRoot.setAttribute('data-aap-theme', 'light');
        }
    }

    const adminThemeSetting = (playerConfig.darkMode || playerRoot.dataset.themeSetting || 'auto').toLowerCase();

    function refreshTheme() {
        const userPref = localStorage.getItem('ai-audio-player-theme');
        if (userPref === 'dark' || userPref === 'light') {
            applyPlayerTheme(userPref);
        } else {
            applyPlayerTheme(adminThemeSetting);
        }
    }

    refreshTheme();

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const isCurrentlyDark = playerRoot.classList.contains('aap-dark');
            const newMode = isCurrentlyDark ? 'light' : 'dark';
            try {
                localStorage.setItem('ai-audio-player-theme', newMode);
            } catch (err) {}
            applyPlayerTheme(newMode);
        });
    }

    if ('MutationObserver' in window) {
        const themeObserver = new MutationObserver(function () {
            const userPref = localStorage.getItem('ai-audio-player-theme');
            if (!userPref && adminThemeSetting === 'auto') {
                refreshTheme();
            }
        });
        if (document.documentElement) {
            themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme', 'data-color-mode'] });
        }
        if (document.body) {
            themeObserver.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme', 'data-color-mode'] });
        }
    }

    if (window.matchMedia) {
        try {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                const userPref = localStorage.getItem('ai-audio-player-theme');
                if (!userPref && adminThemeSetting === 'auto') {
                    refreshTheme();
                }
            });
        } catch (e) {}
    }

    // -- 4b. Intro wave animation (from admin config) -------------------------
    if (playerConfig.introWave) {
        const introKey = 'ai-audio-intro-shown-' + (playerRoot.dataset.postId || '');
        if (!localStorage.getItem(introKey)) {
            localStorage.setItem(introKey, '1');

            function runIntroWave() {
                const fabEl = playerRoot.querySelector('.ai-audio-fab') || playerRoot;
                const fabRect = fabEl.getBoundingClientRect();
                const vw = window.innerWidth;
                const vh = window.innerHeight;
                const ox = fabRect.width > 0 ? fabRect.left + fabRect.width / 2
                    : (playerRoot.style.right !== undefined && !playerRoot.style.left) ? vw - 48 : 48;
                const oy = fabRect.height > 0 ? fabRect.top + fabRect.height / 2
                    : vh - 48;
                const maxR = Math.sqrt(
                    Math.max(ox, vw - ox) ** 2 + Math.max(oy, vh - oy) ** 2
                );

                const overlay = document.createElement('div');
                overlay.id = 'ai-audio-intro-overlay';
                overlay.style.cssText = 'position:fixed;inset:0;z-index:9999998;pointer-events:none;overflow:hidden';
                overlay.innerHTML = '<svg id="ai-audio-intro-svg"' +
                    ' xmlns="http://www.w3.org/2000/svg"' +
                    ' viewBox="0 0 ' + vw + ' ' + vh + '"' +
                    ' style="position:absolute;inset:0;width:100%;height:100%;opacity:0">' +
                    '<defs><radialGradient id="aap-rg2" cx="' + ox + '" cy="' + oy + '" r="' + maxR + '" gradientUnits="userSpaceOnUse">' +
                    '<stop offset="0%" stop-color="var(--aap-accent,#4f46e5)" stop-opacity="0.30"/>' +
                    '<stop offset="55%" stop-color="var(--aap-accent,#4f46e5)" stop-opacity="0.10"/>' +
                    '<stop offset="100%" stop-color="var(--aap-accent,#4f46e5)" stop-opacity="0"/>' +
                    '</radialGradient></defs>' +
                    '<circle id="aap-iw1" cx="' + ox + '" cy="' + oy + '" r="0" fill="url(#aap-rg2)"/>' +
                    '<circle id="aap-iw2" cx="' + ox + '" cy="' + oy + '" r="0" fill="url(#aap-rg2)" opacity="0.55"/>' +
                    '<circle id="aap-iw3" cx="' + ox + '" cy="' + oy + '" r="0" fill="url(#aap-rg2)" opacity="0.30"/>' +
                    '</svg>';
                document.body.appendChild(overlay);

                const svg = overlay.querySelector('#ai-audio-intro-svg');
                const c1 = overlay.querySelector('#aap-iw1');
                const c2 = overlay.querySelector('#aap-iw2');
                const c3 = overlay.querySelector('#aap-iw3');
                const dur = 1800;
                const start = performance.now();

                function animFrame(now) {
                    const raw = (now - start) / dur;
                    const t = Math.min(1, raw);
                    function easeOut(x) { return 1 - Math.pow(1 - x, 3); }
                    const r1 = easeOut(Math.max(0, Math.min(1, (t - 0.00) / 0.88))) * maxR;
                    const r2 = easeOut(Math.max(0, Math.min(1, (t - 0.08) / 0.88))) * maxR * 0.82;
                    const r3 = easeOut(Math.max(0, Math.min(1, (t - 0.16) / 0.88))) * maxR * 0.60;
                    c1.setAttribute('r', r1);
                    c2.setAttribute('r', r2);
                    c3.setAttribute('r', r3);
                    const alpha = t < 0.20 ? t / 0.20 : 1 - ((t - 0.20) / 0.80);
                    svg.style.opacity = Math.max(0, alpha) * 0.88;
                    if (t < 1) {
                        requestAnimationFrame(animFrame);
                    } else {
                        overlay.remove();
                    }
                }
                requestAnimationFrame(animFrame);
            }

            setTimeout(runIntroWave, 300);
        }
    }

    // Apply admin-configured default highlight color
    if (playerConfig.hlDefaultColor && !localStorage.getItem('ai-audio-hl-color')) {
        localStorage.setItem('ai-audio-hl-color', playerConfig.hlDefaultColor);
    }

    // Apply admin-configured fab label
    if (playerConfig.fabLabel) {
        const badge = playerRoot.querySelector('.ai-audio-fab-badge');
        if (badge) badge.textContent = playerConfig.fabLabel;
    }

    highlightToggle.addEventListener('change', function () {
        localStorage.setItem('ai-audio-highlight', this.checked);
        if (!this.checked) clearAllHighlights();
    });
    scrollToggle.addEventListener('change', function () {
        localStorage.setItem('ai-audio-scroll', this.checked);
    });

    // -- 5. Speed control & Accordion Drawer -----------------------------------
    function formatSpeedPersian(speed) {
        var persianMap = { '0': '۰', '1': '۱', '2': '۲', '3': '۳', '4': '۴', '5': '۵', '6': '۶', '7': '۷', '8': '۸', '9': '۹', '.': '٫' };
        return String(speed).replace(/[0-9.]/g, function (ch) { return persianMap[ch] || ch; }) + '×';
    }

    function applySpeed(speed) {
        audio.playbackRate = speed;
        localStorage.setItem('ai-audio-speed', speed);
        speedBtns.forEach(function (btn) {
            btn.classList.toggle('active', parseFloat(btn.dataset.speed) === speed);
        });
        if (speedValDisplay) {
            speedValDisplay.textContent = formatSpeedPersian(speed);
        }
    }

    applySpeed(storedSpeed);

    speedBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applySpeed(parseFloat(this.dataset.speed));
        });
    });

    // Quick speed pill button: cycle through [1, 1.25, 1.5, 2, 0.75]
    var speedCycle = [1, 1.25, 1.5, 2, 0.75];
    if (barSpeedBtn) {
        barSpeedBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var current = audio.playbackRate || 1;
            var nextIdx = 0;
            for (var i = 0; i < speedCycle.length; i++) {
                if (Math.abs(speedCycle[i] - current) < 0.05) {
                    nextIdx = (i + 1) % speedCycle.length;
                    break;
                }
            }
            applySpeed(speedCycle[nextIdx]);
        });
    }

    // Accordion / Popover drawer toggle & close
    if (drawerToggleBtn && accordionDrawer) {
        drawerToggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var isOpen = accordionDrawer.classList.toggle('is-open');
            drawerToggleBtn.classList.toggle('is-active', isOpen);
        });
    }

    if (drawerCloseBtn && accordionDrawer) {
        drawerCloseBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            accordionDrawer.classList.remove('is-open');
            if (drawerToggleBtn) drawerToggleBtn.classList.remove('is-active');
        });
    }

    document.addEventListener('click', function (e) {
        if (accordionDrawer && accordionDrawer.classList.contains('is-open')) {
            if (!accordionDrawer.contains(e.target) && (!drawerToggleBtn || !drawerToggleBtn.contains(e.target))) {
                accordionDrawer.classList.remove('is-open');
                if (drawerToggleBtn) drawerToggleBtn.classList.remove('is-active');
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && accordionDrawer && accordionDrawer.classList.contains('is-open')) {
            accordionDrawer.classList.remove('is-open');
            if (drawerToggleBtn) drawerToggleBtn.classList.remove('is-active');
        }
    });

    // -- 5b. Highlight & Player Theme color picker (Unified Theme) -----------
    var hlPalette = {
        indigo: {
            accent: '#6366f1',
            accent2: '#4f46e5',
            rgb: '99, 102, 241',
            bg: '#c7d2fe',
            text: '#1e1b4b',
            ring: 'rgba(199, 210, 254, 0.45)'
        },
        amber: {
            accent: '#f59e0b',
            accent2: '#d97706',
            rgb: '245, 158, 11',
            bg: '#f6b93b',
            text: '#0b1a3f',
            ring: 'rgba(246, 185, 59, 0.45)'
        },
        emerald: {
            accent: '#10b981',
            accent2: '#059669',
            rgb: '16, 185, 129',
            bg: '#34d399',
            text: '#064e3b',
            ring: 'rgba(52, 211, 153, 0.45)'
        },
        rose: {
            accent: '#f43f5e',
            accent2: '#e11d48',
            rgb: '244, 63, 94',
            bg: '#fda4af',
            text: '#4c0519',
            ring: 'rgba(253, 164, 175, 0.45)'
        },
        sky: {
            accent: '#0ea5e9',
            accent2: '#0284c7',
            rgb: '14, 165, 233',
            bg: '#38bdf8',
            text: '#082f49',
            ring: 'rgba(56, 189, 248, 0.45)'
        },
        purple: {
            accent: '#8b5cf6',
            accent2: '#7c3aed',
            rgb: '139, 92, 246',
            bg: '#c7d2fe',
            text: '#1e1b4b',
            ring: 'rgba(199, 210, 254, 0.45)'
        },
    };

    function applyHlColor(key) {
        var p = hlPalette[key];
        if (!p) return;

        // 1. Update or create the FOUC guard style element so its !important rules never block theme updates
        var guardStyle = document.getElementById('ai-audio-fouc-guard-style');
        if (!guardStyle) {
            guardStyle = document.createElement('style');
            guardStyle.id = 'ai-audio-fouc-guard-style';
            (document.head || document.documentElement).appendChild(guardStyle);
        }
        guardStyle.textContent = ':root, .ai-audio-floating-player, .ai-audio-fab, .ai-audio-floating-player * {' +
            '--aap-accent:' + p.accent + ' !important;' +
            '--aap-accent-2:' + p.accent2 + ' !important;' +
            '--aap-accent-rgb:' + p.rgb + ' !important;' +
            '--aap-accent-soft:rgba(' + p.rgb + ',0.12) !important;' +
            '--aap-hl-bg:' + p.bg + ' !important;' +
            '--aap-hl-text:' + p.text + ' !important;' +
            '--aap-hl-ring:' + p.ring + ' !important;' +
        '}';

        // 2. Update Highlight variables on root and player
        document.documentElement.style.setProperty('--aap-hl-bg', p.bg);
        document.documentElement.style.setProperty('--aap-hl-text', p.text);
        document.documentElement.style.setProperty('--aap-hl-ring', p.ring);
        document.documentElement.style.setProperty('--aap-accent', p.accent);
        document.documentElement.style.setProperty('--aap-accent-2', p.accent2);
        document.documentElement.style.setProperty('--aap-accent-rgb', p.rgb);
        document.documentElement.style.setProperty('--aap-accent-soft', 'rgba(' + p.rgb + ', 0.12)');

        if (playerRoot) {
            playerRoot.style.setProperty('--aap-hl-bg', p.bg);
            playerRoot.style.setProperty('--aap-hl-text', p.text);
            playerRoot.style.setProperty('--aap-hl-ring', p.ring);

            // 3. Synchronize Player Accent Color (Buttons, FAB, Progress, Sliders)
            playerRoot.style.setProperty('--aap-accent', p.accent);
            playerRoot.style.setProperty('--aap-accent-2', p.accent2);
            playerRoot.style.setProperty('--aap-accent-rgb', p.rgb);
            playerRoot.style.setProperty('--aap-accent-soft', 'rgba(' + p.rgb + ', 0.12)');
        }

        try {
            localStorage.setItem('ai-audio-hl-color', key);
        } catch (e) {}

        hlSwatches.forEach(function (s) { s.classList.toggle('active', s.dataset.hl === key); });
    }

    var storedHlColor = localStorage.getItem('ai-audio-hl-color') || playerConfig.hlDefaultColor || 'indigo';
    applyHlColor(storedHlColor);

    hlSwatches.forEach(function (swatch) {
        swatch.addEventListener('click', function () {
            applyHlColor(this.dataset.hl);
            // Track analytics event for theme/color change
            if (typeof analytics !== 'undefined' && analytics.trackHlColor) {
                analytics.trackHlColor(this.dataset.hl);
            }
        });
    });

    const hlColorsContainer = document.getElementById('ai-audio-hl-colors');
    if (hlColorsContainer) {
        hlColorsContainer.addEventListener('click', function (e) {
            var swatch = e.target.closest ? e.target.closest('.ai-audio-hl-swatch') : null;
            if (!swatch) return;
            var key = swatch.dataset.hl;
            if (key) {
                applyHlColor(key);
            }
        });
    }

    // -- 6. Tokenize DOM text nodes -------------------------------------------
    function normalizeDomToken(str) {
        if (!str) return '';
        return str;
    }

    // -- TOC / non-narrated blocks detection ----------------------------------
    // فهرست مطالب هیچ‌وقت به سرویس صوتی ارسال نمی‌شود، پس نباید توکنایز/هایلایت شود.
    var TOC_TOKEN_RE = /(^|[\s_-])(toc|tocbot|table[-_]?of[-_]?contents?|tableofcontents|lwptoc|ez-toc|rank-math-toc|rank-math-toc-block|toc_container|toc-container|toc-wrapper|toc-widget|post-toc|article-toc|content-toc|kb-table-of-content|uagb-toc|elementor-toc|fixedtoc|ftwp|easy-toc|wpsm_toc|simpletoc|heateor-toc|yoast-table-of-contents|wp-block-table-of-contents|wp-block-rank-math-toc-block)([\s_-]|$)/i;
    var TOC_LABEL_RE = /(فهرست\s*(مطالب|محتوا|مندرجات)?|table\s+of\s+contents|^contents$)/i;

    function isTocElement(node) {
        if (!node || node.nodeType !== Node.ELEMENT_NODE) return false;

        if (node.hasAttribute && (node.hasAttribute('data-ai-audio-ignore') || node.hasAttribute('data-toc'))) return true;

        var cls = (typeof node.className === 'string') ? node.className : (node.getAttribute ? (node.getAttribute('class') || '') : '');
        var id = node.id || '';

        if (id && (TOC_TOKEN_RE.test(id) || /^(toc|toc_container|ez-toc-container|lwptoc|rank-math-toc)/i.test(id))) return true;
        if (cls && (TOC_TOKEN_RE.test(cls) || /(^|\s)(ez-toc|lwptoc|rank-math-toc|wp-block-table-of-contents|elementor-widget-table-of-contents|elementor-toc|ai-audio-ignore)/i.test(cls))) return true;

        if (node.getAttribute) {
            var role = node.getAttribute('role');
            var label = node.getAttribute('aria-label') || '';
            if (role === 'navigation' && label) return true;
            if (label && TOC_LABEL_RE.test(label.trim()) && /^(DIV|SECTION|ASIDE|NAV|UL|OL)$/i.test(node.nodeName)) return true;
            var dwt = node.getAttribute('data-widget_type') || '';
            if (/table-of-contents/i.test(dwt)) return true;
        }
        return false;
    }

    function shouldSkipElement(node) {
        if (!node || node.nodeType !== Node.ELEMENT_NODE) return false;

        var tag = node.nodeName.toUpperCase();

        // Always include H1 post title or entry/post title elements
        if (tag === 'H1') return false;
        if (node.classList) {
            if (
                node.classList.contains('entry-title') ||
                node.classList.contains('post-title') ||
                node.classList.contains('page-title')
            ) {
                return false;
            }
        }

        if (
            tag === 'SCRIPT' ||
            tag === 'STYLE' ||
            tag === 'NOSCRIPT' ||
            tag === 'TEXTAREA' ||
            tag === 'INPUT' ||
            tag === 'BUTTON' ||
            tag === 'SELECT' ||
            tag === 'OPTION' ||
            tag === 'PRE' ||
            tag === 'CODE' ||
            tag === 'KBD' ||
            tag === 'SAMP' ||
            tag === 'SVG' ||
            tag === 'IFRAME' ||
            tag === 'NAV' ||
            tag === 'FOOTER' ||
            tag === 'ASIDE' ||
            tag === 'MATH'
        ) {
            return true;
        }

        if (tag === 'HEADER') {
            if (node.classList && (node.classList.contains('site-header') || node.id === 'masthead')) {
                return true;
            }
            if (node.querySelector && !node.querySelector('h1, .entry-title, .post-title')) {
                return true;
            }
        }

        if (node.id === 'wpadminbar' || node.id === 'ai-audio-floating-player') {
            return true;
        }

        // فهرست مطالب (افزونه‌ها و قالب‌های مختلف)
        if (isTocElement(node)) {
            return true;
        }

        if (node.classList) {
            if (
                node.classList.contains('ai-audio-floating-player') ||
                node.classList.contains('ez-toc-container') ||
                node.classList.contains('ez-toc-wrap') ||
                node.classList.contains('ez-toc-widget') ||
                node.classList.contains('ez-toc-v2_0') ||
                node.classList.contains('toc') ||
                node.classList.contains('table-of-contents') ||
                node.classList.contains('sharedaddy') ||
                node.classList.contains('jp-relatedposts') ||
                node.classList.contains('comments-area')
            ) {
                return true;
            }
        }

        return false;
    }

    function tokenizeTextNodes(element) {
        var wordCount = 0;

        function traverse(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                var rawText = node.textContent;
                if (!rawText) return;

                // مهم: اگر نود فقط شامل فاصله‌ها، اینترها، نیم‌فاصله یا علائم نگارشی است
                // و هیچ کلمه‌ای (حرف یا رقم) ندارد، به هیچ وجه نود را دستکاری نکن تا ساختار و فواصل پاراگراف‌ها حفظ شود
                if (!/[\p{L}\p{N}]/u.test(rawText)) {
                    return;
                }

                var parts = rawText.split(/(\s+)/);
                var fragment = document.createDocumentFragment();

                parts.forEach(function (part) {
                    if (!part) return;
                    if (/^\s+$/.test(part)) {
                        fragment.appendChild(document.createTextNode(part));
                    } else if (part.length > 0) {
                        var match = part.match(/^([\p{P}\s]*)(.*?)([\p{P}\s]*)$/u);
                        if (match) {
                            if (match[1]) fragment.appendChild(document.createTextNode(match[1]));
                            if (match[2]) {
                                var hasLetter = /[\p{L}\p{N}]/u.test(match[2]);
                                if (hasLetter) {
                                    var span = document.createElement('span');
                                    span.className = 'ai-audio-word';
                                    span.dataset.wordIndex = wordCount;
                                    span.textContent = match[2];
                                    fragment.appendChild(span);
                                    wordCount++;
                                } else {
                                    fragment.appendChild(document.createTextNode(match[2]));
                                }
                            }
                            if (match[3]) fragment.appendChild(document.createTextNode(match[3]));
                        } else {
                            fragment.appendChild(document.createTextNode(part));
                        }
                    }
                });
                node.parentNode.replaceChild(fragment, node);
            } else {
                if (!shouldSkipElement(node)) {
                    Array.from(node.childNodes).forEach(traverse);
                }
            }
        }

        traverse(element);
    }

    if (contentWrapper) {
        tokenizeTextNodes(contentWrapper);
    }

    function cleanTextForMatching(str) {
        if (!str) return '';
        return str
            .replace(/\u00A0/g, ' ')
            .replace(/[\u200B\u200C\u200D\uFEFF]/g, '')
            .toLowerCase()
            .replace(/\u064A/g, '\u06CC')
            .replace(/\u0643/g, '\u06A9')
            // نرمال‌سازی فونتیک فارسی (مطابق راهنمای جامع AGENTS.md)
            .replace(/[ثص]/g, 'س')
            .replace(/ح/g, 'ه')
            .replace(/[ذضظ]/g, 'ز')
            .replace(/ط/g, 'ت')
            .replace(/غ/g, 'ق')
            .replace(/[آأإؤء]/g, 'ا')
            .replace(/ئ/g, 'ی')
            // یکسان‌سازی ارقام فارسی و عربی به انگلیسی
            .replace(/[\u0660\u06F0]/g, '0')
            .replace(/[\u0661\u06F1]/g, '1')
            .replace(/[\u0662\u06F2]/g, '2')
            .replace(/[\u0663\u06F3]/g, '3')
            .replace(/[\u0664\u06F4]/g, '4')
            .replace(/[\u0665\u06F5]/g, '5')
            .replace(/[\u0666\u06F6]/g, '6')
            .replace(/[\u0667\u06F7]/g, '7')
            .replace(/[\u0668\u06F8]/g, '8')
            .replace(/[\u0669\u06F9]/g, '9')
            .replace(/[\u064B-\u065F\u0670\u0654\u0655]/g, '')
            .replace(/[\p{P}\s\u200c]/gu, '');
    }

    function alignWordTimings(timingData) {
        if (!contentWrapper) return [];
        var bodySpans = Array.from(contentWrapper.querySelectorAll('.ai-audio-word')).filter(function (sp) {
            // اگر فهرست مطالب به هر دلیل قبل از این مرحله توکنایز شده بود یا دیرتر ساخته شد، آن را نادیده بگیر
            for (var p = sp.parentElement; p && p !== contentWrapper; p = p.parentElement) {
                if (isTocElement(p)) return false;
            }
            return true;
        });

        // بررسی عنوان H1
        var titleEl = document.querySelector('h1.entry-title, h1.post-title, h1.page-title, h1.elementor-heading-title, h1');
        var titleSpans = [];
        if (titleEl && !contentWrapper.contains(titleEl)) {
            tokenizeTextNodes(titleEl);
            titleSpans = Array.from(titleEl.querySelectorAll('.ai-audio-word'));
        } else {
            for (var s = 0; s < Math.min(15, bodySpans.length); s++) {
                if (bodySpans[s].closest('h1')) {
                    titleSpans.push(bodySpans[s]);
                } else if (titleSpans.length > 0) {
                    break;
                }
            }
        }

        var M = timingData.length;
        if (M === 0 || (bodySpans.length === 0 && titleSpans.length === 0)) {
            return timingData.map(function (w) { return Object.assign({}, w, { element: null }); });
        }

        var cleanTiming = timingData.map(function(w) { return cleanTextForMatching(w.text); });
        var cleanTitle = titleSpans.map(function(s) { return cleanTextForMatching(s.textContent); });
        var cleanBody = bodySpans.map(function(s) { return cleanTextForMatching(s.textContent); });

        // ── تشخیص هوشمند: آیا صوت هوش مصنوعی شامل عنوان مقاله است یا مستقیماً از متن بدنه شروع شده؟ ──
        var audioContainsTitle = false;
        if (titleSpans.length > 0 && cleanTiming.length > 0) {
            var titleMatchCount = 0;
            var checkLen = Math.min(titleSpans.length, 4, cleanTiming.length);
            for (var c = 0; c < checkLen; c++) {
                if (cleanTitle[c] && cleanTiming[c] && (cleanTitle[c] === cleanTiming[c] || cleanTitle[c].includes(cleanTiming[c]) || cleanTiming[c].includes(cleanTitle[c]))) {
                    titleMatchCount++;
                }
            }
            if (titleMatchCount >= Math.min(2, checkLen)) {
                audioContainsTitle = true;
            }
        }

        var domSpans = [];
        if (audioContainsTitle) {
            if (titleEl && !contentWrapper.contains(titleEl)) {
                domSpans = titleSpans.concat(bodySpans);
            } else {
                domSpans = bodySpans;
            }
        } else {
            domSpans = bodySpans;
        }

        var N = domSpans.length;
        if (N === 0) {
            return timingData.map(function (w) { return Object.assign({}, w, { element: null }); });
        }

        var cleanDom = domSpans.map(function(s) { return cleanTextForMatching(s.textContent); });

        var assigned = new Int32Array(M).fill(-1);
        var dCursor = 0;
        var SEARCH_WINDOW = 14; // پنجره جستجوی پویا
        var unmatchedCount = 0;

        var h1TokenCount = audioContainsTitle ? titleSpans.length : 0;
        var h1EndIndex = Math.max(0, h1TokenCount - 1);

        // الگوریتم بازیابی هوشمند موقعیت گم‌شده با استفاده از متن قبل و بعد کلمه
        function findRecoveryIndex(ti) {
            var cleanT = cleanTiming[ti];
            if (!cleanT || cleanT.length < 2) return -1;

            var bestRecIdx = -1;
            var maxRecScore = -999;

            for (var di = 0; di < N; di++) {
                var cleanD = cleanDom[di];
                if (!cleanD) continue;

                var isExact = (cleanD === cleanT);
                var nextT = (ti + 1 < M) ? cleanTiming[ti + 1] : '';
                var isCombinedJson = (nextT && cleanD === (cleanT + nextT));
                var prevT = (ti - 1 >= 0) ? cleanTiming[ti - 1] : '';
                var isSecondCombinedJson = (prevT && cleanD === (prevT + cleanT));
                var nextD = (di + 1 < N) ? cleanDom[di + 1] : '';
                var isCombinedDom = (nextD && (cleanD + nextD) === cleanT);
                var isPartial = (!isExact && !isCombinedJson && !isSecondCombinedJson && !isCombinedDom) &&
                                (cleanT.length >= 3 && cleanD.length >= 3) &&
                                (cleanD.includes(cleanT) || cleanT.includes(cleanD));

                if (!isExact && !isCombinedJson && !isSecondCombinedJson && !isCombinedDom && !isPartial) {
                    continue;
                }

                var baseScore = isExact ? 10 : (isCombinedJson || isSecondCombinedJson || isCombinedDom ? 9 : 3);

                // بررسی بافت قبل (Look-behind تا ۳ کلمه)
                var contextBefore = 0;
                for (var lb = 1; lb <= 3; lb++) {
                    if (ti - lb >= 0 && di - lb >= 0) {
                        var pT = cleanTiming[ti - lb];
                        var pD = cleanDom[di - lb];
                        if (pT && pD) {
                            if (pD === pT) contextBefore += 4;
                            else if (pD.length >= 3 && pT.length >= 3 && (pD.includes(pT) || pT.includes(pD))) contextBefore += 1.5;
                        }
                    }
                }

                // بررسی بافت بعد (Look-ahead تا ۳ کلمه)
                var contextAfter = 0;
                for (var la = 1; la <= 3; la++) {
                    if (ti + la < M && di + la < N) {
                        var nT = cleanTiming[ti + la];
                        var nD = cleanDom[di + la];
                        if (nT && nD) {
                            if (nD === nT) contextAfter += 4;
                            else if (nD.length >= 3 && nT.length >= 3 && (nD.includes(nT) || nT.includes(nD))) contextAfter += 1.5;
                        }
                    }
                }

                var totalContext = contextBefore + contextAfter;
                if (totalContext < 3.5) continue;

                var distPenalty = Math.abs(di - dCursor) * 0.08;
                var totalScore = baseScore + totalContext - distPenalty;

                if (totalScore > maxRecScore) {
                    maxRecScore = totalScore;
                    bestRecIdx = di;
                }
            }

            return bestRecIdx;
        }

        for (var ti = 0; ti < M; ti++) {
            var cleanT = cleanTiming[ti];
            if (!cleanT) {
                assigned[ti] = -1;
                continue;
            }

            var bestMatchedIndex = -1;
            var bestScore = -999;
            var limit = Math.min(N, dCursor + SEARCH_WINDOW);

            // دیوار محافظ H1 فقط زمانی اعمال می‌شود که صوت دارای تیتر باشد و هنوز از آن عبور نکرده باشیم
            if (h1TokenCount > 0 && dCursor <= h1EndIndex && unmatchedCount < 2) {
                limit = Math.min(N, h1EndIndex + 1);
            }

            for (var di = dCursor; di < limit; di++) {
                var cleanD = cleanDom[di];
                if (!cleanD) continue;

                var dist = di - dCursor;

                // 1. بررسی انواع تطابق
                var isExact = (cleanD === cleanT);

                // بررسی تطابق ترکیب ۲ کلمه JSON با ۱ کلمه DOM (مثل "1" + "5" = "1.5" در DOM)
                var nextT = (ti + 1 < M) ? cleanTiming[ti + 1] : '';
                var isCombinedJson2 = (nextT && cleanD === (cleanT + nextT));

                // پشتیبانی از اعداد اعشاری خوانده شده با "و" (مانند "0" + "و" + "5" = "05")
                var nextT2 = (ti + 2 < M) ? cleanTiming[ti + 2] : '';
                var isAndNumber = (nextT === 'و' && nextT2 && cleanD === (cleanT + nextT2));
                var isCombinedJson3 = (nextT && nextT2 && cleanD === (cleanT + nextT + nextT2));

                // بررسی تطابق کلمه دوم ترکیبی (مثل "5" پس از "1" برای DOM "15")
                var prevT = (ti - 1 >= 0) ? cleanTiming[ti - 1] : '';
                var isSecondCombinedJson = (prevT && cleanD === (prevT + cleanT));

                // بررسی تطابق ترکیب ۲ کلمه DOM با ۱ کلمه JSON (مثل "می" + "شود" = "میشود")
                var nextD = (di + 1 < N) ? cleanDom[di + 1] : '';
                var isCombinedDom = (nextD && (cleanD + nextD) === cleanT);

                // تطابق جزئی (فقط برای کلمات با طول ۳ کاراکتر یا بیشتر تا حروف ربط کوتاه پرش ایجاد نکنند)
                var isPartial = (!isExact && !isCombinedJson2 && !isAndNumber && !isCombinedJson3 && !isSecondCombinedJson && !isCombinedDom) &&
                                (cleanT.length >= 3 && cleanD.length >= 3) &&
                                (cleanD.includes(cleanT) || cleanT.includes(cleanD));

                var isMatch = isExact || isCombinedJson2 || isAndNumber || isCombinedJson3 || isSecondCombinedJson || isCombinedDom || isPartial;

                if (isMatch) {
                    var baseScore = 0;
                    if (isExact) baseScore = 10;
                    else if (isCombinedJson2 || isAndNumber || isCombinedJson3 || isSecondCombinedJson || isCombinedDom) baseScore = 9;
                    else if (isPartial) baseScore = 4;

                    // Look-ahead context score (تا ۳ کلمه بعدی)
                    var contextScore = 0;
                    for (var li = 1; li <= 3; li++) {
                        if (ti + li < M && di + li < N) {
                            var nT = cleanTiming[ti + li];
                            var nD = cleanDom[di + li];
                            if (nT && nD) {
                                if (nD === nT) contextScore += 4;
                                else if (nD.length >= 3 && nT.length >= 3 && (nD.includes(nT) || nT.includes(nD))) contextScore += 1.5;
                            }
                        }
                    }

                    // ── گارد بسیار حیاتی: در صورت پرش از کلمات DOM (dist > 0)، کلمات کوتاه یا ارقام بدون همخوانی بافت رد می‌شوند ──
                    if (dist > 0) {
                        var isShortOrDigit = (cleanT.length <= 2 || /^\d+$/.test(cleanT));
                        if (isShortOrDigit && contextScore === 0) {
                            continue; // از تطابق اشتباه با ارقام یا حروف ربط تکراری جلوتر پرهیز کن!
                        }
                    }

                    var distancePenalty = dist * 0.4;
                    var netScore = baseScore + contextScore - distancePenalty;

                    if (bestMatchedIndex === -1 || netScore > bestScore) {
                        bestMatchedIndex = di;
                        bestScore = netScore;
                    }
                }
            }

            if (bestMatchedIndex !== -1) {
                assigned[ti] = bestMatchedIndex;
                var matchedD = cleanDom[bestMatchedIndex];
                var nT1 = (ti + 1 < M) ? cleanTiming[ti + 1] : '';
                var nT2 = (ti + 2 < M) ? cleanTiming[ti + 2] : '';

                var isPartOfMultiTokenDom = (nT1 && matchedD === (cleanT + nT1)) ||
                                            (nT1 === 'و' && nT2 && matchedD === (cleanT + nT2)) ||
                                            (nT1 && nT2 && matchedD === (cleanT + nT1 + nT2));

                // اگر ۲ کلمه DOM با ۱ کلمه JSON یکی بودند (مانند "می" + "شود")، اسپان بعدی را نیز با زمان‌بندی مشترک ست کن
                var nextDVal = (bestMatchedIndex + 1 < N) ? cleanDom[bestMatchedIndex + 1] : '';
                if (nextDVal && (matchedD + nextDVal) === cleanT) {
                    var s1 = domSpans[bestMatchedIndex];
                    var s2 = domSpans[bestMatchedIndex + 1];
                    var currentTiming = timingData[ti];
                    var midT = currentTiming ? (currentTiming.start + (currentTiming.end - currentTiming.start) * 0.4) : 0;
                    if (s1 && s2 && currentTiming) {
                        s1.dataset.startTime = currentTiming.start;
                        s1.dataset.endTime = midT.toFixed(4);
                        s1.dataset.timingIndex = ti;
                        s2.dataset.startTime = midT.toFixed(4);
                        s2.dataset.endTime = currentTiming.end;
                        s2.dataset.timingIndex = ti;
                    }
                    dCursor = bestMatchedIndex + 2;
                } else if (isPartOfMultiTokenDom) {
                    dCursor = bestMatchedIndex; // نگه داشتن dCursor در این اسپان برای بخش دوم کلمه
                } else {
                    dCursor = bestMatchedIndex + 1;
                }
                unmatchedCount = 0;
            } else {
                assigned[ti] = -1;
                unmatchedCount++;
                
                // اگر ۲ کلمه متوالی پیدا نشد، بازیابی هوشمند موقعیت با بافت قبل/بعد اجرا می‌شود
                if (unmatchedCount >= 2) {
                    var recIdx = findRecoveryIndex(ti);
                    if (recIdx !== -1) {
                        assigned[ti] = recIdx;
                        var recD = cleanDom[recIdx];
                        var recNT = (ti + 1 < M) ? cleanTiming[ti + 1] : '';
                        var isPartOfMultiTokenRec = (recNT && recD === (cleanT + recNT));
                        if (isPartOfMultiTokenRec) {
                            dCursor = recIdx;
                        } else {
                            dCursor = recIdx + 1;
                        }
                        unmatchedCount = 0;
                    }
                }
            }
        }

        // انتصاب زمان‌بندی مستقیم و بدون شیفت به اسپان‌های منطبق
        var alignedResult = timingData.map(function (wordObj, ti) {
            var targetSpan = (assigned[ti] !== -1) ? domSpans[assigned[ti]] : null;
            if (targetSpan) {
                if (targetSpan.dataset.startTime === undefined) {
                    targetSpan.dataset.startTime = wordObj.start;
                    targetSpan.dataset.endTime = wordObj.end;
                    targetSpan.dataset.timingIndex = ti;
                } else if (ti > 0 && assigned[ti] === assigned[ti - 1]) {
                    // برای کلمات چندتوکنی در JSON که به یک اسپان DOM متصل شده‌اند، زمان پایان را همیشه با آخرین توکن صوتی به‌روز کن
                    targetSpan.dataset.endTime = wordObj.end;
                }
            }
            return Object.assign({}, wordObj, { element: targetSpan });
        });

        // ── درون‌یابی (Gap Interpolation) سراسری: تمام اسپان‌های DOM باید زمان‌بندی معتبر داشته باشند ──
        var firstAnchorIdx = -1;
        for (var di = 0; di < N; di++) {
            if (domSpans[di].dataset.startTime !== undefined) {
                firstAnchorIdx = di;
                break;
            }
        }

        if (firstAnchorIdx > 0) {
            var firstStart = parseFloat(domSpans[firstAnchorIdx].dataset.startTime) || 0;
            var step = firstStart / (firstAnchorIdx + 1);
            for (var gi = 0; gi < firstAnchorIdx; gi++) {
                domSpans[gi].dataset.startTime = Math.max(0, gi * step).toFixed(4);
                domSpans[gi].dataset.endTime = Math.max(0, (gi + 1) * step).toFixed(4);
                domSpans[gi].dataset.timingIndex = 0;
            }
        }

        var prevAnchorIdx = firstAnchorIdx !== -1 ? firstAnchorIdx : -1;
        for (var di = (firstAnchorIdx !== -1 ? firstAnchorIdx + 1 : 0); di < N; di++) {
            if (domSpans[di].dataset.startTime !== undefined) {
                if (prevAnchorIdx !== -1 && (di - prevAnchorIdx) > 1) {
                    var pEnd = parseFloat(domSpans[prevAnchorIdx].dataset.endTime) || 0;
                    var nStart = parseFloat(domSpans[di].dataset.startTime) || pEnd;
                    var totalChars = 0;
                    for (var g = prevAnchorIdx + 1; g < di; g++) {
                        totalChars += Math.max(1, (domSpans[g].textContent || '').length);
                    }
                    var curT = pEnd;
                    var timeSpan = Math.max(0, nStart - pEnd);
                    for (var g = prevAnchorIdx + 1; g < di; g++) {
                        var charLen = Math.max(1, (domSpans[g].textContent || '').length);
                        var dur = totalChars > 0 ? (charLen / totalChars) * timeSpan : (timeSpan / (di - prevAnchorIdx - 1));
                        var gStart = curT;
                        var gEnd = curT + dur;
                        domSpans[g].dataset.startTime = gStart.toFixed(4);
                        domSpans[g].dataset.endTime = gEnd.toFixed(4);
                        domSpans[g].dataset.timingIndex = domSpans[prevAnchorIdx].dataset.timingIndex || 0;
                        curT = gEnd;
                    }
                }
                prevAnchorIdx = di;
            }
        }

        if (prevAnchorIdx !== -1 && prevAnchorIdx < N - 1) {
            var lastEnd = parseFloat(domSpans[prevAnchorIdx].dataset.endTime) || 0;
            var endStep = 0.35;
            for (var gi = prevAnchorIdx + 1; gi < N; gi++) {
                domSpans[gi].dataset.startTime = (lastEnd + (gi - prevAnchorIdx - 1) * endStep).toFixed(4);
                domSpans[gi].dataset.endTime = (lastEnd + (gi - prevAnchorIdx) * endStep).toFixed(4);
                domSpans[gi].dataset.timingIndex = domSpans[prevAnchorIdx].dataset.timingIndex || 0;
            }
        }

        // ساخت آرایه نهایی یکپارچه از تمام کلمات موجود در صفحه
        var finalAlignedWords = [];
        for (var di = 0; di < N; di++) {
            var s = domSpans[di];
            var sStart = parseFloat(s.dataset.startTime) || 0;
            var sEnd = parseFloat(s.dataset.endTime) || (sStart + 0.3);
            if (sEnd <= sStart) sEnd = sStart + 0.1;
            var item = {
                start: sStart,
                end: sEnd,
                text: s.textContent,
                element: s,
                domIndex: di
            };
            s.dataset.alignedIndex = finalAlignedWords.length;
            finalAlignedWords.push(item);
        }

        // پردازش المان‌های بلوکی (p, h1..h6, li, blockquote)
        var containersToProcess = [contentWrapper];
        if (titleEl && !contentWrapper.contains(titleEl) && audioContainsTitle) containersToProcess.push(titleEl);
        containersToProcess.forEach(function(c) {
            if (!c) return;
            var blocks = c.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote, dt, dd, figcaption');
            blocks.forEach(function(b) {
                var wordsInBlock = b.querySelectorAll('.ai-audio-word[data-start-time]');
                if (wordsInBlock.length > 0) {
                    b.dataset.startTime = wordsInBlock[0].dataset.startTime;
                    b.dataset.endTime = wordsInBlock[wordsInBlock.length - 1].dataset.endTime;
                    b.classList.add('ai-audio-sync-block');
                }
            });
        });

        return finalAlignedWords;
    }

    var alignedWords = (wordsData && wordsData.length > 0 && contentWrapper) ? alignWordTimings(wordsData) : [];
    var activeWordIndex = -1;

    function clearAllHighlights() {
        var activeHls = document.querySelectorAll('.ai-audio-word-highlight');
        activeHls.forEach(function (el) {
            el.classList.remove('ai-audio-word-highlight');
        });
        activeWordIndex = -1;
    }

    // -- 8. UI helpers --------------------------------------------------------
    function formatTime(s) {
        if (isNaN(s)) return '00:00';
        var m = Math.floor(s / 60);
        return (String(m).padStart(2, '0') + ':' + String(Math.floor(s % 60)).padStart(2, '0'));
    }

    // -- 9. Expand / Collapse -------------------------------------------------
    if (fabBtn) {
        fabBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            playerRoot.classList.remove('collapsed');
        });
    }
    if (barOpenerBtn) {
        barOpenerBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            playerRoot.classList.remove('collapsed');
        });
    }
    if (barOpenerBtn) {
        barOpenerBtn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                playerRoot.classList.remove('collapsed');
            }
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            playerRoot.classList.add('collapsed');
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            audio.pause();
            audio.currentTime = 0;
            clearAllHighlights();
        });
    }

    // -- 10. CTA banner -------------------------------------------------------
    var hasPlayed = localStorage.getItem('ai-audio-has-played') === 'true';
    if (hasPlayed) {
        playerRoot.classList.add('has-played');
        if (document.cookie.indexOf('ai_audio_has_played=true') === -1) {
            document.cookie = "ai_audio_has_played=true; path=/; max-age=31536000; SameSite=Lax";
        }
    }

    function markPlayed() {
        if (!playerRoot.classList.contains('has-played')) {
            playerRoot.classList.add('has-played');
            localStorage.setItem('ai-audio-has-played', 'true');
            document.cookie = "ai_audio_has_played=true; path=/; max-age=31536000; SameSite=Lax";
        }
    }

    if (ctaPlayBtn) {
        ctaPlayBtn.addEventListener('click', function () {
            markPlayed();
            audio.play();
        });
    }

    // -- 11. Play / Pause -----------------------------------------------------
    function togglePlay() {
        audio.paused ? audio.play() : audio.pause();
    }

    if (playPauseBtn) {
        playPauseBtn.addEventListener('click', togglePlay);
    }

    // -- 11b. Seek buttons (-10s / +10s) -------------------------------------
    function handleSeekDelta(e) {
        e.preventDefault();
        e.stopPropagation();
        var delta = parseFloat(this.dataset.seek || '0');
        if (isNaN(delta) || delta === 0) return;
        var maxDur = audio.duration || Infinity;
        var newTime = Math.max(0, Math.min(maxDur, audio.currentTime + delta));
        audio.currentTime = newTime;
        if (audio.duration && audio.duration > 0) {
            var pct = Math.max(0, Math.min(100, (newTime / audio.duration) * 100));
            if (progressFill) progressFill.style.width = pct + '%';
            if (progressHandle) {
                progressHandle.style.left = pct + '%';
                progressHandle.style.right = 'auto';
            }
        }
        renderHighlight();
    }

    if (seekBackBtn) seekBackBtn.addEventListener('click', handleSeekDelta);
    if (seekFwdBtn) seekFwdBtn.addEventListener('click', handleSeekDelta);
    var allSeekBtns = playerRoot.querySelectorAll('.ai-audio-seek-btn');
    allSeekBtns.forEach(function (btn) {
        btn.addEventListener('click', handleSeekDelta);
    });

    // Duration metadata listener
    function updateDurationDisplay() {
        if (!durationText || !audio.duration) return;
        durationText.textContent = formatTime(audio.duration);
    }
    audio.addEventListener('loadedmetadata', updateDurationDisplay);
    audio.addEventListener('durationchange', updateDurationDisplay);
    audio.addEventListener('canplay', updateDurationDisplay);

    audio.addEventListener('play', function () {
        playerRoot.classList.add('playing');
        if (playPauseBtn) playPauseBtn.classList.add('playing');
        if (playIcon) playIcon.style.display = 'none';
        if (pauseIcon) pauseIcon.style.display = 'block';
        markPlayed();
        audio.playbackRate = parseFloat(localStorage.getItem('ai-audio-speed') || '1');
    });

    audio.addEventListener('canplaythrough', function () {
        playerRoot.classList.add('audio-ready');
    });

    audio.addEventListener('pause', function () {
        playerRoot.classList.remove('playing');
        if (playPauseBtn) playPauseBtn.classList.remove('playing');
        if (playIcon) playIcon.style.display = 'block';
        if (pauseIcon) pauseIcon.style.display = 'none';
    });

    audio.addEventListener('ended', function () {
        playerRoot.classList.remove('playing');
        if (playPauseBtn) playPauseBtn.classList.remove('playing');
        if (playIcon) playIcon.style.display = 'block';
        if (pauseIcon) pauseIcon.style.display = 'none';
        clearAllHighlights();
    });

    // -- 12. Binary search for active word ------------------------------------
    function findActiveWordIndex(currentTime) {
        if (!alignedWords || alignedWords.length === 0) return -1;

        var left = 0, right = alignedWords.length - 1, bestIdx = -1;

        while (left <= right) {
            var mid = (left + right) >> 1;
            var w = alignedWords[mid];

            if (currentTime >= w.start && currentTime < w.end) return mid;

            if (currentTime < w.start) {
                right = mid - 1;
            } else {
                bestIdx = mid;
                left = mid + 1;
            }
        }

        if (bestIdx !== -1) {
            var curWord = alignedWords[bestIdx];
            var nextWord = alignedWords[bestIdx + 1];
            // در سکوت‌های کوتاه (تا ۱۲۰ میلی‌ثانیه)، هایلایت کلمه قبلی حفظ می‌شود اما در مکث‌های طولانی خاموش می‌شود
            if (currentTime < curWord.end + 0.12 && (!nextWord || currentTime < nextWord.start)) {
                return bestIdx;
            }
        }

        return -1;
    }

    // -- 13. High-precision 60FPS sync via requestAnimationFrame -------------
    var animationFrameId = null;

    var isSeeking = false;
    var seekTimer = null;

    function smoothScrollToWord(el) {
        if (!el) return;
        var rect = el.getBoundingClientRect();
        // Target upper third of viewport (~25% from top) so subsequent text is clearly visible
        var minTop = window.innerHeight * 0.16;
        var maxTop = window.innerHeight * 0.34;
        if (rect.top < minTop || rect.top > maxTop) {
            var currentScrollY = window.pageYOffset || document.documentElement.scrollTop;
            var targetY = currentScrollY + rect.top - (window.innerHeight * 0.25);
            window.scrollTo({ top: Math.max(0, targetY), behavior: 'smooth' });
        }
    }

    function renderHighlight() {
        if (!highlightToggle.checked || isSeeking) return;

        var cur = audio.currentTime;
        var idx = findActiveWordIndex(cur);

        if (idx !== -1 && idx !== activeWordIndex) {
            clearAllHighlights();
            activeWordIndex = idx;

            var aw = alignedWords[idx];
            if (aw && aw.element) {
                aw.element.classList.add('ai-audio-word-highlight');

                if (scrollToggle.checked) {
                    smoothScrollToWord(aw.element);
                }
            }
        } else if (idx === -1 && activeWordIndex !== -1) {
            var prev = alignedWords[activeWordIndex];
            if (prev && cur > prev.end + 0.15) {
                clearAllHighlights();
            }
        }
    }

    function updateHighlightLoop() {
        if (!audio.paused) {
            renderHighlight();
            animationFrameId = requestAnimationFrame(updateHighlightLoop);
        }
    }

    audio.addEventListener('play', function () {
        if (animationFrameId) cancelAnimationFrame(animationFrameId);
        animationFrameId = requestAnimationFrame(updateHighlightLoop);
    });

    audio.addEventListener('pause', function () {
        if (animationFrameId) cancelAnimationFrame(animationFrameId);
    });

    audio.addEventListener('seeking', function () {
        if (!isSeeking) {
            renderHighlight();
        }
    });

    audio.addEventListener('seeked', function () {
        if (seekTimer) clearTimeout(seekTimer);
        isSeeking = false;
        renderHighlight();
    });

    audio.addEventListener('timeupdate', function () {
        var cur = audio.currentTime;
        var duration = audio.duration || 0;

        if (duration > 0) {
            var pct = (cur / duration) * 100;
            progressFill.style.width = pct + '%';
            progressHandle.style.left = pct + '%';
            progressHandle.style.right = 'auto';
        }

        if (timerText) {
            timerText.textContent = formatTime(cur);
        }

        // Fallback update in case rAF is throttled in background tabs
        renderHighlight();
    });

    // -- 14. Seek via progress bar (Standard LTR) -----------------------------
    progressContainer.addEventListener('click', function (e) {
        var rect = progressContainer.getBoundingClientRect();
        var clickX = e.clientX - rect.left;
        var percent = Math.max(0, Math.min(1, clickX / rect.width));
        if (audio.duration) {
            audio.currentTime = percent * audio.duration;
            renderHighlight();
        }
    });

    // -- 15. Intelligent Click-to-Seek on any word, punctuation, or block ------
    function seekToWord(wordSpan) {
        if (!wordSpan) return;
        var startTime = parseFloat(wordSpan.dataset.startTime);
        if (isNaN(startTime)) return;

        isSeeking = true;
        if (seekTimer) clearTimeout(seekTimer);
        seekTimer = setTimeout(function() {
            isSeeking = false;
        }, 250);

        clearAllHighlights();
        wordSpan.classList.add('ai-audio-word-highlight');

        var alignedIdx = wordSpan.dataset.alignedIndex !== undefined ? parseInt(wordSpan.dataset.alignedIndex, 10) : -1;
        var timingIdx = wordSpan.dataset.timingIndex !== undefined ? parseInt(wordSpan.dataset.timingIndex, 10) : -1;
        if (alignedIdx !== -1) {
            activeWordIndex = alignedIdx;
        }

        // پیش‌رول طبیعی ۴۰ میلی‌ثانیه‌ای برای پخش بدون نقص و تمیز صامت و هجای اول کلمه
        var seekTime = Math.max(0, startTime - 0.04);

        audio.currentTime = seekTime;

        if (audio.duration && audio.duration > 0) {
            var pct = Math.max(0, Math.min(100, (seekTime / audio.duration) * 100));
            if (progressFill) progressFill.style.width = pct + '%';
            if (progressHandle) {
                progressHandle.style.left = pct + '%';
                progressHandle.style.right = 'auto';
            }
            if (timerText) {
                timerText.textContent = formatTime(seekTime);
            }
        }

        if (audio.paused) {
            audio.play().catch(function(){});
        }

        if (scrollToggle && scrollToggle.checked) {
            smoothScrollToWord(wordSpan);
        }
    }

    function handleArticleClick(e) {
        var target = e.target;
        if (!target) return;
        if (target.closest('a, button, input, textarea, select, #ai-audio-floating-player, .ai-audio-player-root')) return;

        // 1. کلیک مستقیم روی کلمه
        var wordSpan = target.closest('.ai-audio-word');
        if (wordSpan) {
            seekToWord(wordSpan);
            return;
        }

        // 2. کلیک روی فاصله، علائم نگارشی یا درون یک پاراگراف یا سرتیتر
        var block = target.closest('p, h1, h2, h3, h4, h5, h6, li, blockquote, dt, dd, figcaption, .ai-audio-sync-block') || target;

        // اولویت اول: موقعیت دقیق کرسر متن در نقطه کلیک با ردیابی خواهر مستقیم
        var wordUnderCaret = null;
        if (document.caretRangeFromPoint) {
            var range = document.caretRangeFromPoint(e.clientX, e.clientY);
            if (range && range.startContainer) {
                var node = range.startContainer;
                var el = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
                wordUnderCaret = el ? el.closest('.ai-audio-word') : null;
                if (!wordUnderCaret && node.nodeType === Node.TEXT_NODE) {
                    if (node.nextElementSibling && node.nextElementSibling.classList && node.nextElementSibling.classList.contains('ai-audio-word')) {
                        wordUnderCaret = node.nextElementSibling;
                    } else if (node.previousElementSibling && node.previousElementSibling.classList && node.previousElementSibling.classList.contains('ai-audio-word')) {
                        wordUnderCaret = node.previousElementSibling;
                    }
                }
            }
        } else if (document.caretPositionFromPoint) {
            var pos = document.caretPositionFromPoint(e.clientX, e.clientY);
            if (pos && pos.offsetNode) {
                var pNode = pos.offsetNode;
                var pEl = pNode.nodeType === Node.ELEMENT_NODE ? pNode : pNode.parentElement;
                wordUnderCaret = pEl ? pEl.closest('.ai-audio-word') : null;
                if (!wordUnderCaret && pNode.nodeType === Node.TEXT_NODE) {
                    if (pNode.nextElementSibling && pNode.nextElementSibling.classList && pNode.nextElementSibling.classList.contains('ai-audio-word')) {
                        wordUnderCaret = pNode.nextElementSibling;
                    } else if (pNode.previousElementSibling && pNode.previousElementSibling.classList && pNode.previousElementSibling.classList.contains('ai-audio-word')) {
                        wordUnderCaret = pNode.previousElementSibling;
                    }
                }
            }
        }

        if (wordUnderCaret) {
            seekToWord(wordUnderCaret);
            return;
        }

        // اولویت دوم: پیدا کردن نزدیک‌ترین کلمه در بلوک با اولویت اکید سطر جاری (Same-line vertical lock)
        var candidateWords = block.querySelectorAll('.ai-audio-word');
        if (candidateWords.length === 0 && contentWrapper) {
            candidateWords = contentWrapper.querySelectorAll('.ai-audio-word');
        }

        if (candidateWords.length > 0) {
            var clickX = e.clientX;
            var clickY = e.clientY;
            var closestWord = null;
            var minDist = Infinity;

            for (var i = 0; i < candidateWords.length; i++) {
                var w = candidateWords[i];
                var wRect = w.getBoundingClientRect();
                if (wRect.width === 0 || wRect.height === 0) continue;

                var cx = wRect.left + wRect.width / 2;
                var cy = wRect.top + wRect.height / 2;
                var dx = clickX - cx;
                var dy = clickY - cy;

                // اگر کلیک در ارتفاع عمودی همان سطر باشد، وزن عمودی ۱ است؛ در غیر اینصورت جریمه سنگین داده می‌شود
                var isSameLine = (clickY >= wRect.top - 4 && clickY <= wRect.bottom + 4);
                var verticalWeight = isSameLine ? 1.0 : 16.0;

                var dist = (dx * dx) + (dy * dy * verticalWeight);
                if (dist < minDist) {
                    minDist = dist;
                    closestWord = w;
                }
            }

            if (closestWord) {
                seekToWord(closestWord);
            }
        }
    }

    if (contentWrapper) {
        contentWrapper.addEventListener('click', handleArticleClick);
    }

    var titleEl = document.querySelector('h1.entry-title, h1.post-title, h1.page-title, h1.elementor-heading-title, h1');
    if (titleEl && !contentWrapper.contains(titleEl)) {
        titleEl.addEventListener('click', handleArticleClick);
    }

    // پشتیبانی مطمئن و سراسری برای کلیک مستقیم روی هر کلمه در صفحه
    document.addEventListener('click', function(e) {
        var wordSpan = e.target.closest ? e.target.closest('.ai-audio-word') : null;
        if (wordSpan) {
            seekToWord(wordSpan);
        }
    }, true);
});
