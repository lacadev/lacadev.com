<?php
/**
 * Shared Notebook Archive Statistics Bar (accepts generic [{value, label}] items).
 *
 * Uses `.ed-journey-stats` styling shared across Craft & Journey notebook heroes.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_items = isset($args['items']) && is_array($args['items']) ? $args['items'] : [];
$modifier  = !empty($args['modifier'])
    ? ' ed-journey-stats--' . sanitize_key((string) $args['modifier'])
    : '';

$items = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $val   = isset($entry['value']) ? trim((string) $entry['value']) : '';
    $label = isset($entry['label']) ? trim((string) $entry['label']) : '';
    if ($val === '' || $label === '') {
        continue;
    }
    $items[] = [
        'value' => $val,
        'label' => $label,
    ];
}

if (empty($items)) {
    return;
}
?>

<dl class="ed-journey-stats<?php echo esc_attr($modifier); ?>">
    <?php foreach ($items as $item) : ?>
        <div class="ed-journey-stats__item">
            <dd class="ed-journey-stats__val"><?php echo esc_html($item['value']); ?></dd>
            <dt class="ed-journey-stats__label"><?php echo esc_html($item['label']); ?></dt>
        </div>
    <?php endforeach; ?>
</dl>
