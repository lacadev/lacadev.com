<?php
/**
 * App Layout: layouts/app.php
 *
 * Course-style Series Detail Template (`/series/<slug>/`) — HUB-ORDER-SERIES-60.
 *
 * Displays:
 * - Split header (copy left, optional cover photo right): breadcrumb, eyebrow ("Chuỗi bài" + group),
 *   H1 title, term description, meta row (published/total count, total reading time, level, status),
 *   primary "Bắt đầu đọc →" button, and back link to `/series/`.
 * - Full numbered syllabus (01, 02…) with published articles (clickable + reading time + date)
 *   followed by optional dimmed planned articles ("Sắp viết", non-clickable). No pagination.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$term = get_queried_object();
if (!$term instanceof \WP_Term || $term->taxonomy !== 'series') {
    return;
}

$term_id   = (int) $term->term_id;
$meta      = function_exists('laca_series_meta') ? laca_series_meta($term_id) : [
    'cover_id'     => 0,
    'level'        => '',
    'level_label'  => '',
    'status'       => 'dang-viet',
    'status_label' => __('Đang viết', 'laca'),
    'group'        => '',
    'planned'      => [],
];
$items     = function_exists('laca_series_get_posts') ? laca_series_get_posts($term_id) : [];
$planned   = is_array($meta['planned'] ?? null) ? $meta['planned'] : [];
$pub_count = count($items);
$all_count = $pub_count + count($planned);

$total_minutes = 0;
foreach ($items as $it) {
    $total_minutes += max(1, (int) ($it['reading_time'] ?? 1));
}

$term_desc = trim(wp_strip_all_tags((string) term_description($term_id, 'series')));
$bc_html   = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$index_url = function_exists('laca_series_index_url') ? laca_series_index_url() : home_url('/series/');
$cover_id  = (int) ($meta['cover_id'] ?? 0);
$has_cover = $cover_id > 0 && wp_attachment_is_image($cover_id);

$eyebrow_parts = [__('Chuỗi bài', 'laca')];
if (!empty($meta['group'])) {
    $eyebrow_parts[] = (string) $meta['group'];
}

$stat_parts = [];
if (count($planned) > 0) {
    /* translators: 1: number of published articles, 2: total articles including planned */
    $stat_parts[] = sprintf(__('%1$d/%2$d bài', 'laca'), $pub_count, $all_count);
} else {
    /* translators: %d: number of published articles in the series */
    $stat_parts[] = sprintf(_n('%d bài', '%d bài', $pub_count, 'laca'), $pub_count);
}
if ($total_minutes > 0) {
    /* translators: %d: total estimated reading time in minutes */
    $stat_parts[] = sprintf(_n('%d phút đọc', '%d phút đọc', $total_minutes, 'laca'), $total_minutes);
}
if (!empty($meta['level_label'])) {
    $stat_parts[] = (string) $meta['level_label'];
}
if (!empty($meta['status_label'])) {
    $stat_parts[] = (string) $meta['status_label'];
}

$first_url = !empty($items[0]['url']) ? (string) $items[0]['url'] : '';
?>

