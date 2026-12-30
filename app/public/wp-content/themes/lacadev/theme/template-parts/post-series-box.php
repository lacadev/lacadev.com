<?php
/**
 * Single Post Series Top Navigation Box (HUB-32 + HUB-ORDER-SERIES-60).
 *
 * Displays "Chuỗi bài: {name} · Bài x/y" + collapsible `<details>` table of contents
 * listing all published posts (current item bold with `aria-current="page"`) and
 * optional dimmed planned posts ("Sắp viết").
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

$term     = $ctx['term'];
$term_url = (string) ($ctx['term_url'] ?? '');
$items    = (array) ($ctx['items'] ?? []);
$planned  = isset($ctx['planned']) && is_array($ctx['planned']) ? $ctx['planned'] : [];
$part_idx = (int) ($ctx['index'] ?? 1);
$total    = (int) ($ctx['total'] ?? count($items));
$all_cnt  = $total + count($planned);
$post_id  = (int) get_the_ID();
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
                /* translators: 1: current article number, 2: total published articles in series */
                echo esc_html(sprintf(__('Bài %1$d/%2$d', 'laca'), $part_idx, $total));
                ?>
            </span>
        </p>
    </div>

    <details class="ed-series-box__details">
        <summary class="ed-series-box__summary">
            <?php
            /* translators: %d: total items in series table of contents */
            echo esc_html(sprintf(__('Mục lục chuỗi (%d bài)', 'laca'), $all_cnt));
            ?>
        </summary>
        <ol class="ed-series-box__list">
            <?php
            $seq = 0;
            foreach ($items as $item) :
                $seq++;
                $is_current    = ((int) $item['id'] === $post_id);
                $num_label     = sprintf('%02d', $seq);
                $full_title    = (string) $item['title'];
                $display_title = function_exists('laca_series_strip_title_prefix')
                    ? laca_series_strip_title_prefix($full_title, $term->name)
                    : $full_title;
            ?>
                <li class="ed-series-box__item<?php echo $is_current ? ' is-current' : ''; ?>">
                    <span class="ed-series-box__num ed-meta" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
                    <?php if ($is_current) : ?>
                        <span class="ed-series-box__current" aria-current="page" title="<?php echo esc_attr($full_title); ?>"><?php echo esc_html($display_title); ?></span>
                    <?php else : ?>
                        <a class="ed-series-box__link" href="<?php echo esc_url((string) $item['url']); ?>" title="<?php echo esc_attr($full_title); ?>"><?php echo esc_html($display_title); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>

            <?php foreach ($planned as $planned_title) :
                $seq++;
                $num_label = sprintf('%02d', $seq);
            ?>
                <li class="ed-series-box__item is-planned">
                    <span class="ed-series-box__num ed-meta" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
                    <span class="ed-series-box__planned">
                        <span><?php echo esc_html((string) $planned_title); ?></span>
                        <span class="ed-series-box__badge ed-meta"><?php esc_html_e('Sắp viết', 'laca'); ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ol>
    </details>
</aside>
