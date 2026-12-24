<?php
/**
 * App Layout: layouts/app.php
 *
 * Archive Case Study template (`/du-an/`).
 * - `page-hero` (single H1 + i18n description)
 * - Service filter chips (`?dich-vu=<slug>`) with `data-ed-swap="archive"` & `data-ed-nav="chip"`
 * - 2-column grid via `laca_ed_post_card(..., 'case-study')`
 * - Ordered by `menu_order` ASC, `date` DESC (handled in `pre_get_posts`)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$archive_url = (string) get_post_type_archive_link('case_study');
$services    = function_exists('laca_cs_services_map') ? laca_cs_services_map() : [];
$counts      = function_exists('laca_cs_counts_by_service') ? laca_cs_counts_by_service() : [];
$total_count = array_sum($counts);

$raw_slug = get_query_var('dich-vu');
if (!is_string($raw_slug) || $raw_slug === '') {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public archive filter
    $raw_slug = isset($_GET['dich-vu']) ? (string) wp_unslash($_GET['dich-vu']) : '';
}
$active_slug = sanitize_title($raw_slug);

$paged      = max(1, (int) get_query_var('paged'));
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];

if (!empty($main_posts) && function_exists('laca_cs_prime_posts')) {
    laca_cs_prime_posts($main_posts);
}
?>

<div class="ed-case-archive" data-ed-swap="archive">
    <?php
    theBreadcrumb();
    get_template_part('template-parts/page-hero');
    ?>

    <?php if (!empty($services)) : ?>
        <section class="ed-archive-toolbar">
            <div class="ed-wrap">
                <div class="ed-archive-toolbar__inner">
                    <nav class="ed-archive-toolbar__chips" aria-label="<?php esc_attr_e('Lọc dự án theo dịch vụ', 'laca'); ?>">
                        <?php if ($archive_url !== '') :
                            $all_active = ($active_slug === '');
                            ?>
                            <a
                                class="ed-chip<?php echo $all_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($archive_url); ?>"
                                data-ed-nav="chip"
                                <?php echo $all_active ? 'aria-current="page"' : ''; ?>
                            >
                                <span><?php esc_html_e('Tất cả', 'laca'); ?></span>
                                <?php if ($total_count > 0) : ?>
                                    <span class="ed-case-archive__chip-count">(<?php echo esc_html(number_format_i18n($total_count)); ?>)</span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>

                        <?php foreach ($services as $svc) :
                            $svc_cnt = (int) ($counts[$svc['id']] ?? 0);
                            if ($svc_cnt <= 0 && $active_slug !== $svc['slug']) {
                                continue;
                            }
                            $chip_url    = add_query_arg('dich-vu', $svc['slug'], $archive_url);
                            $chip_active = ($active_slug === $svc['slug']);
                            ?>
                            <a
                                class="ed-chip<?php echo $chip_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($chip_url); ?>"
                                data-ed-nav="chip"
                                <?php echo $chip_active ? 'aria-current="page"' : ''; ?>
                            >
                                <span><?php echo esc_html($svc['title']); ?></span>
                                <?php if ($svc_cnt > 0) : ?>
                                    <span class="ed-case-archive__chip-count">(<?php echo esc_html(number_format_i18n($svc_cnt)); ?>)</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="ed-section ed-case-archive__body">
        <div class="ed-wrap">
            <?php if (!empty($main_posts)) : ?>
                <div class="ed-cs-grid">
                    <?php foreach ($main_posts as $idx => $post_obj) :
                        if (!$post_obj instanceof \WP_Post) {
                            continue;
                        }
                        echo laca_ed_post_card((int) $post_obj->ID, 'case-study', [
                            'heading_tag' => 'h2',
                            'image_size'  => 'tablet',
                            'priority'    => ($idx === 0),
                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                    endforeach; ?>
                </div>

                <?php if (function_exists('laca_ed_pagination')) : ?>
                    <?php echo laca_ed_pagination($wp_query, $paged, __('Phân trang dự án', 'laca')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                <?php endif; ?>
            <?php else : ?>
                <div class="ed-cs-empty">
                    <p class="ed-cs-empty__text"><?php esc_html_e('Chưa có dự án nào trong nhóm này.', 'laca'); ?></p>
                    <?php if ($active_slug !== '' && $archive_url !== '') : ?>
                        <a class="ed-btn ed-btn--secondary" href="<?php echo esc_url($archive_url); ?>" data-ed-nav="chip">
                            <?php esc_html_e('Xem tất cả dự án', 'laca'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div
    class="screen-reader-text"
    aria-live="polite"
    data-ed-nav-live
    data-loading-text="<?php esc_attr_e('Đang tải…', 'laca'); ?>"
    data-loaded-text="<?php /* translators: %s: tên chuyên mục */ esc_attr_e('Đã hiển thị: %s', 'laca'); ?>"
    data-error-text="<?php esc_attr_e('Không tải được, đang mở lại trang…', 'laca'); ?>"
></div>
