<?php
/**
 * Editorial Helper Functions
 *
 * Shared helpers for modern editorial blocks and blog templates:
 * - Reading time calculation
 * - Trip metadata extraction & formatting
 * - Unified post card renderer (row, compact, photo, photo-sm)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_ed_blog_post_type')) {
    /**
     * Resolve the active post type used for editorial blog content.
     * Falls back to core `post` when CPT `blog` is not registered.
     */
    function laca_ed_blog_post_type(): string
    {
        return post_type_exists('blog') ? 'blog' : 'post';
    }
}

if (!function_exists('laca_ed_blog_taxonomy')) {
    /**
     * Resolve the active category taxonomy used for editorial blog content.
     * Falls back to core `category` when CPT `blog` is not registered.
     */
    function laca_ed_blog_taxonomy(): string
    {
        return (post_type_exists('blog') && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';
    }
}

if (!function_exists('laca_ed_reading_time')) {
    /**
     * Estimate reading time in minutes for a post (200 words/minute, Unicode-aware).
     *
     * @param int $post_id Post ID.
     * @return int Estimated minutes (minimum 1 for valid posts, 0 if post does not exist).
     */
    function laca_ed_reading_time(int $post_id): int
    {
        $post = get_post($post_id);
        if (!$post instanceof \WP_Post) {
            return 0;
        }

        $modified_ts = (int) strtotime((string) $post->post_modified_gmt);
        $cache_key   = 'rt_' . $post_id . '_' . $modified_ts;
        $cached      = wp_cache_get($cache_key, 'laca_ed');
        if (false !== $cached) {
            return (int) $cached;
        }

        $content = strip_shortcodes((string) $post->post_content);
        $content = wp_strip_all_tags($content);
        $words   = (int) preg_match_all('/\p{L}+/u', $content);
        $minutes = max(1, (int) ceil($words / 200));

        wp_cache_set($cache_key, $minutes, 'laca_ed', HOUR_IN_SECONDS);

        return $minutes;
    }
}

if (!function_exists('laca_ed_trip_meta')) {
    /**
     * Read and sanitize trip metadata fields (Carbon Fields post_meta) for a post.
     *
     * @param int $post_id Post ID.
     * @return array{
     *     location: string,
     *     days: string,
     *     distance: string,
     *     vehicle: string,
     *     cost: string,
     *     season: string,
     *     route: string
     * }
     */
    function laca_ed_trip_meta(int $post_id): array
    {
        $field_map = [
            'location' => 'trip_location',
            'days'     => 'trip_days',
            'distance' => 'trip_distance_km',
            'vehicle'  => 'trip_vehicle',
            'cost'     => 'trip_cost',
            'season'   => 'trip_season',
            'route'    => 'trip_route',
        ];

        $result = [];
        foreach ($field_map as $key => $meta_name) {
            $raw = function_exists('carbon_get_post_meta')
                ? carbon_get_post_meta($post_id, $meta_name)
                : get_post_meta($post_id, '_' . $meta_name, true);

            $result[$key] = sanitize_text_field(trim((string) $raw));
        }

        return $result;
    }
}

if (!function_exists('laca_ed_trip_line')) {
    /**
     * Format concise trip meta line for cards, e.g. "Hà Giang · 4 ngày · 680 km".
     * Empty fields are omitted.
     *
     * @param int $post_id Post ID.
     * @return string Formatted meta string (unescaped; escape with esc_html on output).
     */
    function laca_ed_trip_line(int $post_id): string
    {
        $meta  = laca_ed_trip_meta($post_id);
        $parts = [];

        if ($meta['location'] !== '') {
            $parts[] = $meta['location'];
        }

        if ($meta['days'] !== '') {
            if (preg_match('/^\d+$/', $meta['days'])) {
                $days_num = (int) $meta['days'];
                /* translators: %d: number of days in a trip */
                $parts[] = sprintf(_n('%d ngày', '%d ngày', $days_num, 'laca'), $days_num);
            } else {
                $parts[] = $meta['days'];
            }
        }

        if ($meta['distance'] !== '') {
            if (preg_match('/^[\d.,\s]+$/', $meta['distance'])) {
                /* translators: %s: trip distance in kilometers */
                $parts[] = sprintf(__('%s km', 'laca'), trim($meta['distance']));
            } else {
                $parts[] = $meta['distance'];
            }
        }

        return implode(' · ', $parts);
    }
}

if (!function_exists('laca_ed_post_card')) {
    /**
     * Render a single editorial post card.
     *
     * Shared across journal-split, post-feed, featured-post, and related posts.
     *
     * @param int    $post_id Post ID.
     * @param string $variant Card variant: 'row' | 'compact' | 'photo' | 'photo-sm'.
     * @param array  $args    Optional overrides:
     *                        - 'ratio' (string): '3x4' (default for photo) | '16x9' | '4x3'
     *                        - 'heading_tag' (string): 'h2' | 'h3' (default) | 'h4'
     *                        - 'image_size' (string): 'tablet' (default) | 'mobile' | 'desktop'
     *                        - 'taxonomy' (string): override taxonomy slug for primary term
     * @return string HTML markup for the card.
     */
    function laca_ed_post_card(int $post_id, string $variant = 'row', array $args = []): string
    {
        $post = get_post($post_id);
        if (!$post instanceof \WP_Post) {
            return '';
        }

        $allowed_variants = ['row', 'compact', 'photo', 'photo-sm'];
        if (!in_array($variant, $allowed_variants, true)) {
            $variant = 'row';
        }

        $heading_tag = isset($args['heading_tag']) && in_array($args['heading_tag'], ['h2', 'h3', 'h4'], true)
            ? $args['heading_tag']
            : 'h3';

        $permalink    = get_permalink($post_id);
        $title        = get_the_title($post_id);
        $date_iso     = get_the_date('c', $post_id);
        $date_display = get_the_date(get_option('date_format'), $post_id);
        $reading_min  = laca_ed_reading_time($post_id);

        /* translators: %d: estimated reading time in minutes */
        $reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);

        $taxonomy = !empty($args['taxonomy'])
            ? sanitize_key((string) $args['taxonomy'])
            : ($post->post_type === 'blog' && taxonomy_exists('blog_cat') ? 'blog_cat' : 'category');

        $term_name = '';
        $terms     = get_the_terms($post_id, $taxonomy);
        if (is_array($terms) && !empty($terms)) {
            $first_term = reset($terms);
            if ($first_term instanceof \WP_Term) {
                $term_name = $first_term->name;
            }
        }

        $meta_parts = array_filter([$term_name, $reading_label], static fn($v) => $v !== '');
        $meta_line  = implode(' · ', $meta_parts);

        if ($variant === 'row') {
            $excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 26, '…');

            $html  = '<article class="ed-card ed-card--row">';
            $html .= '<a class="ed-card__link" href="' . esc_url($permalink) . '">';
            $html .= '<time class="ed-card__date ed-meta" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';
            $html .= '<div class="ed-card__body">';
            $html .= '<' . $heading_tag . ' class="ed-card__title">' . esc_html($title) . '</' . $heading_tag . '>';
            if ($excerpt !== '') {
                $html .= '<p class="ed-card__excerpt">' . esc_html($excerpt) . '</p>';
            }
            $html .= '</div>';
            if ($meta_line !== '') {
                $html .= '<div class="ed-card__aside ed-meta">' . esc_html($meta_line) . '</div>';
            }
            $html .= '</a>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'compact') {
            $html  = '<article class="ed-card ed-card--compact">';
            $html .= '<a class="ed-card__link" href="' . esc_url($permalink) . '">';
            if ($meta_line !== '') {
                $html .= '<div class="ed-card__meta ed-meta">' . esc_html($meta_line) . '</div>';
            }
            $html .= '<' . $heading_tag . ' class="ed-card__title">' . esc_html($title) . '</' . $heading_tag . '>';
            $html .= '</a>';
            $html .= '</article>';

            return $html;
        }

        // Photo variants: 'photo' (3:4 default, or 16:9 via $args['ratio']) and 'photo-sm' (4:3)
        if ($variant === 'photo-sm') {
            $ratio_key  = '4x3';
            $image_size = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'mobile';
        } else {
            $allowed_ratios = ['3x4', '16x9', '4x3', '4x5', '16x10'];
            $ratio_key      = isset($args['ratio']) && in_array($args['ratio'], $allowed_ratios, true)
                ? $args['ratio']
                : '3x4';
            $image_size = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'tablet';
        }

        $ratio_class = 'ed-media--' . $ratio_key;
        $thumb_id    = (int) get_post_thumbnail_id($post_id);

        if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) {
            $media_html = '<div class="ed-media ' . esc_attr($ratio_class) . '">'
                . getResponsivePostThumbnail($post_id, $image_size, [
                    'alt'      => '',
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                ])
                . '</div>';
        } else {
            $media_html = '<div class="ed-media ed-media--empty ' . esc_attr($ratio_class) . '">'
                . '<span>' . esc_html__('Chưa có ảnh', 'laca') . '</span>'
                . '</div>';
        }

        $trip_line  = laca_ed_trip_line($post_id);
        $photo_meta = $trip_line !== '' ? $trip_line : $meta_line;

        $html  = '<article class="ed-card ed-card--' . esc_attr($variant) . '">';
        $html .= '<a class="ed-card__link" href="' . esc_url($permalink) . '">';
        $html .= $media_html;
        $html .= '<div class="ed-card__body">';
        if ($photo_meta !== '') {
            $html .= '<div class="ed-card__meta ed-meta">' . esc_html($photo_meta) . '</div>';
        }
        $html .= '<' . $heading_tag . ' class="ed-card__title">' . esc_html($title) . '</' . $heading_tag . '>';
        $html .= '</div>';
        $html .= '</a>';
        $html .= '</article>';

        return $html;
    }
}

