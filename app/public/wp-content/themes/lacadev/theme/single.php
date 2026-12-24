<?php
/**
 * App Layout: layouts/app.php
 *
 * Single post template (Minimal Monochrome Editorial).
 * - Unified header (`post-hero.php`): breadcrumb meta, H1 Oswald uppercase 36→28px in 760px col,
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

$post_id     = (int) get_the_ID();
$is_journey  = function_exists('laca_ed_post_in_branch') && laca_ed_post_in_branch($post_id, 'hanh-trinh');
$author_id   = (int) get_post_field('post_author', $post_id);
$author_name = $author_id > 0 ? (string) get_the_author_meta('display_name', $author_id) : '';
$author_bio  = $author_id > 0 ? trim((string) get_the_author_meta('description', $author_id)) : '';
$show_aside  = !$is_journey && $author_name !== '';
?>

<article class="single-post-template single-template<?php echo $is_journey ? ' ed-single-journey' : ' ed-single-article'; ?><?php echo $show_aside ? ' ed-single--has-aside' : ''; ?>">
    <?php get_template_part('template-parts/post-hero'); ?>

    <div class="ed-wrap">
        <div class="<?php echo $show_aside ? 'ed-single-layout' : 'ed-single-layout ed-single-layout--centered'; ?>">
            <div class="post-content-wrapper ed-reading-col">
                <?php if (!$is_journey && shortcode_exists('ez-toc')) : ?>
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
            </div>

            <?php if ($show_aside) : ?>
                <aside class="ed-author-aside" aria-label="<?php esc_attr_e('Tác giả bài viết', 'laca'); ?>">
                    <div class="ed-author-aside__inner">
                        <?php echo function_exists('laca_ed_author_avatar') ? laca_ed_author_avatar($author_id, $author_name, 'ed-author-aside__avatar') : get_avatar($author_id, 96, '', $author_name, ['class' => 'ed-author-aside__avatar']); ?>
                        <p class="ed-author-aside__eyebrow ed-eyebrow"><?php esc_html_e('Viết bởi', 'laca'); ?></p>
                        <p class="ed-author-aside__name"><?php echo esc_html($author_name); ?></p>
                        <?php if ($author_bio !== '') : ?>
                            <p class="ed-author-aside__bio"><?php echo esc_html($author_bio); ?></p>
                        <?php endif; ?>
                    </div>
                </aside>
            <?php endif; ?>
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
