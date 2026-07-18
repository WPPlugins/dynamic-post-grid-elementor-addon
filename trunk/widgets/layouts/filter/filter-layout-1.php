<?php 
use DEPG\Helper;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$filter_tax = !empty( $settings['filter_type'] ) ? $settings['filter_type'] : 'category';
?>
    <div class="depg-isotope-categories">
        <?php
            $depg_terms = get_terms(array(
                'taxonomy'   => $filter_tax ,
                'hide_empty' => true,
            ));

            if( is_array( $depg_terms ) && count( $depg_terms ) > 0 ){
                $isotpe_button = '<button class="depg-isotope-filter-btn active-filter" data-filter="*">'. __( 'Show All', 'dynamic-post-grid-elementor-addon' ) .'</button>';
                foreach( $depg_terms as $term ){
                    $isotpe_button .= sprintf( '<button class="depg-isotope-filter-btn" data-filter=".%s">%s</button></button>', esc_attr( $term->slug ),  esc_html( $term->name ) );
                }

                echo wp_kses_post( $isotpe_button ); 
            }
            
        ?>
    </div>
    <div class="depg-term-filter">
    <?php
        while ( $depg_get_all_posts->have_posts() ) :

            $depg_get_all_posts->the_post(); 
                $the_terms = get_the_terms( $depg_get_all_posts->post->ID, $filter_tax );
                $filter_data = '';

                if( is_array( $the_terms ) && count( $the_terms ) > 0 ){
                    
                    foreach( $the_terms as $term ){
                        $filter_data .= ' '.$term->slug;
                    }
                }
        ?>

            <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class(Helper::get_layout_class( $columns_desktop, $columns_tablet, $columns_mobile ) . ' depg-filter-item mb-5 '.esc_attr( $filter_data )); ?>>
            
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

        wp_reset_postdata();  ?>
    </div>