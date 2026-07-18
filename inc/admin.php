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
		add_action( 'init', [ $this, 'register_shortcode_cpt' ] );
		add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_action( 'add_meta_boxes', [ $this, 'register_meta_boxes' ] );
		add_action( 'save_post', [ $this, 'save_meta_box_data' ] );
		add_filter( 'manage_depg_sc_posts_columns', [ $this, 'set_custom_columns' ] );
		add_action( 'manage_depg_sc_posts_custom_column', [ $this, 'render_custom_columns' ], 10, 2 );
		add_action( 'wp_ajax_depg_save_preset', [ $this, 'handle_save_user_preset' ] );
		add_action( 'wp_ajax_depg_delete_preset', [ $this, 'handle_delete_user_preset' ] );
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
			] );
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
			'post_type'     => 'post',
			'columns'       => '3',
			'per_page'      => '6',
			'orderby'       => 'date',
			'order'         => 'DESC',
			'categories'    => '',
			'show_filter'   => '',
			'show_load_more'=> '',
			'blocks'        => [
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
			<div class="depg-sc-settings">
				<h3><?php esc_html_e( 'Post Query', 'dynamic-post-grid-elementor-addon' ); ?></h3>
				<div class="depg-form-grid">
					<div class="depg-field">
						<label for="depg_sc_post_type"><?php esc_html_e( 'Post Type', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<select id="depg_sc_post_type" name="depg_sc[post_type]" class="regular-text">
							<?php foreach ( $this->get_post_types() as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['post_type'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="depg-field depg-field-sm">
						<label for="depg_sc_columns"><?php esc_html_e( 'Columns', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<select id="depg_sc_columns" name="depg_sc[columns]">
							<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
								<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $settings['columns'], $i ); ?>><?php echo esc_html( $i ); ?></option>
							<?php endfor; ?>
						</select>
					</div>

					<div class="depg-field depg-field-sm">
						<label for="depg_sc_per_page"><?php esc_html_e( 'Posts Per Page', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<input type="number" id="depg_sc_per_page" name="depg_sc[per_page]" value="<?php echo esc_attr( $settings['per_page'] ); ?>" class="small-text" min="-1" />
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

					<div class="depg-field depg-field-full">
						<label><?php esc_html_e( 'Frontend Filters', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<label class="depg-toggle"><input type="checkbox" name="depg_sc[show_filter]" value="1" <?php checked( ! empty( $settings['show_filter'] ) ); ?> /> <?php esc_html_e( 'Show category filter buttons', 'dynamic-post-grid-elementor-addon' ); ?></label>
						<label class="depg-toggle"><input type="checkbox" name="depg_sc[show_load_more]" value="1" <?php checked( ! empty( $settings['show_load_more'] ) ); ?> /> <?php esc_html_e( 'Show Load More button', 'dynamic-post-grid-elementor-addon' ); ?></label>
					</div>
				</div>
			</div>

			<div class="depg-sc-presets">
				<h3><?php esc_html_e( 'Style Presets', 'dynamic-post-grid-elementor-addon' ); ?></h3>
				<div class="depg-preset-controls">
					<select id="depg-preset-select" class="regular-text">
						<option value=""><?php esc_html_e( '— Select a preset —', 'dynamic-post-grid-elementor-addon' ); ?></option>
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
					<button type="button" class="button" id="depg-load-preset"><?php esc_html_e( 'Load', 'dynamic-post-grid-elementor-addon' ); ?></button>
					<button type="button" class="button" id="depg-reset-default"><?php esc_html_e( 'Reset to Default', 'dynamic-post-grid-elementor-addon' ); ?></button>
					<button type="button" class="button" id="depg-save-preset-btn"><?php esc_html_e( 'Save Current as Preset', 'dynamic-post-grid-elementor-addon' ); ?></button>
				</div>
				<div id="depg-save-preset-form" style="display:none;margin-top:8px;">
					<input type="text" id="depg-preset-name" placeholder="<?php esc_attr_e( 'Preset name…', 'dynamic-post-grid-elementor-addon' ); ?>" class="regular-text" />
					<button type="button" class="button button-primary" id="depg-save-preset-confirm"><?php esc_html_e( 'Save', 'dynamic-post-grid-elementor-addon' ); ?></button>
					<button type="button" class="button" id="depg-save-preset-cancel"><?php esc_html_e( 'Cancel', 'dynamic-post-grid-elementor-addon' ); ?></button>
				</div>
			</div>

			<div class="depg-sc-layout-builder">
				<h3><?php esc_html_e( 'Layout Builder', 'dynamic-post-grid-elementor-addon' ); ?>
					<span class="depg-block-count"><?php echo count( $blocks ); ?> <?php esc_html_e( 'blocks', 'dynamic-post-grid-elementor-addon' ); ?></span>
				</h3>
				<p class="description"><?php esc_html_e( 'Drag blocks from the left panel to build your layout. Drag to reorder.', 'dynamic-post-grid-elementor-addon' ); ?></p>

				<div class="depg-layout-builder-wrap">
					<div class="depg-available-blocks">
						<h4><?php esc_html_e( 'Available Blocks', 'dynamic-post-grid-elementor-addon' ); ?></h4>
						<div class="depg-block-palette">
							<div class="depg-palette-block" data-type="thumbnail"><?php esc_html_e( 'Featured Image', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="title"><?php esc_html_e( 'Title', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="meta"><?php esc_html_e( 'Meta', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="excerpt"><?php esc_html_e( 'Excerpt', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="readmore"><?php esc_html_e( 'Read More', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="terms"><?php esc_html_e( 'Terms', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="divider"><?php esc_html_e( 'Divider', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="spacer"><?php esc_html_e( 'Spacer', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="custom_html"><?php esc_html_e( 'Custom HTML', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="button"><?php esc_html_e( 'Button', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="price"><?php esc_html_e( 'Price', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="rating"><?php esc_html_e( 'Rating', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="custom_field"><?php esc_html_e( 'Custom Field', 'dynamic-post-grid-elementor-addon' ); ?></div>
							<div class="depg-palette-block" data-type="slider"><?php esc_html_e( 'Slider', 'dynamic-post-grid-elementor-addon' ); ?></div>
						</div>
					</div>

					<div class="depg-block-canvas">
						<div id="depg-block-list" class="depg-block-list">
							<?php if ( empty( $blocks ) ) : ?>
								<div class="depg-block-empty"><?php esc_html_e( 'Drag blocks here to build your layout.', 'dynamic-post-grid-elementor-addon' ); ?></div>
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

		<div class="depg-sc-shortcode-preview">
			<h3><?php esc_html_e( 'Shortcode', 'dynamic-post-grid-elementor-addon' ); ?></h3>
			<div class="depg-sc-code-wrap">
				<code id="depg-sc-code">[depg_grid id="<?php echo esc_attr( $post->ID ); ?>"]</code>
				<button type="button" class="button button-primary depg-copy-sc" data-code="[depg_grid id=&quot;<?php echo esc_attr( $post->ID ); ?>&quot;]"><?php esc_html_e( 'Copy Shortcode', 'dynamic-post-grid-elementor-addon' ); ?></button>
			</div>
		</div>

		<script type="text/html" id="tmpl-depg-block">
			<div class="depg-block" data-type="{{ data.type }}">
				<div class="depg-block-header">
					<span class="depg-block-drag dashicons dashicons-menu"></span>
					<span class="depg-block-icon dashicons dashicons-{{ data.icon }}"></span>
					<span class="depg-block-label">{{ data.label }}</span>
					<span class="depg-block-actions">
						<button type="button" class="button depg-block-settings-btn" title="<?php esc_attr_e( 'Settings', 'dynamic-post-grid-elementor-addon' ); ?>"><?php esc_html_e( 'Settings', 'dynamic-post-grid-elementor-addon' ); ?></button>
						<button type="button" class="button depg-block-remove" title="<?php esc_attr_e( 'Remove', 'dynamic-post-grid-elementor-addon' ); ?>">&times;</button>
					</span>
				</div>
				<div class="depg-block-settings" style="display:none;">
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
					<button type="button" class="button depg-block-settings-btn"><?php esc_html_e( 'Settings', 'dynamic-post-grid-elementor-addon' ); ?></button>
					<button type="button" class="button depg-block-remove">&times;</button>
				</span>
			</div>
			<div class="depg-block-settings" style="display:none;">
				<?php $this->render_block_settings( $type, $s ); ?>
			</div>
		</div>
		<?php
	}

	private function render_block_settings( $type, $settings = [] ) {
		switch ( $type ) {
			case 'thumbnail':
				?>
				<label><?php esc_html_e( 'Image Size', 'dynamic-post-grid-elementor-addon' ); ?>
					<select name="_block_size">
						<option value="thumbnail" <?php selected( $settings['size'] ?? '', 'thumbnail' ); ?>><?php esc_html_e( 'Thumbnail', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="medium" <?php selected( $settings['size'] ?? '', 'medium' ); ?>><?php esc_html_e( 'Medium', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="large" <?php selected( $settings['size'] ?? '', 'large' ); ?>><?php esc_html_e( 'Large', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="full" <?php selected( $settings['size'] ?? '', 'full' ); ?>><?php esc_html_e( 'Full', 'dynamic-post-grid-elementor-addon' ); ?></option>
					</select>
				</label>
				<label><input type="checkbox" name="_block_disable_link" value="1" <?php checked( ! empty( $settings['disable_link'] ) ); ?> /> <?php esc_html_e( 'Disable link to post', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<?php
				break;

			case 'title':
				?>
				<label><?php esc_html_e( 'HTML Tag', 'dynamic-post-grid-elementor-addon' ); ?>
					<select name="_block_tag">
						<?php foreach ( [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ] as $tag ) : ?>
							<option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $settings['tag'] ?? 'h3', $tag ); ?>><?php echo esc_html( $tag ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><input type="checkbox" name="_block_disable_link" value="1" <?php checked( ! empty( $settings['disable_link'] ) ); ?> /> <?php esc_html_e( 'Disable link to post', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<?php
				break;

			case 'meta':
				$items = $settings['items'] ?? [ 'date' ];
				?>
				<fieldset>
					<legend><?php esc_html_e( 'Meta Items', 'dynamic-post-grid-elementor-addon' ); ?></legend>
					<label><input type="checkbox" name="_block_meta_items[]" value="author" <?php echo in_array( 'author', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Author', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<label><input type="checkbox" name="_block_meta_items[]" value="date" <?php echo in_array( 'date', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Date', 'dynamic-post-grid-elementor-addon' ); ?></label>
					<label><input type="checkbox" name="_block_meta_items[]" value="comments" <?php echo in_array( 'comments', $items ) ? 'checked' : ''; ?> /> <?php esc_html_e( 'Comments', 'dynamic-post-grid-elementor-addon' ); ?></label>
				</fieldset>
				<label><input type="checkbox" name="_block_hide_icons" value="1" <?php checked( ! empty( $settings['hide_icons'] ) ); ?> /> <?php esc_html_e( 'Hide icons', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<?php
				break;

			case 'excerpt':
				?>
				<label><?php esc_html_e( 'Word Limit', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="number" name="_block_length" value="<?php echo esc_attr( $settings['length'] ?? 25 ); ?>" class="small-text" min="5" />
				</label>
				<?php
				break;

			case 'readmore':
				?>
				<label><?php esc_html_e( 'Button Text', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_text" value="<?php echo esc_attr( $settings['text'] ?? 'Read More' ); ?>" class="regular-text" />
				</label>
				<?php
				break;

			case 'terms':
				$tax = $settings['taxonomy'] ?? '';
				$separator = $settings['separator'] ?? ', ';
				$limit = $settings['limit'] ?? 0;
				?>
				<label><?php esc_html_e( 'Taxonomy', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_taxonomy" value="<?php echo esc_attr( $tax ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Leave empty to auto-detect', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</label>
				<label><?php esc_html_e( 'Limit', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="number" name="_block_limit" value="<?php echo esc_attr( $limit ); ?>" class="small-text" min="0" />
					<span class="description"><?php esc_html_e( '0 = all', 'dynamic-post-grid-elementor-addon' ); ?></span>
				</label>
				<label><?php esc_html_e( 'Separator', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_separator" value="<?php echo esc_attr( $separator ); ?>" class="small-text" />
				</label>
				<?php
				break;

			case 'spacer':
				$height = $settings['height'] ?? 20;
				?>
				<label><?php esc_html_e( 'Height (px)', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="number" name="_block_height" value="<?php echo esc_attr( $height ); ?>" class="small-text" min="1" />
				</label>
				<?php
				break;

			case 'custom_html':
				$content = $settings['content'] ?? '';
				?>
				<label><?php esc_html_e( 'HTML Content', 'dynamic-post-grid-elementor-addon' ); ?>
					<textarea name="_block_content" rows="4" class="large-text"><?php echo esc_textarea( $content ); ?></textarea>
				</label>
				<?php
				break;

			case 'button':
				$btn_text = $settings['text'] ?? 'Click Here';
				$btn_url = $settings['url'] ?? '';
				$btn_target = $settings['target'] ?? '_self';
				?>
				<label><?php esc_html_e( 'Button Text', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_text" value="<?php echo esc_attr( $btn_text ); ?>" class="regular-text" />
				</label>
				<label><?php esc_html_e( 'Custom URL (leave empty to link to post)', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="url" name="_block_url" value="<?php echo esc_attr( $btn_url ); ?>" class="regular-text" placeholder="https://" />
				</label>
				<label><?php esc_html_e( 'Open in', 'dynamic-post-grid-elementor-addon' ); ?>
					<select name="_block_target">
						<option value="_self" <?php selected( $btn_target, '_self' ); ?>><?php esc_html_e( 'Same tab', 'dynamic-post-grid-elementor-addon' ); ?></option>
						<option value="_blank" <?php selected( $btn_target, '_blank' ); ?>><?php esc_html_e( 'New tab', 'dynamic-post-grid-elementor-addon' ); ?></option>
					</select>
				</label>
				<?php
				break;

			case 'price':
				$price_prefix = $settings['prefix'] ?? '';
				$price_suffix = $settings['suffix'] ?? '';
				?>
				<label><?php esc_html_e( 'Text before price', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_prefix" value="<?php echo esc_attr( $price_prefix ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. From:', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</label>
				<label><?php esc_html_e( 'Text after price', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_suffix" value="<?php echo esc_attr( $price_suffix ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. incl. VAT', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</label>
				<?php
				break;

			case 'rating':
				$show_count = ! empty( $settings['show_count'] );
				?>
				<label><input type="checkbox" name="_block_show_count" value="1" <?php checked( $show_count ); ?> /> <?php esc_html_e( 'Show review count', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<?php
				break;

			case 'custom_field':
				$field_key = $settings['key'] ?? '';
				$field_label = $settings['label'] ?? '';
				?>
				<label><?php esc_html_e( 'Meta Key', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_key" value="<?php echo esc_attr( $field_key ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. _price', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</label>
				<label><?php esc_html_e( 'Display Label (optional)', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="text" name="_block_label" value="<?php echo esc_attr( $field_label ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Price:', 'dynamic-post-grid-elementor-addon' ); ?>" />
				</label>
				<?php
				break;

			case 'slider':
				$slides = $settings['slides_per_view'] ?? 1;
				$autoplay = ! empty( $settings['autoplay'] );
				$autoplay_speed = $settings['autoplay_speed'] ?? 3000;
				$loop = ! empty( $settings['loop'] );
				$arrows = ! empty( $settings['arrows'] );
				$dots = ! empty( $settings['dots'] );
				?>
				<p style="color:#50575e;font-size:12px;margin:0 0 8px;"><?php esc_html_e( 'Add this block to turn the layout into a carousel slider. Drag it to the top of the block list for best results.', 'dynamic-post-grid-elementor-addon' ); ?></p>
				<label><?php esc_html_e( 'Slides per view', 'dynamic-post-grid-elementor-addon' ); ?>
					<select name="_block_slides_per_view">
						<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $slides, $i ); ?>><?php echo esc_html( $i ); ?></option>
						<?php endfor; ?>
					</select>
				</label>
				<label><input type="checkbox" name="_block_autoplay" value="1" <?php checked( $autoplay ); ?> /> <?php esc_html_e( 'Auto-play', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<label><?php esc_html_e( 'Auto-play speed (ms)', 'dynamic-post-grid-elementor-addon' ); ?>
					<input type="number" name="_block_autoplay_speed" value="<?php echo esc_attr( $autoplay_speed ); ?>" class="small-text" min="500" step="500" />
				</label>
				<label><input type="checkbox" name="_block_loop" value="1" <?php checked( $loop ); ?> /> <?php esc_html_e( 'Loop (infinite scroll)', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<label><input type="checkbox" name="_block_arrows" value="1" <?php checked( $arrows ); ?> /> <?php esc_html_e( 'Navigation arrows', 'dynamic-post-grid-elementor-addon' ); ?></label>
				<label><input type="checkbox" name="_block_dots" value="1" <?php checked( $dots ); ?> /> <?php esc_html_e( 'Pagination dots', 'dynamic-post-grid-elementor-addon' ); ?></label>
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
			'columns'       => absint( $data['columns'] ?? 3 ),
			'per_page'      => intval( $data['per_page'] ?? 6 ),
			'orderby'       => sanitize_key( $data['orderby'] ?? 'date' ),
			'order'         => strtoupper( $data['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC',
			'categories'    => $categories,
			'show_filter'   => ! empty( $data['show_filter'] ) ? '1' : '',
			'show_load_more'=> ! empty( $data['show_load_more'] ) ? '1' : '',
			'blocks'        => [],
		];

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
			'slider'    => [ 'slides_per_view' => 1, 'autoplay' => true, 'autoplay_speed' => 3000, 'loop' => true, 'arrows' => true, 'dots' => true ],
		];

		$allowed = $defaults[ $type ] ?? [];
		$settings = [];

		switch ( $type ) {
			case 'thumbnail':
				$settings['size'] = in_array( $raw_settings['size'] ?? '', [ 'thumbnail', 'medium', 'large', 'full' ] ) ? $raw_settings['size'] : 'medium';
				$settings['disable_link'] = ! empty( $raw_settings['disable_link'] );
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

			case 'slider':
				$settings['slides_per_view'] = absint( $raw_settings['slides_per_view'] ?? 1 );
				$settings['autoplay'] = ! empty( $raw_settings['autoplay'] );
				$settings['autoplay_speed'] = absint( $raw_settings['autoplay_speed'] ?? 3000 );
				$settings['loop'] = ! empty( $raw_settings['loop'] );
				$settings['arrows'] = ! empty( $raw_settings['arrows'] );
				$settings['dots'] = ! empty( $raw_settings['dots'] );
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
				<pre style="background:#f0f0f1;padding:12px;border-radius:3px;">[depg_grid id="123" layout="list" columns="2" per_page="12"]</pre>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Attribute', 'dynamic-post-grid-elementor-addon' ); ?></th><th><?php esc_html_e( 'Description', 'dynamic-post-grid-elementor-addon' ); ?></th></tr></thead>
					<tbody>
						<tr><td><code>id</code></td><td><?php esc_html_e( 'Shortcode ID (required)', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>layout</code></td><td><?php esc_html_e( 'grid, list, or slider', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>style</code></td><td><?php esc_html_e( '1-11 for grid, 1-4 for list/slider', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>columns</code></td><td><?php esc_html_e( '1-4', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
						<tr><td><code>per_page</code></td><td><?php esc_html_e( 'Posts per page, -1 for all', 'dynamic-post-grid-elementor-addon' ); ?></td></tr>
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
}
