<?php
/**
 * Single Post Series Top Navigation Box (HUB-32).
 *
 * Displays "Chuỗi bài: {name} · Phần n/m" + collapsible `<details>` list of parts.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$ctx = isset($args['series_ctx']) && is_array($args['series_ctx'])
    ? $args['series_ctx']
    : (function_exists('laca_series_post_context') ? laca_series_post_context((int) get_the_ID()) : null);

if (empty($ctx) || !($ctx['term'] instanceof \WP_Term)) {
    return;
}

$term      = $ctx['term'];
$term_url  = (string) ($ctx['term_url'] ?? '');
$items     = (array) ($ctx['items'] ?? []);
$part_idx  = (int) ($ctx['index'] ?? 1);
$total     = (int) ($ctx['total'] ?? count($items));
$post_id   = (int) get_the_ID();
?>
<aside class="ed-series-box" aria-label="<?php esc_attr_e('Chuỗi bài viết', 'laca'); ?>">
    <div class="ed-series-box__head">
        <p class="ed-series-box__label">
            <span class="ed-meta"><?php esc_html_e('Chuỗi bài:', 'laca'); ?></span>
            <?php if ($term_url !== '') : ?>
                <a class="ed-series-box__name" href="<?php echo esc_url($term_url); ?>"><?php echo esc_html($term->name); ?></a>
            <?php else : ?>
                <span class="ed-series-box__name"><?php echo esc_html($term->name); ?></span>
            <?php endif; ?>
            <span class="ed-series-box__sep" aria-hidden="true">·</span>
            <span class="ed-series-box__progress ed-meta">
                <?php
                /* translators: 1: current part number, 2: total parts in series */
                echo esc_html(sprintf(__('Phần %1$d/%2$d', 'laca'), $part_idx, $total));
                ?>
            </span>
        </p>
    </div>

    <details class="ed-series-box__details">
        <summary class="ed-series-box__summary">
            <?php
            /* translators: %d: total number of parts in the series */
            echo esc_html(sprintf(__('Xem tất cả %d phần', 'laca'), $total));
            ?>
        </summary>
        <ol class="ed-series-box__list">
            <?php foreach ($items as $idx => $item) :
                $is_current = ((int) $item['id'] === $post_id);
                $num_label  = sprintf('%02d', $idx + 1);
            ?>
                <li class="ed-series-box__item<?php echo $is_current ? ' is-current' : ''; ?>">
                    <span class="ed-series-box__num ed-meta" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
                    <?php if ($is_current) : ?>
                        <span class="ed-series-box__current" aria-current="page"><?php echo esc_html($item['title']); ?></span>
                    <?php else : ?>
                        <a class="ed-series-box__link" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </details>
</aside>
