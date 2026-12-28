<?php
/**
 * Editorial Trip Facts Block Render Template.
 *
 * Dynamic block reading A4 post_meta (`laca_ed_trip_meta`) for `get_the_ID()`.
 * Empty fields auto-hide; if all visible fields are empty, outputs nothing.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id = (int) get_the_ID();
if ($post_id <= 0 || !function_exists('laca_ed_trip_meta')) {
    return;
}

$meta   = laca_ed_trip_meta($post_id);
$hidden = !empty($attributes['hiddenFields']) && is_array($attributes['hiddenFields'])
    ? array_map('sanitize_key', $attributes['hiddenFields'])
    : [];

$labels = [
    'location'   => __('Địa điểm', 'laca'),
    'route'      => __('Cung đường', 'laca'),
    'days'       => __('Thời gian', 'laca'),
    'distance'   => __('Quãng đường', 'laca'),
    'vehicle'    => __('Phương tiện', 'laca'),
    'difficulty' => __('Độ khó', 'laca'),
    'cost'       => __('Chi phí ước tính', 'laca'),
    'season'     => __('Mùa đi đẹp nhất', 'laca'),
];

$difficulty_map = [
    'easy'   => __('Dễ', 'laca'),
    'medium' => __('Vừa', 'laca'),
    'hard'   => __('Khó', 'laca'),
];

$cells = [];
foreach ($labels as $key => $label) {
    if (in_array($key, $hidden, true)) {
        continue;
    }

    $value = trim((string) ($meta[$key] ?? ''));
    if ($value === '') {
        continue;
    }

    if ($key === 'difficulty' && isset($difficulty_map[$value])) {
        $value = $difficulty_map[$value];
    } elseif ($key === 'days' && preg_match('/^\d+$/', $value)) {
        $days_num = (int) $value;
        /* translators: %d: number of trip days */
        $value = sprintf(_n('%d ngày', '%d ngày', $days_num, 'laca'), $days_num);
    } elseif ($key === 'distance' && preg_match('/^[\d.,\s]+$/', $value)) {
        /* translators: %s: trip distance in kilometers */
        $value = sprintf(__('%s km', 'laca'), $value);
    }

    $cells[] = [
        'label' => $label,
        'value' => $value,
    ];
}

$gpx_url = !empty($meta['gpx']) ? esc_url_raw((string) $meta['gpx']) : '';
$map_url = !empty($meta['map_url']) ? esc_url_raw((string) $meta['map_url']) : '';
$permalink = (string) get_permalink($post_id);
$post_title = wp_strip_all_tags((string) get_the_title($post_id));

if (empty($cells)) {
    return;
}

$classes = ['block-trip-facts'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>" aria-label="<?php esc_attr_e('Thông tin chuyến đi', 'laca'); ?>">
    <div class="trip-facts__print-head" aria-hidden="true">
        <p class="trip-facts__print-title"><?php echo esc_html($post_title); ?></p>
        <?php if (has_post_thumbnail($post_id) && function_exists('getResponsivePostThumbnail')) : ?>
            <div class="trip-facts__print-thumb">
                <?php echo getResponsivePostThumbnail($post_id, 'tablet', ['alt' => $post_title]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
        <?php endif; ?>
    </div>

    <dl class="trip-facts__grid">
        <?php foreach ($cells as $cell) : ?>
            <div class="trip-facts__cell">
                <dt class="trip-facts__label ed-meta"><?php echo esc_html($cell['label']); ?></dt>
                <dd class="trip-facts__value"><?php echo esc_html($cell['value']); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <div class="trip-facts__actions">
        <?php if ($gpx_url !== '') : ?>
            <a class="ed-btn ed-btn--secondary trip-facts__action" href="<?php echo esc_url($gpx_url); ?>" download>
                <?php esc_html_e('Tải GPX', 'laca'); ?>
            </a>
        <?php endif; ?>
        <?php if ($map_url !== '') : ?>
            <a class="ed-btn ed-btn--secondary trip-facts__action" href="<?php echo esc_url($map_url); ?>" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e('Mở Google Maps', 'laca'); ?>
            </a>
        <?php endif; ?>
        <button type="button" class="ed-btn ed-btn--secondary trip-facts__action" onclick="window.print()">
            <?php esc_html_e('Lưu thẻ chuyến đi', 'laca'); ?>
        </button>
    </div>

    <p class="trip-facts__print-url">
        <?php
        /* translators: %s: permalink URL of the trip article */
        echo esc_html(sprintf(__('Bài viết gốc: %s', 'laca'), $permalink));
        ?>
    </p>
</section>
