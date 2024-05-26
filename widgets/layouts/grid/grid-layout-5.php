<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

while ( $depg_get_all_posts->have_posts() ) :

    $depg_get_all_posts->the_post(); 
    $author_post_url = get_author_posts_url( get_the_author_meta('ID') );
    $month_url = get_month_link( get_the_date('Y'), get_the_date('m') );
    $categories = get_categories(  );
    $thumbnail_class = '';

    if( ! has_post_thumbnail(  ) ){
        $thumbnail_class = 'no-depg-post-thumbnail';
    }

    ?>

        <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ).' mb-5 depg-gs-common-1'); ?>>
            <div class="depg-thubnail-wrap <?php echo esc_attr( $thumbnail_class  )?>">
                <div class="depg-thumbnail-overlay"></div>
                <?php $this->render_thumbnail(); ?>
                <div class="depg-title-wrap">
                    <?php $this->render_title(); ?>
                    <div class="degp-meta-data">
                        <a href="<?php echo esc_url( $author_post_url ); ?>"><i class="fas fa-user"></i> <?php echo get_the_author();?></a>
                        <a href="<?php echo esc_url( $month_url );?>"><i class="fas fa-calendar"></i> <?php echo get_the_date('M j, Y'); ?></a>
                    </div>
                </div>

                <div class="degp-term-meta">
                    <a href="<?php echo esc_url( get_term_link( $categories[0]->term_id ) );?>"><?php echo esc_html( $categories[0]->name );?></a>
                </div>
            </div>
           
        </article>

        <?php

endwhile; 

wp_reset_postdata(); ?>