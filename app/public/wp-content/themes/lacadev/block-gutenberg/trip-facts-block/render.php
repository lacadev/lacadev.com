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
    'location' => __('Địa điểm', 'laca'),
    'route'    => __('Cung đường', 'laca'),
    'days'     => __('Thời gian', 'laca'),
    'distance' => __('Quãng đường', 'laca'),
    'vehicle'  => __('Phương tiện', 'laca'),
    'cost'     => __('Chi phí ước tính', 'laca'),
    'season'   => __('Mùa đi đẹp nhất', 'laca'),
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

    if ($key === 'days' && preg_match('/^\d+$/', $value)) {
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
    <dl class="trip-facts__grid">
        <?php foreach ($cells as $cell) : ?>
            <div class="trip-facts__cell">
                <dt class="trip-facts__label ed-meta"><?php echo esc_html($cell['label']); ?></dt>
                <dd class="trip-facts__value"><?php echo esc_html($cell['value']); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</section>
