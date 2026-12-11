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
        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class('dpg-list-post dpg-col-lg-6'); ?>>
            
            <div class="post-grid-inner dpg-row align-items-center">
                <div class="dpg-col-sm-5 depg-thumbnail-wrap">
                    <?php $this->render_thumbnail(); ?>
                    <div class="depg-list-date">
                        <span class="depg-list-date-date">
                            <?php echo esc_html( get_the_date('j') )?>
                        </span>
                        <span class="depg-list-date-month">
                            <?php echo esc_html( get_the_date('M') )?>
                        </span>
                    </div>
                </div>
                <div class="dpg-col-sm-7">
                    <div class="post-grid-text-wrap">
                        <div class="post-grid-title-meta-wraper">
                            <?php echo wp_kses_post(Woo_Helper::display_product_categories($terms)); ?>
                        </div>
                        <?php if ( !empty( $settings['show_price'] ) && !empty(Woo_Helper::get_price_html( $product )) ) : ?>
                            <div class="dpg-product-price">
                                <?php echo wp_kses_post(Woo_Helper::get_price_html($product)); ?>
                            </div>
                        <?php endif; ?>
                        <?php $this->render_title(); ?>
                        <?php $this->render_excerpt(10); ?>
                        <?php if ( ! empty( $settings['show_add_to_cart'] ) ) : ?>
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
