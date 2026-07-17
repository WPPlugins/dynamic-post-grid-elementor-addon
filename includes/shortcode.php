<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class DEPG_Shortcode {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_shortcode( 'depg_grid', [ $this, 'render_shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function enqueue_assets() {
		if ( ! wp_style_is( 'depg-main', 'registered' ) ) {
			wp_enqueue_style( 'depg-grid', DEPG_URL . '/assets/css/dwl-grid.css', [], DPGEA_VERSION );
			wp_enqueue_style( 'depg-main', DEPG_URL . '/assets/css/main.css', [ 'depg-grid' ], DPGEA_VERSION );
		}
		wp_enqueue_style( 'depg-sc-output', DEPG_URL . '/assets/css/shortcode-output.css', [ 'depg-main' ], DPGEA_VERSION );
	}

	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( [
			'id'        => 0,
			'layout'    => '',
			'style'     => '',
			'columns'   => 0,
			'per_page'  => 0,
			'orderby'   => '',
			'order'     => '',
		], $atts, 'depg_grid' );

		$post_id = absint( $atts['id'] );
		if ( ! $post_id || 'depg_sc' !== get_post_type( $post_id ) ) {
			return '<p>' . esc_html__( 'Invalid shortcode ID.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		}

		$settings = get_post_meta( $post_id, '_depg_sc_settings', true );
		if ( ! $settings || empty( $settings['blocks'] ) ) {
			return '<p>' . esc_html__( 'No layout configured.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		}

		$post_type   = $atts['layout'] ? sanitize_key( $atts['layout'] ) : ( $settings['post_type'] ?? 'post' );
		$columns     = $atts['columns'] ? absint( $atts['columns'] ) : ( $settings['columns'] ?? 3 );
		$per_page    = $atts['per_page'] ? intval( $atts['per_page'] ) : ( $settings['per_page'] ?? 6 );
		$orderby     = $atts['orderby'] ? sanitize_key( $atts['orderby'] ) : ( $settings['orderby'] ?? 'date' );
		$order       = $atts['order'] ? strtoupper( $atts['order'] ) : ( $settings['order'] ?? 'DESC' );
		$blocks      = $settings['blocks'];
		$categories = $settings['categories'] ?? [];

		if ( is_string( $categories ) ) {
			$categories = array_map( 'trim', explode( ',', $categories ) );
		}
		$categories = array_filter( array_map( 'absint', (array) $categories ) );

		$query_args = [
			'post_type'      => $post_type,
			'posts_per_page' => $per_page,
			'orderby'        => $orderby,
			'order'          => $order,
			'post_status'    => 'publish',
		];

		if ( ! empty( $categories ) ) {
			$taxonomies = get_object_taxonomies( $post_type, 'names' );
			if ( ! empty( $taxonomies ) ) {
				$query_args['tax_query'] = [
					[
						'taxonomy' => $taxonomies[0],
						'field'    => 'term_id',
						'terms'    => $categories,
					],
				];
			}
		}

		$query = new WP_Query( $query_args );

		if ( ! $query->have_posts() ) {
			return '<p>' . esc_html__( 'No posts found.', 'dynamic-post-grid-elementor-addon' ) . '</p>';
		}

		$column_class = $this->get_column_class( $columns );
		$unique_id    = 'depg-sc-' . uniqid();

		ob_start();
		?>
		<div class="depg-main depg-sc-grid" id="<?php echo esc_attr( $unique_id ); ?>">
			<div class="depg-container">
				<div class="dpg-row">
					<?php while ( $query->have_posts() ) : $query->the_post(); ?>
						<div class="<?php echo esc_attr( $column_class ); ?>">
							<div class="depg-grid-item depg-sc-card">
								<?php $this->render_blocks( $blocks ); ?>
							</div>
						</div>
					<?php endwhile; ?>
				</div>
			</div>
		</div>
		<?php
		wp_reset_postdata();

		return ob_get_clean();
	}

	private function render_blocks( $blocks ) {
		foreach ( $blocks as $block ) {
			$type = $block['type'] ?? '';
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
		}
	}

	private function render_block_thumbnail( $settings ) {
		if ( ! has_post_thumbnail() ) {
			return;
		}
		$size = $settings['size'] ?? 'medium';
		$link = empty( $settings['disable_link'] );
		?>
		<div class="post-grid-thumbnail">
			<?php if ( $link ) : ?><a href="<?php the_permalink(); ?>"><?php endif; ?>
				<?php the_post_thumbnail( $size ); ?>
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
}

DEPG_Shortcode::instance();
