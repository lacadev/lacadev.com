<?php
/**
 * Editorial Logo Strip Block Render Template.
 *
 * Displays 4–8 client/partner logos (grayscale -> color on hover) or
 * text names (`ed-meta`) when no image is set, inside an equal hairline grid.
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

$eyebrow = isset($attributes['eyebrow']) && trim((string) $attributes['eyebrow']) !== ''
    ? trim((string) $attributes['eyebrow'])
    : __('Đã làm cùng', 'laca');

$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];
$items     = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $name      = isset($entry['name']) ? trim((string) $entry['name']) : '';
    $image_id  = isset($entry['imageId']) ? absint($entry['imageId']) : 0;
    $image_url = isset($entry['imageUrl']) ? trim((string) $entry['imageUrl']) : '';
    $url       = isset($entry['url']) ? trim((string) $entry['url']) : '';

    if ($name === '' && $image_id <= 0 && $image_url === '') {
        continue;
    }

    $items[] = [
        'name'      => $name,
        'image_id'  => $image_id,
        'image_url' => $image_url,
        'url'       => $url,
    ];

    if (count($items) >= 8) {
        break;
    }
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có khách hàng nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$count = count($items);
if ($count <= 4) {
    $cols = $count;
} elseif ($count === 5) {
    $cols = 5;
} elseif ($count === 6) {
    $cols = 3;
} else {
    $cols = 4;
}

$classes = ['ed-section', 'block-logo-strip'];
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
        <?php if ($eyebrow !== '') : ?>
            <p class="logo-strip__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
        <?php endif; ?>

        <ul class="logo-strip__grid logo-strip__grid--cols-<?php echo esc_attr((string) $cols); ?>">
            <?php foreach ($items as $item) :
                $has_link = $item['url'] !== '';
                $tag      = $has_link ? 'a' : 'span';
                ?>
                <li class="logo-strip__item">
                    <<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        class="<?php echo $has_link ? 'logo-strip__link' : 'logo-strip__cell'; ?>"
                        <?php if ($has_link) : ?>
                            href="<?php echo esc_url($item['url']); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        <?php endif; ?>
                    >
                        <?php if ($item['image_id'] > 0) : ?>
                            <?php
                            echo wp_get_attachment_image($item['image_id'], 'medium', false, [
                                'class'    => 'logo-strip__img',
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                'alt'      => $item['name'],
                            ]);
                            ?>
                        <?php elseif ($item['image_url'] !== '') : ?>
                            <img
                                src="<?php echo esc_url($item['image_url']); ?>"
                                class="logo-strip__img"
                                loading="lazy"
                                decoding="async"
                                alt="<?php echo esc_attr($item['name']); ?>"
                            >
                        <?php else : ?>
                            <span class="logo-strip__name ed-meta"><?php echo esc_html($item['name']); ?></span>
                        <?php endif; ?>
                    </<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
