<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use DPG\Includes\Woo_Helper;
use DEPG\Helper;
$query           = $layout_data['query'];
$settings        = $layout_data['settings'];
$contentSettings = $layout_data['contentSettings'];
$widget          = $layout_data['widget'];

$i = 0;

while ( $depg_get_all_posts->have_posts() ) : $depg_get_all_posts->the_post();
    $product = wc_get_product( get_the_ID() );
    if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
        continue;
    }
    $i++;

    if( $i % 2 == 0 ) :
    ?>

        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class('dpg-list-post dpg-col-lg-12'); ?>>
            <div class="post-grid-inner dpg-row flex-wrap-reverse  g-0 align-items-center">
                <div class="dpg-col-lg-6">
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

                        <?php $this->render_excerpt(); ?>
                        
                        <?php if ( !empty( $settings['show_add_to_cart'] ) && function_exists( 'woocommerce_template_loop_add_to_cart' ) ) : ?>
                            <div class="dpg-product-add-to-cart">
                                <?php if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
                                    woocommerce_template_loop_add_to_cart();
                                } ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="dpg-col-lg-6">
                    <?php $this->render_thumbnail(); ?>
                </div>
                </div><!-- .post-grid-inner -->
           
        </article>
        
    <?php else: ?>

        <article id="post-<?php the_ID(); ?>" <?php post_class('dpg-list-post dpg-col-lg-12'); ?>>
            
            <div class="post-grid-inner dpg-row g-0 align-items-center">
                <div class="dpg-col-lg-6">
                    <?php $this->render_thumbnail(); ?>
                </div>
                <div class="dpg-col-lg-6">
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
                        <?php $this->render_excerpt(); ?>
                        <?php if ( !empty( $settings['show_add_to_cart'] ) && function_exists( 'woocommerce_template_loop_add_to_cart' ) ) : ?>
                            <div class="dpg-product-add-to-cart">
                                <?php if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
                                    woocommerce_template_loop_add_to_cart();
                                } ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div><!-- .blog-inner -->
           
        </article>

        <?php

    endif;
endwhile;
wp_reset_postdata();
?>
