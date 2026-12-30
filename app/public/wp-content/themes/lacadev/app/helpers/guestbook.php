<?php
/**
 * Guestbook ("Sổ lưu bút") Helpers, Validation, Meta & Wall Query (HUB-GUESTBOOK-45).
 *
 * Scoped STRICTLY to pages using `page_templates/template-guestbook.php`:
 * - Guest posting without login (`pre_option_comment_registration` / `require_name_email` => '0')
 * - Hidden honeypot (`laca_gb_website`), 280-char body limit, 60-char sanitized title limit
 * - IP rate limit: max 3 notes per 10 minutes (HTTP 429)
 * - Whitelisted paper styles (6), text aligns (3), and display fonts (`laca_display_fonts()`)
 * - Mandatory moderation (`pre_comment_approved => 0`) for non-moderators
 * - Preloads ONLY the display fonts actually rendered on the current guestbook wall page
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_is_guestbook_post')) {
    function laca_is_guestbook_post(int $post_id): bool
    {
        if ($post_id <= 0) {
            return false;
        }
        return get_page_template_slug($post_id) === 'page_templates/template-guestbook.php';
    }
}

if (!function_exists('laca_guestbook_paper_groups')) {
    /**
     * Grouped guestbook paper styles for the composer picker ("Giấy mới" + "Giấy cổ").
     *
     * @return array<string, array{label: string, papers: array<string, string>}>
     */
    function laca_guestbook_paper_groups(): array
    {
        return [
            'modern' => [
                'label'  => __('Giấy mới', 'laca'),
                'papers' => [
                    'torn'     => __('Giấy xé', 'laca'),
                    'notebook' => __('Giấy sổ còng', 'laca'),
                    'sticky'   => __('Giấy nhớ', 'laca'),
                    'card'     => __('Thẻ kem', 'laca'),
                    'kraft'    => __('Bìa rêu', 'laca'),
                    'grid'     => __('Giấy ô li', 'laca'),
                ],
            ],
            'vintage' => [
                'label'  => __('Giấy cổ', 'laca'),
                'papers' => [
                    'aged'     => __('Giấy cũ', 'laca'),
                    'stack'    => __('Xấp giấy', 'laca'),
                    'ledger'   => __('Giấy sổ sách', 'laca'),
                    'rose'     => __('Thư hồng', 'laca'),
                    'burlap'   => __('Giấy kẻ trên vải bố', 'laca'),
                    'oldgrid'  => __('Ô li cũ', 'laca'),
                    'script'   => __('Thư viết tay', 'laca'),
                    'postcard' => __('Bưu thiếp', 'laca'),
                ],
            ],
        ];
    }
}

if (!function_exists('laca_guestbook_papers')) {
    /**
     * Whitelisted guestbook paper styles (14 keys: 6 modern + 8 vintage, key => translated label).
     *
     * @return array<string, string>
     */
    function laca_guestbook_papers(): array
    {
        $flat = [];
        foreach (laca_guestbook_paper_groups() as $group) {
            foreach ($group['papers'] as $key => $label) {
                $flat[$key] = $label;
            }
        }
        return $flat;
    }
}

if (!function_exists('laca_guestbook_aligns')) {
    /**
     * Whitelisted guestbook text alignments (key => translated label).
     *
     * @return array<string, string>
     */
    function laca_guestbook_aligns(): array
    {
        return [
            'left'   => __('Căn trái', 'laca'),
            'center' => __('Căn giữa', 'laca'),
            'right'  => __('Căn phải', 'laca'),
        ];
    }
}

if (!function_exists('laca_guestbook_hand_fonts')) {
    /**
     * Whitelisted handwriting fonts for guestbook body & author name.
     * Dynamically sourced from `laca_display_fonts()` (`group === 'hand'` excluding `thin` fonts)
     * plus `'print'` ("Chữ in (dễ đọc)") as the final option.
     *
     * @return array<string, string>
     */
    function laca_guestbook_hand_fonts(): array
    {
        $out = [];
        if (function_exists('laca_display_fonts')) {
            $all = laca_display_fonts();
            // Put default 'vet-tay' first when present so UX opens on the natural default
            if (isset($all['vet-tay']) && ($all['vet-tay']['group'] ?? '') === 'hand' && empty($all['vet-tay']['thin'])) {
                $out['vet-tay'] = (string) $all['vet-tay']['family'];
            }
            foreach ($all as $slug => $def) {
                if (isset($out[$slug])) {
                    continue;
                }
                if (($def['group'] ?? '') === 'hand' && empty($def['thin'])) {
                    $out[$slug] = (string) $def['family'];
                }
            }
        }
        $out['print'] = __('Chữ in (dễ đọc)', 'laca');
        return $out;
    }
}

if (!function_exists('laca_guestbook_default_hand')) {
    /**
     * Default handwriting font slug for guestbook notes.
     */
    function laca_guestbook_default_hand(): string
    {
        $hands = laca_guestbook_hand_fonts();
        if (isset($hands['vet-tay'])) {
            return 'vet-tay';
        }
        foreach (array_keys($hands) as $k) {
            if ($k !== 'print') {
                return $k;
            }
        }
        return 'print';
    }
}

if (!function_exists('laca_guestbook_sig_modes')) {
    /**
     * Whitelisted guestbook signature modes (key => translated label).
     *
     * @return array<string, string>
     */
    function laca_guestbook_sig_modes(): array
    {
        return [
            'name'  => __('Tên viết tay', 'laca'),
            'style' => __('Chữ ký mẫu', 'laca'),
            'draw'  => __('Ký trên màn hình', 'laca'),
        ];
    }
}

if (!function_exists('laca_guestbook_sig_styles')) {
    /**
     * Whitelisted stylized signature presets (`sig-1..3`), mapping each preset
     * to a `hand`-group display font (may include `thin` fonts) and flourish variant.
     *
     * @return array<string, array{label: string, font: string}>
     */
    function laca_guestbook_sig_styles(): array
    {
        return [
            'sig-1' => [
                'label' => __('Nét mềm', 'laca'),
                'font'  => 'uyen-uong',
            ],
            'sig-2' => [
                'label' => __('Nét mảnh', 'laca'),
                'font'  => 'mat-troi',
            ],
            'sig-3' => [
                'label' => __('Nét bút lông', 'laca'),
                'font'  => 'vet-tay',
            ],
        ];
    }
}

