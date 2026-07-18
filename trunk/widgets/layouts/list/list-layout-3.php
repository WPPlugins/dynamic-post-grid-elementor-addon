<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-list-post dpg-col-lg-6'); ?>>
            
            <div class="post-grid-inner dpg-row align-items-center">
                <div class="dpg-col-sm-5 depg-thumbnail-wrap">
                    <?php $this->render_thumbnail(); ?>
                    <div class="depg-list-date">
                        <span class="depg-list-date-date">
                            <?php echo get_the_date('j')?>
                        </span>
                        <span class="depg-list-date-month">
                            <?php echo get_the_date('M')?>
                        </span>
                    </div>
                </div>
                <div class="dpg-col-sm-7">
                    <div class="post-grid-text-wrap">
                        <?php $this->render_terms( $depg_get_all_posts->post->ID ); ?>
                        <?php $this->render_title(); ?>
                        <?php $this->render_excerpt(10); ?>
                        <?php $this->render_readmore('read-more-btn-outline'); ?>
                    </div>
                </div>
            	
                </div><!-- .post-grid-inner -->
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>