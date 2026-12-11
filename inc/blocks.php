<?php
/**
 * Gutenberg Block registration and rendering.
 *
 * Registers four blocks:
 *   depg/grid     — Grid layout
 *   depg/list     — List layout
 *   depg/masonry  — Masonry layout
 *   depg/filter   — Standalone filter bar (connects to any grid on the page)
 *
 * @package Dynamic_Post_Grid
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register the shared block editor script and style.
 */
function depg_register_block_assets() {
    $block_dir = DPGEA_URI . '/blocks/grid';
    $block_url = DPGEA_URL . '/blocks/grid';
    $asset = include $block_dir . '/build/index.asset.php';

    wp_register_script(
        'depg-blocks',
        $block_url . '/build/index.js',
        $asset['dependencies'],
        $asset['version'],
        true
    );

    wp_register_style(
        'depg-blocks-editor',
        $block_url . '/build/index.css',
        array(),
        $asset['version']
    );
}
add_action( 'init', 'depg_register_block_assets' );

/**
 * Enqueue block editor assets.
 */
function depg_enqueue_block_editor_assets() {
    wp_enqueue_script( 'depg-blocks' );
    wp_enqueue_style( 'depg-blocks-editor' );
}
add_action( 'enqueue_block_editor_assets', 'depg_enqueue_block_editor_assets' );

/**
 * Register all block types on init.
 */
function depg_register_blocks() {
    $blocks = array(
        'depg/grid' => array(
            'title'          => __( 'Dynamic Post Grid', 'dynamic-post-grid-elementor-addon' ),
            'description'    => __( 'Display posts in a grid layout.', 'dynamic-post-grid-elementor-addon' ),
            'icon'           => 'grid-view',
            'render_callback' => 'depg_render_grid_block',
        ),
        'depg/list' => array(
            'title'          => __( 'Dynamic List Layout', 'dynamic-post-grid-elementor-addon' ),
            'description'    => __( 'Display posts in a list layout.', 'dynamic-post-grid-elementor-addon' ),
            'icon'           => 'list-view',
            'render_callback' => 'depg_render_list_block',
        ),
        'depg/masonry' => array(
            'title'          => __( 'Dynamic Masonry Layout', 'dynamic-post-grid-elementor-addon' ),
            'description'    => __( 'Display posts in a masonry layout.', 'dynamic-post-grid-elementor-addon' ),
            'icon'           => 'grid-view',
            'render_callback' => 'depg_render_masonry_block',
        ),
        'depg/filter' => array(
            'title'          => __( 'Dynamic Grid Filter', 'dynamic-post-grid-elementor-addon' ),
            'description'    => __( 'Standalone filter bar that connects to any grid on the page.', 'dynamic-post-grid-elementor-addon' ),
            'icon'           => 'filter',
            'render_callback' => 'depg_render_filter_block',
        ),
    );

    foreach ( $blocks as $name => $args ) {
        register_block_type( $name, array_merge( $args, array(
            'api_version'   => 3,
            'category'      => 'layout',
            'description'   => $args['description'] ?? '',
            'attributes'    => depg_get_block_attributes( $name ),
            'supports'      => array(
                'align'   => array( 'wide', 'full' ),
                'spacing' => array( 'margin' => true, 'padding' => true ),
            ),
            'editor_script' => 'depg-blocks',
            'editor_style'  => 'depg-blocks-editor',
        ) ) );
    }
}
add_action( 'init', 'depg_register_blocks' );

/**
 * Return block attributes by block name.
 */
function depg_get_block_attributes( $block_name ) {
    $shared = array(
        'postId' => array( 'type' => 'integer', 'default' => 0 ),
        'columns' => array( 'type' => 'integer', 'default' => 0 ),
        'perPage' => array( 'type' => 'integer', 'default' => 0 ),
        'orderby' => array( 'type' => 'string', 'default' => '' ),
        'order' => array( 'type' => 'string', 'default' => '' ),
        'filter' => array( 'type' => 'boolean', 'default' => false ),
        'loadMore' => array( 'type' => 'boolean', 'default' => false ),
        'infiniteScroll' => array( 'type' => 'boolean', 'default' => false ),
    );

    if ( 'depg/filter' === $block_name ) {
        return array(
            'targetId' => array( 'type' => 'integer', 'default' => 0 ),
            'style'    => array( 'type' => 'string', 'default' => 'buttons' ),
            'taxonomy' => array( 'type' => 'string', 'default' => '' ),
        );
    }

    $attributes = $shared;
    if ( 'depg/grid' === $block_name ) {
        $attributes['layoutMode'] = array( 'type' => 'string', 'default' => '' );
    }
    return $attributes;
}

/* ──────────────────────────────────────────────
   Shared: build shortcode attribute string
   ────────────────────────────────────────────── */

function depg_build_shortcode_atts( $atts ) {
    $parts = array();
    foreach ( $atts as $key => $value ) {
        $parts[] = $key . '="' . esc_attr( $value ) . '"';
    }
    return ' ' . implode( ' ', $parts );
}

/* ──────────────────────────────────────────────
   Shared: merge block attributes into shortcode attrs
   ────────────────────────────────────────────── */

