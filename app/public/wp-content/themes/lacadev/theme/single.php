<?php
/**
 * App Layout: layouts/app.php
 *
 * Single post template (Minimal Monochrome Editorial).
 * - Unified header (`post-hero.php`): breadcrumb meta, H1 Be Vietnam Pro in 760px col,
 *   meta line, and square featured image below title.
 * - Craft posts (`!is_journey`): optional sticky author sidebar at >= 1200px (circular portrait + 2 lines).
 * - Journey posts (`hanh-trinh` branch): centered 760px reading column without sidebar or ez-toc.
 *
 * @link    https://codex.wordpress.org/Template_Hierarchy
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id    = (int) get_the_ID();
$is_journey = function_exists('laca_ed_post_in_notebook') && laca_ed_post_in_notebook($post_id, 'journey');
?>

<article class="single-post-template single-template<?php echo $is_journey ? ' ed-single-journey' : ' ed-single-article'; ?>">
    <?php get_template_part('template-parts/post-hero'); ?>

    <div class="ed-wrap">
        <div class="ed-single-layout ed-single-layout--centered">
            <div class="post-content-wrapper ed-reading-col">
                <?php if (!$is_journey && shortcode_exists('ez-toc')) : ?>
                    <div class="toc">
                        <?php echo do_shortcode('[ez-toc]'); ?>
                    </div>
                <?php endif; ?>

                <div class="post-body ed-prose">
                    <?php theContent(); ?>
                </div>

                <footer class="ed-post-end">
                    <?php get_template_part('template-parts/rating-box'); ?>
                    <?php get_template_part('template-parts/share_box'); ?>
                </footer>
            </div>
        </div>

        <?php get_template_part('template-parts/post-editorial-footer'); ?>

        <div class="post-content-wrapper ed-reading-col">
            <div class="post-comments">
                <?php
                if (comments_open() || get_comments_number()) :
                    comments_template();
                endif;
                ?>
            </div>
        </div>
    </div>
</article>
