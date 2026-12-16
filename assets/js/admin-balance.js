/**
 * SoftGM AI Audio — دریافت AJAX موجودی (بدون کند کردن لود صفحه)
 * - هنگام باز شدن صفحه تنظیمات و ویرایشگر مقاله خودکار اجرا می‌شود
 * - بعد از تکمیل ساخت صوت با window.aiAudioRefreshBalance() قابل فراخوانی است
 */
(function () {
    'use strict';
    var cfg = window.softgmAiAudioBalanceData;
    if (!cfg) return;

    var inflight = false;

    function all(sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); }

    function setStatus(el, text, isError, withSpinner) {
        var host = el.parentNode;
        var st = host.querySelector(':scope > .ai-audio-balance-status[data-for]');
        if (!text) { if (st) st.remove(); return; }
        if (!st) {
            st = document.createElement('div');
            st.className = 'ai-audio-balance-status';
            st.setAttribute('data-for', '1');
            el.insertAdjacentElement('afterend', st);
        }
        st.classList.toggle('is-error', !!isError);
        st.innerHTML = (withSpinner ? '<span class="ai-audio-spin"></span>' : '') + '<span></span>';
        st.lastChild.textContent = text;
    }

    function setLoading(on) {
        all('.ai-audio-balance').forEach(function (el) {
            el.classList.toggle('is-loading', on);
            if (on) setStatus(el, 'در حال دریافت موجودی…', false, true);
        });
        all('[data-ai-refresh-balance]').forEach(function (b) { b.classList.toggle('is-spinning', on); });
    }

    function applyColor(line, balance) {
        var cost = parseFloat(line.getAttribute('data-cost'));
        line.setAttribute('data-balance', balance);
        if (isNaN(cost)) return;
        line.style.color = balance >= cost ? '#065f46' : '#991b1b';
    }

    function refresh() {
        if (inflight) return;
        inflight = true;
        setLoading(true);

        var body = new URLSearchParams();
        body.set('action', 'softgm_ai_audio_refresh_balance');
        body.set('nonce', cfg.nonce);

        fetch(cfg.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success) {
                    var msg = (res && res.data && res.data.message) || 'دریافت موجودی ناموفق بود.';
                    throw new Error(msg);
                }
                var d = res.data;
                all('.ai-audio-balance').forEach(function (el) {
                    var changed = el.textContent.trim() !== d.balance_formatted;
                    el.textContent = d.balance_formatted;
                    setStatus(el, '');
                    if (changed) {
                        el.classList.remove('is-updated'); void el.offsetWidth; el.classList.add('is-updated');
                    }
                });
                all('.ai-audio-balance-line').forEach(function (l) { applyColor(l, d.balance); });
                if (d.total_generations !== null && d.total_generations !== undefined) {
                    all('.ai-audio-generations').forEach(function (el) {
                        el.textContent = Number(d.total_generations).toLocaleString('fa-IR') + ' فایل';
                    });
                }
            })
            .catch(function (err) {
                all('.ai-audio-balance').forEach(function (el) {
                    setStatus(el, 'به‌روزرسانی انجام نشد؛ مقدار ذخیره‌شده نمایش داده می‌شود.', true, false);
                    el.setAttribute('title', err.message || '');
                });
            })
            .then(function () {
                inflight = false;
                setLoading(false);
                // پیام خطا بعد از لودینگ باید بماند؛ setLoading(false) آن را پاک نمی‌کند
            });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-ai-refresh-balance]') : null;
        if (!btn) return;
        e.preventDefault();
        refresh();
    });

    window.aiAudioRefreshBalance = refresh;

    // اجرای خودکار بعد از آماده شدن صفحه، بدون مسدود کردن رندر
    function start() {
        if (!document.querySelector('.ai-audio-balance')) return;
        (window.requestIdleCallback || function (f) { return setTimeout(f, 50); })(refresh);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
