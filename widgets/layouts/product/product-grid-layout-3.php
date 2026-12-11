<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use DPG\Includes\Woo_Helper;
use DEPG\Helper;
$query           = $layout_data['query'];
$settings        = $layout_data['settings'];
$contentSettings = $layout_data['contentSettings'];
$widget          = $layout_data['widget'];

while ( $depg_get_all_posts->have_posts() ) : $depg_get_all_posts->the_post();
    $product = wc_get_product( get_the_ID() );
    if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
        continue;
    }
    Woo_Helper::$current_settings = [];
    $customize_add_to_cart = ! empty( $settings['show_add_to_cart'] ) && 'yes' === $settings['show_add_to_cart'];

    if ( $customize_add_to_cart ) {
        Woo_Helper::$current_settings = [
            'view_product_icon' => isset( $settings['view_product_icon'] ) ? $settings['view_product_icon'] : '',
            'add_to_cart_icon'  => isset( $settings['add_to_cart_icon'] ) ? $settings['add_to_cart_icon'] : '',
        ];

        add_filter( 'woocommerce_loop_add_to_cart_link', [ Woo_Helper::class, 'custom_loop_add_to_cart_icon' ], 10, 2 );
    }
?>

<article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' mb-5'. ' dpg-product-item-'. esc_attr( $settings["layout_type"])); ?>>

    <div class="post-grid-inner dwl-col-flex">
        <div class="post-grid-content-wrap">
            <?php if ( ! empty( $contentSettings['show_sale_badge'] ) || ! empty( $contentSettings['show_featured_badge'] ) ) : ?>
                <div class="dpg-product-badges">
                    <?php
                    if ( ! empty( $contentSettings['show_sale_badge'] ) ) {
                        echo wp_kses_post(Woo_Helper::get_sale_badge( $product ));
                    }
                    if ( ! empty( $contentSettings['show_featured_badge'] ) && Woo_Helper::is_featured( $product ) ) {
                        echo '<span class="dpg-badge dpg-featured-badge">' . esc_html__( 'Featured', 'dynamic-post-grid-elementor-addon' ) . '</span>';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="dpg-product-thumbnail post-grid-thumbnail">
                <a href="<?php the_permalink(); ?>">
                    <?php echo wp_kses_post($product->get_image( 'woocommerce_thumbnail', [ 'loading' => 'lazy' ])); ?>
                </a>
            </div>
            <div class="post-grid-text-wrap">
                <?php if ( ! empty( $settings['show_price'] ) ) : ?>
                    <div class="dpg-product-price">
                        <?php echo wp_kses_post((Woo_Helper::get_price_html( $product ))); ?>
                    </div>
                <?php endif; ?>

                <?php $this->render_title(); ?>

                <?php if ( ! empty( $settings['show_excerpt'] ) ) : ?>
                    <div class="dpg-product-short-description post-grid-excerpt">
                        <?php echo wp_kses_post(apply_filters( 'woocommerce_short_description', $product->get_short_description())); ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $contentSettings['show_stock_status'] ) ) : ?>
                    <div class="dpg-stock-status <?php echo $product->is_in_stock() ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo wp_kses_post($product->is_in_stock() ? esc_html__( 'In stock', 'dynamic-post-grid-elementor-addon' ) : esc_html__( 'Out of stock', 'dynamic-post-grid-elementor-addon' )); ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $settings['show_rating'] ) ) : ?>
                    <div class="dpg-product-rating">
                        <?php echo wp_kses_post(Woo_Helper::get_rating_star_icon_html( $product )); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ( $customize_add_to_cart ) : ?>
            <div class="dpg-product-add-to-cart">
                <?php if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
                    woocommerce_template_loop_add_to_cart();
                }
                ?>
            </div>
        <?php endif; ?>
    </div><!-- .post-grid-inner -->

</article>




<?php
    if ( $customize_add_to_cart ) {
        remove_filter( 'woocommerce_loop_add_to_cart_link', [ Woo_Helper::class, 'custom_loop_add_to_cart_icon' ], 10, 2 );
        Woo_Helper::$current_settings = [];
    }
endwhile;
wp_reset_postdata();
?>
