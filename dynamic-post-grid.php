<?php
/**
 * Plugin Name: Dynamic Post Grid – Gutenberg Blocks, Shortcodes & Elementor Addon
 * Description: Display posts and WooCommerce products in grid, masonry, list & slider layouts with Gutenberg blocks, standalone shortcodes, and Elementor widgets. Includes AJAX filtering, numbered pagination, and 10 hover effects.
 * Version: 1.9.3
 * Requires PHP: 7.4
 * Author: DynamicWebLab
 * Author URI: https://dynamicweblab.com/
 * Text Domain: dynamic-post-grid-elementor-addon
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

define( 'DPGEA_VERSION', '1.9.3' );
define( 'DPGEA_SLUG', 'dynamic-post-grid' );
define( 'DPGEA_URL', rtrim( plugin_dir_url( __FILE__ ), '/' ) );
define( 'DPGEA_URI', rtrim( plugin_dir_path( __FILE__ ), '/' ) );

/**
 * Main Post Grid Elementor Addon Class
 *
 * The init class that runs the Post Grid plugin.
 * Intended To make sure that the plugin's minimum requirements are met.
 *
 * You should only modify the constants to match your plugin's needs.
 *
 * Any custom code should go inside Plugin Class in the plugin.php file.
 * @since 1.0.0
 */
final class Dynamic_Elementor_Post_Grid {

	/**
	 * Plugin Version
	 *
	 * @since 1.0.0
	 * @var string The plugin version.
	 */
	const VERSION = DPGEA_VERSION;

	/**
	 * Minimum Elementor Version
	 *
	 * @since 1.0.0
	 * @var string Minimum Elementor version required to run the plugin.
	 */
	const MINIMUM_ELEMENTOR_VERSION = '3.0.0';

