<?php
/**
 * Editorial Photo Album Block Render Template (HUB-TRAVEL-41 ITERATION 1 — 13 layouts + PhucNT display fonts).
 *
 * Layouts (13):
 *   mosaic | masonry | scrapbook | torn | filmstrip | strip
 *   dated-grid | poster | diary | slanted | trio | wave | bigword
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$allowed_layouts = [
    'mosaic',
    'masonry',
    'scrapbook',
    'torn',
    'filmstrip',
    'strip',
    'dated-grid',
    'poster',
    'diary',
    'slanted',
    'trio',
    'wave',
    'bigword',
];
$layout = isset($attributes['layout']) && in_array((string) $attributes['layout'], $allowed_layouts, true)
    ? (string) $attributes['layout']
    : 'mosaic';

$default_tone  = ($layout === 'poster') ? 'mono' : 'color';
$tone          = isset($attributes['tone']) && in_array((string) $attributes['tone'], ['color', 'mono'], true)
    ? (string) $attributes['tone']
    : $default_tone;
$title         = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$note          = isset($attributes['note']) ? trim((string) $attributes['note']) : '';
$meta          = isset($attributes['meta']) ? trim((string) $attributes['meta']) : '';
$show_captions = !empty($attributes['showCaptions']);
$use_lightbox  = array_key_exists('lightbox', $attributes) ? (bool) $attributes['lightbox'] : true;

// Raw serialized block attrs (before WP_Block_Type::prepare_attributes_for_render applies type/default coercion).
$raw_attrs = (isset($block) && $block instanceof \WP_Block && is_array($block->parsed_block['attrs'] ?? null))
    ? $block->parsed_block['attrs']
    : $attributes;

$raw_mw_from_post = $raw_attrs['maxWidth'] ?? ($attributes['maxWidth'] ?? null);
$is_legacy_width  = is_string($raw_mw_from_post) && in_array($raw_mw_from_post, ['content', 'wide', 'full'], true);

$resolve_mw = static function ($raw, int $fallback): int {
    if (is_string($raw)) {
        $legacy_map = [
            'content' => 55,
            'wide'    => 90,
            'full'    => 100,
        ];
        if (isset($legacy_map[$raw])) {
            return $legacy_map[$raw];
        }
    }
    if (is_numeric($raw)) {
        return max(20, min(100, (int) $raw));
    }
    return $fallback;
};

$raw_mw_pc = $raw_mw_from_post;
if ($raw_mw_pc === null && isset($raw_attrs['align'])) {
    $legacy_align = sanitize_key((string) $raw_attrs['align']);
    if ($legacy_align === 'full') {
        $raw_mw_pc = 100;
    } elseif ($legacy_align === 'wide') {
        $raw_mw_pc = 90;
    }
}

$max_width_pc     = $resolve_mw($raw_mw_pc, 70);
$max_width_tablet = $resolve_mw($attributes['maxWidthTablet'] ?? null, 100);
$max_width_mobile = $resolve_mw($attributes['maxWidthMobile'] ?? null, 100);

$valid_frame_aligns = ['left', 'center', 'right'];
$frame_align_pc     = in_array((string) ($attributes['contentAlign'] ?? ''), $valid_frame_aligns, true)
    ? (string) $attributes['contentAlign']
    : 'center';
$frame_align_tablet = in_array((string) ($attributes['contentAlignTablet'] ?? ''), $valid_frame_aligns, true)
    ? (string) $attributes['contentAlignTablet']
    : 'center';
$frame_align_mobile = in_array((string) ($attributes['contentAlignMobile'] ?? ''), $valid_frame_aligns, true)
    ? (string) $attributes['contentAlignMobile']
    : 'center';

$has_raw_head = array_key_exists('headAlign', $raw_attrs);
if ($has_raw_head && in_array((string) $raw_attrs['headAlign'], ['left', 'center'], true)) {
    $head_align = (string) $raw_attrs['headAlign'];
} elseif (
    !$has_raw_head
    && $is_legacy_width
    && !array_key_exists('contentAlignTablet', $raw_attrs)
    && !array_key_exists('contentAlignMobile', $raw_attrs)
) {
    // Legacy block before M2: `contentAlign` held header text alignment.
    $head_align     = ($frame_align_pc === 'center') ? 'center' : 'left';
    $frame_align_pc = 'center';
} elseif (array_key_exists('headAlign', $attributes) && in_array((string) $attributes['headAlign'], ['left', 'center'], true)) {
    $head_align = (string) $attributes['headAlign'];
} else {
    $head_align = 'left';
}

$margin_map = [
    'left'   => '0 auto 0 0',
    'center' => '0 auto',
    'right'  => '0 0 0 auto',
];

$mw_style_vars = [
    '--mw-pc:' . $max_width_pc . '%',
    '--mw-tablet:' . $max_width_tablet . '%',
    '--mw-mobile:' . $max_width_mobile . '%',
    '--align-margin-pc:' . $margin_map[$frame_align_pc],
    '--align-margin-tablet:' . $margin_map[$frame_align_tablet],
    '--align-margin-mobile:' . $margin_map[$frame_align_mobile],
];
$mw_style_attr = ' style="' . esc_attr(implode(';', $mw_style_vars) . ';') . '"';

$raw_images = (!empty($attributes['images']) && is_array($attributes['images'])) ? $attributes['images'] : [];

// Prime all attachment posts + meta in 1 batch to prevent N+1 queries.
$candidate_ids = [];
foreach ($raw_images as $entry) {
    if (is_array($entry)) {
        $cid = absint($entry['id'] ?? 0);
        if ($cid > 0) {
            $candidate_ids[] = $cid;
        }
    }
}
$candidate_ids = array_values(array_unique($candidate_ids));
if (!empty($candidate_ids)) {
    _prime_post_caches($candidate_ids, false, true);
}

$images = [];
foreach ($raw_images as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $img_id = absint($entry['id'] ?? 0);
    if ($img_id <= 0 || get_post_type($img_id) !== 'attachment' || !wp_attachment_is_image($img_id)) {
        continue;
    }

    $attr_alt = trim((string) ($entry['alt'] ?? ''));
    if ($attr_alt === '') {
        $attr_alt = trim((string) get_post_meta($img_id, '_wp_attachment_image_alt', true));
    }
    if ($attr_alt === '') {
        $attr_alt = trim((string) get_the_title($img_id));
    }

    $full_src = wp_get_attachment_image_url($img_id, 'large');
    if (!$full_src) {
        $full_src = (string) wp_get_attachment_url($img_id);
    }

    $images[] = [
        'id'       => $img_id,
        'alt'      => $attr_alt,
        'caption'  => trim((string) ($entry['caption'] ?? '')),
        'full_url' => (string) $full_src,
    ];
}

$is_editor_preview = defined('REST_REQUEST') && \REST_REQUEST && current_user_can('edit_posts');
if (empty($images)) {
    if ($is_editor_preview) {
        echo '<div class="ed-editor-notice">' . esc_html__('Album ảnh chưa có ảnh nào — hãy chọn ảnh trong thanh bên.', 'laca') . '</div>';
    }
    return;
}

// Resolve display font CSS custom properties from single PHP registry (fallback to layout defaults).
$layout_defaults = function_exists('laca_photo_album_layout_fonts')
    ? (laca_photo_album_layout_fonts()[$layout] ?? ['title' => '', 'note' => '', 'caption' => '', 'word' => ''])
    : ['title' => '', 'note' => '', 'caption' => '', 'word' => ''];

$resolve_slot = static function (string $attr_key, string $default_slug) use ($attributes): array {
    $raw  = isset($attributes[$attr_key]) ? sanitize_key((string) $attributes[$attr_key]) : '';
    $slug = $raw !== '' ? $raw : sanitize_key($default_slug);
    if ($slug === '' || !function_exists('laca_display_font_stack')) {
        return ['slug' => '', 'stack' => '', 'weight' => 0];
    }
    $stack = laca_display_font_stack($slug);
    if ($stack === '') {
        return ['slug' => '', 'stack' => '', 'weight' => 0];
    }
    return [
        'slug'   => $slug,
        'stack'  => $stack,
        'weight' => function_exists('laca_display_font_weight') ? laca_display_font_weight($slug) : 400,
    ];
};

$slot_title   = $resolve_slot('titleFont', $layout_defaults['title']);
$slot_note    = $resolve_slot('noteFont', $layout_defaults['note']);
$slot_caption = $resolve_slot('captionFont', $layout_defaults['caption']);
$slot_word    = $resolve_slot('wordFont', $layout_defaults['word']);

// Register & emit fallback inline @font-face ONLY for fonts actually rendered by this block instance.
$used_slugs = function_exists('laca_display_font_resolve_album_slugs')
    ? laca_display_font_resolve_album_slugs($attributes)
    : [];
$fallback_font_css = (!empty($used_slugs) && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback($used_slugs)
    : '';

$font_vars = [];
if ($slot_title['stack'] !== '') {
    $font_vars[] = '--laca-font-title:' . $slot_title['stack'];
    $font_vars[] = '--laca-font-title-w:' . $slot_title['weight'];
}
if ($slot_note['stack'] !== '') {
    $font_vars[] = '--laca-font-note:' . $slot_note['stack'];
    $font_vars[] = '--laca-font-note-w:' . $slot_note['weight'];
}
if ($slot_caption['stack'] !== '') {
    $font_vars[] = '--laca-font-caption:' . $slot_caption['stack'];
    $font_vars[] = '--laca-font-caption-w:' . $slot_caption['weight'];
}
if ($slot_word['stack'] !== '') {
    $font_vars[] = '--laca-font-word:' . $slot_word['stack'];
    $font_vars[] = '--laca-font-word-w:' . $slot_word['weight'];
}
$section_style_attr = !empty($font_vars)
    ? ' style="' . esc_attr(implode(';', $font_vars) . ';') . '"'
    : '';

// Per-layout default visible slot counts when showAll=false and visibleCount=0.
$layout_caps = [
    'trio'       => 3,
    'wave'       => 4,
    'torn'       => 4,
    'slanted'    => 5,
    'bigword'    => 6,
    'poster'     => 6,
    'scrapbook'  => 7,
    'diary'      => 8,
    'dated-grid' => 9,
];
$show_all           = !empty($attributes['showAll']);
$visible_count_attr = isset($attributes['visibleCount']) && is_numeric($attributes['visibleCount'])
    ? max(0, (int) $attributes['visibleCount'])
    : 0;
$total              = count($images);
$default_cap        = $layout_caps[$layout] ?? $total;

if ($show_all) {
    $cap = $total;
} elseif ($visible_count_attr > 0) {
    $cap = min($visible_count_attr, $total);
} else {
    $cap = $default_cap;
}

$visible_imgs  = ($total > $cap) ? array_slice($images, 0, $cap) : $images;
$hidden_imgs   = ($total > $cap) ? array_slice($images, $cap) : [];
$overflow_cnt  = count($hidden_imgs);
$visible_count = count($visible_imgs);
$rem           = $visible_count % 5;

$gallery_id = function_exists('wp_unique_id') ? wp_unique_id('album-') : 'album-1';
$wave_id    = $gallery_id . '-wave-path';

$classes = [
    'block-photo-album',
    'block-photo-album--' . $layout,
    'block-photo-album--head-' . $head_align,
];
if ($tone === 'mono') {
    $classes[] = 'block-photo-album--mono';
}
if ($slot_title['stack'] !== '') {
    $classes[] = 'has-custom-title-font';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';

$render_img_html = static function (array $item, string $size, string $sizes_attr, int $more_count = 0) use ($use_lightbox, $gallery_id, $meta): string {
    $img_html = '';
    if (function_exists('getResponsiveImage')) {
        $img_html = (string) getResponsiveImage($item['id'], $size, [
            'alt'      => $item['alt'],
            'loading'  => 'lazy',
            'decoding' => 'async',
            'sizes'    => $sizes_attr,
        ]);
    } else {
        $img_html = (string) wp_get_attachment_image($item['id'], $size, false, [
            'alt'      => $item['alt'],
            'loading'  => 'lazy',
            'decoding' => 'async',
            'sizes'    => $sizes_attr,
        ]);
    }

    $more_overlay = '';
    if ($more_count > 0) {
        $more_overlay = '<span class="block-photo-album__more ed-meta" aria-hidden="true">' . esc_html('+' . $more_count) . '</span>';
    }

    if (!$use_lightbox) {
        return '<div class="block-photo-album__media">' . $img_html . $more_overlay . '</div>';
    }

    if ($more_count > 0) {
        /* translators: %d: count of additional hidden photos in the album */
        $btn_label = sprintf(_n('Xem thêm %d ảnh', 'Xem thêm %d ảnh', $more_count, 'laca'), $more_count);
    } else {
        /* translators: %s: image alt text */
        $btn_label = sprintf(__('Xem ảnh lớn: %s', 'laca'), $item['alt'] !== '' ? $item['alt'] : __('Ảnh trong album', 'laca'));
    }

    return sprintf(
        '<button type="button" class="block-photo-album__open%7$s" data-laca-gallery="%1$s" data-full="%2$s" data-caption="%3$s" data-meta="%4$s" aria-label="%5$s">%6$s%8$s</button>',
        esc_attr($gallery_id),
        esc_url($item['full_url']),
        esc_attr($item['caption']),
        esc_attr($meta),
        esc_attr($btn_label),
        $img_html,
        $more_count > 0 ? ' has-more-overlay' : '',
        $more_overlay
    );
};

