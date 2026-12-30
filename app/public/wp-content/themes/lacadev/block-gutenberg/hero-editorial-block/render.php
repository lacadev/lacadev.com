<?php
/**
 * Editorial Hero Block Render Template (HUB-HERO-59 — 6 minimalist layouts).
 *
 * Layouts:
 * - center (default): Centered copy + 16:7 full-width image below (100% backward-compatible with published pages).
 * - split           : 12-col grid (5 cols left copy bottom-aligned, 6 cols right 4:5 image with 1-col gap).
 * - statement       : Text-only giant display H1 + 1px hairline + 2-col meta/lead row.
 * - fullbleed       : Edge-to-edge 21:9 image outside `.ed-wrap` (4:5 mobile) + 2-col copy row below; text first in DOM.
 * - portrait        : Small 112px circle/square portrait above concise centered copy (personal letter feel).
 * - triptych        : Left-aligned header + 3 staggered frames (4:5 / 1:1 offset / 4:5) with optional label & link.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$attributes = isset($attributes) && is_array($attributes) ? $attributes : [];

$allowed_layouts = ['center', 'split', 'statement', 'fullbleed', 'portrait', 'triptych'];
$layout          = isset($attributes['layout']) && in_array((string) $attributes['layout'], $allowed_layouts, true)
    ? (string) $attributes['layout']
    : 'center';

$portrait_shape = isset($attributes['portraitShape']) && in_array((string) $attributes['portraitShape'], ['circle', 'square'], true)
    ? (string) $attributes['portraitShape']
    : 'circle';

$raw_align  = isset($attributes['textAlign']) ? (string) $attributes['textAlign'] : '';
$text_align = in_array($raw_align, ['left', 'center'], true) ? $raw_align : '';

$meta_line = isset($attributes['metaLine']) ? trim((string) $attributes['metaLine']) : '';
$eyebrow   = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$meta_text = $meta_line !== '' ? $meta_line : ($layout === 'statement' ? $eyebrow : '');

$title = !empty($attributes['title'])
    ? trim((string) $attributes['title'])
    : __('Làm web, dựng thương hiệu, rồi lên đường', 'laca');

$title_italic = isset($attributes['titleItalic']) ? trim((string) $attributes['titleItalic']) : '';
$full_title   = $title_italic !== '' ? trim($title . ' ' . $title_italic) : $title;

$lead = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$primary_text = array_key_exists('primaryText', $attributes)
    ? trim((string) $attributes['primaryText'])
    : __('Bắt đầu dự án', 'laca');

$primary_url = !empty($attributes['primaryUrl'])
    ? (string) $attributes['primaryUrl']
    : home_url('/lien-he/');

$secondary_text = isset($attributes['secondaryText']) ? trim((string) $attributes['secondaryText']) : '';
$secondary_url  = !empty($attributes['secondaryUrl'])
    ? (string) $attributes['secondaryUrl']
    : home_url('/dich-vu/');

$link_text   = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';
$link_url    = !empty($attributes['linkUrl']) ? (string) $attributes['linkUrl'] : '';
$has_link    = ($link_text !== '' && $link_url !== '');
$has_actions = ($primary_text !== '' || $secondary_text !== '' || $has_link);

$image_id          = !empty($attributes['imageId']) ? absint($attributes['imageId']) : 0;
$image_caption     = isset($attributes['imageCaption']) ? trim((string) $attributes['imageCaption']) : '';
$caption_link_text = isset($attributes['captionLinkText']) ? trim((string) $attributes['captionLinkText']) : '';
$caption_link_url  = isset($attributes['captionLinkUrl']) ? trim((string) $attributes['captionLinkUrl']) : '';
$show_caption_link = ($caption_link_text !== '' && $caption_link_url !== '');

$raw_gallery = !empty($attributes['gallery']) && is_array($attributes['gallery'])
    ? array_slice($attributes['gallery'], 0, 3)
    : [];

$classes = ['ed-section', 'block-hero-editorial'];
if ($layout !== 'center') {
    $classes[] = 'block-hero-editorial--' . $layout;
}
if ($text_align !== '' && in_array($layout, ['center', 'portrait', 'statement'], true)) {
    $classes[] = 'block-hero-editorial--align-' . $text_align;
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

/**
 * Render the hero action buttons / editorial text link.
 */
