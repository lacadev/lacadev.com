<?php
/**
 * App Layout: layouts/app.php
 *
 * Single Template showcase detail (Minimal Monochrome Editorial).
 * Reuses `post-hero.php` (single breadcrumb + H1 + meta + single featured image),
 * `share_box.php`, and `rating-box.php`.
 *
 * @link    https://codex.wordpress.org/Template_Hierarchy
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<article class="single-showcase-template single-template ed-single-editorial">
    <?php get_template_part('template-parts/post-hero'); ?>

    <div class="ed-wrap">
        <div class="ed-single-layout ed-single-layout--centered">
            <div class="post-content-wrapper ed-reading-col">
                <?php if (shortcode_exists('ez-toc')) : ?>
                    <div class="toc">
                        <?php echo do_shortcode('[ez-toc]'); ?>
                    </div>
                <?php endif; ?>

                <div class="post-body ed-prose">
                    <?php theContent(); ?>
                </div>

                <div class="post-share">
                    <?php get_template_part('template-parts/share_box'); ?>
                </div>

                <?php get_template_part('template-parts/rating-box'); ?>

                <div class="post-comments">
                    <?php
                    if (comments_open() || get_comments_number()) :
                        comments_template();
                    endif;
                    ?>
                </div>
            </div>
        </div>
    </div>
</article>
