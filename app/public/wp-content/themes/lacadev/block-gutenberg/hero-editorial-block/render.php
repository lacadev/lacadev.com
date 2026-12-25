<?php
/**
 * Editorial Hero Block Render Template (Minimal Monochrome — Centered Text + 16:7 Image Below).
 *
 * Preserves all saved block attributes (`eyebrow`, `titleItalic`, etc.) for backward compatibility
 * without rendering AI-design ornaments (no orange eyebrow dot, no mixed italic title).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? trim((string) $attributes['title'])
    : __('Làm web, dựng thương hiệu, rồi lên đường', 'laca');

$title_italic = isset($attributes['titleItalic']) ? trim((string) $attributes['titleItalic']) : '';
$full_title   = $title_italic !== '' ? trim($title . ' ' . $title_italic) : $title;

$lead = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$primary_text = !empty($attributes['primaryText'])
    ? (string) $attributes['primaryText']
    : __('Bắt đầu dự án', 'laca');

$primary_url = !empty($attributes['primaryUrl'])
    ? (string) $attributes['primaryUrl']
    : home_url('/lien-he/');

$secondary_text = isset($attributes['secondaryText']) ? trim((string) $attributes['secondaryText']) : '';
$secondary_url  = !empty($attributes['secondaryUrl'])
    ? (string) $attributes['secondaryUrl']
    : home_url('/dich-vu/');

$image_id          = !empty($attributes['imageId']) ? absint($attributes['imageId']) : 0;
$image_caption     = isset($attributes['imageCaption']) ? trim((string) $attributes['imageCaption']) : '';
$caption_link_text = isset($attributes['captionLinkText']) ? trim((string) $attributes['captionLinkText']) : '';
$caption_link_url  = isset($attributes['captionLinkUrl']) ? trim((string) $attributes['captionLinkUrl']) : '';

$show_caption_link = ($caption_link_text !== '' && $caption_link_url !== '');

$classes = ['ed-section', 'block-hero-editorial'];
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
        <div class="hero-ed__stack">
            <div class="hero-ed__content">
                <h1 class="hero-ed__title ed-h1">
                    <?php echo esc_html($full_title); ?>
                </h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <div class="hero-ed__actions">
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

            <figure class="hero-ed__figure">
                <div class="ed-media ed-media--16x7 hero-ed__media">
                    <?php if ($image_id > 0 && function_exists('getResponsiveImage')) : ?>
                        <?php
                        echo getResponsiveImage($image_id, 'desktop', [
                            'loading'       => 'eager',
                            'fetchpriority' => 'high',
                            'decoding'      => 'async',
                        ]);
                        ?>
                    <?php else : ?>
                        <div class="ed-media--empty hero-ed__placeholder">
                            <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($image_caption !== '' || $show_caption_link) : ?>
                    <figcaption class="hero-ed__caption ed-caption">
                        <?php if ($image_caption !== '') : ?>
                            <span><?php echo esc_html($image_caption); ?></span>
                        <?php endif; ?>
                        <?php if ($show_caption_link) : ?>
                            <a class="ed-link hero-ed__caption-link" href="<?php echo esc_url($caption_link_url); ?>">
                                <?php echo esc_html($caption_link_text); ?>
                            </a>
                        <?php endif; ?>
                    </figcaption>
                <?php endif; ?>
            </figure>
        </div>
    </div>
</section>
