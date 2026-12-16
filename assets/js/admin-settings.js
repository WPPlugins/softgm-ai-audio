/**
 * Admin Settings JS
 */
(function(){
                            var accent   = document.querySelector('[name=softgm_ai_audio_player_accent_color]');
                            var fab      = document.getElementById('aap-preview-fab');
                            var bar      = document.getElementById('aap-preview-bar');
                            var card     = document.getElementById('aap-preview-card');
                            var hl       = document.getElementById('aap-preview-hl');
                            var posLbl   = document.getElementById('aap-pos-label-text');
                            var scene    = document.getElementById('aap-preview-scene');

                            // پالت‌های هماهنگ رنگ و هایلایت
                            var hlBg  = {
                                indigo: 'rgba(99,102,241,.24)',
                                amber:  'rgba(245,158,11,.32)',
                                emerald:'rgba(16,185,129,.26)',
                                rose:   'rgba(244,63,94,.25)',
                                sky:    'rgba(14,165,233,.26)',
                                purple: 'rgba(139,92,246,.24)'
                            };
                            var hlTxt = {
                                indigo: '#1e1b4b',
                                amber:  '#451a03',
                                emerald:'#022c22',
                                rose:   '#4c0519',
                                sky:    '#082f49',
                                purple: '#2e1065'
                            };

                            var hexDisplay = document.getElementById('aap-hex-code');

                            // رنگ سفارشی accent
                            if(accent){
                                accent.addEventListener('input', function(){
                                    var c = this.value;
                                    if(hexDisplay) hexDisplay.textContent = c;
                                    if(fab){
                                        fab.style.background  = c;
                                        fab.style.boxShadow   = '0 4px 14px ' + c + '55';
                                    }
                                    if(bar) bar.style.background = c;
                                    if(hl){
                                        hl.style.background = c + '33';
                                        hl.style.color = '#0f172a';
                                    }
                                    document.querySelectorAll('.ai-audio-theme-card').forEach(function(card){
                                        card.style.borderColor = '#e2e8f0';
                                    });
                                });
                            }

                            // انتخاب پالت رنگ
                            document.querySelectorAll('[name=softgm_ai_audio_player_hl_default_color]').forEach(function(r){
                                r.addEventListener('change', function(){
                                    var hex = this.getAttribute('data-hex');
                                    var key = this.value;
                                    if(hex && accent){
                                        accent.value = hex;
                                        if(hexDisplay) hexDisplay.textContent = hex;
                                        if(fab){
                                            fab.style.background = hex;
                                            fab.style.boxShadow  = '0 4px 14px ' + hex + '55';
                                        }
                                        if(bar) bar.style.background = hex;
                                    }
                                    if(hl){
                                        hl.style.background = hlBg[key]  || hlBg.indigo;
                                        hl.style.color      = hlTxt[key] || hlTxt.indigo;
                                    }
                                    document.querySelectorAll('.ai-audio-theme-card').forEach(function(card){
                                        var inp = card.querySelector('input');
                                        card.style.borderColor = (inp && inp.checked) ? (inp.getAttribute('data-hex') || '#8b5cf6') : '#e2e8f0';
                                    });
                                });
                            });

                            // موقعیت
                            document.querySelectorAll('[name=softgm_ai_audio_player_position]').forEach(function(r){
                                r.addEventListener('change', function(){
                                    var parts = this.value.split('-');
                                    var y = parts[0], x = parts[1];
                                    if(fab){
                                        fab.style.top    = y==='top'    ? '14px' : 'auto';
                                        fab.style.bottom = y==='bottom' ? '14px' : 'auto';
                                        fab.style.left   = x==='left'   ? '14px' : 'auto';
                                        fab.style.right  = x==='right'  ? '14px' : 'auto';
                                    }
                                    if(card){
                                        card.style.top    = y==='top'    ? '14px' : 'auto';
                                        card.style.bottom = y==='bottom' ? '14px' : 'auto';
                                        card.style.left   = x==='left'   ? '80px' : 'auto';
                                        card.style.right  = x==='right'  ? '80px' : 'auto';
                                    }
                                    if(posLbl) posLbl.textContent = this.value;
                                });
                            });

                            // border radius
                            var radInp = document.querySelector('[name=softgm_ai_audio_player_border_radius]');
                            var radPreview = document.getElementById('aap-radius-preview');
                            if(radInp){
                                radInp.addEventListener('input', function(){
                                    if(card) card.style.borderRadius = this.value + 'px';
                                    if(radPreview) radPreview.textContent = this.value;
                                });
                            }

                            // سایه
                            var shadowMap = {none:'none',light:'0 4px 12px rgba(0,0,0,.06)',
                                             medium:'0 12px 32px rgba(0,0,0,.12)',heavy:'0 20px 48px rgba(0,0,0,.20)'};
                            var shInp = document.querySelector('[name=softgm_ai_audio_player_shadow_intensity]');
                            if(shInp && card){
                                shInp.addEventListener('change', function(){
                                    card.style.boxShadow = shadowMap[this.value] || shadowMap.medium;
                                });
                            }

                            // متن badge
                            var lblInp = document.querySelector('[name=softgm_ai_audio_player_fab_label]');
                            if(lblInp){
                                lblInp.addEventListener('input', function(){
                                    if(fab) fab.title = this.value;
                                });
                            }
                        })();

