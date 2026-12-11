<?php
/**
 * Help for people building grids: help tabs on the Grid Shortcodes screens, and a
 * "create your first grid" panel (with a one-click sample grid) when there are none yet.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DEPG_Admin_Help {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'current_screen', [ $this, 'add_help_tabs' ] );
		add_action( 'all_admin_notices', [ $this, 'maybe_show_empty_state' ] );
		add_action( 'admin_post_depg_create_sample', [ $this, 'create_sample_grid' ] );
	}

	private function is_grid_screen( $screen ) {
		return $screen && ( 'depg_sc' === $screen->post_type || in_array( $screen->id, [ 'depg_sc', 'edit-depg_sc' ], true ) );
	}

	public function add_help_tabs( $screen ) {
		if ( ! $this->is_grid_screen( $screen ) ) {
			return;
		}

		$screen->add_help_tab( [
			'id'      => 'depg-first-grid',
			'title'   => __( 'Make your first grid', 'dynamic-post-grid-elementor-addon' ),
			'content' => '<ol>'
				. '<li>' . esc_html__( 'Choose what to show (posts, pages, a custom post type or products) and how many.', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '<li>' . esc_html__( 'Pick a layout and the number of columns, then choose what each card shows.', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '<li>' . esc_html__( 'Publish, copy the shortcode and paste it into a page, a post or a widget area.', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '</ol>',
		] );

		$screen->add_help_tab( [
			'id'      => 'depg-shortcode',
			'title'   => __( 'Shortcode options', 'dynamic-post-grid-elementor-addon' ),
			'content' => '<p>' . esc_html__( 'You can change a grid for one page without editing it, for example:', 'dynamic-post-grid-elementor-addon' ) . '</p>'
				. '<p><code>[depg_grid id="123" layout_mode="masonry" columns="2" per_page="12" filter="yes"]</code></p>'
				. '<p>' . esc_html__( 'The full list of options is on the Help page of this menu.', 'dynamic-post-grid-elementor-addon' ) . '</p>',
		] );

		$screen->add_help_tab( [
			'id'      => 'depg-troubleshoot',
			'title'   => __( 'Something is not showing', 'dynamic-post-grid-elementor-addon' ),
			'content' => '<ul>'
				. '<li>' . esc_html__( 'The grid must be published. A draft or trashed grid shows "Invalid shortcode ID".', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '<li>' . esc_html__( 'Visitors only see published posts of public post types.', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '<li>' . esc_html__( 'Grid output is cached for an hour. Saving a post clears it; the Clear cache button in the grid settings clears it at once.', 'dynamic-post-grid-elementor-addon' ) . '</li>'
				. '</ul>',
		] );
	}

	public function maybe_show_empty_state() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-depg_sc' !== $screen->id || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$counts = wp_count_posts( 'depg_sc' );
		$total  = 0;
		foreach ( [ 'publish', 'draft', 'pending', 'private', 'future' ] as $status ) {
			$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
		}
		if ( $total > 0 ) {
			return;
		}
		$sample_url = wp_nonce_url( admin_url( 'admin-post.php?action=depg_create_sample' ), 'depg_create_sample' );
		?>
		<div class="notice notice-info" style="padding:16px 20px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Create your first grid', 'dynamic-post-grid-elementor-addon' ); ?></h2>
			<p><?php esc_html_e( 'A grid shows your posts, pages or products in a layout you choose. You build it once, then paste its shortcode anywhere.', 'dynamic-post-grid-elementor-addon' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=depg_sc' ) ); ?>"><?php esc_html_e( 'Create a grid', 'dynamic-post-grid-elementor-addon' ); ?></a>
				<a class="button" href="<?php echo esc_url( $sample_url ); ?>"><?php esc_html_e( 'Add a sample grid', 'dynamic-post-grid-elementor-addon' ); ?></a>
			</p>
			<p class="description"><?php esc_html_e( 'The sample shows your latest posts in three columns with category buttons and a Load More button. Change it as you like.', 'dynamic-post-grid-elementor-addon' ); ?></p>
		</div>
		<?php
	}

	public function create_sample_grid() {
		check_admin_referer( 'depg_create_sample' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'dynamic-post-grid-elementor-addon' ), '', [ 'response' => 403 ] );
		}

		$id = wp_insert_post( [
			'post_type'   => 'depg_sc',
			'post_status' => 'publish',
			'post_title'  => __( 'Sample grid: latest posts', 'dynamic-post-grid-elementor-addon' ),
		], true );

		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}

		update_post_meta( $id, '_depg_sc_settings', [
			'post_type'       => 'post',
			'layout_mode'     => 'grid',
			'columns'         => 3,
			'per_page'        => 6,
			'orderby'         => 'date',
			'order'           => 'DESC',
			'show_filter'     => 1,
			'filter_style'    => 'buttons',
			'pagination_mode' => 'button',
			'blocks'          => [
				[ 'type' => 'thumbnail', 'settings' => [] ],
				[ 'type' => 'title', 'settings' => [] ],
				[ 'type' => 'excerpt', 'settings' => [] ],
				[ 'type' => 'readmore', 'settings' => [] ],
			],
		] );

		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) );
		exit;
	}
}
