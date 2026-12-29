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
$series_ctx = function_exists('laca_series_post_context') ? laca_series_post_context($post_id) : null;
?>

<article class="single-post-template single-template<?php echo $is_journey ? ' ed-single-journey' : ' ed-single-article'; ?>">
    <?php get_template_part('template-parts/post-hero'); ?>

    <div class="ed-wrap">
        <div class="ed-single-layout ed-single-layout--centered">
            <div class="post-content-wrapper ed-reading-col">
                <?php if (!empty($series_ctx)) : ?>
                    <?php get_template_part('template-parts/post-series-box', null, ['series_ctx' => $series_ctx]); ?>
                <?php endif; ?>

                <?php if (!$is_journey && shortcode_exists('ez-toc')) : ?>
                    <div class="toc">
                        <?php echo do_shortcode('[ez-toc]'); ?>
                    </div>
                <?php endif; ?>

                <div class="post-body ed-prose">
                    <?php theContent(); ?>
                </div>

                <?php if (!empty($series_ctx['next'])) : ?>
                    <?php get_template_part('template-parts/post-series-next', null, ['series_ctx' => $series_ctx]); ?>
                <?php endif; ?>

                <?php
                $is_craft = !$is_journey && function_exists('laca_ed_post_in_notebook') && laca_ed_post_in_notebook($post_id, 'craft');
                if ($is_craft && function_exists('laca_post_service_cta')) :
                    $cta_service = laca_post_service_cta($post_id);
                    if ($cta_service instanceof \WP_Post) :
                        $cta_svc_id    = (int) $cta_service->ID;
                        $cta_svc_url   = (string) get_permalink($cta_svc_id);
                        $cta_svc_title = (string) get_the_title($cta_svc_id);
                        $cta_price     = trim((string) get_post_meta($cta_svc_id, '_service_price_from', true));
                        if ($cta_price === '' && function_exists('carbon_get_post_meta')) {
                            $cta_price = trim((string) carbon_get_post_meta($cta_svc_id, 'service_price_from'));
                        }
                        if ($cta_svc_url !== '' && $cta_svc_title !== '') :
                            ?>
                            <aside class="ed-post-service-cta" aria-label="<?php esc_attr_e('Dịch vụ liên quan', 'laca'); ?>">
                                <a class="ed-post-service-cta__link" href="<?php echo esc_url($cta_svc_url); ?>">
                                    <span class="ed-post-service-cta__body">
                                        <span class="ed-eyebrow ed-post-service-cta__eyebrow"><?php esc_html_e('Cần làm việc này cho website của bạn?', 'laca'); ?></span>
                                        <span class="ed-post-service-cta__main">
                                            <strong class="ed-post-service-cta__title"><?php echo esc_html($cta_svc_title); ?></strong>
                                            <?php if ($cta_price !== '') : ?>
                                                <span class="ed-post-service-cta__price">
                                                    <?php
                                                    /* translators: %s: starting price of service */
                                                    echo esc_html(sprintf(__('Giá từ %s', 'laca'), $cta_price));
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                    <span class="ed-post-service-cta__action" aria-hidden="true"><?php esc_html_e('Xem dịch vụ →', 'laca'); ?></span>
                                </a>
                            </aside>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

                <footer class="ed-post-end">
                    <?php get_template_part('template-parts/rating-box'); ?>
                    <?php get_template_part('template-parts/share_box'); ?>
                </footer>

                <?php if ($is_journey) : ?>
                    <?php get_template_part('template-parts/journey-author-cta'); ?>
                <?php endif; ?>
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