if (!function_exists('laca_guestbook_sanitize_title')) {
    /**
     * Strip HTML, sanitize text, and truncate guestbook note title to 60 UTF-8 characters.
     */
    function laca_guestbook_sanitize_title(string $raw): string
    {
        $clean = trim(sanitize_text_field($raw));
        if ($clean === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return trim((string) mb_substr($clean, 0, 60, 'UTF-8'));
        }
        return trim(substr($clean, 0, 60));
    }
}

if (!function_exists('laca_guestbook_sanitize_place')) {
    /**
     * Strip HTML, sanitize text, and truncate guestbook location ("Viết từ đâu?") to 40 UTF-8 characters.
     */
    function laca_guestbook_sanitize_place(string $raw): string
    {
        $clean = trim(sanitize_text_field($raw));
        if ($clean === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return trim((string) mb_substr($clean, 0, 40, 'UTF-8'));
        }
        return trim(substr($clean, 0, 40));
    }
}

if (!function_exists('laca_guestbook_sanitize_font')) {
    /**
     * Strictly validate a display font slug against `laca_display_fonts()`.
     */
    function laca_guestbook_sanitize_font(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return '';
        }
        $key = sanitize_key($trimmed);
        if ($key === '' || $key !== $trimmed || !function_exists('laca_display_fonts')) {
            return '';
        }
        $fonts = laca_display_fonts();
        return array_key_exists($key, $fonts) ? $key : '';
    }
}

if (!function_exists('laca_guestbook_sanitize_hand')) {
    /**
     * Strictly validate handwriting font selection against `laca_guestbook_hand_fonts()`.
     * Invalid or empty values fall back to `vet-tay` (`laca_guestbook_default_hand()`).
     */
    function laca_guestbook_sanitize_hand(string $raw): string
    {
        $default = laca_guestbook_default_hand();
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return $default;
        }
        $key   = sanitize_key($trimmed);
        $hands = laca_guestbook_hand_fonts();
        return ($key !== '' && $key === $trimmed && array_key_exists($key, $hands)) ? $key : $default;
    }
}

if (!function_exists('laca_guestbook_sanitize_sig_mode')) {
    /**
     * Strictly validate signature mode (`name|style|draw`); fallback `name`.
     */
    function laca_guestbook_sanitize_sig_mode(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return 'name';
        }
        $key   = sanitize_key($trimmed);
        $modes = laca_guestbook_sig_modes();
        return ($key !== '' && $key === $trimmed && array_key_exists($key, $modes)) ? $key : 'name';
    }
}

if (!function_exists('laca_guestbook_sanitize_sig_style')) {
    /**
     * Strictly validate signature style preset (`sig-1|sig-2|sig-3`); fallback `sig-1`.
     */
    function laca_guestbook_sanitize_sig_style(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return 'sig-1';
        }
        $key    = sanitize_key($trimmed);
        $styles = laca_guestbook_sig_styles();
        return ($key !== '' && $key === $trimmed && array_key_exists($key, $styles)) ? $key : 'sig-1';
    }
}

if (!function_exists('laca_guestbook_sanitize_sig_path')) {
    /**
     * Strictly validate drawn signature SVG path data in 300x100 integer space.
     *
     * Rules:
     * - Whitespace-normalized string must be <= 6000 chars and non-empty
     * - Matches strictly `^(?:[ML] \d{1,3} \d{1,3} ?)+$` and starts with `M `
     * - Between 2 and 600 commands/points, with every `0 <= x <= 300` and `0 <= y <= 100`
     * - Rebuilt from validated integer tuples; returns '' on any violation.
     */
    function laca_guestbook_sanitize_sig_path(string $raw): string
    {
        if ($raw === '' || strlen($raw) > 6000) {
            return '';
        }
        $norm = trim((string) preg_replace('/\s+/', ' ', $raw));
        if ($norm === '' || strlen($norm) > 6000) {
            return '';
        }
        if (preg_match('/^(?:[ML] \d{1,3} \d{1,3} ?)+$/', $norm) !== 1) {
            return '';
        }
        if (strpos($norm, 'M ') !== 0) {
            return '';
        }

        $count = preg_match_all('/([ML]) (\d{1,3}) (\d{1,3})/', $norm, $matches, PREG_SET_ORDER);
        if ($count === false || $count < 2 || $count > 600) {
            return '';
        }

        $rebuilt = [];
        foreach ($matches as $m) {
            $cmd = $m[1];
            $x   = (int) $m[2];
            $y   = (int) $m[3];
            if ($x < 0 || $x > 300 || $y < 0 || $y > 100) {
                return '';
            }
            $rebuilt[] = $cmd . ' ' . $x . ' ' . $y;
        }

        $out = implode(' ', $rebuilt);
        return strlen($out) <= 6000 ? $out : '';
    }
}

if (!function_exists('laca_guestbook_format_dateline_html')) {
    /**
     * Format guestbook note dateline HTML:
     * - with place: "{Place}, ngày <time datetime="Y-m-d">d/m/Y</time>"
     * - without:    "Ngày <time datetime="Y-m-d">d/m/Y</time>"
     *
     * Always uses `d/m/Y` regardless of site date_format; returns escaped HTML safe for echo.
     */
    function laca_guestbook_format_dateline_html(string $place, string $date_display, string $date_iso): string
    {
        $time_html = '<time class="ed-gb-note__date" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';
        if ($place !== '') {
            /* translators: 1: city or place where the note was written, 2: date formatted as d/m/Y */
            return sprintf(
                esc_html__('%1$s, ngày %2$s', 'laca'),
                esc_html($place),
                $time_html
            );
        }
        /* translators: %s: date formatted as d/m/Y */
        return sprintf(
            esc_html__('Ngày %s', 'laca'),
            $time_html
        );
    }
}

