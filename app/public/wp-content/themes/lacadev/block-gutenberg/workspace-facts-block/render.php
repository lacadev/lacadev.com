<?php
/**
 * Workspace Facts Block Render Template (HUB-IDEAS-38 C6).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$place_name = isset($attributes['placeName']) ? trim((string) $attributes['placeName']) : '';
$address    = isset($attributes['address']) ? trim((string) $attributes['address']) : '';
$map_url    = !empty($attributes['mapUrl']) ? esc_url_raw((string) $attributes['mapUrl']) : '';
$wifi       = isset($attributes['wifiMbps']) ? trim((string) $attributes['wifiMbps']) : '';
$power_key  = isset($attributes['powerOutlets']) ? sanitize_key((string) $attributes['powerOutlets']) : '';
$noise      = isset($attributes['noiseLevel']) ? trim((string) $attributes['noiseLevel']) : '';
$price      = isset($attributes['drinkPrice']) ? trim((string) $attributes['drinkPrice']) : '';
$hours      = isset($attributes['openHours']) ? trim((string) $attributes['openHours']) : '';
$rating     = max(1, min(5, (int) ($attributes['rating'] ?? 4)));
$notes      = isset($attributes['notes']) ? trim((string) $attributes['notes']) : '';

$power_map = [
    'many' => __('Nhiều', 'laca'),
    'few'  => __('Ít', 'laca'),
    'none' => __('Không có', 'laca'),
];
$power_label = $power_map[$power_key] ?? '';

$cells = [];
if ($address !== '') {
    $cells[] = ['label' => __('Địa chỉ', 'laca'), 'value' => $address, 'url' => $map_url];
}
if ($wifi !== '') {
    $cells[] = ['label' => __('Wifi', 'laca'), 'value' => $wifi, 'url' => ''];
}
if ($power_label !== '') {
    $cells[] = ['label' => __('Ổ điện', 'laca'), 'value' => $power_label, 'url' => ''];
}
if ($noise !== '') {
    $cells[] = ['label' => __('Độ ồn', 'laca'), 'value' => $noise, 'url' => ''];
}
if ($price !== '') {
    $cells[] = ['label' => __('Giá đồ uống', 'laca'), 'value' => $price, 'url' => ''];
}
if ($hours !== '') {
    $cells[] = ['label' => __('Giờ mở cửa', 'laca'), 'value' => $hours, 'url' => ''];
}
$cells[] = [
    'label' => __('Điểm làm việc', 'laca'),
    'value' => $rating . ' / 5',
    'url'   => '',
];

if ($place_name === '' && count($cells) <= 1) {
    return;
}

$classes = ['block-workspace-facts'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>" aria-label="<?php esc_attr_e('Thông số làm việc', 'laca'); ?>">
    <?php if ($place_name !== '') : ?>
        <div class="workspace-facts__head">
            <p class="ed-eyebrow workspace-facts__eyebrow"><?php esc_html_e('Góc làm việc', 'laca'); ?></p>
            <h3 class="ed-h3 workspace-facts__title"><?php echo esc_html($place_name); ?></h3>
        </div>
    <?php endif; ?>

    <dl class="workspace-facts__grid">
        <?php foreach ($cells as $c) : ?>
            <div class="workspace-facts__cell">
                <dt class="workspace-facts__label ed-meta"><?php echo esc_html($c['label']); ?></dt>
                <dd class="workspace-facts__value">
                    <?php if ($c['url'] !== '') : ?>
                        <a class="ed-link" href="<?php echo esc_url($c['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo esc_html($c['value']); ?>
                        </a>
                    <?php else : ?>
                        <?php echo esc_html($c['value']); ?>
                    <?php endif; ?>
                </dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <?php if ($notes !== '') : ?>
        <p class="workspace-facts__notes ed-caption"><?php echo esc_html($notes); ?></p>
    <?php endif; ?>
</section>
