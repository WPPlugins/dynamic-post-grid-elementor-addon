<?php
namespace DEPG;
/**
 * Helper class.
 *
 * @package Dynamic_Post_Grid_Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
/**
 * Helper class.
 */
class Helper {

/**
 * Check if Pro installed
 *
 * @return boolean
 */
public static function hasPro() {
    return class_exists( 'DynamicPostGridPro' );
}

/**
 * Get Pro Label
 *
 * @return boolean
 */
public static function getProLabel() {
    if ( ! class_exists( 'DynamicPostGridPro' ) ) {
        return '<span class="dynamic-post-grid-pro-label">' . __( 'Pro', 'dynamic-post-grid-elementor-addon' ) . '</span>';
    }
    return '';
}

/**
 * Get all post status
 *
 * @return boolean
 */
public static function getPostStatus() {
    return [
        'publish'    => esc_html__( 'Publish', 'dynamic-post-grid-elementor-addon' ),
        'pending'    => esc_html__( 'Pending', 'dynamic-post-grid-elementor-addon' ),
        'draft'      => esc_html__( 'Draft', 'dynamic-post-grid-elementor-addon' ),
        'auto-draft' => esc_html__( 'Auto draft', 'dynamic-post-grid-elementor-addon' ),
        'future'     => esc_html__( 'Future', 'dynamic-post-grid-elementor-addon' ),
        'private'    => esc_html__( 'Private', 'dynamic-post-grid-elementor-addon' ),
        'inherit'    => esc_html__( 'Inherit', 'dynamic-post-grid-elementor-addon' ),
        'trash'      => esc_html__( 'Trash', 'dynamic-post-grid-elementor-addon' ),
    ];
}

/**
 * Get all Order By
 *
 * @return boolean
 */
public static function getOrderBy() {
    return [
			'date'          => esc_html__( 'Date', 'dynamic-post-grid-elementor-addon' ),
			'ID'            => esc_html__( 'Order by post ID', 'dynamic-post-grid-elementor-addon' ),
			'author'        => esc_html__( 'Author', 'dynamic-post-grid-elementor-addon' ),
			'title'         => esc_html__( 'Title', 'dynamic-post-grid-elementor-addon' ),
			'modified'      => esc_html__( 'Last modified date', 'dynamic-post-grid-elementor-addon' ),
			'parent'        => esc_html__( 'Post parent ID', 'dynamic-post-grid-elementor-addon' ),
			'comment_count' => esc_html__( 'Number of comments', 'dynamic-post-grid-elementor-addon' ),
			'menu_order'    => esc_html__( 'Menu order', 'dynamic-post-grid-elementor-addon' ),
    ];
}

/*
 * Returns the schema.org markup based on the context value.
 *
 * $args: context (string), echo (boolean) and post_type (string)
 */

