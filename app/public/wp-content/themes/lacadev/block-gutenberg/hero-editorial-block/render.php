<?php
/**
 * Editorial Hero Block Render Template.
 *
 * Skeleton fields (`title`, `primaryText/Url`) have gettext fallbacks.
 * Optional fields (`eyebrow`, `titleItalic`, `lead`, `secondaryText`,
 * `imageCaption`, `captionLinkText`) render only when non-empty.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Làm web, dựng thương hiệu —', 'laca');

$title_italic = isset($attributes['titleItalic']) ? trim((string) $attributes['titleItalic']) : '';
$lead         = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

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
        <div class="hero-ed__grid">
            <div class="hero-ed__content">
                <?php if ($eyebrow !== '') : ?>
                    <p class="hero-ed__eyebrow">
                        <span class="hero-ed__dot" aria-hidden="true"></span>
                        <span><?php echo esc_html($eyebrow); ?></span>
                    </p>
                <?php endif; ?>

                <h1 class="hero-ed__title">
                    <span class="hero-ed__title-main"><?php echo esc_html($title); ?></span>
                    <?php if ($title_italic !== '') : ?>
                        <em class="hero-ed__title-italic"><?php echo esc_html($title_italic); ?></em>
                    <?php endif; ?>
                </h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <div class="hero-ed__actions">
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

            <figure class="hero-ed__figure">
                <div class="ed-media hero-ed__media">
                    <?php if ($image_id > 0 && function_exists('getResponsiveImage')) : ?>
                        <?php
                        echo getResponsiveImage($image_id, 'desktop', [
                            'loading'       => 'eager',
                            'fetchpriority' => 'high',
                            'decoding'      => 'async',
                        ]);
                        ?>
                    <?php else : ?>
                        <div class="hero-ed__placeholder" aria-hidden="true">
                            <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <circle cx="296" cy="120" r="34" class="hero-ed__svg-sun" />
                                <path d="M0 370L115 245L205 330L292 220L400 340V500H0V370Z" class="hero-ed__svg-ridge-far" />
                                <path d="M0 415L148 300L256 392L345 318L400 375V500H0V415Z" class="hero-ed__svg-ridge-near" />
                            </svg>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($image_caption !== '' || $show_caption_link) : ?>
                    <figcaption class="hero-ed__caption ed-meta">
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
