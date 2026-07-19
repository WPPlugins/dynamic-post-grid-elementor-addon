(function ($) {
    'use strict';

    /* ═══════════════════════════════════════════════════════════════
       DEPG Admin - Modern Tabbed Interface
       ═══════════════════════════════════════════════════════════════ */

    var DEPG_Admin = {

        blockLabels: {
            'thumbnail':   'Featured Image',
            'title':       'Title',
            'meta':        'Meta',
            'excerpt':     'Excerpt',
            'readmore':    'Read More',
            'terms':       'Terms',
            'divider':     'Divider',
            'spacer':      'Spacer',
            'custom_html': 'Custom HTML',
            'button':      'Button',
            'price':       'Price',
            'rating':      'Rating',
            'custom_field':'Custom Field'
        },

        blockIcons: {
            'thumbnail':   'format-image',
            'title':       'editor-textcolor',
            'meta':        'admin-users',
            'excerpt':     'editor-alignleft',
            'readmore':    'admin-links',
            'terms':       'category',
            'divider':     'minus',
            'spacer':      'image-flip-vertical',
            'custom_html': 'editor-code',
            'button':      'button',
            'price':       'money-alt',
            'rating':      'star-filled',
            'custom_field':'admin-settings'
        },

        blockSettingsHtml: {
            'thumbnail': '<div class="depg-field"><label>Image Size</label><select name="_block_size"><option value="thumbnail">Thumbnail</option><option value="medium" selected>Medium</option><option value="large">Large</option><option value="full">Full</option></select></div><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_disable_link" value="1" /> Disable link to post</label></div><div class="depg-field"><label>Hover Effect</label><select name="_block_hover_effect"><option value="">None</option><option value="zoom">Zoom In</option><option value="zoom-out">Zoom Out</option><option value="grayscale">Grayscale to Color</option><option value="blur">Blur</option><option value="brightness">Brightness</option><option value="overlay-fade">Overlay Fade</option><option value="overlay-slide-up">Overlay Slide Up</option><option value="overlay-slide-left">Overlay Slide Left</option><option value="overlay-scale">Overlay Scale</option><option value="border-draw">Border Draw</option></select></div>',
            'title': '<div class="depg-field"><label>HTML Tag</label><select name="_block_tag"><option value="h1">h1</option><option value="h2">h2</option><option value="h3" selected>h3</option><option value="h4">h4</option><option value="h5">h5</option><option value="h6">h6</option><option value="div">div</option><option value="span">span</option><option value="p">p</option></select></div><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_disable_link" value="1" /> Disable link to post</label></div>',
            'meta': '<fieldset><legend>Meta Items</legend><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="author" /> Author</label></div><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="date" checked /> Date</label></div><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="comments" /> Comments</label></div></fieldset><div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_hide_icons" value="1" /> Hide icons</label></div>',
            'excerpt': '<div class="depg-field"><label>Word Limit</label><input type="number" name="_block_length" value="25" min="5" /></div>',
            'readmore': '<div class="depg-field"><label>Button Text</label><input type="text" name="_block_text" value="Read More" /></div>',
            'terms': '<div class="depg-field"><label>Taxonomy</label><input type="text" name="_block_taxonomy" value="" placeholder="Leave empty to auto-detect" /></div><div class="depg-field-row"><div class="depg-field"><label>Limit</label><input type="number" name="_block_limit" value="0" min="0" /><span class="depg-field-desc">0 = all</span></div><div class="depg-field"><label>Separator</label><input type="text" name="_block_separator" value=", " /></div></div>',
            'spacer': '<div class="depg-field"><label>Height (px)</label><input type="number" name="_block_height" value="20" min="1" /></div>',
            'custom_html': '<div class="depg-field"><label>HTML Content</label><textarea name="_block_content" rows="4"></textarea></div>',
            'divider': '<p style="color:var(--depg-text-light);margin:0;font-size:12px;">No settings for this block.</p>',
            'button': '<div class="depg-field"><label>Button Text</label><input type="text" name="_block_text" value="Click Here" /></div><div class="depg-field"><label>Custom URL <span style="font-weight:400;color:var(--depg-text-muted);">(leave empty to link to post)</span></label><input type="url" name="_block_url" value="" placeholder="https://" /></div><div class="depg-field"><label>Open in</label><select name="_block_target"><option value="_self" selected>Same tab</option><option value="_blank">New tab</option></select></div>',
            'price': '<div class="depg-field-row"><div class="depg-field"><label>Text before price</label><input type="text" name="_block_prefix" value="" placeholder="e.g. From:" /></div><div class="depg-field"><label>Text after price</label><input type="text" name="_block_suffix" value="" placeholder="e.g. incl. VAT" /></div></div>',
            'rating': '<div class="depg-field"><label class="depg-toggle"><input type="checkbox" name="_block_show_count" value="1" /> Show review count</label></div>',
            'custom_field': '<div class="depg-field-row"><div class="depg-field"><label>Meta Key</label><input type="text" name="_block_key" value="" placeholder="e.g. _price" /></div><div class="depg-field"><label>Display Label <span style="font-weight:400;color:var(--depg-text-muted);">(optional)</span></label><input type="text" name="_block_label" value="" placeholder="e.g. Price:" /></div></div>'
        }
    };

    /* ── Tab Switching ── */
    DEPG_Admin.initTabs = function () {
        var $nav = $('.depg-tabs-nav');
        var $panels = $('.depg-tabs-panels');

        $nav.on('click', '.depg-tab', function (e) {
            e.preventDefault();
            var tab = $(this).data('tab');

            $nav.find('.depg-tab').removeClass('active');
            $(this).addClass('active');

            $panels.find('.depg-tab-panel').removeClass('active');
            $panels.find('[data-panel="' + tab + '"]').addClass('active');

            try {
                localStorage.setItem('depg_active_tab', tab);
            } catch (ex) {}
        });

        var savedTab = null;
        try {
            savedTab = localStorage.getItem('depg_active_tab');
        } catch (ex) {}

        if (savedTab && $nav.find('[data-tab="' + savedTab + '"]').length) {
            $nav.find('[data-tab="' + savedTab + '"]').trigger('click');
        }
    };

    /* ── Layout Mode Selector ── */
    DEPG_Admin.initLayoutMode = function () {
        $(document).on('click', '.depg-layout-option', function () {
            var $this = $(this);
            $this.closest('.depg-layout-options').find('.depg-layout-option').removeClass('active');
            $this.addClass('active');
            $this.find('input[type="radio"]').prop('checked', true).trigger('change');
            DEPG_Admin.toggleLayoutOptions($this.find('input[type="radio"]').val());
        });

        var currentMode = $('.depg-layout-options input[type="radio"]:checked').val();
        DEPG_Admin.toggleLayoutOptions(currentMode || 'grid');
    };

    DEPG_Admin.toggleLayoutOptions = function (mode) {
        if (mode === 'slider') {
            $('#depg-slider-options').show();
            $('#depg-columns-row').hide();
        } else {
            $('#depg-slider-options').hide();
            $('#depg-columns-row').show();
        }
    };

    /* ── Pagination Mode Selector ── */
    DEPG_Admin.initPaginationMode = function () {
        $(document).on('change', 'input[name="depg_sc[pagination_mode]"]', function () {
            var mode = $(this).val();
            if (mode === 'infinite') {
                $('#depg-infinite-option').show();
            } else {
                $('#depg-infinite-option').hide();
            }
        });
    };

    /* ── Column Picker ── */
    DEPG_Admin.initColumnPicker = function () {
        $(document).on('click', '.depg-column-btn', function () {
            var $this = $(this);
            $this.closest('.depg-column-picker').find('.depg-column-btn').removeClass('active');
            $this.addClass('active');
            $this.find('input[type="radio"]').prop('checked', true).trigger('change');
        });
    };

    /* ── Block Palette & Canvas ── */
    DEPG_Admin.initBuilder = function () {
        var list = $('#depg-block-list');
        if (!list.length) return;

        list.sortable({
            handle: '.depg-block-drag',
            placeholder: 'depg-block depg-block-placeholder',
            axis: 'y',
            tolerance: 'pointer',
            update: DEPG_Admin.updateBlocks
        });

        $('.depg-palette-block').on('mousedown', function (e) {
            e.preventDefault();
            DEPG_Admin.addBlock($(this).data('type'));
        });

        $(document).on('click', '.depg-block-settings-btn', function () {
            var $settings = $(this).closest('.depg-block').find('.depg-block-settings');
            $settings.toggleClass('open');
        });

        $(document).on('click', '.depg-block-remove', function () {
            $(this).closest('.depg-block').fadeOut(150, function () {
                $(this).remove();
                DEPG_Admin.updateBlocks();
                DEPG_Admin.updateBlockCount();
            });
        });

        $(document).on('change', '.depg-block-settings input, .depg-block-settings select, .depg-block-settings textarea', DEPG_Admin.updateBlocks);

        DEPG_Admin.updateBlocks();
    };

    DEPG_Admin.addBlock = function (type) {
        var list = $('#depg-block-list');
        list.find('.depg-block-empty').remove();

        var html = '<div class="depg-block" data-type="' + type + '">';
        html += '<div class="depg-block-header">';
        html += '<span class="depg-block-drag dashicons dashicons-menu"></span>';
        html += '<span class="depg-block-icon dashicons dashicons-' + DEPG_Admin.blockIcons[type] + '"></span>';
        html += '<span class="depg-block-label">' + DEPG_Admin.blockLabels[type] + '</span>';
        html += '<span class="depg-block-actions">';
        html += '<button type="button" class="depg-block-settings-btn dashicons dashicons-admin-generic" title="Settings"></button>';
        html += '<button type="button" class="depg-block-remove dashicons dashicons-no-alt" title="Remove"></button>';
        html += '</span></div>';
        html += '<div class="depg-block-settings">';
        html += DEPG_Admin.blockSettingsHtml[type] || '';
        html += '</div></div>';

        list.append(html);
        DEPG_Admin.updateBlocks();
        DEPG_Admin.updateBlockCount();
    };

    DEPG_Admin.loadPreset = function (name) {
        var presets = window.DEPG_PRESETS ? DEPG_PRESETS.builtin : {};
        var preset = presets[name];
        if (!preset) return;
        DEPG_Admin.rebuildFromJSON(preset.blocks);
    };

    DEPG_Admin.rebuildFromJSON = function (blocks) {
        var list = $('#depg-block-list');
        list.empty();
        list.find('.depg-block-empty').remove();

        if (!blocks || blocks.length === 0) {
            list.append('<div class="depg-block-empty"><span class="dashicons dashicons-layout"></span>Drag blocks here to build your layout.</div>');
            $('#depg_blocks_json').val('[]');
            DEPG_Admin.updateBlockCount();
            return;
        }

        blocks.forEach(function (block) {
            DEPG_Admin.addBlock(block.type);
            var $last = list.find('.depg-block').last();
            DEPG_Admin.applySettings($last, block.settings || {});
        });

        DEPG_Admin.updateBlocks();
    };

    DEPG_Admin.applySettings = function ($block, settings) {
        var reverseMap = {
            'thumbnail':   { 'size': '_block_size', 'disable_link': '_block_disable_link', 'hover_effect': '_block_hover_effect' },
            'title':       { 'tag': '_block_tag', 'disable_link': '_block_disable_link' },
            'meta':        { 'hide_icons': '_block_hide_icons' },
            'excerpt':     { 'length': '_block_length' },
            'readmore':    { 'text': '_block_text' },
            'terms':       { 'taxonomy': '_block_taxonomy', 'limit': '_block_limit', 'separator': '_block_separator' },
            'spacer':      { 'height': '_block_height' },
            'custom_html': { 'content': '_block_content' },
            'divider':     {},
            'button':      { 'text': '_block_text', 'url': '_block_url', 'target': '_block_target' },
            'price':       { 'prefix': '_block_prefix', 'suffix': '_block_suffix' },
            'rating':      { 'show_count': '_block_show_count' },
            'custom_field':{ 'key': '_block_key', 'label': '_block_label' }
        };

        var type = $block.data('type');
        var fieldMap = reverseMap[type] || {};

        for (var cleanKey in settings) {
            var value = settings[cleanKey];

            if (type === 'meta' && cleanKey === 'items') {
                if (Array.isArray(value)) {
                    value.forEach(function (item) {
                        $block.find('input[name="_block_meta_items[]"][value="' + item + '"]').prop('checked', true);
                    });
                }
                continue;
            }

            var fieldName = fieldMap[cleanKey];
            if (!fieldName) continue;

            var $field = $block.find('[name="' + fieldName + '"]');
            if ($field.length === 0) continue;

            if ($field.is(':checkbox')) {
                $field.prop('checked', !!value);
            } else {
                $field.val(value);
            }
        }
    };

    DEPG_Admin.updateBlocks = function () {
        var list = $('#depg-block-list');
        var blocks = [];

        list.find('.depg-block').each(function () {
            var block = $(this);
            var type = block.data('type');
            var raw = {};

            block.find('.depg-block-settings input, .depg-block-settings select, .depg-block-settings textarea').each(function () {
                var name = $(this).attr('name');
                if (!name) return;

                if ($(this).is(':checkbox')) {
                    if (!$(this).is(':checked')) return;
                    if (name.indexOf('[]') !== -1) {
                        var key = name.replace('[]', '');
                        if (!raw[key]) raw[key] = [];
                        raw[key].push($(this).val());
                    } else {
                        raw[name] = true;
                    }
                } else if ($(this).is('select[multiple]')) {
                    raw[name] = $(this).val() || [];
                } else {
                    raw[name] = $(this).val();
                }
            });

            blocks.push({ type: type, settings: DEPG_Admin.mapSettings(type, raw) });
        });

        $('#depg_blocks_json').val(JSON.stringify(blocks));
        DEPG_Admin.updateBlockCount();
    };

    DEPG_Admin.updateBlockCount = function () {
        var count = $('#depg-block-list').find('.depg-block').length;
        $('.depg-block-count').text(count);
    };

    DEPG_Admin.mapSettings = function (type, raw) {
        var map = {
            'thumbnail':   { '_block_size': 'size', '_block_disable_link': 'disable_link', '_block_hover_effect': 'hover_effect' },
            'title':       { '_block_tag': 'tag', '_block_disable_link': 'disable_link' },
            'meta':        { '_block_hide_icons': 'hide_icons' },
            'excerpt':     { '_block_length': 'length' },
            'readmore':    { '_block_text': 'text' },
            'terms':       { '_block_taxonomy': 'taxonomy', '_block_limit': 'limit', '_block_separator': 'separator' },
            'spacer':      { '_block_height': 'height' },
            'custom_html': { '_block_content': 'content' },
            'divider':     {},
            'button':      { '_block_text': 'text', '_block_url': 'url', '_block_target': 'target' },
            'price':       { '_block_prefix': 'prefix', '_block_suffix': 'suffix' },
            'rating':      { '_block_show_count': 'show_count' },
            'custom_field':{ '_block_key': 'key', '_block_label': 'label' }
        };

        var fieldMap = map[type] || {};
        var clean = {};

        if (type === 'meta' && raw['_block_meta_items']) {
            clean.items = raw['_block_meta_items'];
        }

        for (var rawKey in raw) {
            if (rawKey in fieldMap) {
                clean[fieldMap[rawKey]] = raw[rawKey];
            }
        }

        return clean;
    };

    /* ── Presets ── */
    DEPG_Admin.initPresets = function () {
        $('#depg-load-preset').on('click', function () {
            var val = $('#depg-preset-select').val();
            if (!val) return;

            if (val.indexOf('user_') === 0) {
                var userKey = val.replace('user_', '');
                if (window.DEPG_PRESETS && DEPG_PRESETS.user && DEPG_PRESETS.user[userKey]) {
                    DEPG_Admin.rebuildFromJSON(DEPG_PRESETS.user[userKey].blocks);
                }
            } else {
                DEPG_Admin.loadPreset(val);
            }
        });

        $(document).on('click', '.depg-preset-card', function (e) {
            if ($(e.target).hasClass('depg-preset-card-delete')) return;
            var val = $(this).data('preset');
            if (!val) return;

            $('.depg-preset-card').removeClass('active');
            $(this).addClass('active');

            if (String(val).indexOf('user_') === 0) {
                var userKey = String(val).replace('user_', '');
                if (window.DEPG_PRESETS && DEPG_PRESETS.user && DEPG_PRESETS.user[userKey]) {
                    DEPG_Admin.rebuildFromJSON(DEPG_PRESETS.user[userKey].blocks);
                }
            } else {
                DEPG_Admin.loadPreset(val);
            }
        });

        $(document).on('click', '.depg-preset-card-delete', function (e) {
            e.stopPropagation();
            var key = $(this).data('key');
            if (!key || !confirm('Delete this preset?')) return;

            $.post(DEPG_PRESETS.ajaxUrl, {
                action: 'depg_delete_preset',
                nonce: DEPG_PRESETS.nonce,
                key: key
            }, function (resp) {
                if (resp.success) {
                    DEPG_Admin.refreshPresetCards(resp.data.presets);
                }
            });
        });

        $('#depg-save-preset-btn').on('click', function () {
            $('#depg-save-preset-form').toggleClass('visible');
            $('#depg-preset-name').val('').focus();
        });

        $('#depg-save-preset-cancel').on('click', function () {
            $('#depg-save-preset-form').removeClass('visible');
        });

        $('#depg-save-preset-confirm').on('click', function () {
            DEPG_Admin.saveUserPreset();
        });

        $('#depg-preset-name').on('keydown', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                DEPG_Admin.saveUserPreset();
            }
        });

        $('#depg-reset-default').on('click', function () {
            DEPG_Admin.rebuildFromJSON(DEPG_PRESETS.defaultBlocks);
            $('.depg-preset-card').removeClass('active');
        });
    };

    DEPG_Admin.saveUserPreset = function () {
        var label = $('#depg-preset-name').val().trim();
        if (!label) return;

        var blocksJson = $('#depg_blocks_json').val();

        $.post(DEPG_PRESETS.ajaxUrl, {
            action: 'depg_save_preset',
            nonce: DEPG_PRESETS.nonce,
            label: label,
            blocks: blocksJson
        }, function (resp) {
            if (resp.success) {
                DEPG_Admin.refreshPresetCards(resp.data.presets);
                $('#depg-preset-name').val('');
                $('#depg-save-preset-form').removeClass('visible');
            }
        });
    };

    DEPG_Admin.refreshPresetCards = function (userPresets) {
        DEPG_PRESETS.user = userPresets;
        var $container = $('#depg-user-presets-grid');
        $container.empty();

        var hasUser = false;
        for (var uk in userPresets) {
            hasUser = true;
            var card = '<div class="depg-preset-card" data-preset="user_' + uk + '">';
            card += '<button type="button" class="depg-preset-card-delete dashicons dashicons-no-alt" data-key="' + uk + '" title="Delete"></button>';
            card += '<div class="depg-preset-card-icon dashicons dashicons-layout"></div>';
            card += '<div class="depg-preset-card-name">' + userPresets[uk].label + '</div>';
            card += '</div>';
            $container.append(card);
        }

        if (!hasUser) {
            $container.html('<p style="color:var(--depg-text-light);font-size:13px;grid-column:1/-1;">No saved presets yet.</p>');
        }

        var $select = $('#depg-preset-select');
        var currentVal = $select.val();
        var builtin = DEPG_PRESETS.builtin;

        var html = '<option value="">-- Select a preset --</option>';
        html += '<optgroup label="Built-in">';
        for (var key in builtin) {
            html += '<option value="' + key + '">' + builtin[key].label + '</option>';
        }
        html += '</optgroup>';

        if (hasUser) {
            html += '<optgroup label="My Presets">';
            for (var uk2 in userPresets) {
                html += '<option value="user_' + uk2 + '">' + userPresets[uk2].label + '</option>';
            }
            html += '</optgroup>';
        }

        $select.html(html);
        if (currentVal) $select.val(currentVal);
    };

    /* ── Meta Query ── */
    DEPG_Admin.initMetaQuery = function () {
        $(document).on('click', '#depg-add-meta-clause', function () {
            var $container = $('#depg-meta-query-repeater');
            var index = $container.find('.depg-meta-clause').length;

            var html = '<div class="depg-meta-clause">';
            html += '<div class="depg-field"><label>Meta Key</label><input type="text" name="depg_sc[meta_query_list][' + index + '][meta_key]" value="" placeholder="e.g. _price" /></div>';
            html += '<div class="depg-field"><label>Compare</label><select name="depg_sc[meta_query_list][' + index + '][meta_compare]">';
            html += '<option value="=">=</option><option value="!=">!=</option><option value=">">&gt;</option><option value=">=">&gt;=</option><option value="<">&lt;</option><option value="<=">&lt;=</option>';
            html += '<option value="LIKE">LIKE</option><option value="NOT LIKE">NOT LIKE</option><option value="IN">IN</option><option value="NOT IN">NOT IN</option>';
            html += '<option value="EXISTS">EXISTS</option><option value="NOT EXISTS">NOT EXISTS</option>';
            html += '</select></div>';
            html += '<div class="depg-field"><label>Value</label><input type="text" name="depg_sc[meta_query_list][' + index + '][meta_value]" value="" placeholder="Value" /></div>';
            html += '<div class="depg-field"><label>Type</label><select name="depg_sc[meta_query_list][' + index + '][meta_type]">';
            html += '<option value="CHAR">CHAR</option><option value="NUMERIC">NUMERIC</option><option value="DECIMAL">DECIMAL</option>';
            html += '<option value="DATE">DATE</option><option value="DATETIME">DATETIME</option><option value="TIME">TIME</option>';
            html += '<option value="SIGNED">SIGNED</option><option value="UNSIGNED">UNSIGNED</option>';
            html += '</select></div>';
            html += '<button type="button" class="depg-meta-remove dashicons dashicons-no-alt" title="Remove"></button>';
            html += '</div>';

            $container.append(html);
        });

        $(document).on('click', '.depg-meta-remove', function () {
            $(this).closest('.depg-meta-clause').fadeOut(150, function () {
                $(this).remove();
            });
        });
    };

    /* ── Taxonomy Query ── */
    DEPG_Admin.initTaxQuery = function () {
        $(document).on('click', '.depg-add-tax-clause', function () {
            var $container = $('#depg-tax-query-repeater');
            var index = $container.find('.depg-meta-clause').length;

            var taxOptions = '';
            if (typeof window.DEPG_Taxonomies !== 'undefined') {
                for (var k in window.DEPG_Taxonomies) {
                    taxOptions += '<option value="' + k + '">' + window.DEPG_Taxonomies[k] + '</option>';
                }
            }

            var html = '<div class="depg-meta-clause">';
            html += '<div class="depg-field"><label>Taxonomy</label><select name="depg_sc[tax_query_list][' + index + '][taxonomy]"><option value="">Select…</option>' + taxOptions + '</select></div>';
            html += '<div class="depg-field"><label>Terms (IDs)</label><input type="text" name="depg_sc[tax_query_list][' + index + '][terms]" value="" placeholder="e.g. 1, 5, 12" /></div>';
            html += '<div class="depg-field"><label>Field</label><select name="depg_sc[tax_query_list][' + index + '][field]">';
            html += '<option value="term_id">Term ID</option><option value="slug">Slug</option><option value="name">Name</option>';
            html += '</select></div>';
            html += '<div class="depg-field"><label>Compare</label><select name="depg_sc[tax_query_list][' + index + '][compare]">';
            html += '<option value="IN">IN</option><option value="NOT IN">NOT IN</option><option value="AND">AND</option>';
            html += '<option value="EXISTS">EXISTS</option><option value="NOT EXISTS">NOT EXISTS</option>';
            html += '</select></div>';
            html += '<button type="button" class="depg-meta-remove dashicons dashicons-no-alt" title="Remove"></button>';
            html += '</div>';

            $container.append(html);
        });
    };

    /* ── Copy Shortcode ── */
    DEPG_Admin.initCopyShortcode = function () {
        $(document).on('click', '.depg-copy-sc', function () {
            var code = $(this).data('code') || $('#depg-sc-code').text();
            var textarea = document.createElement('textarea');
            textarea.value = code;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);

            var $btn = $(this);
            $btn.addClass('copied').text('Copied!');
            setTimeout(function () {
                $btn.removeClass('copied').text('Copy Code');
            }, 2000);
        });
    };

    /* ── Cache Controls ── */
    DEPG_Admin.initCache = function () {
        $('#depg-clear-cache').on('click', function () {
            var $btn = $(this);
            var $status = $('#depg-cache-status');
            $btn.prop('disabled', true).text('Clearing...');
            $status.removeClass('success error').text('');

            $.post(DEPG_PRESETS.ajaxUrl, {
                action: 'depg_clear_cache',
                nonce: DEPG_PRESETS.cacheNonce
            }, function (resp) {
                if (resp.success) {
                    $status.addClass('success').text('Cache cleared!');
                    $btn.prop('disabled', false).text('Clear All Grid Cache');
                    setTimeout(function () { $status.text('').removeClass('success'); }, 3000);
                } else {
                    $status.addClass('error').text('Error: ' + (resp.data || 'Unknown'));
                    $btn.prop('disabled', false).text('Clear All Grid Cache');
                }
            }).fail(function () {
                $status.addClass('error').text('Request failed');
                $btn.prop('disabled', false).text('Clear All Grid Cache');
            });
        });
    };

    /* ── Initialize ── */
    $(document).ready(function () {
        DEPG_Admin.initTabs();
        DEPG_Admin.initLayoutMode();
        DEPG_Admin.initColumnPicker();
        DEPG_Admin.initBuilder();
        DEPG_Admin.initPresets();
        DEPG_Admin.initMetaQuery();
        DEPG_Admin.initTaxQuery();
        DEPG_Admin.initCopyShortcode();
        DEPG_Admin.initCache();
        DEPG_Admin.initPaginationMode();
    });

})(jQuery);