	/**
	 * Minimum PHP Version
	 *
	 * @since 1.0.0
	 * @var string Minimum PHP version required to run the plugin.
	 */
	const MINIMUM_PHP_VERSION = '5.6.20';

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function __construct() {

		// Init Plugin
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Load Textdomain
	 *
	 * Load plugin localization files.
	 * Fired by `init` action hook.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function i18n() {
		load_plugin_textdomain( 'dynamic-post-grid-elementor-addon' );
	}

	/**
	 * Initialize the plugin
	 *
	 * Validates that Elementor is already loaded.
	 * Checks for basic plugin requirements, if one check fail don't continue,
	 * if all check have passed include the plugin class.
	 *
	 * Fired by `plugins_loaded` action hook.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function init() {

		$this->define_constants();

		// Load translation
		load_plugin_textdomain( 'dynamic-post-grid-elementor-addon' );

		// Always load the standalone Shortcode Builder and its admin UI — works without Elementor.
		require_once( __DIR__ . '/inc/helper.php' );
		require_once( __DIR__ . '/includes/layouts-rest.php' );
		require_once( __DIR__ . '/includes/shortcode.php' );
		require_once( __DIR__ . '/includes/cache-api.php' );
		require_once( __DIR__ . '/includes/abilities.php' );
		require_once( __DIR__ . '/inc/blocks.php' );

		if ( is_admin() ) {
			require_once( __DIR__ . '/inc/admin.php' );
			require_once( __DIR__ . '/inc/admin-help.php' );
			\DEPG_Admin::instance();
			\DEPG_Admin_Help::instance();
		}

		// Elementor-specific files — only load when Elementor is active.
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		if ( ! version_compare( ELEMENTOR_VERSION, self::MINIMUM_ELEMENTOR_VERSION, '>=' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_elementor_version' ) );
			return;
		}

		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_php_version' ) );
			return;
		}

		require_once( __DIR__ . '/includes/Woo_Helper.php' );
		require_once( __DIR__ . '/includes/Layout_Loader.php' );
		require_once( __DIR__ . '/elementor-widgets.php' );
		
	}

	/**
	 * define plugin constants
	 *
	 * @void
	 */
	public function define_constants() {

		define( 'DEPG_FILE', __FILE__ );
		define( 'DEPG_PATH', __DIR__ );
		define( 'DEPG_URL', plugins_url( '', DEPG_FILE ) );
		define( 'DEPG_ASSETS', DEPG_URL . '/assets' );

	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have Elementor installed or activated.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_missing_main_plugin() {
		if( file_exists( WP_PLUGIN_DIR . '/elementor/elementor.php') ) {
			$notice_title = __('Activate Elementor', 'dynamic-post-grid-elementor-addon');
			$notice_url = wp_nonce_url('plugins.php?action=activate&plugin=elementor/elementor.php&plugin_status=all&paged=1', 'activate-plugin_elementor/elementor.php');
		} else {
			$notice_title = __('Install Elementor', 'dynamic-post-grid-elementor-addon');
			$notice_url = wp_nonce_url( self_admin_url('update.php?action=install-plugin&plugin=elementor'), 'install-plugin_elementor' );
		}

		$notice = sprintf(
			/* translators: requires plugin: 1: Dynamic Post Grid , 2: Elementor */
			esc_html__('%1$s requires %2$s to be installed and activated to function properly. %3$s', 'dynamic-post-grid-elementor-addon'),
			'<strong>' . esc_html__('Dynamic Post Grid Elementor Addon', 'dynamic-post-grid-elementor-addon') . '</strong>',
			'<strong>' . esc_html__('Elementor', 'dynamic-post-grid-elementor-addon') . '</strong>',
			'<a href="' . esc_url( $notice_url ) . '">' . $notice_title . '</a>'
		);

		printf('<div class="notice notice-warning is-dismissible"><p style="padding: 13px 0">%1$s</p></div>', wp_kses_post( $notice ) );
	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have a minimum required Elementor version.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_minimum_elementor_version() {
		$notice_title = __('Update Elementor', 'dynamic-post-grid-elementor-addon');
		$notice_url = wp_nonce_url( self_admin_url('update.php?action=upgrade-plugin&plugin=elementor/elementor.php'), 'upgrade-plugin_elementor/elementor.php');
	
		$notice = sprintf(
			/* translators: requires plugin: 1: Dynamic Post Grid , 2: Elementor */
			esc_html__('"%1$s" requires "%2$s" version %4$s or greater. %3$s', 'dynamic-post-grid-elementor-addon'),
			'<strong>' . esc_html__('Dynamic Post Grid Elementor Addon', 'dynamic-post-grid-elementor-addon') . '</strong>',
			'<strong>' . esc_html__('Elementor', 'dynamic-post-grid-elementor-addon') . '</strong>',
			'<a href="' . esc_url( $notice_url ) . '">' . $notice_title . '</a>',
			self::MINIMUM_ELEMENTOR_VERSION
		);
	
		printf('<div class="notice notice-warning is-dismissible"><p style="padding: 13px 0">%1$s</p></div>', wp_kses_post( $notice ) );
	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have a minimum required PHP version.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_minimum_php_version() {
		$notice = sprintf(
			/* translators: requires version: 1: Dynamic Post Grid , 2: php version */
			esc_html__('"%1$s" requires "%2$s" version %3$s or greater.', 'dynamic-post-grid-elementor-addon'),
			'<strong>' . esc_html__('Dynamic Post Grid Elementor Addon', 'dynamic-post-grid-elementor-addon') . '</strong>',
			'<strong>' . esc_html__('PHP', 'dynamic-post-grid-elementor-addon') . '</strong>',
			self::MINIMUM_PHP_VERSION
		);
	
		printf( '<div class="notice notice-warning is-dismissible"><p style="padding: 13px 0">%1$s</p></div>', wp_kses_post( $notice ) );
	}

}

// Instantiate Elementor_Post_Grid.
new Dynamic_Elementor_Post_Grid();
