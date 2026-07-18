<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' mb-5'); ?>>
         
            <div class="post-grid-inner">
            	<div class="post-grid-inner-style-9" style="background-size: cover; background-repeat: no-repeat; background-position: center; background-image: url('<?php the_post_thumbnail_url( ); ?>')">
                    <div class="post-grid-title-meta-wraper">
                        <?php $this->render_title(); ?>
                        <?php $this->render_meta(); ?>
                    </div>
                </div>
                <div class="post-grid-title-meta">
                        <?php $this->render_title(); ?>
                        <?php $this->render_meta(); ?>
                </div>
                <div class="post-grid-text-wrap">
                    <?php $this->render_excerpt(); ?>
                    <?php $this->render_readmore('read-more-btn-outline'); ?>
                </div>

            </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>