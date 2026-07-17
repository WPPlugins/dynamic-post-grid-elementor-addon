(function ($) {
    'use strict';

    var DEPG_LayoutBuilder = {
        blockLabels: {
            'thumbnail':  'Featured Image',
            'title':      'Title',
            'meta':       'Meta',
            'excerpt':    'Excerpt',
            'readmore':   'Read More',
            'terms':      'Terms',
            'divider':    'Divider',
            'spacer':     'Spacer',
            'custom_html':'Custom HTML'
        },
        blockIcons: {
            'thumbnail':  'format-image',
            'title':      'editor-textcolor',
            'meta':       'admin-users',
            'excerpt':    'editor-alignleft',
            'readmore':   'admin-links',
            'terms':      'category',
            'divider':    'minus',
            'spacer':     'image-flip-vertical',
            'custom_html':'editor-code'
        },
        blockSettingsHtml: {
            'thumbnail':  '<label>Image Size: <select name="_block_size"><option value="thumbnail">Thumbnail</option><option value="medium" selected>Medium</option><option value="large">Large</option><option value="full">Full</option></select></label><label><input type="checkbox" name="_block_disable_link" value="1" /> Disable link</label>',
            'title':      '<label>HTML Tag: <select name="_block_tag"><option value="h1">h1</option><option value="h2">h2</option><option value="h3" selected>h3</option><option value="h4">h4</option><option value="h5">h5</option><option value="h6">h6</option><option value="div">div</option><option value="span">span</option><option value="p">p</option></select></label><label><input type="checkbox" name="_block_disable_link" value="1" /> Disable link</label>',
            'meta':       '<fieldset><legend>Meta Items</legend><label><input type="checkbox" name="_block_meta_items[]" value="author" /> Author</label><label><input type="checkbox" name="_block_meta_items[]" value="date" checked /> Date</label><label><input type="checkbox" name="_block_meta_items[]" value="comments" /> Comments</label></fieldset><label><input type="checkbox" name="_block_hide_icons" value="1" /> Hide icons</label>',
            'excerpt':    '<label>Word Limit: <input type="number" name="_block_length" value="25" class="small-text" min="5" /></label>',
            'readmore':   '<label>Button Text: <input type="text" name="_block_text" value="Read More" class="regular-text" /></label>',
            'terms':      '<label>Taxonomy: <input type="text" name="_block_taxonomy" value="" class="regular-text" placeholder="Auto-detect" /></label><label>Limit: <input type="number" name="_block_limit" value="0" class="small-text" min="0" /></label><label>Separator: <input type="text" name="_block_separator" value=", " class="small-text" /></label>',
            'spacer':     '<label>Height (px): <input type="number" name="_block_height" value="20" class="small-text" min="1" /></label>',
            'custom_html':'<label>HTML Content: <textarea name="_block_content" rows="4" class="large-text"></textarea></label>',
            'divider':    '<p style="color:#999;margin:4px 0;">No settings for this block.</p>'
        }
    };

    DEPG_LayoutBuilder.init = function () {
        var list = $('#depg-block-list');
        if (!list.length) return;

        list.sortable({
            handle: '.depg-block-drag',
            placeholder: 'depg-block depg-block-placeholder',
            axis: 'y',
            tolerance: 'pointer',
            update: DEPG_LayoutBuilder.updateBlocks
        });

        $('.depg-palette-block').on('mousedown', function (e) {
            e.preventDefault();
            DEPG_LayoutBuilder.addBlock($(this).data('type'));
        });

        $(document).on('click', '.depg-block-settings-btn', function () {
            $(this).closest('.depg-block').find('.depg-block-settings').slideToggle(150);
        });

        $(document).on('click', '.depg-block-remove', function () {
            $(this).closest('.depg-block').fadeOut(150, function () {
                $(this).remove();
                DEPG_LayoutBuilder.updateBlocks();
            });
        });

        $(document).on('change', '.depg-block-settings input, .depg-block-settings select, .depg-block-settings textarea', DEPG_LayoutBuilder.updateBlocks);

        $('#depg-load-preset').on('click', function () {
            var val = $('#depg-preset-select').val();
            if (!val) return;

            if (val.indexOf('user_') === 0) {
                var userKey = val.replace('user_', '');
                if (window.DEPG_PRESETS && DEPG_PRESETS.user && DEPG_PRESETS.user[userKey]) {
                    DEPG_LayoutBuilder.rebuildFromJSON(DEPG_PRESETS.user[userKey].blocks);
                }
            } else {
                DEPG_LayoutBuilder.loadPreset(val);
            }
        });

        $('#depg-save-preset-btn').on('click', function () {
            $('#depg-save-preset-form').slideDown(150);
            $('#depg-preset-name').val('').focus();
        });

        $('#depg-save-preset-cancel').on('click', function () {
            $('#depg-save-preset-form').slideUp(150);
        });

        $('#depg-save-preset-confirm').on('click', function () {
            DEPG_LayoutBuilder.saveUserPreset();
        });

        $('#depg-preset-name').on('keydown', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                DEPG_LayoutBuilder.saveUserPreset();
            }
        });

        DEPG_LayoutBuilder.updateBlocks();
    };

    DEPG_LayoutBuilder.addBlock = function (type) {
        var list = $('#depg-block-list');
        list.find('.depg-block-empty').remove();

        var html = '<div class="depg-block" data-type="' + type + '">';
        html += '<div class="depg-block-header">';
        html += '<span class="depg-block-drag dashicons dashicons-menu"></span>';
        html += '<span class="depg-block-icon dashicons dashicons-' + DEPG_LayoutBuilder.blockIcons[type] + '"></span>';
        html += '<span class="depg-block-label">' + DEPG_LayoutBuilder.blockLabels[type] + '</span>';
        html += '<span class="depg-block-actions">';
        html += '<button type="button" class="button depg-block-settings-btn">Settings</button>';
        html += '<button type="button" class="button depg-block-remove">&times;</button>';
        html += '</span></div>';
        html += '<div class="depg-block-settings" style="display:none;">';
        html += DEPG_LayoutBuilder.blockSettingsHtml[type] || '';
        html += '</div></div>';

        list.append(html);
        DEPG_LayoutBuilder.updateBlocks();
    };

    DEPG_LayoutBuilder.loadPreset = function (name) {
        var presets = window.DEPG_PRESETS ? DEPG_PRESETS.builtin : {};
        var preset = presets[name];
        if (!preset) return;
        DEPG_LayoutBuilder.rebuildFromJSON(preset.blocks);
    };

    DEPG_LayoutBuilder.rebuildFromJSON = function (blocks) {
        var list = $('#depg-block-list');
        list.empty();
        list.find('.depg-block-empty').remove();

        if (!blocks || blocks.length === 0) {
            list.append('<div class="depg-block-empty">Drag blocks here to build your layout.</div>');
            $('#depg_blocks_json').val('[]');
            $('.depg-block-count').text('0 blocks');
            return;
        }

        blocks.forEach(function (block) {
            DEPG_LayoutBuilder.addBlock(block.type);
            var $last = list.find('.depg-block').last();
            DEPG_LayoutBuilder.applySettings($last, block.settings || {});
        });

        DEPG_LayoutBuilder.updateBlocks();
    };

    DEPG_LayoutBuilder.applySettings = function ($block, settings) {
        var reverseMap = {
            'thumbnail':  { 'size': '_block_size', 'disable_link': '_block_disable_link' },
            'title':      { 'tag': '_block_tag', 'disable_link': '_block_disable_link' },
            'meta':       { 'hide_icons': '_block_hide_icons' },
            'excerpt':    { 'length': '_block_length' },
            'readmore':   { 'text': '_block_text' },
            'terms':      { 'taxonomy': '_block_taxonomy', 'limit': '_block_limit', 'separator': '_block_separator' },
            'spacer':     { 'height': '_block_height' },
            'custom_html':{ 'content': '_block_content' },
            'divider':    {}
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
            } else if ($field.is('select') || $field.is('textarea')) {
                $field.val(value);
            } else {
                $field.val(value);
            }
        }
    };

    DEPG_LayoutBuilder.saveUserPreset = function () {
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
                DEPG_LayoutBuilder.refreshPresetDropdown(resp.data.presets);
                $('#depg-preset-name').val('');
                $('#depg-save-preset-form').slideUp(150);
            }
        });
    };

    DEPG_LayoutBuilder.refreshPresetDropdown = function (userPresets) {
        var $select = $('#depg-preset-select');
        var currentVal = $select.val();
        var builtin = DEPG_PRESETS.builtin;

        var html = '<option value="">— Select a preset —</option>';
        html += '<optgroup label="Built-in">';
        for (var key in builtin) {
            html += '<option value="' + key + '">' + builtin[key].label + '</option>';
        }
        html += '</optgroup>';

        var hasUser = false;
        for (var uk in userPresets) { hasUser = true; break; }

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

    DEPG_LayoutBuilder.updateBlocks = function () {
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

            blocks.push({ type: type, settings: DEPG_LayoutBuilder.mapSettings(type, raw) });
        });

        $('#depg_blocks_json').val(JSON.stringify(blocks));
        var count = blocks.length;
        $('.depg-block-count').text(count + ' blocks');

        if (count === 0 && !list.find('.depg-block-empty').length) {
            list.append('<div class="depg-block-empty">Drag blocks here to build your layout.</div>');
        }
    };

    DEPG_LayoutBuilder.mapSettings = function (type, raw) {
        var map = {
            'thumbnail':  { '_block_size': 'size', '_block_disable_link': 'disable_link' },
            'title':      { '_block_tag': 'tag', '_block_disable_link': 'disable_link' },
            'meta':       { '_block_hide_icons': 'hide_icons' },
            'excerpt':    { '_block_length': 'length' },
            'readmore':   { '_block_text': 'text' },
            'terms':      { '_block_taxonomy': 'taxonomy', '_block_limit': 'limit', '_block_separator': 'separator' },
            'spacer':     { '_block_height': 'height' },
            'custom_html':{ '_block_content': 'content' },
            'divider':    {}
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

    $(document).ready(function () {
        DEPG_LayoutBuilder.init();

        $('.depg-copy-sc').on('click', function () {
            var code = $(this).data('code') || $('#depg-sc-code').text();
            var textarea = document.createElement('textarea');
            textarea.value = code;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            $(this).text('Copied!');
            var btn = this;
            setTimeout(function () { $(btn).text('Copy Shortcode'); }, 2000);
        });
    });

})(jQuery);