if (!function_exists('laca_ed_template_cache_version')) {
    /**
     * Cache version token for `template` showcase queries (group `laca_ed`).
     */
    function laca_ed_template_cache_version(): int
    {
        $ver = wp_cache_get('template_cache_ver', 'laca_ed');
        if (false === $ver) {
            $ver = (int) get_option('laca_ed_template_cache_ver', 1);
            wp_cache_set('template_cache_ver', $ver, 'laca_ed');
        }
        return (int) $ver;
    }
}

if (!function_exists('laca_ed_flush_template_cache')) {
    /**
     * Invalidate editorial `template` showcase cache when a template post changes.
     */
    function laca_ed_flush_template_cache(int $post_id = 0): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if ($post_id > 0 && wp_is_post_revision($post_id)) {
            return;
        }
        $next = time();
        update_option('laca_ed_template_cache_ver', $next, false);
        wp_cache_set('template_cache_ver', $next, 'laca_ed');
    }
}
add_action('save_post_template', 'laca_ed_flush_template_cache', 20, 1);
add_action('deleted_post', static function (int $post_id): void {
    if (get_post_type($post_id) === 'template') {
        laca_ed_flush_template_cache($post_id);
    }
}, 20, 1);
add_action('trashed_post', static function (int $post_id): void {
    if (get_post_type($post_id) === 'template') {
        laca_ed_flush_template_cache($post_id);
    }
}, 20, 1);

