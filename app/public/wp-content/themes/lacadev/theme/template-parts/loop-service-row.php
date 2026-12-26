<?php
/**
 * Service Archive Row Partial (Style A — Large Numbered Rows).
 *
 * Expected `$args`:
 * - 'index'     (int)   1-based row number
 * - 'cs_counts' (array) Map of service_id => case study count (pre-fetched to avoid N+1)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id = (int) get_the_ID();
if ($post_id <= 0) {
    return;
}

$index      = isset($args['index']) ? max(1, (int) $args['index']) : 1;
$cs_counts  = isset($args['cs_counts']) && is_array($args['cs_counts'])
    ? $args['cs_counts']
    : (function_exists('laca_cs_counts_by_service') ? laca_cs_counts_by_service() : []);
$cs_metrics = isset($args['cs_metrics']) && is_array($args['cs_metrics'])
    ? $args['cs_metrics']
    : [];

$url       = get_the_permalink($post_id);
$title     = get_the_title($post_id);
$excerpt   = trim(wp_strip_all_tags((string) get_the_excerpt($post_id)));
$cs_count  = (int) ($cs_counts[$post_id] ?? 0);
$cs_metric = isset($cs_metrics[$post_id]) && is_array($cs_metrics[$post_id]) ? $cs_metrics[$post_id] : null;

$price_from = trim((string) get_post_meta($post_id, '_service_price_from', true));
if ($price_from === '' && function_exists('carbon_get_post_meta')) {
    $price_from = trim((string) carbon_get_post_meta($post_id, 'service_price_from'));
}

$raw_highlights = (string) get_post_meta($post_id, '_service_highlights', true);
if ($raw_highlights === '' && function_exists('carbon_get_post_meta')) {
    $raw_highlights = (string) carbon_get_post_meta($post_id, 'service_highlights');
}
$highlights = array_slice(
    array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $raw_highlights) ?: []),
        static fn($line) => $line !== ''
    )),
    0,
    3
);

$num_label = sprintf('%02d', $index);
?>

<article class="service-row">
    <div class="service-row__num" aria-hidden="true"><?php echo esc_html($num_label); ?></div>

    <div class="service-row__main">
        <?php if ($title !== '') : ?>
            <h2 class="ed-h2 service-row__title">
                <a class="service-row__title-link" href="<?php echo esc_url($url); ?>">
                    <?php echo esc_html($title); ?>
                </a>
            </h2>
        <?php endif; ?>

        <?php if ($excerpt !== '') : ?>
            <p class="service-row__excerpt"><?php echo esc_html($excerpt); ?></p>
        <?php endif; ?>

        <?php if (!empty($highlights)) : ?>
            <ul class="service-row__highlights">
                <?php foreach ($highlights as $item) : ?>
                    <li><?php echo esc_html($item); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($cs_metric['headline'])) : ?>
            <p class="service-row__result">
                <span class="service-row__result-label ed-meta"><?php esc_html_e('Kết quả tiêu biểu:', 'laca'); ?></span>
                <strong class="service-row__result-val"><?php echo esc_html($cs_metric['headline']); ?></strong>
                <?php if (!empty($cs_metric['label'])) : ?>
                    <span class="service-row__result-desc">— <?php echo esc_html($cs_metric['label']); ?></span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="service-row__aside">
        <?php if ($price_from !== '') : ?>
            <div class="service-row__price-wrap">
                <span class="ed-meta service-row__price-label"><?php esc_html_e('Từ', 'laca'); ?></span>
                <span class="service-row__price"><?php echo esc_html($price_from); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($cs_count > 0) : ?>
            <p class="service-row__count ed-meta">
                <?php
                /* translators: %d: number of case studies for this service */
                echo esc_html(sprintf(_n('%d dự án', '%d dự án', $cs_count, 'laca'), $cs_count));
                ?>
            </p>
        <?php endif; ?>

        <a class="ed-link service-row__cta" href="<?php echo esc_url($url); ?>">
            <?php esc_html_e('Xem chi tiết →', 'laca'); ?>
        </a>
    </div>
</article>