 public static function markup( $args )
    {
        if( ! empty( $args ) )
		{
			$args = array_merge( array( 'context' => '', 'echo' => true, 'post_type' => '', 'id' => '', 'custom_markup' => '', 'force' => false ), $args );
		}

		$args = apply_filters( 'depg_markup_helper_args', $args );


        if( empty( $args['context'] ) )
		{
			return;
		}

        // markup string - stores markup output
        $markup = ' ';
        $attributes = array();

        //try to fetch the right markup
        switch( $args['context'] )
        {
            case 'body':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/WebPage';
                break;

            case 'header':
                $attributes['role']      = 'banner';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/WPHeader';
                break;

			case 'logo':
				$attributes['itemprop']  = 'logo';
				$attributes['itemscope'] = 'itemscope';
				$attributes['itemtype']  = 'https://schema.org/ImageObject';
				break;

            case 'title':
                $attributes['itemprop'] = 'headline';
                break;

            case 'avia_title':
                $attributes['itemprop'] = 'headline';
                break;

            case 'description':
                $attributes['itemprop'] = 'description';
                break;

            case 'nav':
                $attributes['role']      = 'navigation';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/SiteNavigationElement';
                break;

			case 'faq_section':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/FAQPage';
                break;

			case 'faq_question_container':
				$attributes['itemscope'] = 'itemscope';
				$attributes['itemprop']  = 'mainEntity';
                $attributes['itemtype']  = 'https://schema.org/Question';
				break;

			case 'faq_question_title':
				$attributes['itemprop']  = 'name';
				break;

			case 'faq_question_answer':
				$attributes['itemscope'] = 'itemscope';
				$attributes['itemprop']  = 'acceptedAnswer';
				$attributes['itemtype']  = 'https://schema.org/Answer';
				break;

            case 'content':
                $attributes['role']     = 'main';
                $attributes['itemprop'] = 'mainContentOfPage';

				if( is_singular( 'post' ) )
                {
                    unset( $attributes['itemprop'] );
                }

                //* Blog microdata
                if( is_singular('post') || is_archive() || is_home() )
                {
                    $attributes['itemscope'] = 'itemscope';
                    $attributes['itemtype']  = 'https://schema.org/Blog';
                }

                if( is_archive() && $args['post_type'] == 'products' )
                {
                    $attributes['itemtype']  = 'https://schema.org/SomeProducts';
                }

                //* Search results pages
                if( is_search() )
                {
                    $attributes['itemscope'] = 'itemscope';
                    $attributes['itemtype'] = 'https://schema.org/SearchResultsPage';
                }
                break;

            case 'entry':
                global $post;

                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/CreativeWork';

                //* Blog posts microdata
                if( is_object( $post ) && 'post' === $post->post_type )
                {
                    $attributes['itemtype']  = 'https://schema.org/BlogPosting';

                    //* If main query,
                    if ( is_main_query() )
					{
                        $attributes['itemprop']  = 'blogPost';
					}
                }
                break;

            case 'phone':
                $attributes['itemprop']  = 'telephone';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/LocalBusiness';
                break;

            case 'image':
				$attributes['itemprop']  = 'image';
				$attributes['itemscope'] = 'itemscope';
				$attributes['itemtype']  = 'https://schema.org/ImageObject';
				break;

            case 'image_url':
                $attributes['itemprop']  = 'thumbnailUrl';
                break;

            case 'name':
                $attributes['itemprop'] = 'name';
                break;

            case 'email':
                $attributes['itemprop'] = 'email';
                break;

            case 'job':
                $attributes['itemprop'] = 'jobTitle';
                break;

            case 'url':
                $attributes['itemprop'] = 'url';
                break;

            case 'affiliation':
                $attributes['itemprop']  = 'affiliation';
                break;

            case 'author':
                $attributes['itemprop']  = 'author';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Person';
                break;

            case 'person':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Person';
                break;

            case 'single_image':
                $attributes['itemprop'] = 'image';
                break;

            case 'author_link':
                $attributes['itemprop'] = 'url';
                break;

            case 'author_name':
                $attributes['itemprop'] = 'author';
                break;

            case 'entry_time':

                $attributes['itemprop'] = 'datePublished';
                $attributes['datetime'] = get_the_time('c', $args['id']);
                break;

            case 'entry_title':
                $attributes['itemprop'] = 'headline';
                break;

            case 'entry_content':
                $attributes['itemprop'] = 'text';
                break;

            case 'comment':
                $attributes['itemprop']  = 'comment';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/UserComments';
                break;

            case 'comment_author':
                $attributes['itemprop']  = 'creator';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Person';
                break;

            case 'comment_author_link':
                $attributes['itemprop']  = 'creator';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Person';
                $attributes['rel']  = 'external nofollow';
                break;

            case 'comment_time':
                $attributes['itemprop']  = 'commentTime';
                $attributes['itemscope'] = 'itemscope';
                $attributes['datetime'] = get_the_time('c');
                break;

            case 'comment_text':
                $attributes['itemprop']  = 'commentText';
                break;

            case 'author_box':
                $attributes['itemprop']  = 'author';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Person';
                break;

            case 'table':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Table';
                break;

            case 'video':
                $attributes['itemprop'] = 'video';
                $attributes['itemtype']  = 'https://schema.org/VideoObject';
                break;

            case 'audio':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/AudioObject';
                break;

            case 'blog':
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/Blog';
                break;

            case 'sidebar':
                $attributes['role']      = 'complementary';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/WPSideBar';
                break;

            case 'footer':
                $attributes['role']      = 'contentinfo';
                $attributes['itemscope'] = 'itemscope';
                $attributes['itemtype']  = 'https://schema.org/WPFooter';
                break;

           case 'blog_publisher':
                $attributes['itemprop']  = 'publisher';
                $attributes['itemtype']  = 'https://schema.org/Organization';
                $attributes['itemscope'] = 'itemscope';
                break;

			case 'blog_date_modified':
                $attributes['itemprop']  = 'dateModified';
                $attributes['itemtype']  = 'https://schema.org/dateModified';
                break;

			case 'blog_mainEntityOfPage':
                $attributes['itemprop']  = 'mainEntityOfPage';
                $attributes['itemtype']  = 'https://schema.org/mainEntityOfPage';
                break;

        }


        $attributes = apply_filters( 'depg_markup_helper_attributes', $attributes, $args );

        //we failed to fetch the attributes - let's stop
        if( empty( $attributes ) )
		{
			return;
		}

        foreach( $attributes as $key => $value )
        {
            $markup .= sprintf('%s="%s" ', esc_attr($key), esc_attr($value));
        }

        $markup = apply_filters( 'depg_markup_helper_output', $markup, $args );

        if( $args['echo'] )
        {
            echo esc_attr( $markup );
        }
        else
        {
            return esc_attr( $markup );
        }
    }
    
