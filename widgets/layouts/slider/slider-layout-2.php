<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-slide'); ?>>
         
            <div class="post-grid-inner">
                
                <div class="depg-image-wrapper">
                <?php
                $categories_list = get_the_category_list( ' ' );

				if ( $categories_list AND has_post_thumbnail()) {
				    printf( '<span class="post-categories">%s</span>', wp_kses_post( $categories_list) ); // WPCS: XSS OK.
				}
				?>	
            	<?php $this->render_thumbnail(); ?>

                </div><!-- .depg-image-wrapper -->

                <div class="post-grid-text-wrap">
               		<?php $this->render_title(); ?>
	                <?php $this->render_meta(); ?>
	                <?php //$this->render_excerpt(); ?>
	                <?php $this->render_readmore('read-more-btn-outline'); ?>
                </div>

            </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>