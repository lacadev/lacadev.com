<?php
/**
 * Decorative Display Fonts Registry & Conditional Per-Page Loader (HUB-TRAVEL-41 Part F).
 *
 * Self-hosted Vietnamese display fonts from fonts.phucnt.org (SIL OFL 1.1) in `resources/fonts/display/<slug>/`.
 * NEVER bundled into global theme CSS: preloaded and declared via `@font-face` ONLY on pages
 * whose blocks actually reference a font slug (or a photo-album layout default with non-empty text).
 *
 * @package LacaDev
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_display_font_groups')) {
    /**
     * Localized display font group labels (single source of truth).
     *
     * @return array<string, string>
     */
    function laca_display_font_groups(): array
    {
        return [
            'hand'   => __('Viết tay', 'laca'),
            'caps'   => __('Chữ hoa trang trí', 'laca'),
            'poster' => __('Poster đậm', 'laca'),
            'narrow' => __('Chữ hẹp cao', 'laca'),
            'round'  => __('Chữ tròn', 'laca'),
        ];
    }
}

if (!function_exists('laca_display_fonts')) {
    /**
     * Single PHP registry of 22 verified Vietnamese display fonts (OFL 1.1).
     * Font names are proper nouns and must not be wrapped in gettext.
     *
     * @return array<string, array{family: string, weight: int, file: string, group: string, fallback: string, thin?: bool}>
     */
    function laca_display_fonts(): array
    {
        return [
            // Viết tay (hand)
            'uyen-uong'     => [
                'family'   => 'Uyen Uong',
                'weight'   => 400,
                'file'     => 'uyen-uong/UyenUong-400i.woff2',
                'group'    => 'hand',
                'fallback' => 'cursive',
            ],
            'vet-tay'       => [
                'family'   => 'Vet Tay',
                'weight'   => 600,
                'file'     => 'vet-tay/VetTay-600i.woff2',
                'group'    => 'hand',
                'fallback' => 'cursive',
            ],
            'nha-sach'      => [
                'family'   => 'Nha Sach',
                'weight'   => 700,
                'file'     => 'nha-sach/NhaSach-700i.woff2',
                'group'    => 'hand',
                'fallback' => 'cursive',
            ],
            'mat-troi'      => [
                'family'   => 'Mat Troi',
                'weight'   => 300,
                'file'     => 'mat-troi/MatTroi-300.woff2',
                'group'    => 'hand',
                'fallback' => 'sans-serif',
                'thin'     => true,
            ],
            'sau-dong'      => [
                'family'   => 'PhucNT Sau Dong',
                'weight'   => 500,
                'file'     => 'sau-dong/PhucNTSauDong-500.woff2',
                'group'    => 'hand',
                'fallback' => 'cursive',
            ],

            // Chữ hoa trang trí (caps)
            'dang-doi'      => [
                'family'   => 'Dang Doi',
                'weight'   => 400,
                'file'     => 'dang-doi/DangDoi-400.woff2',
                'group'    => 'caps',
                'fallback' => 'serif',
            ],
            'nguoi-cat'     => [
                'family'   => 'Nguoi Cat',
                'weight'   => 400,
                'file'     => 'nguoi-cat/NguoiCat-400.woff2',
                'group'    => 'caps',
                'fallback' => 'serif',
            ],
            'gio-qua'       => [
                'family'   => 'Gio Qua',
                'weight'   => 400,
                'file'     => 'gio-qua/GioQua-400.woff2',
                'group'    => 'caps',
                'fallback' => 'serif',
            ],
            'trung-khanh'   => [
                'family'   => 'PhucNT Trung Khanh',
                'weight'   => 700,
                'file'     => 'trung-khanh/PhucNTTrungKhanh-700.woff2',
                'group'    => 'caps',
                'fallback' => 'serif',
            ],
            'con-nhau'      => [
                'family'   => 'Con Nhau',
                'weight'   => 300,
                'file'     => 'con-nhau/ConNhau-300.woff2',
                'group'    => 'caps',
                'fallback' => 'sans-serif',
                'thin'     => true,
            ],
            'tre-con'       => [
                'family'   => 'PhucNT Tre Con',
                'weight'   => 500,
                'file'     => 'tre-con/PhucNTTreCon-500.woff2',
                'group'    => 'caps',
                'fallback' => 'sans-serif',
            ],
            'vet-suong'     => [
                'family'   => 'Vet Suong',
                'weight'   => 400,
                'file'     => 'vet-suong/VetSuong-400.woff2',
                'group'    => 'caps',
                'fallback' => 'serif',
            ],

            // Poster đậm (poster)
            'lich-su'       => [
                'family'   => 'PhucNT Lich Su',
                'weight'   => 900,
                'file'     => 'lich-su/PhucNTLichSu-900i.woff2',
                'group'    => 'poster',
                'fallback' => 'serif',
            ],
            'que-huong'     => [
                'family'   => 'PhucNT Que Huong',
                'weight'   => 900,
                'file'     => 'que-huong/PhucNTQueHuong-900.woff2',
                'group'    => 'poster',
                'fallback' => 'sans-serif',
            ],
            'tam-suoi'      => [
                'family'   => 'PhucNT Tam Suoi',
                'weight'   => 900,
                'file'     => 'tam-suoi/PhucNTTamSuoi-900i.woff2',
                'group'    => 'poster',
                'fallback' => 'sans-serif',
            ],
            'mo-phai'       => [
                'family'   => 'Mo Phai',
                'weight'   => 900,
                'file'     => 'mo-phai/MoPhai-900.woff2',
                'group'    => 'poster',
                'fallback' => 'sans-serif',
            ],
            'bo-hanh'       => [
                'family'   => 'PhucNT Bo Hanh',
                'weight'   => 900,
                'file'     => 'bo-hanh/PhucNTBoHanh-900i.woff2',
                'group'    => 'poster',
                'fallback' => 'cursive',
            ],

            // Chữ hẹp cao (narrow)
            'cay-rung'      => [
                'family'   => 'PhucNT Cay Rung',
                'weight'   => 700,
                'file'     => 'cay-rung/PhucNTCayRung-700.woff2',
                'group'    => 'narrow',
                'fallback' => 'sans-serif',
            ],
            'tri-thuc'      => [
                'family'   => 'PhucNT Tri Thuc',
                'weight'   => 900,
                'file'     => 'tri-thuc/PhucNTTriThuc-900.woff2',
                'group'    => 'narrow',
                'fallback' => 'sans-serif',
            ],
            'cau-hoang-con' => [
                'family'   => 'PhucNT Cau Hoang Con',
                'weight'   => 700,
                'file'     => 'cau-hoang-con/PhucNTCauHoangCon-700.woff2',
                'group'    => 'narrow',
                'fallback' => 'sans-serif',
            ],

            // Chữ tròn (round)
            'chan-sao'      => [
                'family'   => 'PhucNT Chan Sao',
                'weight'   => 800,
                'file'     => 'chan-sao/PhucNTChanSao-800.woff2',
                'group'    => 'round',
                'fallback' => 'sans-serif',
            ],
            'xuan-den'      => [
                'family'   => 'PhucNT Xuan Den',
                'weight'   => 700,
                'file'     => 'xuan-den/PhucNTXuanDen-700.woff2',
                'group'    => 'round',
                'fallback' => 'sans-serif',
            ],
        ];
    }
}

