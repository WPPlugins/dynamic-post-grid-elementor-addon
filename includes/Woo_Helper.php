<?php
namespace DPG\Includes;

if ( ! defined( 'ABSPATH' ) ) exit;

class Woo_Helper {

    /**
     * Get formatted product price HTML.
     */
    public static function get_price_html( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) {
            $product = wc_get_product( get_the_ID() );
        }
        return $product ? $product->get_price_html() : '';
    }

    /**
     * Get product rating HTML.
     */
    public static function get_rating_html( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) {
            $product = wc_get_product( get_the_ID() );
        }
        return $product ? wc_get_rating_html( $product->get_average_rating() ) : '';
    }
    
    /**
     * Get product rating HTML.
     */
    public static function get_rating_star_icon_html( $product ) {
        // Ensure we have a valid WC_Product object
        if ( ! $product instanceof WC_Product ) {
            $product_id = get_the_ID();
    
            if ( ! $product_id || ! is_numeric( $product_id ) ) {
                return '';
            }
    
            $product = wc_get_product( $product_id );
        }
    
        if ( ! $product ) {
            return '';
        }
    
        // Get and sanitize rating
        $rating = floatval( $product->get_average_rating() );
        $rating = max( 0, min( 5, $rating ) ); // Ensure it's between 0–5
        $full_stars = floor( $rating );
        $has_half_star = ( $rating - $full_stars ) >= 0.5;
    
        // Start HTML output
        $output = '<div class="custom-star-rating" aria-label="Rated ' . esc_attr( $rating ) . ' out of 5">';
    
        // Full stars
        for ( $i = 1; $i <= 5; $i++ ) {
            if ( $i <= $full_stars ) {
                $output .= '<i class="fas fa-star"></i>';
            } elseif ( $has_half_star && $i === $full_stars + 1 ) {
                $output .= '<i class="fas fa-star-half-alt"></i>';
            } else {
                $output .= '<i class="far fa-star"></i>';
            }
        }
    
        $output .= '</div>';
    
        return $output;
    }
    

    
    /**
     * Get sale badge HTML.
     */
    public static function get_sale_badge( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) {
            $product = wc_get_product( get_the_ID() );
        }
        return ( $product && $product->is_on_sale() ) ? '<span class="dpg-badge dpg-sale-badge">' . esc_html__( 'Sale!', 'dynamic-post-grid-elementor-addon' ) . '</span>' : '';
    }

    /**
     * Check if product is featured.
     */
    public static function is_featured( $product ) {
        if ( ! is_a( $product, 'WC_Product' ) ) {
            $product = wc_get_product( get_the_ID() );
        }
        return $product ? $product->get_featured() : false;
    }

    /**
     * Get HTML for displaying product categories.
     *
     * @param array  $terms  Product categories.
     * @param int    $offset Offset for slicing the categories.
     * @param int    $limit  Number of categories to display.
     *
     * @return string
     */
    public static function display_product_categories( $terms, $offset = 0, $limit = 2 ) {
        $output = '';

        if ( $terms && ! is_wp_error($terms) ) {
            $output .= '<div class="dpg-product-categories degp-term-meta">';
            foreach ( array_slice( $terms, $offset, $limit ) as $term ) {
                $output .= '<a href="' . esc_url( get_term_link( $term ) ) . '" class="dpg-category-link">' . esc_html( $term->name ) . '</a> ';
            }
            $output .= '</div>';
        }

        return $output;
    }

    /**
     * Get HTML for displaying product tags.
     *
     * @param array $tags  Product tags.
     * @param int   $offset Offset for slicing the tags.
     * @param int   $limit  Number of tags to display.
     *
     * @return string
     */

    public static function display_product_tags( $tags, $offset = 0, $limit = 2 ) {
        $output = '';

        if ( $tags && ! is_wp_error($tags) ) {
            $output .= '<div class="dpg-product-tags degp-term-meta">';
            foreach ( array_slice( $tags, $offset, $limit ) as $tag ) {
                $output .= '<a href="' . esc_url( get_tag_link( $tag ) ) . '" class="dpg-tag-link">' . esc_html( $tag->name ) . '</a> ';
            }
            $output .= '</div>';
        }

        return $output;
    }


    /**
     * Get HTML for displaying product brands.
     *
     * @param array $brands  Product brands.
     * @param int   $offset Offset for slicing the brands.
     * @param int   $limit  Number of brands to display.
     *
     * @return string
     */
    public static function display_product_brands( $brands, $offset = 0, $limit = 2 ) {
        $output = '';

        if ( $brands && ! is_wp_error( $brands ) ) {
            $output .= '<div class="dpg-product-brands degp-term-meta">';
            foreach ( array_slice( $brands, $offset, $limit ) as $brand ) {
                $output .= '<a href="' . esc_url( get_term_link( $brand ) ) . '" class="dpg-brand-link">' . esc_html( $brand->name ) . '</a> ';
            }
            $output .= '</div>';
        }

        return $output;
    }


    // public static function custom_loop_add_to_cart_icon( $button, $product ) {
    //     if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
    //         $button_text = $product->add_to_cart_text();
    //         return '<a href="' . esc_url( get_permalink( $product->get_id() ) ) . '" class="button product_type_' . esc_attr( $product->get_type() ) . '">
    //             <span class="woocommerce-button-text">' . esc_html( $button_text ) . '</span> <i class="fa-solid fa-eye"></i>
    //         </a>';
    //     }

    //     $product_id = $product->get_id();
    //     $url        = esc_url( $product->add_to_cart_url() );
    //     $name       = esc_html( $product->get_name() );
    //     $sku        = esc_attr( $product->get_sku() );
    //     $classes    = implode( ' ', array_filter([
    //         'button',
    //         'product_type_' . $product->get_type(),
    //         $product->is_in_stock() ? 'add_to_cart_button' : '',
    //         $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
    //     ]) );
        
    //     $button_text = $product->add_to_cart_text();

    //     return '
    //             <a href="' . $url . '" data-quantity="1" class="' . esc_attr($classes) . '" data-product_id="' . $product_id . '" data-product_sku="' . $sku . '" rel="nofollow" data-success_message="&ldquo;' . $name . '&rdquo; has been added to your cart">
    //                 <span class="woocommerce-button-text">' . esc_html($button_text) . '</span> <i class="fa-solid fa-cart-shopping"></i>
    //             </a>';
    // }


    public static $current_settings = [];

    public static function custom_loop_add_to_cart_icon( $button, $product ) {
        $settings = self::$current_settings;

        $default_view_icon = 'fa-solid fa-eye';
        $default_cart_icon = 'fa-solid fa-cart-shopping';

        $view_icon_class = $default_view_icon;
        if ( ! empty( $settings['view_product_icon'] ) && is_array( $settings['view_product_icon'] ) && ! empty( $settings['view_product_icon']['value'] ) ) {
            $view_icon_class = $settings['view_product_icon']['value'];
        }

        $cart_icon_class = $default_cart_icon;
        if ( ! empty( $settings['add_to_cart_icon'] ) && is_array( $settings['add_to_cart_icon'] ) && ! empty( $settings['add_to_cart_icon']['value'] ) ) {
            $cart_icon_class = $settings['add_to_cart_icon']['value'];
        }

        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            return $button;
        }

        if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
            $button_text = $product->add_to_cart_text(); 
            return '<a href="' . esc_url( get_permalink( $product->get_id() ) ) . '" class="button product_type_' . esc_attr( $product->get_type() ) . '">
                <span class="woocommerce-button-text">' . esc_html( $button_text ) . '</span> <i class="' . esc_attr($view_icon_class) . '"></i>
            </a>';
        }

        $product_id = $product->get_id();
        $url        = esc_url( $product->add_to_cart_url() );
        $name       = esc_html( $product->get_name() );
        $sku        = esc_attr( $product->get_sku() );
        $classes    = implode( ' ', array_filter([
            'button',
            'product_type_' . $product->get_type(),
            $product->is_in_stock() ? 'add_to_cart_button' : '', 
            $product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '', 
        ]) );

        $button_text = $product->add_to_cart_text(); 

        return '
            <a href="' . $url . '" data-quantity="1" class="' . esc_attr($classes) . '" data-product_id="' . $product_id . '" data-product_sku="' . $sku . '" rel="nofollow" data-success_message="&ldquo;' . $name . '&rdquo; has been added to your cart">
                <span class="woocommerce-button-text">' . esc_html($button_text) . '</span> <i class="' . esc_attr($cart_icon_class) . '"></i>
            </a>';
    }


}
