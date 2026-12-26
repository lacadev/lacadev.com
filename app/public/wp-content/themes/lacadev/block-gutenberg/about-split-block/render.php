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
$as_intro = !empty($attributes['asIntro']);

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Đứng sau La Cà Dev', 'laca');

$lead = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$body_html = isset($attributes['content']) && trim((string) $attributes['content']) !== ''
    ? wp_kses_post((string) $attributes['content'])
    : '';

$tags = isset($attributes['tags']) ? trim((string) $attributes['tags']) : '';

$link_text = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';

$link_url = !empty($attributes['linkUrl'])
    ? (string) $attributes['linkUrl']
    : home_url('/gioi-thieu/');

$link2_text = isset($attributes['link2Text']) ? trim((string) $attributes['link2Text']) : '';
$link2_url  = !empty($attributes['link2Url']) ? (string) $attributes['link2Url'] : '';

$image_position = isset($attributes['imagePosition']) && $attributes['imagePosition'] === 'right' ? 'right' : 'left';
$image_shape    = isset($attributes['imageShape']) && $attributes['imageShape'] === 'portrait' ? 'portrait' : 'circle';

$classes = ['ed-section', 'block-about-split'];
if ($image_position === 'right') {
    $classes[] = 'block-about-split--right';
}
if ($as_intro) {
    $classes[] = 'block-about-split--intro';
}
if ($image_shape === 'portrait') {
    $classes[] = 'block-about-split--portrait';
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

$portrait_cls = $image_shape === 'portrait'
    ? 'ed-media ed-media--4x5 about-sp__portrait about-sp__portrait--4x5'
    : 'ed-media about-sp__portrait';

$img_size = $image_shape === 'portrait' ? 'desktop' : 'tablet';
$has_link2 = $link2_text !== '' && $link2_url !== '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($as_intro) :
            $bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
            if ($bc_html !== '') :
        ?>
            <div class="about-sp__breadcrumb ed-meta">
                <?php echo wp_kses_post($bc_html); ?>
            </div>
        <?php endif; ?>
        <?php endif; ?>

        <div class="about-sp__grid">
            <div class="about-sp__media-col">
                <?php if ($image_id > 0 && function_exists('getResponsiveImage')) : ?>
                    <div class="<?php echo esc_attr($portrait_cls); ?>">
                        <?php
                        echo getResponsiveImage($image_id, $img_size, [
                            'loading'  => $as_intro ? 'eager' : 'lazy',
                            'decoding' => 'async',
                        ]);
                        ?>
                    </div>
                <?php else : ?>
                    <div class="<?php echo esc_attr($portrait_cls); ?> ed-media--empty">
                        <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="about-sp__content-col">
                <?php if ($as_intro) : ?>
                    <h1 class="ed-h1 about-sp__title" tabindex="-1"><?php echo esc_html($title); ?></h1>
                <?php else : ?>
                    <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($lead !== '') : ?>
                    <p class="about-sp__lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>

                <?php if ($body_html !== '') : ?>
                    <div class="about-sp__text">
                        <?php echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses_post ?>
                    </div>
                <?php endif; ?>

                <?php if ($tags !== '') : ?>
                    <p class="about-sp__tags ed-meta"><?php echo esc_html($tags); ?></p>
                <?php endif; ?>

                <?php if ($link_text !== '' || $has_link2) : ?>
                    <div class="about-sp__action<?php echo ($as_intro || $has_link2) ? ' about-sp__actions' : ''; ?>">
                        <?php if ($link_text !== '') : ?>
                            <a
                                class="<?php echo $as_intro ? 'ed-btn ed-btn--primary' : 'ed-link'; ?>"
                                href="<?php echo esc_url($link_url); ?>"
                            >
                                <?php echo esc_html($link_text); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($has_link2) : ?>
                            <a
                                class="<?php echo $as_intro ? 'ed-btn ed-btn--outline' : 'ed-link'; ?>"
                                href="<?php echo esc_url($link2_url); ?>"
                            >
                                <?php echo esc_html($link2_text); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