if (!function_exists('laca_photo_album_layout_fonts')) {
    /**
     * Default display font slugs per photo-album-block layout (single source of truth for PHP + JS).
     *
     * @return array<string, array{title: string, note: string, caption: string, word: string}>
     */
    function laca_photo_album_layout_fonts(): array
    {
        return [
            'mosaic'     => ['title' => '', 'note' => '', 'caption' => '', 'word' => ''],
            'masonry'    => ['title' => '', 'note' => '', 'caption' => '', 'word' => ''],
            'scrapbook'  => ['title' => '', 'note' => 'vet-tay', 'caption' => 'nha-sach', 'word' => ''],
            'torn'       => ['title' => '', 'note' => 'vet-tay', 'caption' => 'nha-sach', 'word' => ''],
            'filmstrip'  => ['title' => '', 'note' => '', 'caption' => '', 'word' => 'cay-rung'],
            'strip'      => ['title' => '', 'note' => '', 'caption' => '', 'word' => ''],
            'dated-grid' => ['title' => '', 'note' => '', 'caption' => '', 'word' => 'tri-thuc'],
            'poster'     => ['title' => '', 'note' => '', 'caption' => '', 'word' => 'que-huong'],
            'diary'      => ['title' => 'uyen-uong', 'note' => '', 'caption' => '', 'word' => ''],
            'slanted'    => ['title' => 'dang-doi', 'note' => '', 'caption' => '', 'word' => ''],
            'trio'       => ['title' => 'uyen-uong', 'note' => '', 'caption' => '', 'word' => ''],
            'wave'       => ['title' => '', 'note' => '', 'caption' => '', 'word' => ''],
            'bigword'    => ['title' => '', 'note' => '', 'caption' => '', 'word' => 'lich-su'],
        ];
    }
}

