<?php
namespace DEPG;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use DPG\Includes\Layout_Loader;

if (!defined('ABSPATH'))
	exit; // Exit if accessed directly

/**
 * @since 1.1.0
 */
class Post_Grid_Widget extends Widget_Base
{

	/**
	 * Retrieves the name of the blog posts.
	 *
	 * @return string The name of the blog posts.
	 */
	public function get_name()
	{
		return 'depg-blog-posts';
	}

	public function get_title()
	{
		return __('Post Grid', 'dynamic-post-grid-elementor-addon');
	}

	public function get_icon()
	{
		return 'eicon-post-list';
	}

	public function get_categories()
	{
		return ['dwl-items'];
	}

	public function get_keywords()
	{
		return ['post', 'grid', 'blog', 'archive', 'posts', 'woocommerce', 'product', 'list', 'slider'];
	}

	public function get_style_depends()
	{
		return ['depg-slick-style', 'depg-slick-theme', 'depg-fontawesome', 'depg-grid', 'depg-main'];
	}

	public function get_script_depends()
	{
		return ['depg-slick', 'depg-main'];
	}

	/**
	 * Retrieves all taxonomy terms for a given taxonomy.
	 *
	 * @param string $taxonomy The taxonomy to retrieve terms for. Defaults to 'category'.
	 * @return array An associative array of term IDs as keys and term names as values.
	 */
	private function get_all_taxonomy($taxonomy = 'category')
	{
		static $cache = array();

		if (isset($cache[$taxonomy])) {
			return $cache[$taxonomy];
		}

		$options = array();

		if (!empty($taxonomy)) {
			$terms = get_terms(
				array(
					'taxonomy' => $taxonomy,
					'hide_empty' => false,
				)
			);
			if (!empty($terms) && !is_wp_error($terms)) {
				foreach ($terms as $term) {
					if (isset($term->term_id, $term->name)) {
						$options[$term->term_id] = $term->name;
					}
				}
			}
		}

		$cache[$taxonomy] = $options;
		return $options;
	}


	protected function register_controls()
	{

		$this->dpga_content_layout_options();
		$this->dpga_content_options();
		$this->dpga_content_query_options();
		$this->dpga_content_advanced_query_options();
		$this->dpga_pagination_options();

		$this->dpga_style_layout_options();
		$this->dpga_style_box_options();
		$this->dpga_style_image_options();

		$this->dpga_style_price_options();
		// $this->dpga_style_button_options();
		$this->dpga_style_rating_options();
		$this->dpga_style_cat_options();
		$this->dpga_style_title_options();
		$this->dpga_style_meta_options();
		$this->dpga_style_term_options();
		$this->dpga_style_content_options();
		$this->dpga_style_readmore_options();

	}

