<?php
/**
 * Journey Archive Part — Aggregate Statistics Bar (3 metrics).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$stats = isset($args['stats']) && is_array($args['stats'])
    ? $args['stats']
    : ['trips' => 0, 'km' => 0, 'days' => 0];

$days_label = !empty($args['days_label'])
    ? (string) $args['days_label']
    : __('Ngày rong ruổi', 'laca');

$modifier = !empty($args['modifier'])
    ? ' ed-journey-stats--' . sanitize_key((string) $args['modifier'])
    : '';

$trips = (int) ($stats['trips'] ?? 0);
$km    = (int) ($stats['km'] ?? 0);
$days  = (int) ($stats['days'] ?? 0);

if ($trips <= 0 && $km <= 0 && $days <= 0) {
    return;
}
?>

<dl class="ed-journey-stats<?php echo esc_attr($modifier); ?>">
    <div class="ed-journey-stats__item">
        <dd class="ed-journey-stats__val"><?php echo esc_html(number_format_i18n($trips)); ?></dd>
        <dt class="ed-journey-stats__label"><?php esc_html_e('Cung đường', 'laca'); ?></dt>
    </div>

    <?php if ($km > 0) : ?>
        <div class="ed-journey-stats__item">
            <dd class="ed-journey-stats__val"><?php echo esc_html(number_format_i18n($km)); ?></dd>
            <dt class="ed-journey-stats__label"><?php esc_html_e('Km đã đi', 'laca'); ?></dt>
        </div>
    <?php endif; ?>

    <?php if ($days > 0) : ?>
        <div class="ed-journey-stats__item">
            <dd class="ed-journey-stats__val"><?php echo esc_html(number_format_i18n($days)); ?></dd>
            <dt class="ed-journey-stats__label"><?php echo esc_html($days_label); ?></dt>
        </div>
    <?php endif; ?>
</dl>
