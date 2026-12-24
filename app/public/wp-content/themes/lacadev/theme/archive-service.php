<?php
/**
 * App Layout: layouts/app.php
 *
 * Archive Service template (Minimal Monochrome Editorial).
 *
 * @link    https://codex.wordpress.org/Template_Hierarchy
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

theBreadcrumb();
?>

<div class="ed-service-archive archive-service">
    <?php get_template_part('template-parts/page-hero'); ?>

    <section class="ed-section block-service">
        <div class="ed-wrap">
            <div class="block-service__list">
                <?php
                if (have_posts()) :
                    update_post_caches($GLOBALS['wp_query']->posts, 'service', true, true);

                    while (have_posts()) :
                        the_post();
                        get_template_part('template-parts/loop', 'service');
                    endwhile;
                    wp_reset_postdata();
                else :
                    echo '<p class="ed-prose">' . esc_html__('Chưa có dịch vụ nào.', 'laca') . '</p>';
                endif;
                ?>
            </div>

            <?php thePagination(); ?>
        </div>
    </section>
</div>
