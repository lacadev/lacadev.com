<?php
/**
 * Shared Editorial Template Archive Partial (`archive-template.php` & `taxonomy-template_cat.php`).
 *
 * Uses the main query only (zero extra post queries):
 * 1. `page-intro-block` rendered via `render_block()` (single H1).
 * 2. Filter chips row: "Tất cả" + non-empty `template_cat` terms (`aria-current="page"` on active chip).
 * 3. Responsive editorial card grid (16:10 thumbnail with `alt=""` + `data-decorative`,
 *    category + year meta, H2 title, subtle "Đã làm thực tế" pill when `_is_real === 'yes'`).
 * 4. Editorial chip pagination (`laca_ed_pagination()`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$is_tax_view  = is_tax('template_cat');
$current_term = $is_tax_view ? get_queried_object() : null;
$is_term_obj  = ($current_term instanceof \WP_Term);

$intro_title = $is_term_obj
    ? (string) $current_term->name
    : __('Giao diện mẫu', 'laca');

$intro_lead = $is_term_obj
    ? trim(wp_strip_all_tags((string) $current_term->description))
    : __('Những mẫu website mình đã dựng và đang chuẩn bị. Bấm vào để xem chi tiết từng mẫu.', 'laca');

$archive_url = (string) get_post_type_archive_link('template');
$filter_terms = taxonomy_exists('template_cat')
    ? get_terms([
        'taxonomy'   => 'template_cat',
        'hide_empty' => true,
    ])
    : [];
if (!is_array($filter_terms)) {
    $filter_terms = [];
}

$paged      = max(1, (int) get_query_var('paged'));
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];

if (!empty($main_posts)) {
    update_post_caches($main_posts, 'template', true, true);
    update_object_term_cache(wp_list_pluck($main_posts, 'ID'), 'template');
}
?>

<div class="ed-template-archive" data-ed-swap="archive">
    <?php
    echo render_block([
        'blockName'    => 'lacadev/page-intro-block',
        'attrs'        => [
            'variant'        => 'default',
            'showBreadcrumb' => true,
            'title'          => $intro_title,
            'lead'           => $intro_lead,
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    ?>

    <?php if (!empty($filter_terms)) : ?>
        <section class="ed-archive-toolbar">
            <div class="ed-wrap">
                <div class="ed-archive-toolbar__inner">
                    <nav class="ed-archive-toolbar__chips" aria-label="<?php esc_attr_e('Lọc giao diện mẫu theo danh mục', 'laca'); ?>">
                        <?php if ($archive_url !== '') :
                            $all_active = !$is_term_obj;
                        ?>
                            <a
                                class="ed-chip<?php echo $all_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($archive_url); ?>"
                                data-ed-nav="chip"
                                <?php echo $all_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php esc_html_e('Tất cả', 'laca'); ?>
                            </a>
                        <?php endif; ?>

                        <?php foreach ($filter_terms as $term) :
                            if (!$term instanceof \WP_Term) {
                                continue;
                            }
                            $term_link = get_term_link($term);
                            if (is_wp_error($term_link)) {
                                continue;
                            }
                            $term_active = $is_term_obj && ((int) $current_term->term_id === (int) $term->term_id);
                        ?>
                            <a
                                class="ed-chip<?php echo $term_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($term_link); ?>"
                                data-ed-nav="chip"
                                <?php echo $term_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php echo esc_html($term->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="ed-section ed-template-archive__body">
        <div class="ed-wrap">
            <?php if (!empty($main_posts)) : ?>
                <div class="ed-template-grid">
                    <?php foreach ($main_posts as $post_obj) :
                        if (!$post_obj instanceof \WP_Post) {
                            continue;
                        }
                        $pid        = (int) $post_obj->ID;
                        $permalink  = get_permalink($pid);
                        $card_title = get_the_title($pid);
                        $year       = get_the_date('Y', $pid);

                        $is_real_raw = function_exists('carbon_get_post_meta')
                            ? carbon_get_post_meta($pid, 'is_real')
                            : get_post_meta($pid, '_is_real', true);
                        $is_real = ($is_real_raw === 'yes');

                        $cat_names = [];
                        $post_cats = get_the_terms($pid, 'template_cat');
                        if (is_array($post_cats)) {
                            foreach ($post_cats as $cat) {
                                if ($cat instanceof \WP_Term) {
                                    $cat_names[] = $cat->name;
                                }
                            }
                        }
                        $meta_parts = array_filter([
                            implode(', ', $cat_names),
                            $year,
                            $is_real ? __('Đã làm thực tế', 'laca') : '',
                        ], static fn($v) => $v !== '');
                        $meta_line  = implode(' | ', $meta_parts);

                        $thumb_id = (int) get_post_thumbnail_id($pid);
                        $qv_id    = 0;
                        if ($thumb_id <= 0) {
                            $raw_qv = function_exists('carbon_get_post_meta')
                                ? carbon_get_post_meta($pid, 'quick_view_img')
                                : get_post_meta($pid, '_quick_view_img', true);
                            $qv_id  = absint($raw_qv);
                        }
                    ?>
                        <article class="ed-tpl-card">
                            <a class="ed-tpl-card__link" href="<?php echo esc_url($permalink); ?>">
                                <div class="ed-tpl-card__media-wrap">
                                    <?php if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                                        <div class="ed-media ed-media--16x10">
                                            <?php
                                            echo getResponsivePostThumbnail($pid, 'desktop', [
                                                'alt'             => '',
                                                'data-decorative' => '1',
                                                'loading'         => 'lazy',
                                                'decoding'        => 'async',
                                            ]);
                                            ?>
                                        </div>
                                    <?php elseif ($qv_id > 0 && function_exists('getResponsiveImage')) : ?>
                                        <div class="ed-media ed-media--16x10">
                                            <?php
                                            echo getResponsiveImage($qv_id, 'desktop', [
                                                'alt'             => '',
                                                'data-decorative' => '1',
                                                'loading'         => 'lazy',
                                                'decoding'        => 'async',
                                            ]);
                                            ?>
                                        </div>
                                    <?php else : ?>
                                        <div class="ed-media ed-media--empty ed-media--16x10">
                                            <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="ed-tpl-card__body">
                                    <?php if ($meta_line !== '') : ?>
                                        <div class="ed-tpl-card__meta ed-meta"><?php echo esc_html($meta_line); ?></div>
                                    <?php endif; ?>
                                    <h2 class="ed-tpl-card__title"><?php echo esc_html($card_title); ?></h2>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if (function_exists('laca_ed_pagination')) : ?>
                    <?php echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                <?php endif; ?>
            <?php else : ?>
                <p class="ed-template-grid__empty ed-caption"><?php esc_html_e('Chưa có giao diện mẫu nào.', 'laca'); ?></p>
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
