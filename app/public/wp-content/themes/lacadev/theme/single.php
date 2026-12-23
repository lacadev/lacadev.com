<?php
/**
 * App Layout: layouts/app.php
 *
 * Single post template.
 * - Journey posts (`hanh-trinh` branch): full-bleed hero (E1), 720px reading column (E7), no duplicate featured image / ez-toc.
 * - Other posts: preserves existing breadcrumb, hero, featured image, ez-toc, plus 720px editorial reading column & author/related footer (E6–E7).
 *
 * @link    https://codex.wordpress.org/Template_Hierarchy
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id    = (int) get_the_ID();
$is_journey = function_exists('laca_ed_post_in_branch') && laca_ed_post_in_branch($post_id, 'hanh-trinh');

if (!$is_journey) {
    theBreadcrumb();
}
?>

<article class="single-post-template single-template<?php echo $is_journey ? ' ed-single-journey' : ' ed-single-article'; ?>">
    <!-- Hero Section -->
    <?php get_template_part('template-parts/post-hero'); ?>

    <div class="ed-wrap">
        <?php if (!$is_journey && has_post_thumbnail()) : ?>
            <div class="post-featured-image">
                <?php echo getResponsivePostThumbnail($post_id, 'full'); ?>
            </div>
        <?php endif; ?>

        <div class="post-content-wrapper ed-reading-col">
            <?php if (!$is_journey) : ?>
                <div class="toc">
                    <?php echo do_shortcode('[ez-toc]'); ?>
                </div>
            <?php endif; ?>

            <!-- Content Body -->
            <div class="post-body ed-prose">
                <?php theContent(); ?>
            </div>

            <div class="post-share">
                <?php get_template_part('template-parts/share_box'); ?>
            </div>

            <?php get_template_part('template-parts/rating-box'); ?>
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
