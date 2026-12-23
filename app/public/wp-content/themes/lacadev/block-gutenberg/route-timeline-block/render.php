<?php
/**
 * Editorial Route Timeline Block Render Template.
 *
 * Grid `72px | 1fr`, day label in `--ed-accent-text`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title    = !empty($attributes['title']) ? (string) $attributes['title'] : __('Lịch trình chi tiết', 'laca');
$raw_days = !empty($attributes['days']) && is_array($attributes['days']) ? $attributes['days'] : [];

$days = [];
foreach ($raw_days as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $label = trim((string) ($entry['label'] ?? ''));
    $day_t = trim((string) ($entry['title'] ?? ''));
    $dist  = trim((string) ($entry['distance'] ?? ''));
    $note  = trim((string) ($entry['note'] ?? ''));

    if ($label === '' && $day_t === '' && $note === '') {
        continue;
    }

    $days[] = [
        'label'    => $label,
        'title'    => $day_t,
        'distance' => $dist,
        'note'     => $note,
    ];
}

if (empty($days)) {
    return;
}

$classes = ['block-route-timeline'];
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
    <h2 class="route-tl__heading"><?php echo esc_html($title); ?></h2>

    <ol class="route-tl__list">
        <?php foreach ($days as $day) : ?>
            <li class="route-tl__row">
                <span class="route-tl__label"><?php echo esc_html($day['label']); ?></span>
                <div class="route-tl__body">
                    <?php if ($day['title'] !== '' || $day['distance'] !== '') : ?>
                        <div class="route-tl__top">
                            <?php if ($day['title'] !== '') : ?>
                                <h3 class="route-tl__title"><?php echo esc_html($day['title']); ?></h3>
                            <?php endif; ?>
                            <?php if ($day['distance'] !== '') : ?>
                                <span class="route-tl__distance ed-meta"><?php echo esc_html($day['distance']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($day['note'] !== '') : ?>
                        <p class="route-tl__note"><?php echo esc_html($day['note']); ?></p>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
