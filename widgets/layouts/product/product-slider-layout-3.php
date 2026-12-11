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
        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class('dpg-slide depg-gs-common-1'); ?>>
            <div class="depg-thubnail-wrap">
                <div class="depg-thumbnail-overlay"></div>
                <?php $this->render_thumbnail(); ?>
                <div class="depg-title-wrap">
                    <?php $this->render_title(); ?>
                    <div class="degp-meta-data">
                        <?php if ( ! empty( $settings['show_price'] ) ) : ?>
                            <div class="dpg-product-price">
                                <?php echo wp_kses_post(Woo_Helper::get_price_html($product)); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ( !empty( $settings['show_rating'] ) ) : ?>
                            <div class="dpg-product-rating">
                                <?php echo wp_kses_post(Woo_Helper::get_rating_star_icon_html($product)); ?>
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
                </div>

                <div class="degp-term-meta">
                    <div class="post-grid-title-meta-wraper">
                        <?php echo wp_kses_post(Woo_Helper::display_product_categories($terms)); ?>
                    </div>
                </div>
            </div>
           
        </article>
     <?php


endwhile;
wp_reset_postdata();
?>