if (!function_exists('laca_guestbook_note_style')) {
    /**
     * Resolve display attributes for a guestbook note comment.
     *
     * Assumes `update_meta_cache('comment', $ids)` was called prior to looping.
     * Legacy comments without meta fall back deterministically across the original 6 keys
     * (`torn`, `notebook`, `sticky`, `card`, `kraft`, `grid`) so existing notes never shift,
     * and default to `hand = 'vet-tay'`, `sig = 'name'`.
     *
     * @param \WP_Comment $comment Comment object.
     * @return array{
     *     title: string,
     *     place: string,
     *     paper: string,
     *     align: string,
     *     font: string,
     *     hand: string,
     *     sig: string,
     *     sig_style: string,
     *     sig_path: string,
     *     tilt: int,
     *     edge: string
     * }
     */
    function laca_guestbook_note_style(\WP_Comment $comment): array
    {
        $cid           = (int) $comment->comment_ID;
        $papers        = array_keys(laca_guestbook_papers());
        $legacy_papers = ['torn', 'notebook', 'sticky', 'card', 'kraft', 'grid'];
        $aligns        = array_keys(laca_guestbook_aligns());
        $edge_papers   = ['aged', 'stack', 'ledger', 'oldgrid', 'script', 'postcard'];

        $raw_title = (string) get_comment_meta($cid, 'laca_gb_title', true);
        $title     = laca_guestbook_sanitize_title($raw_title);

        $raw_place = (string) get_comment_meta($cid, 'laca_gb_place', true);
        $place     = laca_guestbook_sanitize_place($raw_place);

        $raw_paper = sanitize_key((string) get_comment_meta($cid, 'laca_gb_paper', true));
        if ($raw_paper !== '' && in_array($raw_paper, $papers, true)) {
            $paper = $raw_paper;
        } else {
            $paper = $legacy_papers[$cid % 6];
        }

        $raw_align = sanitize_key((string) get_comment_meta($cid, 'laca_gb_align', true));
        $align     = in_array($raw_align, $aligns, true) ? $raw_align : 'left';

        $font = '';
        if ($title !== '') {
            $raw_font = (string) get_comment_meta($cid, 'laca_gb_font', true);
            $font     = laca_guestbook_sanitize_font($raw_font);
        }

        $raw_hand = (string) get_comment_meta($cid, 'laca_gb_hand', true);
        $hand     = laca_guestbook_sanitize_hand($raw_hand);

        $raw_sig   = (string) get_comment_meta($cid, 'laca_gb_sig', true);
        $sig       = laca_guestbook_sanitize_sig_mode($raw_sig);
        $sig_style = 'sig-1';
        $sig_path  = '';

        if ($sig === 'style') {
            $sig_style = laca_guestbook_sanitize_sig_style((string) get_comment_meta($cid, 'laca_gb_sig_style', true));
        } elseif ($sig === 'draw') {
            // Re-validate stored path on every render before printing SVG
            $sig_path = laca_guestbook_sanitize_sig_path((string) get_comment_meta($cid, 'laca_gb_sig_path', true));
            if ($sig_path === '') {
                $sig = 'name';
            }
        }

        $tilts = [-2, 1, -1, 2, 0];
        $tilt  = $tilts[$cid % count($tilts)];
        $edge  = (in_array($paper, $edge_papers, true) && ($cid % 2 === 1)) ? 'b' : 'a';

        return [
            'title'     => $title,
            'place'     => $place,
            'paper'     => $paper,
            'align'     => $align,
            'font'      => $font,
            'hand'      => $hand,
            'sig'       => $sig,
            'sig_style' => $sig_style,
            'sig_path'  => $sig_path,
            'tilt'      => $tilt,
            'edge'      => $edge,
        ];
    }
}

if (!function_exists('laca_guestbook_page_query')) {
    /**
     * Fetch paginated approved guestbook notes once per request, preloading comment meta
     * and collecting distinct valid display fonts used on the current wall page.
     *
     * @param int $post_id  Guestbook page ID.
     * @param int $paged    Current page number (1-indexed).
     * @param int $per_page Notes per page (default 24).
     * @return array{
     *     notes: \WP_Comment[],
     *     total: int,
     *     total_pages: int,
     *     paged: int,
     *     used_fonts: string[]
     * }
     */
    function laca_guestbook_page_query(int $post_id, int $paged = 1, int $per_page = 24): array
    {
        static $memo = [];
        $paged    = max(1, $paged);
        $per_page = max(1, $per_page);
        $key      = $post_id . ':' . $paged . ':' . $per_page;

        if (isset($memo[$key])) {
            return $memo[$key];
        }

        $total = (int) get_comments([
            'post_id' => $post_id,
            'status'  => 'approve',
            'parent'  => 0,
            'count'   => true,
        ]);

        $total_pages = max(1, (int) ceil($total / $per_page));
        $paged       = min($paged, $total_pages);
        $offset      = ($paged - 1) * $per_page;

        $raw_notes = $total > 0
            ? get_comments([
                'post_id'                   => $post_id,
                'status'                    => 'approve',
                'parent'                    => 0,
                'orderby'                   => 'comment_date_gmt',
                'order'                     => 'DESC',
                'number'                    => $per_page,
                'offset'                    => $offset,
                'update_comment_meta_cache' => false,
            ])
            : [];

        $notes = [];
        $ids   = [];
        if (is_array($raw_notes)) {
            foreach ($raw_notes as $c) {
                if ($c instanceof \WP_Comment) {
                    $notes[] = $c;
                    $ids[]   = (int) $c->comment_ID;
                }
            }
        }

        if (!empty($ids)) {
            update_meta_cache('comment', $ids);
        }

        $sig_styles     = laca_guestbook_sig_styles();
        $used_fonts_map = [];
        foreach ($notes as $note) {
            $style = laca_guestbook_note_style($note);
            if ($style['font'] !== '') {
                $used_fonts_map[$style['font']] = true;
            }
            if ($style['hand'] !== '' && $style['hand'] !== 'print') {
                $used_fonts_map[$style['hand']] = true;
            }
            if ($style['sig'] === 'style' && isset($sig_styles[$style['sig_style']]['font'])) {
                $sig_font = laca_guestbook_sanitize_font((string) $sig_styles[$style['sig_style']]['font']);
                if ($sig_font !== '') {
                    $used_fonts_map[$sig_font] = true;
                }
            }
        }

        // Default handwriting font ('vet-tay') is always preloaded on the guestbook page for instant preview
        $default_hand = laca_guestbook_default_hand();
        if ($default_hand !== '' && $default_hand !== 'print') {
            $used_fonts_map[$default_hand] = true;
        }

        $result = [
            'notes'       => $notes,
            'total'       => $total,
            'total_pages' => $total_pages,
            'paged'       => $paged,
            'used_fonts'  => array_keys($used_fonts_map),
        ];

        $memo[$key] = $result;
        return $result;
    }
}

