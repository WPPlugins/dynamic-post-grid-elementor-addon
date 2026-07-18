<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post();
    $post_id = $depg_get_all_posts->post->ID;?>

        <article id="depg-post-<?php echo esc_attr( $post_id ); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' mb-5'); ?>>
         
            <div class="post-grid-inner">
            	<div class="post-grid-inner-style-<?php echo esc_attr($settings['grid_style']) ?>">
                    <?php $this->render_thumbnail(); ?>
                    <div class="post-grid-title-meta-wraper">
                        <?php $this->render_author_date(); ?>
                    </div>
                    <div class="post-grid-text-wrap">
                        <?php $this->render_terms( $post_id ); ?>
                        <?php $this->render_title(); ?>
                        <?php $this->render_readmore('read-more-btn-outline'); ?>
                    </div>
                    
                
                </div>

            </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>