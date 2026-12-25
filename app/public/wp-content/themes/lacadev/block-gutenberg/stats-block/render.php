<?php
/**
 * Editorial Stats Block Render Template.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$title = isset($attributes['title']) ? trim((string) $attributes['title']) : '';

$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];
$items     = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $value  = isset($entry['value']) ? trim((string) $entry['value']) : '';
    $suffix = isset($entry['suffix']) ? trim((string) $entry['suffix']) : '';
    $label  = isset($entry['label']) ? trim((string) $entry['label']) : '';
    if ($value === '' && $label === '') {
        continue;
    }
    $items[] = [
        'value'  => $value,
        'suffix' => $suffix,
        'label'  => $label,
    ];
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có con số nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$col_count = min(4, max(1, count($items)));

$classes = ['ed-section', 'block-stats'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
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

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($title !== '') : ?>
            <div class="stats-ed__head">
                <h2 class="ed-h2 stats-ed__title"><?php echo esc_html($title); ?></h2>
            </div>
        <?php endif; ?>

        <div class="stats-ed__grid stats-ed__grid--cols-<?php echo esc_attr((string) $col_count); ?>">
            <?php foreach ($items as $item) : ?>
                <div class="stats-ed__item">
                    <div class="stats-ed__metric">
                        <?php if ($item['value'] !== '') : ?>
                            <span class="stats-ed__value"><?php echo esc_html($item['value']); ?></span>
                        <?php endif; ?>
                        <?php if ($item['suffix'] !== '') : ?>
                            <span class="stats-ed__suffix"><?php echo esc_html($item['suffix']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($item['label'] !== '') : ?>
                        <p class="stats-ed__label ed-caption"><?php echo esc_html($item['label']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
