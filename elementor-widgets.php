<?php
namespace DEPG;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
/**
 * Class Post_Grid_Main
 *
 * Main Plugin class
 * @since 1.0.0
 */
class Post_Grid_Main {

	/**
	 * Instance
	 *
	 * @since 1.0.0
	 * @access private
	 * @static
	 *
	 * @var Plugin The single instance of the class.
	 */
	private static $_instance = null;

	/**
	 * Instance
	 *
	 * Ensures only one instance of the class is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @return Plugin An instance of the class.
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * widget_style
	 *
	 * Load main style files.
	 *
	 * @since 1.0.0
	 * @access public
	 */

	public function widget_styles() {

		wp_register_style( 'depg-slick-style' , plugins_url( '/assets/vendors/slick/slick.css', __FILE__ ), array(), '1.8.0' );		
		wp_register_style( 'depg-slick-style' , plugins_url( '/assets/vendors/slick/slick.css', __FILE__ ), array(), '1.8.0' );
		wp_register_style( 'depg-slick-theme' , plugins_url( '/assets/vendors/slick/slick-theme.css', __FILE__ ), array(), '1.8.0' );		
		wp_register_style( 'depg-slick-style' , plugins_url( '/assets/vendors/slick/slick-theme.css', __FILE__ ), array(), '1.8.0' );
		wp_register_style( 'depg-grid' , plugins_url( '/assets/css/dwl-grid.css', __FILE__ ), array(), DPGEA_VERSION );
		wp_register_style( 'depg-fontawesome' , plugins_url( '/font/fontawesome/css/all.min.css', __FILE__ ), array(), '6.5.1' );
		wp_register_style( 'depg-main' , plugins_url( '/assets/css/main.css', __FILE__ ), array(), DPGEA_VERSION );

		wp_register_script( 'depg-slick' , plugins_url( '/assets/vendors/slick/slick.min.js', __FILE__ ), array('jquery'), '1.8.0', true );
		wp_register_script( 'depg-image-loaded' , plugins_url( '/assets/vendors/imageLoaded/imageLoaded.min.js', __FILE__ ), array('jquery'), '1.8.0', true );
		wp_register_script( 'depg-isotope' , plugins_url( '/assets/vendors/isotope/isotope.min.js', __FILE__ ), array('jquery'), '1.8.0', true );
		wp_register_script( 'depg-main' , plugins_url( '/assets/js/post-grid.js', __FILE__ ), array('jquery'), DPGEA_VERSION, true );

	}


	/**
	 * Registers Custom controls.
	 *
	 * @param object $controls_manager Controls Manager.
	 * @return void
	 */
	public function registerControls( $controls_manager ) {
		
		require_once( __DIR__ . '/widgets/Controls/ImageSelector.php' );
		
		$controls_manager->register( new ImageSelectorControl() );

	}

	/**
	 * Include Widgets files
	 *
	 * Load widgets files
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function include_widgets_files() {
		require_once( __DIR__ . '/widgets/post-grid.php' );
	}

	/**
	 * Register Widgets
	 *
	 * Register new Elementor widgets.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function register_widgets() {
		// Its is now safe to include Widgets files
		$this->include_widgets_files();

		// Register Widgets
		\Elementor\Plugin::instance()->widgets_manager->register( new Post_Grid_Widget() );
	}

	public function register_widget_category( $elements_manager ) {

		$elements_manager->add_category(
			'dwl-items',
			[
				'title' => __( 'DWL Elements', 'dynamic-post-grid-elementor-addon' ),
				'icon' => 'fa fa-plug',
			]
		);
	}

	/**
	 * Editor scripts
	 *
	 * Enqueue plugin javascripts integrations for Elementor editor.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function editor_scripts() {

		wp_enqueue_script( 'depg-slick' );
		wp_enqueue_script( 'depg-isotope' );
		wp_enqueue_script( 'depg-main' );

	}

	/**
	 * Enqueues the styles for the editor.
	 *
	 * This function is responsible for enqueuing the necessary styles for the editor. It includes the styles for the slick slider, slick slider theme, font awesome, grid, and main styles.
	 *
	 * @return void
	 */
	public function editor_styles(){

		
		wp_enqueue_style( 'depg-slick-style' );
		wp_enqueue_style( 'depg-slick-theme' );
		wp_enqueue_style( 'depg-fontawesome' );
		wp_enqueue_style( 'depg-grid' );
		wp_enqueue_style( 'depg-main' );
		

	}

	/**
	 *  Plugin class constructor
	 *
	 * Register plugin action hooks and filters
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function __construct() {

		// Register widget style
		add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'widget_styles' ] );

		// Register widgets
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_widget_category' ] );

		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'editor_scripts' ) );
		
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'editor_styles' ) );

		add_action( 'elementor/controls/register', [ $this, 'registerControls' ] );

	}
}

// Instantiate Plugin Class
Post_Grid_Main::instance();