<?php
/**
 * Editorial CTA Band Block Render Template.
 *
 * Uses fixed dark band tokens (`ed-section--ink` → `--ed-band` / `--ed-on-band`).
 * Skeleton fields (`title`, `primaryText/Url`) have gettext fallbacks.
 * Optional fields (`titleAccent`, `description`, `secondaryText`) render only when non-empty.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Có dự án cần làm?', 'laca');

$title_accent = isset($attributes['titleAccent']) ? trim((string) $attributes['titleAccent']) : '';
$description  = isset($attributes['description']) ? trim((string) $attributes['description']) : '';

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

$layout = isset($attributes['layout']) && $attributes['layout'] === 'inline' ? 'inline' : 'stack';

$classes = ['ed-section', 'ed-section--ink', 'block-cta-band', 'block-cta-band--' . $layout];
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
        <div class="cta-band__inner">
            <div class="cta-band__content">
                <h2 class="cta-band__title">
                    <span class="cta-band__title-main"><?php echo esc_html($title); ?></span>
                    <?php if ($title_accent !== '') : ?>
                        <span class="cta-band__title-accent"><?php echo esc_html($title_accent); ?></span>
                    <?php endif; ?>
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
                    <a class="ed-btn ed-btn--outline" href="<?php echo esc_url($secondary_url); ?>">
                        <?php echo esc_html($secondary_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
