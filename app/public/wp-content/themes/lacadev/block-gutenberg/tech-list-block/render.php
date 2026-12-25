<?php
/**
 * Editorial Tech List Block Render Template.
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

$raw_items = !empty($attributes['technologies']) && is_array($attributes['technologies'])
    ? $attributes['technologies']
    : [];

$items = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $name     = isset($entry['name']) ? trim((string) $entry['name']) : '';
    $icon_id  = isset($entry['iconId']) ? absint($entry['iconId']) : 0;
    $icon_url = isset($entry['iconUrl']) ? trim((string) $entry['iconUrl']) : '';

    if ($name === '' && $icon_id === 0 && $icon_url === '') {
        continue;
    }

    $items[] = [
        'name'     => $name,
        'icon_id'  => $icon_id,
        'icon_url' => $icon_url,
    ];
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có công cụ nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$has_head = ($eyebrow !== '' || $title !== '' || $lead !== '');

$classes = ['ed-section', 'block-tech-list'];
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
        <div class="tech-ed__layout">
            <?php if ($has_head) : ?>
                <div class="tech-ed__head">
                    <?php if ($eyebrow !== '') : ?>
                        <p class="tech-ed__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                    <?php endif; ?>

                    <?php if ($title !== '') : ?>
                        <h2 class="ed-h2 tech-ed__title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>

                    <?php if ($lead !== '') : ?>
                        <p class="tech-ed__lead ed-lead"><?php echo esc_html($lead); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <ul class="tech-ed__grid<?php echo !$has_head ? ' tech-ed__grid--full' : ''; ?>">
                <?php foreach ($items as $item) :
                    $has_icon = ($item['icon_id'] > 0 || $item['icon_url'] !== '');
                ?>
                    <li class="tech-ed__item">
                        <?php if ($has_icon) : ?>
                            <span class="tech-ed__icon">
                                <?php if ($item['icon_id'] > 0) : ?>
                                    <?php
                                    if (function_exists('getResponsiveImage')) {
                                        echo getResponsiveImage($item['icon_id'], 'thumbnail', [
                                            'alt'      => $item['name'],
                                            'class'    => 'tech-ed__icon-img',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]);
                                    } else {
                                        echo wp_get_attachment_image($item['icon_id'], 'thumbnail', false, [
                                            'alt'      => $item['name'],
                                            'class'    => 'tech-ed__icon-img',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]);
                                    }
                                    ?>
                                <?php elseif ($item['icon_url'] !== '') : ?>
                                    <img
                                        src="<?php echo esc_url($item['icon_url']); ?>"
                                        alt="<?php echo esc_attr($item['name']); ?>"
                                        class="tech-ed__icon-img"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($item['name'] !== '') : ?>
                            <span class="tech-ed__name"><?php echo esc_html($item['name']); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
