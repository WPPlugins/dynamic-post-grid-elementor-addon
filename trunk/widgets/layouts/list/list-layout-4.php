<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); 
    $post_id = $depg_get_all_posts->post->ID; ?>
    

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-list-post dpg-col-12 mb-4'); ?>>
         
            <div class="post-list-inner-style-4">
            	<div class="post-list-image-wrap">
                    <?php $this->render_thumbnail(); ?>
                    <?php $this->render_terms( $post_id ); ?>
                </div>

            	
                <div class="post-grid-text-wrap">
               		<?php $this->render_title(); ?>
                       <?php $this->render_meta(); ?>
	                <?php $this->render_excerpt(); ?>
	                <?php $this->render_readmore('read-more-btn-outline'); ?>
                </div>

            </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>