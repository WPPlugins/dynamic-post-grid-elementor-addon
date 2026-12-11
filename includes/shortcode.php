<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class DEPG_Shortcode {

	private static $instance = null;

	/**
	 * Keep a query to what visitors may see: public post types and published posts
	 * (other statuses only for users who can edit others' posts). The number of posts is the
	 * grid owner's setting and is not changed here; the public REST route caps what a visitor
	 * can ask for.
	 *
	 * @param array $query_args WP_Query arguments.
	 * @return array
	 */
	public static function guard_query_args( $query_args ) {
		$types = isset( $query_args['post_type'] ) ? (array) $query_args['post_type'] : [ 'post' ];
		if ( in_array( 'any', $types, true ) ) {
			// "any" in WordPress also means "every searchable public type".
			$types = array_values( get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'names' ) );
		}
		$types = array_values( array_filter( $types, function ( $type ) {
			$obj = is_string( $type ) ? get_post_type_object( $type ) : null;
			return $obj && $obj->public && 'depg_sc' !== $type;
		} ) );
		// One type stays a plain string, as callers compare it with names like 'product'.
		$query_args['post_type'] = ! $types ? 'post' : ( 1 === count( $types ) ? $types[0] : $types );

		$status = isset( $query_args['post_status'] ) ? (array) $query_args['post_status'] : [ 'publish' ];
		if ( current_user_can( 'edit_others_posts' ) ) {
			$status = array_values( array_intersect( $status, [ 'publish', 'private', 'draft', 'pending', 'future' ] ) );
		} else {
			$status = [];
		}
		$query_args['post_status'] = $status ? $status : 'publish';

		return $query_args;
	}


	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register the Grid Shortcodes post type. It is registered on every request (not only in the admin) so the
	 * block editor can list the grids through the REST API; the REST answer is limited to editors.
	 */
	public static function register_post_type() {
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

		register_post_type( 'depg_sc', [
			'labels'                => $labels,
			'public'                => false,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'menu_icon'             => 'dashicons-editor-code',
			'menu_position'         => 25,
			'supports'              => [ 'title' ],
			'can_export'            => true,
			'show_in_rest'          => true,
			'rest_controller_class' => 'DEPG_REST_Layouts_Controller',
		] );
	}

	public function __construct() {
		add_action( 'init', [ __CLASS__, 'register_post_type' ] );
		add_shortcode( 'depg_grid', [ $this, 'render_shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
		add_action( 'wp_ajax_depg_filter_grid', [ $this, 'ajax_filter_grid' ] );
		add_action( 'wp_ajax_nopriv_depg_filter_grid', [ $this, 'ajax_filter_grid' ] );
	}

	/**
	 * Register the front-end assets. They are enqueued only on pages that render a grid
	 * (see enqueue_assets(), called from render_shortcode()).
	 */
	public function register_assets() {
		if ( wp_script_is( 'depg-filter', 'registered' ) ) {
			return;
		}
		if ( ! wp_style_is( 'depg-main', 'registered' ) ) {
			wp_register_style( 'depg-grid', DEPG_URL . '/assets/css/dwl-grid.css', [], DPGEA_VERSION );
			wp_register_style( 'depg-main', DEPG_URL . '/assets/css/main.css', [ 'depg-grid' ], DPGEA_VERSION );
		}
		wp_register_style( 'depg-sc-output', DEPG_URL . '/assets/css/shortcode-output.css', [ 'depg-main' ], DPGEA_VERSION );

		// Swiper is bundled with the plugin (MIT licence), not loaded from a CDN.
		wp_register_style( 'depg-swiper', DEPG_URL . '/assets/vendors/swiper/swiper-bundle.min.css', [], '11.2.6' );
		wp_register_script( 'depg-swiper', DEPG_URL . '/assets/vendors/swiper/swiper-bundle.min.js', [], '11.2.6', true );

		wp_register_script( 'depg-filter', DEPG_URL . '/assets/js/depg-filter.js', [ 'jquery' ], DPGEA_VERSION, true );
	}

	/**
	 * Load the assets a grid needs. Called when a grid is rendered, so pages without a grid load nothing.
	 *
	 * @param bool $slider True when the grid is a slider (needs Swiper).
	 */
	public function enqueue_assets( $slider = false ) {
		static $localized = false;
		// Block themes render the page content before wp_enqueue_scripts runs, so register here as well.
		$this->register_assets();
		wp_enqueue_style( 'depg-sc-output' );
		if ( $slider ) {
			wp_enqueue_style( 'depg-swiper' );
			wp_enqueue_script( 'depg-swiper' );
			// Swiper must load before the script that starts the sliders.
			$filter = wp_scripts()->query( 'depg-filter', 'registered' );
			if ( $filter && ! in_array( 'depg-swiper', $filter->deps, true ) ) {
				$filter->deps[] = 'depg-swiper';
			}
		}
		wp_enqueue_script( 'depg-filter' );
		if ( ! $localized ) {
			$localized = true;
			wp_localize_script( 'depg-filter', 'DEPG_FILTER', [
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'depg_filter_nonce' ),
			] );
		}
	}

	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( [
			'id'          => 0,
			'layout'      => '',
			'layout_mode' => '',
			'style'       => '',
			'columns'     => 0,
			'per_page'    => 0,
			'orderby'     => '',
			'order'       => '',
		'filter'      => '',
		'filter_tax'  => '',
		'filter_style' => '',
		'load_more'   => '',
		'pagination'  => '',
		'infinite_scroll' => '',
	], $atts, 'depg_grid' );

		$post_id = absint( $atts['id'] );
		// Only a published layout renders, as on the public REST route.
		if ( ! $post_id || 'depg_sc' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			$hint = current_user_can( 'edit_posts' )
				? ' <small>' . esc_html__( '(Only you can see this note: check the ID under Grid Shortcodes and make sure the grid is published.)', 'dynamic-post-grid-elementor-addon' ) . '</small>'
				: '';
			return '<p>' . esc_html__( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ) . $hint . '</p>';
		}

		$settings = get_post_meta( $post_id, '_depg_sc_settings', true );
		if ( ! $settings || empty( $settings['blocks'] ) ) {
			return '<p>' . esc_html__( 'No layout configured.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		}

		$post_type   = $atts['layout'] ? sanitize_key( $atts['layout'] ) : ( $settings['post_type'] ?? 'post' );
		$guarded     = self::guard_query_args( [ 'post_type' => $post_type ] );
		$post_type   = $guarded['post_type'];
		$layout_mode = $atts['layout_mode'] ? sanitize_key( $atts['layout_mode'] ) : ( $settings['layout_mode'] ?? 'grid' );
		$this->enqueue_assets( 'slider' === $layout_mode );
		$columns     = $atts['columns'] ? absint( $atts['columns'] ) : ( $settings['columns'] ?? 3 );
		$per_page    = $atts['per_page'] ? intval( $atts['per_page'] ) : ( $settings['per_page'] ?? 6 );
		$orderby     = $atts['orderby'] ? sanitize_key( $atts['orderby'] ) : ( $settings['orderby'] ?? 'date' );
		$order       = $atts['order'] ? strtoupper( $atts['order'] ) : ( $settings['order'] ?? 'DESC' );
		$blocks      = $settings['blocks'];
		$categories = $settings['categories'] ?? [];

		$slider_settings = null;
		$card_blocks = [];
		foreach ( $blocks as $block ) {
			if ( ( $block['type'] ?? '' ) === 'slider' ) {
				if ( is_null( $slider_settings ) ) {
					$slider_settings = $block['settings'] ?? [];
				}
			} else {
				$card_blocks[] = $block;
			}
		}
		if ( empty( $card_blocks ) ) {
			$card_blocks = $blocks;
		}

		if ( is_null( $slider_settings ) && 'slider' === $layout_mode && ! empty( $settings['slider_settings'] ) ) {
			$slider_settings = $settings['slider_settings'];
		}

		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

		$show_filters = $atts['filter'] !== '' ? in_array( $atts['filter'], [ 'yes', '1', 'true' ], true ) : ! empty( $settings['show_filter'] );

		$pagination_mode = $settings['pagination_mode'] ?? 'none';
		if ( $atts['load_more'] !== '' ) {
			$pagination_mode = in_array( $atts['load_more'], [ 'yes', '1', 'true' ], true ) ? 'button' : 'none';
		}
		if ( $atts['infinite_scroll'] !== '' ) {
			$pagination_mode = in_array( $atts['infinite_scroll'], [ 'yes', '1', 'true' ], true ) ? 'infinite' : 'none';
		}
		$pagination_mode = $slider_settings ? 'none' : $pagination_mode;
		$show_load_more = $pagination_mode === 'button';
		$infinite_scroll = $pagination_mode === 'infinite';
		$infinite_threshold = absint( $settings['infinite_scroll_threshold'] ?? 200 );

		$filter_tax = $atts['filter_tax'] ? sanitize_key( $atts['filter_tax'] ) : '';
		if ( $show_filters && ! $filter_tax ) {
			$post_taxonomies = get_object_taxonomies( $post_type, 'names' );
			$filter_tax = ! empty( $post_taxonomies ) ? $post_taxonomies[0] : 'category';
		}

		$filter_style = $atts['filter_style'] ? sanitize_key( $atts['filter_style'] ) : ( $settings['filter_style'] ?? 'buttons' );

		$pagination_attr = $atts['pagination'] ? sanitize_key( $atts['pagination'] ) : '';
		if ( $pagination_attr ) {
			$pagination_mode = $pagination_attr;
		}

		if ( $show_filters && ! empty( $filter_tax ) && taxonomy_exists( $filter_tax ) ) {
			$filter_terms = get_terms( [
				'taxonomy'   => $filter_tax,
				'hide_empty' => true,
			] );

			if ( ! empty( $categories ) ) {
				$filter_terms = array_filter( $filter_terms, function( $term ) use ( $categories ) {
					return in_array( $term->term_id, $categories );
				} );
			}

			if ( empty( $filter_terms ) ) {
				$show_filters = false;
			}
		} else {
			$show_filters = false;
		}

		$paged = max( 1, get_query_var( 'paged' ) );

		$query_args = [
			'post_type'      => $post_type,
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => $orderby,
			'order'          => $order,
			'post_status'    => 'publish',
			'depg_pagination_mode' => $pagination_mode,
			'depg_layout_mode' => $layout_mode,
			'depg_columns'   => $columns,
			'depg_filter'    => $show_filters ? $filter_tax . '|' . $filter_style : '',
		];

		$tax_query = [];

		if ( ! empty( $categories ) ) {
			$taxonomies = get_object_taxonomies( $post_type, 'names' );
			if ( ! empty( $taxonomies ) ) {
				$tax_query[] = [
					'taxonomy' => $taxonomies[0],
					'field'    => 'term_id',
					'terms'    => $categories,
				];
			}
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		// Apply saved advanced query filters.
		$this->apply_advanced_query_filters( $query_args, $settings );

		if ( $slider_settings ) {
			$query_args['posts_per_page'] = intval( $slider_settings['slides_per_view'] ?? 1 ) * 3 + 5;
			if ( $per_page > 0 ) {
				$query_args['posts_per_page'] = max( intval( $slider_settings['slides_per_view'] ?? 1 ) * 3, $per_page );
			}
		}

		$query_args = self::guard_query_args( $query_args );

		if ( class_exists( 'DEPG_Cache_API' ) ) {
			$cache = DEPG_Cache_API::instance();
			$cached = 'publish' === $query_args['post_status'] ? $cache->get_cached_grid( $post_id, $query_args ) : false;
			if ( false !== $cached ) {
				return $cached;
			}
		}

		$query = new WP_Query( $query_args );

		if ( ! $query->have_posts() ) {
			return '<p>' . esc_html__( 'No posts found.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		}

		$column_class = $this->get_column_class( $columns );
		$unique_id    = 'depg-sc-' . uniqid();

		$output = '';

		if ( $show_filters ) {
			$style_class = 'dropdown' === $filter_style ? ' depg-filter-dropdown-style' : '';
			$output .= '<div class="depg-filter-bar' . $style_class . '" data-depg-sc-id="' . esc_attr( $post_id ) . '" data-depg-tax="' . esc_attr( $filter_tax ) . '" data-depg-style="' . esc_attr( $filter_style ) . '">';

			if ( 'dropdown' === $filter_style ) {
				$output .= '<select class="depg-filter-select">';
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
		}

		$overrides = self::collect_overrides( $atts );
		$ov_attrs  = '';
		if ( $overrides ) {
			$ov_json  = wp_json_encode( $overrides );
			$ov_attrs = ' data-depg-ov="' . esc_attr( $ov_json ) . '" data-depg-sig="' . esc_attr( self::sign_overrides( $post_id, $ov_json ) ) . '"';
		}
		$output .= '<div class="depg-grid-content" id="depg-content-' . esc_attr( $unique_id ) . '" data-depg-sc-id="' . esc_attr( $post_id ) . '"' . $ov_attrs . '>';

		if ( $slider_settings ) {
			$output .= $this->render_slider( $query, $card_blocks, $slider_settings, $unique_id );
		} elseif ( 'list' === $layout_mode ) {
			$output .= $this->render_list( $query, $card_blocks, $unique_id, $layout_mode );
		} elseif ( 'masonry' === $layout_mode ) {
			$output .= $this->render_masonry( $query, $card_blocks, $columns, $unique_id );
		} else {
			$output .= $this->render_grid( $query, $card_blocks, $column_class, $unique_id );
		}

		if ( ! $slider_settings ) {
			$max_page = $query->max_num_pages;

			if ( $pagination_mode === 'numbers' && $max_page > 1 ) {
				$output .= $this->render_numbered_pagination( $paged, $max_page, $post_id );
			} elseif ( $show_load_more && $paged < $max_page ) {
				$remaining = max( 0, (int) $query->found_posts - ( $per_page * $paged ) );
				$output .= '<div class="depg-grid-footer"><button type="button" class="depg-load-more" data-page="' . esc_attr( $paged ) . '" data-max-page="' . esc_attr( $max_page ) . '">'
					. esc_html( sprintf( __( 'Load More (%d remaining)', 'dynamic-post-grid-elementor-addon' ), $remaining ) )
					. '</button></div>';
			} elseif ( $infinite_scroll && $paged < $max_page ) {
				$output .= '<div class="depg-infinite-scroll-trigger" data-page="' . esc_attr( $paged ) . '" data-max-page="' . esc_attr( $max_page ) . '" data-threshold="' . esc_attr( $infinite_threshold ) . '"></div>';
				$output .= '<div class="depg-infinite-scroll-spinner" style="display:none;"><div class="depg-spinner"></div><span>' . esc_html__( 'Loading more posts...', 'dynamic-post-grid-elementor-addon' ) . '</span></div>';
				$output .= '<div class="depg-infinite-scroll-end" style="display:none;">' . esc_html__( 'No more posts to load.', 'dynamic-post-grid-elementor-addon' ) . '</div>';
			}
		}

		$output .= '</div>';

		wp_reset_postdata();

		if ( class_exists( 'DEPG_Cache_API' ) && ! is_admin() && 'publish' === $query_args['post_status'] ) {
			$cache = DEPG_Cache_API::instance();
			$cache->set_cached_grid( $post_id, $query_args, $output );
		}

		return $output;
	}

	private function render_grid( $query, $blocks, $column_class, $unique_id ) {
		ob_start();
		?>
		<div class="depg-main depg-sc-grid" id="<?php echo esc_attr( $unique_id ); ?>">
			<div class="depg-container">
				<div class="dpg-row">
					<?php $this->render_grid_items( $query, $blocks, $column_class ); ?>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_grid_items( $query, $blocks, $column_class ) {
		while ( $query->have_posts() ) : $query->the_post(); ?>
			<div class="<?php echo esc_attr( $column_class ); ?>">
				<div class="depg-grid-item depg-sc-card">
					<?php $this->render_blocks( $blocks ); ?>
				</div>
			</div>
		<?php endwhile;
	}

	private function render_list( $query, $blocks, $unique_id, $layout_mode ) {
		ob_start();
		?>
		<div class="depg-main depg-sc-list" id="<?php echo esc_attr( $unique_id ); ?>">
			<div class="depg-list-wrap">
				<?php while ( $query->have_posts() ) : $query->the_post(); ?>
					<div class="depg-list-item depg-sc-card">
						<?php
						$thumb_blocks = [];
						$content_blocks = [];
						foreach ( $blocks as $block ) {
							if ( ( $block['type'] ?? '' ) === 'thumbnail' ) {
								$thumb_blocks[] = $block;
							} else {
								$content_blocks[] = $block;
							}
						}
						if ( ! empty( $thumb_blocks ) ) {
							$this->render_blocks( $thumb_blocks );
						}
						?>
						<div class="depg-list-content">
							<?php $this->render_blocks( $content_blocks ); ?>
						</div>
					</div>
				<?php endwhile; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_masonry( $query, $blocks, $columns, $unique_id ) {
		ob_start();
		?>
		<div class="depg-main depg-sc-masonry" id="<?php echo esc_attr( $unique_id ); ?>" style="--depg-masonry-cols:<?php echo esc_attr( $columns ); ?>;">
			<div class="depg-masonry-wrap">
				<?php while ( $query->have_posts() ) : $query->the_post(); ?>
					<div class="depg-masonry-item depg-sc-card">
						<?php $this->render_blocks( $blocks ); ?>
					</div>
				<?php endwhile; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_list_items( $query, $blocks ) {
		while ( $query->have_posts() ) : $query->the_post(); ?>
			<div class="depg-list-item depg-sc-card">
				<?php
				$thumb_blocks = [];
				$content_blocks = [];
				foreach ( $blocks as $block ) {
					if ( ( $block['type'] ?? '' ) === 'thumbnail' ) {
						$thumb_blocks[] = $block;
					} else {
						$content_blocks[] = $block;
					}
				}
				if ( ! empty( $thumb_blocks ) ) {
					$this->render_blocks( $thumb_blocks );
				}
				?>
				<div class="depg-list-content">
					<?php $this->render_blocks( $content_blocks ); ?>
				</div>
			</div>
		<?php endwhile;
	}

	private function render_masonry_items( $query, $blocks ) {
		while ( $query->have_posts() ) : $query->the_post(); ?>
			<div class="depg-masonry-item depg-sc-card">
				<?php $this->render_blocks( $blocks ); ?>
			</div>
		<?php endwhile;
	}

	private function render_slider( $query, $blocks, $slider_settings, $unique_id ) {
		$slides = absint( $slider_settings['slides_per_view'] ?? 1 );
		$autoplay = ! empty( $slider_settings['autoplay'] );
		$autoplay_speed = absint( $slider_settings['autoplay_speed'] ?? 3000 );
		$loop = ! empty( $slider_settings['loop'] );
		$arrows = ! empty( $slider_settings['arrows'] );
		$dots = ! empty( $slider_settings['dots'] );

		$slider_id = $unique_id . '-slider';

		ob_start();
		?>
		<div class="depg-main depg-sc-slider-wrap" id="<?php echo esc_attr( $unique_id ); ?>">
			<div class="swiper depg-sc-slider"
				id="<?php echo esc_attr( $slider_id ); ?>"
				data-slides-per-view="<?php echo esc_attr( $slides ); ?>"
				data-autoplay="<?php echo esc_attr( $autoplay ? 'true' : 'false' ); ?>"
				data-autoplay-speed="<?php echo esc_attr( $autoplay_speed ); ?>"
				data-loop="<?php echo esc_attr( $loop ? 'true' : 'false' ); ?>"
				data-arrows="<?php echo esc_attr( $arrows ? 'true' : 'false' ); ?>"
				data-dots="<?php echo esc_attr( $dots ? 'true' : 'false' ); ?>">
				<div class="swiper-wrapper">
					<?php while ( $query->have_posts() ) : $query->the_post(); ?>
						<div class="swiper-slide">
							<div class="depg-sc-card">
								<?php $this->render_blocks( $blocks ); ?>
							</div>
						</div>
					<?php endwhile; ?>
				</div>
				<?php if ( $arrows ) : ?>
					<div class="swiper-button-prev"></div>
					<div class="swiper-button-next"></div>
				<?php endif; ?>
				<?php if ( $dots ) : ?>
					<div class="swiper-pagination"></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_blocks( $blocks ) {
		foreach ( $blocks as $block ) {
			$type = $block['type'] ?? '';
			if ( 'slider' === $type ) continue;
			$block_settings = $block['settings'] ?? [];
			$this->render_block( $type, $block_settings );
		}
	}

	private function render_block( $type, $settings = [] ) {
		switch ( $type ) {
			case 'thumbnail':
				$this->render_block_thumbnail( $settings );
				break;
			case 'title':
				$this->render_block_title( $settings );
				break;
			case 'meta':
				$this->render_block_meta( $settings );
				break;
			case 'excerpt':
				$this->render_block_excerpt( $settings );
				break;
			case 'readmore':
				$this->render_block_readmore( $settings );
				break;
			case 'divider':
				echo '<hr class="depg-block-divider" />';
				break;
			case 'spacer':
				$height = ! empty( $settings['height'] ) ? absint( $settings['height'] ) : 20;
				echo '<div class="depg-block-spacer" style="height:' . esc_attr( $height ) . 'px;"></div>';
				break;
			case 'custom_html':
				if ( ! empty( $settings['content'] ) ) {
					echo '<div class="depg-block-custom-html">' . wp_kses_post( $settings['content'] ) . '</div>';
				}
				break;
			case 'terms':
				$this->render_block_terms( $settings );
				break;
			case 'button':
				$this->render_block_button( $settings );
				break;
			case 'price':
				$this->render_block_price( $settings );
				break;
			case 'rating':
				$this->render_block_rating( $settings );
				break;
			case 'custom_field':
				$this->render_block_custom_field( $settings );
				break;
		}
	}

	private function render_block_thumbnail( $settings ) {
		if ( ! has_post_thumbnail() ) {
			return;
		}
		$size = $settings['size'] ?? 'medium';
		$link = empty( $settings['disable_link'] );
		$hover_effect = $settings['hover_effect'] ?? '';
		$effect_class = $hover_effect ? ' depg-thumb-hover-' . esc_attr( $hover_effect ) : '';
		?>
		<div class="post-grid-thumbnail<?php echo $effect_class; ?>">
			<?php if ( $link ) : ?><a href="<?php the_permalink(); ?>"><?php endif; ?>
				<?php the_post_thumbnail( $size ); ?>
				<?php if ( in_array( $hover_effect, [ 'overlay-fade', 'overlay-slide-up', 'overlay-slide-left', 'overlay-scale' ], true ) ) : ?>
					<div class="depg-thumb-overlay">
						<span class="depg-overlay-icon"><i class="fa-solid fa-link"></i></span>
					</div>
				<?php endif; ?>
			<?php if ( $link ) : ?></a><?php endif; ?>
		</div>
		<?php
	}

	private function render_block_title( $settings ) {
		$tag = in_array( $settings['tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ] ) ? $settings['tag'] : 'h3';
		$link = empty( $settings['disable_link'] );
		?>
		<<?php echo esc_attr( $tag ); ?> class="dwl-post-title">
			<?php if ( $link ) : ?><a href="<?php the_permalink(); ?>"><?php endif; ?>
				<?php the_title(); ?>
			<?php if ( $link ) : ?></a><?php endif; ?>
		</<?php echo esc_attr( $tag ); ?>>
		<?php
	}

	private function render_block_meta( $settings ) {
		$items = $settings['items'] ?? [ 'date' ];
		$icons = empty( $settings['hide_icons'] );
		?>
		<div class="post-grid-meta">
			<?php if ( in_array( 'author', $items ) ) : ?>
				<span class="post-author"><?php if ( $icons ) : ?><i class="fa-regular fa-user"></i> <?php endif; ?><?php the_author(); ?></span>
			<?php endif; ?>
			<?php if ( in_array( 'date', $items ) ) : ?>
				<span class="post-date"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php if ( $icons ) : ?><i class="fa-regular fa-calendar-days"></i> <?php endif; ?><?php echo esc_html( get_the_date() ); ?></time></span>
			<?php endif; ?>
			<?php if ( in_array( 'comments', $items ) ) : ?>
				<span class="post-comments"><?php if ( $icons ) : ?><i class="fa-regular fa-comment"></i> <?php endif; ?><?php comments_number(); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_block_excerpt( $settings ) {
		$length = ! empty( $settings['length'] ) ? absint( $settings['length'] ) : 25;
		$excerpt = get_the_excerpt();
		if ( ! $excerpt ) {
			return;
		}
		?>
		<div class="post-grid-excerpt">
			<?php echo esc_html( wp_trim_words( $excerpt, $length ) ); ?>
		</div>
		<?php
	}

	private function render_block_readmore( $settings ) {
		$text = $settings['text'] ?? __( 'Read More', 'dynamic-post-grid-elementor-addon' );
		?>
		<a class="read-more-btn" href="<?php the_permalink(); ?>"><?php echo esc_html( $text ); ?></a>
		<?php
	}

	private function render_block_terms( $settings ) {
		$post_id = get_the_ID();
		$post_type = get_post_type( $post_id );
		$taxonomies = get_object_taxonomies( $post_type, 'objects' );
		$tax = $settings['taxonomy'] ?? '';
		if ( ! $tax || ! taxonomy_exists( $tax ) ) {
			$first = reset( $taxonomies );
			$tax = $first ? $first->name : 'category';
		}
		$terms = get_the_terms( $post_id, $tax );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}
		$limit = ! empty( $settings['limit'] ) ? absint( $settings['limit'] ) : 0;
		if ( $limit ) {
			$terms = array_slice( $terms, 0, $limit );
		}
		$separator = $settings['separator'] ?? ', ';
		$links = [];
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) continue;
			$links[] = '<a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a>';
		}
		if ( empty( $links ) ) return;
		echo '<div class="degp-term-meta">' . implode( esc_html( $separator ), $links ) . '</div>';
	}

	private function get_column_class( $columns ) {
		$map = [
			1 => 'dpg-col-lg-12 dpg-col-md-12 dpg-col-12',
			2 => 'dpg-col-lg-6 dpg-col-md-6 dpg-col-12',
			3 => 'dpg-col-lg-4 dpg-col-md-6 dpg-col-12',
			4 => 'dpg-col-lg-3 dpg-col-md-6 dpg-col-12',
		];
		return $map[ $columns ] ?? $map[3];
	}

	private function render_block_button( $settings ) {
		$text = $settings['text'] ?? __( 'Click Here', 'dynamic-post-grid-elementor-addon' );
		$url = ! empty( $settings['url'] ) ? $settings['url'] : get_permalink();
		$target = ! empty( $settings['target'] ) ? $settings['target'] : '_self';
		?>
		<a class="depg-block-button" href="<?php echo esc_url( $url ); ?>" target="<?php echo esc_attr( $target ); ?>"><?php echo esc_html( $text ); ?></a>
		<?php
	}

	private function render_block_price( $settings ) {
		if ( ! class_exists( 'WooCommerce' ) ) return;
		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) return;
		$price_html = $product->get_price_html();
		if ( ! $price_html ) return;
		$prefix = $settings['prefix'] ?? '';
		$suffix = $settings['suffix'] ?? '';
		?>
		<div class="depg-block-price">
			<?php if ( $prefix ) : ?>
				<span class="depg-price-prefix"><?php echo esc_html( $prefix ); ?> </span>
			<?php endif; ?>
			<?php echo $price_html; ?>
			<?php if ( $suffix ) : ?>
				<span class="depg-price-suffix"> <?php echo esc_html( $suffix ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_block_rating( $settings ) {
		if ( ! class_exists( 'WooCommerce' ) ) return;
		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) return;
		$rating_html = wc_get_rating_html( $product->get_average_rating() );
		if ( ! $rating_html ) return;
		$show_count = ! empty( $settings['show_count'] );
		$count = $product->get_rating_count();
		?>
		<div class="depg-block-rating">
			<?php echo $rating_html; ?>
			<?php if ( $show_count && $count ) : ?>
				<span class="depg-rating-count">(<?php echo esc_html( $count ); ?>)</span>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_block_custom_field( $settings ) {
		$key = $settings['key'] ?? '';
		if ( empty( $key ) ) return;
		$value = get_post_meta( get_the_ID(), $key, true );
		if ( '' === $value ) return;
		$label = $settings['label'] ?? '';
		?>
		<div class="depg-block-custom-field">
			<?php if ( $label ) : ?>
				<span class="depg-cf-label"><?php echo esc_html( $label ); ?> </span>
			<?php endif; ?>
			<span class="depg-cf-value"><?php echo esc_html( $value ); ?></span>
		</div>
		<?php
	}

	private function render_numbered_pagination( $current, $max_page, $sc_id ) {
		if ( $max_page <= 1 ) return '';

		$output = '<div class="depg-pagination">';

		// Previous
		if ( $current > 1 ) {
			$output .= '<a href="#" class="depg-page-link" data-page="' . esc_attr( $current - 1 ) . '">&laquo;</a>';
		}

		$range = 2;
		$start = max( 1, $current - $range );
		$end = min( $max_page, $current + $range );

		if ( $start > 1 ) {
			$output .= '<a href="#" class="depg-page-link" data-page="1">1</a>';
			if ( $start > 2 ) {
				$output .= '<span class="depg-dots">&hellip;</span>';
			}
		}

		for ( $i = $start; $i <= $end; $i++ ) {
			$class = $i === $current ? ' current' : '';
			$output .= '<a href="#" class="depg-page-link' . $class . '" data-page="' . esc_attr( $i ) . '">' . esc_html( $i ) . '</a>';
		}

		if ( $end < $max_page ) {
			if ( $end < $max_page - 1 ) {
				$output .= '<span class="depg-dots">&hellip;</span>';
			}
			$output .= '<a href="#" class="depg-page-link" data-page="' . esc_attr( $max_page ) . '">' . esc_html( $max_page ) . '</a>';
		}

		// Next
		if ( $current < $max_page ) {
			$output .= '<a href="#" class="depg-page-link" data-page="' . esc_attr( $current + 1 ) . '">&raquo;</a>';
		}

		$output .= '</div>';
		return $output;
	}

	/**
	 * Shortcode attributes that change what a grid shows. Later requests (filter, page, Load More)
	 * must see the same values, so they travel with the grid, signed.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return array Only the attributes that were set.
	 */
	private static function collect_overrides( $atts ) {
		$keys = [ 'layout', 'layout_mode', 'columns', 'per_page', 'orderby', 'order', 'load_more', 'infinite_scroll', 'pagination' ];
		$out  = [];
		foreach ( $keys as $key ) {
			if ( isset( $atts[ $key ] ) && '' !== $atts[ $key ] && 0 !== $atts[ $key ] && '0' !== $atts[ $key ] ) {
				$out[ $key ] = is_scalar( $atts[ $key ] ) ? (string) $atts[ $key ] : '';
			}
		}
		return array_filter( $out, 'strlen' );
	}

	private static function sign_overrides( $post_id, $json ) {
		return hash_hmac( 'sha256', $post_id . '|' . $json, wp_salt( 'auth' ) );
	}

	/**
	 * Apply the signed overrides of a grid to its saved settings (same rules as render_shortcode()).
	 * A missing or wrong signature changes nothing.
	 *
	 * @param array  $settings Saved settings.
	 * @param int    $post_id  Layout post ID.
	 * @param string $json     Overrides as sent by the page.
	 * @param string $sig      Signature as sent by the page.
	 * @return array
	 */
	private static function apply_overrides( $settings, $post_id, $json, $sig ) {
		if ( '' === $json || '' === $sig || ! hash_equals( self::sign_overrides( $post_id, $json ), $sig ) ) {
			return $settings;
		}
		$ov = json_decode( $json, true );
		if ( ! is_array( $ov ) ) {
			return $settings;
		}
		if ( ! empty( $ov['layout'] ) )      { $settings['post_type']   = sanitize_key( $ov['layout'] ); }
		if ( ! empty( $ov['layout_mode'] ) ) { $settings['layout_mode'] = sanitize_key( $ov['layout_mode'] ); }
		if ( ! empty( $ov['columns'] ) )     { $settings['columns']     = absint( $ov['columns'] ); }
		if ( ! empty( $ov['per_page'] ) )    { $settings['per_page']    = intval( $ov['per_page'] ); }
		if ( ! empty( $ov['orderby'] ) )     { $settings['orderby']     = sanitize_key( $ov['orderby'] ); }
		if ( ! empty( $ov['order'] ) )       { $settings['order']       = strtoupper( $ov['order'] ) === 'ASC' ? 'ASC' : 'DESC'; }
		$yes = [ 'yes', '1', 'true' ];
		if ( isset( $ov['load_more'] ) )       { $settings['pagination_mode'] = in_array( $ov['load_more'], $yes, true ) ? 'button' : 'none'; }
		if ( isset( $ov['infinite_scroll'] ) ) { $settings['pagination_mode'] = in_array( $ov['infinite_scroll'], $yes, true ) ? 'infinite' : 'none'; }
		if ( ! empty( $ov['pagination'] ) )    { $settings['pagination_mode'] = sanitize_key( $ov['pagination'] ); }
		return $settings;
	}

	public function ajax_filter_grid() {
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'depg_filter_nonce' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}

		$post_id  = absint( $_POST['sc_id'] ?? 0 );
		$term_id  = absint( $_POST['term_id'] ?? 0 );
		$taxonomy = sanitize_key( $_POST['taxonomy'] ?? '' );
		$page     = max( 1, absint( $_POST['page'] ?? 1 ) );
		$load_more = ! empty( $_POST['load_more'] );

		if ( ! $post_id || 'depg_sc' !== get_post_type( $post_id ) ) {
			wp_send_json_error( 'Invalid shortcode' );
		}

		$settings = get_post_meta( $post_id, '_depg_sc_settings', true );
		if ( ! $settings || empty( $settings['blocks'] ) ) {
			wp_send_json_error( 'No layout' );
		}

		$settings = self::apply_overrides(
			$settings,
			$post_id,
			isset( $_POST['ov'] ) ? wp_unslash( $_POST['ov'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- verified against its signature below.
			isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : ''
		);

		$post_type    = $settings['post_type'] ?? 'post';
		$guarded      = self::guard_query_args( [ 'post_type' => $post_type ] );
		$post_type    = $guarded['post_type'];
		$layout_mode  = $settings['layout_mode'] ?? 'grid';
		$columns      = $settings['columns'] ?? 3;
		$per_page  = $settings['per_page'] ?? 6;
		$orderby   = $settings['orderby'] ?? 'date';
		$order     = $settings['order'] ?? 'DESC';
		$blocks    = $settings['blocks'];
		$categories = $settings['categories'] ?? [];

		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

		$slider_settings = null;
		$card_blocks = [];
		foreach ( $blocks as $block ) {
			if ( ( $block['type'] ?? '' ) === 'slider' ) {
				if ( is_null( $slider_settings ) ) {
					$slider_settings = $block['settings'] ?? [];
				}
			} else {
				$card_blocks[] = $block;
			}
		}
		if ( empty( $card_blocks ) ) {
			$card_blocks = $blocks;
		}

		if ( is_null( $slider_settings ) && 'slider' === $layout_mode && ! empty( $settings['slider_settings'] ) ) {
			$slider_settings = $settings['slider_settings'];
		}

		$query_args = [
			'post_type'      => $post_type,
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => $orderby,
			'order'          => $order,
			'post_status'    => 'publish',
		];

		$tax_query = [];

		if ( ! empty( $categories ) ) {
			$post_taxonomies = get_object_taxonomies( $post_type, 'names' );
			if ( ! empty( $post_taxonomies ) ) {
				$tax_query[] = [
					'taxonomy' => $post_taxonomies[0],
					'field'    => 'term_id',
					'terms'    => $categories,
				];
			}
		}

		if ( $term_id && $taxonomy ) {
			$tax_query[] = [
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $term_id,
			];
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		// Apply saved advanced query filters.
		$this->apply_advanced_query_filters( $query_args, $settings );

		if ( $slider_settings ) {
			$query_args['posts_per_page'] = intval( $slider_settings['slides_per_view'] ?? 1 ) * 3 + 5;
			if ( $per_page > 0 ) {
				$query_args['posts_per_page'] = max( intval( $slider_settings['slides_per_view'] ?? 1 ) * 3, $per_page );
			}
		}

		$query_args = self::guard_query_args( $query_args );

		$query = new WP_Query( $query_args );

		if ( $load_more && ! $slider_settings ) {
			ob_start();
			if ( 'list' === $layout_mode ) {
				$this->render_list_items( $query, $card_blocks );
			} elseif ( 'masonry' === $layout_mode ) {
				$this->render_masonry_items( $query, $card_blocks );
			} else {
				$column_class = $this->get_column_class( $columns );
				$this->render_grid_items( $query, $card_blocks, $column_class );
			}
			wp_reset_postdata();
			wp_send_json_success( [
				'items'     => ob_get_clean(),
				'page'      => $page,
				'max_page'  => $query->max_num_pages,
				'remaining' => max( 0, (int) $query->found_posts - ( $per_page * $page ) ),
			] );
		}

		ob_start();
		if ( ! $query->have_posts() ) {
			echo '<p>' . esc_html__( 'No posts found.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		} elseif ( $slider_settings ) {
			$unique_id = 'depg-ajax-' . uniqid();
			echo $this->render_slider( $query, $card_blocks, $slider_settings, $unique_id );
		} elseif ( 'list' === $layout_mode ) {
			$unique_id = 'depg-ajax-' . uniqid();
			echo $this->render_list( $query, $card_blocks, $unique_id, $layout_mode );
		} elseif ( 'masonry' === $layout_mode ) {
			$unique_id = 'depg-ajax-' . uniqid();
			echo $this->render_masonry( $query, $card_blocks, $columns, $unique_id );
		} else {
			$column_class = $this->get_column_class( $columns );
			$unique_id = 'depg-ajax-' . uniqid();
			echo $this->render_grid( $query, $card_blocks, $column_class, $unique_id );
		}

		$max_page = $query->max_num_pages;
		$current_page = max( 1, $page );

		if ( ! $slider_settings && ! $load_more ) {
			$pagination_mode = $settings['pagination_mode'] ?? 'none';
			if ( 'numbers' === $pagination_mode ) {
				// Numbered links stay on the last page too, so a visitor can go back.
				echo $this->render_numbered_pagination( $current_page, $max_page, $post_id );
			} elseif ( $max_page > 1 && $current_page < $max_page ) {
				$remaining = max( 0, (int) $query->found_posts - ( $per_page * $current_page ) );
				echo '<div class="depg-grid-footer"><button type="button" class="depg-load-more" data-page="' . esc_attr( $current_page ) . '" data-max-page="' . esc_attr( $max_page ) . '">'
					. esc_html( sprintf( __( 'Load More (%d remaining)', 'dynamic-post-grid-elementor-addon' ), $remaining ) )
					. '</button></div>';
			}
		}

		wp_reset_postdata();

		$response = array( 'html' => ob_get_clean() );

		wp_send_json_success( $response );
	}

	/**
	 * Apply advanced query filters from saved settings to a WP_Query args array.
	 *
	 * @param array &$query_args Reference to the query args array.
	 * @param array $settings    The saved shortcode settings.
	 */
	private function apply_advanced_query_filters( &$query_args, $settings ) {
		$exclude = $settings['exclude'] ?? '';
		if ( $exclude !== '' ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $exclude ) ) );
			if ( ! empty( $ids ) ) {
				$query_args['post__not_in'] = $ids;
			}
		}

		$offset_val = absint( $settings['offset'] ?? 0 );
		if ( $offset_val > 0 ) {
			$query_args['offset'] = $offset_val;
		}

		$post_parent = absint( $settings['post_parent'] ?? 0 );
		if ( $post_parent > 0 ) {
			$query_args['post_parent'] = $post_parent;
		}

		if ( ! empty( $settings['ignore_sticky_posts'] ) ) {
			$query_args['ignore_sticky_posts'] = true;
		}

		$include = $settings['include'] ?? '';
		if ( $include !== '' ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $include ) ) );
			if ( ! empty( $ids ) ) {
				$query_args['post__in'] = $ids;
			}
		}

		$search = $settings['search'] ?? '';
		if ( $search !== '' ) {
			$query_args['s'] = sanitize_text_field( $search );
		}

		$author = $settings['author'] ?? '';
		if ( $author !== '' ) {
			$author_ids = array_filter( array_map( 'absint', explode( ',', $author ) ) );
			if ( ! empty( $author_ids ) ) {
				$query_args['author'] = implode( ',', $author_ids );
			}
		}

		$post_status = $settings['post_status'] ?? 'publish';
		if ( $post_status !== 'publish' ) {
			$query_args['post_status'] = $post_status;
		}

		if ( ! empty( $settings['has_password'] ) ) {
			$query_args['has_password'] = true;
		}

		// Date query.
		$date_query = $settings['date_query'] ?? [];
		if ( ! empty( $date_query ) ) {
			$dq = [];
			if ( ! empty( $date_query['after'] ) ) {
				$dq['after'] = sanitize_text_field( $date_query['after'] );
			}
			if ( ! empty( $date_query['before'] ) ) {
				$dq['before'] = sanitize_text_field( $date_query['before'] );
			}
			if ( ! empty( $date_query['year'] ) ) {
				$dq['year'] = absint( $date_query['year'] );
			}
			if ( ! empty( $date_query['month'] ) ) {
				$dq['month'] = absint( $date_query['month'] );
			}
			if ( ! empty( $date_query['day'] ) ) {
				$dq['day'] = absint( $date_query['day'] );
			}
			if ( ! empty( $dq ) ) {
				$query_args['date_query'] = [ $dq ];
			}
		}

		// Taxonomy query (advanced repeater).
		$tax_query_advanced = $settings['tax_query_list'] ?? [];
		if ( ! empty( $tax_query_advanced ) && is_array( $tax_query_advanced ) ) {
			$tq = [];
			$tax_relation = $settings['tax_query_relation'] ?? 'AND';
			foreach ( $tax_query_advanced as $clause ) {
				$tax = sanitize_key( $clause['taxonomy'] ?? '' );
				$terms_raw = $clause['terms'] ?? '';
				if ( is_string( $terms_raw ) ) {
					$terms = array_filter( array_map( 'absint', explode( ',', $terms_raw ) ) );
				} else {
					$terms = array_filter( array_map( 'absint', (array) $terms_raw ) );
				}
				$field   = sanitize_key( $clause['field'] ?? 'term_id' );
				$compare = sanitize_key( $clause['compare'] ?? 'IN' );
				if ( $tax && taxonomy_exists( $tax ) && ! empty( $terms ) ) {
					$tq[] = [
						'taxonomy' => $tax,
						'field'    => $field,
						'terms'    => $terms,
						'compare'  => $compare,
					];
				}
			}
			if ( ! empty( $tq ) ) {
				$tq['relation'] = strtoupper( $tax_relation ) === 'OR' ? 'OR' : 'AND';
				if ( ! empty( $query_args['tax_query'] ) ) {
					$existing = $query_args['tax_query'];
					$query_args['tax_query'] = array_merge( $existing, $tq );
					$query_args['tax_query']['relation'] = strtoupper( $tax_relation ) === 'OR' ? 'OR' : 'AND';
				} else {
					$query_args['tax_query'] = $tq;
				}
			}
		}

		// Meta query.
		$meta_query_list = $settings['meta_query_list'] ?? [];
		if ( ! empty( $meta_query_list ) && is_array( $meta_query_list ) ) {
			$mq = [];
			$mq_relation = $settings['meta_query_relation'] ?? 'AND';
			foreach ( $meta_query_list as $clause ) {
				$key = sanitize_key( $clause['meta_key'] ?? '' );
				if ( $key !== '' ) {
					$mq[] = [
						'key'     => $key,
						'value'   => sanitize_text_field( $clause['meta_value'] ?? '' ),
						'compare' => sanitize_text_field( $clause['meta_compare'] ?? '=' ),
						'type'    => sanitize_key( $clause['meta_type'] ?? 'CHAR' ),
					];
				}
			}
			if ( ! empty( $mq ) ) {
				$mq['relation'] = strtoupper( $mq_relation ) === 'OR' ? 'OR' : 'AND';
				$query_args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			}
		}
	}
}

DEPG_Shortcode::instance();
