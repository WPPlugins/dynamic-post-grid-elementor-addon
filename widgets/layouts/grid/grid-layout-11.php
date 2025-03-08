<?php
use DEPG\Helper;

if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

while ($depg_get_all_posts->have_posts()):
    $depg_get_all_posts->the_post();
    $post_id = $depg_get_all_posts->post->ID; ?>

    <article id="depg-post-<?php echo esc_attr($depg_get_all_posts->post->ID); ?>" <?php post_class("dpg-col-lg-6 dpg-col-md-6 dpg-col-12 mb-4"); ?>>

        <div class="post-grid-inner-style-<?php echo esc_attr($settings['grid_style']) ?>">
            <?php if (has_post_thumbnail()): ?>
                <div class="post-grid-image-wrap depg-thumbnail-wrap">
                    <?php $this->render_thumbnail(); ?>
                    <?php $this->render_terms($post_id); ?>
                    <div class="depg-title-wrap">
                        <?php $this->render_meta(); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="post-grid-text-wrap">
                <?php $this->render_title(); ?>
                <?php $this->render_excerpt('18'); ?>
                <?php $this->render_readmore('read-more-btn-outline'); ?>
            </div>

        </div><!-- .post-grid-inner -->

    </article>

    <?php

endwhile;

wp_reset_postdata(); ?>