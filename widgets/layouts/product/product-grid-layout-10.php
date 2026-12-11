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
        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' mb-5'. ' dpg-product-item-'. esc_attr( $settings["layout_type"])); ?>>

            <div class="post-grid-inner">
                <div class="post-grid-inner-style-<?php echo esc_attr($settings['grid_style']) ?>">
                    <div class="post-grid-thumbnail" <?php Helper::markup(array("context" => "image")) ?>>
                        <a href="<?php the_permalink(); ?>">
                            <?php echo wp_kses_post($product->get_image( 'woocommerce_thumbnail', [ 'loading' => 'lazy' ] )); ?>
                        </a>
                    </div>
                    <div class="post-grid-title-meta-wraper">
                        <?php echo wp_kses_post(Woo_Helper::display_product_categories( $terms )); ?>
                    </div>
                    <div class="post-grid-text-wrap">
                        <h3 class="dpg-product-title dwl-post-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <?php if ( ! empty( $settings['show_price'] ) ) : ?>
                            <div class="dpg-product-price">
                                <?php echo wp_kses_post(Woo_Helper::get_price_html( $product )); ?>
                            </div>
                        <?php endif; ?>
                        <div class="depg-product-sub-content-wrap">
                            <?php if ( !empty( $settings['show_rating'] ) ) : ?>
                                <div class="dpg-product-rating">
                                    <?php echo wp_kses_post(Woo_Helper::get_rating_star_icon_html( $product )); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ( ! empty( $settings['show_excerpt'] ) ) : ?>
                                <div class="dpg-product-short-description post-grid-excerpt">
                                    <?php echo wp_kses_post(apply_filters( 'woocommerce_short_description', $product->get_short_description())); ?>
                                </div>
                            <?php endif; ?>
                        </div>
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
