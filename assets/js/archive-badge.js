/**
 * SoftGM AI Audio - Archive & Single Badge Universal Scanner
 * Ensures the audio badge is reliably injected into article cards,
 * sidebars, and single article pages with full builder compatibility.
 */
(function () {
    'use strict';

    function initArchiveBadges() {
        var data = window.softgmAiAudioBadgeData;
        if (!data || !data.enabled || !data.posts || !data.posts.length) {
            return;
        }

        // ── 1. Single Post Dedicated Badge (کمی بالاتر از تیتر و بزرگ‌تر) ──
        if (data.isSingular && data.showInSingle && data.currentPostId) {
            var singleItem = null;
            for (var i = 0; i < data.posts.length; i++) {
                if (data.posts[i].id === data.currentPostId) {
                    singleItem = data.posts[i];
                    break;
                }
            }

            if (singleItem && !document.querySelector('.ai-audio-single-badge-wrapper')) {
                var mainTitle = document.querySelector(
                    'h1.elementor-heading-title, .elementor-widget-theme-post-title h1, h1.entry-title, .entry-header h1, article h1, main h1, h1'
                );

                // Ensure the title isn't inside a sidebar widget
                if (mainTitle && !mainTitle.closest('aside, .sidebar, #sidebar, .widget, [class*="sidebar"]')) {
                    var wrap = document.createElement('div');
                    wrap.className = 'ai-audio-single-badge-wrapper';
                    wrap.innerHTML = singleItem.singleHtml || singleItem.html;

                    var badgeEl = wrap.querySelector('.ai-audio-archive-badge');
                    if (badgeEl) {
                        badgeEl.classList.remove(
                            'ai-audio-badge-top-right',
                            'ai-audio-badge-top-left',
                            'ai-audio-badge-bottom-right',
                            'ai-audio-badge-bottom-left'
                        );
                        badgeEl.classList.add('ai-audio-badge-single');
                    }

                    // Click on badge triggers audio playback or opens player
                    wrap.addEventListener('click', function () {
                        var fab = document.getElementById('ai-audio-fab-btn');
                        if (fab) {
                            fab.click();
                        }
                    });

                    // Check if parent or container is a horizontal flex/grid row
                    var parent = mainTitle.parentElement;
                    var parentStyle = parent ? window.getComputedStyle(parent) : null;
                    var isFlexRow = parentStyle && (
                        (parentStyle.display.indexOf('flex') !== -1 && parentStyle.flexDirection !== 'column') ||
                        parentStyle.display.indexOf('grid') !== -1
                    );

                    if (isFlexRow) {
                        // Place wrap BEFORE the whole title container/widget so it sits on its own line above
                        var blockContainer = mainTitle.closest('.elementor-widget-theme-post-title, .elementor-widget-heading, .elementor-widget, .entry-header, header, .post-header-wrap') || parent;
                        blockContainer.insertAdjacentElement('beforebegin', wrap);
                    } else {
                        mainTitle.insertAdjacentElement('beforebegin', wrap);
                    }
                }
            }
        }

        // ── 2. Cards Scanner (آرشیوها، سایدبارها، لیست‌های کناری) ──
        data.posts.forEach(function (item) {
            var postId = item.id;
            var badgeHtml = item.html;
            if (!postId || !badgeHtml) return;

            var selectors = [
                'article.post-' + postId,
                '.post-' + postId,
                '[data-id="' + postId + '"]',
                '.elementor-post.post-' + postId,
                'li.product.post-' + postId,
                '.wp-block-latest-posts__list-item'
            ];

            var cards = document.querySelectorAll(selectors.join(', '));
            if (!cards || !cards.length) return;

            cards.forEach(function (card) {
                // Identify context: Sidebar vs Main Single vs Archive Loop
                var isSidebar = !!card.closest(
                    'aside, .sidebar, #sidebar, [class*="sidebar"]:not(.elementor-section):not(.elementor-container):not(.elementor-row):not(.elementor-column), .widget-area, #secondary, .widget_recent_entries, .elementor-widget-sidebar, .elementor-posts--layout-side, .elementor-widget-posts, ul.recent-posts, .wp-block-latest-posts'
                ) || (card.offsetWidth > 0 && card.offsetWidth < 320);

                var isMainSingle = data.isSingular && (
                    postId === data.currentPostId &&
                    !isSidebar &&
                    (card.matches('article, .post-' + data.currentPostId + ', [data-elementor-type="single-post"]') ||
                     card.querySelector('.ai-audio-single-badge-wrapper'))
                );

                // If this is the main single post, single badge above H1 is already placed
                if (isMainSingle) {
                    return;
                }

                var existingBadge = card.querySelector('.ai-audio-archive-badge');

                // Check sidebar setting
                if (isSidebar && !data.showInSidebar) {
                    if (existingBadge) {
                        existingBadge.remove();
                    }
                    return;
                }

                // Check archive setting
                if (!isSidebar && !data.showInArchives) {
                    if (existingBadge) {
                        existingBadge.remove();
                    }
                    return;
                }

                // If badge already exists inside card (e.g. from PHP post_thumbnail_html filter)
                if (existingBadge) {
                    if (isSidebar || (card.offsetWidth > 0 && card.offsetWidth < 320)) {
                        existingBadge.classList.add('ai-audio-badge-sidebar', 'ai-audio-badge-mini');
                    }
                    return;
                }

                // Look for standard thumbnail wrappers
                var thumb = card.querySelector(
                    '.elementor-post__thumbnail, .post-thumbnail, .entry-thumbnail, .wp-post-image, .attachment-post-thumbnail, .woocommerce-loop-product__link, a > img'
                );

                if (thumb) {
                    var container = thumb;
                    if (thumb.tagName === 'IMG') {
                        container = thumb.parentElement;
                    }

                    if (container) {
                        var style = window.getComputedStyle(container);
                        if (style.position === 'static') {
                            container.style.position = 'relative';
                        }
                        if (style.display === 'inline') {
                            container.style.display = 'inline-block';
                        }
                        container.style.overflow = 'hidden';

                        var htmlToInject = badgeHtml;
                        var isMini = isSidebar || (container.offsetWidth > 0 && container.offsetWidth < 140);
                        if (isMini) {
                            htmlToInject = badgeHtml.replace('class="ai-audio-archive-badge', 'class="ai-audio-archive-badge ai-audio-badge-sidebar ai-audio-badge-mini');
                        }

                        container.insertAdjacentHTML('beforeend', htmlToInject);
                        return;
                    }
                }

                // Fallback: title if enabled
                if (data.showOnTitle && !isSidebar) {
                    var titleEl = card.querySelector(
                        '.elementor-post__title, .entry-title, h2, h3, .woocommerce-loop-product__title'
                    );
                    if (titleEl && !titleEl.querySelector('.ai-audio-archive-badge')) {
                        titleEl.insertAdjacentHTML('afterbegin', badgeHtml);
                    }
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initArchiveBadges);
    } else {
        initArchiveBadges();
    }

    window.addEventListener('load', initArchiveBadges);

    // Support Elementor dynamic popups and AJAX pagination
    if (typeof jQuery !== 'undefined') {
        jQuery(document).on('elementor/popup/show', initArchiveBadges);
        jQuery(document).ajaxComplete(function () {
            setTimeout(initArchiveBadges, 120);
        });
    }
})();
