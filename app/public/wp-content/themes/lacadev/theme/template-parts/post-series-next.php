<?php
/**
 * Single Post Series End Navigation (Prev / Next / Series Index Completion) — HUB-ORDER-SERIES-60.
 *
 * Renders at the end of a single post belonging to a `series`:
 * - Left: "← Bài trước" when a previous published article exists.
 * - Right: "Bài sau →" when a next published article exists; otherwise
 *   "Bạn đã đọc hết chuỗi — xem các chuỗi khác →" linking to `/series/`.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$ctx = isset($args['series_ctx']) && is_array($args['series_ctx'])
    ? $args['series_ctx']
    : (function_exists('laca_series_post_context') ? laca_series_post_context((int) get_the_ID()) : null);

if (empty($ctx) || !is_array($ctx)) {
    return;
}

$term        = isset($ctx['term']) && $ctx['term'] instanceof \WP_Term ? $ctx['term'] : null;
$series_name = $term ? $term->name : '';
$prev        = !empty($ctx['prev']) && is_array($ctx['prev']) ? $ctx['prev'] : null;
$next        = !empty($ctx['next']) && is_array($ctx['next']) ? $ctx['next'] : null;
$index_url   = function_exists('laca_series_index_url') ? laca_series_index_url() : home_url('/series/');
?>
<nav class="ed-series-next" aria-label="<?php esc_attr_e('Điều hướng chuỗi bài viết', 'laca'); ?>">
    <div class="ed-series-next__grid<?php echo $prev === null ? ' ed-series-next__grid--single' : ''; ?>">
        <?php if ($prev !== null) :
            $prev_full    = (string) $prev['title'];
            $prev_display = ($series_name !== '' && function_exists('laca_series_strip_title_prefix'))
                ? laca_series_strip_title_prefix($prev_full, $series_name)
                : $prev_full;
            ?>
            <a class="ed-series-next__link ed-series-next__link--prev" href="<?php echo esc_url((string) $prev['url']); ?>" title="<?php echo esc_attr($prev_full); ?>">
                <span class="ed-series-next__eyebrow ed-meta"><?php esc_html_e('← Bài trước', 'laca'); ?></span>
                <span class="ed-series-next__title"><?php echo esc_html($prev_display); ?></span>
            </a>
        <?php endif; ?>

        <?php if ($next !== null) :
            $next_full    = (string) $next['title'];
            $next_display = ($series_name !== '' && function_exists('laca_series_strip_title_prefix'))
                ? laca_series_strip_title_prefix($next_full, $series_name)
                : $next_full;
            ?>
            <a class="ed-series-next__link ed-series-next__link--next" href="<?php echo esc_url((string) $next['url']); ?>" title="<?php echo esc_attr($next_full); ?>">
                <span class="ed-series-next__eyebrow ed-meta"><?php esc_html_e('Bài sau →', 'laca'); ?></span>
                <span class="ed-series-next__title"><?php echo esc_html($next_display); ?></span>
            </a>
        <?php else : ?>
            <a class="ed-series-next__link ed-series-next__link--done" href="<?php echo esc_url($index_url); ?>">
                <span class="ed-series-next__eyebrow ed-meta"><?php esc_html_e('Hoàn thành chuỗi bài', 'laca'); ?></span>
                <span class="ed-series-next__title"><?php esc_html_e('Bạn đã đọc hết chuỗi — xem các chuỗi khác →', 'laca'); ?></span>
            </a>
        <?php endif; ?>
    </div>
</nav>
