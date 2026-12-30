<?php
/**
 * App Layout: layouts/app.php
 *
 * All Series Index Template (`/series/` & `/en/series/`) — HUB-ORDER-SERIES-60.
 *
 * Rendered via rewrite rule + query var `laca_series_index=1` (no DB page required).
 * Lists all non-empty `series` terms in the current language grouped by `crb_series_group`
 * (uncategorized series fall into "Khác").
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$term_args = [
    'taxonomy'   => 'series',
    'hide_empty' => true,
    'orderby'    => 'name',
    'order'      => 'ASC',
];
if (function_exists('pll_current_language')) {
    $curr_lang = (string) pll_current_language();
    if ($curr_lang !== '') {
        $term_args['lang'] = $curr_lang;
    }
}

$raw_terms = taxonomy_exists('series') ? get_terms($term_args) : [];
$groups    = [];
$other_key = __('Khác', 'laca');

if (is_array($raw_terms)) {
    foreach ($raw_terms as $term) {
        if (!$term instanceof \WP_Term) {
            continue;
        }
        $tid   = (int) $term->term_id;
        $posts = function_exists('laca_series_get_posts') ? laca_series_get_posts($tid) : [];
        if (empty($posts)) {
            continue;
        }
        $link = get_term_link($term);
        if (is_wp_error($link) || !is_string($link)) {
            continue;
        }

        $meta       = function_exists('laca_series_meta') ? laca_series_meta($tid) : [];
        $group_name = !empty($meta['group']) ? (string) $meta['group'] : $other_key;

        $total_min = 0;
        foreach ($posts as $p_row) {
            $total_min += max(1, (int) ($p_row['reading_time'] ?? 1));
        }

        $groups[$group_name][] = [
            'term'         => $term,
            'url'          => $link,
            'desc'         => trim(wp_strip_all_tags((string) $term->description)),
            'post_count'   => count($posts),
            'total_min'    => $total_min,
            'cover_id'     => (int) ($meta['cover_id'] ?? 0),
            'level_label'  => (string) ($meta['level_label'] ?? ''),
            'status_label' => (string) ($meta['status_label'] ?? ''),
        ];
    }
}

// Keep named groups sorted alphabetically and move "Khác" to the end
if (isset($groups[$other_key]) && count($groups) > 1) {
    $other_items = $groups[$other_key];
    unset($groups[$other_key]);
    ksort($groups);
    $groups[$other_key] = $other_items;
} else {
    ksort($groups);
}

$bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
?>

<div class="ed-series-index">
    <header class="ed-series-index__hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-series-index__bc ed-meta"><?php echo wp_kses_post($bc_html); ?></div>
            <?php endif; ?>
            <p class="ed-eyebrow"><?php esc_html_e('Thư viện có hệ thống', 'laca'); ?></p>
            <h1 class="ed-h1 ed-series-index__title"><?php esc_html_e('Chuỗi bài', 'laca'); ?></h1>
            <p class="ed-series-index__lead">
                <?php
                echo esc_html(
                    function_exists('laca_series_index_description')
                        ? laca_series_index_description()
                        : __('Những chủ đề dài hơi được chia thành từng phần theo thứ tự — đọc liền mạch từ đầu tới cuối như một cuốn sổ tay nhỏ.', 'laca')
                );
                ?>
            </p>
        </div>
    </header>

    <?php if (!empty($groups)) :
        $band_idx = 0;
        foreach ($groups as $group_label => $series_cards) :
            $band_idx++;
            $band_cls = ($band_idx % 2 === 1) ? 'ed-section ed-section--alt' : 'ed-section';
            ?>
            <section class="<?php echo esc_attr($band_cls); ?> ed-series-group">
                <div class="ed-wrap">
                    <div class="ed-section-head">
                        <h2 class="ed-h2"><?php echo esc_html($group_label); ?></h2>
                        <span class="ed-meta">
                            <?php
                            /* translators: %d: number of series in this group */
                            echo esc_html(sprintf(_n('%d chuỗi', '%d chuỗi', count($series_cards), 'laca'), count($series_cards)));
                            ?>
                        </span>
                    </div>

                    <div class="ed-series-index__grid">
                        <?php foreach ($series_cards as $card) :
                            $s_term    = $card['term'];
                            $cover_id  = (int) $card['cover_id'];
                            $has_cover = $cover_id > 0 && wp_attachment_is_image($cover_id);
                            /* translators: 1: number of posts, 2: total reading minutes */
                            $count_time = sprintf(
                                __('%1$d bài · %2$d phút', 'laca'),
                                (int) $card['post_count'],
                                (int) $card['total_min']
                            );
                            $meta_bits = array_values(array_filter([
                                $count_time,
                                $card['level_label'],
                                $card['status_label'],
                            ], static fn($v) => $v !== ''));
                            ?>
                            <article class="ed-series-card<?php echo $has_cover ? ' has-cover' : ''; ?>">
                                <a class="ed-series-card__link" href="<?php echo esc_url($card['url']); ?>">
                                    <?php if ($has_cover) : ?>
                                        <div class="ed-media ed-media--4x3 ed-series-card__thumb" aria-hidden="true">
                                            <?php
                                            echo wp_get_attachment_image($cover_id, 'medium', false, [
                                                'alt'      => '',
                                                'loading'  => 'lazy',
                                                'decoding' => 'async',
                                            ]);
                                            ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="ed-series-card__body">
                                        <h3 class="ed-series-card__title"><?php echo esc_html($s_term->name); ?></h3>

                                        <?php if ($card['desc'] !== '') : ?>
                                            <p class="ed-series-card__desc"><?php echo esc_html($card['desc']); ?></p>
                                        <?php endif; ?>

                                        <p class="ed-series-card__meta ed-meta">
                                            <?php echo esc_html(implode(' · ', $meta_bits)); ?>
                                        </p>
                                    </div>

                                    <span class="ed-series-card__arrow" aria-hidden="true">→</span>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    <?php else : ?>
        <section class="ed-section ed-section--alt">
            <div class="ed-wrap">
                <p class="ed-caption"><?php esc_html_e('Chưa có chuỗi bài nào được xuất bản trong ngôn ngữ này.', 'laca'); ?></p>
            </div>
        </section>
    <?php endif; ?>
</div>
