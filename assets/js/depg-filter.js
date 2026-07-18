(function ($) {
    'use strict';

    var activeFilters = {};

    $(document).on('click', '.depg-filter-btn', function () {
        var btn = $(this);
        if (btn.hasClass('is-active')) return;

        var bar = btn.closest('.depg-filter-bar');
        var content = bar.next('.depg-grid-content');
        var scId = content.data('depg-sc-id');
        var termId = btn.data('term-id');
        var taxonomy = bar.data('depg-tax');

        var gridId = content.attr('id');
        activeFilters[gridId] = termId;

        bar.find('.depg-filter-btn').removeClass('is-active');
        btn.addClass('is-active');

        content.addClass('depg-loading');

        $.post(DEPG_FILTER.ajaxUrl, {
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: 1,
            load_more: 0
        }, function (resp) {
            if (resp.success) {
                content.html(resp.data.html);
            }
        }).always(function () {
            content.removeClass('depg-loading');
        });
    });

    $(document).on('click', '.depg-load-more', function () {
        var btn = $(this);
        var footer = btn.closest('.depg-grid-footer');
        var content = footer.closest('.depg-grid-content');
        var scId = content.data('depg-sc-id');
        var bar = content.prev('.depg-filter-bar');
        var gridId = content.attr('id');

        var currentPage = parseInt(btn.data('page'), 10);
        var maxPage = parseInt(btn.data('max-page'), 10);
        var nextPage = currentPage + 1;

        if (nextPage > maxPage) return;

        var termId = activeFilters[gridId] || 0;
        var taxonomy = bar.length ? bar.data('depg-tax') : '';

        btn.prop('disabled', true).text('Loading...');

        $.post(DEPG_FILTER.ajaxUrl, {
            action: 'depg_filter_grid',
            nonce: DEPG_FILTER.nonce,
            sc_id: scId,
            term_id: termId,
            taxonomy: taxonomy,
            page: nextPage,
            load_more: 1
        }, function (resp) {
            if (resp.success) {
                var container = content.find('.dpg-row').length
                    ? content.find('.dpg-row')
                    : content.find('.depg-masonry-wrap').length
                        ? content.find('.depg-masonry-wrap')
                        : content.find('.depg-list-wrap');
                container.append(resp.data.items);
                btn.data('page', nextPage);
                if (nextPage >= resp.data.max_page) {
                    footer.remove();
                } else {
                    btn.text('Load More (' + resp.data.remaining + ' remaining)').prop('disabled', false);
                }
            } else {
                btn.prop('disabled', false).text('Load More');
            }
        }).fail(function () {
            btn.prop('disabled', false).text('Load More');
        });
    });

})(jQuery);
