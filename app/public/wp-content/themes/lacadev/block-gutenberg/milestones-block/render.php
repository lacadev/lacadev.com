<?php
/**
 * Editorial Milestones Block Render Template.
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

$variant = isset($attributes['variant']) && in_array((string) $attributes['variant'], ['default', 'project'], true)
    ? (string) $attributes['variant']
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
    $year       = isset($entry['year']) ? trim((string) $entry['year']) : '';
    $stage      = isset($entry['stage']) ? trim((string) $entry['stage']) : '';
    $item_title = isset($entry['title']) ? trim((string) $entry['title']) : '';
    $item_text  = isset($entry['text']) ? trim((string) $entry['text']) : '';
    $image_id   = !empty($entry['imageId']) ? absint($entry['imageId']) : 0;
    $image_url  = !empty($entry['imageUrl']) ? esc_url_raw((string) $entry['imageUrl']) : '';
    $image_alt  = isset($entry['imageAlt']) ? trim((string) $entry['imageAlt']) : '';
    if ($year === '' && $stage === '' && $item_title === '' && $item_text === '') {
        continue;
    }
    $items[] = [
        'year'     => $year,
        'stage'    => $stage,
        'title'    => $item_title,
        'text'     => $item_text,
        'imageId'  => $image_id,
        'imageUrl' => $image_url,
        'imageAlt' => $image_alt !== '' ? $image_alt : $item_title,
    ];
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có dấu mốc nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-milestones'];
if ($variant === 'project') {
    $classes[] = 'block-milestones--project';
}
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
        <div class="milestones-ed__layout">
            <div class="milestones-ed__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="milestones-ed__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>

                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 milestones-ed__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($lead !== '') : ?>
                    <p class="milestones-ed__lead ed-lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>

            <ol class="milestones-ed__list">
                <?php foreach ($items as $item) : ?>
                    <li class="milestones-ed__row">
                        <div class="milestones-ed__year">
                            <?php if ($item['stage'] !== '') : ?>
                                <span class="milestones-ed__stage ed-eyebrow"><?php echo esc_html($item['stage']); ?></span>
                            <?php endif; ?>
                            <?php if ($item['year'] !== '') : ?>
                                <span class="milestones-ed__date"><?php echo esc_html($item['year']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="milestones-ed__body">
                            <?php if ($item['title'] !== '') : ?>
                                <h3 class="milestones-ed__item-title"><?php echo esc_html($item['title']); ?></h3>
                            <?php endif; ?>
                            <?php if ($item['text'] !== '') : ?>
                                <p class="milestones-ed__item-text"><?php echo esc_html($item['text']); ?></p>
                            <?php endif; ?>
                            <?php if ($item['imageId'] > 0 || $item['imageUrl'] !== '') : ?>
                                <figure class="milestones-ed__media">
                                    <?php
                                    if ($item['imageId'] > 0 && function_exists('getResponsiveImage')) {
                                        echo getResponsiveImage($item['imageId'], 'tablet', [
                                            'alt'      => $item['imageAlt'],
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    } else {
                                        echo '<img src="' . esc_url($item['imageUrl']) . '" alt="' . esc_attr($item['imageAlt']) . '" loading="lazy" decoding="async" />';
                                    }
                                    ?>
                                </figure>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>
