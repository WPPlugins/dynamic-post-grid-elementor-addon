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
    $terms = get_the_terms( get_the_ID(), 'product_cat' );
    if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
        continue;
    }
    ?>
        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class("dpg-col-lg-6 dpg-col-md-6 dpg-col-12 mb-4" . ' dpg-product-item-'. esc_attr( $settings["layout_type"])); ?>>
            
            <div class="post-grid-inner-style-8">
                <div class="post-grid-image-wrap">
                    <div class="post-grid-thumbnail" <?php Helper::markup(array("context" => "image")) ?>>
                        <a href="<?php the_permalink(); ?>">
                            <?php echo wp_kses_post($product->get_image( 'woocommerce_thumbnail', [ 'loading' => 'lazy' ] )); ?>
                        </a>
                    </div>
                </div>
                
                
                <div class="post-grid-text-wrap">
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
                    <?php $this->render_title(); ?>
                    <?php if ( ! empty( $settings['show_price'] ) ) : ?>
                        <div class="dpg-product-price">
                            <?php echo wp_kses_post((Woo_Helper::get_price_html( $product ))); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ( ! empty( $settings['show_excerpt'] ) ) : ?>
                        <div class="dpg-product-short-description post-grid-excerpt">
                            <?php echo wp_kses_post(apply_filters( 'woocommerce_short_description', $product->get_short_description())); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $settings['show_add_to_cart'] ) ) : ?>
                        <div class="dpg-product-add-to-cart">
                            <?php if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
                                woocommerce_template_loop_add_to_cart();
                            } ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div><!-- .post-grid-inner -->
            
        </article>
    <?php
endwhile;
wp_reset_postdata();
?>
