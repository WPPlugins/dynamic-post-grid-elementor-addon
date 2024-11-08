<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-slide'); ?>>
            
            <div class="post-slider-inner">
            	
            	<?php $this->render_thumbnail(); ?>

                <div class="post-slider-text-wrap">
                    
                    <div class="post-slider-excerpt-wrap">
                        <?php $this->render_excerpt_slider_layout_4(); ?>
                    </div>
                    
                    <?php $this->render_meta(); ?>
                    
                </div>

            </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>