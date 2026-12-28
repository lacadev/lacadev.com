<?php
/**
 * Editorial Photo Essay Block Render Template.
 *
 * Layouts: 'wide-2tall' (1×21:9 + 2×4:5) | 'grid-3' (3×4:5) | 'single-wide' (1×21:9).
 * Uses `getResponsiveImage()` without overriding `alt` so alt comes from the Media Library.
 * Lazy-loaded and breaks out to `.ed-wrap` width wider than the 720px reading column.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$allowed_layouts = ['wide-2tall', 'grid-3', 'single-wide'];
$layout          = isset($attributes['layout']) && in_array($attributes['layout'], $allowed_layouts, true)
    ? $attributes['layout']
    : 'wide-2tall';

$eyebrow    = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title      = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$link_text  = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';
$link_url   = isset($attributes['linkUrl']) ? trim((string) $attributes['linkUrl']) : '';
$has_head   = $eyebrow !== '' || $title !== '' || ($link_text !== '' && $link_url !== '');
$title_font = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';
$t_stack    = ($title !== '' && $title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$t_weight   = ($t_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$t_fallback = ($t_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';
$t_class    = $t_stack !== '' ? 'ed-h2 has-laca-font' : 'ed-h2';
$t_style    = $t_stack !== '' ? sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($t_stack), $t_weight) : '';

$raw_images = !empty($attributes['images']) && is_array($attributes['images']) ? $attributes['images'] : [];
$images     = [];
foreach ($raw_images as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $img_id = absint($entry['id'] ?? 0);
    if ($img_id <= 0) {
        continue;
    }
    $images[] = [
        'id'      => $img_id,
        'caption' => trim((string) ($entry['caption'] ?? '')),
    ];
}

if (empty($images)) {
    return;
}

if ($layout === 'single-wide') {
    $images = array_slice($images, 0, 1);
}

$classes = ['block-photo-essay', 'block-photo-essay--' . $layout];
if ($has_head) {
    $classes[] = 'block-photo-essay--headed';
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

<?php echo $t_fallback; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<div<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($has_head) : ?>
            <div class="ed-section-head photo-essay__head">
                <div class="photo-essay__head-text">
                    <?php if ($eyebrow !== '') : ?>
                        <p class="ed-eyebrow photo-essay__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                    <?php endif; ?>
                    <?php if ($title !== '') : ?>
                        <h2 class="<?php echo esc_attr($t_class); ?>"<?php echo $t_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>
                </div>
                <?php if ($link_text !== '' && $link_url !== '') : ?>
                    <a class="ed-section-head__link" href="<?php echo esc_url($link_url); ?>">
                        <?php echo esc_html($link_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="photo-essay__grid">
            <?php foreach ($images as $idx => $item) :
                $is_wide   = ($layout === 'single-wide') || ($layout === 'wide-2tall' && $idx === 0);
                $media_cls = $is_wide ? 'photo-essay__media--21x9' : 'ed-media--4x5';
                $size      = $is_wide ? 'large' : 'desktop';
            ?>
                <figure class="photo-essay__figure<?php echo $is_wide ? ' photo-essay__figure--wide' : ''; ?>">
                    <div class="ed-media <?php echo esc_attr($media_cls); ?>">
                        <?php
                        if (function_exists('getResponsiveImage')) {
                            echo getResponsiveImage($item['id'], $size, [
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                            ]);
                        }
                        ?>
                    </div>
                    <?php if ($item['caption'] !== '') : ?>
                        <figcaption class="photo-essay__caption ed-caption">
                            <?php echo esc_html($item['caption']); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</div>