$render_actions = static function () use ($has_actions, $primary_text, $primary_url, $secondary_text, $secondary_url, $has_link, $link_text, $link_url): void {
    if (!$has_actions) {
        return;
    }
    ?>
    <div class="hero-ed__actions">
        <?php if ($primary_text !== '') : ?>
            <a class="ed-btn ed-btn--primary" href="<?php echo esc_url($primary_url); ?>">
                <?php echo esc_html($primary_text); ?>
            </a>
        <?php endif; ?>
        <?php if ($secondary_text !== '') : ?>
            <a class="ed-btn ed-btn--secondary" href="<?php echo esc_url($secondary_url); ?>">
                <?php echo esc_html($secondary_text); ?>
            </a>
        <?php endif; ?>
        <?php if ($has_link) : ?>
            <a class="ed-link hero-ed__text-link" href="<?php echo esc_url($link_url); ?>">
                <?php echo esc_html($link_text); ?>
            </a>
        <?php endif; ?>
    </div>
    <?php
};

/**
 * Render a hero image with eager loading, high fetchpriority, and layout-appropriate sizes.
 */
$render_hero_img = static function (int $img_id, string $size, string $sizes_attr, bool $eager = true, string $alt_override = ''): void {
    $attrs = [
        'loading'  => $eager ? 'eager' : 'lazy',
        'decoding' => 'async',
        'sizes'    => $sizes_attr,
    ];
    if ($eager) {
        $attrs['fetchpriority'] = 'high';
    }
    if ($alt_override !== '') {
        $attrs['alt'] = $alt_override;
    }
    if ($img_id > 0) {
        echo wp_get_attachment_image($img_id, $size, false, $attrs);
    }
};

/**
 * Render caption + optional caption link.
 */
$render_caption = static function (bool $wrap = false) use ($image_caption, $show_caption_link, $caption_link_text, $caption_link_url): void {
    if ($image_caption === '' && !$show_caption_link) {
        return;
    }
    ?>
    <figcaption class="hero-ed__caption ed-caption<?php echo $wrap ? ' ed-wrap' : ''; ?>">
        <?php if ($image_caption !== '') : ?>
            <span><?php echo esc_html($image_caption); ?></span>
        <?php endif; ?>
        <?php if ($show_caption_link) : ?>
            <a class="ed-link hero-ed__caption-link" href="<?php echo esc_url($caption_link_url); ?>">
                <?php echo esc_html($caption_link_text); ?>
            </a>
        <?php endif; ?>
    </figcaption>
    <?php
};
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
<?php if ($layout === 'center') : ?>
    <div class="ed-wrap">
        <div class="hero-ed__stack">
            <div class="hero-ed__content">
                <?php if ($meta_line !== '') : ?>
                    <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_line); ?></p>
                <?php endif; ?>

                <h1 class="hero-ed__title ed-h1">
                    <?php echo esc_html($full_title); ?>
                </h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <?php $render_actions(); ?>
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

                <?php $render_caption(false); ?>
            </figure>
        </div>
    </div>

<?php elseif ($layout === 'split') : ?>
    <div class="ed-wrap">
        <div class="hero-ed__split">
            <div class="hero-ed__content">
                <?php if ($meta_line !== '') : ?>
                    <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_line); ?></p>
                <?php endif; ?>

                <h1 class="hero-ed__title ed-h1"><?php echo esc_html($full_title); ?></h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <?php $render_actions(); ?>
            </div>

            <figure class="hero-ed__figure hero-ed__figure--split">
                <div class="ed-media ed-media--4x5 hero-ed__media<?php echo $image_id <= 0 ? ' ed-media--empty' : ''; ?>">
                    <?php if ($image_id > 0) : ?>
                        <?php $render_hero_img($image_id, 'large', '(max-width: 992px) 100vw, 48vw', true); ?>
                    <?php endif; ?>
                </div>
                <?php $render_caption(false); ?>
            </figure>
        </div>
    </div>

<?php elseif ($layout === 'statement') : ?>
    <div class="ed-wrap">
        <div class="hero-ed__statement">
            <h1 class="hero-ed__title hero-ed__title--display"><?php echo esc_html($full_title); ?></h1>

            <hr class="hero-ed__rule" aria-hidden="true" />

            <div class="hero-ed__statement-foot">
                <div class="hero-ed__statement-meta">
                    <?php if ($meta_text !== '') : ?>
                        <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_text); ?></p>
                    <?php endif; ?>
                </div>
                <div class="hero-ed__statement-body">
                    <?php if ($lead !== '') : ?>
                        <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                    <?php endif; ?>
                    <?php $render_actions(); ?>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($layout === 'fullbleed') : ?>
    <div class="ed-wrap hero-ed__fullbleed-copy">
        <div class="hero-ed__fullbleed-grid">
            <div class="hero-ed__fullbleed-left">
                <?php if ($meta_line !== '') : ?>
                    <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_line); ?></p>
                <?php endif; ?>
                <h1 class="hero-ed__title ed-h1"><?php echo esc_html($full_title); ?></h1>
            </div>
            <div class="hero-ed__fullbleed-right">
                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>
                <?php $render_actions(); ?>
            </div>
        </div>
    </div>

    <figure class="hero-ed__figure hero-ed__figure--fullbleed">
        <div class="ed-media hero-ed__media hero-ed__media--fullbleed<?php echo $image_id <= 0 ? ' ed-media--empty' : ''; ?>">
            <?php if ($image_id > 0) : ?>
                <?php $render_hero_img($image_id, 'full', '100vw', true); ?>
            <?php endif; ?>
        </div>
        <?php $render_caption(true); ?>
    </figure>

