<?php
/**
 * Editorial Values Block Render Template.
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

$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title   = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$lead    = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];
$items     = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $item_title = isset($entry['title']) ? trim((string) $entry['title']) : '';
    $item_text  = isset($entry['text']) ? trim((string) $entry['text']) : '';
    if ($item_title === '' && $item_text === '') {
        continue;
    }
    $items[] = [
        'title' => $item_title,
        'text'  => $item_text,
    ];
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có nguyên tắc nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-values'];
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
        <div class="values-ed__layout">
            <div class="values-ed__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="values-ed__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>

                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 values-ed__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($lead !== '') : ?>
                    <p class="values-ed__lead ed-lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>

            <div class="values-ed__grid">
                <?php foreach ($items as $idx => $item) :
                    $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                ?>
                    <article class="values-ed__item">
                        <span class="values-ed__num ed-meta"><?php echo esc_html($num); ?></span>
                        <?php if ($item['title'] !== '') : ?>
                            <h3 class="values-ed__item-title"><?php echo esc_html($item['title']); ?></h3>
                        <?php endif; ?>
                        <?php if ($item['text'] !== '') : ?>
                            <p class="values-ed__item-text"><?php echo esc_html($item['text']); ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
