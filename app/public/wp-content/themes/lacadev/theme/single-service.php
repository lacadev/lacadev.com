<?php
/**
 * App Layout: layouts/app.php
 *
 * Single Service template (Minimal Monochrome Editorial).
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

<article class="single-service-template single-template ed-single-editorial">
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

                <?php
                $service_id    = (int) get_the_ID();
                $service_slug  = (string) get_post_field('post_name', $service_id);
                $service_cases = function_exists('laca_cs_for_service') ? laca_cs_for_service($service_id, 3) : [];
                $cs_archive    = (string) get_post_type_archive_link('case_study');
                $cs_filter_url = ($cs_archive !== '' && $service_slug !== '')
                    ? add_query_arg('dich-vu', $service_slug, $cs_archive)
                    : $cs_archive;
                if (!empty($service_cases)) :
                    ?>
                    <section class="ed-service-cases" aria-label="<?php esc_attr_e('Dự án đã làm', 'laca'); ?>">
                        <div class="ed-cs-section-head">
                            <h2 class="ed-h2"><?php esc_html_e('Dự án đã làm', 'laca'); ?></h2>
                            <?php if ($cs_filter_url !== '') : ?>
                                <a class="ed-link" href="<?php echo esc_url($cs_filter_url); ?>">
                                    <?php esc_html_e('Xem tất cả dự án →', 'laca'); ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="ed-cs-grid ed-cs-grid--service">
                            <?php foreach ($service_cases as $cs_post) :
                                if (!$cs_post instanceof \WP_Post) {
                                    continue;
                                }
                                echo laca_ed_post_card((int) $cs_post->ID, 'case-study', [
                                    'heading_tag'   => 'h3',
                                    'image_size'    => 'tablet',
                                    'service_id'    => $service_id,
                                    'service_title' => (string) get_the_title($service_id),
                                ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                            endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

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
