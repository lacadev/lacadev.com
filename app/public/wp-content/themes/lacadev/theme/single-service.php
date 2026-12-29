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

$service_id = (int) get_the_ID();

if (post_password_required($service_id)) {
    $protected_bc = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
    ?>
    <article class="single-service-template single-template ed-single-editorial ed-single-service--protected">
        <header class="post-hero ed-post-hero">
            <div class="ed-wrap">
                <div class="ed-reading-col">
                    <?php if ($protected_bc !== '') : ?>
                        <div class="ed-post-hero__bc ed-meta">
                            <?php echo wp_kses_post($protected_bc); ?>
                        </div>
                    <?php endif; ?>
                    <h1 class="post-title ed-post-hero__title"><?php the_title(); ?></h1>
                </div>
            </div>
        </header>

        <div class="ed-wrap">
            <div class="ed-single-layout ed-single-layout--centered">
                <div class="post-content-wrapper ed-reading-col">
                    <div class="post-body ed-prose">
                        <?php echo get_the_password_form($service_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core password form ?>
                    </div>
                </div>
            </div>
        </div>
    </article>
    <?php
    return;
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
                $service_details = function_exists('laca_service_details') ? laca_service_details($service_id) : [];
                $deliverables    = $service_details['deliverables'] ?? [];
                $timeline        = (string) ($service_details['timeline'] ?? '');
                $not_for         = $service_details['not_for'] ?? [];
                $service_faq     = $service_details['faq'] ?? [];
                $has_left_scope  = !empty($deliverables) || $timeline !== '';
                $has_right_scope = !empty($not_for);
                if ($has_left_scope || $has_right_scope) :
                    ?>
                    <section class="ed-service-scope" aria-label="<?php esc_attr_e('Phạm vi dịch vụ', 'laca'); ?>">
                        <div class="ed-service-scope__grid<?php echo ($has_left_scope && $has_right_scope) ? '' : ' ed-service-scope__grid--single'; ?>">
                            <?php if ($has_left_scope) : ?>
                                <div class="ed-service-scope__col ed-service-scope__col--deliverables">
                                    <h2 class="ed-h2"><?php esc_html_e('Bạn nhận được', 'laca'); ?></h2>
                                    <?php if (!empty($deliverables)) : ?>
                                        <ul class="ed-service-deliverables">
                                            <?php foreach ($deliverables as $item) : ?>
                                                <li><?php echo esc_html($item); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                    <?php if ($timeline !== '') : ?>
                                        <p class="ed-service-timeline">
                                            <span class="ed-meta"><?php esc_html_e('Thời gian:', 'laca'); ?></span>
                                            <span><?php echo esc_html($timeline); ?></span>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_right_scope) : ?>
                                <div class="ed-service-scope__col ed-service-scope__col--not-for">
                                    <h2 class="ed-h2"><?php esc_html_e('Chưa hợp nếu…', 'laca'); ?></h2>
                                    <ul class="ed-service-not-for">
                                        <?php foreach ($not_for as $item) : ?>
                                            <li><?php echo esc_html($item); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($service_faq)) : ?>
                    <section class="ed-service-faq" aria-label="<?php esc_attr_e('Câu hỏi thường gặp', 'laca'); ?>">
                        <h2 class="ed-h2"><?php esc_html_e('Câu hỏi thường gặp', 'laca'); ?></h2>
                        <div class="ed-faq">
                            <?php foreach ($service_faq as $faq_item) : ?>
                                <details class="ed-faq__item">
                                    <summary class="ed-faq__question"><?php echo esc_html($faq_item['question']); ?></summary>
                                    <div class="ed-faq__answer"><?php echo wp_kses_post(wpautop(esc_html($faq_item['answer']))); ?></div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php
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