if (!function_exists('laca_display_font_stack')) {
    /**
     * Return whitelisted CSS font-family stack for a slug, or '' when invalid/empty.
     */
    function laca_display_font_stack(string $slug): string
    {
        $key   = sanitize_key($slug);
        $fonts = laca_display_fonts();
        if ($key === '' || !array_key_exists($key, $fonts)) {
            return '';
        }
        $def = $fonts[$key];
        return "'" . $def['family'] . "', " . $def['fallback'];
    }
}

if (!function_exists('laca_display_font_weight')) {
    /**
     * Return declared font weight for a whitelisted slug, or 0 if invalid.
     */
    function laca_display_font_weight(string $slug): int
    {
        $key   = sanitize_key($slug);
        $fonts = laca_display_fonts();
        if ($key === '' || !array_key_exists($key, $fonts)) {
            return 0;
        }
        return (int) $fonts[$key]['weight'];
    }
}

if (!function_exists('laca_display_font_is_thin')) {
    /**
     * Whether the font is an extra-thin stroke face needing a >=18px floor on quotes.
     */
    function laca_display_font_is_thin(string $slug): bool
    {
        $key   = sanitize_key($slug);
        $fonts = laca_display_fonts();
        return $key !== '' && array_key_exists($key, $fonts) && !empty($fonts[$key]['thin']);
    }
}

if (!function_exists('laca_display_font_url')) {
    /**
     * Build public WOFF2 URL for a whitelisted display font slug.
     */
    function laca_display_font_url(string $slug): string
    {
        $key   = sanitize_key($slug);
        $fonts = laca_display_fonts();
        if ($key === '' || !array_key_exists($key, $fonts)) {
            return '';
        }
        $theme_root_uri = function_exists('lacaThemeRootUri')
            ? rtrim((string) lacaThemeRootUri(), '/')
            : rtrim(dirname(get_template_directory_uri()), '/');

        return $theme_root_uri . '/resources/fonts/display/' . $fonts[$key]['file'];
    }
}

if (!function_exists('laca_display_font_face_css')) {
    /**
     * Generate `@font-face` CSS rules strictly for the requested whitelisted slugs.
     *
     * @param array<int, string> $slugs
     */
    function laca_display_font_face_css(array $slugs): string
    {
        $fonts = laca_display_fonts();
        $rules = [];
        $seen  = [];

        foreach ($slugs as $raw) {
            $slug = sanitize_key((string) $raw);
            if ($slug === '' || isset($seen[$slug]) || !array_key_exists($slug, $fonts)) {
                continue;
            }
            $seen[$slug] = true;
            $def         = $fonts[$slug];
            $url         = laca_display_font_url($slug);
            if ($url === '') {
                continue;
            }
            $rules[] = sprintf(
                "@font-face{font-family:'%s';font-weight:%d;font-style:normal;font-display:swap;src:url('%s') format('woff2');}",
                $def['family'],
                (int) $def['weight'],
                esc_url_raw($url)
            );
        }

        return implode('', $rules);
    }
}

if (!function_exists('laca_display_font_state')) {
    /**
     * Internal request-scoped state tracking used & already-printed font slugs.
     *
     * @param string      $action 'use' | 'mark_printed' | 'is_printed' | 'get_used' | 'reset'
     * @param string|null $slug
     * @return mixed
     */
    function laca_display_font_state(string $action, ?string $slug = null)
    {
        static $used    = [];
        static $printed = [];

        if ($action === 'reset') {
            $used    = [];
            $printed = [];
            return null;
        }
        if ($action === 'get_used') {
            return array_keys($used);
        }

        $key = sanitize_key((string) $slug);
        if ($key === '') {
            return false;
        }

        if ($action === 'use') {
            if (array_key_exists($key, laca_display_fonts())) {
                $used[$key] = true;
            }
            return true;
        }
        if ($action === 'mark_printed') {
            $printed[$key] = true;
            return true;
        }
        if ($action === 'is_printed') {
            return isset($printed[$key]);
        }

        return false;
    }
}