    /**
	 * Get Post Pagination, Load more & Scroll markup
	 *
	 * @param $query
	 * @param $data
	 *
	 * @return false|string|void
     * todo: need to convert pasination with ajax
	 */
	public static function depg_pagination_markup( $query, $data ) {

		$posts_per_page = ( isset( $data['posts_per_page'] ) && $data['posts_per_page'] ) ? $data['posts_per_page']
			: ( isset($data['post_limit']) ? $data['post_limit'] : get_option( 'posts_per_page' ) );

        $big = 999999999; // need an unlikely integer

		if ( $query->max_num_pages > 1 ) {
			$html = "<div class='depg-pagination-wrap' data-total-pages='".esc_attr($query->max_num_pages)."' data-posts-per-page='".esc_attr($posts_per_page)."' data-type='pagination' >";   
            $html .= paginate_links( array(
                'base' => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
                'format' => '?paged=%#%',
                'current' => max( 1, get_query_var('paged') ),
                'total' => $query->max_num_pages
            ) );
            $html .= "</div>";
			return $html;
		}

		return false;
	}

	/**
	 * Get Post Type
     * 
     * @todo Need to add Pro feature to allow csutom post types
	 *
	 * @return string[]|\WP_Post_Type[]
	 */
	public static function get_post_types() {
		// $post_types = get_post_types(
		// 	[
		// 		'public'            => true,
		// 		'show_in_nav_menus' => true,
		// 	],
		// 	'objects'
		// );
		// $post_types = wp_list_pluck( $post_types, 'label', 'name' );

        // return $post_types;

		return [ 'post' => 'Post', 'page' => 'Page' ];
		
	}

    /**
     * Return Users list
     *
     * @return string
     */

    public static function get_users() {

        $defaults = [ 'role__in' => [ 'administrator', 'editor', 'author' ] ];

		$users = [];
		$u     = get_users( $defaults );

		if ( ! empty( $u ) ) {
			foreach ( $u as $user ) {
				$users[ $user->ID ] = $user->display_name;
			}
		}

		return $users;
	}

     /**
     * Return layout class
     *
     * @return string
     */

     public static function get_layout_class( $desktop = '1' , $tablet = '1', $mobile = '1' ){
        $desktop_class = '';
        $tablet_class = '';
        $mobile_class = '';

        $desktop_layouts = [
            '1' => 'lg-12',
            '2' => 'lg-6',
            '3' => 'lg-4',
            '4' => 'lg-3'
        ];

        $tablet_layouts = [
            '1' => 'md-12',
            '2' => 'md-6',
            '3' => 'md-4',
            '4' => 'md-3'
        ];

        $mobile_layouts = [
            '1' => '12',
            '2' => '6',
            '3' => '4',
            '4' => '3'
        ];

        if( array_key_exists( $desktop, $desktop_layouts ) ){
            $desktop_class = $desktop_layouts[$desktop];
        }

        if( array_key_exists( $tablet, $tablet_layouts ) ){
            $tablet_class = $tablet_layouts[$tablet];
        }

        if( array_key_exists( $mobile, $mobile_layouts ) ){
            $mobile_class = $mobile_layouts[$mobile];
        }

        return esc_attr("dpg-col-{$desktop_class} dpg-col-{$tablet_class} dpg-col-{$mobile_class}");

    }

}