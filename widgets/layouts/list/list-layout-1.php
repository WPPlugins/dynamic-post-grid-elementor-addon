<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-list-post dpg-col-12'); ?>>
            
            <div class="post-grid-inner dpg-row align-items-center">
                <div class="dpg-col-lg-4">
                    <?php $this->render_thumbnail(); ?>
                </div>
                <div class="dpg-col-lg-8">
                    <div class="post-grid-text-wrap">
                        <?php $this->render_title(); ?>
                        <?php $this->render_meta(); ?>
                        <?php $this->render_excerpt(); ?>
                        <?php $this->render_readmore('read-more-btn-outline'); ?>
                    </div>
                </div>
            	
                </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>