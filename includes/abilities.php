<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'WP_Ability' ) ) {
	return;
}

class DEPG_Abilities {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'wp_abilities_api_categories_init', [ $this, 'register_categories' ] );
		add_action( 'wp_abilities_api_init', [ $this, 'register_abilities' ] );
	}

	public function register_categories() {
		wp_register_ability_category(
			'dynamic-post-grid',
			[
				'label'       => __( 'Dynamic Post Grid', 'dynamic-post-grid-elementor-addon' ),
				'description' => __( 'Abilities for querying, rendering, and managing post grids.', 'dynamic-post-grid-elementor-addon' ),
			]
		);
	}

	public function register_abilities() {
		$this->register_render_grid();
		$this->register_get_grid_data();
		$this->register_create_shortcode();
		$this->register_export_layout();
		$this->register_import_layout();
	}

	private function register_render_grid() {
		wp_register_ability(
			'dynamic-post-grid/render-grid',
			[
				'label'               => __( 'Render Grid', 'dynamic-post-grid-elementor-addon' ),
				'description'         => __( 'Renders a post grid as HTML using a saved shortcode configuration, with optional overrides for pagination, filtering, and layout mode.', 'dynamic-post-grid-elementor-addon' ),
				'category'            => 'dynamic-post-grid',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'shortcode_id' => [
							'type'        => 'integer',
							'description' => __( 'The ID of the saved grid shortcode.', 'dynamic-post-grid-elementor-addon' ),
						],
						'page' => [
							'type'        => 'integer',
							'default'     => 1,
							'description' => __( 'Page number for pagination.', 'dynamic-post-grid-elementor-addon' ),
						],
						'filter_term' => [
							'type'        => 'integer',
							'default'     => 0,
							'description' => __( 'Taxonomy term ID to filter by.', 'dynamic-post-grid-elementor-addon' ),
						],
						'taxonomy' => [
							'type'        => 'string',
							'default'     => '',
							'description' => __( 'Taxonomy name for the filter term.', 'dynamic-post-grid-elementor-addon' ),
						],
						'layout_mode' => [
							'type'        => 'string',
							'enum'        => [ 'grid', 'masonry', 'list' ],
							'description' => __( 'Override the layout mode.', 'dynamic-post-grid-elementor-addon' ),
						],
						'per_page' => [
							'type'        => 'integer',
							'default'     => 0,
							'description' => __( 'Override posts per page. 0 uses saved setting.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
					'required' => [ 'shortcode_id' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'html' => [
							'type'        => 'string',
							'description' => __( 'The rendered grid HTML.', 'dynamic-post-grid-elementor-addon' ),
						],
						'paging' => [
							'type'       => 'object',
							'properties' => [
								'current_page'  => [ 'type' => 'integer' ],
								'max_num_pages' => [ 'type' => 'integer' ],
								'total_posts'   => [ 'type' => 'integer' ],
								'remaining'     => [ 'type' => 'integer' ],
							],
						],
					],
				],
				'execute_callback'    => [ $this, 'execute_render_grid' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'meta'                => [
					'show_in_rest' => true,
					'readonly'     => true,
				],
			]
		);
	}

	private function register_get_grid_data() {
		wp_register_ability(
			'dynamic-post-grid/get-grid-data',
			[
				'label'               => __( 'Get Grid Data', 'dynamic-post-grid-elementor-addon' ),
				'description'         => __( 'Returns structured post data (JSON) for a grid configuration without rendering HTML. Useful for headless/decoupled usage.', 'dynamic-post-grid-elementor-addon' ),
				'category'            => 'dynamic-post-grid',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'shortcode_id' => [
							'type'        => 'integer',
							'description' => __( 'The ID of the saved grid shortcode.', 'dynamic-post-grid-elementor-addon' ),
						],
						'page' => [
							'type'        => 'integer',
							'default'     => 1,
							'description' => __( 'Page number for pagination.', 'dynamic-post-grid-elementor-addon' ),
						],
						'per_page' => [
							'type'        => 'integer',
							'default'     => 0,
							'description' => __( 'Override posts per page.', 'dynamic-post-grid-elementor-addon' ),
						],
						'filter_term' => [
							'type'        => 'integer',
							'default'     => 0,
							'description' => __( 'Taxonomy term ID to filter by.', 'dynamic-post-grid-elementor-addon' ),
						],
						'taxonomy' => [
							'type'        => 'string',
							'default'     => '',
							'description' => __( 'Taxonomy name for the filter.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
					'required' => [ 'shortcode_id' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'settings' => [
							'type' => 'object',
							'description' => __( 'Grid settings (post_type, layout_mode, columns, etc.).', 'dynamic-post-grid-elementor-addon' ),
						],
						'posts' => [
							'type'  => 'array',
							'description' => __( 'Array of post objects with title, permalink, excerpt, author, featured_image, terms.', 'dynamic-post-grid-elementor-addon' ),
						],
						'paging' => [
							'type'       => 'object',
							'properties' => [
								'current_page'  => [ 'type' => 'integer' ],
								'max_num_pages' => [ 'type' => 'integer' ],
								'total_posts'   => [ 'type' => 'integer' ],
								'remaining'     => [ 'type' => 'integer' ],
							],
						],
					],
				],
				'execute_callback'    => [ $this, 'execute_get_grid_data' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'meta'                => [
					'show_in_rest' => true,
					'readonly'     => true,
				],
			]
		);
	}

	private function register_create_shortcode() {
		wp_register_ability(
			'dynamic-post-grid/create-shortcode',
			[
				'label'               => __( 'Create Grid Shortcode', 'dynamic-post-grid-elementor-addon' ),
				'description'         => __( 'Programmatically creates a new grid shortcode with the given title, blocks, and settings.', 'dynamic-post-grid-elementor-addon' ),
				'category'            => 'dynamic-post-grid',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'title' => [
							'type'        => 'string',
							'description' => __( 'Title for the new shortcode.', 'dynamic-post-grid-elementor-addon' ),
						],
						'blocks' => [
							'type'        => 'array',
							'description' => __( 'Array of block definitions [{ type, settings }].', 'dynamic-post-grid-elementor-addon' ),
						],
						'post_type' => [
							'type'    => 'string',
							'default' => 'post',
							'description' => __( 'Post type to query.', 'dynamic-post-grid-elementor-addon' ),
						],
						'columns' => [
							'type'    => 'integer',
							'default' => 3,
							'description' => __( 'Number of columns.', 'dynamic-post-grid-elementor-addon' ),
						],
						'per_page' => [
							'type'    => 'integer',
							'default' => 6,
							'description' => __( 'Posts per page.', 'dynamic-post-grid-elementor-addon' ),
						],
						'layout_mode' => [
							'type'    => 'string',
							'default' => 'grid',
							'enum'    => [ 'grid', 'masonry', 'list' ],
							'description' => __( 'Layout mode.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
					'required' => [ 'title', 'blocks' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'shortcode_id' => [
							'type'        => 'integer',
							'description' => __( 'The new shortcode post ID.', 'dynamic-post-grid-elementor-addon' ),
						],
						'shortcode' => [
							'type'        => 'string',
							'description' => __( 'The shortcode string to paste into content.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
				],
				'execute_callback'    => [ $this, 'execute_create_shortcode' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' ) && current_user_can( 'publish_posts' );
				},
				'meta'                => [
					'show_in_rest' => true,
					'destructive'  => false,
				],
			]
		);
	}

	private function register_export_layout() {
		wp_register_ability(
			'dynamic-post-grid/export-layout',
			[
				'label'               => __( 'Export Grid Layout', 'dynamic-post-grid-elementor-addon' ),
				'description'         => __( 'Exports a grid shortcode configuration as portable JSON for sharing between sites.', 'dynamic-post-grid-elementor-addon' ),
				'category'            => 'dynamic-post-grid',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'shortcode_id' => [
							'type'        => 'integer',
							'description' => __( 'The ID of the grid shortcode to export.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
					'required' => [ 'shortcode_id' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'version' => [
							'type'        => 'string',
							'description' => __( 'Plugin version that created the export.', 'dynamic-post-grid-elementor-addon' ),
						],
						'title' => [
							'type'        => 'string',
							'description' => __( 'Shortcode title.', 'dynamic-post-grid-elementor-addon' ),
						],
						'settings' => [
							'type'        => 'object',
							'description' => __( 'Full grid settings including blocks, post_type, columns, etc.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
				],
				'execute_callback'    => [ $this, 'execute_export_layout' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'meta'                => [
					'show_in_rest' => true,
					'readonly'     => true,
				],
			]
		);
	}

	private function register_import_layout() {
		wp_register_ability(
			'dynamic-post-grid/import-layout',
			[
				'label'               => __( 'Import Grid Layout', 'dynamic-post-grid-elementor-addon' ),
				'description'         => __( 'Imports a grid layout JSON and creates a new shortcode from it.', 'dynamic-post-grid-elementor-addon' ),
				'category'            => 'dynamic-post-grid',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'title' => [
							'type'        => 'string',
							'description' => __( 'Title for the imported shortcode. If empty, uses the exported title.', 'dynamic-post-grid-elementor-addon' ),
						],
						'layout_json' => [
							'type'        => 'object',
							'description' => __( 'The exported layout JSON object (from export-layout ability).', 'dynamic-post-grid-elementor-addon' ),
						],
					],
					'required' => [ 'layout_json' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'shortcode_id' => [
							'type'        => 'integer',
							'description' => __( 'The new shortcode post ID.', 'dynamic-post-grid-elementor-addon' ),
						],
						'shortcode' => [
							'type'        => 'string',
							'description' => __( 'The shortcode string.', 'dynamic-post-grid-elementor-addon' ),
						],
					],
				],
				'execute_callback'    => [ $this, 'execute_import_layout' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' ) && current_user_can( 'publish_posts' );
				},
				'meta'                => [
					'show_in_rest' => true,
					'destructive'  => false,
				],
			]
		);
	}

	public function execute_render_grid( $input ) {
		$shortcode_id = absint( $input['shortcode_id'] ?? 0 );
		if ( ! $shortcode_id || 'depg_sc' !== get_post_type( $shortcode_id ) ) {
			return new \WP_Error( 'depg_invalid_id', __( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$atts = [ 'id' => $shortcode_id ];

		if ( ! empty( $input['page'] ) ) {
			$atts['paged'] = absint( $input['page'] );
		}
		if ( ! empty( $input['layout_mode'] ) ) {
			$atts['layout_mode'] = sanitize_key( $input['layout_mode'] );
		}
		if ( ! empty( $input['per_page'] ) ) {
			$atts['per_page'] = absint( $input['per_page'] );
		}
		if ( ! empty( $input['filter_term'] ) ) {
			$atts['filter'] = 'yes';
			$atts['filter_tax'] = sanitize_key( $input['taxonomy'] ?? '' );
		}

		$shortcode = \DEPG_Shortcode::instance();
		$html = $shortcode->render_shortcode( $atts );

		$settings = get_post_meta( $shortcode_id, '_depg_sc_settings', true );
		$per_page = absint( $input['per_page'] ?? $settings['per_page'] ?? 6 );
		$paged = max( 1, absint( $input['page'] ?? 1 ) );

		$query_args = [
			'post_type'      => $settings['post_type'] ?? 'post',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => $settings['orderby'] ?? 'date',
			'order'          => $settings['order'] ?? 'DESC',
			'post_status'    => 'publish',
		];

		$categories = $settings['categories'] ?? [];
		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

		if ( ! empty( $categories ) ) {
			$taxonomies = get_object_taxonomies( $query_args['post_type'], 'names' );
			if ( ! empty( $taxonomies ) ) {
				$query_args['tax_query'] = [[
					'taxonomy' => $taxonomies[0],
					'field'    => 'term_id',
					'terms'    => $categories,
				]];
			}
		}

		if ( ! empty( $input['filter_term'] ) && ! empty( $input['taxonomy'] ) && taxonomy_exists( $input['taxonomy'] ) ) {
			$query_args['tax_query'][] = [
				'taxonomy' => sanitize_key( $input['taxonomy'] ),
				'field'    => 'term_id',
				'terms'    => absint( $input['filter_term'] ),
			];
		}

		$query_args = \DEPG_Shortcode::guard_query_args( $query_args );
		$query = new \WP_Query( $query_args );

		return [
			'html' => $html,
			'paging' => [
				'current_page'  => $paged,
				'max_num_pages' => $query->max_num_pages,
				'total_posts'   => (int) $query->found_posts,
				'remaining'     => max( 0, (int) $query->found_posts - ( $per_page * $paged ) ),
			],
		];
	}

	public function execute_get_grid_data( $input ) {
		$shortcode_id = absint( $input['shortcode_id'] ?? 0 );
		if ( ! $shortcode_id || 'depg_sc' !== get_post_type( $shortcode_id ) ) {
			return new \WP_Error( 'depg_invalid_id', __( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$settings = get_post_meta( $shortcode_id, '_depg_sc_settings', true );
		if ( ! $settings || empty( $settings['blocks'] ) ) {
			return new \WP_Error( 'depg_no_layout', __( 'No layout configured.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$per_page = ! empty( $input['per_page'] ) ? absint( $input['per_page'] ) : ( $settings['per_page'] ?? 6 );
		$paged = max( 1, absint( $input['page'] ?? 1 ) );
		$post_type = $settings['post_type'] ?? 'post';

		$query_args = [
			'post_type'      => $post_type,
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => $settings['orderby'] ?? 'date',
			'order'          => $settings['order'] ?? 'DESC',
			'post_status'    => 'publish',
		];

		$categories = $settings['categories'] ?? [];
		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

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

		if ( ! empty( $input['filter_term'] ) && ! empty( $input['taxonomy'] ) && taxonomy_exists( $input['taxonomy'] ) ) {
			$tax_query[] = [
				'taxonomy' => sanitize_key( $input['taxonomy'] ),
				'field'    => 'term_id',
				'terms'    => absint( $input['filter_term'] ),
			];
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		$query_args = \DEPG_Shortcode::guard_query_args( $query_args );
		$query = new \WP_Query( $query_args );

		$posts = [];
		while ( $query->have_posts() ) {
			$query->the_post();

			$post_data = [
				'id'        => get_the_ID(),
				'title'     => get_the_title(),
				'permalink' => get_the_permalink(),
				'excerpt'   => get_the_excerpt(),
				'date'      => get_the_date( DATE_W3C ),
				'author'    => [
					'id'   => get_the_author_meta( 'ID' ),
					'name' => get_the_author(),
					'url'  => get_author_posts_url( get_the_author_meta( 'ID' ) ),
				],
				'featured_image' => [],
				'terms' => [],
			];

			if ( has_post_thumbnail() ) {
				$post_data['featured_image'] = [
					'src'    => get_the_post_thumbnail_url( get_the_ID(), 'full' ),
					'alt'    => get_post_meta( get_post_thumbnail_id(), '_wp_attachment_image_alt', true ),
					'thumbnail' => get_the_post_thumbnail_url( get_the_ID(), 'thumbnail' ),
					'medium'    => get_the_post_thumbnail_url( get_the_ID(), 'medium' ),
					'large'     => get_the_post_thumbnail_url( get_the_ID(), 'large' ),
				];
			}

			$taxonomies = get_object_taxonomies( $post_type, 'names' );
			foreach ( $taxonomies as $tax ) {
				$terms = get_the_terms( get_the_ID(), $tax );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$post_data['terms'][] = [
							'taxonomy' => $tax,
							'id'       => $term->term_id,
							'name'     => $term->name,
							'slug'     => $term->slug,
						];
					}
				}
			}

			$posts[] = $post_data;
		}
		wp_reset_postdata();

		return [
			'settings' => [
				'post_type'    => $post_type,
				'layout_mode'  => $settings['layout_mode'] ?? 'grid',
				'columns'      => (int) ( $settings['columns'] ?? 3 ),
				'per_page'     => (int) $per_page,
				'orderby'      => $settings['orderby'] ?? 'date',
				'order'        => $settings['order'] ?? 'DESC',
				'show_filter'  => ! empty( $settings['show_filter'] ),
				'show_load_more' => ! empty( $settings['show_load_more'] ),
			],
			'posts'  => $posts,
			'paging' => [
				'current_page'  => $paged,
				'max_num_pages' => $query->max_num_pages,
				'total_posts'   => (int) $query->found_posts,
				'remaining'     => max( 0, (int) $query->found_posts - ( $per_page * $paged ) ),
			],
		];
	}

	public function execute_create_shortcode( $input ) {
		$title = sanitize_text_field( $input['title'] ?? '' );
		$blocks = $input['blocks'] ?? [];

		if ( empty( $title ) || empty( $blocks ) ) {
			return new \WP_Error( 'depg_missing_data', __( 'Title and blocks are required.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$settings = [
			'post_type'      => sanitize_key( $input['post_type'] ?? 'post' ),
			'layout_mode'    => in_array( $input['layout_mode'] ?? '', [ 'grid', 'masonry', 'list' ], true ) ? sanitize_key( $input['layout_mode'] ) : 'grid',
			'columns'        => absint( $input['columns'] ?? 3 ),
			'per_page'       => absint( $input['per_page'] ?? 6 ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'categories'     => [],
			'show_filter'    => '',
			'show_load_more' => '',
			'blocks'         => array_map( [ $this, 'sanitize_block_for_ability' ], $blocks ),
		];

		$post_id = wp_insert_post( [
			'post_title'   => $title,
			'post_type'    => 'depg_sc',
			'post_status'  => 'publish',
			'meta_input'   => [ '_depg_sc_settings' => $settings ],
		] );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return [
			'shortcode_id' => $post_id,
			'shortcode'    => '[depg_grid id="' . $post_id . '"]',
		];
	}

	public function execute_export_layout( $input ) {
		$shortcode_id = absint( $input['shortcode_id'] ?? 0 );
		if ( ! $shortcode_id || 'depg_sc' !== get_post_type( $shortcode_id ) ) {
			return new \WP_Error( 'depg_invalid_id', __( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$settings = get_post_meta( $shortcode_id, '_depg_sc_settings', true );
		$title = get_the_title( $shortcode_id );

		return [
			'version'  => DPGEA_VERSION,
			'title'    => $title,
			'settings' => $settings,
		];
	}

	public function execute_import_layout( $input ) {
		$layout = $input['layout_json'] ?? [];
		if ( empty( $layout['settings'] ) || empty( $layout['settings']['blocks'] ) ) {
			return new \WP_Error( 'depg_invalid_json', __( 'Invalid layout JSON.', 'dynamic-post-grid-elementor-addon' ) );
		}

		$title = sanitize_text_field( $input['title'] ?? $layout['title'] ?? 'Imported Grid' );
		$settings = $layout['settings'];

		$settings['post_type'] = sanitize_key( $settings['post_type'] ?? 'post' );
		$layout_mode = $settings['layout_mode'] ?? '';
		$settings['layout_mode'] = in_array( $layout_mode, [ 'grid', 'masonry', 'list' ], true ) ? $layout_mode : 'grid';
		$settings['columns'] = absint( $settings['columns'] ?? 3 );
		$settings['per_page'] = absint( $settings['per_page'] ?? 6 );
		$settings['orderby'] = sanitize_key( $settings['orderby'] ?? 'date' );
		$settings['order'] = strtoupper( $settings['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC';

		$raw_blocks = $settings['blocks'];
		$settings['blocks'] = is_array( $raw_blocks )
			? array_map( [ $this, 'sanitize_block_for_ability' ], $raw_blocks )
			: [];

		$post_id = wp_insert_post( [
			'post_title'  => $title,
			'post_type'   => 'depg_sc',
			'post_status' => 'publish',
			'meta_input'  => [ '_depg_sc_settings' => $settings ],
		] );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return [
			'shortcode_id' => $post_id,
			'shortcode'    => '[depg_grid id="' . $post_id . '"]',
		];
	}

	private function sanitize_block_for_ability( $block ) {
		$type = sanitize_key( $block['type'] ?? '' );
		$raw = $block['settings'] ?? [];

		$allowed_types = [
			'thumbnail', 'title', 'meta', 'excerpt', 'readmore', 'terms',
			'divider', 'spacer', 'custom_html', 'button', 'price', 'rating',
			'custom_field', 'slider',
		];

		if ( ! in_array( $type, $allowed_types, true ) ) {
			return [ 'type' => '', 'settings' => [] ];
		}

		switch ( $type ) {
			case 'thumbnail':
				return [
					'type' => $type,
					'settings' => [
						'size'        => in_array( $raw['size'] ?? '', [ 'thumbnail', 'medium', 'large', 'full' ], true ) ? $raw['size'] : 'medium',
						'disable_link'=> ! empty( $raw['disable_link'] ),
						'hover_effect'=> in_array( $raw['hover_effect'] ?? '', [ '', 'zoom', 'zoom-out', 'grayscale', 'blur', 'brightness', 'overlay-fade', 'overlay-slide-up', 'overlay-slide-left', 'overlay-scale', 'border-draw' ], true ) ? $raw['hover_effect'] : '',
					],
				];

			case 'title':
				return [
					'type' => $type,
					'settings' => [
						'tag'         => in_array( $raw['tag'] ?? '', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ], true ) ? $raw['tag'] : 'h3',
						'disable_link'=> ! empty( $raw['disable_link'] ),
					],
				];

			case 'meta':
				$items = array_intersect( (array) ( $raw['items'] ?? [] ), [ 'author', 'date', 'comments' ] );
				return [
					'type' => $type,
					'settings' => [
						'items'      => empty( $items ) ? [ 'date' ] : $items,
						'hide_icons' => ! empty( $raw['hide_icons'] ),
					],
				];

			case 'excerpt':
				return [
					'type' => $type,
					'settings' => [ 'length' => absint( $raw['length'] ?? 25 ) ],
				];

			case 'readmore':
				return [
					'type' => $type,
					'settings' => [ 'text' => sanitize_text_field( $raw['text'] ?? 'Read More' ) ],
				];

			case 'terms':
				return [
					'type' => $type,
					'settings' => [
						'taxonomy'  => sanitize_key( $raw['taxonomy'] ?? '' ),
						'limit'     => absint( $raw['limit'] ?? 0 ),
						'separator' => sanitize_text_field( $raw['separator'] ?? ', ' ),
					],
				];

			case 'divider':
				return [ 'type' => $type, 'settings' => [] ];

			case 'spacer':
				return [
					'type' => $type,
					'settings' => [ 'height' => absint( $raw['height'] ?? 20 ) ],
				];

			case 'custom_html':
				return [
					'type' => $type,
					'settings' => [ 'content' => wp_kses_post( $raw['content'] ?? '' ) ],
				];

			case 'button':
				return [
					'type' => $type,
					'settings' => [
						'text'   => sanitize_text_field( $raw['text'] ?? 'Click Here' ),
						'url'    => esc_url_raw( $raw['url'] ?? '' ),
						'target' => in_array( $raw['target'] ?? '', [ '_self', '_blank' ], true ) ? $raw['target'] : '_self',
					],
				];

			case 'price':
				return [
					'type' => $type,
					'settings' => [
						'prefix' => sanitize_text_field( $raw['prefix'] ?? '' ),
						'suffix' => sanitize_text_field( $raw['suffix'] ?? '' ),
					],
				];

			case 'rating':
				return [
					'type' => $type,
					'settings' => [ 'show_count' => ! empty( $raw['show_count'] ) ],
				];

			case 'custom_field':
				return [
					'type' => $type,
					'settings' => [
						'key'   => sanitize_key( $raw['key'] ?? '' ),
						'label' => sanitize_text_field( $raw['label'] ?? '' ),
					],
				];

			case 'slider':
				return [
					'type' => $type,
					'settings' => [
						'slides_per_view' => absint( $raw['slides_per_view'] ?? 1 ),
						'autoplay'        => ! empty( $raw['autoplay'] ),
						'autoplay_speed'  => absint( $raw['autoplay_speed'] ?? 3000 ),
						'loop'            => ! empty( $raw['loop'] ),
						'arrows'          => ! empty( $raw['arrows'] ),
						'dots'            => ! empty( $raw['dots'] ),
					],
				];

			default:
				return [ 'type' => '', 'settings' => [] ];
		}
	}
}

DEPG_Abilities::instance();
