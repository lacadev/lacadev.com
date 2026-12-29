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

$title      = !empty($attributes['title']) ? (string) $attributes['title'] : __('Lịch trình chi tiết', 'laca');
$title_font = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';
$raw_days   = !empty($attributes['days']) && is_array($attributes['days']) ? $attributes['days'] : [];

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$title_classes = ['route-tl__heading'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}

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

<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <h2 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html($title); ?></h2>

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
