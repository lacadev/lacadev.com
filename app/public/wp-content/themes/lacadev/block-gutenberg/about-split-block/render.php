<?php
/**
 * Editorial About Split Block Render Template.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$image_id = !empty($attributes['imageId']) ? absint($attributes['imageId']) : 0;

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Đứng sau La Cà Dev', 'laca');

$body_html = isset($attributes['content']) && trim((string) $attributes['content']) !== ''
    ? wp_kses_post((string) $attributes['content'])
    : '';

$link_text = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';

$link_url = !empty($attributes['linkUrl'])
    ? (string) $attributes['linkUrl']
    : home_url('/gioi-thieu/');

$image_position = isset($attributes['imagePosition']) && $attributes['imagePosition'] === 'right' ? 'right' : 'left';

$classes = ['ed-section', 'block-about-split'];
if ($image_position === 'right') {
    $classes[] = 'block-about-split--right';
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
        <div class="about-sp__grid">
            <div class="about-sp__media-col">
                <?php if ($image_id > 0 && function_exists('getResponsiveImage')) : ?>
                    <div class="ed-media about-sp__portrait">
                        <?php
                        echo getResponsiveImage($image_id, 'tablet', [
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ]);
                        ?>
                    </div>
                <?php else : ?>
                    <div class="ed-media ed-media--empty about-sp__portrait">
                        <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="about-sp__content-col">
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
                <?php if ($body_html !== '') : ?>
                    <div class="about-sp__text">
                        <?php echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses_post ?>
                    </div>
                <?php endif; ?>
                <?php if ($link_text !== '') : ?>
                    <div class="about-sp__action">
                        <a class="ed-link" href="<?php echo esc_url($link_url); ?>">
                            <?php echo esc_html($link_text); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