<?php elseif ($layout === 'portrait') : ?>
    <div class="ed-wrap">
        <div class="hero-ed__portrait">
            <div class="hero-ed__content">
                <?php if ($meta_line !== '') : ?>
                    <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_line); ?></p>
                <?php endif; ?>

                <h1 class="hero-ed__title ed-h1"><?php echo esc_html($full_title); ?></h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <?php $render_actions(); ?>
            </div>

            <?php if ($image_id > 0) : ?>
                <figure class="hero-ed__portrait-figure">
                    <div class="hero-ed__portrait-frame hero-ed__portrait-frame--<?php echo esc_attr($portrait_shape); ?>">
                        <?php $render_hero_img($image_id, 'medium', '112px', true); ?>
                    </div>
                </figure>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($layout === 'triptych') : ?>
    <div class="ed-wrap">
        <div class="hero-ed__triptych-wrap">
            <div class="hero-ed__content">
                <?php if ($meta_line !== '') : ?>
                    <p class="hero-ed__meta ed-eyebrow"><?php echo esc_html($meta_line); ?></p>
                <?php endif; ?>

                <h1 class="hero-ed__title ed-h1"><?php echo esc_html($full_title); ?></h1>

                <?php if ($lead !== '') : ?>
                    <p class="hero-ed__lead"><?php echo wp_kses_post($lead); ?></p>
                <?php endif; ?>

                <?php $render_actions(); ?>
            </div>

            <?php
            $triptych_frames = [];
            foreach ($raw_gallery as $idx => $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $fid   = absint($entry['id'] ?? 0);
                $label = isset($entry['label']) ? trim((string) $entry['label']) : '';
                $href  = isset($entry['href']) ? esc_url_raw(trim((string) $entry['href'])) : '';
                $alt   = isset($entry['alt']) ? trim((string) $entry['alt']) : '';
                if ($fid <= 0 && $label === '') {
                    continue;
                }
                $triptych_frames[] = [
                    'id'    => $fid,
                    'label' => $label,
                    'href'  => $href,
                    'alt'   => $alt,
                    'slot'  => $idx,
                ];
            }
            ?>

            <?php if (!empty($triptych_frames)) : ?>
                <div
                    class="hero-ed__triptych-scroller"
                    tabindex="0"
                    role="region"
                    aria-label="<?php esc_attr_e('Bộ ba khung ảnh nổi bật', 'laca'); ?>"
                >
                    <div class="hero-ed__triptych">
                        <?php foreach ($triptych_frames as $f_idx => $frame) :
                            $is_middle = ($f_idx === 1);
                            $ratio_cls = $is_middle ? 'ed-media--1x1' : 'ed-media--4x5';
                            $item_cls  = 'hero-ed__triptych-item' . ($is_middle ? ' hero-ed__triptych-item--offset' : '');
                            $is_eager  = ($f_idx === 0);
                            $img_alt   = $frame['alt'] !== '' ? $frame['alt'] : $frame['label'];
                            ?>
                            <figure class="<?php echo esc_attr($item_cls); ?>">
                                <?php if ($frame['href'] !== '') : ?>
                                    <a class="hero-ed__triptych-link" href="<?php echo esc_url($frame['href']); ?>">
                                <?php endif; ?>

                                <div class="ed-media <?php echo esc_attr($ratio_cls); ?> hero-ed__triptych-media<?php echo $frame['id'] <= 0 ? ' ed-media--empty' : ''; ?>">
                                    <?php if ($frame['id'] > 0) : ?>
                                        <?php $render_hero_img($frame['id'], 'large', '(max-width: 992px) 78vw, 31vw', $is_eager, $img_alt); ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($frame['label'] !== '') : ?>
                                    <figcaption class="hero-ed__triptych-label ed-meta">
                                        <span><?php echo esc_html($frame['label']); ?></span>
                                        <?php if ($frame['href'] !== '') : ?>
                                            <span class="hero-ed__triptych-arrow" aria-hidden="true">→</span>
                                        <?php endif; ?>
                                    </figcaption>
                                <?php endif; ?>

                                <?php if ($frame['href'] !== '') : ?>
                                    </a>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
</section>