<div class="ed-series-page">
    <header class="ed-series-hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-series-hero__bc ed-meta"><?php echo wp_kses_post($bc_html); ?></div>
            <?php endif; ?>

            <div class="ed-series-hero__grid<?php echo $has_cover ? ' has-cover' : ''; ?>">
                <div class="ed-series-hero__main">
                    <p class="ed-eyebrow ed-series-hero__eyebrow"><?php echo esc_html(implode(' · ', $eyebrow_parts)); ?></p>

                    <h1 class="ed-h1 ed-series-hero__title"><?php echo esc_html($term->name); ?></h1>

                    <?php if ($term_desc !== '') : ?>
                        <p class="ed-series-hero__desc"><?php echo esc_html($term_desc); ?></p>
                    <?php endif; ?>

                    <ul class="ed-series-hero__meta ed-meta" aria-label="<?php esc_attr_e('Thông tin chuỗi bài', 'laca'); ?>">
                        <?php foreach ($stat_parts as $part) : ?>
                            <li><?php echo esc_html($part); ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="ed-series-hero__actions">
                        <?php if ($first_url !== '') : ?>
                            <a class="ed-btn ed-btn--primary" href="<?php echo esc_url($first_url); ?>">
                                <?php esc_html_e('Bắt đầu đọc →', 'laca'); ?>
                            </a>
                        <?php endif; ?>
                        <a class="ed-link" href="<?php echo esc_url($index_url); ?>">
                            <?php esc_html_e('← Tất cả chuỗi bài', 'laca'); ?>
                        </a>
                    </div>
                </div>

                <?php if ($has_cover) : ?>
                    <figure class="ed-series-hero__figure">
                        <div class="ed-media ed-media--4x3 ed-series-hero__media">
                            <?php
                            echo wp_get_attachment_image($cover_id, 'large', false, [
                                'loading'       => 'eager',
                                'fetchpriority' => 'high',
                                'decoding'      => 'async',
                                'sizes'         => '(max-width: 992px) 100vw, 42vw',
                            ]);
                            ?>
                        </div>
                    </figure>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="ed-section ed-section--alt ed-series-syllabus" aria-labelledby="ed-series-toc-heading">
        <div class="ed-wrap">
            <div class="ed-section-head">
                <h2 id="ed-series-toc-heading" class="ed-h2"><?php esc_html_e('Mục lục chuỗi bài', 'laca'); ?></h2>
                <span class="ed-meta">
                    <?php
                    /* translators: %d: total entries in table of contents */
                    echo esc_html(sprintf(_n('%d mục', '%d mục', $all_count, 'laca'), $all_count));
                    ?>
                </span>
            </div>

            <?php if ($all_count > 0) : ?>
                <ol class="ed-series-toc">
                    <?php
                    $seq = 0;
                    foreach ($items as $item) :
                        $seq++;
                        $num_label     = sprintf('%02d', $seq);
                        $rt_min        = max(1, (int) ($item['reading_time'] ?? 1));
                        /* translators: %d: estimated reading time in minutes */
                        $rt_label      = sprintf(_n('%d phút đọc', '%d phút đọc', $rt_min, 'laca'), $rt_min);
                        $full_title    = (string) $item['title'];
                        $display_title = function_exists('laca_series_strip_title_prefix')
                            ? laca_series_strip_title_prefix($full_title, $term->name)
                            : $full_title;
                        ?>
                        <li class="ed-series-toc__item">
                            <a class="ed-series-toc__link" href="<?php echo esc_url((string) $item['url']); ?>" title="<?php echo esc_attr($full_title); ?>">
                                <span class="ed-series-toc__num ed-eyebrow" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
                                <span class="ed-series-toc__title"><?php echo esc_html($display_title); ?></span>
                                <span class="ed-series-toc__meta ed-meta">
                                    <?php if (!empty($item['date_display'])) : ?>
                                        <time datetime="<?php echo esc_attr((string) $item['date_iso']); ?>"><?php echo esc_html((string) $item['date_display']); ?></time>
                                        <span aria-hidden="true"> · </span>
                                    <?php endif; ?>
                                    <span><?php echo esc_html($rt_label); ?></span>
                                </span>
                                <span class="ed-series-toc__arrow" aria-hidden="true">→</span>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php foreach ($planned as $planned_title) :
                        $seq++;
                        $num_label = sprintf('%02d', $seq);
                        ?>
                        <li class="ed-series-toc__item is-planned">
                            <div class="ed-series-toc__row">
                                <span class="ed-series-toc__num ed-eyebrow" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
                                <span class="ed-series-toc__title"><?php echo esc_html($planned_title); ?></span>
                                <span class="ed-series-toc__badge ed-meta"><?php esc_html_e('Sắp viết', 'laca'); ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else : ?>
                <p class="ed-caption"><?php esc_html_e('Chuỗi bài này chưa có bài viết nào được xuất bản.', 'laca'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</div>
