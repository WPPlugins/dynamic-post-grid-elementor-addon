<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class DEPG_Admin {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_action( 'add_meta_boxes', [ $this, 'register_meta_boxes' ] );
		add_action( 'save_post', [ $this, 'save_meta_box_data' ] );
		add_filter( 'manage_depg_sc_posts_columns', [ $this, 'set_custom_columns' ] );
		add_action( 'manage_depg_sc_posts_custom_column', [ $this, 'render_custom_columns' ], 10, 2 );
		add_action( 'wp_ajax_depg_save_preset', [ $this, 'handle_save_user_preset' ] );
		add_action( 'wp_ajax_depg_delete_preset', [ $this, 'handle_delete_user_preset' ] );
		add_action( 'wp_ajax_depg_dismiss_review', [ $this, 'handle_dismiss_review' ] );
		add_action( 'admin_notices', [ $this, 'maybe_show_review_notice' ] );
	}

	public function register_shortcode_cpt() {
		$labels = [
			'name'               => __( 'Grid Shortcodes', 'dynamic-post-grid-elementor-addon' ),
			'singular_name'      => __( 'Grid Shortcode', 'dynamic-post-grid-elementor-addon' ),
			'add_new'            => __( 'Add New', 'dynamic-post-grid-elementor-addon' ),
			'add_new_item'       => __( 'Add New Shortcode', 'dynamic-post-grid-elementor-addon' ),
			'edit_item'          => __( 'Edit Shortcode', 'dynamic-post-grid-elementor-addon' ),
			'new_item'           => __( 'New Shortcode', 'dynamic-post-grid-elementor-addon' ),
			'view_item'          => __( 'View Shortcode', 'dynamic-post-grid-elementor-addon' ),
			'search_items'       => __( 'Search Shortcodes', 'dynamic-post-grid-elementor-addon' ),
			'not_found'          => __( 'No shortcodes found', 'dynamic-post-grid-elementor-addon' ),
			'not_found_in_trash' => __( 'No shortcodes found in Trash', 'dynamic-post-grid-elementor-addon' ),
		];

		$args = [
			'labels'       => $labels,
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-editor-code',
			'menu_position'=> 25,
			'supports'     => [ 'title' ],
			'can_export'   => true,
		];

		register_post_type( 'depg_sc', $args );
	}

	public function register_admin_menu() {
		add_submenu_page(
			'edit.php?post_type=depg_sc',
			__( 'Help', 'dynamic-post-grid-elementor-addon' ),
			__( 'Help', 'dynamic-post-grid-elementor-addon' ),
			'manage_options',
			'depg-sc-help',
			[ $this, 'render_help_page' ]
		);
	}

	public function enqueue_admin_assets( $hook ) {
		global $post_type;
		if ( 'depg_sc' === $post_type ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_enqueue_style(
				'depg-admin',
				DEPG_URL . '/admin/css/admin.css',
				[],
				DPGEA_VERSION
			);
			wp_enqueue_script(
				'depg-admin',
				DEPG_URL . '/admin/js/admin.js',
				[ 'jquery', 'wp-color-picker' ],
				DPGEA_VERSION,
				true
			);
			wp_localize_script( 'depg-admin', 'DEPG_PRESETS', [
				'builtin'   => $this->get_builtin_presets(),
				'user'      => get_option( 'depg_user_presets', [] ),
				'defaultBlocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 25 ] ],
					[ 'type' => 'readmore', 'settings' => [ 'text' => 'Read More' ] ],
				],
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'depg_presets_nonce' ),
				'cacheNonce' => wp_create_nonce( 'depg_clear_cache_nonce' ),
			] );
			$all_taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );
			$tax_map = [];
			foreach ( $all_taxonomies as $tx ) {
				$tax_map[ $tx->name ] = $tx->labels->singular_name . ' (' . $tx->name . ')';
			}
			wp_localize_script( 'depg-admin', 'DEPG_Taxonomies', $tax_map );
		}
	}

	public function register_meta_boxes() {
		add_meta_box(
			'depg_sc_settings',
			__( 'Grid Settings', 'dynamic-post-grid-elementor-addon' ),
			[ $this, 'render_meta_box' ],
			'depg_sc',
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'depg_sc_save', 'depg_sc_nonce' );

		$settings = get_post_meta( $post->ID, '_depg_sc_settings', true );
		$defaults = [
			'post_type'         => 'post',
			'layout_mode'       => 'grid',
			'columns'           => '3',
			'per_page'          => '6',
			'orderby'           => 'date',
			'order'             => 'DESC',
			'categories'        => '',
			'exclude'           => '',
			'offset'            => 0,
			'ignore_sticky_posts' => '',
			'post_parent'       => 0,
			'meta_query_list'   => [],
			'meta_query_relation' => 'AND',
			'tax_query_list'    => [],
			'tax_query_relation' => 'AND',
			'date_query'        => [],
			'author'            => '',
			'include'           => '',
			'search'            => '',
			'post_status'       => 'publish',
			'has_password'      => '',
			'show_filter'       => '',
			'show_load_more'    => '',
			'pagination_mode'   => 'none',
			'infinite_scroll_threshold' => 200,
			'slider_settings'   => [
				'slides_per_view' => 1,
				'autoplay'        => true,
				'autoplay_speed'  => 3000,
				'loop'            => true,
				'arrows'          => true,
				'dots'            => true,
			],
			'blocks'            => [
				[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
				[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
				[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
				[ 'type' => 'excerpt', 'settings' => [ 'length' => 25 ] ],
				[ 'type' => 'readmore', 'settings' => [ 'text' => 'Read More' ] ],
			],
		];
		$settings = wp_parse_args( $settings, $defaults );
		$blocks = $settings['blocks'];
		$presets = $this->get_builtin_presets();
		$user_presets = get_option( 'depg_user_presets', [] );
		?>
		<div class="depg-sc-editor">

			<!-- Tab Navigation -->
			<nav class="depg-tabs-nav">
				<button type="button" class="depg-tab active" data-tab="query">
					<span class="dashicons dashicons-slides"></span>
					<?php esc_html_e( 'Query', 'dynamic-post-grid-elementor-addon' ); ?>
				</button>
				<button type="button" class="depg-tab" data-tab="layout">
					<span class="dashicons dashicons-grid-view"></span>
					<?php esc_html_e( 'Layout', 'dynamic-post-grid-elementor-addon' ); ?>
				</button>
				<button type="button" class="depg-tab" data-tab="builder">
					<span class="dashicons dashicons-layout"></span>
					<?php esc_html_e( 'Builder', 'dynamic-post-grid-elementor-addon' ); ?>
					<span class="depg-tab-count"><?php echo count( $blocks ); ?></span>
				</button>
				<button type="button" class="depg-tab" data-tab="style">
					<span class="dashicons dashicons-admin-appearance"></span>
					<?php esc_html_e( 'Style', 'dynamic-post-grid-elementor-addon' ); ?>
				</button>
				<button type="button" class="depg-tab" data-tab="advanced">
					<span class="dashicons dashicons-admin-settings"></span>
					<?php esc_html_e( 'Advanced', 'dynamic-post-grid-elementor-addon' ); ?>
				</button>
			</nav>

			<!-- Tab Panels -->
			<div class="depg-tabs-panels">

				<!-- ═══ QUERY TAB ═══ -->
				<div class="depg-tab-panel active" data-panel="query">
					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-slides"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Post Source', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Configure which posts to display and how to order them.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-form-grid">
							<div class="depg-field">
								<label for="depg_sc_post_type"><?php esc_html_e( 'Post Type', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_post_type" name="depg_sc[post_type]">
									<?php foreach ( $this->get_post_types() as $val => $label ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['post_type'], $val ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="depg-field">
								<label><?php esc_html_e( 'Order By', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<div class="depg-field-row">
									<select id="depg_sc_orderby" name="depg_sc[orderby]">
										<option value="date" <?php selected( $settings['orderby'], 'date' ); ?>><?php esc_html_e( 'Date', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="title" <?php selected( $settings['orderby'], 'title' ); ?>><?php esc_html_e( 'Title', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="ID" <?php selected( $settings['orderby'], 'ID' ); ?>><?php esc_html_e( 'ID', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="modified" <?php selected( $settings['orderby'], 'modified' ); ?>><?php esc_html_e( 'Modified', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="rand" <?php selected( $settings['orderby'], 'rand' ); ?>><?php esc_html_e( 'Random', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="menu_order" <?php selected( $settings['orderby'], 'menu_order' ); ?>><?php esc_html_e( 'Menu Order', 'dynamic-post-grid-elementor-addon' ); ?></option>
									</select>
									<select id="depg_sc_order" name="depg_sc[order]">
										<option value="DESC" <?php selected( $settings['order'], 'DESC' ); ?>><?php esc_html_e( 'DESC', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="ASC" <?php selected( $settings['order'], 'ASC' ); ?>><?php esc_html_e( 'ASC', 'dynamic-post-grid-elementor-addon' ); ?></option>
									</select>
								</div>
							</div>

							<div class="depg-field depg-field-full">
								<label for="depg_sc_categories"><?php esc_html_e( 'Categories', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_categories" name="depg_sc[categories][]" multiple class="depg-multiselect">
									<?php
									$selected_cats = $settings['categories'] ?? [];
									if ( ! is_array( $selected_cats ) ) {
										$selected_cats = array_map( 'trim', explode( ',', (string) $selected_cats ) );
									}
									$selected_cats = array_map( 'absint', $selected_cats );
									$all_cats = get_terms( [ 'taxonomy' => 'category', 'hide_empty' => false ] );
									if ( is_array( $all_cats ) && ! empty( $all_cats ) ) :
									foreach ( $all_cats as $cat ) :
									?>
										<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php echo in_array( $cat->term_id, $selected_cats ) ? 'selected' : ''; ?>><?php echo esc_html( $cat->name ); ?></option>
									<?php endforeach; endif; ?>
								</select>
								<p class="depg-field-desc"><?php esc_html_e( 'Filter posts by category. Leave empty to show all.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>

							<div class="depg-field">
								<label for="depg_sc_exclude"><?php esc_html_e( 'Exclude IDs', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="text" id="depg_sc_exclude" name="depg_sc[exclude]" value="<?php echo esc_attr( $settings['exclude'] ?? '' ); ?>" placeholder="10, 15, 17" />
								<p class="depg-field-desc"><?php esc_html_e( 'Comma separated post IDs.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>

							<div class="depg-field">
								<label for="depg_sc_offset"><?php esc_html_e( 'Offset', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" id="depg_sc_offset" name="depg_sc[offset]" value="<?php echo esc_attr( $settings['offset'] ?? 0 ); ?>" min="0" />
							</div>

							<div class="depg-field">
								<label for="depg_sc_post_parent"><?php esc_html_e( 'Post Parent ID', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" id="depg_sc_post_parent" name="depg_sc[post_parent]" value="<?php echo esc_attr( $settings['post_parent'] ?? 0 ); ?>" min="0" />
							</div>

							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[ignore_sticky_posts]" value="1" <?php checked( ! empty( $settings['ignore_sticky_posts'] ) ); ?> />
									<?php esc_html_e( 'Ignore sticky posts', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
							</div>
						</div>
					</div>
				</div>

				<!-- ═══ LAYOUT TAB ═══ -->
				<div class="depg-tab-panel" data-panel="layout">
					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-grid-view"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Grid Settings', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Choose your layout mode and grid dimensions.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div class="depg-field depg-mb-2">
							<label><?php esc_html_e( 'Layout Mode', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<div class="depg-layout-options">
								<label class="depg-layout-option <?php echo ( $settings['layout_mode'] ?? 'grid' ) === 'grid' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[layout_mode]" value="grid" <?php checked( $settings['layout_mode'] ?? 'grid', 'grid' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-grid-view"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Grid', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo ( $settings['layout_mode'] ?? '' ) === 'masonry' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[layout_mode]" value="masonry" <?php checked( $settings['layout_mode'] ?? '', 'masonry' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-columns"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Masonry', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo ( $settings['layout_mode'] ?? '' ) === 'list' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[layout_mode]" value="list" <?php checked( $settings['layout_mode'] ?? '', 'list' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-list-view"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'List', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo ( $settings['layout_mode'] ?? '' ) === 'slider' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[layout_mode]" value="slider" <?php checked( $settings['layout_mode'] ?? '', 'slider' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-slides"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Slider', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
							</div>
						</div>

						<div class="depg-field-row depg-mb-2" id="depg-columns-row">
							<div class="depg-field">
								<label><?php esc_html_e( 'Columns', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<div class="depg-column-picker">
									<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
										<label class="depg-column-btn <?php selected( $settings['columns'], $i ); ?>">
											<input type="radio" name="depg_sc[columns]" value="<?php echo esc_attr( $i ); ?>" <?php checked( $settings['columns'], $i ); ?> />
											<?php echo esc_html( $i ); ?>
										</label>
									<?php endfor; ?>
								</div>
							</div>
							<div class="depg-field">
								<label for="depg_sc_per_page"><?php esc_html_e( 'Posts Per Page', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" id="depg_sc_per_page" name="depg_sc[per_page]" value="<?php echo esc_attr( $settings['per_page'] ); ?>" min="-1" />
								<p class="depg-field-desc"><?php esc_html_e( 'Use -1 to show all posts.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
					</div>

					<?php
					$slider = $settings['slider_settings'] ?? [];
					$slider = wp_parse_args( $slider, [
						'slides_per_view' => 1,
						'autoplay'        => true,
						'autoplay_speed'  => 3000,
						'loop'            => true,
						'arrows'          => true,
						'dots'            => true,
					] );
					$is_slider = ( $settings['layout_mode'] ?? 'grid' ) === 'slider';
					?>
					<div class="depg-card depg-slider-options" id="depg-slider-options" style="<?php echo $is_slider ? '' : 'display:none;'; ?>">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-slides"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Slider Options', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Configure carousel behavior and navigation.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-form-grid">
							<div class="depg-field">
								<label><?php esc_html_e( 'Slides Per View', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select name="depg_sc[slider_settings][slides_per_view]">
									<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
										<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $slider['slides_per_view'], $i ); ?>><?php echo esc_html( $i ); ?></option>
									<?php endfor; ?>
								</select>
							</div>
							<div class="depg-field">
								<label><?php esc_html_e( 'Auto-play Speed (ms)', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" name="depg_sc[slider_settings][autoplay_speed]" value="<?php echo esc_attr( $slider['autoplay_speed'] ); ?>" min="500" step="500" />
							</div>
							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[slider_settings][autoplay]" value="1" <?php checked( ! empty( $slider['autoplay'] ) ); ?> />
									<?php esc_html_e( 'Auto-play', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
							</div>
							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[slider_settings][loop]" value="1" <?php checked( ! empty( $slider['loop'] ) ); ?> />
									<?php esc_html_e( 'Loop (infinite scroll)', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
							</div>
							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[slider_settings][arrows]" value="1" <?php checked( ! empty( $slider['arrows'] ) ); ?> />
									<?php esc_html_e( 'Navigation Arrows', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
							</div>
							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[slider_settings][dots]" value="1" <?php checked( ! empty( $slider['dots'] ) ); ?> />
									<?php esc_html_e( 'Pagination Dots', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
							</div>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-visibility"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Frontend Features', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Enable interactive elements on the frontend.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field depg-mb-2">
							<label class="depg-toggle">
								<input type="checkbox" name="depg_sc[show_filter]" value="1" <?php checked( ! empty( $settings['show_filter'] ) ); ?> />
								<?php esc_html_e( 'Show category filter buttons', 'dynamic-post-grid-elementor-addon' ); ?>
							</label>
							<p class="depg-field-desc"><?php esc_html_e( 'Adds a row of category buttons above the grid. Visitors click one to filter the posts without reloading the page.', 'dynamic-post-grid-elementor-addon' ); ?></p>
						</div>
						<?php
						$pagination_mode = $settings['pagination_mode'] ?? ( ! empty( $settings['show_load_more'] ) ? 'button' : 'none' );
						$infinite_threshold = $settings['infinite_scroll_threshold'] ?? 200;
						?>
						<div class="depg-field depg-mb-2">
							<label><?php esc_html_e( 'Filter Style', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<div class="depg-layout-options" style="grid-template-columns: repeat(2, 1fr);">
								<label class="depg-layout-option <?php echo ( $settings['filter_style'] ?? 'buttons' ) === 'buttons' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[filter_style]" value="buttons" <?php checked( $settings['filter_style'] ?? 'buttons', 'buttons' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-sForms"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Buttons', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo ( $settings['filter_style'] ?? '' ) === 'dropdown' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[filter_style]" value="dropdown" <?php checked( $settings['filter_style'] ?? '', 'dropdown' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-arrow-down"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Dropdown', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
							</div>
						</div>
						<div class="depg-field depg-mb-2">
							<label><?php esc_html_e( 'Pagination Mode', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<div class="depg-layout-options" style="grid-template-columns: repeat(4, 1fr);">
								<label class="depg-layout-option <?php echo $pagination_mode === 'none' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[pagination_mode]" value="none" <?php checked( $pagination_mode, 'none' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-dismiss"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'None', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo $pagination_mode === 'numbers' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[pagination_mode]" value="numbers" <?php checked( $pagination_mode, 'numbers' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-list-view"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Numbered', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo $pagination_mode === 'button' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[pagination_mode]" value="button" <?php checked( $pagination_mode, 'button' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-plus-alt"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Load More', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
								<label class="depg-layout-option <?php echo $pagination_mode === 'infinite' ? 'active' : ''; ?>">
									<input type="radio" name="depg_sc[pagination_mode]" value="infinite" <?php checked( $pagination_mode, 'infinite' ); ?> />
									<span class="depg-layout-option-icon dashicons dashicons-update"></span>
									<span class="depg-layout-option-label"><?php esc_html_e( 'Infinite', 'dynamic-post-grid-elementor-addon' ); ?></span>
								</label>
							</div>
							<p class="depg-field-desc"><?php esc_html_e( 'How visitors reach more posts: page numbers, a Load More button, or posts that load as they scroll. Sliders do not use this.', 'dynamic-post-grid-elementor-addon' ); ?></p>
						</div>
						<div class="depg-field depg-infinite-option" id="depg-infinite-option" style="<?php echo $pagination_mode === 'infinite' ? '' : 'display:none;'; ?>">
							<label><?php esc_html_e( 'Load when near bottom (px)', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<input type="number" name="depg_sc[infinite_scroll_threshold]" value="<?php echo esc_attr( $infinite_threshold ); ?>" min="50" max="1000" step="50" style="max-width:120px;" />
							<p class="depg-field-desc"><?php esc_html_e( 'How many pixels from the bottom to trigger loading.', 'dynamic-post-grid-elementor-addon' ); ?></p>
						</div>
					</div>
				</div>

				<!-- ═══ BUILDER TAB ═══ -->
				<div class="depg-tab-panel" data-panel="builder">
					<div class="depg-card depg-mb-0">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-layout"></span></div>
							<div>
								<h3 class="depg-card-title">
									<?php esc_html_e( 'Layout Builder', 'dynamic-post-grid-elementor-addon' ); ?>
									<span class="depg-tab-count depg-block-count"><?php echo count( $blocks ); ?></span>
								</h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Drag blocks from the palette to build your card layout. Drag to reorder.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div class="depg-builder-layout">
							<div class="depg-block-palette">
								<div class="depg-palette-title"><?php esc_html_e( 'Available Blocks', 'dynamic-post-grid-elementor-addon' ); ?></div>
								<div class="depg-palette-blocks">
									<div class="depg-palette-block" data-type="thumbnail"><span class="dashicons dashicons-format-image"></span><?php esc_html_e( 'Featured Image', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="title"><span class="dashicons dashicons-editor-textcolor"></span><?php esc_html_e( 'Title', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="meta"><span class="dashicons dashicons-admin-users"></span><?php esc_html_e( 'Meta', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="excerpt"><span class="dashicons dashicons-editor-alignleft"></span><?php esc_html_e( 'Excerpt', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="readmore"><span class="dashicons dashicons-admin-links"></span><?php esc_html_e( 'Read More', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="terms"><span class="dashicons dashicons-category"></span><?php esc_html_e( 'Terms', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="divider"><span class="dashicons dashicons-minus"></span><?php esc_html_e( 'Divider', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="spacer"><span class="dashicons dashicons-image-flip-vertical"></span><?php esc_html_e( 'Spacer', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="custom_html"><span class="dashicons dashicons-editor-code"></span><?php esc_html_e( 'Custom HTML', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="button"><span class="dashicons dashicons-button"></span><?php esc_html_e( 'Button', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="price"><span class="dashicons dashicons-money-alt"></span><?php esc_html_e( 'Price', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="rating"><span class="dashicons dashicons-star-filled"></span><?php esc_html_e( 'Rating', 'dynamic-post-grid-elementor-addon' ); ?></div>
									<div class="depg-palette-block" data-type="custom_field"><span class="dashicons dashicons-admin-settings"></span><?php esc_html_e( 'Custom Field', 'dynamic-post-grid-elementor-addon' ); ?></div>
								</div>
							</div>

							<div class="depg-block-canvas">
								<div id="depg-block-list" class="depg-block-list">
									<?php if ( empty( $blocks ) ) : ?>
										<div class="depg-block-empty">
											<span class="dashicons dashicons-layout"></span>
											<?php esc_html_e( 'Drag blocks here to build your layout.', 'dynamic-post-grid-elementor-addon' ); ?>
										</div>
									<?php else : ?>
										<?php foreach ( $blocks as $i => $block ) : ?>
											<?php $this->render_block_item( $block, $i ); ?>
										<?php endforeach; ?>
									<?php endif; ?>
								</div>
								<input type="hidden" id="depg_blocks_json" name="depg_sc[blocks_json]" value="<?php echo esc_attr( wp_json_encode( $blocks ) ); ?>" />
							</div>
						</div>
					</div>
				</div>

				<!-- ═══ STYLE TAB ═══ -->
				<div class="depg-tab-panel" data-panel="style">
					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-admin-appearance"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Built-in Presets', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Quick-start with a pre-configured layout style.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div class="depg-presets-grid">
							<?php
							$preset_icons = [
								'full-card'       => '📋',
								'minimal'         => '✨',
								'thumbnail-title' => '🖼',
								'card-terms'      => '🏷',
								'title-only'      => '📝',
								'large-image'     => '📸',
								'meta-card'       => '📑',
								'thumbnail-only'  => '🖼',
							];
							foreach ( $presets as $key => $preset ) :
							?>
								<div class="depg-preset-card" data-preset="<?php echo esc_attr( $key ); ?>">
									<div class="depg-preset-card-icon"><?php echo $preset_icons[ $key ] ?? '📋'; ?></div>
									<div class="depg-preset-card-name"><?php echo esc_html( $preset['label'] ); ?></div>
								</div>
							<?php endforeach; ?>
						</div>

						<div style="margin-top:16px;display:flex;gap:12px;align-items:center;">
							<div class="depg-field" style="flex:1;margin-bottom:0;">
								<select id="depg-preset-select" style="width:100%;">
									<option value=""><?php esc_html_e( '-- Select a preset --', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<optgroup label="<?php esc_attr_e( 'Built-in', 'dynamic-post-grid-elementor-addon' ); ?>">
										<?php foreach ( $presets as $key => $preset ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] ); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php if ( ! empty( $user_presets ) ) : ?>
										<optgroup label="<?php esc_attr_e( 'My Presets', 'dynamic-post-grid-elementor-addon' ); ?>">
											<?php foreach ( $user_presets as $key => $up ) : ?>
												<option value="user_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $up['label'] ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									<?php endif; ?>
								</select>
							</div>
							<button type="button" class="button" id="depg-load-preset"><?php esc_html_e( 'Load', 'dynamic-post-grid-elementor-addon' ); ?></button>
							<button type="button" class="button" id="depg-reset-default"><?php esc_html_e( 'Reset', 'dynamic-post-grid-elementor-addon' ); ?></button>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-bookmark"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'My Presets', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Save your current layout as a reusable preset.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div id="depg-user-presets-grid" class="depg-presets-grid">
							<?php if ( ! empty( $user_presets ) ) : ?>
								<?php foreach ( $user_presets as $key => $up ) : ?>
									<div class="depg-preset-card" data-preset="user_<?php echo esc_attr( $key ); ?>">
										<button type="button" class="depg-preset-card-delete dashicons dashicons-no-alt" data-key="<?php echo esc_attr( $key ); ?>" title="<?php esc_attr_e( 'Delete', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
										<div class="depg-preset-card-icon dashicons dashicons-layout"></div>
										<div class="depg-preset-card-name"><?php echo esc_html( $up['label'] ); ?></div>
									</div>
								<?php endforeach; ?>
							<?php else : ?>
								<p style="color:var(--depg-text-light);font-size:13px;grid-column:1/-1;"><?php esc_html_e( 'No saved presets yet.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							<?php endif; ?>
						</div>

						<button type="button" class="button" id="depg-save-preset-btn" style="margin-top:16px;">
							<span class="dashicons dashicons-plus-alt2" style="margin-top:3px;"></span>
							<?php esc_html_e( 'Save Current Layout as Preset', 'dynamic-post-grid-elementor-addon' ); ?>
						</button>

						<div id="depg-save-preset-form" class="depg-save-preset-form">
							<div class="depg-save-preset-row">
								<div class="depg-field">
									<label for="depg-preset-name"><?php esc_html_e( 'Preset Name', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<input type="text" id="depg-preset-name" placeholder="<?php esc_attr_e( 'e.g. My Blog Card', 'dynamic-post-grid-elementor-addon' ); ?>" />
								</div>
								<button type="button" class="button button-primary" id="depg-save-preset-confirm"><?php esc_html_e( 'Save', 'dynamic-post-grid-elementor-addon' ); ?></button>
								<button type="button" class="button" id="depg-save-preset-cancel"><?php esc_html_e( 'Cancel', 'dynamic-post-grid-elementor-addon' ); ?></button>
							</div>
						</div>
					</div>
				</div>

				<!-- ═══ ADVANCED TAB ═══ -->
				<div class="depg-tab-panel" data-panel="advanced">
					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-database"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Meta Query', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Filter posts by custom field values.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div id="depg-meta-query-repeater">
							<?php
							$meta_query_list = $settings['meta_query_list'] ?? [];
							if ( ! is_array( $meta_query_list ) ) {
								$meta_query_list = [];
							}
							$meta_query_index = 0;
							foreach ( $meta_query_list as $mq ) :
							?>
							<div class="depg-meta-clause">
								<div class="depg-field">
									<label><?php esc_html_e( 'Meta Key', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<input type="text" name="depg_sc[meta_query_list][<?php echo esc_attr( $meta_query_index ); ?>][meta_key]" value="<?php echo esc_attr( $mq['meta_key'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. _price', 'dynamic-post-grid-elementor-addon' ); ?>" />
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Compare', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<select name="depg_sc[meta_query_list][<?php echo esc_attr( $meta_query_index ); ?>][meta_compare]">
										<?php $selected_compare = $mq['meta_compare'] ?? '='; ?>
										<option value="=" <?php selected( $selected_compare, '=' ); ?>>=</option>
										<option value="!=" <?php selected( $selected_compare, '!=' ); ?>>!=</option>
										<option value=">" <?php selected( $selected_compare, '>' ); ?>></option>
										<option value=">=" <?php selected( $selected_compare, '>=' ); ?>>>=</option>
										<option value="<" <?php selected( $selected_compare, '<' ); ?>><</option>
										<option value="<=" <?php selected( $selected_compare, '<=' ); ?>><=</option>
										<option value="LIKE" <?php selected( $selected_compare, 'LIKE' ); ?>>LIKE</option>
										<option value="NOT LIKE" <?php selected( $selected_compare, 'NOT LIKE' ); ?>>NOT LIKE</option>
										<option value="IN" <?php selected( $selected_compare, 'IN' ); ?>>IN</option>
										<option value="NOT IN" <?php selected( $selected_compare, 'NOT IN' ); ?>>NOT IN</option>
										<option value="EXISTS" <?php selected( $selected_compare, 'EXISTS' ); ?>>EXISTS</option>
										<option value="NOT EXISTS" <?php selected( $selected_compare, 'NOT EXISTS' ); ?>>NOT EXISTS</option>
									</select>
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Value', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<input type="text" name="depg_sc[meta_query_list][<?php echo esc_attr( $meta_query_index ); ?>][meta_value]" value="<?php echo esc_attr( $mq['meta_value'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Value', 'dynamic-post-grid-elementor-addon' ); ?>" />
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Type', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<select name="depg_sc[meta_query_list][<?php echo esc_attr( $meta_query_index ); ?>][meta_type]">
										<?php $selected_type = $mq['meta_type'] ?? 'CHAR'; ?>
										<option value="CHAR" <?php selected( $selected_type, 'CHAR' ); ?>>CHAR</option>
										<option value="NUMERIC" <?php selected( $selected_type, 'NUMERIC' ); ?>>NUMERIC</option>
										<option value="DECIMAL" <?php selected( $selected_type, 'DECIMAL' ); ?>>DECIMAL</option>
										<option value="DATE" <?php selected( $selected_type, 'DATE' ); ?>>DATE</option>
										<option value="DATETIME" <?php selected( $selected_type, 'DATETIME' ); ?>>DATETIME</option>
										<option value="TIME" <?php selected( $selected_type, 'TIME' ); ?>>TIME</option>
										<option value="SIGNED" <?php selected( $selected_type, 'SIGNED' ); ?>>SIGNED</option>
										<option value="UNSIGNED" <?php selected( $selected_type, 'UNSIGNED' ); ?>>UNSIGNED</option>
									</select>
								</div>
								<button type="button" class="depg-meta-remove dashicons dashicons-no-alt" title="<?php esc_attr_e( 'Remove', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
							</div>
							<?php $meta_query_index++; endforeach; ?>
						</div>

						<div style="display:flex;gap:12px;align-items:end;margin-top:12px;">
							<button type="button" class="depg-add-meta-btn" id="depg-add-meta-clause">
								<span class="dashicons dashicons-plus-alt2"></span>
								<?php esc_html_e( 'Add Meta Query Clause', 'dynamic-post-grid-elementor-addon' ); ?>
							</button>
							<div class="depg-field" style="margin-bottom:0;max-width:120px;">
								<label for="depg_sc_meta_relation"><?php esc_html_e( 'Relation', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_meta_relation" name="depg_sc[meta_query_relation]">
									<option value="AND" <?php selected( $settings['meta_query_relation'] ?? 'AND', 'AND' ); ?>><?php esc_html_e( 'AND', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<option value="OR" <?php selected( $settings['meta_query_relation'] ?? 'AND', 'OR' ); ?>><?php esc_html_e( 'OR', 'dynamic-post-grid-elementor-addon' ); ?></option>
								</select>
							</div>
						</div>
					</div>

					<?php // Advanced filter cards: taxonomy query, date query, author, search, include/exclude, status. ?>
					<?php include __DIR__ . '/_advanced_cards.php'; ?>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-performance"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Cache', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Grid output is cached for 1 hour. Cache clears automatically when posts are saved.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-cache-row">
							<button type="button" class="button" id="depg-clear-cache">
								<span class="dashicons dashicons-update" style="margin-top:3px;"></span>
								<?php esc_html_e( 'Clear All Grid Cache', 'dynamic-post-grid-elementor-addon' ); ?>
							</button>
							<span id="depg-cache-status" class="depg-cache-status"></span>
						</div>
					</div>
				</div>

			</div><!-- .depg-tabs-panels -->

			<!-- Shortcode Preview (Always Visible) -->
			<div class="depg-sc-shortcode-preview">
				<div class="depg-sc-code-wrap">
					<span class="dashicons dashicons-shortcode" style="color:var(--depg-text-muted);font-size:20px;width:20px;height:20px;"></span>
					<code id="depg-sc-code">[depg_grid id="<?php echo esc_attr( $post->ID ); ?>"]</code>
				</div>
				<button type="button" class="depg-copy-sc" data-code="[depg_grid id=&quot;<?php echo esc_attr( $post->ID ); ?>&quot;]">
					<span class="dashicons dashicons-clipboard" style="font-size:16px;width:16px;height:16px;"></span>
					<?php esc_html_e( 'Copy Code', 'dynamic-post-grid-elementor-addon' ); ?>
				</button>
			</div>

		</div>

		<script type="text/html" id="tmpl-depg-block">
			<div class="depg-block" data-type="{{ data.type }}">
				<div class="depg-block-header">
					<span class="depg-block-drag dashicons dashicons-menu"></span>
					<span class="depg-block-icon dashicons dashicons-{{ data.icon }}"></span>
					<span class="depg-block-label">{{ data.label }}</span>
					<span class="depg-block-actions">
						<button type="button" class="depg-block-settings-btn dashicons dashicons-admin-generic" title="<?php esc_attr_e( 'Settings', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
						<button type="button" class="depg-block-remove dashicons dashicons-no-alt" title="<?php esc_attr_e( 'Remove', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
					</span>
				</div>
				<div class="depg-block-settings">
					{{{ data.settingsHtml }}}
				</div>
			</div>
		</script>
		<?php
	}

	private function render_block_item( $block, $index ) {
		$type = $block['type'];
		$s = $block['settings'];
		$labels = [
			'thumbnail'    => __( 'Featured Image', 'dynamic-post-grid-elementor-addon' ),
			'title'        => __( 'Title', 'dynamic-post-grid-elementor-addon' ),
			'meta'         => __( 'Meta', 'dynamic-post-grid-elementor-addon' ),
			'excerpt'      => __( 'Excerpt', 'dynamic-post-grid-elementor-addon' ),
			'readmore'     => __( 'Read More', 'dynamic-post-grid-elementor-addon' ),
			'terms'        => __( 'Terms', 'dynamic-post-grid-elementor-addon' ),
			'divider'      => __( 'Divider', 'dynamic-post-grid-elementor-addon' ),
			'spacer'       => __( 'Spacer', 'dynamic-post-grid-elementor-addon' ),
			'custom_html'  => __( 'Custom HTML', 'dynamic-post-grid-elementor-addon' ),
			'button'       => __( 'Button', 'dynamic-post-grid-elementor-addon' ),
			'price'        => __( 'Price', 'dynamic-post-grid-elementor-addon' ),
			'rating'       => __( 'Rating', 'dynamic-post-grid-elementor-addon' ),
			'custom_field' => __( 'Custom Field', 'dynamic-post-grid-elementor-addon' ),
			'slider'       => __( 'Slider', 'dynamic-post-grid-elementor-addon' ),
		];
		$icons = [
			'thumbnail'    => 'format-image',
			'title'        => 'editor-textcolor',
			'meta'         => 'admin-users',
			'excerpt'      => 'editor-alignleft',
			'readmore'     => 'admin-links',
			'terms'        => 'category',
			'divider'      => 'minus',
			'spacer'       => 'image-flip-vertical',
			'custom_html'  => 'editor-code',
			'button'       => 'button',
			'price'        => 'money-alt',
			'rating'       => 'star-filled',
			'custom_field' => 'admin-settings',
			'slider'       => 'slides',
		];
		?>
		<div class="depg-block" data-type="<?php echo esc_attr( $type ); ?>">
			<div class="depg-block-header">
				<span class="depg-block-drag dashicons dashicons-menu"></span>
				<span class="depg-block-icon dashicons dashicons-<?php echo esc_attr( $icons[ $type ] ?? 'admin-generic' ); ?>"></span>
				<span class="depg-block-label"><?php echo esc_html( $labels[ $type ] ?? $type ); ?></span>
				<span class="depg-block-actions">
					<button type="button" class="depg-block-settings-btn dashicons dashicons-admin-generic" title="<?php esc_attr_e( 'Settings', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
					<button type="button" class="depg-block-remove dashicons dashicons-no-alt" title="<?php esc_attr_e( 'Remove', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
				</span>
			</div>
			<div class="depg-block-settings">
				<?php $this->render_block_settings( $type, $s ); ?>
			</div>
		</div>
		<?php
	}

	private function render_block_settings( $type, $settings = [] ) {
		switch ( $type ) {
			case 'thumbnail':
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Image Size', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<select name="_block_size">
						<option value="thumbnail" <?php selected( $settings['size'] ?? '', 'thumbnail' ); ?>><?php esc_html_e( 'Thumbnail', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="medium" <?php selected( $settings['size'] ?? '', 'medium' ); ?>><?php esc_html_e( 'Medium', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="large" <?php selected( $settings['size'] ?? '', 'large' ); ?>><?php esc_html_e( 'Large', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="full" <?php selected( $settings['size'] ?? '', 'full' ); ?>><?php esc_html_e( 'Full', 'dynamic-post-grid-elementor-addon' ); ?></option>
					</select>
				</div>
				<div class="depg-field">
					<label class="depg-toggle"><input type="checkbox" name="_block_disable_link" value="1" <?php checked( ! empty( $settings['disable_link'] ) ); ?> /> <?php esc_html_e( 'Disable link to post', 'dynamic-post-grid-elementor-addon' ); ?></label>
				</div>
				<div class="depg-field">
					<label><?php esc_html_e( 'Hover Effect', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<select name="_block_hover_effect">
						<option value="" <?php selected( $settings['hover_effect'] ?? '', '' ); ?>><?php esc_html_e( 'None', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="zoom" <?php selected( $settings['hover_effect'] ?? '', 'zoom' ); ?>><?php esc_html_e( 'Zoom In', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="zoom-out" <?php selected( $settings['hover_effect'] ?? '', 'zoom-out' ); ?>><?php esc_html_e( 'Zoom Out', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="grayscale" <?php selected( $settings['hover_effect'] ?? '', 'grayscale' ); ?>><?php esc_html_e( 'Grayscale to Color', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="blur" <?php selected( $settings['hover_effect'] ?? '', 'blur' ); ?>><?php esc_html_e( 'Blur', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="brightness" <?php selected( $settings['hover_effect'] ?? '', 'brightness' ); ?>><?php esc_html_e( 'Brightness', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="overlay-fade" <?php selected( $settings['hover_effect'] ?? '', 'overlay-fade' ); ?>><?php esc_html_e( 'Overlay Fade', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="overlay-slide-up" <?php selected( $settings['hover_effect'] ?? '', 'overlay-slide-up' ); ?>><?php esc_html_e( 'Overlay Slide Up', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="overlay-slide-left" <?php selected( $settings['hover_effect'] ?? '', 'overlay-slide-left' ); ?>><?php esc_html_e( 'Overlay Slide Left', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="overlay-scale" <?php selected( $settings['hover_effect'] ?? '', 'overlay-scale' ); ?>><?php esc_html_e( 'Overlay Scale', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="border-draw" <?php selected( $settings['hover_effect'] ?? '', 'border-draw' ); ?>><?php esc_html_e( 'Border Draw', 'dynamic-post-grid-elementor-addon' ); ?></option>
					</select>
				</div>
				<?php
				break;

			case 'title':
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'HTML Tag', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<select name="_block_tag">
						<?php foreach ( [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ] as $tag ) : ?>
							<option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $settings['tag'] ?? 'h3', $tag ); ?>><?php echo esc_html( $tag ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="depg-field">
					<label class="depg-toggle"><input type="checkbox" name="_block_disable_link" value="1" <?php checked( ! empty( $settings['disable_link'] ) ); ?> /> <?php esc_html_e( 'Disable link to post', 'dynamic-post-grid-elementor-addon' ); ?></label>
				</div>
				<?php
				break;

			case 'meta':
				$items = $settings['items'] ?? [ 'date' ];
				?>
				<fieldset>
					<legend><?php esc_html_e( 'Meta Items', 'dynamic-post-grid-elementor-addon' ); ?></legend>
					<div class="depg-field">
						<label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="author" <?php echo in_array( 'author', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Author', 'dynamic-post-grid-elementor-addon' ); ?></label>
					</div>
					<div class="depg-field">
						<label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="date" <?php echo in_array( 'date', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Date', 'dynamic-post-grid-elementor-addon' ); ?></label>
					</div>
					<div class="depg-field">
						<label class="depg-toggle"><input type="checkbox" name="_block_meta_items[]" value="comments" <?php echo in_array( 'comments', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Comments', 'dynamic-post-grid-elementor-addon' ); ?></label>
					</div>
				</fieldset>
				<div class="depg-field">
					<label class="depg-toggle"><input type="checkbox" name="_block_hide_icons" value="1" <?php checked( ! empty( $settings['hide_icons'] ) ); ?> /> <?php esc_html_e( 'Hide icons', 'dynamic-post-grid-elementor-addon' ); ?></label>
				</div>
				<?php
				break;

			case 'excerpt':
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Word Limit', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<input type="number" name="_block_length" value="<?php echo esc_attr( $settings['length'] ?? 25 ); ?>" min="5" />
				</div>
				<?php
				break;

			case 'readmore':
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Button Text', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<input type="text" name="_block_text" value="<?php echo esc_attr( $settings['text'] ?? 'Read More' ); ?>" />
				</div>
				<?php
				break;

			case 'terms':
				$tax = $settings['taxonomy'] ?? '';
				$separator = $settings['separator'] ?? ', ';
				$limit = $settings['limit'] ?? 0;
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Taxonomy', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<input type="text" name="_block_taxonomy" value="<?php echo esc_attr( $tax ); ?>" placeholder="<?php esc_attr_e( 'Leave empty to auto-detect', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</div>
				<div class="depg-field-row">
					<div class="depg-field">
						<label><?php esc_html_e( 'Limit', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="number" name="_block_limit" value="<?php echo esc_attr( $limit ); ?>" min="0" />
						<span class="depg-field-desc"><?php esc_html_e( '0 = all', 'dynamic-post-grid-elementor-addon' ); ?></span>
					</div>
					<div class="depg-field">
						<label><?php esc_html_e( 'Separator', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="text" name="_block_separator" value="<?php echo esc_attr( $separator ); ?>" />
					</div>
				</div>
				<?php
				break;

			case 'spacer':
				$height = $settings['height'] ?? 20;
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Height (px)', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<input type="number" name="_block_height" value="<?php echo esc_attr( $height ); ?>" min="1" />
				</div>
				<?php
				break;

			case 'custom_html':
				$content = $settings['content'] ?? '';
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'HTML Content', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<textarea name="_block_content" rows="4"><?php echo esc_textarea( $content ); ?></textarea>
				</div>
				<?php
				break;

			case 'button':
				$btn_text = $settings['text'] ?? 'Click Here';
				$btn_url = $settings['url'] ?? '';
				$btn_target = $settings['target'] ?? '_self';
				?>
				<div class="depg-field">
					<label><?php esc_html_e( 'Button Text', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<input type="text" name="_block_text" value="<?php echo esc_attr( $btn_text ); ?>" />
				</div>
				<div class="depg-field">
					<label><?php esc_html_e( 'Custom URL', 'dynamic-post-grid-elementor-addon' ); ?> <span style="font-weight:400;color:var(--depg-text-muted);">(<?php esc_html_e( 'leave empty to link to post', 'dynamic-post-grid-elementor-addon' ); ?>)</span></label>
					<input type="url" name="_block_url" value="<?php echo esc_attr( $btn_url ); ?>" placeholder="https://" />
				</div>
				<div class="depg-field">
					<label><?php esc_html_e( 'Open in', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<select name="_block_target">
						<option value="_self" <?php selected( $btn_target, '_self' ); ?>><?php esc_html_e( 'Same tab', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="_blank" <?php selected( $btn_target, '_blank' ); ?>><?php esc_html_e( 'New tab', 'dynamic-post-grid-elementor-addon' ); ?></option>
					</select>
				</div>
				<?php
				break;

			case 'price':
				$price_prefix = $settings['prefix'] ?? '';
				$price_suffix = $settings['suffix'] ?? '';
				?>
				<div class="depg-field-row">
					<div class="depg-field">
						<label><?php esc_html_e( 'Text before price', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="text" name="_block_prefix" value="<?php echo esc_attr( $price_prefix ); ?>" placeholder="<?php esc_attr_e( 'e.g. From:', 'dynamic-post-grid-elementor-addon' ); ?>" />
					</div>
					<div class="depg-field">
						<label><?php esc_html_e( 'Text after price', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="text" name="_block_suffix" value="<?php echo esc_attr( $price_suffix ); ?>" placeholder="<?php esc_attr_e( 'e.g. incl. VAT', 'dynamic-post-grid-elementor-addon' ); ?>" />
					</div>
				</div>
				<?php
				break;

			case 'rating':
				$show_count = ! empty( $settings['show_count'] );
				?>
				<div class="depg-field">
					<label class="depg-toggle"><input type="checkbox" name="_block_show_count" value="1" <?php checked( $show_count ); ?> /> <?php esc_html_e( 'Show review count', 'dynamic-post-grid-elementor-addon' ); ?></label>
				</div>
				<?php
				break;

			case 'custom_field':
				$field_key = $settings['key'] ?? '';
				$field_label = $settings['label'] ?? '';
				?>
				<div class="depg-field-row">
					<div class="depg-field">
						<label><?php esc_html_e( 'Meta Key', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="text" name="_block_key" value="<?php echo esc_attr( $field_key ); ?>" placeholder="<?php esc_attr_e( 'e.g. _price', 'dynamic-post-grid-elementor-addon' ); ?>" />
					</div>
					<div class="depg-field">
						<label><?php esc_html_e( 'Display Label', 'dynamic-post-grid-elementor-addon' ); ?> <span style="font-weight:400;color:var(--depg-text-muted);">(<?php esc_html_e( 'optional', 'dynamic-post-grid-elementor-addon' ); ?>)</span></label>
						<input type="text" name="_block_label" value="<?php echo esc_attr( $field_label ); ?>" placeholder="<?php esc_attr_e( 'e.g. Price:', 'dynamic-post-grid-elementor-addon' ); ?>" />
					</div>
				</div>
				<?php
				break;
		}
	}

	public function save_meta_box_data( $post_id ) {
		if ( ! isset( $_POST['depg_sc_nonce'] ) || ! wp_verify_nonce( $_POST['depg_sc_nonce'], 'depg_sc_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['depg_sc'] ) ) {
			return;
		}

		$data = wp_unslash( $_POST['depg_sc'] );

		$categories = $data['categories'] ?? [];
		if ( is_array( $categories ) ) {
			$categories = array_map( 'absint', $categories );
			$categories = array_filter( $categories );
		}

		$settings = [
			'post_type'     => sanitize_key( $data['post_type'] ?? 'post' ),
			'layout_mode'   => in_array( $data['layout_mode'] ?? '', [ 'grid', 'masonry', 'list', 'slider' ], true ) ? sanitize_key( $data['layout_mode'] ) : 'grid',
			'columns'       => absint( $data['columns'] ?? 3 ),
			'per_page'      => intval( $data['per_page'] ?? 6 ),
			'orderby'       => sanitize_key( $data['orderby'] ?? 'date' ),
			'order'         => strtoupper( $data['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC',
			'categories'    => $categories,
			'show_filter'   => ! empty( $data['show_filter'] ) ? '1' : '',
			'pagination_mode' => in_array( $data['pagination_mode'] ?? '', [ 'none', 'button', 'infinite' ], true ) ? sanitize_key( $data['pagination_mode'] ) : 'none',
			'show_load_more' => ( $data['pagination_mode'] ?? '' ) === 'button' ? '1' : '',
			'infinite_scroll_threshold' => max( 50, min( 1000, absint( $data['infinite_scroll_threshold'] ?? 200 ) ) ),
			'exclude'       => sanitize_text_field( $data['exclude'] ?? '' ),
			'offset'        => absint( $data['offset'] ?? 0 ),
			'ignore_sticky_posts' => ! empty( $data['ignore_sticky_posts'] ) ? '1' : '',
			'post_parent'   => absint( $data['post_parent'] ?? 0 ),
			'meta_query_list' => [],
			'slider_settings' => [],
			'blocks'        => [],
		];

		$raw_slider = $data['slider_settings'] ?? [];
		if ( is_array( $raw_slider ) ) {
			$settings['slider_settings'] = [
				'slides_per_view' => in_array( absint( $raw_slider['slides_per_view'] ?? 1 ), [ 1, 2, 3, 4 ] ) ? absint( $raw_slider['slides_per_view'] ) : 1,
				'autoplay'        => ! empty( $raw_slider['autoplay'] ),
				'autoplay_speed'  => max( 500, absint( $raw_slider['autoplay_speed'] ?? 3000 ) ),
				'loop'            => ! empty( $raw_slider['loop'] ),
				'arrows'          => ! empty( $raw_slider['arrows'] ),
				'dots'            => ! empty( $raw_slider['dots'] ),
			];
		}

		$meta_query_list = $data['meta_query_list'] ?? [];
		if ( is_array( $meta_query_list ) ) {
			$clean_mq = [];
			foreach ( $meta_query_list as $mq ) {
				$key = sanitize_key( $mq['meta_key'] ?? '' );
				$val = sanitize_text_field( $mq['meta_value'] ?? '' );
				$cmp = in_array( $mq['meta_compare'] ?? '', [ '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'EXISTS', 'NOT EXISTS' ], true ) ? $mq['meta_compare'] : '=';
				$type = sanitize_key( $mq['meta_type'] ?? 'CHAR' );
				if ( $key !== '' ) {
					$clean_mq[] = [
						'meta_key'      => $key,
						'meta_value'    => $val,
						'meta_compare'  => $cmp,
						'meta_type'     => $type,
					];
				}
			}
			$settings['meta_query_list'] = $clean_mq;
		}

		// Taxonomy query (advanced repeater).
		$tax_query_list = $data['tax_query_list'] ?? [];
		if ( is_array( $tax_query_list ) ) {
			$clean_tq = [];
			foreach ( $tax_query_list as $tq ) {
				$tax = sanitize_key( $tq['taxonomy'] ?? '' );
				$terms = sanitize_text_field( $tq['terms'] ?? '' );
				$field = in_array( $tq['field'] ?? '', [ 'term_id', 'slug', 'name' ], true ) ? $tq['field'] : 'term_id';
				$compare = in_array( $tq['compare'] ?? '', [ 'IN', 'NOT IN', 'AND', 'EXISTS', 'NOT EXISTS' ], true ) ? $tq['compare'] : 'IN';
				if ( $tax !== '' && $terms !== '' ) {
					$clean_tq[] = [
						'taxonomy' => $tax,
						'terms'    => $terms,
						'field'    => $field,
						'compare'  => $compare,
					];
				}
			}
			$settings['tax_query_list'] = $clean_tq;
		}
		$settings['tax_query_relation'] = in_array( $data['tax_query_relation'] ?? 'AND', [ 'AND', 'OR' ], true ) ? $data['tax_query_relation'] : 'AND';

		// Date query.
		$raw_dq = $data['date_query'] ?? [];
		if ( is_array( $raw_dq ) ) {
			$dq = [];
			if ( ! empty( $raw_dq['after'] ) ) {
				$dq['after'] = sanitize_text_field( $raw_dq['after'] );
			}
			if ( ! empty( $raw_dq['before'] ) ) {
				$dq['before'] = sanitize_text_field( $raw_dq['before'] );
			}
			$year = absint( $raw_dq['year'] ?? 0 );
			if ( $year > 0 ) {
				$dq['year'] = $year;
			}
			$month = absint( $raw_dq['month'] ?? 0 );
			if ( $month > 0 && $month <= 12 ) {
				$dq['month'] = $month;
			}
			$day = absint( $raw_dq['day'] ?? 0 );
			if ( $day > 0 && $day <= 31 ) {
				$dq['day'] = $day;
			}
			$settings['date_query'] = $dq;
		}

		$settings['author'] = sanitize_text_field( $data['author'] ?? '' );
		$settings['include'] = sanitize_text_field( $data['include'] ?? '' );
		$settings['search'] = sanitize_text_field( $data['search'] ?? '' );
		$settings['post_status'] = in_array( $data['post_status'] ?? 'publish', [ 'publish', 'pending', 'draft', 'private' ], true ) ? $data['post_status'] : 'publish';
		$settings['has_password'] = ! empty( $data['has_password'] ) ? '1' : '';

		$blocks_json = $data['blocks_json'] ?? '';
		if ( ! empty( $blocks_json ) ) {
			$blocks = json_decode( $blocks_json, true );
			if ( is_array( $blocks ) ) {
				$settings['blocks'] = array_map( [ $this, 'sanitize_block' ], $blocks );
			}
		}

		update_post_meta( $post_id, '_depg_sc_settings', $settings );
	}

	private function sanitize_block( $block ) {
		$type = sanitize_key( $block['type'] ?? '' );
		$raw_settings = $block['settings'] ?? [];

		$defaults = [
			'thumbnail' => [ 'size' => 'medium', 'disable_link' => false ],
			'title'     => [ 'tag' => 'h3', 'disable_link' => false ],
			'meta'      => [ 'items' => [ 'date' ], 'hide_icons' => false ],
			'excerpt'   => [ 'length' => 25 ],
			'readmore'  => [ 'text' => 'Read More' ],
			'terms'     => [ 'taxonomy' => '', 'limit' => 0, 'separator' => ', ' ],
			'divider'   => [],
			'spacer'    => [ 'height' => 20 ],
			'custom_html' => [ 'content' => '' ],
			'button'    => [ 'text' => 'Click Here', 'url' => '', 'target' => '_self' ],
			'price'     => [ 'prefix' => '', 'suffix' => '' ],
			'rating'    => [ 'show_count' => false ],
			'custom_field' => [ 'key' => '', 'label' => '' ],
		];

		$allowed = $defaults[ $type ] ?? [];
		$settings = [];

		switch ( $type ) {
			case 'thumbnail':
				$settings['size'] = in_array( $raw_settings['size'] ?? '', [ 'thumbnail', 'medium', 'large', 'full' ] ) ? $raw_settings['size'] : 'medium';
				$settings['disable_link'] = ! empty( $raw_settings['disable_link'] );
				$allowed_effects = [ '', 'zoom', 'zoom-out', 'grayscale', 'blur', 'brightness', 'overlay-fade', 'overlay-slide-up', 'overlay-slide-left', 'overlay-scale', 'border-draw' ];
				$settings['hover_effect'] = in_array( $raw_settings['hover_effect'] ?? '', $allowed_effects ) ? $raw_settings['hover_effect'] : '';
				break;

			case 'title':
				$settings['tag'] = in_array( $raw_settings['tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ] ) ? $raw_settings['tag'] : 'h3';
				$settings['disable_link'] = ! empty( $raw_settings['disable_link'] );
				break;

			case 'meta':
				$items = $raw_settings['items'] ?? [];
				$allowed_items = [ 'author', 'date', 'comments' ];
				$settings['items'] = array_intersect( $items, $allowed_items );
				if ( empty( $settings['items'] ) ) {
					$settings['items'] = [ 'date' ];
				}
				$settings['hide_icons'] = ! empty( $raw_settings['hide_icons'] );
				break;

			case 'excerpt':
				$settings['length'] = absint( $raw_settings['length'] ?? 25 );
				break;

			case 'readmore':
				$settings['text'] = sanitize_text_field( $raw_settings['text'] ?? 'Read More' );
				break;

			case 'terms':
				$settings['taxonomy'] = sanitize_key( $raw_settings['taxonomy'] ?? '' );
				$settings['limit'] = absint( $raw_settings['limit'] ?? 0 );
				$settings['separator'] = sanitize_text_field( $raw_settings['separator'] ?? ', ' );
				break;

			case 'spacer':
				$settings['height'] = absint( $raw_settings['height'] ?? 20 );
				break;

			case 'custom_html':
				$settings['content'] = wp_kses_post( $raw_settings['content'] ?? '' );
				break;

			case 'button':
				$settings['text'] = sanitize_text_field( $raw_settings['text'] ?? 'Click Here' );
				$settings['url'] = esc_url_raw( $raw_settings['url'] ?? '' );
				$settings['target'] = in_array( $raw_settings['target'] ?? '', [ '_self', '_blank' ] ) ? $raw_settings['target'] : '_self';
				break;

			case 'price':
				$settings['prefix'] = sanitize_text_field( $raw_settings['prefix'] ?? '' );
				$settings['suffix'] = sanitize_text_field( $raw_settings['suffix'] ?? '' );
				break;

			case 'rating':
				$settings['show_count'] = ! empty( $raw_settings['show_count'] );
				break;

			case 'custom_field':
				$settings['key'] = sanitize_key( $raw_settings['key'] ?? '' );
				$settings['label'] = sanitize_text_field( $raw_settings['label'] ?? '' );
				break;

			case 'divider':
				break;
		}

		return [ 'type' => $type, 'settings' => $settings ];
	}

	private function get_builtin_presets() {
		return [
			'full-card' => [
				'label'  => __( 'Full Card', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'author', 'date', 'comments' ] ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 25 ] ],
					[ 'type' => 'readmore', 'settings' => [ 'text' => 'Read More' ] ],
				],
			],
			'minimal' => [
				'label'  => __( 'Minimal', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 20 ] ],
				],
			],
			'thumbnail-title' => [
				'label'  => __( 'Thumbnail + Title', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
				],
			],
			'card-terms' => [
				'label'  => __( 'Card with Terms', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
					[ 'type' => 'terms', 'settings' => [ 'limit' => 3, 'separator' => ' · ' ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 20 ] ],
					[ 'type' => 'readmore', 'settings' => [ 'text' => 'Continue Reading' ] ],
				],
			],
			'title-only' => [
				'label'  => __( 'Title List', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'divider', 'settings' => [] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date' ] ] ],
				],
			],
			'large-image' => [
				'label'  => __( 'Large Image Focus', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'large', 'disable_link' => true ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h2' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'date', 'author' ], 'hide_icons' => true ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 30 ] ],
					[ 'type' => 'divider', 'settings' => [] ],
					[ 'type' => 'readmore', 'settings' => [ 'text' => 'Read Full Post' ] ],
				],
			],
			'meta-card' => [
				'label'  => __( 'Meta Rich', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'terms', 'settings' => [ 'limit' => 5, 'separator' => ' ' ] ],
					[ 'type' => 'title', 'settings' => [ 'tag' => 'h3' ] ],
					[ 'type' => 'meta', 'settings' => [ 'items' => [ 'author', 'date', 'comments' ] ] ],
					[ 'type' => 'excerpt', 'settings' => [ 'length' => 15 ] ],
					[ 'type' => 'readmore', 'settings' => [ 'text' => 'Read More' ] ],
				],
			],
			'thumbnail-only' => [
				'label'  => __( 'Thumbnail Only', 'dynamic-post-grid-elementor-addon' ),
				'blocks' => [
					[ 'type' => 'thumbnail', 'settings' => [ 'size' => 'medium' ] ],
				],
			],
		];
	}

	public function handle_save_user_preset() {
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'depg_presets_nonce' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Forbidden' );
		}

		$label  = sanitize_text_field( $_POST['label'] ?? '' );
		$blocks = json_decode( wp_unslash( $_POST['blocks'] ?? '[]' ), true );

		if ( empty( $label ) || empty( $blocks ) ) {
			wp_send_json_error( 'Missing label or blocks' );
		}

		$blocks = array_map( [ $this, 'sanitize_block' ], $blocks );
		$presets = get_option( 'depg_user_presets', [] );
		$key = 'up_' . sanitize_key( str_replace( ' ', '_', $label ) ) . '_' . uniqid();

		$presets[ $key ] = [
			'label'  => $label,
			'blocks' => $blocks,
		];

		update_option( 'depg_user_presets', $presets );
		wp_send_json_success( [ 'key' => $key, 'presets' => $presets ] );
	}

	public function handle_delete_user_preset() {
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'depg_presets_nonce' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Forbidden' );
		}

		$key = sanitize_key( $_POST['key'] ?? '' );
		$presets = get_option( 'depg_user_presets', [] );

		if ( isset( $presets[ $key ] ) ) {
			unset( $presets[ $key ] );
			update_option( 'depg_user_presets', $presets );
			wp_send_json_success( [ 'presets' => $presets ] );
		}

		wp_send_json_error( 'Preset not found' );
	}

	public function set_custom_columns( $columns ) {
		$columns['depg_shortcode'] = __( 'Shortcode', 'dynamic-post-grid-elementor-addon' );
		$columns['depg_blocks']    = __( 'Layout Blocks', 'dynamic-post-grid-elementor-addon' );
		$columns['depg_post_type'] = __( 'Post Type', 'dynamic-post-grid-elementor-addon' );
		return $columns;
	}

	public function render_custom_columns( $column, $post_id ) {
		$settings = get_post_meta( $post_id, '_depg_sc_settings', true );
		switch ( $column ) {
			case 'depg_shortcode':
				$code = '[depg_grid id="' . esc_attr( $post_id ) . '"]';
				echo '<code style="font-size:12px;background:#f0f0f1;padding:2px 6px;border-radius:3px;">' . esc_html( $code ) . '</code>';
				echo ' <button type="button" class="button button-small depg-copy-sc" data-code="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'dynamic-post-grid-elementor-addon' ) . '</button>';
				break;
			case 'depg_blocks':
				$blocks = $settings['blocks'] ?? [];
				$count = count( $blocks );
				$types = [];
				foreach ( $blocks as $b ) {
					$types[] = $b['type'] ?? '?';
				}
				echo esc_html( $count ) . ' (' . esc_html( implode( ', ', $types ) ) . ')';
				break;
			case 'depg_post_type':
				echo esc_html( $settings['post_type'] ?? 'post' );
				break;
		}
	}

	public function render_help_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Grid Shortcode Builder - Help', 'dynamic-post-grid-elementor-addon' ); ?></h1>
			<div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;max-width:800px;">
				<h2><?php esc_html_e( 'How to use', 'dynamic-post-grid-elementor-addon' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Go to "Grid Shortcodes" → "Add New"', 'dynamic-post-grid-elementor-addon' ); ?></li>
					<li><?php esc_html_e( 'Enter a title for your grid (e.g., "Latest Blog Posts")', 'dynamic-post-grid-elementor-addon' ); ?></li>
					<li><?php esc_html_e( 'Configure the grid settings (post type, layout, columns, etc.)', 'dynamic-post-grid-elementor-addon' ); ?></li>
					<li><?php esc_html_e( 'Publish the shortcode', 'dynamic-post-grid-elementor-addon' ); ?></li>
					<li><?php esc_html_e( 'Copy the shortcode and paste it into any post, page, or widget', 'dynamic-post-grid-elementor-addon' ); ?></li>
				</ol>

				<h2><?php esc_html_e( 'Available Attributes', 'dynamic-post-grid-elementor-addon' ); ?></h2>
				<p><?php esc_html_e( 'You can override any setting when using the shortcode:', 'dynamic-post-grid-elementor-addon' ); ?></p>
				<pre style="background:#f0f0f1;padding:12px;border-radius:3px;">[depg_grid id="123" layout_mode="masonry" columns="2" per_page="12" filter="yes" load_more="yes"]</pre>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Attribute', 'dynamic-post-grid-elementor-addon' ); ?></th><th><?php esc_html_e( 'Description', 'dynamic-post-grid-elementor-addon' ); ?></th></tr></thead>
					<tbody>
						<tr><td><code>id</code></td><td><?php esc_html_e( 'Shortcode ID (required)', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>layout_mode</code></td><td><?php esc_html_e( 'grid, masonry, or list', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>columns</code></td><td><?php esc_html_e( '1-4', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>per_page</code></td><td><?php esc_html_e( 'Posts per page, -1 for all', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>orderby</code></td><td><?php esc_html_e( 'date, title, ID, modified, rand, menu_order', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>order</code></td><td><?php esc_html_e( 'ASC or DESC', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>filter</code></td><td><?php esc_html_e( 'yes, 1, or true to show category filter buttons', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>filter_tax</code></td><td><?php esc_html_e( 'Taxonomy slug for filter buttons (auto-detected if empty)', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>filter_style</code></td><td><?php esc_html_e( 'buttons or dropdown', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>load_more</code></td><td><?php esc_html_e( 'yes, 1, or true to show Load More button', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>pagination</code></td><td><?php esc_html_e( 'none, numbers, button, or infinite', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	private function get_post_types() {
		$types = [ 'post' => 'Post', 'page' => 'Page' ];
		if ( class_exists( 'WooCommerce' ) ) {
			$types['product'] = 'Product';
		}
		$cpts = get_post_types( [ 'public' => true, '_builtin' => false ], 'objects' );
		foreach ( $cpts as $cpt ) {
			if ( 'product' === $cpt->name ) continue;
			$types[ $cpt->name ] = $cpt->label;
		}
		return $types;
	}

	public function maybe_show_review_notice() {
		if ( get_option( 'depg_review_dismissed' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'depg_sc' !== $screen->post_type ) {
			return;
		}

		$created_count = wp_count_posts( 'depg_sc' );
		if ( ! isset( $created_count->publish ) || $created_count->publish < 3 ) {
			return;
		}

		$review_url = 'https://wordpress.org/support/plugin/dynamic-post-grid-elementor-addon/reviews/#new-post';

		printf(
			'<div class="notice notice-info is-dismissible" style="border-left-color:#2271b1;">'
			. '<p><strong>%1$s</strong> %2$s</p>'
			. '<p>%3$s <a href="%4$s" target="_blank" rel="noopener noreferrer">%5$s</a> %6$s</p>'
			. '</div>',
			esc_html__( 'Enjoying Dynamic Post Grid?', 'dynamic-post-grid-elementor-addon' ),
			esc_html__( 'You\'ve created several grids already — thank you for using the plugin!', 'dynamic-post-grid-elementor-addon' ),
			esc_html__( 'A 5-star review on WordPress.org helps us grow and keep improving the plugin.', 'dynamic-post-grid-elementor-addon' ),
			esc_url( $review_url ),
			esc_html__( 'Leave a Review', 'dynamic-post-grid-elementor-addon' ),
			'<button type="button" class="notice-dismiss" style="background:none;border:none;cursor:pointer;margin-left:12px;font-size:13px;color:#2271b1;" onclick="jQuery.post(ajaxurl,{action:\'depg_dismiss_review\'},function(){jQuery(this).closest(\'.notice\').remove();}.bind(this))">' . esc_html__( 'Dismiss', 'dynamic-post-grid-elementor-addon' ) . '</button>'
		);
	}

	public function handle_dismiss_review() {
		check_ajax_referer( 'depg_presets_nonce' );
		update_option( 'depg_review_dismissed', true );
		wp_send_json_success();
	}
}