if (!function_exists('laca_display_font_use')) {
    /**
     * Record that a whitelisted display font slug is used on the current page.
     */
    function laca_display_font_use(string $slug): void
    {
        laca_display_font_state('use', $slug);
    }
}

if (!function_exists('laca_display_font_inline_fallback')) {
    /**
     * Record slugs used by blocks that were not scanned in `<head>` (e.g., synced patterns,
     * widgets, template parts). Does NOT emit `<style>` into body HTML (which `wp_kses_post`
     * strips); unprinted slugs are emitted once in `wp_footer` via `laca_display_fonts_print_footer()`.
     *
     * @param array<int, string> $slugs
     */
    function laca_display_font_inline_fallback(array $slugs): string
    {
        if (is_admin() || (defined('REST_REQUEST') && \REST_REQUEST)) {
            return '';
        }

        $fonts = laca_display_fonts();
        foreach ($slugs as $raw) {
            $slug = sanitize_key((string) $raw);
            if ($slug === '' || !array_key_exists($slug, $fonts)) {
                continue;
            }
            laca_display_font_use($slug);
        }

        return '';
    }
}

if (!function_exists('laca_display_fonts_print_footer')) {
    /**
     * Late fallback in `wp_footer` (priority 1): emit `<style id="laca-display-fonts-late">`
     * ONLY for display font slugs recorded during body render that were not already printed in `<head>`.
     */
    function laca_display_fonts_print_footer(): void
    {
        if (is_admin()) {
            return;
        }

        $used = laca_display_font_state('get_used');
        if (!is_array($used) || empty($used)) {
            return;
        }

        $missing = [];
        foreach ($used as $slug) {
            $key = sanitize_key((string) $slug);
            if ($key !== '' && !laca_display_font_state('is_printed', $key)) {
                $missing[] = $key;
                laca_display_font_state('mark_printed', $key);
            }
        }

        if (empty($missing)) {
            return;
        }

        $css = laca_display_font_face_css($missing);
        if ($css === '') {
            return;
        }

        echo '<style id="laca-display-fonts-late">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted CSS font-face rules
    }
}
add_action('wp_footer', 'laca_display_fonts_print_footer', 1);

if (!function_exists('laca_display_font_resolve_album_slugs')) {
    /**
     * Resolve the exact display font slugs actually rendered by a photo-album-block instance
     * (skips default fonts for empty text slots so we never preload unused fonts).
     *
     * @param array<string, mixed> $attrs
     * @return array<int, string>
     */
    function laca_display_font_resolve_album_slugs(array $attrs): array
    {
        $layout   = isset($attrs['layout']) ? sanitize_key((string) $attrs['layout']) : 'mosaic';
        $defaults = laca_photo_album_layout_fonts();
        $def      = $defaults[$layout] ?? ['title' => '', 'note' => '', 'caption' => '', 'word' => ''];

        $title        = isset($attrs['title']) ? trim((string) $attrs['title']) : '';
        $note         = isset($attrs['note']) ? trim((string) $attrs['note']) : '';
        $meta         = isset($attrs['meta']) ? trim((string) $attrs['meta']) : '';
        $no_cap_layouts = ['poster', 'diary', 'slanted', 'bigword'];
        $show_cap     = in_array($layout, ['scrapbook', 'dated-grid'], true)
            || (!in_array($layout, $no_cap_layouts, true) && !empty($attrs['showCaptions']));
        $raw_images   = (!empty($attrs['images']) && is_array($attrs['images'])) ? $attrs['images'] : [];
        $has_captions = false;
        if ($show_cap) {
            foreach ($raw_images as $im) {
                if (is_array($im) && trim((string) ($im['caption'] ?? '')) !== '') {
                    $has_captions = true;
                    break;
                }
            }
        }

        $pick = static function (string $explicit, string $fallback): string {
            $clean = sanitize_key($explicit);
            return $clean !== '' ? $clean : sanitize_key($fallback);
        };

        $slugs = [];

        // Title slot (used in regular header, diary card, slanted header, trio, filmstrip)
        if ($title !== '' && !in_array($layout, ['poster', 'bigword'], true)) {
            $s = $pick((string) ($attrs['titleFont'] ?? ''), $def['title']);
            if ($s !== '') {
                $slugs[] = $s;
            }
        }

        // Word slot: poster/bigword use `title`, dated-grid uses location captions, filmstrip uses `meta`
        $word_active = ($layout === 'poster' && $title !== '')
            || ($layout === 'bigword' && $title !== '')
            || ($layout === 'dated-grid' && $has_captions)
            || ($layout === 'filmstrip' && $meta !== '');
        if ($word_active) {
            $s = $pick((string) ($attrs['wordFont'] ?? ''), $def['word']);
            if ($s !== '') {
                $slugs[] = $s;
            }
        }

        // Note slot: decorative font only on scrapbook / torn (other layouts always use theme body font)
        if ($note !== '' && in_array($layout, ['scrapbook', 'torn'], true)) {
            $s = $pick((string) ($attrs['noteFont'] ?? ''), $def['note']);
            if ($s !== '') {
                $slugs[] = $s;
            }
        }

        // Caption slot: only on layouts that render styled captions (not dated-grid or captionless layouts)
        if ($has_captions && !in_array($layout, array_merge(['dated-grid'], $no_cap_layouts), true)) {
            $s = $pick((string) ($attrs['captionFont'] ?? ''), $def['caption']);
            if ($s !== '') {
                $slugs[] = $s;
            }
        }

        return array_values(array_unique(array_filter($slugs)));
    }
}