if (!function_exists('laca_guestbook_font_payload')) {
    /**
     * Build safe on-demand FontFace metadata list for the guestbook composer.
     *
     * @return array<int, array{key: string, family: string, weight: int, stack: string, thin: bool, url: string}>
     */
    function laca_guestbook_font_payload(): array
    {
        if (!function_exists('laca_display_fonts') || !function_exists('laca_display_font_url')) {
            return [];
        }

        $out = [];
        foreach (laca_display_fonts() as $slug => $def) {
            $url = laca_display_font_url($slug);
            if ($url === '') {
                continue;
            }
            $out[] = [
                'key'    => $slug,
                'family' => (string) $def['family'],
                'weight' => (int) $def['weight'],
                'stack'  => function_exists('laca_display_font_stack') ? laca_display_font_stack($slug) : '"' . (string) $def['family'] . '", sans-serif',
                'thin'   => !empty($def['thin']),
                'url'    => $url,
            ];
        }

        return $out;
    }
}

if (!function_exists('laca_guestbook_client_ip')) {
    /**
     * Resolve client IP address for guestbook rate limiting.
     */
    function laca_guestbook_client_ip(): string
    {
        if (class_exists('\App\Features\ContactForm\ContactFormAjaxHandler')) {
            $ip = (string) \App\Features\ContactForm\ContactFormAjaxHandler::getClientIp();
            if ($ip !== '') {
                return $ip;
            }
        }
        $remote = isset($_SERVER['REMOTE_ADDR']) && is_scalar($_SERVER['REMOTE_ADDR'])
            ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';
        return $remote !== '' ? $remote : 'unknown';
    }
}

/**
 * Prevent full-page caching on guestbook pages so guest nonces never go stale.
 */
