<?php 
use DEPG\Helper;
$query           = $layout_data['query'];
$settings        = $layout_data['settings'];
$contentSettings = $layout_data['contentSettings'];
$widget          = $layout_data['widget'];

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr(get_the_ID()); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' mb-5'); ?>>
         
            <div class="post-grid-inner">
            	
            	<?php $this->render_thumbnail(); ?>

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