(function ($) {
    'use strict';

    var activeFilters = {};

    /* ═══════════════════════════════════════════════════════════════
       Re-init Swiper sliders after AJAX content replacement
       ═══════════════════════════════════════════════════════════════ */
    /* Find the grid a filter bar controls: a standalone filter names its grid; a built-in bar sits right above it. */
    DEPG_FILTER.findGrid = function (bar) {
        var target = bar.attr('data-depg-sc-id');
        if (bar.hasClass('depg-standalone-filter') && target) {
            return $('.depg-grid-content[data-depg-sc-id="' + target + '"]').first();
        }
        return bar.next('.depg-grid-content');
    };

    /* Shortcode overrides and their signature travel with the grid, so every request sees the same settings. */
    DEPG_FILTER.ovData = function (content) {
        var data = {};
        var ov = content.attr('data-depg-ov');
        if (ov) {
            data.ov = ov;
            data.sig = content.attr('data-depg-sig') || '';
        }
        return data;
    };

    DEPG_FILTER.initSliders = function (container) {
        if (typeof Swiper === 'undefined') return;
        var sliders = (container || document).querySelectorAll('.depg-sc-slider:not(.swiper-initialized)');
        sliders.forEach(function (el) {
            var slides = parseInt(el.getAttribute('data-slides-per-view'), 10) || 1;
            var autoplay = el.getAttribute('data-autoplay') === 'true';
            var speed = parseInt(el.getAttribute('data-autoplay-speed'), 10) || 3000;
            var loop = el.getAttribute('data-loop') === 'true';
            var hasArrows = el.getAttribute('data-arrows') === 'true';
            var hasDots = el.getAttribute('data-dots') === 'true';
            var nextEl = el.querySelector('.swiper-button-next');
            var prevEl = el.querySelector('.swiper-button-prev');
            var pagEl = el.querySelector('.swiper-pagination');
            var config = {
                slidesPerView: slides,
                spaceBetween: 16,
                roundLengths: true,
                watchSlidesProgress: true,
                autoplay: autoplay ? { delay: speed, disableOnInteraction: false } : false,
                loop: loop,
                breakpoints: {
                    640: { slidesPerView: Math.min(slides, 2) },
                    1024: { slidesPerView: slides }
                }
            };
            if (hasArrows && nextEl && prevEl) {
                config.navigation = { nextEl: nextEl, prevEl: prevEl };
            }
            if (hasDots && pagEl) {
                config.pagination = { el: pagEl, clickable: true };
            }
            new Swiper(el, config);
        });
    };

    /* ═══════════════════════════════════════════════════════════════
       Category Filter Buttons (click)
       ═══════════════════════════════════════════════════════════════ */
    $(document).on('click', '.depg-filter-btn', function () {
        var btn = $(this);
        if (btn.hasClass('is-active')) return;

        var bar = btn.closest('.depg-filter-bar');
        var content = DEPG_FILTER.findGrid(bar);
        if (!content.length) return;
        var scId = content.data('depg-sc-id');
        var termId = btn.data('term-id');
        var taxonomy = bar.data('depg-tax');

        var gridId = content.attr('id');
        activeFilters[gridId] = termId;

        bar.find('.depg-filter-btn').removeClass('is-active');
        btn.addClass('is-active');

        content.addClass('depg-loading');

        $.post(DEPG_FILTER.ajaxUrl, $.extend({
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: 1,
            load_more: 0
        }, DEPG_FILTER.ovData(content)), function (resp) {
            if (resp.success) {
                content.html(resp.data.html);
                DEPG_FILTER.initSliders(content[0]);
                DEPG_FILTER.initInfiniteScroll();
                DEPG_FILTER.pushState(scId, termId, taxonomy);
            }
        }).always(function () {
            content.removeClass('depg-loading');
        });
    });

    /* ═══════════════════════════════════════════════════════════════
       Dropdown Filter (change)
       ═══════════════════════════════════════════════════════════════ */
    $(document).on('change', '.depg-filter-select', function () {
        var select = $(this);
        var bar = select.closest('.depg-filter-bar');
        var content = DEPG_FILTER.findGrid(bar);
        if (!content.length) return;
        var scId = content.data('depg-sc-id');
        var termId = parseInt(select.val(), 10) || 0;
        var taxonomy = bar.data('depg-tax');

        var gridId = content.attr('id');
        activeFilters[gridId] = termId;

        content.addClass('depg-loading');

        $.post(DEPG_FILTER.ajaxUrl, $.extend({
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: 1,
            load_more: 0
        }, DEPG_FILTER.ovData(content)), function (resp) {
            if (resp.success) {
                content.html(resp.data.html);
                DEPG_FILTER.initSliders(content[0]);
                DEPG_FILTER.initInfiniteScroll();
                DEPG_FILTER.pushState(scId, termId, taxonomy);
            }
        }).always(function () {
            content.removeClass('depg-loading');
        });
    });

    /* ═══════════════════════════════════════════════════════════════
       Numbered Pagination (AJAX page links)
       ═══════════════════════════════════════════════════════════════ */
    $(document).on('click', '.depg-pagination a', function (e) {
        e.preventDefault();
        var link = $(this);
        if (link.hasClass('current') || link.hasClass('depg-dots')) return;

        var pagination = link.closest('.depg-pagination');
        var content = pagination.closest('.depg-grid-content');
        var scId = content.data('depg-sc-id');
        var gridId = content.attr('id');
        var termId = activeFilters[gridId] || 0;
        var bar = content.prevAll('.depg-filter-bar').first();
        if (!bar.length) bar = $('.depg-standalone-filter[data-depg-sc-id="' + scId + '"]').first();
        var taxonomy = bar.length ? bar.data('depg-tax') : '';
        var page = parseInt(link.data('page'), 10);
        if (!page) return;

        content.addClass('depg-loading');

        $.post(DEPG_FILTER.ajaxUrl, $.extend({
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: page,
            load_more: 0
        }, DEPG_FILTER.ovData(content)), function (resp) {
            if (resp.success) {
                content.html(resp.data.html);
                DEPG_FILTER.initSliders(content[0]);
                DEPG_FILTER.initInfiniteScroll();
                DEPG_FILTER.scrollToTop(content);
            }
        }).always(function () {
            content.removeClass('depg-loading');
        });
    });

    /* ═══════════════════════════════════════════════════════════════
       Load More Button
       ═══════════════════════════════════════════════════════════════ */
    $(document).on('click', '.depg-load-more', function () {
        var btn = $(this);
        var footer = btn.closest('.depg-grid-footer');
        var content = footer.closest('.depg-grid-content');

        DEPG_FILTER.loadMorePosts(content, 'button', btn);
    });

    /* ═══════════════════════════════════════════════════════════════
       Infinite Scroll (Intersection Observer)
       ═══════════════════════════════════════════════════════════════ */
    var infiniteScrollObservers = {};

    DEPG_FILTER.initInfiniteScroll = function () {
        $('.depg-infinite-scroll-trigger').each(function () {
            var $trigger = $(this);
            var $content = $trigger.closest('.depg-grid-content');
            var gridId = $content.attr('id');
            var threshold = parseInt($trigger.data('threshold'), 10) || 200;

            if (infiniteScrollObservers[gridId]) {
                infiniteScrollObservers[gridId].disconnect();
            }

            if (!('IntersectionObserver' in window)) {
                $trigger.hide();
                return;
            }

            var observer = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    DEPG_FILTER.loadMorePosts($content, 'infinite');
                }
            }, {
                rootMargin: '0px 0px ' + threshold + 'px 0px'
            });

            observer.observe(this);
            infiniteScrollObservers[gridId] = observer;
        });
    };

    /* ═══════════════════════════════════════════════════════════════
       Shared Load More Logic
       ═══════════════════════════════════════════════════════════════ */
    DEPG_FILTER.loadMorePosts = function ($content, mode, $btn) {
        var scId = $content.data('depg-sc-id');
        var bar = $content.prev('.depg-filter-bar');
        var gridId = $content.attr('id');

        var $trigger = $content.find('.depg-infinite-scroll-trigger');
        var $spinner = $content.find('.depg-infinite-scroll-spinner');
        var $endMessage = $content.find('.depg-infinite-scroll-end');

        var currentPage, maxPage;

        if (mode === 'infinite') {
            currentPage = parseInt($trigger.data('page'), 10);
            maxPage = parseInt($trigger.data('max-page'), 10);
        } else {
            currentPage = parseInt($btn.data('page'), 10);
            maxPage = parseInt($btn.data('max-page'), 10);
        }

        var nextPage = currentPage + 1;
        if (nextPage > maxPage) return;

        var termId = activeFilters[gridId] || 0;
        var taxonomy = bar.length ? bar.data('depg-tax') : '';

        if (mode === 'infinite') {
            $spinner.show();
            $trigger.hide();
        } else {
            $btn.prop('disabled', true).text('Loading...');
        }

        $content.addClass('depg-loading');

        $.post(DEPG_FILTER.ajaxUrl, $.extend({
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: nextPage,
            load_more: 1
        }, DEPG_FILTER.ovData($content)), function (resp) {
            if (resp.success) {
                var container = $content.find('.dpg-row').length
                    ? $content.find('.dpg-row')
                    : $content.find('.depg-masonry-wrap').length
                        ? $content.find('.depg-masonry-wrap')
                        : $content.find('.depg-list-wrap');

                container.append(resp.data.items);

                if (mode === 'infinite') {
                    $trigger.data('page', nextPage).attr('data-page', nextPage);
                    $spinner.hide();

                    if (nextPage >= resp.data.max_page) {
                        $trigger.hide();
                        $endMessage.fadeIn(200);
                        if (infiniteScrollObservers[gridId]) {
                            infiniteScrollObservers[gridId].disconnect();
                        }
                    } else {
                        $trigger.show();
                    }
                } else {
                    $btn.data('page', nextPage);
                    if (nextPage >= resp.data.max_page) {
                        $content.find('.depg-grid-footer').remove();
                    } else {
                        $btn.text('Load More (' + resp.data.remaining + ' remaining)').prop('disabled', false);
                    }
                }
            } else {
                if (mode === 'infinite') {
                    $spinner.hide();
                    $trigger.show();
                } else {
                    $btn.prop('disabled', false).text('Load More');
                }
            }
        }).fail(function () {
            if (mode === 'infinite') {
                $spinner.hide();
                $trigger.show();
            } else {
                $btn.prop('disabled', false).text('Load More');
            }
        }).always(function () {
            $content.removeClass('depg-loading');
        });
    };

    /* ═══════════════════════════════════════════════════════════════
       Deep-linking: push browser URL state
       ═══════════════════════════════════════════════════════════════ */
    DEPG_FILTER.pushState = function (scId, termId, taxonomy) {
        if (!window.history || !window.history.pushState) return;

        var url = new URL(window.location.href);
        var key = 'depg_' + scId;

        if (termId > 0) {
            url.searchParams.set(key, termId);
        } else {
            url.searchParams.delete(key);
        }

        window.history.pushState({}, '', url.toString());
    };

    /* ═══════════════════════════════════════════════════════════════
       Deep-linking: read URL on page load
       ═══════════════════════════════════════════════════════════════ */
    DEPG_FILTER.readUrlState = function () {
        var url = new URL(window.location.href);

        $('.depg-grid-content').each(function () {
            var $content = $(this);
            var scId = $content.data('depg-sc-id');
            if (!scId) return;

            var key = 'depg_' + scId;
            var termId = parseInt(url.searchParams.get(key), 10);
            if (!termId) return;

            var $bar = $content.prev('.depg-filter-bar');
            var taxonomy = $bar.data('depg-tax');
            if (!$bar.length || !taxonomy) return;

            var $btn = $bar.find('.depg-filter-btn[data-term-id="' + termId + '"]');
            if ($btn.length && !$btn.hasClass('is-active')) {
                $btn.trigger('click');
            }
        });
    };

    /* ═══════════════════════════════════════════════════════════════
       Scroll to top of grid after page change
       ═══════════════════════════════════════════════════════════════ */
    DEPG_FILTER.scrollToTop = function ($el) {
        if ($el.length) {
            $('html, body').animate({
                scrollTop: $el.offset().top - 50
            }, 300);
        }
    };

    /* ═══════════════════════════════════════════════════════════════
       Browser back/forward: restore filter state
       ═══════════════════════════════════════════════════════════════ */
    $(window).on('popstate', function () {
        DEPG_FILTER.readUrlState();
    });

    /* ═══════════════════════════════════════════════════════════════
       Initialize
       ═══════════════════════════════════════════════════════════════ */
    $(document).ready(function () {
        DEPG_FILTER.initSliders();
        DEPG_FILTER.initInfiniteScroll();
        DEPG_FILTER.readUrlState();
    });

    window.addEventListener('load', function () {
        DEPG_FILTER.initSliders();
    });

})(jQuery);