// Layouts with their own integrated header/title placement (slanted & wave now use the shared header).
$integrated_title_layouts = ['filmstrip', 'poster', 'diary', 'trio', 'bigword'];
// Layouts whose note renders inside the shared top header (dated-grid & slanted).
$header_note_layouts = ['dated-grid', 'slanted'];

// Split multi-line poster/bigword title on `|` or newline (max 3 lines for poster)
$split_display_lines = static function (string $raw, int $max_lines = 3): array {
    $norm = str_replace(["\r\n", "\r"], "\n", trim($raw));
    if ($norm === '') {
        return [];
    }
    $parts = preg_split('/\s*\|\s*|\n+/', $norm);
    $parts = array_values(array_filter(array_map('trim', is_array($parts) ? $parts : [])));
    if (count($parts) === 1 && $max_lines > 1) {
        $words = preg_split('/\s+/', $parts[0]);
        if (is_array($words) && count($words) >= 2 && count($words) <= 3) {
            $parts = $words;
        }
    }
    return array_slice($parts, 0, $max_lines);
};

// Deterministic presets per index (zero randomness across renders)
$scrapbook_presets = [
    ['size' => 'l', 'tilt' => -5.5, 'tape' => 'top-left'],
    ['size' => 'm', 'tilt' => 6.2,  'tape' => 'top-right'],
    ['size' => 's', 'tilt' => -7.4, 'tape' => 'both'],
    ['size' => 'l', 'tilt' => 4.8,  'tape' => 'top-center'],
    ['size' => 's', 'tilt' => -3.6, 'tape' => 'top-right'],
    ['size' => 'm', 'tilt' => 7.2,  'tape' => 'top-left'],
    ['size' => 'm', 'tilt' => -6.0, 'tape' => 'both'],
];
$torn_tilts = [-4.2, 3.6, 4.5, -3.4];
?>
<?php echo $fallback_font_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted @font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>"<?php echo $section_style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-photo-album data-layout="<?php echo esc_attr($layout); ?>">
    <div class="block-photo-album__maxwidth"<?php echo $mw_style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <div class="block-photo-album__inner">
        <?php
        $show_head_note = in_array($layout, $header_note_layouts, true) && $note !== '';
        if (!in_array($layout, $integrated_title_layouts, true) && ($title !== '' || $meta !== '' || $show_head_note)) :
        ?>
            <header class="block-photo-album__head">
                <?php if ($meta !== '') : ?>
                    <p class="ed-meta block-photo-album__meta"><?php echo esc_html($meta); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h3 block-photo-album__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($show_head_note) : ?>
                    <p class="block-photo-album__head-note"><?php echo esc_html($note); ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <?php if ($layout === 'mosaic') : ?>
            <div class="block-photo-album__grid">
                <?php foreach ($visible_imgs as $idx => $item) :
                    $pos        = $idx % 5;
                    $in_tail    = $idx >= ($visible_count - $rem) && $rem > 0;
                    $item_class = 'block-photo-album__item';
                    $size       = 'tablet';
                    $sizes_attr = '(max-width: 768px) 100vw, 50vw';

                    if ($visible_count === 1 || ($in_tail && $rem === 1) || ($in_tail && $rem === 4 && $idx === $visible_count - 1)) {
                        $item_class .= ' is-span-full';
                        $size        = 'large';
                        $sizes_attr  = '(max-width: 768px) 100vw, 1240px';
                    } elseif ($in_tail && $rem === 2) {
                        $item_class .= ' is-span-half';
                        $size        = 'desktop';
                    } elseif ($pos === 0) {
                        $item_class .= ' is-hero';
                        $size        = 'desktop';
                    } elseif ($pos === 1 || $pos === 2) {
                        $item_class .= ' is-small';
                        $size        = 'tablet';
                    } else {
                        $item_class .= ' is-wide';
                        $size        = 'desktop';
                    }
                ?>
                    <figure class="<?php echo esc_attr($item_class); ?>">
                        <?php echo $render_img_html($item, $size, $sizes_attr); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php if ($show_captions && $item['caption'] !== '') : ?>
                            <figcaption class="ed-caption block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($note !== '') : ?>
                <p class="ed-caption block-photo-album__note"><?php echo esc_html($note); ?></p>
            <?php endif; ?>

        <?php elseif ($layout === 'masonry') : ?>
            <div class="block-photo-album__columns">
                <?php foreach ($visible_imgs as $item) : ?>
                    <figure class="block-photo-album__item">
                        <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 100vw, (max-width: 992px) 50vw, 33vw'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php if ($show_captions && $item['caption'] !== '') : ?>
                            <figcaption class="ed-caption block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($note !== '') : ?>
                <p class="ed-caption block-photo-album__note"><?php echo esc_html($note); ?></p>
            <?php endif; ?>

        <?php elseif ($layout === 'scrapbook') :
            $scrap_cycles = array_chunk($visible_imgs, 7);
            $global_idx   = 0;
        ?>
            <div class="block-photo-album__scrap-groups">
                <?php foreach ($scrap_cycles as $c_idx => $cycle_imgs) :
                    $cycle_count = count($cycle_imgs);
                    $note_after  = ($c_idx === 0) ? (($cycle_count >= 2) ? 1 : 0) : -1;
                ?>
                    <div class="block-photo-album__scrap-grid">
                        <?php foreach ($cycle_imgs as $idx => $item) :
                            $preset  = $scrapbook_presets[$idx % count($scrapbook_presets)];
                            $is_last = ($global_idx === $visible_count - 1);
                            $m_cnt   = $is_last ? $overflow_cnt : 0;
                            $global_idx++;
                        ?>
                            <figure
                                class="block-photo-album__polaroid block-photo-album__polaroid--<?php echo esc_attr($preset['size']); ?> block-photo-album__polaroid--tape-<?php echo esc_attr($preset['tape']); ?> block-photo-album__polaroid--slot-<?php echo esc_attr((string) ($idx + 1)); ?>"
                                style="--pa-tilt: <?php echo esc_attr((string) $preset['tilt']); ?>deg;"
                            >
                                <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 92vw, 48vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php if ($item['caption'] !== '') : ?>
                                    <figcaption class="block-photo-album__hand-caption"><?php echo esc_html($item['caption']); ?></figcaption>
                                <?php endif; ?>
                            </figure>
                            <?php if ($note !== '' && $idx === $note_after) : ?>
                                <aside class="block-photo-album__scrap-note" aria-label="<?php esc_attr_e('Ghi chú album', 'laca'); ?>">
                                    <p><?php echo esc_html($note); ?></p>
                                </aside>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'torn') :
            $torn_rows = array_chunk($visible_imgs, 2);
            $t_global  = 0;
        ?>
            <div class="block-photo-album__torn-group">
                <?php foreach ($torn_rows as $r_idx => $row_imgs) :
                    $row_mod = ($r_idx % 2 === 0) ? 'top' : 'bottom';
                ?>
                    <div class="block-photo-album__torn-row block-photo-album__torn-row--<?php echo esc_attr($row_mod); ?>">
                        <?php foreach ($row_imgs as $item) :
                            $tilt    = $torn_tilts[$t_global % count($torn_tilts)];
                            $v_idx   = ($t_global % 3) + 1;
                            $is_last = ($t_global === $visible_count - 1);
                            $m_cnt   = $is_last ? $overflow_cnt : 0;
                            $t_global++;
                        ?>
                            <figure class="block-photo-album__torn-card block-photo-album__torn-card--v<?php echo esc_attr((string) $v_idx); ?>" style="--pa-tilt: <?php echo esc_attr((string) $tilt); ?>deg;">
                                <div class="block-photo-album__torn-clip">
                                    <?php echo $render_img_html($item, 'desktop', '(max-width: 768px) 96vw, 48vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </div>
                                <?php if ($show_captions && $item['caption'] !== '') : ?>
                                    <figcaption class="block-photo-album__hand-caption"><?php echo esc_html($item['caption']); ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($r_idx === 0 && $note !== '') : ?>
                        <div class="block-photo-album__torn-strip">
                            <p class="block-photo-album__torn-note"><?php echo esc_html($note); ?></p>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'filmstrip') : ?>
            <div class="block-photo-album__filmstrip-body">
                <?php if ($meta !== '') : ?>
                    <p class="block-photo-album__vertical-meta"><?php echo esc_html($meta); ?></p>
                <?php endif; ?>
                <div class="block-photo-album__filmstrip-grid">
                    <?php foreach ($visible_imgs as $idx => $item) : ?>
                        <figure class="block-photo-album__item<?php echo ($idx % 2 === 1) ? ' is-offset' : ''; ?>">
                            <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 96vw, 42vw'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php if ($show_captions && $item['caption'] !== '') : ?>
                                <figcaption class="ed-caption block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($title !== '' || $note !== '') : ?>
                <footer class="block-photo-album__filmstrip-foot">
                    <?php if ($title !== '') : ?>
                        <h2 class="block-photo-album__filmstrip-title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>
                    <?php if ($title !== '' && $note !== '') : ?>
                        <span class="block-photo-album__filmstrip-rule" aria-hidden="true"></span>
                    <?php endif; ?>
                    <?php if ($note !== '') : ?>
                        <p class="block-photo-album__filmstrip-note"><?php echo esc_html($note); ?></p>
                    <?php endif; ?>
                </footer>
            <?php endif; ?>

        <?php elseif ($layout === 'strip') : ?>
            <div class="block-photo-album__strip-wrap" data-pa-strip-wrap>
                <div class="block-photo-album__strip-controls" aria-label="<?php esc_attr_e('Điều hướng dải ảnh', 'laca'); ?>">
                    <button type="button" class="block-photo-album__strip-btn" data-pa-prev aria-label="<?php esc_attr_e('Cuộn sang trái', 'laca'); ?>" disabled>&#8249;</button>
                    <button type="button" class="block-photo-album__strip-btn" data-pa-next aria-label="<?php esc_attr_e('Cuộn sang phải', 'laca'); ?>">&#8250;</button>
                </div>
                <div class="block-photo-album__strip-track" data-pa-strip-track>
                    <?php foreach ($visible_imgs as $item) : ?>
                        <figure class="block-photo-album__strip-item">
                            <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 80vw, 480px'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php if ($show_captions && $item['caption'] !== '') : ?>
                                <figcaption class="ed-caption block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($note !== '') : ?>
                <p class="ed-caption block-photo-album__note"><?php echo esc_html($note); ?></p>
            <?php endif; ?>

        <?php elseif ($layout === 'dated-grid') :
            // Group consecutive images sharing the same caption; empty captions join the previous group.
            $dated_groups = [];
            foreach ($visible_imgs as $idx => $item) {
                $cap_label = trim($item['caption']);
                $item_rec  = [
                    'item'    => $item,
                    'is_last' => ($idx === $visible_count - 1),
                ];
                if (empty($dated_groups)) {
                    $dated_groups[] = [
                        'label' => $cap_label,
                        'items' => [$item_rec],
                    ];
                } elseif ($cap_label === '' || $cap_label === $dated_groups[count($dated_groups) - 1]['label']) {
                    $dated_groups[count($dated_groups) - 1]['items'][] = $item_rec;
                } else {
                    $dated_groups[] = [
                        'label' => $cap_label,
                        'items' => [$item_rec],
                    ];
                }
            }
            $has_any_place = false;
            foreach ($dated_groups as $dg) {
                if ($dg['label'] !== '') {
                    $has_any_place = true;
                    break;
                }
            }
        ?>
            <div class="block-photo-album__dated-groups">
                <?php foreach ($dated_groups as $group) : ?>
                    <div class="block-photo-album__dated-group<?php echo !$has_any_place ? ' block-photo-album__dated-group--no-label' : ''; ?>">
                        <?php if ($has_any_place) : ?>
                            <div class="block-photo-album__dated-label-col">
                                <?php if ($group['label'] !== '') : ?>
                                    <h3 class="block-photo-album__dated-place"><?php echo esc_html($group['label']); ?></h3>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="block-photo-album__dated-photos">
                            <?php foreach ($group['items'] as $entry) :
                                $m_cnt = $entry['is_last'] ? $overflow_cnt : 0;
                            ?>
                                <figure class="block-photo-album__dated-item">
                                    <?php echo $render_img_html($entry['item'], 'tablet', '(max-width: 768px) 48vw, 25vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </figure>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'poster') :
            $poster_lines = $split_display_lines($title, 3);
            $last_line_i  = count($poster_lines) - 1;
            $lane_left    = [];
            $lane_right   = [];
            foreach ($visible_imgs as $idx => $item) {
                $rec = [
                    'item'    => $item,
                    'is_last' => ($idx === $visible_count - 1),
                ];
                if ($idx % 2 === 0) {
                    $lane_left[] = $rec;
                } else {
                    $lane_right[] = $rec;
                }
            }
        ?>
            <div class="block-photo-album__poster-layout">
                <div class="block-photo-album__poster-col">
                    <div class="block-photo-album__poster-sticky">
                        <?php if ($meta !== '') : ?>
                            <p class="ed-meta block-photo-album__meta"><?php echo esc_html($meta); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($poster_lines)) : ?>
                            <h2 class="block-photo-album__poster-words">
                                <?php foreach ($poster_lines as $li => $line) : ?>
                                    <span class="block-photo-album__poster-word<?php echo ($li === $last_line_i) ? ' is-accent' : ''; ?>"><?php echo esc_html($line); ?></span>
                                <?php endforeach; ?>
                            </h2>
                        <?php endif; ?>
                        <?php if ($note !== '') : ?>
                            <p class="block-photo-album__poster-note"><?php echo esc_html($note); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="block-photo-album__poster-grid">
                    <div class="block-photo-album__poster-lane block-photo-album__poster-lane--1">
                        <?php foreach ($lane_left as $rec) :
                            $m_cnt = $rec['is_last'] ? $overflow_cnt : 0;
                        ?>
                            <figure class="block-photo-album__poster-item">
                                <?php echo $render_img_html($rec['item'], 'tablet', '(max-width: 768px) 48vw, 28vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($lane_right)) : ?>
                        <div class="block-photo-album__poster-lane block-photo-album__poster-lane--2">
                            <?php foreach ($lane_right as $rec) :
                                $m_cnt = $rec['is_last'] ? $overflow_cnt : 0;
                            ?>
                                <figure class="block-photo-album__poster-item">
                                    <?php echo $render_img_html($rec['item'], 'tablet', '(max-width: 768px) 48vw, 28vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </figure>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($layout === 'diary') :
            $diary_core  = array_slice($visible_imgs, 0, 8);
            $diary_extra = array_slice($visible_imgs, 8);
            $has_extra   = !empty($diary_extra);
        ?>
            <div class="block-photo-album__diary-grid block-photo-album__diary-grid--n<?php echo esc_attr((string) count($diary_core)); ?>">
                <div class="block-photo-album__diary-card">
                    <?php if ($meta !== '') : ?>
                        <p class="ed-meta block-photo-album__meta"><?php echo esc_html($meta); ?></p>
                    <?php endif; ?>
                    <?php if ($title !== '') : ?>
                        <h2 class="block-photo-album__diary-title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>
                    <?php if ($note !== '') : ?>
                        <p class="block-photo-album__diary-note"><?php echo esc_html($note); ?></p>
                    <?php endif; ?>
                </div>
                <?php foreach ($diary_core as $idx => $item) :
                    $is_last = (!$has_extra && $idx === count($diary_core) - 1);
                    $m_cnt   = $is_last ? $overflow_cnt : 0;
                ?>
                    <figure class="block-photo-album__diary-photo block-photo-album__diary-photo--slot-<?php echo esc_attr((string) ($idx + 1)); ?>">
                        <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 48vw, 33vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($has_extra) : ?>
                <div class="block-photo-album__diary-extra">
                    <?php foreach ($diary_extra as $e_idx => $item) :
                        $is_last = ($e_idx === count($diary_extra) - 1);
                        $m_cnt   = $is_last ? $overflow_cnt : 0;
                    ?>
                        <figure class="block-photo-album__diary-photo">
                            <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 48vw, 33vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($layout === 'slanted') :
            $slanted_rows = array_chunk($visible_imgs, 5);
            $sl_global    = 0;
        ?>
            <div class="block-photo-album__slanted-rows">
                <?php foreach ($slanted_rows as $s_row) : ?>
                    <div class="block-photo-album__slanted-strip">
                        <?php foreach ($s_row as $item) :
                            $is_global_first = ($sl_global === 0);
                            $is_global_last  = ($sl_global === $visible_count - 1);
                            $m_cnt           = $is_global_last ? $overflow_cnt : 0;
                            $panel_cls       = 'block-photo-album__slanted-panel';
                            if ($is_global_first) {
                                $panel_cls .= ' is-global-first';
                            }
                            if ($is_global_last) {
                                $panel_cls .= ' is-global-last';
                            }
                            $sl_global++;
                        ?>
                            <figure class="<?php echo esc_attr($panel_cls); ?>">
                                <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 78vw, 24vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'trio') :
            $trio_chunks = array_chunk($visible_imgs, 3);
            $chunk_total = count($trio_chunks);
        ?>
            <div class="block-photo-album__trio-clusters">
                <?php foreach ($trio_chunks as $c_idx => $chunk) :
                    $trio_main      = $chunk[0] ?? null;
                    $trio_sub       = array_slice($chunk, 1);
                    $is_last_chunk  = ($c_idx === $chunk_total - 1);
                    $is_reverse     = ($c_idx % 2 === 1);
                    $show_trio_head = ($c_idx === 0) && ($title !== '' || $meta !== '' || $note !== '');
                ?>
                    <div class="block-photo-album__trio-grid<?php echo $is_reverse ? ' block-photo-album__trio-grid--reverse' : ''; ?>">
                        <?php if (is_array($trio_main)) :
                            $main_more = ($is_last_chunk && empty($trio_sub)) ? $overflow_cnt : 0;
                        ?>
                            <figure class="block-photo-album__trio-item block-photo-album__trio-item--main">
                                <?php echo $render_img_html($trio_main, 'desktop', '(max-width: 768px) 96vw, 56vw', $main_more); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php if ($show_captions && $trio_main['caption'] !== '') : ?>
                                    <figcaption class="ed-meta block-photo-album__caption"><?php echo esc_html($trio_main['caption']); ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endif; ?>

                        <?php if (!empty($trio_sub) || $show_trio_head) : ?>
                            <div class="block-photo-album__trio-side">
                                <?php if (!empty($trio_sub)) : ?>
                                    <div class="block-photo-album__trio-stack">
                                        <?php foreach ($trio_sub as $s_idx => $item) :
                                            $is_last = ($is_last_chunk && $s_idx === count($trio_sub) - 1);
                                            $m_cnt   = $is_last ? $overflow_cnt : 0;
                                        ?>
                                            <figure class="block-photo-album__trio-item block-photo-album__trio-item--sub">
                                                <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 48vw, 40vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                                <?php if ($show_captions && $item['caption'] !== '') : ?>
                                                    <figcaption class="ed-meta block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                                                <?php endif; ?>
                                            </figure>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($show_trio_head) : ?>
                                    <header class="block-photo-album__trio-head">
                                        <?php if ($meta !== '') : ?>
                                            <p class="ed-meta block-photo-album__meta"><?php echo esc_html($meta); ?></p>
                                        <?php endif; ?>
                                        <?php if ($title !== '') : ?>
                                            <h2 class="ed-h3 block-photo-album__trio-title"><?php echo esc_html($title); ?></h2>
                                        <?php endif; ?>
                                        <?php if ($note !== '') : ?>
                                            <p class="block-photo-album__trio-note"><?php echo esc_html($note); ?></p>
                                        <?php endif; ?>
                                    </header>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'wave') :
            $wave_rows   = array_chunk($visible_imgs, 2);
            $wave_global = 0;
        ?>
            <div class="block-photo-album__wave-wrap">
                <?php foreach ($wave_rows as $r_idx => $w_row) : ?>
                    <div class="block-photo-album__wave-row">
                        <?php foreach ($w_row as $item) :
                            $is_last = ($wave_global === $visible_count - 1);
                            $m_cnt   = $is_last ? $overflow_cnt : 0;
                            $wave_global++;
                        ?>
                            <figure class="block-photo-album__wave-item">
                                <?php echo $render_img_html($item, 'desktop', '(max-width: 768px) 48vw, 48vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php if ($show_captions && $item['caption'] !== '') : ?>
                                    <figcaption class="ed-meta block-photo-album__caption"><?php echo esc_html($item['caption']); ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($r_idx === 0 && $note !== '') : ?>
                        <div class="block-photo-album__wave-line">
                            <svg
                                class="block-photo-album__wave-svg"
                                xmlns="http://www.w3.org/2000/svg"
                                xmlns:xlink="http://www.w3.org/1999/xlink"
                                viewBox="0 0 760 44"
                                width="760"
                                height="44"
                                preserveAspectRatio="xMidYMid meet"
                                role="img"
                                aria-label="<?php echo esc_attr($note); ?>"
                            >
                                <defs>
                                    <path id="<?php echo esc_attr($wave_id); ?>" d="M 20 29 Q 200 17 380 26 T 740 23" />
                                </defs>
                                <text class="block-photo-album__wave-text" fill="currentColor">
                                    <textPath href="#<?php echo esc_attr($wave_id); ?>" xlink:href="#<?php echo esc_attr($wave_id); ?>" startOffset="50%" text-anchor="middle"><?php echo esc_html($note); ?></textPath>
                                </text>
                            </svg>
                            <p class="block-photo-album__wave-mobile-note ed-meta"><?php echo esc_html($note); ?></p>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

        <?php elseif ($layout === 'bigword') :
            $bw_norm  = str_replace(["\r\n", "\r"], "\n", trim($title));
            $bw_parts = $bw_norm !== '' ? preg_split('/\s*\|\s*|\n+/', $bw_norm) : [];
            $bw_lines = array_slice(array_values(array_filter(array_map('trim', is_array($bw_parts) ? $bw_parts : []))), 0, 2);

            // Auto-split long single-line titles (> 10 chars with spaces) into 2 balanced vertical lines.
            if (count($bw_lines) === 1) {
                $single_line = $bw_lines[0];
                $char_len    = function_exists('mb_strlen') ? mb_strlen($single_line, 'UTF-8') : strlen($single_line);
                if ($char_len > 10 && preg_match('/\s+/', $single_line)) {
                    $words = preg_split('/\s+/', $single_line);
                    if (is_array($words) && count($words) >= 2) {
                        $best_split = 1;
                        $best_diff  = PHP_INT_MAX;
                        $word_cnt   = count($words);
                        for ($i = 1; $i < $word_cnt; $i++) {
                            $l1   = implode(' ', array_slice($words, 0, $i));
                            $l2   = implode(' ', array_slice($words, $i));
                            $len1 = function_exists('mb_strlen') ? mb_strlen($l1, 'UTF-8') : strlen($l1);
                            $len2 = function_exists('mb_strlen') ? mb_strlen($l2, 'UTF-8') : strlen($l2);
                            $diff = abs($len1 - $len2);
                            if ($diff < $best_diff) {
                                $best_diff  = $diff;
                                $best_split = $i;
                            }
                        }
                        $bw_lines = [
                            implode(' ', array_slice($words, 0, $best_split)),
                            implode(' ', array_slice($words, $best_split)),
                        ];
                    }
                }
            }

            $bw_top       = array_slice($visible_imgs, 0, 6);
            $bw_extra     = array_slice($visible_imgs, 6);
            $bw_has_extra = !empty($bw_extra);

            $bw_multiline = count($bw_lines) > 1;
            $bw_max_chars = 1;
            foreach ($bw_lines as $bl) {
                $bl_len       = function_exists('mb_strlen') ? mb_strlen($bl, 'UTF-8') : strlen($bl);
                $bw_max_chars = max($bw_max_chars, $bl_len);
            }
            $bw_line_count = max(1, count($bw_lines));
            $bw_rows       = max(1, (int) ceil(count($bw_top) / 3));
            $bw_style      = sprintf('--bw-chars:%d;--bw-lines:%d;--bw-rows:%d;', $bw_max_chars, $bw_line_count, $bw_rows);
        ?>
            <div class="block-photo-album__bigword-layout" style="<?php echo esc_attr($bw_style); ?>" data-pa-bigword>
                <?php if (!empty($bw_lines)) : ?>
                    <div class="block-photo-album__bigword-col">
                        <h2 class="block-photo-album__bigword-title<?php echo $bw_multiline ? ' is-multiline' : ''; ?>">
                            <?php foreach ($bw_lines as $line) : ?>
                                <span class="block-photo-album__bigword-line"><?php echo esc_html($line); ?></span>
                            <?php endforeach; ?>
                        </h2>
                    </div>
                <?php endif; ?>
                <div class="block-photo-album__bigword-grid">
                    <?php foreach ($bw_top as $idx => $item) :
                        $is_last = (!$bw_has_extra && $idx === count($bw_top) - 1);
                        $m_cnt   = $is_last ? $overflow_cnt : 0;
                    ?>
                        <figure class="block-photo-album__bigword-item">
                            <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 48vw, 28vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
                <?php if ($bw_has_extra) : ?>
                    <div class="block-photo-album__bigword-extra">
                        <?php foreach ($bw_extra as $e_idx => $item) :
                            $is_last = ($e_idx === count($bw_extra) - 1);
                            $m_cnt   = $is_last ? $overflow_cnt : 0;
                        ?>
                            <figure class="block-photo-album__bigword-item">
                                <?php echo $render_img_html($item, 'tablet', '(max-width: 768px) 48vw, 28vw', $m_cnt); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($meta !== '' || $note !== '') : ?>
                    <footer class="block-photo-album__bigword-foot">
                        <?php if ($meta !== '') : ?>
                            <p class="ed-meta block-photo-album__meta"><?php echo esc_html($meta); ?></p>
                        <?php endif; ?>
                        <?php if ($note !== '') : ?>
                            <p class="block-photo-album__bigword-note"><?php echo esc_html($note); ?></p>
                        <?php endif; ?>
                    </footer>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($use_lightbox && !empty($hidden_imgs)) : ?>
            <div class="block-photo-album__hidden-gallery" hidden>
                <?php foreach ($hidden_imgs as $hitem) : ?>
                    <button
                        type="button"
                        data-laca-gallery="<?php echo esc_attr($gallery_id); ?>"
                        data-full="<?php echo esc_url($hitem['full_url']); ?>"
                        data-caption="<?php echo esc_attr($hitem['caption']); ?>"
                        data-meta="<?php echo esc_attr($meta); ?>"
                    >
                        <img src="<?php echo esc_url($hitem['full_url']); ?>" alt="<?php echo esc_attr($hitem['alt']); ?>" loading="lazy" decoding="async" />
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>
