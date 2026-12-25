<?php
/**
 * Journey Archive Part — Aggregate Statistics Bar (3 metrics).
 *
 * Delegates markup to shared `template-parts/archive/notebook-stats.php`.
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

$modifier = !empty($args['modifier']) ? (string) $args['modifier'] : '';

$trips = (int) ($stats['trips'] ?? 0);
$km    = (int) ($stats['km'] ?? 0);
$days  = (int) ($stats['days'] ?? 0);

if ($trips <= 0 && $km <= 0 && $days <= 0) {
    return;
}

$items = [
    [
        'value' => number_format_i18n($trips),
        'label' => __('Cung đường', 'laca'),
    ],
];

if ($km > 0) {
    $items[] = [
        'value' => number_format_i18n($km),
        'label' => __('Km đã đi', 'laca'),
    ];
}

if ($days > 0) {
    $items[] = [
        'value' => number_format_i18n($days),
        'label' => $days_label,
    ];
}

get_template_part('template-parts/archive/notebook-stats', null, [
    'items'    => $items,
    'modifier' => $modifier,
]);
