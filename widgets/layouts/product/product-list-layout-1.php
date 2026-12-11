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
    ?>
        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class('dpg-list-post dpg-col-12' . ' dpg-product-item-'. esc_attr( $settings["layout_type"])); ?>>
            
            <div class="post-grid-inner dpg-row align-items-center">
                <div class="dpg-col-lg-4">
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
                            <?php echo wp_kses_post($product->get_image( 'woocommerce_thumbnail', [ 'loading' => 'lazy' ] )); ?>
                        </a>
                    </div>
                </div>
                <div class="dpg-col-lg-8">
                    <div class="post-grid-text-wrap">
                        <?php $this->render_title(); ?>

                        <?php if ( !empty( $settings['show_price'] ) && !empty(Woo_Helper::get_price_html( $product )) ) : ?>
                            <div class="dpg-product-price">
                                <?php echo wp_kses_post(Woo_Helper::get_price_html( $product )); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( !empty( $settings['show_rating'] ) && !empty(Woo_Helper::get_rating_star_icon_html( $product )) ) : ?>
                            <div class="dpg-product-rating">
                                <?php echo wp_kses_post(Woo_Helper::get_rating_star_icon_html( $product )); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty( $settings['show_excerpt']) && !empty($product->get_short_description())) : ?>
                            <div class="dpg-product-short-description post-grid-excerpt">
                                <?php echo wp_kses_post(apply_filters( 'woocommerce_short_description', $product->get_short_description())); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( !empty( $contentSettings['show_stock_status'] ) ) : ?>
                            <div class="dpg-stock-status <?php echo $product->is_in_stock() ? 'in-stock' : 'out-of-stock'; ?>">
                                <?php echo $product->is_in_stock() ? esc_html__( 'In stock', 'dynamic-post-grid-elementor-addon' ) : esc_html__( 'Out of stock', 'dynamic-post-grid-elementor-addon' ); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( !empty( $settings['show_add_to_cart'] ) && function_exists( 'woocommerce_template_loop_add_to_cart' ) ) : ?>
                            <div class="dpg-product-add-to-cart">
                                <?php if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
                                    woocommerce_template_loop_add_to_cart();
                                } ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div><!-- .post-grid-inner -->
           
        </article>
    <?php
endwhile;
wp_reset_postdata();
?>