	/**
	 * Content Layout Options.
	 */
	private function dpga_content_layout_options()
	{

		$this->start_controls_section(
			'section_layout',
			[
				'label' => esc_html__('Layout', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$this->add_control(
			'layout_type',
			[
				'label' => __('Layout Type', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => [
					'grid' => esc_html__('Grid', 'dynamic-post-grid-elementor-addon'),
					'list' => esc_html__('List', 'dynamic-post-grid-elementor-addon'),
					'slider' => esc_html__('Slider', 'dynamic-post-grid-elementor-addon'),
					// 'filter' => esc_html__( 'Filter', 'dynamic-post-grid-elementor-addon' ),
				],
			]
		);

		//Layout Style
		$this->add_control(
			'grid_style',
			[
				'label' => __('Grid Style', 'dynamic-post-grid-elementor-addon'),
				'type' => 'depg_image_selector',
				'options' => [
					'1' => [
						'title' => esc_html__('Layout 1', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-1.png',
					],
					'2' => [
						'title' => esc_html__('Layout 2', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-2.svg',
					],
					'3' => [
						'title' => esc_html__('Layout 3', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-3.svg',
					],
					'4' => [
						'title' => esc_html__('Layout 4', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-4.svg',
					],
					'5' => [
						'title' => esc_html__('Layout 5', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-5.svg',
					],
					'6' => [
						'title' => esc_html__('Layout 6', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-6.svg',
					],
					'7' => [
						'title' => esc_html__('Layout 7', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-7.svg',
					],
					'8' => [
						'title' => esc_html__('Layout 8', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-8.svg',
					],
					'9' => [
						'title' => esc_html__('Layout 9', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-9.svg',
					],
					'10' => [
						'title' => esc_html__('Layout 10', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-10.svg',
					],

					'11' => [
						'title' => esc_html__('Layout 11', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/grid-8.svg',
					],
				],
				'default' => '1',
				'condition' => [
					'layout_type' => 'grid',
				],
			]
		);

		// $this->add_control(
		// 	'grid_style',
		// 	[
		// 		'label' => __( 'Grid Style', 'dynamic-post-grid-elementor-addon' ),
		// 		'type' => Controls_Manager::SELECT,
		// 		'default' => '1',
		// 		'options' => [
		// 			'1' => esc_html__( 'Layout 1', 'dynamic-post-grid-elementor-addon' ),
		// 			'2' => esc_html__( 'Layout 2', 'dynamic-post-grid-elementor-addon' ),
		// 			'3' => esc_html__( 'Layout 3', 'dynamic-post-grid-elementor-addon' ),
		// 			'4' => esc_html__( 'Layout 4', 'dynamic-post-grid-elementor-addon' ),
		// 		],
		// 		'condition' => [
		// 			'layout_type' => 'grid',
		// 		],
		// 	]
		// );

		$this->add_control(
			'list_style',
			[
				'label' => __('List Style', 'dynamic-post-grid-elementor-addon'),
				'type' => 'depg_image_selector',
				'default' => '1',
				'options' => [
					'1' => [
						'title' => esc_html__('Layout 1', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/list-style-1.svg',
					],
					'2' => [
						'title' => esc_html__('Layout 2', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/list-style-2.svg',
					],
					'3' => [
						'title' => esc_html__('Layout 3', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/list-style-3.svg',
					],
					'4' => [
						'title' => esc_html__('Layout 4', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/list-style-4.svg',
					],
				],
				'condition' => [
					'layout_type' => 'list',
				],
			]
		);

		$this->add_control(
			'slider_style',
			[
				'label' => __('Slider Style', 'dynamic-post-grid-elementor-addon'),
				'type' => 'depg_image_selector',
				'default' => '1',
				'options' => [
					'1' => [
						'title' => esc_html__('Layout 1', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/slider-style-1.svg',
					],
					'2' => [
						'title' => esc_html__('Layout 2', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/slider-style-2.svg',
					],
					'3' => [
						'title' => esc_html__('Layout 3', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/slider-style-3.svg',
					],
					'4' => [
						'title' => esc_html__('Layout 4', 'dynamic-post-grid-elementor-addon'),
						'url' => DPGEA_URL . '/assets/icons/slider-style-4.svg',
					],
				],
				'condition' => [
					'layout_type' => 'slider',
				],
			]
		);

		$this->add_control(
			'filter_style',
			[
				'label' => __('Filter Style', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => '1',
				'options' => [
					'1' => esc_html__('Layout 1', 'dynamic-post-grid-elementor-addon'),
					'2' => esc_html__('Layout 2', 'dynamic-post-grid-elementor-addon'),
				],
				'condition' => [
					'layout_type' => 'filter',
				],
			]
		);

		$this->add_control(
			'filter_type',
			[
				'label' => __('Filter type', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => array(
					'category' => __('Categories', 'dynamic-post-grid-elementor-addon'),
					'post_tag' => __('Tag', 'dynamic-post-grid-elementor-addon'),
				),
				'condition' => [
					'layout_type' => 'filter',
				],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label' => __('Columns', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options' => [
					'1' => __('1', 'dynamic-post-grid-elementor-addon'),
					'2' => __('2', 'dynamic-post-grid-elementor-addon'),
					'3' => __('3', 'dynamic-post-grid-elementor-addon'),
					'4' => __('4', 'dynamic-post-grid-elementor-addon'),
				],
				'condition' => [
					'layout_type' => ['grid', 'slider'],
				],
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label' => esc_html__('Autoplay Speed', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::NUMBER,
				'default' => '4000',
				'placeholder' => esc_html__('Type your Autoplay Speed Number', 'dynamic-post-grid-elementor-addon'),
				'condition' => [
					'layout_type' => 'slider',
				],
			]
		);

		$this->add_control(
			'enable_autoplay',
			[
				'label' => esc_html__('Enable Autoplay', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => esc_html__('ON', 'dynamic-post-grid-elementor-addon'),
				'label_off' => esc_html__('OFF', 'dynamic-post-grid-elementor-addon'),
				'return_value' => 'yes',
				'default' => 'yes',
				'condition' => [
					'layout_type' => 'slider',
				],
			]
		);

		$this->add_control(
			'show_arrow',
			[
				'label' => esc_html__('Show Arrow', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => esc_html__('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => esc_html__('Hide', 'dynamic-post-grid-elementor-addon'),
				'return_value' => 'yes',
				'default' => 'yes',
				'condition' => [
					'layout_type' => 'slider',
				],
			]
		);

		$this->add_control(
			'show_slider_dots',
			[
				'label' => esc_html__('Show Dot navigation', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => esc_html__('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => esc_html__('Hide', 'dynamic-post-grid-elementor-addon'),
				'return_value' => 'yes',
				'default' => 'yes',
				'condition' => [
					'layout_type' => 'slider',
				],
			]
		);

		$this->end_controls_section();


	}

	/**
	 * Content Layout Options.
	 */
	private function dpga_content_options()
	{
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__('Content', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$this->add_control(
			'show_image',
			[
				'label' => __('Image', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name' => 'post_thumbnail',
				'exclude' => ['custom'],
				'default' => 'full',
				'prefix_class' => 'post-thumbnail-size-',
				'condition' => [
					'show_image' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_title',
			[
				'label' => __('Title', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label' => __('Title HTML Tag', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
					'div' => 'div',
					'span' => 'span',
					'p' => 'p',
				],
				'default' => 'h3',
				'condition' => [
					'show_title' => 'yes',
				],
			]
		);

		$this->add_control(
			'meta_data',
			[
				'label' => __('Meta Data', 'dynamic-post-grid-elementor-addon'),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'default' => ['author', 'date'],
				'multiple' => true,
				'options' => [
					'author' => __('Author', 'dynamic-post-grid-elementor-addon'),
					'date' => __('Date', 'dynamic-post-grid-elementor-addon'),
					'categories' => __('Categories', 'dynamic-post-grid-elementor-addon'),
					'tags' => __('Tags', 'dynamic-post-grid-elementor-addon'),
					'comments' => __('Comments', 'dynamic-post-grid-elementor-addon'),
				],
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_separator',
			[
				'label' => __('Separator Between', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'default' => '/',
				'selectors' => [
					'{{WRAPPER}} .post-grid-meta span + span:before' => 'content: "{{VALUE}}"',
				],
				// 'condition' => [
				// 	'meta_data!' => [],
				// ],
			]
		);

		$this->add_control(
			'show_excerpt',
			[
				'label' => __('Excerpt', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'excerpt_length',
			[
				'label' => __('Excerpt Length', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::NUMBER,
				/** This filter is documented in wp-includes/formatting.php */
				'condition' => [
					'show_excerpt' => 'yes',
				],
			]
		);


		$this->add_control(
			'show_read_more',
			[
				'label' => __('Read More', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'separator' => 'before',
			]
		);
		
		$this->add_control(
			'show_price',
			[
				'label' => __('Show Price (WooCommerce)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'separator' => 'before',
				'condition' => [
					'post_type' => 'product',
				],
			]
		);
		
		$this->add_control(
			'show_add_to_cart',
			[
				'label' => __('Show Add to Cart (WooCommerce)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'condition' => [
					'post_type' => 'product',
				],
			]
		);

		$this->add_control(
			'show_rating',
			[
				'label' => __('Show Rating (WooCommerce)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'condition' => [
					'post_type' => 'product',
				],
			]
		);

		$this->add_control(
			'show_sale_badge',
			[
				'label' => __('Show Sale Badge (WooCommerce)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'condition' => [
					'post_type' => 'product',
				],
			]
		);
		
		$this->add_control(
			'show_featured_badge',
			[
				'label' => __('Show Featured Badge (WooCommerce)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'dynamic-post-grid-elementor-addon'),
				'label_off' => __('Hide', 'dynamic-post-grid-elementor-addon'),
				'default' => 'yes',
				'condition' => [
					'post_type' => 'product',
				],
			]
		);
		
		$this->add_control(
			'read_more_text',
			[
				'label' => __('Read More Text', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'default' => __('Read More »', 'dynamic-post-grid-elementor-addon'),
				'condition' => [
					'show_read_more' => 'yes',
				],
			]
		);

		$this->add_control(
			'content_align',
			[
				'label' => __('Alignment', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'left' => [
						'title' => __('Left', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => __('Center', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => __('Right', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-right',
					],
				],
				'default' => 'left',
				'selectors' => [
					'{{WRAPPER}} .post-grid-inner' => 'text-align: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->end_controls_section();
	}
	private function dpga_pagination_options()
	{
		$this->start_controls_section(
			'section_pagination',
			[
				'label' => esc_html__('Pagination', 'dynamic-post-grid-elementor-addon'),
				'condition' => [
					'layout_type' => ['grid', 'list'],
				],
			]
		);

		$this->add_control(
			'pagination_type',
			[
				'label' => __('Pagination Type', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => [
					'none' => esc_html__('None', 'dynamic-post-grid-elementor-addon'),
					'numbers' => esc_html__('Numbers', 'dynamic-post-grid-elementor-addon'),
				],
			],

		);

		$this->add_control(
			'margin',
			[
				'label' => esc_html__('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%', 'em', 'rem', 'custom'],
				'default' => [
					'top' => 2,
					'right' => 0,
					'bottom' => 2,
					'left' => 0,
					'unit' => 'em',
					'isLinked' => false,
				],
				'selectors' => [
					'{{WRAPPER}} .depg-pagination-wrap' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'text_align',
			[
				'label' => esc_html__('Alignment', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => [
					'left' => [
						'title' => esc_html__('Left', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => esc_html__('Center', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => esc_html__('Right', 'dynamic-post-grid-elementor-addon'),
						'icon' => 'eicon-text-align-right',
					],
				],
				'default' => 'center',
				'toggle' => true,
				'selectors' => [
					'{{WRAPPER}} .depg-pagination-wrap' => 'text-align: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'text_color',
			[
				'label' => esc_html__('Text Color', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .depg-pagination-wrap .page-numbers' => 'color: {{VALUE}}',
				],
			]
		);


		$this->end_controls_section();


	}
	/**
	 * Content Query Options.
	 */
	private function dpga_content_query_options()
	{

		$this->start_controls_section(
			'section_query',
			[
				'label' => __('Query', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'post_type',
			[
				'label' => esc_html__('Post Source', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'options' => Helper::get_post_types(),
				'default' => 'post',
				'description' => '',
			]
		);


		//Common Filter
		$this->add_control(
			'common_filters_heading',
			[
				'label' => esc_html__('Common Filters:', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'classes' => '',
			]
		);

		$this->add_control(
			'include',
			[
				'label' => esc_html__('Include only', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'description' => esc_html__('Enter the post IDs separated by comma for include', 'dynamic-post-grid-elementor-addon'),
				'placeholder' => 'Eg. 10, 15, 17',
			]
		);

		$this->add_control(
			'per_page',
			[
				'label' => esc_html__('Limit', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::NUMBER,
				'description' => esc_html__('The number of posts to show. Enter -1 to show all found posts.', 'dynamic-post-grid-elementor-addon'),
			]
		);

		// $this->add_control(
		// 	'offset',
		// 	[
		// 		'label'       => esc_html__( 'Offset', 'dynamic-post-grid-elementor-addon' ),
		// 		'type'        => Controls_Manager::NUMBER,
		// 		'description' => esc_html__( 'Number of posts to skip. The offset parameter is ignored when post limit => -1 is used.', 'dynamic-post-grid-elementor-addon' ),
		// 	]
		// );


		// Advance Filter

		$this->add_control(
			'advanced_filters_heading',
			[
				'label' => esc_html__('Advanced Filters:', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
				'classes' => 'tpg-control-type-heading',
			]
		);

		$this->add_control(
			'relation',
			[
				'label' => esc_html__('Taxonomies Relation', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'OR',
				'options' => [
					'OR' => __('OR', 'dynamic-post-grid-elementor-addon'),
					'AND' => __('AND', 'dynamic-post-grid-elementor-addon'),
				],
			]
		);

		$this->add_control(
			'author',
			[
				'label' => esc_html__('By Author', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'label_block' => true,
				'options' => Helper::get_users(),
			]
		);

		$this->add_control(
			'post_keyword',
			[
				'label' => esc_html__('By Keyword', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => esc_html__('Search by keyword', 'dynamic-post-grid-elementor-addon'),
				'description' => esc_html__('Search by post title or content keyword', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$this->add_control(
			'date_range',
			[
				'label' => esc_html__('Date Range (Start to End)', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DATE_TIME,
				'placeholder' => 'Choose date...',
				'description' => esc_html__('NB: Enter DEL button for delete date range', 'dynamic-post-grid-elementor-addon'),
				'picker_options' => [
					'enableTime' => false,
					'mode' => 'range',
					'dateFormat' => 'M j, Y',
				],
			]
		);

		$this->add_control(
			'status',
			[
				'label' => esc_html__('Post Status', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'options' => Helper::getPostStatus(),
				'default' => 'publish',
			]
		);


		// $this->add_control(
		// 	'ignore_sticky_posts',
		// 	[
		// 		'label'        => esc_html__( 'Ignore sticky posts at the top', 'dynamic-post-grid-elementor-addon' ) . Helper::getProLabel(),
		// 		'type'         => Controls_Manager::SWITCHER,
		// 		'label_on'     => esc_html__( 'Yes', 'dynamic-post-grid-elementor-addon' ),
		// 		'label_off'    => esc_html__( 'No', 'dynamic-post-grid-elementor-addon' ),
		// 		'return_value' => 'yes',
		// 		'default'      => 'no',
		// 		'disabled'     => true,
		// 		'classes'        => Helper::hasPro() ? 'true' : 'dynamic-post-grid-hide',
		// 	]
		// );


		$this->add_control(
			'no_posts_found_text',
			[
				'label' => esc_html__('No post found Text', 'dynamic-post-grid-elementor-addon'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__('No posts found.', 'dynamic-post-grid-elementor-addon'),
				'placeholder' => esc_html__('Enter No post found', 'dynamic-post-grid-elementor-addon'),
				'separator' => 'before',
			]
		);



		// Post categories
		$this->add_control(
			'post_categories',
			[
				'label' => __('Categories', 'dynamic-post-grid-elementor-addon'),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'options' => $this->get_all_taxonomy(),
				'condition' => [
					'post_type' => 'post',
				]
			]
		);

		// Post Tags
		$this->add_control(
			'post_tags',
			[
				'label' => __('Tags', 'dynamic-post-grid-elementor-addon'),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'options' => $this->get_all_taxonomy('post_tag'),
				'condition' => [
					'post_type' => 'post',
				]
			]
		);

		// product categories
		$this->add_control(
			'product_categories',
			[
				'label' => __('Categories', 'dynamic-post-grid-elementor-addon'),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'options' => $this->get_all_taxonomy("product_cat"),
				'condition' => [
					'post_type' => 'product'
				]
			]
		);

		// product Tags
		$this->add_control(
			'product_tags',
			[
				'label' => __('Tags', 'dynamic-post-grid-elementor-addon'),
				'label_block' => true,
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'options' => $this->get_all_taxonomy("product_tag"),
				'condition' => [
					'post_type' => 'product'
				]
			]
		);

		$this->add_control(
			'advanced',
			[
				'label' => __('Advanced', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'orderby',
			[
				'label' => __('Order By', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => Helper::getOrderBy(),
			]
		);

		$this->add_control(
			'order',
			[
				'label' => __('Order', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'desc',
				'options' => [
					'asc' => __('ASC', 'dynamic-post-grid-elementor-addon'),
					'desc' => __('DESC', 'dynamic-post-grid-elementor-addon'),
				],
			]
		);

		$this->end_controls_section();

	}

	/**
	 * Content Advanced Query Options.
	 */
	private function dpga_content_advanced_query_options()
	{
		$this->start_controls_section(
			'section_advanced_query',
			[
				'label' => __('Advanced Query', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'exclude',
			[
				'label' => esc_html__('Exclude', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'description' => esc_html__('Enter the post IDs separated by comma to exclude', 'dynamic-post-grid-elementor-addon'),
				'placeholder' => 'Eg. 10, 15, 17',
			]
		);

		$this->add_control(
			'offset',
			[
				'label' => esc_html__('Offset', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::NUMBER,
				'description' => esc_html__('Number of posts to skip.', 'dynamic-post-grid-elementor-addon'),
				'default' => 0,
				'min' => 0,
			]
		);

		$this->add_control(
			'ignore_sticky_posts',
			[
				'label' => esc_html__('Ignore Sticky Posts', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => esc_html__('Yes', 'dynamic-post-grid-elementor-addon'),
				'label_off' => esc_html__('No', 'dynamic-post-grid-elementor-addon'),
				'return_value' => 'yes',
				'default' => 'no',
			]
		);

		$this->add_control(
			'post_parent',
			[
				'label' => esc_html__('Post Parent ID', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::NUMBER,
				'description' => esc_html__('Enter a parent post ID to show only child posts.', 'dynamic-post-grid-elementor-addon'),
				'min' => 0,
			]
		);

		$this->add_control(
			'advanced_query_heading',
			[
				'label' => esc_html__('Meta Query', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$meta_repeater = new Repeater();

		$meta_repeater->add_control(
			'meta_key',
			[
				'label' => esc_html__('Meta Key', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => esc_html__('custom_field_key', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$meta_repeater->add_control(
			'meta_value',
			[
				'label' => esc_html__('Meta Value', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__('For multiple values, separate with commas. For BETWEEN, use two values separated by comma.', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$meta_repeater->add_control(
			'meta_compare',
			[
				'label' => esc_html__('Compare', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => '=',
				'options' => [
					'=' => '=',
					'!=' => '!=',
					'>' => '>',
					'>=' => '>=',
					'<' => '<',
					'<=' => '<=',
					'LIKE' => 'LIKE',
					'NOT LIKE' => 'NOT LIKE',
					'IN' => 'IN',
					'NOT IN' => 'NOT IN',
					'BETWEEN' => 'BETWEEN',
					'NOT BETWEEN' => 'NOT BETWEEN',
					'EXISTS' => 'EXISTS',
					'NOT EXISTS' => 'NOT EXISTS',
				],
			]
		);

		$meta_repeater->add_control(
			'meta_type',
			[
				'label' => esc_html__('Meta Type', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'CHAR',
				'options' => [
					'CHAR' => 'CHAR',
					'NUMERIC' => 'NUMERIC',
					'DECIMAL' => 'DECIMAL',
					'DATE' => 'DATE',
					'DATETIME' => 'DATETIME',
					'TIME' => 'TIME',
					'BINARY' => 'BINARY',
					'SIGNED' => 'SIGNED',
					'UNSIGNED' => 'UNSIGNED',
				],
			]
		);

		$this->add_control(
			'meta_query_list',
			[
				'label' => esc_html__('Meta Query Clauses', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::REPEATER,
				'fields' => $meta_repeater->get_controls(),
				'title_field' => '{{{ meta_key }}}',
				'description' => esc_html__('Add custom field filtering conditions.', 'dynamic-post-grid-elementor-addon'),
			]
		);

		$this->add_control(
			'meta_query_relation',
			[
				'label' => esc_html__('Meta Query Relation', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SELECT,
				'default' => 'AND',
				'options' => [
					'AND' => __('AND', 'dynamic-post-grid-elementor-addon'),
					'OR' => __('OR', 'dynamic-post-grid-elementor-addon'),
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Layout Options.
	 */
	private function dpga_style_layout_options()
	{

		// Layout.
		$this->start_controls_section(
			'section_layout_style',
			[
				'label' => __('Layout', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'layout_type!' => 'slider',
				],
			]
		);

		// Columns margin.
		$this->add_control(
			'grid_style_columns_margin',
			[
				'label' => __('Columns gap', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SLIDER,
				'default' => [
					'size' => 0,
				],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .dpg-row' => 'grid-column-gap: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row' => 'grid-column-gap: {{SIZE}}{{UNIT}}',
				],
				'condition' => [
					'layout_type!' => 'slider',
				],
			]
		);

		// Row margin.
		$this->add_control(
			'grid_style_rows_margin',
			[
				'label' => __('Rows gap', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SLIDER,
				'default' => [
					'size' => 0,
				],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .dpg-row' => 'grid-row-gap: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row' => 'grid-column-gap: {{SIZE}}{{UNIT}}',
				],
				'condition' => [
					'layout_type!' => 'slider',
				],
			]
		);

		$this->end_controls_section();

	}

	/**
	 * Style Box Options.
	 */
	private function dpga_style_box_options()
	{

		// Box.
		$this->start_controls_section(
			'section_box',
			[
				'label' => __('Box', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Image border radius.
		$this->add_control(
			'grid_box_border_width',
			[
				'label' => __('Border Widget', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%'],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .post-grid-inner' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				],
			]
		);

		// Border Radius.
		$this->add_control(
			'grid_style_border_radius',
			[
				'label' => __('Border Radius', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SLIDER,
				'default' => [
					'size' => 0,
				],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 200,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .post-grid-inner' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner' => 'border-radius: {{SIZE}}{{UNIT}}',
				],
			]
		);

		// Box internal padding.
		$this->add_responsive_control(
			'grid_items_style_padding',
			[
				'label' => __('Padding', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%'],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .post-grid-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				],
			]
		);

		$this->start_controls_tabs('grid_button_style');

		// Normal tab.
		$this->start_controls_tab(
			'grid_button_style_normal',
			[
				'label' => __('Normal', 'dynamic-post-grid-elementor-addon'),
			]
		);

		// Normal background color.
		$this->add_control(
			'grid_button_style_normal_bg_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background Color', 'dynamic-post-grid-elementor-addon'),
				'separator' => '',
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .post-grid-inner' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner' => 'background-color: {{VALUE}};',
				],
			]
		);

		// Normal border color.
		$this->add_control(
			'grid_button_style_normal_border_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'separator' => '',
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner' => 'border-color: {{VALUE}}',
					'{{WRAPPER}} .depg-list-container .post-grid-inner' => 'border-color: {{VALUE}}',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner' => 'border-color: {{VALUE}}',
				],
			]
		);

		// Normal box shadow.
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'grid_button_style_normal_box_shadow',
				'selector' => '{{WRAPPER}} .depg-grid-container .post-grid-inner,
								{{WRAPPER}} .depg-list-container .post-grid-inner,
								{{WRAPPER}} .depg-slider-container .post-grid-inner',
			]
		);

		$this->end_controls_tab();

		// Hover tab.
		$this->start_controls_tab(
			'grid_button_style_hover',
			[
				'label' => __('Hover', 'dynamic-post-grid-elementor-addon'),
			]
		);

		// Hover background color.
		$this->add_control(
			'grid_button_style_hover_bg_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background Color', 'dynamic-post-grid-elementor-addon'),
				'separator' => '',
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner:hover' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .post-grid-inner:hover' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		// Hover border color.
		$this->add_control(
			'grid_button_style_hover_border_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'separator' => '',
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-inner:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .post-grid-inner:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .post-grid-inner:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		// Hover box shadow.
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'grid_button_style_hover_box_shadow',
				'selector' => '{{WRAPPER}} .depg-grid-container .post-grid-inner:hover, {{WRAPPER}} .depg-list-container .post-grid-inner:hover, {{WRAPPER}} .depg-slider-container .post-grid-inner:hover',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

	}

	/**
	 * Style Image Options.
	 */
	private function dpga_style_image_options()
	{
		// Box.
		$this->start_controls_section(
			'section_image',
			[
				'label' => __('Image', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Image border radius.
		$this->add_control(
			'grid_image_border_radius',
			[
				'label' => __('Border Radius', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%'],
				'selectors' => [
					'{{WRAPPER}} .post-grid-inner .post-grid-thumbnail img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-list-inner .post-grid-thumbnail img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-slider-inner .post-grid-thumbnail img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => array(
					'grid_style' => array('1', '2', '3', '6', '11')
				)
			]
		);

		$this->add_responsive_control(
			'grid_style_image_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .post-grid-inner .post-grid-thumbnail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-list-inner .post-grid-thumbnail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-slider-inner .post-grid-thumbnail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-list-image-wrap .post-grid-thumbnail' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition' => array(
					'grid_style' => array('1', '2', '3', '6', '11')
				)
			]
		);

		$this->add_responsive_control(
			'grid_style_image_height',
			[
				'label' => __('Height', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 200,
						'max' => 1000,
						'step' => 5,
					],
				],
				'default' => [
					'unit' => 'px',
					'size' => 270,
				],
				'selectors' => [
					'{{WRAPPER}} .depg-thubnail-wrap .post-grid-thumbnail img' => 'height: {{SIZE}}{{UNIT}};',
				],
				'condition' => array(
					'grid_style' => array('4', '5')
				)
			]
		);

		$this->end_controls_section();

	}

	/**
	 * Style > Catecategory.
	 */
	private function dpga_style_cat_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_cate_style',
			[
				'label' => __('Category', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Catecategory typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_cat_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector' => '{{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .degp-term-meta > a,
						   {{WRAPPER}} .dpg-product-categories a',
			]
		);

		$this->start_controls_tabs('grid_cat_color_style');

		// Normal tab.
		$this->start_controls_tab(
			'grid_cat_style_normal',
			array(
				'label' => esc_html__('Normal', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Catecategory color.
		$this->add_control(
			'grid_cat_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),

				'selectors' => [
					'{{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .degp-term-meta > a, {{WRAPPER}} .dpg-product-categories a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .degp-term-meta a::after' => 'background: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-11 .degp-term-meta > a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-11 .degp-term-meta a::after' => 'background: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		// Hover tab.
		$this->start_controls_tab(
			'grid_cat_style_hover',
			array(
				'label' => esc_html__('Hover', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Catecategory hover color.
		$this->add_control(
			'grid_cat_style_hover_color',
			array(
				'type' => Controls_Manager::COLOR,
				'label' => esc_html__('Color', 'dynamic-post-grid-elementor-addon'),
				'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => array(
					'{{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .degp-term-meta > a:hover, {{WRAPPER}} .dpg-product-categories a:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-11 .degp-term-meta > a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		// catecategory margin.
		$this->add_responsive_control(
			'grid_cat_style_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .degp-term-meta' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > price.
	 */
	private function dpga_style_price_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_price_style',
			[
				'label' => __('Price', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'post_type' => 'product',
				)
			]
		);

		// Price typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_price_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector' => '{{WRAPPER}} .woocommerce-Price-amount',
			]
		);

		// Price color.
		$this->add_control(
			'grid_price_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .woocommerce-Price-amount' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > Button.
	 */

	 private function dpga_style_button_options()
	{
		// shop now button
		$this->start_controls_section(
			'shop_now_button',
			[
				'label' => esc_html__( 'Button', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'post_type' => 'product',
				)
			]
		);

		$this->add_control(
			'view_product_icon',
			[
				'label'   => esc_html__( 'View Product Icon', 'your-textdomain' ),
				'type'    => \Elementor\Controls_Manager::ICONS,
				'default' => [
					'value'   => 'fas fa-eye', 
					'library' => 'fa-solid',
				],
				'recommended' => [
					'fa-solid' => [
						'eye',
						'search',
						'link',
					],
				],
			]
		);

		$this->add_control(
			'add_to_cart_icon',
			[
				'label'   => esc_html__( 'Add to Cart Icon', 'your-textdomain' ),
				'type'    => \Elementor\Controls_Manager::ICONS,
				'default' => [
					'value'   => 'fas fa-cart-shopping',
					'library' => 'fa-solid',
				],
				'recommended' => [
					'fa-solid' => [
						'cart-shopping',
						'bag-shopping',
						'shopping-basket',
					],
				],
			]
		);

		$this->add_control(
			'posts_button_heading',
			[
				'label' => __( 'Button', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::HEADING,
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label' => __( 'Normal', 'dynamic-post-grid-elementor-addon' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label' => __( 'Text Color', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					'{{WRAPPER}} .dpg-product-add-to-cart a' => 'fill: {{VALUE}}; color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'background',
				'label' => __( 'Background', 'dynamic-post-grid-elementor-addon' ),
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .dpg-product-add-to-cart a',
				'fields_options' => [
					'background' => [
						'default' => 'classic',
					],
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label' => __( 'Hover', 'dynamic-post-grid-elementor-addon' ),
			]
		);

		$this->add_control(
			'hover_color',
			[
				'label' => __( 'Text Color', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .dpg-product-add-to-cart a:hover, {{WRAPPER}} .dpg-product-add-to-cart a:focus' => 'color: {{VALUE}};',
					'{{WRAPPER}} .dpg-product-add-to-cart a:hover svg, {{WRAPPER}} .dpg-product-add-to-cart a:focus svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name' => 'button_background_hover',
				'label' => __( 'Background', 'dynamic-post-grid-elementor-addon' ),
				'types' => [ 'classic', 'gradient' ],
				'exclude' => [ 'image' ],
				'selector' => '{{WRAPPER}} .dpg-product-add-to-cart a:hover, {{WRAPPER}} .dpg-product-add-to-cart a:focus',
				'fields_options' => [
					'background' => [
						'default' => 'classic',
					],
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label' => __( 'Border Color', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::COLOR,
				'condition' => [
					'border_border!' => '',
				],
				'selectors' => [
					'{{WRAPPER}} .dpg-product-add-to-cart a:hover, {{WRAPPER}} .dpg-product-add-to-cart a:focus' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'hover_animation',
			[
				'label' => __( 'Hover Animation', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::HOVER_ANIMATION,
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name' => 'border',
				'selector' => '{{WRAPPER}} .dpg-product-add-to-cart a',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'border_radius',
			[
				'label' => __( 'Border Radius', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .dpg-product-add-to-cart a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'button_box_shadow',
				'selector' => '{{WRAPPER}} .dpg-product-add-to-cart a',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .dpg-product-add-to-cart a',
			]
		);

		$this->add_responsive_control(
			'text_padding',
			[
				'label' => __( 'Padding', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .dpg-product-add-to-cart a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator' => 'before',
			]
		);

		$this->end_controls_section();

		
	}

	/**
	 * Style > Button.
	 */
	private function dpga_style_rating_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_rating_style',
			[
				'label' => __('Rating', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'post_type' => 'product',
				)
				
			]
		);

		// Title color.
		$this->add_control(
			'grid_rating_style_color',
			[
				'label' => __( 'Color', 'dynamic-post-grid-elementor-addon' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .custom-star-rating i' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}


	/**
	 * Style > Title.
	 */
	private function dpga_style_title_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_title_style',
			[
				'label' => __('Title', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Title typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_title_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_PRIMARY,
				],
				'selector' => '{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .dwl-post-title > a,
							   {{WRAPPER}} .depg-list-container .post-grid-text-wrap .dwl-post-title > a,
							   {{WRAPPER}} .depg-slider-container .post-slider-excerpt-wrap .dwl-post-title > a,
							   {{WRAPPER}} .depg-title-wrap .dwl-post-title > a,
							   {{WRAPPER}} .depg-slider-container .post-grid-text-wrap .dwl-post-title > a,
							   {{WRAPPER}} .depg-grid-layout-9 .post-grid-inner-style-9 .dwl-post-title > a,
							   {{WRAPPER}} .depg-grid-layout-9 .post-grid-title-meta .dwl-post-title > a,
							   {{WRAPPER}} .degp-overlay-post-content-wrap .dwl-post-title > a',
			]
		);

		$this->start_controls_tabs('grid_title_color_style');

		// Normal tab.
		$this->start_controls_tab(
			'grid_title_style_normal',
			array(
				'label' => esc_html__('Normal', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Title color.
		$this->add_control(
			'grid_title_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),

				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-list-container .post-grid-text-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-slider-container .post-slider-excerpt-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-title-wrap .dwl-post-title > a,
					 {{WRAPPER}} .degp-overlay-post-content-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-inner-style-9 .dwl-post-title > a,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-title-meta .dwl-post-title > a,
					 {{WRAPPER}} .depg-slider-container .post-grid-text-wrap .dwl-post-title > a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		// Hover tab.
		$this->start_controls_tab(
			'grid_title_style_hover',
			array(
				'label' => esc_html__('Hover', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Title hover color.
		$this->add_control(
			'grid_title_style_hover_color',
			array(
				'type' => Controls_Manager::COLOR,
				'label' => esc_html__('Color', 'dynamic-post-grid-elementor-addon'),
				'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => array(
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-list-container .post-grid-text-wrap .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-title-wrap .dwl-post-title > a:hover,
					 {{WRAPPER}} .degp-overlay-post-content-wrap .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-grid-layout-10 .post-grid-text-wrap .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-inner-style-9 .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-title-meta .dwl-post-title > a:hover,
					 {{WRAPPER}} .depg-slider-container .post-grid-text-wrap .dwl-post-title > a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		// Title margin.
		$this->add_responsive_control(
			'grid_title_style_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-list-container .post-grid-text-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-inner-style-9 .dwl-post-title,
					 {{WRAPPER}} .depg-grid-layout-9 .post-grid-title-meta .dwl-post-title,
					 {{WRAPPER}} .degp-overlay-post-content-wrap .dwl-post-title > a,
					 {{WRAPPER}} .depg-slider-container .post-grid-text-wrap .dwl-post-title > a' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > Meta.
	 */
	private function dpga_style_meta_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_meta_style',
			[
				'label' => __('Meta', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Meta typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_meta_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .post-grid-meta span,
				{{WRAPPER}}  .depg-list-date,
				{{WRAPPER}}  .depg-slider-container.depg-slider-layout-4 .depg-post-slider .fa-user:before,
				{{WRAPPER}} .degp-meta-data a,
				{{WRAPPER}} .dpg-badge',
			]
		);

		// Meta color.
		$this->add_control(
			'grid_meta_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .post-grid-meta span' => 'color: {{VALUE}};',
					'{{WRAPPER}} .post-grid-meta a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .degp-meta-data a' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-date-date' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .depg-post-slider .fa-user:before' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-9 article:hover .post-grid-title-meta-wraper .post-grid-meta span' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-grid-layout-10 .post-grid-meta .author-wrap' => 'border-color: {{VALUE}};',
				],
			]
		);

		// Meta margin.
		$this->add_responsive_control(
			'grid_meta_style_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .post-grid-text-wrap .post-grid-meta' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-grid-inner .post-grid-meta span' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-grid-meta span' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > Meta.
	 */
	private function dpga_style_term_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_term_style',
			[
				'label' => __('Taxonomy', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'grid_style' => array('4', '5', '6'),
					'list_style' => array('3'),
					'slider_style' => array('2', '3'),
				)
			]
		);

		// Meta typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_term_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .degp-term-meta a'
			]
		);

		$this->start_controls_tabs('grid_term_color_style');


		$this->start_controls_tab(
			'grid_term_style_normal',
			array(
				'label' => esc_html__('Normal', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Meta color.
		$this->add_control(
			'grid_term_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a' => 'color: {{value}}'
				]
			]
		);

		$this->add_control(
			'grid_term_border_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a' => 'border-color: {{value}}'
				]
			]
		);

		$this->add_control(
			'grid_term_bg_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a' => 'background: {{value}}'
				]
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'grid_term_style_hover',
			array(
				'label' => esc_html__('Hover', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Meta color.
		$this->add_control(
			'grid_term_style_color_hover',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a:hover' => 'color: {{value}}'
				]
			]
		);

		$this->add_control(
			'grid_term_border_color_hover',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a:hover' => 'border-color: {{value}}'
				]
			]
		);

		$this->add_control(
			'grid_term_bg_color_hover',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .degp-term-meta a:hover' => 'background: {{value}}'
				]
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style > Content.
	 */
	private function dpga_style_content_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_content_style',
			[
				'label' => __('Content', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		// Content typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_content_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_TEXT,
				],
				'selector' => '{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt p,
					{{WRAPPER}} .post-grid-inner .post-grid-excerpt,
					{{WRAPPER}} .depg-grid-layout-4 .dpg-product-short-description p,
					{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt,
					{{WRAPPER}} .degp-overlay-post-content-wrap .post-grid-excerpt,
					{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap p',

			]
		);

		// Content color.
		$this->add_control(
			'grid_content_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
			'global' => [
				'default' => Global_Colors::COLOR_TEXT,
			],
				'selectors' => [
					'{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt p, {{WRAPPER}} .depg-grid-layout-4 .dpg-product-short-description p' => 'color: {{VALUE}};',
					'{{WRAPPER}} .post-grid-inner .post-grid-excerpt' => 'color: {{VALUE}};',
					'{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt' => 'color: {{VALUE}};',
					'{{WRAPPER}} .degp-overlay-post-content-wrap .post-grid-excerpt' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-main.depg-grid-layout-7 .dpg-product-short-description p' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap p' => 'color: {{VALUE}};',
				],
			]
		);

		// Content margin
		$this->add_responsive_control(
			'grid_content_style_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt p, ' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-grid-text-wrap .post-grid-excerpt' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .post-grid-inner .post-grid-excerpt' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .degp-overlay-post-content-wrap .post-grid-excerpt' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style > Readmore.
	 */
	private function dpga_style_readmore_options()
	{
		// Tab.
		$this->start_controls_section(
			'section_grid_readmore_style',
			[
				'label' => __('Read More', 'dynamic-post-grid-elementor-addon'),
				'tab' => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_read_more' => 'yes',
				],
			]
		);

		// Readmore typography.
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name' => 'grid_readmore_style_typography',
				'global' => [
					'default' => Global_Typography::TYPOGRAPHY_ACCENT,
				],
				'selector' => '{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline,
								{{WRAPPER}} .depg-list-container .post-grid-text-wrap .read-more-btn-outline,
								{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a,
								{{WRAPPER}} .depg-slider-container .post-grid-text-wrap .read-more-btn-outline',
			]
		);

		$this->start_controls_tabs('grid_readmore_color_style');

		// Normal tab.
		$this->start_controls_tab(
			'grid_readmore_style_normal',
			array(
				'label' => esc_html__('Normal', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Readmore color.
		$this->add_control(
			'grid_readmore_style_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Color', 'dynamic-post-grid-elementor-addon'),
				'global' => [
					'default' => Global_Colors::COLOR_TEXT,
				],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .post-grid-text-wrap .read-more-btn-outline' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .post-grid-text-wrap .read-more-btn-outline' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'color: {{VALUE}};',
				],
			]
		);

		// Readmore background color.
		$this->add_control(
			'grid_readmore_style_background_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'background-color: {{VALUE}};',
				],
			]
		);

		// Readmore border color.
		$this->add_control(
			'grid_readmore_style_border_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		// Hover tab.
		$this->start_controls_tab(
			'grid_readmore_style_color_hover_tab',
			array(
				'label' => esc_html__('Hover', 'dynamic-post-grid-elementor-addon'),
			)
		);

		// Readmore hover color.
		$this->add_control(
			'grid_readmore_style_hover_color',
			array(
				'type' => Controls_Manager::COLOR,
				'label' => esc_html__('Color', 'dynamic-post-grid-elementor-addon'),
				'global' => [
					'default' => Global_Colors::COLOR_PRIMARY,
				],
				'selectors' => array(
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		// Readmore hover background color.
		$this->add_control(
			'grid_readmore_style_hover_background_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Background Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline:hover' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline:hover' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline:hover' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		// Readmore hover border color.
		$this->add_control(
			'grid_readmore_style_hover_border_color',
			[
				'type' => Controls_Manager::COLOR,
				'label' => __('Border Color', 'dynamic-post-grid-elementor-addon'),
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		// Readmore border width.
		$this->add_control(
			'grid_readmore_style_border_width',
			[
				'type' => Controls_Manager::DIMENSIONS,
				'label' => __('Border Width', 'dynamic-post-grid-elementor-addon'),
				'separator' => 'before',
				'size_units' => array('px'),
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				],
			]
		);

		// Readmore border radius.
		$this->add_control(
			'grid_readmore_style_border_radius',
			array(
				'label' => esc_html__('Border Radius', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::SLIDER,
				'default' => array(
					'size' => 0,
				),
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'border-radius: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'border-radius: {{SIZE}}{{UNIT}}',
				),
			)
		);

		// Readmore button padding.
		$this->add_responsive_control(
			'grid_readmore_style_button_padding',
			array(
				'label' => esc_html__('Padding', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => array('px'),
				'selectors' => array(
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				),
			)
		);

		// Readmore margin.
		$this->add_responsive_control(
			'grid_readmore_style_margin',
			[
				'label' => __('Margin', 'dynamic-post-grid-elementor-addon'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'selectors' => [
					'{{WRAPPER}} .depg-grid-container .post-grid-text-wrap .read-more-btn-outline' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-list-container .dpg-row .read-more-btn-outline' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container .read-more-btn-outline' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
					'{{WRAPPER}} .depg-slider-container.depg-slider-layout-4 .post-slider-excerpt-wrap a' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
 * Build WP_Query arguments from widget settings.
 *
 * @param array $settings The widget settings.
 * @return array The query arguments.
 */
private function build_query_args($settings) {
    $post_type = !empty($settings['post_type']) ? $settings['post_type'] : 'post';
    $posts_per_page = !empty($settings['per_page']) ? absint($settings['per_page']) : get_option('posts_per_page');
    // $post_status = !empty($settings['status']) ? $settings['status'] : 'publish';

    $paged = get_query_var('paged') ? absint(get_query_var('paged')) : 1;

	    $query_args = [
	        'post_type'      => $post_type,
	        'posts_per_page' => $posts_per_page,
	        // 'status'         => $post_status,
	        'paged'          => $paged,
	    ];


		 // Support multiple post statuses
	    if (!empty($settings['status'])) {
	        $statuses = is_array($settings['status']) ? $settings['status'] : array_map('trim', explode(',', $settings['status']));
	        $query_args['post_status'] = $statuses;
	    } else {
	        $query_args['post_status'] = 'publish';
	    }

	    if (!empty($settings['orderby'])) {
	        $query_args['orderby'] = $settings['orderby'];
	    }

	    if (!empty($settings['order'])) {
	        $query_args['order'] = $settings['order'];
	    }

	    if (!empty($settings['offset'])) {
	        $query_args['offset'] = absint($settings['offset']);
	    }

	    $tax_query = [];
	    $tax_relation = 'OR';
	    if (!empty($settings['relation']) && in_array($settings['relation'], ['AND', 'OR'], true)) {
	        $tax_relation = $settings['relation'];
	    }

	    if (!empty($settings['post_categories'])) {
	        $tax_query[] = [
	            'taxonomy' => 'category',
	            'field'    => 'term_id',
	            'terms'    => $settings['post_categories'],
	        ];
	    }
		

	    if (!empty($settings['post_tags'])) {
	        $tax_query[] = [
	            'taxonomy' => 'post_tag',
	            'field'    => 'term_id',
	            'terms'    => $settings['post_tags'],
	        ];
	    }

		if (!empty($settings['product_categories'])) {
			$tax_query[] = [
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $settings['product_categories'],
			];
		}

		if (!empty($settings['product_tags'])) {
			$tax_query[] = [
				'taxonomy' => 'product_tag',
				'field'    => 'term_id',
				'terms'    => $settings['product_tags'],
			];
		}

		if (!empty($tax_query)) {
			$tax_query = array_merge( [ 'relation' => $tax_relation ], $tax_query );
			$query_args['tax_query'] = $tax_query;
		}



    if (!empty($settings['date_range']) && strpos($settings['date_range'], 'to')) {
        $date_range = explode('to', $settings['date_range']);
        $query_args['date_query'] = [
            [
                'after'     => trim($date_range[0]),
                'before'    => trim($date_range[1]),
                'inclusive' => true,
            ],
        ];
    }

    if (!empty($settings['post_keyword'])) {
        $query_args['s'] = $settings['post_keyword'];
    }

    if (!empty($settings['include'])) {
        $included_ids = array_map('trim', explode(',', $settings['include']));
        $query_args['post__in'] = array_unique($included_ids);
    }

    if (!empty($settings['exclude'])) {
        $excluded_ids = array_map('trim', explode(',', $settings['exclude']));
        $query_args['post__not_in'] = array_unique($excluded_ids);
    }

    if (!empty($settings['ignore_sticky_posts']) && 'yes' === $settings['ignore_sticky_posts']) {
        $query_args['ignore_sticky_posts'] = true;
    }

    if (!empty($settings['post_parent'])) {
        $query_args['post_parent'] = absint($settings['post_parent']);
    }

    if (!empty($settings['meta_query_list'])) {
        $meta_query = [];
        foreach ($settings['meta_query_list'] as $item) {
            if (!empty($item['meta_key'])) {
                $clause = [
                    'key'     => $item['meta_key'],
                    'compare' => !empty($item['meta_compare']) ? $item['meta_compare'] : '=',
                ];

                if (!empty($item['meta_value'])) {
                    $value = $item['meta_value'];
                    if (in_array($clause['compare'], ['IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN'])) {
                        $value = array_map('trim', explode(',', $value));
                    }
                    $clause['value'] = $value;
                }

                if (!empty($item['meta_type'])) {
                    $clause['type'] = $item['meta_type'];
                }

                $meta_query[] = $clause;
            }
        }

        if (!empty($meta_query)) {
            $relation = !empty($settings['meta_query_relation']) ? $settings['meta_query_relation'] : 'AND';
            $meta_query['relation'] = $relation;
            $query_args['meta_query'] = $meta_query;
        }
    }

    return $query_args;
}

	/**
	 * Prepare layout content settings.
	 *
	 * @param array $settings The widget settings.
	 * @return array The structured content settings.
	 */
	private function build_content_settings($settings) {
		$contentSettings = [];
	
		$map = [
			'show_image',
			'show_title',
			'show_excerpt',
			'show_read_more',
			'show_price',
			'show_add_to_cart',
			'show_rating',
			'show_sale_badge',
			'show_featured_badge',
		];
	
		foreach ($map as $key) {
			if (!empty($settings[$key]) && $settings[$key] === 'yes') {
				$contentSettings[$key] = true;
			}
		}
	
		if (!empty($settings['columns'])) {
			$contentSettings['columns'] = $settings['columns'];
		}
		if (!empty($settings['columns_tablet'])) {
			$contentSettings['columns_tablet'] = $settings['columns_tablet'];
		}
		if (!empty($settings['columns_mobile'])) {
			$contentSettings['columns_mobile'] = $settings['columns_mobile'];
		}
	
		return $contentSettings;
	}

	/**
	 * Get layout container and wrapper class names based on layout type.
	 *
	 * @param array $settings The widget settings.
	 * @return array Associative array with 'layout_style_class' and 'layout_wrapper_class'.
	 */
	private function get_layout_classes(array $settings): array {
		$columns_desktop = !empty($settings['columns']) ? $settings['columns'] : 2;
		$layout_type = !empty($settings['layout_type']) ? $settings['layout_type'] : 'grid';
	
		switch ($layout_type) {
			case 'grid':
				$layout_style_class = ' depg-grid-container depg-grid-layout-' . $settings['grid_style'];
				$layout_wrapper_class = 'dpg-row dpg-row-cols-' . $columns_desktop;
				break;
	
			case 'list':
				$layout_style_class = ' depg-list-container depg-list-layout-' . esc_attr($settings['list_style']);
				$layout_wrapper_class = 'dpg-row';
				break;
	
			case 'slider':
				$layout_style_class = ' depg-slider-container slider-column-' . $columns_desktop . ' depg-slider-layout-' . esc_attr($settings['slider_style']);
				$layout_wrapper_class = 'depg-post-slider';
				break;
	
			case 'filter':
				$layout_style_class = ' depg-filter-container filter-column-' . $columns_desktop;
				$layout_wrapper_class = 'depg-post-filter-wrap';
				break;
	
			default:
				$layout_style_class = '';
				$layout_wrapper_class = 'dpg-row';
		}
	
		return [
			'layout_style_class'   => $layout_style_class,
			'layout_wrapper_class' => $layout_wrapper_class,
		];
	}
	/**
	 * Render widget output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @access protected
	 */
	protected function render($instance = [])
	{

		// Get settings.
		$settings = $this->get_settings_for_display();

		$columns_desktop = !empty($settings['columns']) ? $settings['columns'] : 2;

		$columns_tablet = !empty($settings['columns_tablet']) ? $settings['columns_tablet'] : 1;
		$columns_mobile = !empty($settings['columns_mobile']) ? $settings['columns_mobile'] : 1;
		$slider_dots = !empty($settings['show_slider_dots']) ? true : false;
		$slider_speed = !empty($settings['autoplay_speed']) ? $settings['autoplay_speed'] : '4000';
		$slider_arrows = !empty($settings['show_arrow']) && $settings['show_arrow'] ? true : false;
		$slider_autoplay = !empty($settings['enable_autoplay']) && $settings['enable_autoplay'] ? true : false;


		if (!empty($settings['layout_type'])) {

			if ('slider' === $settings['layout_type'] && $settings['slider_style'] == '4') {
				$columns_desktop = 1;
			}
		}

		$layout_classes = $this->get_layout_classes($settings);
		$layout_style_class = $layout_classes['layout_style_class'];
		$layout_wrapper_class = $layout_classes['layout_wrapper_class'];

		?>
		<div class="depg-main <?php echo esc_attr($layout_style_class); ?>">
			<div class="<?php echo esc_attr($layout_wrapper_class); ?>" <?php if ('slider' === $settings['layout_type'] && $settings['slider_style'] == '4'): ?> data-column="<?php echo esc_attr('1'); ?>"
					data-tablet-column="<?php echo esc_attr('1'); ?>" data-mobile-column="<?php echo esc_attr('1'); ?>" <?php else: ?> data-column="<?php echo esc_attr($columns_desktop); ?>"
					data-tablet-column="<?php echo esc_attr($columns_tablet); ?>"
					data-mobile-column="<?php echo esc_attr($columns_mobile); ?>" <?php endif; ?> 		<?php if ('slider' === $settings['layout_type']): ?> data-arrows="<?php echo esc_attr($slider_arrows); ?>"
					data-dots="<?php echo esc_attr($slider_dots); ?>" data-autoplay="<?php echo esc_attr($slider_autoplay); ?>"
					data-speed="<?php echo esc_attr($slider_speed); ?>" <?php endif; ?>>
				<?php

				$contentSettings = $this->build_content_settings($settings);

				$query_args = \DEPG_Shortcode::guard_query_args( $this->build_query_args($settings) );

				$cache_key = 'depg_widget_' . md5( wp_json_encode( $query_args ) );
				$cached = wp_cache_get( $cache_key, 'depg_queries' );

				if ( false === $cached ) {
					$depg_get_all_posts = new \WP_Query($query_args);
					wp_cache_set( $cache_key, $depg_get_all_posts, 'depg_queries', 60 );
				} else {
					$depg_get_all_posts = $cached;
				}

				if ($depg_get_all_posts->have_posts()):

	
				$layout_type = isset($settings['layout_type']) ? sanitize_key($settings['layout_type']) : '';
				$style_key = "{$layout_type}_style";
				$layout_style = isset($settings[$style_key]) ? $settings[$style_key] : '1';
				$post_type = !empty($settings['post_type']) ? $settings['post_type'] : 'post';
				$template_path = Layout_Loader::get_template_path($layout_type, $layout_style, $post_type);
				
				if ($template_path) {
					$layout_data = [
						'query'           => $depg_get_all_posts,
						'settings'        => $settings,
						'contentSettings' => $contentSettings,
						'widget'          => $this,
					];
					require $template_path;
				} else {
				    error_log("Invalid template path: $layout_type / $layout_style / $post_type");
				}

				endif;

				?>
			</div>
			<?php
			if (isset($settings['pagination_type']) && 'none' !== $settings['pagination_type'] && 'slider' != $settings['layout_type']) {
				$pagination = Helper::depg_pagination_markup($depg_get_all_posts, $settings);
				if ( $pagination ) {
					echo wp_kses_post( $pagination );
				}
			}
			?>
		</div>
		<?php

	}

	public function render_plain_content( $instance = [] ) {
		$settings = $this->get_settings_for_display();
		$post_type = !empty($settings['post_type']) ? $settings['post_type'] : 'post';
		$posts_per_page = !empty($settings['per_page']) ? absint($settings['per_page']) : get_option('posts_per_page');

		$query_args = [
			'post_type'      => $post_type,
			'posts_per_page' => $posts_per_page,
			'post_status'    => 'publish',
		];

		$query = new \WP_Query( $query_args );

		if ( $query->have_posts() ) :
			while ( $query->have_posts() ) : $query->the_post();
				?>
				<article>
					<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium' ); ?></a>
					<?php endif; ?>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 25 ) ); ?></p>
				</article>
				<?php
			endwhile;
			wp_reset_postdata();
		endif;
	}

	/**
	 * Filters the excerpt length.
	 *
	 * @since 1.0.0
	 *
	 * @param int $length Excerpt length.
	 *
	 * @return int Filtered excerpt length.
	 */
	public function dpga_filter_excerpt_length($length)
	{

		$settings = $this->get_settings_for_display();

		$excerpt_length = !empty($settings['excerpt_length']) ? absint($settings['excerpt_length']) : 25;

		return absint($excerpt_length);
	}

	/**
	 * Render post thumbnail.
	 *
	 * @since 1.0.0
	 */
	protected function render_thumbnail()
	{

		$settings = $this->get_settings_for_display();

		if ('yes' !== $settings['show_image']) {
			return;
		}

		if (has_post_thumbnail()): ?>
			<div class="post-grid-thumbnail" <?php Helper::markup(array("context" => "image")) ?>>
				<a href="<?php the_permalink(); ?>">
					<?php the_post_thumbnail(esc_attr($settings['post_thumbnail_size'])); ?>
				</a>
			</div>
		<?php endif;
	}

	/**
	 * Render the post title.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function render_title()
	{

		$settings = $this->get_settings_for_display();


		if ('yes' !== $settings['show_title']) {
			return;
		}

		$accepted_tags = [
			'h1' => 'H1',
			'h2' => 'H2',
			'h3' => 'H3',
			'h4' => 'H4',
			'h5' => 'H5',
			'h6' => 'H6',
			'div' => 'div',
			'span' => 'span',
			'p' => 'p',
		];
		$tag_variable = in_array($settings['title_tag'], $accepted_tags) ? $settings['title_tag'] : 'h3';

		?>
		<<?php echo esc_attr(strtolower($tag_variable)); ?> class="dwl-post-title"
			<?php Helper::markup(array("context" => "title")) ?>>
			<a href="<?php the_permalink(); ?>" <?php Helper::markup(array("context" => "url")) ?>><?php the_title(); ?></a>
		</<?php echo esc_attr(strtolower($tag_variable)); ?>>
		<?php
	}

	/**
	 * Render meta data for the post grid widget.
	 *
	 * @since 1.0.0
	 *
	 * @access protected
	 */
	protected function render_meta()
	{

		$settings = $this->get_settings_for_display();

		$meta_data = isset($settings['meta_data']) ? $settings['meta_data'] : array();


		if (empty($meta_data)) {
			return;
		}

		?>
		<div class="post-grid-meta">
			<?php
			if (in_array('author', $meta_data)) { ?>

				<span class="post-author"><i class="fa-regular fa-user"></i> <?php echo esc_html( get_the_author() ); ?></span>

				<?php
			}


			if (in_array('date', $meta_data)) { ?>

				<span class="post-date" <?php Helper::markup(array("context" => "entry_time")) ?>> <i
						class="fa-regular fa-calendar-days"></i> <time
						datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date(get_option('date_format'))); ?></time></span>

				<?php
			}

			if (in_array('categories', $meta_data)) {

				$categories_list = get_the_category_list(', ');

				if ($categories_list) {
					printf('<span class="degp-term-meta"><i class="fa-solid fa-list"></i> %s</span>', wp_kses_post($categories_list)); // WPCS: XSS OK.
				}

			}

			if (in_array('tags', $meta_data)) {
	
				$tag_list = get_the_tag_list('', ', ');
	
				if ($tag_list) {
					printf('<span class="post-tags"><i class="fa-solid fa-tags"></i> %s</span>', wp_kses_post($tag_list)); // WPCS: XSS OK.
				}
	
			}

			if (in_array('comments', $meta_data)) { ?>

				<span class="post-comments"><i class="fa-regular fa-comment"></i> <?php comments_number(); ?></span>

				<?php
			}
			?>
		</div>
		<?php

	}

	protected function render_author_date()
	{

		$settings = $this->get_settings_for_display();

		$meta_data = isset($settings['meta_data']) ? $settings['meta_data'] : array();

		if (empty($meta_data)) {
			return;
		}

		?>
		<div class="post-grid-meta">
			<div class="author-wrap">
				<?php
				if (in_array('author', $meta_data)) { ?>

					<span class="post-author"><i class="fa-regular fa-user"></i></span>

					<?php
				}
				?>
			</div>
			<div class="author-date-wrap">
				<?php

				if (in_array('author', $meta_data)) { ?>

					<span class="post-author"><?php echo esc_html( get_the_author() ); ?></span>

					<?php
				}


				if (in_array('date', $meta_data)) { ?>

					<span class="post-date" <?php Helper::markup(array("context" => "entry_time")) ?>><time
							datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date(get_option('date_format'))); ?></time></span>

					<?php
				}

				?>
			</div>

		</div>
		<?php

	}

	/**
	 * Renders the terms for the given post
	 *
	 * @param int    $post_id     The post ID.
	 * @param int    $term_to_show The number of terms to show.
	 * @param string $term        The taxonomy for the terms.
	 *
	 * @return void
	 */
	protected function render_terms($post_id, $term_to_show = 2, $term = 'category')
	{
		if (empty($post_id)) {
			return false;
		}

		$get_the_terms = get_the_terms($post_id, $term);

		if (!is_array($get_the_terms) || is_wp_error($get_the_terms)) {
			return false;
		}

		$terms = array_slice($get_the_terms, 0, $term_to_show);
		$links = [];

		foreach ($terms as $term_item) {
			$term_link = get_term_link($term_item);
			if (is_wp_error($term_link)) {
				continue;
			}

			$links[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url($term_link),
				esc_html($term_item->name)
			);
		}

		if (empty($links)) {
			return false;
		}

		printf('<div class="degp-term-meta">%s</div>', implode('', $links));

	}

	/**
	 * Renders the post excerpt for the grid layout.
	 *
	 * This function outputs the excerpt for a post in the grid style.
	 * It checks the widget settings to determine if the excerpt should be shown
	 * and uses the specified or default excerpt length.
	 *
	 * @param int $default_length The default number of words for the excerpt if none is specified.
	 * @return bool|void Returns false if the default length is not specified or if the excerpt is not enabled.
	 */
	protected function render_excerpt($default_length = 25)
	{
		if (empty($default_length)) {
			return false;
		}

		$settings = $this->get_settings_for_display();


		if ('yes' !== $settings['show_excerpt']) {
			return false;
		}

		$excerpt_length = !empty($settings['excerpt_length']) ? absint($settings['excerpt_length']) : $default_length;

		$excerpt = get_the_excerpt();

		?>
		<div class="post-grid-excerpt" <?php Helper::markup(array("context" => "entry_content")) ?>>
			<?php echo esc_html(wp_trim_words($excerpt, $excerpt_length)); ?>
		</div>
		<?php

	}

	/**
	 * Renders the excerpt for slider layout 4.
	 *
	 * This function outputs the excerpt for a post in the slider layout 4 style.
	 * It checks the widget settings to determine if the excerpt should be shown
	 * and uses the specified or default excerpt length. If the excerpt is enabled,
	 * it will format the excerpt with quotation marks and include a "Read More" link.
	 *
	 * @param int $default_length The default number of words for the excerpt if none is specified.
	 * @return bool|void Returns false if the default length is not specified or if the excerpt is not enabled.
	 */
	protected function render_excerpt_slider_layout_4($default_length = 25)
	{

		if (empty($default_length)) {
			return false;
		}

		$settings = $this->get_settings_for_display();


		if ('yes' !== $settings['show_excerpt']) {
			return false;
		}

		$excerpt_length = !empty($settings['excerpt_length']) ? absint($settings['excerpt_length']) : $default_length;

		$excerpt = get_the_excerpt();

		?>
		<div class="post-grid-excerpt" <?php Helper::markup(array("context" => "entry_content")) ?>>
			<p>“<?php echo esc_html(wp_trim_words($excerpt, $excerpt_length)); ?>”</p>
			<?php $this->render_readmore() ?>
		</div>
		<?php

	}

	/**
	 * Renders the "Read More" button for the post grid.
	 *
	 * This function checks the widget settings to determine if the "Read More"
	 * button should be displayed. If enabled, it outputs an anchor tag styled
	 * as a button, linking to the full post permalink. An optional CSS class can
	 * be passed to customize the button styling.
	 *
	 * @param string $class Optional CSS class to customize the button styling.
	 */
	protected function render_readmore($class = '')
	{

		$settings = $this->get_settings_for_display();

		$show_read_more = isset($settings['show_read_more']) ? $settings['show_read_more'] : '';

		if ('yes' !== $show_read_more) {
			return;
		}

		?>
		<a class="read-more-btn <?php echo esc_attr($class); ?>" href="<?php the_permalink(); ?>" <?php Helper::markup(array("context" => "url")) ?>><?php echo esc_html($settings['read_more_text']); ?></a>
		<?php

	}

}
