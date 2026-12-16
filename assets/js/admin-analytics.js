/**
 * Admin Analytics Dashboard JS
 */
(function() {
    'use strict';

    var analyticsConfig = window.softgmAiAudioAnalyticsData || {};
    var AAD = {
        nonce: analyticsConfig.nonce || '',
        ajaxurl: analyticsConfig.ajaxurl || (window.ajaxurl || '/wp-admin/admin-ajax.php'),
        chartUrl: analyticsConfig.chartUrl || '',
        currentDays: 30,
        data: null,
        charts: {},
        chartsReady: false,
    };

    /* ===================== Chart.js loader (Local native asset) ===================== */
    function loadChartJs(cb) {
        if (window.Chart) { cb(); return; }
        var s = document.createElement('script');
        s.src = AAD.chartUrl;
        s.onload = cb;
        s.onerror = function() {
            console.error('[AAD] Failed to load local Chart.js from:', AAD.chartUrl);
            cb();
        };
        document.head.appendChild(s);
    }

    /* ===================== Number formatter ===================== */
    function numFa(n) {
        if (n === undefined || n === null) return '۰';
        return String(Math.round(n)).replace(/\d/g, function(d) {
            return '۰۱۲۳۴۵۶۷۸۹'[d];
        });
    }
    function numEn(n) { return Math.round(n || 0); }

    /* ===================== Data loader ===================== */
    function loadData(days) {
        AAD.currentDays = days;
        showKpiSkeletons();

        var fd = new FormData();
        fd.append('action', 'softgm_ai_audio_get_analytics');
        fd.append('nonce', AAD.nonce);
        fd.append('days', days);

        fetch(AAD.ajaxurl, { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success) {
                    AAD.data = res.data;
                    // try/catch: اگه خطایی در render بود، fetch.catch رو فعال نکنه
                    try { renderAll(); } catch(e) { console.error('[AAD] render error:', e); }
                } else {
                    showError();
                }
            })
            .catch(function(e) { console.error('[AAD] fetch error:', e); showError(); });
    }

    /* ===================== Render All ===================== */
    function renderAll() {
        loadChartJs(function() {
            AAD.chartsReady = true;
            renderKpi();
            renderDailyChart();
            renderSpeedChart();
            renderHlChart();
            renderFunnel();
            renderTopPosts();
            document.getElementById('aad-last-updated').textContent = 'آخرین بروزرسانی: ' + new Date().toLocaleTimeString('fa-IR');
        });
    }

    /* ===================== KPI Cards ===================== */
    function showKpiSkeletons() {
        var grid = document.getElementById('aad-kpi-grid');
        var html = '';
        for (var i = 0; i < 6; i++) {
            html += '<div class="aad-kpi-card">' +
                '<div class="aad-kpi-icon aad-skeleton" style="width:40px;height:40px;margin-bottom:12px"></div>' +
                '<div class="aad-skeleton" style="height:28px;width:70%;margin-bottom:6px"></div>' +
                '<div class="aad-skeleton" style="height:12px;width:50%"></div>' +
                '</div>';
        }
        grid.innerHTML = html;
    }

    function renderKpi() {
        var kpi = AAD.data.kpi;
        var cards = [
            {
                icon: '<span class="dashicons dashicons-format-audio" style="font-size:22px;line-height:40px;color:#7c3aed"></span>',
                iconBg: '#f5f3ff',
                color: 'linear-gradient(90deg,#8b5cf6,#6d28d9)',
                value: numFa(kpi.total_plays),
                label: 'کل پخش‌ها',
                sub: kpi.unique_listeners ? numFa(kpi.unique_listeners) + ' شنونده یکتا' : null,
                change: kpi.plays_change,
            },
            {
                icon: '<span class="dashicons dashicons-visibility" style="font-size:22px;line-height:40px;color:#2563eb"></span>',
                iconBg: '#eff6ff',
                color: 'linear-gradient(90deg,#3b82f6,#1d4ed8)',
                value: numFa(kpi.total_views),
                label: 'بازدید پلیر',
                sub: kpi.unique_views ? numFa(kpi.unique_views) + ' کاربر یکتا' : null,
                change: null,
            },
            {
                icon: '<span class="dashicons dashicons-performance" style="font-size:22px;line-height:40px;color:#d97706"></span>',
                iconBg: '#fefce8',
                color: 'linear-gradient(90deg,#f59e0b,#d97706)',
                value: numFa(kpi.ctr) + '%',
                label: 'نرخ کلیک (CTR)',
                sub: (kpi.unique_views && kpi.unique_listeners) ? numFa(kpi.unique_listeners) + ' از ' + numFa(kpi.unique_views) + ' کاربر' : null,
                tooltip: kpi.raw_ctr ? 'نرخ بر مبنای کل رویدادها: ' + numFa(kpi.raw_ctr) + '٪' : null,
                change: null,
                raw: kpi.ctr,
                isPercent: true,
            },
            {
                icon: '<span class="dashicons dashicons-yes-alt" style="font-size:22px;line-height:40px;color:#059669"></span>',
                iconBg: '#f0fdf4',
                color: 'linear-gradient(90deg,#10b981,#059669)',
                value: numFa(kpi.completion_rate) + '%',
                label: 'نرخ تکمیل',
                sub: kpi.total_completes ? numFa(kpi.total_completes) + ' شنونده تا پایان' : null,
                change: kpi.completion_change,
                isPercent: true,
            },
            {
                icon: '<span class="dashicons dashicons-groups" style="font-size:22px;line-height:40px;color:#9333ea"></span>',
                iconBg: '#fdf4ff',
                color: 'linear-gradient(90deg,#a855f7,#7e22ce)',
                value: numFa(kpi.unique_listeners),
                label: 'شنوندگان یکتا',
                sub: (kpi.unique_views && kpi.unique_listeners) ? numFa(Math.round((kpi.unique_listeners / kpi.unique_views) * 100)) + '٪ از کل مخاطبان' : null,
                change: null,
            },
            {
                icon: '<span class="dashicons dashicons-clock" style="font-size:22px;line-height:40px;color:#ea580c"></span>',
                iconBg: '#fff7ed',
                color: 'linear-gradient(90deg,#f97316,#ea580c)',
                value: kpi.avg_duration > 0 ? numFa(Math.floor(kpi.avg_duration / 60)) + ':' + numFa(kpi.avg_duration % 60) : '—',
                label: 'میانگین زمان گوش دادن',
                sub: 'دقیقه : ثانیه',
                change: null,
            },
        ];

        var html = '';
        cards.forEach(function(c) {
            var changeHtml = '';
            if (c.change !== null && c.change !== undefined) {
                var cls = c.change > 0 ? 'up' : (c.change < 0 ? 'down' : 'neutral');
                var arrow = c.change > 0 ? '↑' : (c.change < 0 ? '↓' : '—');
                changeHtml = '<span class="aad-kpi-change ' + cls + '">' + arrow + ' ' + Math.abs(c.change) + '%</span>';
            }
            var subHtml = c.sub ? '<div class="aad-kpi-sub">' + c.sub + '</div>' : '';
            var titleAttr = c.tooltip ? ' title="' + c.tooltip + '"' : '';
            html += '<div class="aad-kpi-card"' + titleAttr + ' style="--kpi-color:' + c.color + ';--kpi-icon-bg:' + c.iconBg + '">' +
                changeHtml +
                '<div class="aad-kpi-icon">' + c.icon + '</div>' +
                '<div class="aad-kpi-value" data-target="' + (c.raw || 0) + '">' + c.value + '</div>' +
                '<div class="aad-kpi-label">' + c.label + '</div>' +
                subHtml +
                '</div>';
        });

        var grid = document.getElementById('aad-kpi-grid');
        grid.innerHTML = html;

        // Counter animation
        grid.querySelectorAll('.aad-kpi-value').forEach(function(el) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            el.style.transition = 'all .4s ease';
            setTimeout(function() {
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, 50);
        });
    }

    /* ===================== Shamsi Date Converter ===================== */
    function gregorianToJalali(gy, gm, gd) {
        var g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        var jy = (gy > 1600) ? 979 : 0;
        gy -= (gy > 1600) ? 1600 : 621;
        var gy2 = (gm > 2) ? (gy + 1) : gy;
        var days = (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) - 80 + gd + g_d_m[gm - 1];
        jy += 33 * Math.floor(days / 12053);
        days %= 12053;
        jy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            jy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        var jm = (days < 186) ? 1 + Math.floor(days / 31) : 7 + Math.floor((days - 186) / 30);
        var jd = 1 + ((days < 186) ? (days % 31) : ((days - 186) % 30));
        return [jy, jm, jd];
    }

    function formatShamsiDateStr(dateStr, includeYear) {
        if (!dateStr) return '—';
        var parts = dateStr.split('-');
        if (parts.length < 3) return dateStr;
        var gy = parseInt(parts[0], 10);
        var gm = parseInt(parts[1], 10);
        var gd = parseInt(parts[2], 10);
        var j = gregorianToJalali(gy, gm, gd);
        var months = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
        if (includeYear) {
            return numFa(j[2]) + ' ' + months[j[1]] + ' ' + numFa(j[0]);
        }
        return numFa(j[2]) + ' ' + months[j[1]];
    }

    /* ===================== Daily Chart ===================== */
    function renderDailyChart() {
        var canvasEl = document.getElementById('aad-daily-chart');
        if (!canvasEl) return;
        var daily    = AAD.data.daily;
        var labels   = daily.map(function(d) { return formatShamsiDateStr(d.date, false); });
        var plays    = daily.map(function(d) { return d.plays; });
        var completes = daily.map(function(d) { return d.completes; });
        var views    = daily.map(function(d) { return d.views; });

        if (AAD.charts.daily) AAD.charts.daily.destroy();
        var ctx = canvasEl.getContext('2d');

        // Dynamic vertical canvas gradients for area fills
        var h = canvasEl.clientHeight || 220;
        var gradViews = ctx.createLinearGradient(0, 0, 0, h);
        gradViews.addColorStop(0, 'rgba(59, 130, 246, 0.28)');
        gradViews.addColorStop(0.8, 'rgba(59, 130, 246, 0.03)');
        gradViews.addColorStop(1, 'rgba(59, 130, 246, 0.00)');

        var gradPlays = ctx.createLinearGradient(0, 0, 0, h);
        gradPlays.addColorStop(0, 'rgba(139, 92, 246, 0.35)');
        gradPlays.addColorStop(0.8, 'rgba(139, 92, 246, 0.04)');
        gradPlays.addColorStop(1, 'rgba(139, 92, 246, 0.00)');

        var gradCompletes = ctx.createLinearGradient(0, 0, 0, h);
        gradCompletes.addColorStop(0, 'rgba(16, 185, 129, 0.26)');
        gradCompletes.addColorStop(0.8, 'rgba(16, 185, 129, 0.03)');
        gradCompletes.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

        AAD.charts.daily = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'بازدید',
                        data: views,
                        borderColor: '#3b82f6',
                        backgroundColor: gradViews,
                        fill: true,
                        tension: 0.42,
                        borderWidth: 2.2,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#ffffff',
                        pointHoverBorderColor: '#3b82f6',
                        pointHoverBorderWidth: 3,
                    },
                    {
                        label: 'پخش',
                        data: plays,
                        borderColor: '#8b5cf6',
                        backgroundColor: gradPlays,
                        fill: true,
                        tension: 0.42,
                        borderWidth: 3,
                        pointRadius: 0,
                        pointHoverRadius: 7,
                        pointHoverBackgroundColor: '#ffffff',
                        pointHoverBorderColor: '#8b5cf6',
                        pointHoverBorderWidth: 3.5,
                    },
                    {
                        label: 'تکمیل',
                        data: completes,
                        borderColor: '#10b981',
                        backgroundColor: gradCompletes,
                        fill: true,
                        tension: 0.42,
                        borderWidth: 2.2,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#ffffff',
                        pointHoverBorderColor: '#10b981',
                        pointHoverBorderWidth: 3,
                    },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        rtl: true,
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 16,
                            font: { family: 'Vazirmatn, -apple-system, sans-serif', size: 12, weight: '700' }
                        }
                    },
                    tooltip: {
                        rtl: true,
                        backgroundColor: 'rgba(15, 23, 42, 0.90)',
                        padding: 12,
                        cornerRadius: 12,
                        borderWidth: 1,
                        borderColor: 'rgba(255,255,255,0.12)',
                        titleFont: { family: 'Vazirmatn, sans-serif', size: 12, weight: '700' },
                        bodyFont: { family: 'Vazirmatn, sans-serif', size: 11 },
                        usePointStyle: true,
                        boxPadding: 6,
                        callbacks: {
                            title: function(items) {
                                if (!items || !items.length) return '';
                                var idx = items[0].dataIndex;
                                return 'تاریخ: ' + formatShamsiDateStr(daily[idx].date, true);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxTicksLimit: 10, font: { family: 'Vazirmatn, sans-serif', size: 11 }, color: '#94a3b8' }
                    },
                    y: {
                        grid: { color: 'rgba(226, 232, 240, 0.65)', borderDash: [4, 4] },
                        beginAtZero: true,
                        ticks: { font: { family: 'Vazirmatn, sans-serif', size: 11 }, color: '#94a3b8', stepSize: 1 }
                    }
                }
            }
        });
    }

    /* ===================== Speed Donut ===================== */
    function renderSpeedChart() {
        var canvasEl = document.getElementById('aad-speed-chart');
        if (!canvasEl) return;

        var speeds = AAD.data.speeds;
        var labels = Object.keys(speeds).map(function(k) { return k + '\u00d7'; });
        var values = Object.values(speeds);
        var total  = values.reduce(function(a,b){return a+b;}, 0);
        var wrap   = canvasEl.parentNode;

        var oldOverlay = wrap.querySelector('.aad-chart-empty-overlay');
        if (oldOverlay) oldOverlay.remove();

        if (total === 0) {
            canvasEl.style.visibility = 'hidden';
            var div = document.createElement('div');
            div.className = 'aad-chart-empty-overlay';
            div.style.cssText = 'position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px';
            div.innerHTML = '<div style="font-size:32px">\u23f3</div><p style="color:#94a3b8;font-size:12px;margin:0">\u0647\u0646\u0648\u0632 \u062f\u0627\u062f\u0647 \u0633\u0631\u0639\u062a \u062b\u0628\u062a \u0646\u0634\u062f\u0647</p>';
            wrap.appendChild(div);
            if (AAD.charts.speed) { AAD.charts.speed.destroy(); AAD.charts.speed = null; }
            return;
        }

        canvasEl.style.visibility = '';
        if (AAD.charts.speed) AAD.charts.speed.destroy();
        var ctx = canvasEl.getContext('2d');
        AAD.charts.speed = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: ['#6366f1','#8b5cf6','#a855f7','#c084fc','#e879f9'],
                    borderWidth: 0,
                    borderRadius: 6,
                    spacing: 4,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '74%',
                plugins: {
                    legend: {
                        position: 'right',
                        rtl: true,
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            font: { family: 'Vazirmatn, sans-serif', size: 11, weight: '600' },
                            color: '#475569'
                        }
                    },
                    tooltip: {
                        rtl: true,
                        backgroundColor: 'rgba(15, 23, 42, 0.90)',
                        padding: 12,
                        cornerRadius: 12,
                        borderWidth: 1,
                        borderColor: 'rgba(255,255,255,0.12)',
                        titleFont: { family: 'Vazirmatn, sans-serif', size: 12, weight: '700' },
                        bodyFont: { family: 'Vazirmatn, sans-serif', size: 11 },
                        usePointStyle: true,
                        boxPadding: 6
                    }
                }
            }
        });
    }

    /* ===================== Highlight Color Donut ===================== */

    function renderHlChart() {
        var canvasEl = document.getElementById('aad-hl-chart');
        if (!canvasEl) return; // کنواس وجود ندارد

        var hl = AAD.data.hl_colors;
        var colorMap = {
            indigo:  { label: 'بنفش',  color: '#6366f1' },
            amber:   { label: 'طلایی', color: '#f59e0b' },
            emerald: { label: 'سبز',   color: '#10b981' },
            rose:    { label: 'قرمز',  color: '#f43f5e' },
            sky:     { label: 'آبی',   color: '#0ea5e9' },
        };
        var labels = [], values = [], colors = [];
        Object.keys(hl).forEach(function(k) {
            labels.push(colorMap[k] ? colorMap[k].label : k);
            values.push(hl[k]);
            colors.push(colorMap[k] ? colorMap[k].color : '#8b5cf6');
        });

        var total = values.reduce(function(a,b){return a+b;}, 0);
        var wrap  = canvasEl.parentNode;

        // پاک کردن overlay قبلی
        var oldOverlay = wrap.querySelector('.aad-chart-empty-overlay');
        if (oldOverlay) oldOverlay.remove();

        if (total === 0) {
            canvasEl.style.visibility = 'hidden';
            var div = document.createElement('div');
            div.className = 'aad-chart-empty-overlay';
            div.style.cssText = 'position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px';
            div.innerHTML = '<div style="font-size:32px"><span class="dashicons dashicons-art" style="font-size:32px;width:32px;height:32px;color:#94a3b8"></span></div><p style="color:#94a3b8;font-size:12px;margin:0">هنوز داده رنگ هایلایت ثبت نشده</p>';
            wrap.appendChild(div);
            if (AAD.charts.hl) { AAD.charts.hl.destroy(); AAD.charts.hl = null; }
            return;
        }

        canvasEl.style.visibility = '';
        if (AAD.charts.hl) AAD.charts.hl.destroy();
        var ctx = canvasEl.getContext('2d');
        AAD.charts.hl = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: 0,
                    borderRadius: 6,
                    spacing: 4,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '74%',
                plugins: {
                    legend: {
                        position: 'right',
                        rtl: true,
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            font: { family: 'Vazirmatn, sans-serif', size: 11, weight: '600' },
                            color: '#475569'
                        }
                    },
                    tooltip: {
                        rtl: true,
                        backgroundColor: 'rgba(15, 23, 42, 0.90)',
                        padding: 12,
                        cornerRadius: 12,
                        borderWidth: 1,
                        borderColor: 'rgba(255,255,255,0.12)',
                        titleFont: { family: 'Vazirmatn, sans-serif', size: 12, weight: '700' },
                        bodyFont: { family: 'Vazirmatn, sans-serif', size: 11 },
                        usePointStyle: true,
                        boxPadding: 6
                    }
                }
            }
        });
    }

    /* ===================== Funnel ===================== */
    function renderFunnel() {
        var kpi = AAD.data.kpi;
        var funnelEl = document.getElementById('aad-funnel-content');

        var steps = [
            {
                label: 'بازدید صفحه با پلیر',
                value: kpi.total_views,
                gradient: 'linear-gradient(90deg, #38bdf8, #2563eb)',
                glow: 'rgba(37,99,235,0.28)',
                textColor: '#2563eb',
                bgBadge: '#eff6ff',
                icon: '<span class="dashicons dashicons-visibility" style="font-size:16px;width:16px;height:16px;vertical-align:middle;color:#2563eb"></span>'
            },
            {
                label: 'کلیک روی پلیر',
                value: kpi.total_plays,
                gradient: 'linear-gradient(90deg, #c084fc, #7c3aed)',
                glow: 'rgba(124,58,237,0.28)',
                textColor: '#7c3aed',
                bgBadge: '#f5f3ff',
                icon: '<span class="dashicons dashicons-format-audio" style="font-size:16px;width:16px;height:16px;vertical-align:middle;color:#7c3aed"></span>'
            },
            {
                label: 'تا آخر گوش داد',
                value: kpi.total_completes,
                gradient: 'linear-gradient(90deg, #34d399, #059669)',
                glow: 'rgba(5,150,105,0.28)',
                textColor: '#059669',
                bgBadge: '#f0fdf4',
                icon: '<span class="dashicons dashicons-yes-alt" style="font-size:16px;width:16px;height:16px;vertical-align:middle;color:#059669"></span>'
            },
        ];

        var maxVal = Math.max(kpi.total_views, 1);
        var html = '<div class="aad-funnel-container">';

        steps.forEach(function(s, i) {
            var pct = Math.max(Math.round((s.value / maxVal) * 100), s.value > 0 ? 3 : 0);
            var convPct = (i > 0 && steps[i-1].value > 0)
                ? Math.round((s.value / steps[i-1].value) * 100) : null;

            if (i > 0 && convPct !== null) {
                html += '<div class="aad-funnel-connector">' +
                    '<span class="aad-conv-pill">' +
                    '<span class="dashicons dashicons-arrow-down-alt2"></span> ' +
                    'نرخ تبدیل به این مرحله: <b>' + numFa(convPct) + '٪</b>' +
                    '</span>' +
                    '</div>';
            }

            html += '<div class="aad-funnel-step">' +
                '<div class="aad-funnel-header">' +
                    '<span class="aad-funnel-title">' + s.icon + ' ' + s.label + '</span>' +
                    '<span class="aad-funnel-value" style="color:' + s.textColor + ';background:' + s.bgBadge + '">' + numFa(s.value) + '</span>' +
                '</div>' +
                '<div class="aad-funnel-track">' +
                    '<div class="aad-funnel-bar" style="width:' + pct + '%;background:' + s.gradient + ';box-shadow:0 3px 12px ' + s.glow + '"></div>' +
                '</div>' +
            '</div>';
        });

        html += '</div>';
        funnelEl.innerHTML = html;
    }

    /* ===================== Top Posts Table (Full List, Search & Pagination) ===================== */
    var postsFilterText = '';
    var postsCurrentPage = 1;
    var postsPerPage = 10;

    function renderTopPosts() {
        var allPosts = AAD.data.top_posts || [];
        var wrap = document.getElementById('aad-top-posts-wrap');
        if (!wrap) return;

        if (allPosts.length === 0) {
            wrap.innerHTML = '<div class="aad-empty">' +
                '<div class="aad-empty-icon"><span class="dashicons dashicons-email" style="font-size:36px;width:36px;height:36px;color:#94a3b8"></span></div>' +
                '<h3>هنوز داده‌ای ثبت نشده</h3>' +
                '<p>بعد از اینکه کاربران شروع به گوش دادن کنند، آمار مقالات اینجا نمایش داده می‌شوند.</p>' +
                '</div>';
            return;
        }

        // Filter by search text
        var filtered = allPosts.filter(function(p) {
            if (!postsFilterText) return true;
            return (p.title || '').toLowerCase().indexOf(postsFilterText.toLowerCase()) > -1;
        });

        var maxPlays = Math.max.apply(null, allPosts.map(function(p) { return p.plays; })) || 1;
        var totalPages = Math.ceil(filtered.length / postsPerPage) || 1;
        if (postsCurrentPage > totalPages) postsCurrentPage = totalPages;
        if (postsCurrentPage < 1) postsCurrentPage = 1;

        var startIdx = (postsCurrentPage - 1) * postsPerPage;
        var pagePosts = filtered.slice(startIdx, startIdx + postsPerPage);

        var html = '<div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">';
        html += '<div style="display:flex;align-items:center;gap:8px">';
        html += '<input type="text" id="aad-posts-search-input" value="' + escHtml(postsFilterText) + '" placeholder="جستجو در عناوین صفحات..." style="height:34px;font-size:12px;border-radius:6px;border:1px solid #cbd5e1;padding:0 10px;min-width:240px" />';
        html += '<span style="font-size:11.5px;color:#64748b">مجموع: ' + numFa(filtered.length) + ' صفحه</span>';
        html += '</div>';

        // Pagination buttons in header
        if (totalPages > 1) {
            html += '<div style="display:flex;gap:4px;align-items:center">';
            html += '<button type="button" class="button button-small aad-page-btn" data-page="' + (postsCurrentPage - 1) + '" ' + (postsCurrentPage === 1 ? 'disabled' : '') + '>قبلی</button>';
            html += '<span style="font-size:11px;color:#64748b;margin:0 4px">صفحه ' + numFa(postsCurrentPage) + ' از ' + numFa(totalPages) + '</span>';
            html += '<button type="button" class="button button-small aad-page-btn" data-page="' + (postsCurrentPage + 1) + '" ' + (postsCurrentPage === totalPages ? 'disabled' : '') + '>بعدی</button>';
            html += '</div>';
        }
        html += '</div>';

        html += '<table class="aad-top-table"><thead><tr>' +
            '<th style="width:45px">#</th>' +
            '<th>عنوان صفحه / نوشته</th>' +
            '<th style="white-space:nowrap">کل پخش‌ها</th>' +
            '<th style="white-space:nowrap">شنوندگان یکتا</th>' +
            '<th style="white-space:nowrap">بازدید پلیر</th>' +
            '<th style="white-space:nowrap">CTR</th>' +
            '<th style="white-space:nowrap">نرخ تکمیل</th>' +
            '<th style="min-width:90px">نسبت پخش</th>' +
            '</tr></thead><tbody>';

        if (pagePosts.length === 0) {
            html += '<tr><td colspan="8" style="text-align:center;padding:24px;color:#64748b">نتیجه‌ای با عبارت جستجو یافت نشد.</td></tr>';
        } else {
            pagePosts.forEach(function(post, idx) {
                var globalRank = startIdx + idx;
                var rankClass = globalRank === 0 ? 'gold' : (globalRank === 1 ? 'silver' : (globalRank === 2 ? 'bronze' : ''));
                var barWidth = maxPlays > 0 ? Math.round((post.plays / maxPlays) * 100) : 0;
                var ctrColor = post.ctr >= 50 ? '#059669' : (post.ctr >= 25 ? '#d97706' : '#dc2626');
                var compColor = post.completion_rate >= 70 ? '#059669' : (post.completion_rate >= 40 ? '#d97706' : '#dc2626');

                html += '<tr>' +
                    '<td><span class="aad-rank-badge ' + rankClass + '">' + numFa(globalRank + 1) + '</span></td>' +
                    '<td>' +
                        '<a href="' + escHtml(post.url) + '" target="_blank" style="color:#1e293b;font-weight:600;text-decoration:none;font-size:12.5px">' +
                        escHtml(post.title || ('نوشته #' + post.post_id)) +
                        ' <span style="color:#8b5cf6;font-size:11px">↗</span></a>' +
                    '</td>' +
                    '<td style="font-weight:700;color:#4f46e5">' + numFa(post.plays) + '</td>' +
                    '<td>' + numFa(post.unique_listeners) + '</td>' +
                    '<td style="color:#64748b">' + numFa(post.views) + '</td>' +
                    '<td style="font-weight:700;color:' + ctrColor + '">' + numFa(post.ctr) + '%</td>' +
                    '<td style="font-weight:700;color:' + compColor + '">' + numFa(post.completion_rate) + '%</td>' +
                    '<td><div class="aad-mini-bar-wrap"><div class="aad-mini-bar" style="width:' + barWidth + '%"></div></div></td>' +
                    '</tr>';
            });
        }

        html += '</tbody></table>';

        // ── Bottom Pagination Toolbar ──
        html += '<div style="margin-top:16px;padding-top:14px;border-top:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">';

        // Stats & Per-page selector
        html += '<div style="display:flex;align-items:center;gap:10px">';
        html += '<span style="font-size:12px;color:#64748b">نمایش ' + numFa(filtered.length === 0 ? 0 : startIdx + 1) + ' تا ' + numFa(Math.min(startIdx + postsPerPage, filtered.length)) + ' از مجموع ' + numFa(filtered.length) + ' صفحه</span>';
        html += '<select id="aad-posts-per-page" style="height:30px;font-size:11.5px;border-radius:6px;border:1px solid #cbd5e1;padding:0 6px;color:#334155;background:#fff">';
        [10, 25, 50, 100].forEach(function(n) {
            html += '<option value="' + n + '" ' + (postsPerPage === n ? 'selected' : '') + '>' + numFa(n) + ' مورد در صفحه</option>';
        });
        html += '<option value="9999" ' + (postsPerPage >= 9999 ? 'selected' : '') + '>نمایش همه</option>';
        html += '</select>';
        html += '</div>';

        // Numeric pagination buttons
        if (totalPages > 1) {
            var maxButtons = 5;
            var startPage = Math.max(1, postsCurrentPage - 2);
            var endPage = Math.min(totalPages, startPage + maxButtons - 1);
            if (endPage - startPage < maxButtons - 1) {
                startPage = Math.max(1, endPage - maxButtons + 1);
            }

            html += '<div style="display:flex;gap:4px;align-items:center">';
            html += '<button type="button" class="button button-small aad-page-btn" data-page="' + (postsCurrentPage - 1) + '" ' + (postsCurrentPage === 1 ? 'disabled' : '') + '>« قبلی</button>';

            if (startPage > 1) {
                html += '<button type="button" class="button button-small aad-page-btn" data-page="1">۱</button>';
                if (startPage > 2) {
                    html += '<span style="color:#94a3b8;padding:0 2px">…</span>';
                }
            }

            for (var pi = startPage; pi <= endPage; pi++) {
                var isActive = pi === postsCurrentPage;
                html += '<button type="button" class="button button-small aad-page-btn ' + (isActive ? 'button-primary' : '') + '" data-page="' + pi + '" style="' + (isActive ? 'background:#8b5cf6;border-color:#7c3aed;font-weight:700;' : '') + '">' + numFa(pi) + '</button>';
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    html += '<span style="color:#94a3b8;padding:0 2px">…</span>';
                }
                html += '<button type="button" class="button button-small aad-page-btn" data-page="' + totalPages + '">' + numFa(totalPages) + '</button>';
            }

            html += '<button type="button" class="button button-small aad-page-btn" data-page="' + (postsCurrentPage + 1) + '" ' + (postsCurrentPage === totalPages ? 'disabled' : '') + '>بعدی »</button>';
            html += '</div>';
        }
        html += '</div>';

        wrap.innerHTML = html;

        var searchInput = document.getElementById('aad-posts-search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                postsFilterText = this.value;
                postsCurrentPage = 1;
                renderTopPosts();
                var ref = document.getElementById('aad-posts-search-input');
                if (ref) {
                    ref.focus();
                    ref.selectionStart = ref.selectionEnd = ref.value.length;
                }
            });
        }

        var perPageSel = document.getElementById('aad-posts-per-page');
        if (perPageSel) {
            perPageSel.addEventListener('change', function() {
                postsPerPage = parseInt(this.value, 10) || 10;
                postsCurrentPage = 1;
                renderTopPosts();
            });
        }

        wrap.querySelectorAll('.aad-page-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var p = parseInt(this.dataset.page, 10);
                if (p >= 1 && p <= totalPages) {
                    postsCurrentPage = p;
                    renderTopPosts();
                }
            });
        });
    }

    /* ===================== Error / helpers ===================== */
    function showError() {
        document.getElementById('aad-kpi-grid').innerHTML =
            '<div style="grid-column:1/-1" class="aad-empty">' +
            '<div class="aad-empty-icon"><span class="dashicons dashicons-warning" style="font-size:36px;width:36px;height:36px;color:#f59e0b"></span></div>' +
            '<h3>خطا در بارگذاری آمار</h3>' +
            '<p>لطفاً صفحه را رفرش کنید.</p></div>';
    }

    function escHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    /* ===================== Tab activation & Auto load ===================== */
    var analyticsLoaded = false;
    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('ai-audio-tab-btn') && e.target.dataset.tab === 'tab-analytics') {
            if (!analyticsLoaded) {
                analyticsLoaded = true;
                loadData(AAD.currentDays);
            }
        }
    });

    // Auto-load on dedicated analytics page
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('aad-kpi-grid') && !analyticsLoaded) {
                analyticsLoaded = true;
                loadData(AAD.currentDays);
            }
        });
    } else {
        if (document.getElementById('aad-kpi-grid') && !analyticsLoaded) {
            analyticsLoaded = true;
            loadData(AAD.currentDays);
        }
    }

    /* ===================== Filter buttons ===================== */
    document.addEventListener('click', function(e) {
        var btn = e.target;
        if (!btn.classList.contains('aad-filter-btn')) return;
        document.querySelectorAll('.aad-filter-btn').forEach(function(b) { b.classList.remove('active'); });
        btn.classList.add('active');
        loadData(parseInt(btn.dataset.days, 10));
    });

    /* ===================== Clear data button ===================== */
    var clearBtn = document.getElementById('aad-clear-data-btn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (!confirm('آیا از پاکسازی تمامی داده‌ها و آمار پخش مطمئن هستید؟ این عمل قابل بازگشت نیست.')) {
                return;
            }
            clearBtn.disabled = true;
            clearBtn.style.opacity = '0.6';

            var fd = new FormData();
            fd.append('action', 'softgm_ai_audio_clear_analytics');
            fd.append('nonce', AAD.nonce);

            fetch(AAD.ajaxurl, { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    clearBtn.disabled = false;
                    clearBtn.style.opacity = '1';
                    if (res.success) {
                        alert('تمامی داده‌های آمار با موفقیت پاک شدند.');
                        loadData(AAD.currentDays);
                    } else {
                        alert('خطا در پاکسازی آمار: ' + (res.data ? res.data.message : ''));
                    }
                })
                .catch(function() {
                    clearBtn.disabled = false;
                    clearBtn.style.opacity = '1';
                    alert('خطا در ارتباط با سرور.');
                });
        });
    }

})();