if (!function_exists('laca_display_fonts_collect_from_blocks')) {
    /**
     * Recursively collect all whitelisted display font slugs referenced by parsed blocks.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, string>
     */
    function laca_display_fonts_collect_from_blocks(array $blocks): array
    {
        $fonts = laca_display_fonts();
        $found = [];

        $attr_keys = ['lacaFont', 'titleFont', 'noteFont', 'captionFont', 'wordFont', 'quoteFont'];

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $name  = (string) ($block['blockName'] ?? '');
            $attrs = (isset($block['attrs']) && is_array($block['attrs'])) ? $block['attrs'] : [];

            if ($name === 'lacadev/photo-album-block') {
                foreach (laca_display_font_resolve_album_slugs($attrs) as $s) {
                    if (array_key_exists($s, $fonts)) {
                        $found[$s] = true;
                    }
                }
            } else {
                foreach ($attr_keys as $k) {
                    if (!empty($attrs[$k]) && is_string($attrs[$k])) {
                        $s = sanitize_key($attrs[$k]);
                        if ($s !== '' && array_key_exists($s, $fonts)) {
                            $found[$s] = true;
                        }
                    }
                }
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                foreach (laca_display_fonts_collect_from_blocks($block['innerBlocks']) as $child_slug) {
                    $found[$child_slug] = true;
                }
            }
        }

        return array_keys($found);
    }
}

if (!function_exists('laca_display_fonts_print_head')) {
    /**
     * Early head scan on singular views: emit `<link rel="preload">` + `<style id="laca-display-fonts">`
     * ONLY for display fonts actually used on the current post/page.
     */
    function laca_display_fonts_print_head(): void
    {
        if (is_admin() || !is_singular()) {
            return;
        }
        $post = get_queried_object();
        if (!$post instanceof \WP_Post || $post->post_content === '') {
            return;
        }

        $blocks = parse_blocks($post->post_content);
        $slugs  = laca_display_fonts_collect_from_blocks($blocks);
        if (empty($slugs)) {
            return;
        }

        foreach ($slugs as $slug) {
            $url = laca_display_font_url($slug);
            if ($url !== '') {
                echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url($url) . '" crossorigin>' . "\n";
            }
            laca_display_font_use($slug);
            laca_display_font_state('mark_printed', $slug);
        }

        $css = laca_display_font_face_css($slugs);
        if ($css !== '') {
            echo '<style id="laca-display-fonts">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted CSS font-face rules
        }
    }
}
add_action('wp_head', 'laca_display_fonts_print_head', 1);

