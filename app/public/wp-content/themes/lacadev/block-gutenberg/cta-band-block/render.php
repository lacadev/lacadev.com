<?php
/**
 * Editorial CTA Band Block Render Template (Minimal Monochrome — Centered on `--ed-paper`).
 *
 * Preserves all saved attributes (`title`, `titleAccent`, `description`, `primaryText/Url`,
 * `secondaryText/Url`, `layout`) for backward compatibility.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? trim((string) $attributes['title'])
    : __('Có dự án cần làm?', 'laca');

$title_accent = isset($attributes['titleAccent']) ? trim((string) $attributes['titleAccent']) : '';
$title_font   = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';
$full_title   = $title_accent !== '' ? trim($title . ' ' . $title_accent) : $title;
$description  = isset($attributes['description']) ? trim((string) $attributes['description']) : '';

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$title_classes = ['cta-band__title'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}

$primary_text = !empty($attributes['primaryText'])
    ? (string) $attributes['primaryText']
    : __('Gửi yêu cầu', 'laca');

$primary_url = !empty($attributes['primaryUrl'])
    ? (string) $attributes['primaryUrl']
    : home_url('/lien-he/');

$secondary_text = isset($attributes['secondaryText']) ? trim((string) $attributes['secondaryText']) : '';
$secondary_url  = !empty($attributes['secondaryUrl'])
    ? (string) $attributes['secondaryUrl']
    : home_url('/templates/');

$layout  = isset($attributes['layout']) && $attributes['layout'] === 'inline' ? 'inline' : 'stack';
$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$classes = ['ed-section', 'block-cta-band', 'block-cta-band--' . $layout];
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

<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="cta-band__inner">
            <div class="cta-band__content">
                <h2 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                    <?php echo esc_html($full_title); ?>
                </h2>
                <?php if ($description !== '') : ?>
                    <p class="cta-band__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>

            <div class="cta-band__actions">
                <a class="ed-btn ed-btn--primary" href="<?php echo esc_url($primary_url); ?>">
                    <?php echo esc_html($primary_text); ?>
                </a>
                <?php if ($secondary_text !== '') : ?>
                    <a class="ed-btn ed-btn--secondary" href="<?php echo esc_url($secondary_url); ?>">
                        <?php echo esc_html($secondary_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
