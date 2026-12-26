<?php
/**
 * Single Post Series Next-Part Box (HUB-32).
 *
 * Rendered at the end of post content when a next part exists in the series.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$ctx = isset($args['series_ctx']) && is_array($args['series_ctx'])
    ? $args['series_ctx']
    : (function_exists('laca_series_post_context') ? laca_series_post_context((int) get_the_ID()) : null);

if (empty($ctx['next']) || !is_array($ctx['next'])) {
    return;
}

$next      = $ctx['next'];
$next_part = (int) ($ctx['index'] ?? 1) + 1;
$total     = (int) ($ctx['total'] ?? 1);
?>
<nav class="ed-series-next" aria-label="<?php esc_attr_e('Phần tiếp theo trong chuỗi bài', 'laca'); ?>">
    <a class="ed-series-next__link" href="<?php echo esc_url($next['url']); ?>">
        <span class="ed-series-next__eyebrow ed-meta">
            <?php
            /* translators: 1: next part number, 2: total parts */
            echo esc_html(sprintf(__('Phần tiếp theo (%1$d/%2$d) →', 'laca'), $next_part, $total));
            ?>
        </span>
        <span class="ed-series-next__title"><?php echo esc_html($next['title']); ?></span>
    </a>
</nav>