function depg_merge_shortcode_atts( $attributes, $overrides = array() ) {
    $shortcode_atts = array();

    $post_id = absint( $attributes['postId'] ?? 0 );
    if ( $post_id > 0 ) {
        $shortcode_atts['id'] = $post_id;
    }

    $mapping = array(
        'layoutMode'  => 'layout_mode',
        'columns'     => 'columns',
        'perPage'     => 'per_page',
        'orderby'     => 'orderby',
        'order'       => 'order',
        'filterTax'   => 'filter_tax',
    );

    foreach ( $mapping as $block_key => $sc_key ) {
        $value = $attributes[ $block_key ] ?? '';
        if ( $value !== '' && $value !== 0 ) {
            $shortcode_atts[ $sc_key ] = $value;
        }
    }

    if ( ! empty( $attributes['filter'] ) ) {
        $shortcode_atts['filter'] = 'yes';
    }

    if ( ! empty( $attributes['loadMore'] ) ) {
        $shortcode_atts['load_more'] = 'yes';
    }

    if ( ! empty( $attributes['infiniteScroll'] ) ) {
        $shortcode_atts['infinite_scroll'] = 'yes';
    }

    if ( ! empty( $attributes['pagination'] ) ) {
        $shortcode_atts['pagination'] = sanitize_key( $attributes['pagination'] );
    }

    if ( ! empty( $attributes['filterStyle'] ) ) {
        $shortcode_atts['filter_style'] = sanitize_key( $attributes['filterStyle'] );
    }

    return array_merge( $shortcode_atts, $overrides );
}

/* ──────────────────────────────────────────────
   Grid block render
   ────────────────────────────────────────────── */

function depg_render_grid_block( $attributes ) {
    // The layout chosen in the block wins; 'grid' is only the default.
    $atts = array_merge( array( 'layout_mode' => 'grid' ), depg_merge_shortcode_atts( $attributes ) );

    if ( empty( $atts['id'] ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Please select a layout in the block settings.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    return do_shortcode( '[depg_grid' . depg_build_shortcode_atts( $atts ) . ']' );
}

/* ──────────────────────────────────────────────
   List block render
   ────────────────────────────────────────────── */

function depg_render_list_block( $attributes ) {
    $atts = depg_merge_shortcode_atts( $attributes, array( 'layout_mode' => 'list' ) );

    if ( empty( $atts['id'] ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Please select a layout in the block settings.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    return do_shortcode( '[depg_grid' . depg_build_shortcode_atts( $atts ) . ']' );
}

/* ──────────────────────────────────────────────
   Masonry block render
   ────────────────────────────────────────────── */

function depg_render_masonry_block( $attributes ) {
    $atts = depg_merge_shortcode_atts( $attributes, array( 'layout_mode' => 'masonry' ) );

    if ( empty( $atts['id'] ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Please select a layout in the block settings.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    return do_shortcode( '[depg_grid' . depg_build_shortcode_atts( $atts ) . ']' );
}

/* ──────────────────────────────────────────────
   Filter block render — standalone filter bar
   Connects to any grid on the page via data attributes.
   ────────────────────────────────────────────── */

function depg_render_filter_block( $attributes ) {
    $target_id = absint( $attributes['targetId'] ?? 0 );
    $style     = sanitize_key( $attributes['style'] ?? 'buttons' );
    $taxonomy  = sanitize_key( $attributes['taxonomy'] ?? '' );

    if ( ! $target_id || 'depg_sc' !== get_post_type( $target_id ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Please select a target grid in the block settings.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    $settings = get_post_meta( $target_id, '_depg_sc_settings', true );
    if ( ! $settings ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Target grid has no settings.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    $post_type = $settings['post_type'] ?? 'post';

    if ( ! $taxonomy ) {
        $taxonomies = get_object_taxonomies( $post_type, 'names' );
        $taxonomy = ! empty( $taxonomies ) ? $taxonomies[0] : 'category';
    }

    if ( ! taxonomy_exists( $taxonomy ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'Invalid taxonomy.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    $categories = $settings['categories'] ?? [];
    if ( is_string( $categories ) ) {
        $categories = array_map( 'trim', explode( ',', $categories ) );
    }
    $categories = array_filter( array_map( 'absint', (array) $categories ) );

    $filter_terms = get_terms( array(
        'taxonomy'   => $taxonomy,
        'hide_empty' => true,
    ) );

    if ( ! empty( $categories ) ) {
        $filter_terms = array_filter( $filter_terms, function( $term ) use ( $categories ) {
            return in_array( $term->term_id, $categories );
        } );
    }

    if ( empty( $filter_terms ) ) {
        return '<p class="depg-block-empty">' . esc_html__( 'No terms found for this taxonomy.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
    }

    $style_class = 'buttons' === $style ? '' : ' depg-filter-dropdown-style';

    $output = '<div class="depg-filter-bar depg-standalone-filter' . $style_class . '" data-depg-sc-id="' . esc_attr( $target_id ) . '" data-depg-tax="' . esc_attr( $taxonomy ) . '" data-depg-style="' . esc_attr( $style ) . '">';
    if ( 'dropdown' === $style ) {
        $output .= '<select class="depg-filter-select" aria-label="' . esc_attr__( 'Filter posts', 'dynamic-post-grid-elementor-addon' ) . '">';
        $output .= '<option value="0">' . esc_html__( 'All', 'dynamic-post-grid-elementor-addon' ) . '</option>';
        foreach ( $filter_terms as $term ) {
            $output .= '<option value="' . esc_attr( $term->term_id ) . '">' . esc_html( $term->name ) . '</option>';
        }
        $output .= '</select>';
    } else {
        $output .= '<button type="button" class="depg-filter-btn is-active" data-term-id="0">' . esc_html__( 'All', 'dynamic-post-grid-elementor-addon' ) . '</button>';
        foreach ( $filter_terms as $term ) {
            $output .= '<button type="button" class="depg-filter-btn" data-term-id="' . esc_attr( $term->term_id ) . '">' . esc_html( $term->name ) . '</button>';
        }
    }
    $output .= '</div>';

    return $output;
}