if (!function_exists('laca_ed_term_in_branch')) {
    /**
     * Check whether a WP_Term matches `$root_slug` or descends from it.
     */
    function laca_ed_term_in_branch(\WP_Term $term, string $root_slug): bool
    {
        if ($term->slug === $root_slug) {
            return true;
        }

        $ancestor_ids = get_ancestors($term->term_id, $term->taxonomy, 'taxonomy');
        if (empty($ancestor_ids)) {
            return false;
        }

        foreach ($ancestor_ids as $ancestor_id) {
            $ancestor = get_term((int) $ancestor_id, $term->taxonomy);
            if ($ancestor instanceof \WP_Term && $ancestor->slug === $root_slug) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('laca_ed_post_in_branch')) {
    /**
     * Check whether a post belongs to `$root_slug` or any of its child terms.
     */
    function laca_ed_post_in_branch(int $post_id, string $root_slug): bool
    {
        if ($post_id <= 0) {
            return false;
        }

        $post_type = get_post_type($post_id);
        $taxonomy  = ($post_type === 'blog' && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';
        $terms     = get_the_terms($post_id, $taxonomy);

        if (!is_array($terms) || empty($terms)) {
            return false;
        }

        foreach ($terms as $term) {
            if ($term instanceof \WP_Term && laca_ed_term_in_branch($term, $root_slug)) {
                return true;
            }
        }

        return false;
    }
}

/**
 * Register editorial `is-style-lead` block style for `core/paragraph` (E7).
 */
add_action('init', static function (): void {
    if (function_exists('register_block_style')) {
        register_block_style('core/paragraph', [
            'name'  => 'lead',
            'label' => __('Đoạn mở đầu (Lead)', 'laca'),
        ]);
    }
});

if (!function_exists('laca_ed_pagination')) {
    /**
     * Render editorial chip-styled pagination using core `paginate_links()`.
     *
     * @param \WP_Query $query Query object.
     * @param int       $paged Current page number (>= 1).
     * @return string HTML markup.
     */
    function laca_ed_pagination(\WP_Query $query, int $paged = 1): string
    {
        if ($query->max_num_pages <= 1) {
            return '';
        }

        $big   = 999999999;
        $links = paginate_links([
            'base'      => str_replace((string) $big, '%#%', esc_url(get_pagenum_link($big))),
            'format'    => '?paged=%#%',
            'current'   => max(1, $paged),
            'total'     => (int) $query->max_num_pages,
            'mid_size'  => 2,
            'type'      => 'array',
            'prev_text' => esc_html__('← Trước', 'laca'),
            'next_text' => esc_html__('Sau →', 'laca'),
        ]);

        if (!is_array($links) || empty($links)) {
            return '';
        }

        $html = '<nav class="ed-pagination" aria-label="' . esc_attr__('Phân trang bài viết', 'laca') . '"><ul class="ed-pagination__list">';
        foreach ($links as $link) {
            $is_current = strpos($link, 'current') !== false;
            $is_dots    = strpos($link, 'dots') !== false;
            $li_class   = 'ed-pagination__item';
            if ($is_current) {
                $li_class .= ' is-active';
            } elseif ($is_dots) {
                $li_class .= ' is-dots';
            }
            $html .= '<li class="' . esc_attr($li_class) . '">' . $link . '</li>';
        }
        $html .= '</ul></nav>';

        return $html;
    }
}

/**
 * Ensure block CSS handles used programmatically by editorial journal archive templates are enqueued.
 */
add_action('wp_enqueue_scripts', static function (): void {
    if (!is_category() && !is_tax('blog_cat')) {
        return;
    }

    foreach ([
        'lacadev-block-page-intro-block',
        'lacadev-block-featured-post-block',
        'lacadev-block-post-feed-block',
        'lacadev-block-newsletter-block',
    ] as $handle) {
        if (wp_style_is($handle, 'registered')) {
            wp_enqueue_style($handle);
        }
    }
}, 25);

if (!function_exists('laca_ed_contact_url')) {
    /**
     * Resolve the Contact page URL dynamically (cached in group `laca_ed`,
     * invalidated on `save_post_page` / delete / trash / untrash).
     *
     * Fallback chain:
     * 1. Published page using `template-contact.php`.
     * 2. `mailto:` built from Theme Options `email` (obfuscated via `antispambot`).
     * 3. Empty string `''` (callers hide CTA buttons when empty to avoid 404 links).
     *
     * @return string Escapable URL or empty string.
     */
    function laca_ed_contact_url(): string
    {
        $cached = wp_cache_get('contact_url', 'laca_ed');
        if (is_string($cached)) {
            return $cached;
        }

        $contact_pages = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => 'theme/page_templates/template-contact.php',
            'number'     => 1,
        ]);

        if (empty($contact_pages)) {
            $contact_pages = get_pages([
                'meta_key'   => '_wp_page_template',
                'meta_value' => 'page_templates/template-contact.php',
                'number'     => 1,
            ]);
        }

        $url = '';
        if (!empty($contact_pages) && $contact_pages[0] instanceof \WP_Post) {
            $url = (string) get_permalink($contact_pages[0]->ID);
        } elseif (function_exists('getOption')) {
            $raw_email = sanitize_email((string) getOption('email'));
            if ($raw_email !== '' && is_email($raw_email)) {
                $url = 'mailto:' . antispambot($raw_email);
            }
        }

        wp_cache_set('contact_url', $url, 'laca_ed', 30 * MINUTE_IN_SECONDS);
        return $url;
    }

    $laca_ed_bust_contact_url = static function ($post_id): void {
        if (get_post_type((int) $post_id) === 'page') {
            wp_cache_delete('contact_url', 'laca_ed');
        }
    };
    add_action('save_post_page', $laca_ed_bust_contact_url);
    add_action('deleted_post', $laca_ed_bust_contact_url);
    add_action('trashed_post', $laca_ed_bust_contact_url);
    add_action('untrashed_post', $laca_ed_bust_contact_url);
}

if (!function_exists('laca_ed_logo_data')) {
    /**
     * Return light & dark logo image URLs and explicit intrinsic dimensions (height 44px)
     * to prevent CLS. Prefers theme option attachments if set, otherwise serves copied
     * SVGs from `dist/images/logo/` so browsers cache them as external <img> assets.
     *
     * @return array{light_url:string,dark_url:string,width:int,height:int}
     */
    function laca_ed_logo_data(): array
    {
        $logo_id = function_exists('laca_theme_option')
            ? absint(laca_theme_option('logo'))
            : (function_exists('carbon_get_theme_option') ? absint(carbon_get_theme_option('logo')) : 0);

        $logo_dark_id = function_exists('laca_theme_option')
            ? absint(laca_theme_option('logo_dark'))
            : (function_exists('carbon_get_theme_option') ? absint(carbon_get_theme_option('logo_dark')) : 0);

        $default_light = function_exists('lacaDistUrl') ? lacaDistUrl('images/logo/logo-horizontal-brush.svg') : '';
        $default_dark  = function_exists('lacaDistUrl') ? lacaDistUrl('images/logo/logo-horizontal-brush-dark.svg') : '';

        $light_url = $logo_id > 0 ? (string) wp_get_attachment_image_url($logo_id, 'full') : '';
        $dark_url  = $logo_dark_id > 0 ? (string) wp_get_attachment_image_url($logo_dark_id, 'full') : '';

        // Default SVG viewBox is 330x112 -> at height 44px, proportional width is 130px
        $width  = 130;
        $height = 44;

        if ($light_url !== '' && $logo_id > 0) {
            $meta = wp_get_attachment_metadata($logo_id);
            if (!empty($meta['width']) && !empty($meta['height']) && (int) $meta['height'] > 0) {
                $width = max(44, (int) round(44 * ((int) $meta['width'] / (int) $meta['height'])));
            }
        } else {
            $light_url = $default_light;
        }

        if ($dark_url === '') {
            $dark_url = $default_dark !== '' ? $default_dark : $light_url;
        }

        return [
            'light_url' => $light_url,
            'dark_url'  => $dark_url,
            'width'     => $width,
            'height'    => $height,
        ];
    }
}