// قبل از submit، برای checkbox های تیک‌نخورده مقدار 0 ارسال میشه
        (function(){
            var form = document.querySelector('#tab-player form');
            if(!form) return;
            var toggleNames = [
                'softgm_ai_audio_player_ripple_enabled',
                'softgm_ai_audio_player_intro_wave',
                'softgm_ai_audio_player_show_cta',
                'softgm_ai_audio_player_show_brand',
                'softgm_ai_audio_archive_badge_enabled',
                'softgm_ai_audio_badge_show_in_single',
                'softgm_ai_audio_badge_show_in_archives',
                'softgm_ai_audio_badge_show_in_sidebar',
                'softgm_ai_audio_archive_badge_sync_color',
                'softgm_ai_audio_archive_badge_show_on_title'
            ];
            form.addEventListener('submit', function(){
                toggleNames.forEach(function(name){
                    var cb = form.querySelector('input[type=checkbox][name="'+name+'"]');
                    if(cb && !cb.checked){
                        var h = document.createElement('input');
                        h.type  = 'hidden';
                        h.name  = name;
                        h.value = '0';
                        form.appendChild(h);
                    }
                });
            });

            // ── پیش‌نمایش تعاملی زنده نشان صوتی آرشیو ──
            var badgeTextInp   = form.querySelector('[name=softgm_ai_audio_archive_badge_text]');
            var badgeSyncCb    = form.querySelector('[name=softgm_ai_audio_archive_badge_sync_color]');
            var badgeColorInp  = form.querySelector('[name=softgm_ai_audio_archive_badge_custom_color]');
            var badgeEnableCb  = form.querySelector('[name=softgm_ai_audio_archive_badge_enabled]');
            var badgeCustomWrap= document.getElementById('aap-badge-custom-color-wrap');
            var previewBadgeEl = document.getElementById('aap-archive-badge-mock');
            var previewTextEl  = document.getElementById('aap-badge-mock-text');

            var badgeSuboptionsWrap = document.getElementById('aap-badge-suboptions-wrap');

            function updateArchiveBadgePreview() {
                if (!previewBadgeEl) return;

                // فعال / غیرفعال
                if (badgeEnableCb && !badgeEnableCb.checked) {
                    previewBadgeEl.style.opacity = '0.35';
                    previewBadgeEl.style.filter = 'grayscale(1)';
                    if (badgeSuboptionsWrap) {
                        badgeSuboptionsWrap.style.opacity = '0.7';
                        badgeSuboptionsWrap.style.pointerEvents = 'auto';
                    }
                } else {
                    previewBadgeEl.style.opacity = '1';
                    previewBadgeEl.style.filter = 'none';
                    if (badgeSuboptionsWrap) {
                        badgeSuboptionsWrap.style.opacity = '1';
                        badgeSuboptionsWrap.style.pointerEvents = 'auto';
                    }
                }

                // متن
                if (previewTextEl && badgeTextInp) {
                    previewTextEl.textContent = badgeTextInp.value || 'نسخه صوتی';
                }

                // موقعیت
                var posInp = form.querySelector('[name=softgm_ai_audio_archive_badge_position]:checked');
                var pos = posInp ? posInp.value : 'top-right';
                previewBadgeEl.style.top = (pos.indexOf('top') !== -1) ? '10px' : 'auto';
                previewBadgeEl.style.bottom = (pos.indexOf('bottom') !== -1) ? '10px' : 'auto';
                previewBadgeEl.style.right = (pos.indexOf('right') !== -1) ? '10px' : 'auto';
                previewBadgeEl.style.left = (pos.indexOf('left') !== -1) ? '10px' : 'auto';

                // رنگ (همگام با پلیر یا سفارشی)
                var isSync = badgeSyncCb ? badgeSyncCb.checked : true;
                if (badgeCustomWrap) {
                    badgeCustomWrap.style.display = isSync ? 'none' : 'flex';
                }
                var activeColor = '#6366f1';
                if (!isSync && badgeColorInp && badgeColorInp.value) {
                    activeColor = badgeColorInp.value;
                } else {
                    var playerAccentInp = form.querySelector('[name=softgm_ai_audio_player_accent_color]');
                    if (playerAccentInp && playerAccentInp.value) {
                        activeColor = playerAccentInp.value;
                    }
                }
                previewBadgeEl.style.background = activeColor;
                previewBadgeEl.style.boxShadow = '0 4px 12px ' + activeColor + '66';
            }

            if (badgeTextInp) badgeTextInp.addEventListener('input', updateArchiveBadgePreview);
            if (badgeEnableCb) badgeEnableCb.addEventListener('change', updateArchiveBadgePreview);
            if (badgeSyncCb) badgeSyncCb.addEventListener('change', updateArchiveBadgePreview);
            if (badgeColorInp) badgeColorInp.addEventListener('input', updateArchiveBadgePreview);
            form.querySelectorAll('[name=softgm_ai_audio_archive_badge_position]').forEach(function(r){
                r.addEventListener('change', updateArchiveBadgePreview);
            });
            // هنگام تغییر رنگ پلیر هم نشان به‌روز شود
            var mainAccent = form.querySelector('[name=softgm_ai_audio_player_accent_color]');
            if (mainAccent) mainAccent.addEventListener('input', updateArchiveBadgePreview);
            form.querySelectorAll('[name=softgm_ai_audio_player_hl_default_color]').forEach(function(r){
                r.addEventListener('change', function(){ setTimeout(updateArchiveBadgePreview, 50); });
            });

            // ── تغییر مدل و طرح پلیر ──
            var barPosWrap = document.getElementById('aap-bar-position-wrap');
            var cardPosBox = document.getElementById('aap-card-position-box');
            form.querySelectorAll('[name=softgm_ai_audio_player_layout]').forEach(function(r){
                r.addEventListener('change', function(){
                    if (barPosWrap) barPosWrap.style.display = (this.value === 'sticky_bar') ? 'block' : 'none';
                    if (cardPosBox) cardPosBox.style.display = (this.value === 'sticky_bar') ? 'none' : 'block';
                    form.querySelectorAll('[name=softgm_ai_audio_player_layout]').forEach(function(item){
                        var parent = item.closest('label');
                        if (parent) parent.style.borderColor = item.checked ? '#8b5cf6' : '#e2e8f0';
                    });
                });
            });

            // ── تغییر تم دارک پلیر ──
            form.querySelectorAll('[name=softgm_ai_audio_player_dark_mode]').forEach(function(r){
                r.addEventListener('change', function(){
                    form.querySelectorAll('[name=softgm_ai_audio_player_dark_mode]').forEach(function(item){
                        var parent = item.closest('label');
                        if (parent) parent.style.borderColor = item.checked ? '#8b5cf6' : '#e2e8f0';
                    });
                });
            });

            // اجرای اولیه
            updateArchiveBadgePreview();
        })();