if (!function_exists('laca_display_fonts_editor_assets')) {
    /**
     * Load all 22 `@font-face` declarations inside Gutenberg editor (both shell & iframe canvas).
     * Browsers still download a WOFF2 file ONLY when text on the canvas actually uses that family.
     */
    function laca_display_fonts_editor_assets(): void
    {
        if (!is_admin()) {
            return;
        }

        $css = laca_display_font_face_css(array_keys(laca_display_fonts()));
        if ($css === '') {
            return;
        }

        if (wp_style_is('theme-editor-css-bundle', 'enqueued') || wp_style_is('theme-editor-css-bundle', 'registered')) {
            wp_add_inline_style('theme-editor-css-bundle', $css);
        } else {
            wp_register_style('laca-display-fonts-editor', false, [], null);
            wp_enqueue_style('laca-display-fonts-editor');
            wp_add_inline_style('laca-display-fonts-editor', $css);
        }
    }
}
add_action('enqueue_block_assets', 'laca_display_fonts_editor_assets', 25);

if (!function_exists('laca_display_fonts_editor_data')) {
    /**
     * Expose single PHP font registry + album default font map to Gutenberg editor JS via `window.lacaDisplayFonts`.
     */
    function laca_display_fonts_editor_data(): void
    {
        $fonts  = laca_display_fonts();
        $groups = laca_display_font_groups();
        $list   = [];

        foreach ($fonts as $slug => $def) {
            $grp    = (string) $def['group'];
            $list[] = [
                'slug'       => $slug,
                'label'      => $def['family'],
                'family'     => $def['family'],
                'weight'     => (int) $def['weight'],
                'group'      => $grp,
                'groupLabel' => $groups[$grp] ?? $grp,
                'stack'      => laca_display_font_stack($slug),
                'thin'       => !empty($def['thin']),
            ];
        }

        $inline = 'window.lacaDisplayFonts = ' . wp_json_encode($list) . ';'
            . 'window.lacaAlbumLayoutFonts = ' . wp_json_encode(laca_photo_album_layout_fonts()) . ';';

        if (wp_script_is('theme-editor-js-bundle', 'enqueued') || wp_script_is('theme-editor-js-bundle', 'registered')) {
            wp_add_inline_script('theme-editor-js-bundle', $inline, 'before');
        } else {
            wp_add_inline_script('wp-blocks', $inline, 'after');
        }
    }
}
add_action('enqueue_block_editor_assets', 'laca_display_fonts_editor_data', 20);

if (!function_exists('laca_display_fonts_filter_core_block')) {
    /**
     * Apply `lacaFont` attribute to core/quote, core/pullquote, and core/heading at render time
     * using WP_HTML_Tag_Processor (never alters saved HTML, so existing blocks never break validation).
     *
     * @param string               $block_content
     * @param array<string, mixed> $block
     */
    function laca_display_fonts_filter_core_block(string $block_content, array $block): string
    {
        if ($block_content === '' || empty($block['attrs']['lacaFont']) || !is_string($block['attrs']['lacaFont'])) {
            return $block_content;
        }

        $slug  = sanitize_key($block['attrs']['lacaFont']);
        $stack = laca_display_font_stack($slug);
        if ($stack === '') {
            return $block_content;
        }

        $weight = laca_display_font_weight($slug);
        $isThin = laca_display_font_is_thin($slug);

        $fallback_style = laca_display_font_inline_fallback([$slug]);

        if (class_exists('\WP_HTML_Tag_Processor')) {
            $processor = new \WP_HTML_Tag_Processor($block_content);
            if ($processor->next_tag()) {
                $processor->add_class('has-laca-font');
                if ($isThin) {
                    $processor->add_class('has-laca-font--thin');
                }
                $existing_style = (string) $processor->get_attribute('style');
                $addition       = sprintf('--laca-font:%s;--laca-font-weight:%d;', $stack, $weight);
                $new_style      = $existing_style !== ''
                    ? rtrim($existing_style, '; ') . ';' . $addition
                    : $addition;
                $processor->set_attribute('style', $new_style);
                $block_content = $processor->get_updated_html();
            }
        }

        return $fallback_style . $block_content;
    }
}
add_filter('render_block_core/quote', 'laca_display_fonts_filter_core_block', 10, 2);
add_filter('render_block_core/pullquote', 'laca_display_fonts_filter_core_block', 10, 2);
add_filter('render_block_core/heading', 'laca_display_fonts_filter_core_block', 10, 2);