add_action('template_redirect', static function (): void {
    if (is_admin() || !is_page_template('page_templates/template-guestbook.php')) {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
}, 1);

/**
 * Block REST API comment creation on guestbook pages (must submit via the on-page form).
 */
add_filter('rest_pre_insert_comment', static function ($prepared_comment, \WP_REST_Request $request) {
    $post_id = 0;
    if (is_array($prepared_comment) && !empty($prepared_comment['comment_post_ID'])) {
        $post_id = (int) $prepared_comment['comment_post_ID'];
    } elseif ($request->get_param('post')) {
        $post_id = absint($request->get_param('post'));
    }
    if ($post_id > 0 && laca_is_guestbook_post($post_id)) {
        return new \WP_Error(
            'laca_gb_rest_disabled',
            __('Sổ lưu bút chỉ nhận lời nhắn qua form trên trang.', 'laca'),
            ['status' => 403]
        );
    }
    return $prepared_comment;
}, 10, 2);

/**
 * Preload ONLY the distinct display fonts actually rendered on the current guestbook wall page.
 */
add_action('wp_head', static function (): void {
    if (is_admin() || !is_page_template('page_templates/template-guestbook.php')) {
        return;
    }
    if (!function_exists('laca_display_font_url') || !function_exists('laca_display_font_face_css')) {
        return;
    }

    $page_id = (int) get_queried_object_id();
    if ($page_id <= 0) {
        return;
    }

    $paged = isset($_GET['gb-page']) ? max(1, absint($_GET['gb-page'])) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $wall  = laca_guestbook_page_query($page_id, $paged, 24);
    $slugs = $wall['used_fonts'];

    if (empty($slugs)) {
        return;
    }

    $to_print = [];
    foreach ($slugs as $slug) {
        if (function_exists('laca_display_font_state') && laca_display_font_state('is_printed', $slug)) {
            continue;
        }
        $url = laca_display_font_url($slug);
        if ($url !== '') {
            echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url($url) . '" crossorigin>' . "\n";
        }
        if (function_exists('laca_display_font_use')) {
            laca_display_font_use($slug);
        }
        if (function_exists('laca_display_font_state')) {
            laca_display_font_state('mark_printed', $slug);
        }
        $to_print[] = $slug;
    }

    if (!empty($to_print)) {
        $css = laca_display_font_face_css($to_print);
        if ($css !== '') {
            echo '<style id="laca-guestbook-fonts">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted CSS font-face rules
        }
    }
}, 2);

/**
 * Strip email/url/cookies fields on guestbook pages; render Name + honeypot.
 */
add_filter('comment_form_default_fields', static function (array $fields): array {
    if (!is_page_template('page_templates/template-guestbook.php')) {
        return $fields;
    }
    unset($fields['email'], $fields['url'], $fields['cookies']);
    $commenter = wp_get_current_commenter();
    $fields['author'] = '<div class="ed-guestbook__field ed-guestbook__field--author">'
        . '<label for="author">' . esc_html__('Tên của bạn', 'laca') . ' <span aria-hidden="true">*</span></label>'
        . '<input id="author" name="author" type="text" value="' . esc_attr((string) ($commenter['comment_author'] ?? '')) . '" maxlength="60" required autocomplete="name" placeholder="' . esc_attr__('Tên hoặc biệt danh…', 'laca') . '" />'
        . '</div>'
        . '<p class="screen-reader-text" aria-hidden="true">'
        . '<label for="laca-gb-hp">' . esc_html__('Website', 'laca') . '</label>'
        . '<input id="laca-gb-hp" name="laca_gb_website" type="text" value="" tabindex="-1" autocomplete="off" />'
        . '</p>';
    return $fields;
}, 20);

/**
 * Put Name (`author`) field BEFORE Title + Message (`comment`) on guestbook pages.
 */
add_filter('comment_form_fields', static function (array $fields): array {
    if (!is_page_template('page_templates/template-guestbook.php')) {
        return $fields;
    }
    if (isset($fields['author'], $fields['comment'])) {
        $author  = $fields['author'];
        $comment = $fields['comment'];
        unset($fields['author'], $fields['comment']);
        $fields = array_merge(['author' => $author, 'comment' => $comment], $fields);
    }
    return $fields;
}, 20);

add_filter('pre_option_require_name_email', static function ($pre) {
    $post_id = 0;
    if (isset($_POST['comment_post_ID'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $post_id = absint($_POST['comment_post_ID']); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    } elseif (is_singular()) {
        $post_id = (int) get_queried_object_id();
    }
    if ($post_id > 0 && laca_is_guestbook_post($post_id)) {
        return '0';
    }
    return $pre;
});

add_filter('pre_option_comment_registration', static function ($pre) {
    $post_id = 0;
    if (isset($_POST['comment_post_ID'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $post_id = absint($_POST['comment_post_ID']); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    } elseif (is_singular()) {
        $post_id = (int) get_queried_object_id();
    }
    if ($post_id > 0 && laca_is_guestbook_post($post_id)) {
        return '0';
    }
    return $pre;
});

/**
 * Validate guestbook submission: honeypot, IP rate limit (3/10min), author, title (<=60), body (<=280).
 */
add_filter('preprocess_comment', static function (array $commentdata): array {
    $post_id = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
    if (!laca_is_guestbook_post($post_id)) {
        return $commentdata;
    }

    // Allow moderators replying from wp-admin (admin-ajax.php?action=replyto-comment):
    // core already verified the `replyto-comment` nonce; skip guestbook nonce, honeypot, rate limit, and 280-char cap.
    if (wp_doing_ajax() && current_user_can('moderate_comments')) {
        $content = trim(wp_strip_all_tags((string) ($commentdata['comment_content'] ?? '')));
        if ($content === '') {
            wp_die(
                esc_html__('Vui lòng viết lời nhắn của bạn.', 'laca'),
                esc_html__('Thiếu nội dung', 'laca'),
                ['response' => 400, 'back_link' => true]
            );
        }
        $commentdata['comment_content'] = $content;
        return $commentdata;
    }

    // Strict nonce verification for form requests (fail-closed; skip only WP_CLI / REST_REQUEST)
    $is_cli  = defined('WP_CLI') && WP_CLI;
    $is_rest = defined('REST_REQUEST') && REST_REQUEST;
    if (!$is_cli && !$is_rest) {
        $raw_nonce = (isset($_POST['laca_gb_nonce']) && is_scalar($_POST['laca_gb_nonce'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? sanitize_text_field((string) wp_unslash($_POST['laca_gb_nonce'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            : '';
        if ($raw_nonce === '' || !wp_verify_nonce($raw_nonce, 'laca_guestbook_submit')) {
            wp_die(
                esc_html__('Phiên gửi lời nhắn đã hết hạn. Vui lòng tải lại trang và thử lại.', 'laca'),
                esc_html__('Lỗi xác thực', 'laca'),
                ['response' => 403, 'back_link' => true]
            );
        }
    }

    // Honeypot check
    $hp = isset($_POST['laca_gb_website']) && is_scalar($_POST['laca_gb_website']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? trim((string) wp_unslash($_POST['laca_gb_website'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    if ($hp !== '') {
        wp_die(
            esc_html__('Yêu cầu không hợp lệ.', 'laca'),
            esc_html__('Lỗi gửi lời nhắn', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    // IP rate limit: max 3 notes / 10 minutes (increment & persist first, then reject when > 3)
    $ip     = laca_guestbook_client_ip();
    $rl_key = 'laca_gb_rl_' . md5($ip);
    $now    = time();
    $window = 10 * MINUTE_IN_SECONDS;
    $state  = get_transient($rl_key);
    if (!is_array($state) || empty($state['expires']) || (int) $state['expires'] <= $now) {
        $state = [
            'count'   => 0,
            'expires' => $now + $window,
        ];
    }
    $state['count'] = (int) $state['count'] + 1;
    set_transient($rl_key, $state, max(1, (int) $state['expires'] - $now));
    if ((int) $state['count'] > 3) {
        wp_die(
            esc_html__('Bạn vừa gửi nhiều lời nhắn liên tiếp. Vui lòng chờ khoảng 10 phút rồi thử lại nhé.', 'laca'),
            esc_html__('Gửi quá nhanh', 'laca'),
            ['response' => 429, 'back_link' => true]
        );
    }

    // Allow logged-in users who edited their display name in the guestbook author field
    if (!empty($commentdata['user_id']) && isset($_POST['author']) && is_scalar($_POST['author'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $custom_author = trim(sanitize_text_field((string) wp_unslash($_POST['author']))); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ($custom_author !== '') {
            $commentdata['comment_author'] = function_exists('mb_substr')
                ? (string) mb_substr($custom_author, 0, 60, 'UTF-8')
                : substr($custom_author, 0, 60);
        }
    }

    $author  = trim((string) ($commentdata['comment_author'] ?? ''));
    $content = trim(wp_strip_all_tags((string) ($commentdata['comment_content'] ?? '')));

    if ($author === '' && empty($commentdata['user_id'])) {
        wp_die(
            esc_html__('Vui lòng nhập tên của bạn trước khi gửi lời nhắn.', 'laca'),
            esc_html__('Thiếu tên', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    if ($content === '') {
        wp_die(
            esc_html__('Vui lòng viết lời nhắn của bạn.', 'laca'),
            esc_html__('Thiếu nội dung', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    if (mb_strlen($content, 'UTF-8') > 280) {
        wp_die(
            esc_html__('Lời nhắn trong Sổ lưu bút tối đa 280 ký tự.', 'laca'),
            esc_html__('Lời nhắn quá dài', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    // Sanitize & truncate optional title (<= 60 chars) & place (<= 40 chars) for pre_comment_approved / comment_post
    $raw_title = isset($_POST['laca_gb_title']) && is_scalar($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? (string) wp_unslash($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $GLOBALS['laca_gb_sanitized_title'] = laca_guestbook_sanitize_title($raw_title);

    $raw_place = isset($_POST['laca_gb_place']) && is_scalar($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? (string) wp_unslash($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $GLOBALS['laca_gb_sanitized_place'] = laca_guestbook_sanitize_place($raw_place);
    unset($GLOBALS['laca_gb_disallowed_meta']);

    $commentdata['comment_content'] = $content;
    return $commentdata;
}, 10);

/**
 * Save whitelisted guestbook meta on comment creation.
 */
add_action('comment_post', static function (int $comment_id): void {
    $comment = get_comment($comment_id);
    if (!$comment instanceof \WP_Comment || !laca_is_guestbook_post((int) $comment->comment_post_ID)) {
        return;
    }

    $disallowed_meta = !empty($GLOBALS['laca_gb_disallowed_meta']);
    unset($GLOBALS['laca_gb_disallowed_meta']);

    $title = isset($GLOBALS['laca_gb_sanitized_title']) && is_string($GLOBALS['laca_gb_sanitized_title'])
        ? $GLOBALS['laca_gb_sanitized_title']
        : laca_guestbook_sanitize_title(
            isset($_POST['laca_gb_title']) && is_scalar($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? (string) wp_unslash($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                : ''
        );
    unset($GLOBALS['laca_gb_sanitized_title']);

    $place = isset($GLOBALS['laca_gb_sanitized_place']) && is_string($GLOBALS['laca_gb_sanitized_place'])
        ? $GLOBALS['laca_gb_sanitized_place']
        : laca_guestbook_sanitize_place(
            isset($_POST['laca_gb_place']) && is_scalar($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? (string) wp_unslash($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                : ''
        );
    unset($GLOBALS['laca_gb_sanitized_place']);

    if (!$disallowed_meta && $title !== '') {
        add_comment_meta($comment_id, 'laca_gb_title', $title, true);
    }

    $valid_papers = array_keys(laca_guestbook_papers());
    $raw_paper    = isset($_POST['laca_gb_paper']) && is_scalar($_POST['laca_gb_paper']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? trim((string) wp_unslash($_POST['laca_gb_paper'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $paper_key = (preg_match('/^[a-z0-9-]+$/', $raw_paper) === 1) ? sanitize_key($raw_paper) : '';
    $paper     = in_array($paper_key, $valid_papers, true) ? $paper_key : 'card';
    add_comment_meta($comment_id, 'laca_gb_paper', $paper, true);

    $valid_aligns = array_keys(laca_guestbook_aligns());
    $raw_align    = isset($_POST['laca_gb_align']) && is_scalar($_POST['laca_gb_align']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? trim((string) wp_unslash($_POST['laca_gb_align'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $align_key = (preg_match('/^[a-z0-9-]+$/', $raw_align) === 1) ? sanitize_key($raw_align) : '';
    $align     = in_array($align_key, $valid_aligns, true) ? $align_key : 'left';
    add_comment_meta($comment_id, 'laca_gb_align', $align, true);

    // Save font ONLY when title is saved & non-empty AND font slug is strictly whitelisted
    if (!$disallowed_meta && $title !== '') {
        $raw_font = isset($_POST['laca_gb_font']) && is_scalar($_POST['laca_gb_font']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? (string) wp_unslash($_POST['laca_gb_font']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            : '';
        $font = laca_guestbook_sanitize_font($raw_font);
        if ($font !== '') {
            add_comment_meta($comment_id, 'laca_gb_font', $font, true);
        }
    }

    // Handwriting font (default vet-tay)
    $raw_hand = isset($_POST['laca_gb_hand']) && is_scalar($_POST['laca_gb_hand']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? (string) wp_unslash($_POST['laca_gb_hand']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $hand = laca_guestbook_sanitize_hand($raw_hand);
    add_comment_meta($comment_id, 'laca_gb_hand', $hand, true);

    // Optional place ("Viết từ đâu?", <= 40 chars; empty or disallowed not saved)
    if (!$disallowed_meta && $place !== '') {
        add_comment_meta($comment_id, 'laca_gb_place', $place, true);
    }

    // Signature mode (name | style | draw) + strict path / preset validation
    $raw_sig = isset($_POST['laca_gb_sig']) && is_scalar($_POST['laca_gb_sig']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ? (string) wp_unslash($_POST['laca_gb_sig']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
        : '';
    $sig = laca_guestbook_sanitize_sig_mode($raw_sig);

    if ($sig === 'style') {
        $raw_sig_style = isset($_POST['laca_gb_sig_style']) && is_scalar($_POST['laca_gb_sig_style']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? (string) wp_unslash($_POST['laca_gb_sig_style']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            : '';
        $sig_style = laca_guestbook_sanitize_sig_style($raw_sig_style);
        add_comment_meta($comment_id, 'laca_gb_sig', 'style', true);
        add_comment_meta($comment_id, 'laca_gb_sig_style', $sig_style, true);
    } elseif ($sig === 'draw') {
        $raw_sig_path = isset($_POST['laca_gb_sig_path']) && is_scalar($_POST['laca_gb_sig_path']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? (string) wp_unslash($_POST['laca_gb_sig_path']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            : '';
        $sig_path = laca_guestbook_sanitize_sig_path($raw_sig_path);
        if ($sig_path !== '') {
            add_comment_meta($comment_id, 'laca_gb_sig', 'draw', true);
            add_comment_meta($comment_id, 'laca_gb_sig_path', $sig_path, true);
        } else {
            add_comment_meta($comment_id, 'laca_gb_sig', 'name', true);
        }
    } else {
        add_comment_meta($comment_id, 'laca_gb_sig', 'name', true);
    }
}, 10, 1);

/**
 * Check title + place against WordPress disallowed comment keys, and hold non-moderator notes for approval.
 */
add_filter('pre_comment_approved', static function ($approved, array $commentdata) {
    $post_id = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
    if (!laca_is_guestbook_post($post_id)) {
        return $approved;
    }

    if (function_exists('wp_check_comment_disallowed_list')) {
        $check_title = isset($GLOBALS['laca_gb_sanitized_title']) && is_string($GLOBALS['laca_gb_sanitized_title'])
            ? $GLOBALS['laca_gb_sanitized_title']
            : laca_guestbook_sanitize_title(
                isset($_POST['laca_gb_title']) && is_scalar($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    ? (string) wp_unslash($_POST['laca_gb_title']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    : ''
            );
        $check_place = isset($GLOBALS['laca_gb_sanitized_place']) && is_string($GLOBALS['laca_gb_sanitized_place'])
            ? $GLOBALS['laca_gb_sanitized_place']
            : laca_guestbook_sanitize_place(
                isset($_POST['laca_gb_place']) && is_scalar($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    ? (string) wp_unslash($_POST['laca_gb_place']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    : ''
            );
        $extra_text = trim($check_title . "\n" . $check_place);
        if (
            $extra_text !== ''
            && wp_check_comment_disallowed_list(
                (string) ($commentdata['comment_author'] ?? ''),
                (string) ($commentdata['comment_author_email'] ?? ''),
                (string) ($commentdata['comment_author_url'] ?? ''),
                $extra_text,
                (string) ($commentdata['comment_author_IP'] ?? ''),
                (string) ($commentdata['comment_agent'] ?? '')
            )
        ) {
            $GLOBALS['laca_gb_disallowed_meta'] = true;
            return 'spam';
        }
    }

    // Only demote approved (1 / '1') to pending (0); preserve 'spam', 'trash', WP_Error, etc.
    if (($approved === 1 || $approved === '1') && !current_user_can('moderate_comments')) {
        return 0;
    }
    return $approved;
}, 20, 2);

/**
 * Append guestbook title and place to comment moderation notification emails.
 */
add_filter('comment_moderation_text', static function (string $notify_message, $comment_id): string {
    $comment = get_comment((int) $comment_id);
    if (!$comment instanceof \WP_Comment || !laca_is_guestbook_post((int) $comment->comment_post_ID)) {
        return $notify_message;
    }
    $style = laca_guestbook_note_style($comment);
    $lines = [];
    if ($style['title'] !== '') {
        /* translators: %s: guestbook note title */
        $lines[] = sprintf(__('Tiêu đề sổ lưu bút: %s', 'laca'), $style['title']);
    }
    if ($style['place'] !== '') {
        /* translators: %s: guestbook note location */
        $lines[] = sprintf(__('Nơi viết: %s', 'laca'), $style['place']);
    }
    if (!empty($lines)) {
        $notify_message .= "\r\n" . implode("\r\n", $lines) . "\r\n";
    }
    return $notify_message;
}, 10, 2);

/**
 * Redirect back to composer with confirmation query arg after submitting a guestbook note.
 */
add_filter('comment_post_redirect', static function (string $location, \WP_Comment $comment): string {
    $post_id = (int) $comment->comment_post_ID;
    if (!laca_is_guestbook_post($post_id)) {
        return $location;
    }
    $permalink = (string) get_permalink($post_id);
    if ($permalink === '') {
        return $location;
    }
    return add_query_arg('gb', 'sent', $permalink) . '#gb-composer';
}, 20, 2);

/**
 * Admin Comments table: add "Mẫu giấy" column for guestbook comments.
 */
add_filter('manage_edit-comments_columns', static function (array $columns): array {
    $columns['laca_gb_paper'] = __('Mẫu giấy', 'laca');
    return $columns;
});

add_action('manage_comments_custom_column', static function (string $column, string $comment_id): void {
    if ($column !== 'laca_gb_paper') {
        return;
    }
    $comment = get_comment((int) $comment_id);
    if (!$comment instanceof \WP_Comment || !laca_is_guestbook_post((int) $comment->comment_post_ID)) {
        echo '<span aria-hidden="true">—</span>';
        return;
    }
    $style  = laca_guestbook_note_style($comment);
    $papers = laca_guestbook_papers();
    $label  = $papers[$style['paper']] ?? $style['paper'];
    if ($style['title'] !== '') {
        echo '<div style="margin-bottom:2px;"><strong>' . esc_html($style['title']) . '</strong></div>';
    }
    echo '<div>' . esc_html($label) . '</div>';
    if ($style['place'] !== '') {
        echo '<div style="color:#555;font-size:12px;">' . esc_html($style['place']) . '</div>';
    }
    if ($style['sig'] === 'draw' && $style['sig_path'] !== '') {
        $verified_path = laca_guestbook_sanitize_sig_path($style['sig_path']);
        if ($verified_path !== '') {
            /* translators: %s: author name */
            $aria = sprintf(__('Chữ ký của %s', 'laca'), trim((string) $comment->comment_author));
            echo '<div style="margin-top:4px;">'
                . '<svg viewBox="0 0 300 100" width="84" height="28" role="img" aria-label="' . esc_attr($aria) . '" style="width:84px;height:28px;max-width:100%;display:block;color:#1d2327;">'
                . '<path d="' . esc_attr($verified_path) . '" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />'
                . '</svg>'
                . '</div>';
        }
    }
}, 10, 2);

if (!function_exists('laca_guestbook_sig_styles_payload')) {
    /**
     * Build resolved font-stack payload for stylized signature presets (`sig-1..3`).
     *
     * @return array<string, array{font: string, stack: string, weight: int}>
     */
    function laca_guestbook_sig_styles_payload(): array
    {
        static $cached = null;
        if (is_array($cached)) {
            return $cached;
        }
        $payload = [];
        foreach (laca_guestbook_sig_styles() as $sk => $sdef) {
            $sf           = (string) ($sdef['font'] ?? '');
            $payload[$sk] = [
                'font'   => $sf,
                'stack'  => function_exists('laca_display_font_stack') ? laca_display_font_stack($sf) : '',
                'weight' => function_exists('laca_display_font_weight') ? laca_display_font_weight($sf) : 400,
            ];
        }
        $cached = $payload;
        return $cached;
    }
}

if (!function_exists('laca_guestbook_find_page_id')) {
    /**
     * Locate the published Guestbook page ID for the current (or specified) language.
     */
    function laca_guestbook_find_page_id(string $lang = ''): int
    {
        static $memo = [];
        $target_lang = $lang !== ''
            ? $lang
            : (function_exists('pll_current_language') ? (string) pll_current_language() : '');

        if (array_key_exists($target_lang, $memo)) {
            return $memo[$target_lang];
        }

        $pages = get_posts([
            'post_type'              => 'page',
            'post_status'            => 'publish',
            'has_password'           => false,
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'meta_key'               => '_wp_page_template',
            'meta_value'             => 'page_templates/template-guestbook.php',
            'lang'                   => $target_lang !== '' ? $target_lang : '',
        ]);

        $found = 0;
        if (!empty($pages)) {
            $cand = get_post((int) $pages[0]);
            if ($cand instanceof \WP_Post && $cand->post_status === 'publish' && $cand->post_password === '') {
                $found = (int) $cand->ID;
            }
        }

        if ($found === 0 && $target_lang !== '') {
            $fallback = get_posts([
                'post_type'              => 'page',
                'post_status'            => 'publish',
                'has_password'           => false,
                'posts_per_page'         => 1,
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'ignore_sticky_posts'    => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
                'meta_key'               => '_wp_page_template',
                'meta_value'             => 'page_templates/template-guestbook.php',
                'lang'                   => '',
            ]);
            if (!empty($fallback)) {
                $base_id = (int) $fallback[0];
                if (function_exists('pll_get_post')) {
                    $tr_id   = (int) pll_get_post($base_id, $target_lang);
                    $tr_post = $tr_id > 0 ? get_post($tr_id) : null;
                    if ($tr_post instanceof \WP_Post && $tr_post->post_status === 'publish' && $tr_post->post_password === '') {
                        $found = (int) $tr_post->ID;
                    }
                }
            }
        }

        $memo[$target_lang] = $found;
        return $found;
    }
}

if (!function_exists('laca_guestbook_render_note')) {
    /**
     * Render a single Guestbook note `<article class="ed-gb-note ...">…</article>`.
     * Shared by `theme/page_templates/template-guestbook.php` and `lacadev/guestbook-wall-block`
     * so markup stays 100% identical across the wall page and embedded blocks.
     *
     * @param \WP_Comment                                                     $note               Approved guestbook comment.
     * @param array<string, array{font: string, stack: string, weight: int}> $sig_styles_payload Optional precomputed signature style payload.
     */
    function laca_guestbook_render_note(\WP_Comment $note, array $sig_styles_payload = []): string
    {
        if (empty($sig_styles_payload)) {
            $sig_styles_payload = laca_guestbook_sig_styles_payload();
        }

        $style = laca_guestbook_note_style($note);

        $edge_cls   = (!empty($style['edge']) && $style['edge'] === 'b') ? ' ed-gb-note--edge-b' : '';
        $hand_cls   = '';
        $card_style = sprintf('--tilt:%ddeg;', (int) $style['tilt']);

        if ($style['hand'] !== '' && $style['hand'] !== 'print' && function_exists('laca_display_font_stack')) {
            $h_stack = laca_display_font_stack($style['hand']);
            if ($h_stack !== '') {
                $h_weight    = function_exists('laca_display_font_weight') ? laca_display_font_weight($style['hand']) : 400;
                $hand_cls    = ' ed-gb-note--hand';
                $card_style .= sprintf('--gb-hand-font:%s;--gb-hand-weight:%d;', $h_stack, $h_weight);
            }
        }

        $title_cls   = ['ed-gb-note__title'];
        $title_style = '';
        if ($style['title'] !== '' && $style['font'] !== '' && function_exists('laca_display_font_stack')) {
            $f_stack = laca_display_font_stack($style['font']);
            if ($f_stack !== '') {
                $f_weight    = function_exists('laca_display_font_weight') ? laca_display_font_weight($style['font']) : 400;
                $f_thin      = function_exists('laca_display_font_is_thin') ? laca_display_font_is_thin($style['font']) : false;
                $title_cls[] = 'has-laca-font';
                if ($f_thin) {
                    $title_cls[] = 'has-laca-font--thin';
                }
                $title_style = sprintf(
                    ' style="--laca-font:%s;--laca-font-weight:%d;"',
                    esc_attr($f_stack),
                    $f_weight
                );
            }
        }

        $author_name  = trim((string) $note->comment_author);
        $date_display = (string) get_comment_date('d/m/Y', $note);
        $date_iso     = (string) get_comment_date('Y-m-d', $note);
        $dateline     = laca_guestbook_format_dateline_html($style['place'], $date_display, $date_iso);

        $sig_mode      = $style['sig'];
        $verified_path = $sig_mode === 'draw' ? laca_guestbook_sanitize_sig_path($style['sig_path']) : '';
        if ($sig_mode === 'draw' && $verified_path === '') {
            $sig_mode = 'name';
        }

        ob_start();
        ?>
        <article
            class="ed-gb-note ed-gb-note--<?php echo esc_attr($style['paper']); ?> ed-gb-note--align-<?php echo esc_attr($style['align']); ?><?php echo esc_attr($edge_cls . $hand_cls); ?>"
            style="<?php echo esc_attr($card_style); ?>"
        >
            <span class="ed-gb-note__paper" aria-hidden="true"></span>
            <span class="ed-gb-note__ornament" aria-hidden="true"></span>
            <?php if ($style['title'] !== '') : ?>
                <h3 class="<?php echo esc_attr(implode(' ', $title_cls)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                    <?php echo esc_html($style['title']); ?>
                </h3>
            <?php endif; ?>

            <p class="ed-gb-note__text">
                <?php echo nl2br(esc_html(trim((string) $note->comment_content))); ?>
            </p>

            <footer class="ed-gb-note__foot">
                <p class="ed-gb-note__dateline">
                    <?php echo $dateline; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside laca_guestbook_format_dateline_html ?>
                </p>
                <div class="ed-gb-note__signoff">
                    <?php if ($sig_mode === 'draw') :
                        /* translators: %s: author name */
                        $sig_aria = sprintf(__('Chữ ký của %s', 'laca'), $author_name);
                        ?>
                        <svg
                            class="ed-gb-note__sig"
                            viewBox="0 0 300 100"
                            role="img"
                            aria-label="<?php echo esc_attr($sig_aria); ?>"
                        >
                            <path
                                d="<?php echo esc_attr($verified_path); ?>"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <strong class="ed-gb-note__author ed-gb-note__author--sub"><?php echo esc_html($author_name); ?></strong>
                    <?php elseif ($sig_mode === 'style') :
                        $st_key  = $style['sig_style'];
                        $st_info = $sig_styles_payload[$st_key] ?? ($sig_styles_payload['sig-1'] ?? ['stack' => '', 'weight' => 400]);
                        ?>
                        <strong
                            class="ed-gb-sig-styled ed-gb-sig-styled--<?php echo esc_attr($st_key); ?>"
                            style="--gb-sig-font:<?php echo esc_attr((string) $st_info['stack']); ?>;--gb-sig-weight:<?php echo esc_attr((string) $st_info['weight']); ?>;"
                        >
                            <?php echo esc_html($author_name); ?>
                        </strong>
                    <?php else : ?>
                        <strong class="ed-gb-note__author">
                            <span class="ed-gb-note__dash" aria-hidden="true">— </span><?php echo esc_html($author_name); ?>
                        </strong>
                    <?php endif; ?>
                </div>
            </footer>
        </article>
        <?php
        return (string) ob_get_clean();
    }
}
