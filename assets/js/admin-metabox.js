/**
 * Admin Metabox JS
 */
jQuery(document).ready(function ($) {
    var metaData = window.softgmAiAudioMetaboxData || {};
    var voices = metaData.voices || {};
    var engineSelect = $('#ai_audio_custom_engine');
    var voiceSelect = $('#ai_audio_custom_voice');
    var currentVoice = voiceSelect.attr('data-current');
    var baseApiUrl = metaData.baseApiUrl || '';
    var postId = metaData.postId || (parseInt($('.ai-audio-metabox-wrapper').data('post-id'), 10) || 0);
    var costBoxEl = $('.ai-cost-box');
    var statusBox = $('#ai-audio-status-box');
    var statusText = $('#ai-audio-status-text');
    var queuePosEl = $('#ai-audio-queue-pos');
    var nonce = metaData.nonce || '';
    var charCount = metaData.charCount || 0;
    var siteDefaultEngine = metaData.siteDefaultEngine || 'gemini';
    var enginePrices = metaData.enginePrices || {};
    var isGenerating = false;

// ── گوینده‌ها ──
                    function updateVoices() {
                        var engine = engineSelect.val() || siteDefaultEngine;
                        voiceSelect.empty().append('<option value="">پیش‌فرض سایت</option>');
                        if (voices[engine]) {
                            $.each(voices[engine], function (i, v) {
                                var sel = (v.value === currentVoice) ? ' selected' : '';
                                voiceSelect.append('<option value="' + v.value + '"' + sel + '>' + v.label + '</option>');
                            });
                            voiceSelect.prop('disabled', false);
                        } else {
                            voiceSelect.prop('disabled', true);
                        }
                    function formatUsdOrCents(amount) {
                        if (amount === undefined || amount === null || isNaN(amount)) return '$0.00';
                        var num = Number(amount);
                        if (num <= 0) return '$0.00';
                        if (num >= 1.0) {
                            return '$' + num.toFixed(2) + ' دلار';
                        } else if (num >= 0.01) {
                            var cents = (num * 100).toFixed(1);
                            return cents + ' سنت ($' + num.toFixed(3) + ')';
                        } else {
                            var cents = (num * 100).toFixed(2);
                            return cents + ' سنت ($' + num.toFixed(4) + ')';
                        }
                    }

                    // به‌روزرسانی هزینه تخمینی بر اساس موتور
                    if (costBoxEl.length > 0) {
                        var eng = engineSelect.val();
                        // اگه پیش‌فرض سایت انتخابه، موتور پیش‌فرض WP رو بگیر
                        var effectiveEng = eng || siteDefaultEngine || 'gemini';
                        var pricePerChar = (enginePrices[effectiveEng] !== undefined)
                            ? enginePrices[effectiveEng]
                            : ((enginePrices['gemini'] !== undefined) ? enginePrices['gemini'] : 0.000100);
                        var cost = charCount * pricePerChar;
                        costBoxEl.find('strong').eq(1).text(formatUsdOrCents(cost));
                    }
                }
                engineSelect.on('change', updateVoices);
                updateVoices();

                // ── پیش‌شنیدن ──
                var previewAudio = null, isPlaying = false;
                $('#ai-audio-metabox-preview-btn').on('click', function (e) {
                    e.preventDefault();
                    if (isPlaying) {
                        if (previewAudio) { previewAudio.pause(); previewAudio.currentTime = 0; }
                        $(this).text('▶ شنیدن نمونه صدا');
                        isPlaying = false;
                        return;
                    }
                    var engine = engineSelect.val() || siteDefaultEngine;
                    var voice = voiceSelect.val() || '';
                    var url = baseApiUrl.replace(/\/$/, '') + '/api/tts/preview?engine=' + encodeURIComponent(engine) + '&voice=' + encodeURIComponent(voice);
                    var btn = $(this).text('⏳ بارگذاری...').prop('disabled', true);
                    previewAudio = new Audio(url);
                    previewAudio.oncanplaythrough = function () {
                        btn.prop('disabled', false).text('⏹ توقف');
                        isPlaying = true;
                        previewAudio.play();
                    };
                    previewAudio.onended = function () { btn.text('▶ شنیدن نمونه صدا'); isPlaying = false; };
                    previewAudio.onerror = function () { btn.text('▶ شنیدن نمونه صدا').prop('disabled', false); isPlaying = false; };
                });

                // ── Task 2: تولید صدا ──
                $('#ai-audio-generate-btn').on('click', function () {
                    var btn = $(this);
                    if (!confirm('آیا می‌خواهید همین الان صدا تولید شود؟\nهزینه تخمینی: ' + costBoxEl.find('strong').eq(1).text())) return;
                        btn.prop('disabled', true).text('⏳ ارسال درخواست...');
                        $.post(ajaxurl, {
                            action: 'softgm_ai_audio_generate_now',
                            nonce: nonce,
                            post_id: postId,
                            custom_engine: engineSelect.val(),
                            custom_voice: voiceSelect.val()
                        }, function (res) {
                            if (res.success) {
                                isGenerating = true;
                                statusBox.css({ 'background': '#fef3c7', 'border-color': '#fde68a' });
                                statusText.text('⏳ درخواست در صف پردازش...');
                                btn.prop('disabled', true).text('⏳ در صف پردازش...');
                                startStatusPolling();
                            } else {
                                alert(res.data.message || 'خطا');
                                btn.prop('disabled', false).html('<span class="dashicons dashicons-microphone" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> تولید صدا همین الان');
                            }
                        });
                    });

                    // ── Task 3: polling وضعیت ──
                    var pollTimer = null;
                    var idleRetryCount = 0;       // تعداد دفعاتی که idle برگشته
                    var MAX_IDLE_RETRIES = 6;     // حداکثر ۶ بار (۳۰ ثانیه) صبر میکنیم
                    var isGenerating = false;     // آیا ما generate را شروع کرده‌ایم؟

                    function startStatusPolling() {
                        if (pollTimer) clearInterval(pollTimer);
                        idleRetryCount = 0;
                        pollTimer = setInterval(function () { pollStatus(); }, 5000);
                        pollStatus();
                    }
                    function pollStatus() {
                        $.post(ajaxurl, { action: 'softgm_ai_audio_check_status', nonce: nonce, post_id: postId }, function (res) {
                            if (!res.success) return;
                            var d = res.data;
                            statusText.text(d.message || d.state);
                            if (d.position > 0) {
                                queuePosEl.text('جایگاه در صف: ' + d.position);
                            } else {
                                queuePosEl.text('');
                            }
                            if (d.state === 'completed') {
                                clearInterval(pollTimer);
                                statusBox.css({ 'background': '#f0fdf4', 'border-color': '#bbf7d0' });
                                statusText.text('صدا آماده شد! صفحه را رفرش کنید.');
                                queuePosEl.text('');
                                if (window.aiAudioRefreshBalance) window.aiAudioRefreshBalance();
                            } else if (d.state === 'checking') {
                                // سرور داره بررسی میکنه — polling رو ادامه بده
                                idleRetryCount = 0; // reset چون سرور داره کار میکنه
                                statusText.text('در حال بررسی نتیجه...');
                            } else if (d.state === 'idle') {
                                // اگه تازه generate زده بودیم و idle برگشت، ممکنه
                                // پردازش خیلی سریع (از کش) تموم شده باشه — retry کن
                                if (isGenerating && idleRetryCount < MAX_IDLE_RETRIES) {
                                    idleRetryCount++;
                                    statusText.text('در حال بررسی... (' + idleRetryCount + '/' + MAX_IDLE_RETRIES + ')');
                                    // ادامه polling
                                } else {
                                    clearInterval(pollTimer);
                                    if (isGenerating) {
                                        // بعد از همه retry ها هنوز idle — رفرش کن شاید صدا آماده شده
                                        statusText.text('در حال بررسی نتیجه...');
                                        setTimeout(function () { location.reload(); }, 1500);
                                    }
                                }
                            } else if (d.state === 'failed') {
                                clearInterval(pollTimer);
                                statusBox.css({ 'background': '#fef2f2', 'border-color': '#fee2e2' });
                                statusText.text('پردازش با خطا مواجه شد.');
                            }
                        });
                    }
                    if (metaData.isProcessing) { startStatusPolling(); }

                    // ── بازیابی و استعلام دستی از سرور ──
                    $('#ai-audio-sync-btn').on('click', function () {
                        var btn = $(this).prop('disabled', true).text('در حال استعلام از سرور...');
                        $.post(ajaxurl, { action: 'softgm_ai_audio_sync_post_request', nonce: nonce, post_id: postId }, function (res) {
                            if (res.success) {
                                alert(res.data.message || 'عملیات با موفقیت انجام شد.');
                                location.reload();
                            } else {
                                alert(res.data.message || 'خطا در ارتباط با سرور.');
                                btn.prop('disabled', false).html('<span class="dashicons dashicons-update" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> استعلام و بازیابی از سرور');
                            }
                        }).fail(function () {
                            alert('خطای ارتباط شبکه رخ داد.');
                            btn.prop('disabled', false).html('<span class="dashicons dashicons-update" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> استعلام و بازیابی از سرور');
                        });
                    });

                    // ── Task 7: لغو ──
                    $('#ai-audio-cancel-btn').on('click', function () {
                        if (!confirm('هشدار: پردازش لغو می‌شود.\nهزینه پردازش قابل بازگشت نیست.\nآیا مطمئنید؟')) return;
                        var btn = $(this).prop('disabled', true).text('در حال لغو...');
                        $.post(ajaxurl, { action: 'softgm_ai_audio_cancel_processing', nonce: nonce, post_id: postId }, function (res) {
                            if (res.success) {
                                alert(res.data.message);
                                location.reload();
                            } else {
                                alert(res.data.message || 'خطا در لغو');
                                btn.prop('disabled', false).html('<span class="dashicons dashicons-dismiss" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> لغو پردازش');
                            }
                        });
                    });

                    // ── Task 7: پردازش مجدد ──
                    $('#ai-audio-reprocess-btn').on('click', function () {
                        if (!confirm('هشدار: پردازش مجدد انجام می‌شود.\nهزینه پردازش قبلی و جدید هر دو کسر می‌شوند و قابل بازگشت نیستند.\nآیا ادامه می‌دهید؟')) return;
                        var btn = $(this).prop('disabled', true).text('در حال ثبت...');
                        $.post(ajaxurl, { action: 'softgm_ai_audio_reprocess', nonce: nonce, post_id: postId }, function (res) {
                            if (res.success) {
                                alert(res.data.message);
                                location.reload();
                            } else {
                                alert(res.data.message || 'خطا');
                                btn.prop('disabled', false).html('<span class="dashicons dashicons-update" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> پردازش مجدد');
                            }
                        });
                    });

                    // ── حذف و toggle visibility ──
                    $('.ai-audio-action-btn').on('click', function () {
                        var btn = $(this);
                        var action = btn.data('action');
                        var pid = btn.data('post-id');
                        if (action === 'delete_file' && !confirm('آیا از حذف فایل صوتی اطمینان دارید؟')) return;
                        btn.prop('disabled', true).css('opacity', '0.5');
                        $.post(ajaxurl, { action: 'softgm_ai_audio_' + action, nonce: nonce, post_id: pid }, function (res) {
                            if (res.success) { alert(res.data.message); location.reload(); }
                            else { alert(res.data.message || 'خطا'); btn.prop('disabled', false).css('opacity', '1'); }
                        });
                    });

                    // ── پاکسازی کامل کش و چانک‌های این صفحه ──
                    $('#ai-audio-clear-cache-btn').on('click', function () {
                        if (!confirm('آیا از پاکسازی کش و چانک‌های این صفحه مطمئن هستید؟\nتمامی فایل‌های صوتی، تایمینگ‌ها و چانک‌های کش‌شده از سایت و سرور حذف خواهند شد.')) return;
                        var btn = $(this);
                        var oldHtml = btn.html();
                        btn.prop('disabled', true).text('⏳ در حال پاکسازی کش و چانک‌ها...');
                        $.post(ajaxurl, {
                            action: 'softgm_ai_audio_clear_post_cache',
                            nonce: nonce,
                            post_id: postId
                        }, function (res) {
                            if (res.success) {
                                alert(res.data.message || 'کش و چانک‌های این صفحه با موفقیت پاکسازی شدند.');
                                location.reload();
                            } else {
                                alert(res.data.message || 'خطا در پاکسازی کش.');
                                btn.prop('disabled', false).html(oldHtml);
                            }
                        }).fail(function (xhr) {
                            var errMsg = 'خطای ارتباط در پاکسازی کش رخ داد.';
                            if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                                errMsg = xhr.responseJSON.data.message;
                            } else if (xhr && xhr.responseText && xhr.responseText.indexOf('<') === -1) {
                                errMsg += ' (' + xhr.responseText.trim() + ')';
                            } else if (xhr && xhr.status) {
                                errMsg += ' (کد خطا: ' + xhr.status + ')';
                            }
                            alert(errMsg);
                            btn.prop('disabled', false).html(oldHtml);
                        });
                    });

                    // ── استعلام مجدد وضعیت سهمیه هدیه از سرور ──
                    $('#ai-audio-refresh-trial-btn').on('click', function (e) {
                        e.preventDefault();
                        var btn = $(this);
                        var oldHtml = btn.html();
                        btn.html('<span class="dashicons dashicons-update" style="font-size:13px;width:13px;height:13px"></span> در حال استعلام...');
                        $.post(ajaxurl, {
                            action: 'softgm_ai_audio_refresh_trial_status',
                            nonce: nonce
                        }, function (res) {
                            if (res.success) {
                                location.reload();
                            } else {
                                alert(res.data.message || 'خطا در استعلام وضعیت هدیه.');
                                btn.html(oldHtml);
                            }
                        }).fail(function () {
                            alert('خطا در اتصال به سرور.');
                            btn.html(oldHtml);
                        });
                    });
                });