function onReady(fn) {
    if (document.readyState !== 'loading') {
        fn();
    } else {
        document.addEventListener('DOMContentLoaded', fn);
    }
}
onReady(function() {

    // ── 1. Tabs ──
    document.querySelectorAll('.ai-audio-tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = btn.getAttribute('data-tab');
            document.querySelectorAll('.ai-audio-tab-btn').forEach(function(b){ b.classList.remove('active'); });
            btn.classList.add('active');
            document.querySelectorAll('.ai-audio-tab-content').forEach(function(c){ c.classList.remove('active'); });
            var el = document.getElementById(target);
            if (el) el.classList.add('active');
            if (target === 'tab-support' && typeof window.wpRefreshTicketsList === 'function') {
                window.wpRefreshTicketsList(false);
            }
        });
    });

    // Auto-activate tab from URL parameter or hash
    var urlParams = new URLSearchParams(window.location.search);
    var requestedTab = urlParams.get('tab') || window.location.hash.replace('#', '');
    if (requestedTab) {
        if (requestedTab === 'requests' || requestedTab === 'queue') requestedTab = 'tab-requests';
        if (requestedTab === 'settings') requestedTab = 'tab-settings';
        if (requestedTab === 'player') requestedTab = 'tab-player';
        if (requestedTab === 'analytics') requestedTab = 'tab-analytics';
        if (requestedTab === 'payments') requestedTab = 'tab-payments';
        if (requestedTab === 'support') requestedTab = 'tab-support';
        if (requestedTab === 'terms') requestedTab = 'tab-terms';
        var tabBtn = document.querySelector('.ai-audio-tab-btn[data-tab="' + requestedTab + '"]');
        if (tabBtn) {
            tabBtn.click();
        }
    }

    // ── 5. Voice engine dropdown ──
    var engineSelect = document.getElementById('ai-audio-engine-select');
    var voiceSelect  = document.getElementById('ai-audio-voice-select');

    if (engineSelect && voiceSelect) {
        var settingsData = window.softgmAiAudioSettingsData || {};
        var voicesByEngine = settingsData.voicesByEngine || {};
        var currentVoice   = voiceSelect.getAttribute('data-current');
        var apiBase        = settingsData.apiBase || "";

        function updateVoices(forceReset) {
            var eng    = engineSelect.value;
            var voices = voicesByEngine[eng] || [];
            if (!voices.length) return;
            voiceSelect.innerHTML = '';
            var hasMatched = false;
            voices.forEach(function(v) {
                var opt = document.createElement('option');
                opt.value     = v.value;
                opt.textContent = v.label;
                if (v.value === currentVoice) {
                    opt.selected = true;
                    hasMatched = true;
                }
                voiceSelect.appendChild(opt);
            });
            if (!hasMatched && voiceSelect.options.length > 0) {
                currentVoice = voiceSelect.options[0].value;
                voiceSelect.setAttribute('data-current', currentVoice);
            }
        }

        voiceSelect.addEventListener('change', function() {
            currentVoice = voiceSelect.value;
            voiceSelect.setAttribute('data-current', currentVoice);
        });

        engineSelect.addEventListener('change', function() {
            updateVoices(true);
        });

        if (voiceSelect.options.length === 0) {
            updateVoices();
        }

        // Preview
        var playBtn = document.getElementById('ai-audio-play-preview-btn');
        var prevAudio = null, isPlayingPrev = false;

        function resetPreviewBtn() {
            isPlayingPrev = false;
            if (playBtn) {
                playBtn.disabled = false;
                playBtn.querySelector('.preview-btn-icon').textContent = '▶';
                playBtn.querySelector('.preview-btn-text').textContent = 'نمونه صدا';
            }
        }

        if (playBtn) {
            playBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (isPlayingPrev) {
                    if (prevAudio) { prevAudio.pause(); prevAudio.currentTime = 0; }
                    resetPreviewBtn();
                    return;
                }
                var eng   = engineSelect.value;
                var voice = voiceSelect.value;
                var url   = apiBase.replace(/\/$/, '') + '/api/tts/preview?engine=' + encodeURIComponent(eng) + '&voice=' + encodeURIComponent(voice);

                playBtn.disabled = true;
                playBtn.querySelector('.preview-btn-icon').textContent = '';
                playBtn.querySelector('.preview-btn-text').textContent = 'بارگذاری...';

                prevAudio = new Audio(url);
                prevAudio.addEventListener('canplaythrough', function() {
                    isPlayingPrev = true;
                    playBtn.disabled = false;
                    playBtn.querySelector('.preview-btn-icon').textContent = '■';
                    playBtn.querySelector('.preview-btn-text').textContent = 'توقف';
                    prevAudio.play().catch(function(){ alert('پخش مسدود شد.'); resetPreviewBtn(); });
                });
                prevAudio.addEventListener('ended', resetPreviewBtn);
                prevAudio.addEventListener('error', function(){ alert('خطا در دریافت نمونه صدا.'); resetPreviewBtn(); });
            });
            engineSelect.addEventListener('change', function(){ if (prevAudio) prevAudio.pause(); resetPreviewBtn(); });
            voiceSelect.addEventListener('change',  function(){ if (prevAudio) prevAudio.pause(); resetPreviewBtn(); });
        }
    }

    // ── 8. Support tickets ──
    function setupAttachmentHandler(inputId, previewBoxId) {
        var inputEl = document.getElementById(inputId);
        var previewBox = document.getElementById(previewBoxId);
        if (!inputEl || !previewBox) return { getBase64: function(){ return ''; }, getName: function(){ return ''; }, reset: function(){} };

        var imgEl = previewBox.querySelector('img');
        var nameEl = previewBox.querySelector('.att-name');
        var removeBtn = previewBox.querySelector('.att-remove');

        var currentBase64 = '';
        var currentName = '';

        function reset() {
            currentBase64 = '';
            currentName = '';
            inputEl.value = '';
            if (imgEl) imgEl.src = '';
            if (nameEl) nameEl.textContent = '';
            previewBox.style.display = 'none';
        }

        inputEl.addEventListener('change', function() {
            var file = inputEl.files && inputEl.files[0];
            if (!file) {
                reset();
                return;
            }

            if (!file.type || !file.type.startsWith('image/')) {
                alert('لطفاً فقط فایل تصویری (PNG, JPG, WebP) انتخاب فرمایید.');
                reset();
                return;
            }

            if (file.size > 8 * 1024 * 1024) {
                alert('حجم تصویر نباید بیشتر از ۸ مگابایت باشد.');
                reset();
                return;
            }

            currentName = file.name;
            var reader = new FileReader();
            reader.onload = function(e) {
                currentBase64 = e.target.result;
                if (imgEl) imgEl.src = currentBase64;
                if (nameEl) nameEl.textContent = file.name;
                previewBox.style.display = 'inline-flex';
            };
            reader.readAsDataURL(file);
        });

        if (removeBtn) {
            removeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                reset();
            });
        }

        return {
            getBase64: function() { return currentBase64; },
            getName: function() { return currentName; },
            reset: reset
        };
    }

    var ticketAttHandler = setupAttachmentHandler('wp-ticket-attachment', 'wp-ticket-attachment-preview');
    var replyAttHandler  = setupAttachmentHandler('wp-chat-reply-attachment', 'wp-chat-reply-att-preview');

    var wpTicketForm = document.getElementById('wp-new-ticket-form');
    if (wpTicketForm) {
        wpTicketForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var subject = document.getElementById('wp-ticket-subject').value;
            var message = document.getElementById('wp-ticket-message').value;
            var nonce   = document.getElementById('wp_ticket_nonce').value;
            var msgEl   = document.getElementById('ticket-submit-msg');

            msgEl.style.cssText = 'display:block;color:#3b82f6';
            msgEl.textContent   = 'در حال ثبت تیکت...';

            var fd = new FormData();
            fd.append('action', 'softgm_ai_audio_create_ticket');
            fd.append('nonce',   nonce);
            fd.append('subject', subject);
            fd.append('message', message);
            if (ticketAttHandler.getBase64()) {
                fd.append('attachment_base64', ticketAttHandler.getBase64());
                fd.append('attachment_name',   ticketAttHandler.getName());
            }

            fetch(ajaxurl, { method: 'POST', body: fd })
            .then(function(r){ return r.json(); })
            .then(function(res) {
                if (res.success) {
                    msgEl.style.color = '#10b981';
                    msgEl.textContent = 'تیکت ارسال شد. در حال به‌روزرسانی لیست...';
                    document.getElementById('wp-ticket-subject').value = '';
                    document.getElementById('wp-ticket-message').value = '';
                    ticketAttHandler.reset();
                    if (typeof window.wpRefreshTicketsList === 'function') {
                        window.wpRefreshTicketsList(true, function() {
                            msgEl.textContent = 'تیکت با موفقیت ثبت شد و در لیست قرار گرفت.';
                            setTimeout(function(){ msgEl.style.display = 'none'; }, 4000);
                        });
                    }
                } else {
                    msgEl.style.color = '#ef4444';
                    msgEl.textContent = (res.data && res.data.message) ? res.data.message : 'خطا در ثبت تیکت.';
                }
            })
            .catch(function(){ msgEl.style.color='#ef4444'; msgEl.textContent='خطای ارتباطی.'; });
        });
    }

    // ── Ticket List Dynamic Refresh ──
    window.wpRefreshTicketsList = function(force, callback) {
        var nonceInput = document.getElementById('wp_ticket_nonce');
        var listContainer = document.getElementById('wp-tickets-list-container');
        if (!listContainer) return;
        var nonce = nonceInput ? nonceInput.value : '';
        var icon = document.getElementById('wp-tickets-refresh-icon');
        var btn = document.getElementById('wp-tickets-refresh-btn');

        if (icon) icon.classList.add('ai-spin');
        if (btn) btn.disabled = true;

        var fd = new FormData();
        fd.append('action', 'softgm_ai_audio_get_tickets');
        fd.append('nonce', nonce);
        if (force) fd.append('force', '1');

        fetch(ajaxurl, { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(res) {
            if (icon) icon.classList.remove('ai-spin');
            if (btn) btn.disabled = false;

            if (res.success && Array.isArray(res.data.tickets)) {
                var tickets = res.data.tickets;
                if (tickets.length === 0) {
                    listContainer.innerHTML = '<p style="font-size:12px;color:#64748b;margin-top:14px" id="wp-tickets-empty-msg">تیکتی ثبت نشده است.</p>';
                } else {
                    var statusMap = {
                        'answered': { bg: '#d1fae5', color: '#065f46', label: 'پاسخ داده شده' },
                        'closed':   { bg: '#fee2e2', color: '#991b1b', label: 'بسته شده' },
                        'open':     { bg: '#fef3c7', color: '#92400e', label: 'باز' }
                    };
                    var html = '<div style="margin-top:14px" id="wp-tickets-items-wrap">';
                    tickets.forEach(function(t) {
                        var s = statusMap[t.status] || statusMap['open'];
                        var isSys = !!t.is_system;
                        var borderStyle = isSys ? 'border-right:3px solid #8b5cf6;' : '';
                        var sysBadge = isSys ? '<span style="color:#8b5cf6;font-size:11px">سیستمی</span> ' : '';
                        var dateStr = t.updated_at_jalali || t.updated_at || '';
                        html += '<div class="wp-ticket-row-card" style="' + borderStyle + '">';
                        html += '  <div>';
                        html += '    <strong style="font-size:13px;display:block;color:#1e293b">' + sysBadge + escHtml(t.subject) + '</strong>';
                        html += '    <span style="font-size:10px;color:#94a3b8;display:block;margin-top:3px">' + escHtml(dateStr) + '</span>';
                        html += '  </div>';
                        html += '  <div style="display:flex;gap:10px;align-items:center">';
                        html += '    <span style="background:' + s.bg + ';color:' + s.color + ';padding:2px 8px;border-radius:100px;font-size:10px;font-weight:bold">' + s.label + '</span>';
                        html += '    <button type="button" class="button button-secondary wp-open-ticket-btn" data-ticket-id="' + parseInt(t.id, 10) + '" style="font-size:11px;font-weight:700">مشاهده</button>';
                        html += '  </div>';
                        html += '</div>';
                    });
                    html += '</div>';
                    listContainer.innerHTML = html;
                }
            }
            if (typeof callback === 'function') callback(res);
        })
        .catch(function(err) {
            if (icon) icon.classList.remove('ai-spin');
            if (btn) btn.disabled = false;
            if (typeof callback === 'function') callback(null);
        });
    };

    var refreshTicketsBtn = document.getElementById('wp-tickets-refresh-btn');
    if (refreshTicketsBtn) {
        refreshTicketsBtn.addEventListener('click', function() {
            window.wpRefreshTicketsList(true);
        });
    }

    // Chat reply
    var chatForm = document.getElementById('wp-chat-reply-form');
    if (chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var ticketId = document.getElementById('wp-chat-ticket-id').value;
            var message  = document.getElementById('wp-chat-reply-message').value;
            var nonce    = document.getElementById('wp_ticket_nonce').value;
            var chatMsg  = document.getElementById('wp-chat-reply-msg');

            chatMsg.style.cssText = 'display:block;color:#3b82f6';
            chatMsg.textContent   = 'ارسال...';

            var fd = new FormData();
            fd.append('action',    'softgm_ai_audio_reply_ticket');
            fd.append('nonce',     nonce);
            fd.append('ticket_id', ticketId);
            fd.append('message',   message);
            if (replyAttHandler.getBase64()) {
                fd.append('attachment_base64', replyAttHandler.getBase64());
                fd.append('attachment_name',   replyAttHandler.getName());
            }

            fetch(ajaxurl, { method: 'POST', body: fd })
            .then(function(r){ return r.json(); })
            .then(function(res) {
                if (res.success) {
                    chatMsg.style.color = '#10b981';
                    chatMsg.textContent = 'پاسخ ارسال شد.';
                    document.getElementById('wp-chat-reply-message').value = '';
                    replyAttHandler.reset();
                    wpOpenTicketChat(ticketId);
                    if (typeof window.wpRefreshTicketsList === 'function') {
                        window.wpRefreshTicketsList(true);
                    }
                } else {
                    chatMsg.style.color = '#ef4444';
                    chatMsg.textContent = (res.data && res.data.message) ? res.data.message : 'خطا.';
                }
            });
        });
    }

    var closeChatBtn = document.getElementById('wp-close-chat-btn');
    if (closeChatBtn) {
        closeChatBtn.addEventListener('click', function() {
            document.getElementById('wp-ticket-create-form-wrapper').style.display = 'block';
            document.getElementById('wp-ticket-chat-wrapper').style.display = 'none';
        });
    }

    // Open ticket chat
    window.wpOpenTicketChat = function(ticketId) {
        var nonce    = document.getElementById('wp_ticket_nonce').value;
        var chatWrap = document.getElementById('wp-ticket-chat-wrapper');
        var createWrap = document.getElementById('wp-ticket-create-form-wrapper');
        var container  = document.getElementById('wp-chat-messages-container');
        var subjectEl  = document.getElementById('wp-chat-subject-title');
        document.getElementById('wp-chat-ticket-id').value = ticketId;
        replyAttHandler.reset();

        container.innerHTML = '<div style="text-align:center;color:#94a3b8;font-size:13px;padding:20px">در حال بارگذاری...</div>';
        createWrap.style.display = 'none';
        chatWrap.style.display   = 'block';

        var fd = new FormData();
        fd.append('action',    'softgm_ai_audio_get_ticket');
        fd.append('nonce',     nonce);
        fd.append('ticket_id', ticketId);

        fetch(ajaxurl, { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(res) {
            if (!res.success) {
                container.innerHTML = '<div style="color:#ef4444;font-size:13px">خطا در بارگذاری تیکت.</div>';
                return;
            }
            var ticket  = res.data.ticket;
            var replies = res.data.replies || [];
            if (subjectEl) subjectEl.textContent = ticket.subject;

            var html = '';
            // First message (ticket body)
            html += '<div class="wp-chat-bubble ' + (ticket.is_system ? 'system' : 'user') + '">';
            html += '<div>' + escHtml(ticket.message) + '</div>';
            if (ticket.attachment_url) {
                html += '<div class="wp-chat-attachment"><a href="' + escHtml(ticket.attachment_url) + '" target="_blank" rel="noopener noreferrer"><img src="' + escHtml(ticket.attachment_url) + '" class="wp-chat-img-thumb" alt="تصویر پیوست" /><span class="wp-chat-att-label"><span class="dashicons dashicons-paperclip" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> مشاهده تصویر پیوست</span></a></div>';
            }
            html += '<div class="wp-chat-meta">' + escHtml(ticket.created_at) + '</div>';
            html += '</div>';

            replies.forEach(function(r) {
                var cls = r.is_admin ? 'admin' : 'user';
                html += '<div class="wp-chat-bubble ' + cls + '">';
                html += '<div>' + escHtml(r.message) + '</div>';
                if (r.attachment_url) {
                    html += '<div class="wp-chat-attachment"><a href="' + escHtml(r.attachment_url) + '" target="_blank" rel="noopener noreferrer"><img src="' + escHtml(r.attachment_url) + '" class="wp-chat-img-thumb" alt="تصویر پیوست" /><span class="wp-chat-att-label"><span class="dashicons dashicons-paperclip" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> مشاهده تصویر پیوست</span></a></div>';
                }
                html += '<div class="wp-chat-meta">' + escHtml(r.username || '') + ' · ' + escHtml(r.created_at) + '</div>';
                html += '</div>';
            });

            container.innerHTML = html;
            container.scrollTop = container.scrollHeight;
        });
    };

    // ── Queue & Request Management Handlers (Moved from inline <script>, XSS-safe) ──
    var queueNonce = (typeof softgmAiAudioSettingsData !== 'undefined' && softgmAiAudioSettingsData.queueNonce) ? softgmAiAudioSettingsData.queueNonce : '';
    var settingsAjaxUrl = (typeof softgmAiAudioSettingsData !== 'undefined' && softgmAiAudioSettingsData.ajaxurl) ? softgmAiAudioSettingsData.ajaxurl : (window.ajaxurl || '/wp-admin/admin-ajax.php');

    var trialPostGoBtn = document.getElementById('ai-audio-trial-go-btn');
    if (trialPostGoBtn) {
        trialPostGoBtn.addEventListener('click', function () {
            var sel = document.getElementById('ai-audio-trial-post-select');
            if (sel && sel.value) {
                window.location.href = sel.value;
            }
        });
    }

    var reqFilterInput = document.getElementById('ai-req-filter-input');
    if (reqFilterInput) {
        reqFilterInput.addEventListener('input', function () {
            var filter = reqFilterInput.value.toLowerCase();
            document.querySelectorAll('.ai-req-row').forEach(function (row) {
                var text = (row.getAttribute('data-search') || '').toLowerCase();
                row.style.display = text.indexOf(filter) > -1 ? '' : 'none';
            });
        });
    }

    var syncAllBtn = document.getElementById('ai-sync-all-btn');
    if (syncAllBtn) {
        syncAllBtn.addEventListener('click', function () {
            var origText = syncAllBtn.innerHTML;
            syncAllBtn.disabled = true;
            syncAllBtn.innerHTML = '<span class="dashicons dashicons-update ai-spin"></span> در حال همگام‌سازی کل صف...';
            jQuery.post(settingsAjaxUrl, { action: 'softgm_ai_audio_sync_all_requests', nonce: queueNonce }, function (res) {
                alert((res && res.data && res.data.message) ? res.data.message : 'همگام‌سازی پایان یافت.');
                location.reload();
            }).fail(function () {
                alert('خطا در همگام‌سازی.');
                syncAllBtn.disabled = false;
                syncAllBtn.innerHTML = origText;
            });
        });
    }

    var reloadReqBtn = document.getElementById('ai-req-reload-btn');
    if (reloadReqBtn) {
        reloadReqBtn.addEventListener('click', function () {
            location.reload();
        });
    }

    var clearLogsBtn = document.getElementById('ai-clear-system-logs-btn');
    if (clearLogsBtn) {
        clearLogsBtn.addEventListener('click', function () {
            if (!confirm('آیا از پاکسازی لاگ‌های عمومی اطمینان دارید؟')) return;
            jQuery.post(settingsAjaxUrl, { action: 'softgm_ai_audio_clear_system_logs', nonce: queueNonce }, function (res) {
                alert((res && res.data && res.data.message) ? res.data.message : 'لاگ‌ها پاک شدند.');
                location.reload();
            });
        });
    }

    var closeLogsModalBtn = document.getElementById('ai-close-logs-modal-btn');
    if (closeLogsModalBtn) {
        closeLogsModalBtn.addEventListener('click', function () {
            var modal = document.getElementById('ai-logs-modal');
            if (modal) modal.style.display = 'none';
        });
    }

    document.addEventListener('click', function (e) {
        var syncBtn = e.target.closest ? e.target.closest('.ai-sync-single-post-btn') : null;
        if (syncBtn) {
            var postId = parseInt(syncBtn.getAttribute('data-post-id'), 10);
            if (!postId) return;
            var origText = syncBtn.innerHTML;
            syncBtn.disabled = true;
            syncBtn.innerHTML = '<span class="dashicons dashicons-update ai-spin" style="font-size:12px;width:12px;height:12px;vertical-align:middle"></span> در حال بررسی...';
            jQuery.post(settingsAjaxUrl, { action: 'softgm_ai_audio_sync_post_request', nonce: queueNonce, post_id: postId }, function (res) {
                if (res && res.success) {
                    alert(res.data.message || 'عملیات با موفقیت انجام شد.');
                    location.reload();
                } else {
                    alert((res && res.data && res.data.message) ? res.data.message : 'خطا در همگام‌سازی.');
                    syncBtn.disabled = false;
                    syncBtn.innerHTML = origText;
                }
            }).fail(function () {
                alert('خطای ارتباط شبکه رخ داد.');
                syncBtn.disabled = false;
                syncBtn.innerHTML = origText;
            });
            return;
        }

        var resetBtn = e.target.closest ? e.target.closest('.ai-reset-single-post-btn') : null;
        if (resetBtn) {
            var rPostId = parseInt(resetBtn.getAttribute('data-post-id'), 10);
            if (!rPostId || !confirm('آیا از ریست کردن وضعیت این نوشته اطمینان دارید؟ قفل پردازش باز خواهد شد.')) return;
            var rOrig = resetBtn.innerHTML;
            resetBtn.disabled = true;
            resetBtn.textContent = '...';
            jQuery.post(settingsAjaxUrl, { action: 'softgm_ai_audio_reset_post_lock', nonce: queueNonce, post_id: rPostId }, function (res) {
                if (res && res.success) {
                    alert(res.data.message || 'قفل وضعیت باز شد.');
                    location.reload();
                } else {
                    alert((res && res.data && res.data.message) ? res.data.message : 'خطا در باز کردن قفل.');
                    resetBtn.disabled = false;
                    resetBtn.innerHTML = rOrig;
                }
            });
            return;
        }

        var logsBtn = e.target.closest ? e.target.closest('.ai-show-post-logs-btn') : null;
        if (logsBtn) {
            var lPostId = parseInt(logsBtn.getAttribute('data-post-id'), 10);
            if (!lPostId) return;
            var modal = document.getElementById('ai-logs-modal');
            var body = document.getElementById('ai-modal-logs-body');
            var title = document.getElementById('ai-modal-post-title');
            if (modal) modal.style.display = 'flex';
            if (body) body.innerHTML = '<div style="text-align:center;padding:30px;color:#64748b">در حال دریافت لاگ‌ها...</div>';

            jQuery.post(settingsAjaxUrl, { action: 'softgm_ai_audio_get_post_logs', nonce: queueNonce, post_id: lPostId }, function (res) {
                if (res && res.success) {
                    if (title) title.textContent = 'لاگ‌های نوشته: ' + (res.data.title || '');
                    var logs = res.data.logs || [];
                    if (!body) return;
                    if (logs.length === 0) {
                        body.innerHTML = '<p style="color:#64748b;text-align:center;padding:20px">هنوز لاگی برای این نوشته ثبت نشده است.</p>';
                        return;
                    }
                    var html = '<div style="display:flex;flex-direction:column;gap:10px">';
                    logs.forEach(function (l) {
                        var bg = '#f8fafc', bd = '#e2e8f0', tc = '#1e293b';
                        if (l.type === 'success') { bg = '#ecfdf5'; bd = '#a7f3d0'; tc = '#065f46'; }
                        else if (l.type === 'error') { bg = '#fef2f2'; bd = '#fecaca'; tc = '#991b1b'; }
                        else if (l.type === 'warning') { bg = '#fef3c7'; bd = '#fde68a'; tc = '#92400e'; }
                        html += '<div style="background:' + bg + ';border:1px solid ' + bd + ';color:' + tc + ';padding:10px 14px;border-radius:8px">';
                        html += '<div style="display:flex;justify-content:space-between;font-size:11px;color:#64748b;margin-bottom:4px"><span>' + escHtml(String(l.type || '').toUpperCase()) + '</span><span>' + escHtml(l.time || '') + '</span></div>';
                        html += '<div style="font-weight:600">' + escHtml(l.message || '') + '</div>';
                        html += '</div>';
                    });
                    html += '</div>';
                    body.innerHTML = html;
                } else if (body) {
                    body.innerHTML = '<p style="color:#ef4444;text-align:center">خطا در بارگذاری لاگ‌ها.</p>';
                }
            });
            return;
        }

        var ticketOpenBtn = e.target.closest ? e.target.closest('.wp-open-ticket-btn') : null;
        if (ticketOpenBtn) {
            var tid = parseInt(ticketOpenBtn.getAttribute('data-ticket-id'), 10);
            if (tid && typeof window.wpOpenTicketChat === 'function') {
                window.wpOpenTicketChat(tid);
            }
        }
    });

    // ── Direct Outbound Domain Verification Handler ──
    var verifyDomainBtn = document.getElementById('ai-audio-verify-domain-btn');
    if (verifyDomainBtn) {
        verifyDomainBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var keyField = document.getElementById('ai_audio_api_key_field') || document.querySelector('[name=softgm_ai_audio_api_key]');
            var apiKey = keyField ? keyField.value.trim() : '';
            var noticeBox = document.getElementById('ai-audio-verify-notice');
            var badgeWrap = document.getElementById('ai-audio-domain-badge-wrap');
            var btnText = document.getElementById('ai-audio-verify-domain-text');

            if (!apiKey) {
                if (noticeBox) {
                    noticeBox.style.display = 'block';
                    noticeBox.style.background = '#fef2f2';
                    noticeBox.style.border = '1px solid #fecaca';
                    noticeBox.style.color = '#991b1b';
                    noticeBox.textContent = 'لطفاً ابتدا کلید API اختصاصی دامنه را وارد فرمایید.';
                }
                return;
            }

            verifyDomainBtn.disabled = true;
            if (btnText) {
                btnText.innerHTML = '<span class="dashicons dashicons-update ai-spin" style="animation:ai-spin 1s linear infinite;vertical-align:middle;display:inline-block;margin-left:4px"></span> در حال بررسی و احراز...';
            }
            if (noticeBox) {
                noticeBox.style.display = 'block';
                noticeBox.style.background = '#eff6ff';
                noticeBox.style.border = '1px solid #bfdbfe';
                noticeBox.style.color = '#1d4ed8';
                noticeBox.innerHTML = '<span class="dashicons dashicons-update ai-spin" style="animation:ai-spin 1s linear infinite;vertical-align:middle;display:inline-block;margin-left:4px"></span> در حال برقراری ارتباط با سامانه مرکزی سافت جی‌ام و احراز هویت دامنه...';
            }

            var fd = new FormData();
            fd.append('action', 'softgm_ai_audio_verify_domain_action');
            fd.append('api_key', apiKey);
            fd.append('nonce', (typeof softgmAiAudioSettingsData !== 'undefined' && softgmAiAudioSettingsData.nonce) ? softgmAiAudioSettingsData.nonce : '');

            fetch(settingsAjaxUrl, {
                method: 'POST',
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                verifyDomainBtn.disabled = false;
                if (btnText) btnText.textContent = 'بررسی مجدد احراز دامنه';

                if (noticeBox) {
                    noticeBox.style.display = 'block';
                    if (res.success) {
                        noticeBox.style.background = '#ecfdf5';
                        noticeBox.style.border = '1px solid #a7f3d0';
                        noticeBox.style.color = '#065f46';
                        noticeBox.innerHTML = '✔ ' + escHtml(res.data.message || 'دامنه با موفقیت در سامانه مرکزی تایید و فعال شد.');
                        if (badgeWrap) {
                            badgeWrap.innerHTML = '<span style="font-size:12px;background:#ecfdf5;color:#047857;padding:6px 14px;border-radius:20px;border:1px solid #a7f3d0;font-weight:700;display:inline-flex;align-items:center;gap:6px"><span class="dashicons dashicons-yes" style="font-size:16px;width:16px;height:16px;line-height:16px"></span> دامنه احراز و متصل است</span>';
                        }
                        setTimeout(function () {
                            window.location.reload();
                        }, 1800);
                    } else {
                        noticeBox.style.background = '#fef2f2';
                        noticeBox.style.border = '1px solid #fecaca';
                        noticeBox.style.color = '#991b1b';
                        noticeBox.innerHTML = '✖ ' + escHtml(res.data && res.data.message ? res.data.message : 'احراز دامنه ناموفق بود.');
                        if (badgeWrap) {
                            badgeWrap.innerHTML = '<span style="font-size:12px;background:#fffbeb;color:#b45309;padding:6px 14px;border-radius:20px;border:1px solid #fde68a;font-weight:700;display:inline-flex;align-items:center;gap:6px"><span class="dashicons dashicons-warning" style="font-size:16px;width:16px;height:16px;line-height:16px"></span> در انتظار احراز با سرور</span>';
                        }
                    }
                }
            })
            .catch(function (err) {
                verifyDomainBtn.disabled = false;
                if (btnText) btnText.textContent = 'بررسی و احراز دامنه';
                if (noticeBox) {
                    noticeBox.style.display = 'block';
                    noticeBox.style.background = '#fef2f2';
                    noticeBox.style.border = '1px solid #fecaca';
                    noticeBox.style.color = '#991b1b';
                    noticeBox.innerHTML = '✖ خطای ارتباط شبکه: ' + escHtml(err.message);
                }
            });
        });
    }

    function escHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;').replace(/\n/g,'<br>');
    }
});
