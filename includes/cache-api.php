<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class DEPG_Cache_API {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'save_post', [ $this, 'invalidate_on_post_save' ], 10, 3 );
		add_action( 'delete_post', [ $this, 'invalidate_on_post_delete' ] );
		add_action( 'transition_post_status', [ $this, 'invalidate_on_status_change' ], 10, 3 );
		add_action( 'wp_ajax_depg_clear_cache', [ $this, 'ajax_clear_cache' ] );
	}

	private function get_cache_duration() {
		return apply_filters( 'depg_cache_duration', HOUR_IN_SECONDS );
	}

	private function get_cache_key( $post_id, $args ) {
		$parts = [
			'sc'       => $post_id,
			'page'     => $args['paged'] ?? 1,
			'posts'    => $args['posts_per_page'] ?? 6,
			'orderby'  => $args['orderby'] ?? 'date',
			'order'    => $args['order'] ?? 'DESC',
			'taxonomy' => '',
			'terms'    => '',
			'pagination' => $args['depg_pagination_mode'] ?? '',
			'layout_mode' => $args['depg_layout_mode'] ?? '',
			'columns'   => $args['depg_columns'] ?? '',
		];

		if ( ! empty( $args['tax_query'] ) ) {
			$tax = $args['tax_query'][0] ?? [];
			$parts['taxonomy'] = $tax['taxonomy'] ?? '';
			$parts['terms']    = isset( $tax['terms'] ) ? implode( ',', (array) $tax['terms'] ) : '';
		}

		// Everything that reaches WP_Query or changes the markup (post type, meta query, filter bar...) is part of the key.
		$parts['args'] = md5( wp_json_encode( $args ) );

		$hash = md5( wp_json_encode( $parts ) );
		return 'depg_grid_' . $hash;
	}

	public function get_cached_grid( $post_id, $args ) {
		if ( wp_doing_ajax() && ! empty( $_POST['no_cache'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['no_cache'] ) ) ) {
			return false;
		}

		$cache_key = $this->get_cache_key( $post_id, $args );
		$cached = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		return false;
	}

	public function set_cached_grid( $post_id, $args, $html ) {
		$cache_key = $this->get_cache_key( $post_id, $args );
		set_transient( $cache_key, $html, $this->get_cache_duration() );
		$this->track_cache_key( $cache_key );
	}

	private function track_cache_key( $cache_key ) {
		$tracked = get_option( 'depg_cache_keys', [] );
		if ( ! in_array( $cache_key, $tracked, true ) ) {
			$tracked[] = $cache_key;
			update_option( 'depg_cache_keys', $tracked, false );
		}
	}

	public function invalidate_shortcode( $post_id ) {
		$tracked = get_option( 'depg_cache_keys', [] );

		if ( ! empty( $tracked ) ) {
			foreach ( $tracked as $key ) {
				delete_transient( $key );
			}
		}

		update_option( 'depg_cache_keys', [], false );

		do_action( 'depg_cache_cleared', $post_id );
	}

	public function invalidate_on_post_save( $post_id, $post, $update ) {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( 'depg_sc' === $post->post_type ) {
			$this->invalidate_shortcode( $post_id );
			return;
		}

		$shortcode_ids = $this->get_all_shortcode_ids();
		if ( ! empty( $shortcode_ids ) ) {
			foreach ( $shortcode_ids as $sid ) {
				if ( $this->shortcode_queries_post( $sid, $post_id ) ) {
					$this->invalidate_shortcode( $sid );
				}
			}
		}
	}

	public function invalidate_on_post_delete( $post_id ) {
		$this->invalidate_shortcode( $post_id );
	}

	public function invalidate_on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status === $old_status ) {
			return;
		}
		if ( wp_is_post_revision( $post->ID ) ) {
			return;
		}
		$this->invalidate_shortcode( $post->ID );
	}

	private function get_all_shortcode_ids() {
		static $cached_ids = null;

		if ( null !== $cached_ids ) {
			return $cached_ids;
		}

		$cached_ids = get_posts( [
			'post_type'      => 'depg_sc',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post_status'    => 'any',
		] );

		return $cached_ids;
	}

	private function shortcode_queries_post( $sc_id, $post_id ) {
		$settings = get_post_meta( $sc_id, '_depg_sc_settings', true );
		if ( ! $settings ) {
			return true;
		}

		$post_type = $settings['post_type'] ?? 'post';
		$post = get_post( $post_id );

		if ( ! $post || $post->post_type !== $post_type ) {
			return false;
		}

		$categories = $settings['categories'] ?? [];
		if ( ! is_array( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', (string) $categories ) );
		}
		$categories = array_filter( array_map( 'absint', $categories ) );

		if ( ! empty( $categories ) ) {
			$post_cats = wp_get_post_categories( $post_id, [ 'fields' => 'ids' ] );
			if ( ! array_intersect( $categories, $post_cats ) ) {
				return false;
			}
		}

		return true;
	}

	public function ajax_clear_cache() {
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'depg_clear_cache_nonce' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Forbidden' );
		}

		$this->invalidate_shortcode( 0 );
		wp_send_json_success( [ 'message' => __( 'Cache cleared.', 'dynamic-post-grid-elementor-addon' ) ] );
	}

	public function register_rest_routes() {
		register_rest_route( 'depg/v1', '/grid/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'rest_get_grid' ],
			'permission_callback' => '__return_true',
			'args'                => [
				'id'      => [
					'required'          => true,
					'validate_callback' => function( $param ) {
						return is_numeric( $param );
					},
				],
				'page'      => [
					'default'           => 1,
					'validate_callback' => function( $param ) {
						return is_numeric( $param ) && $param >= 1;
					},
				],
				'per_page'  => [
					'default'           => 0,
					'validate_callback' => function( $param ) {
						return is_numeric( $param );
					},
				],
				'filter'    => [
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				],
				'taxonomy'  => [
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				],
			'layout_mode' => [
				'default'           => '',
				'validate_callback' => function( $param ) {
					return in_array( $param, [ '', 'grid', 'masonry', 'list', 'slider' ], true );
				},
			],
			],
		] );
	}

	public function rest_get_grid( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$page    = max( 1, absint( $request->get_param( 'page' ) ) );

		if ( ! $post_id || 'depg_sc' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return new WP_Error( 'depg_invalid_id', __( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ), [ 'status' => 404 ] );
		}

		$settings = get_post_meta( $post_id, '_depg_sc_settings', true );
		if ( ! $settings || empty( $settings['blocks'] ) ) {
			return new WP_Error( 'depg_no_layout', __( 'No layout configured.', 'dynamic-post-grid-elementor-addon' ), [ 'status' => 404 ] );
		}

		$per_page = $request->get_param( 'per_page' );
		// A visitor may ask for 1-50 posts per request. Without the parameter the grid's own setting applies.
		$per_page = $per_page ? max( 1, min( 50, intval( $per_page ) ) ) : ( $settings['per_page'] ?? 6 );

		$layout_mode = $request->get_param( 'layout_mode' );
		$layout_mode = $layout_mode ?: ( $settings['layout_mode'] ?? 'grid' );

		$columns = $settings['columns'] ?? 3;
		$post_type = $settings['post_type'] ?? 'post';
		$orderby = $settings['orderby'] ?? 'date';
		$order = $settings['order'] ?? 'DESC';
		$categories = $settings['categories'] ?? [];
		$blocks = $settings['blocks'];

		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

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
			$taxonomies = get_object_taxonomies( $post_type, 'names' );
			if ( ! empty( $taxonomies ) ) {
				$tax_query[] = [
					'taxonomy' => $taxonomies[0],
					'field'    => 'term_id',
					'terms'    => $categories,
				];
			}
		}

		$filter_term = absint( $request->get_param( 'filter' ) );
		$filter_tax  = sanitize_key( $request->get_param( 'taxonomy' ) );

		if ( $filter_term && $filter_tax && taxonomy_exists( $filter_tax ) ) {
			$tax_query[] = [
				'taxonomy' => $filter_tax,
				'field'    => 'term_id',
				'terms'    => $filter_term,
			];
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		$query_args                = DEPG_Shortcode::guard_query_args( $query_args );
		$query_args['post_status'] = 'publish'; // The public route never returns anything else.
		$query = new WP_Query( $query_args );

		$posts_data = [];
		while ( $query->have_posts() ) {
			$query->the_post();
			$post_data = [
				'id'         => get_the_ID(),
				'title'      => get_the_title(),
				'permalink'  => get_the_permalink(),
				'excerpt'    => get_the_excerpt(),
				'date'       => get_the_date( DATE_W3C ),
				'date_human' => get_the_date(),
				'author'     => [
					'id'   => get_the_author_meta( 'ID' ),
					'name' => get_the_author(),
					'url'  => get_author_posts_url( get_the_author_meta( 'ID' ) ),
				],
				'featured_image' => [],
				'terms'      => [],
				'meta'       => [],
			];

			$featured_image = [];
			if ( has_post_thumbnail() ) {
				$img_id = get_post_thumbnail_id();
				$sizes = [ 'thumbnail', 'medium', 'large', 'full' ];
				$images = [];
				foreach ( $sizes as $size ) {
					$img = wp_get_attachment_image_src( $img_id, $size );
					if ( $img ) {
						$images[ $size ] = [
							'url'    => $img[0],
							'width'  => $img[1],
							'height' => $img[2],
						];
					}
				}
				$images['alt'] = get_post_meta( $img_id, '_wp_attachment_image_alt', true );
				$images['src'] = get_the_post_thumbnail_url( get_the_ID(), 'full' );
				$featured_image = $images;
			}

			$terms_raw = get_the_terms( get_the_ID(), 'category' );
			$terms_data = [];
			if ( ! empty( $terms_raw ) && ! is_wp_error( $terms_raw ) ) {
				foreach ( $terms_raw as $term ) {
					$terms_data[] = [
						'id'   => $term->term_id,
						'name' => $term->name,
						'slug' => $term->slug,
						'url'  => get_term_link( $term ),
					];
				}
			}
			$post_type_obj = get_post_type_object( $post_type );
			$taxonomies = get_object_taxonomies( $post_type, 'names' );
			foreach ( $taxonomies as $tax ) {
				$terms_all = get_the_terms( get_the_ID(), $tax );
				if ( ! empty( $terms_all ) && ! is_wp_error( $terms_all ) ) {
					foreach ( $terms_all as $t ) {
						$terms_data[] = [
							'taxonomy' => $tax,
							'id'       => $t->term_id,
							'name'     => $t->name,
							'slug'     => $t->slug,
							'url'      => get_term_link( $t ),
						];
					}
				}
			}

			$post_data['featured_image'] = $featured_image;
			$post_data['terms'] = $terms_data;

			$posts_data[] = $post_data;
		}
		wp_reset_postdata();

		$response = [
			'settings' => [
				'post_type'    => $post_type,
				'layout_mode'  => $layout_mode,
				'columns'      => (int) $columns,
				'per_page'     => (int) $per_page,
				'orderby'      => $orderby,
				'order'        => $order,
				'show_filter'  => ! empty( $settings['show_filter'] ),
				'pagination_mode' => $settings['pagination_mode'] ?? 'none',
				'show_load_more' => ( $settings['pagination_mode'] ?? '' ) === 'button',
				'infinite_scroll_threshold' => absint( $settings['infinite_scroll_threshold'] ?? 200 ),
				'slider_settings' => $settings['slider_settings'] ?? [],
			],
			'blocks'  => $blocks,
			'posts'   => $posts_data,
			'paging'  => [
				'current_page' => $page,
				'max_num_pages' => $query->max_num_pages,
				'total_posts'  => (int) $query->found_posts,
				'remaining'    => max( 0, (int) $query->found_posts - ( $per_page * $page ) ),
			],
		];

		return rest_ensure_response( $response );
	}
}

DEPG_Cache_API::instance();
