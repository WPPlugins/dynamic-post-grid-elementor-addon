<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$i = 0;

while ( $depg_get_all_posts->have_posts() ) :
    
    $depg_get_all_posts->the_post();
    
    $i++;

    if( $i % 2 == 0 ) :
    ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class('dpg-list-post dpg-col-lg-12'); ?>>
            <div class="post-grid-inner dpg-row flex-wrap-reverse  g-0 align-items-center">
                <div class="dpg-col-lg-6">
                    <div class="post-grid-text-wrap">
                        <?php $this->render_title(); ?>
                        <?php $this->render_meta(); ?>
                        <?php $this->render_excerpt(); ?>
                        <?php $this->render_readmore('read-more-btn-outline'); ?>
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
                        <?php $this->render_meta(); ?>
                        <?php $this->render_excerpt(); ?>
                        <?php $this->render_readmore('read-more-btn-outline'); ?>
                    </div>
                </div>
            </div><!-- .blog-inner -->
           
        </article>

        <?php

    endif;
    
endwhile; 

wp_reset_postdata(); ?>