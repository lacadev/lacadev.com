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

if (!function_exists('laca_ed_calculate_reading_time_rendered')) {
    /**
     * Calculate reading time by rendering dynamic blocks (`do_blocks`) for a single post.
     * Used on `save_post` and on single-post self-view when post meta is missing/stale.
     */
    function laca_ed_calculate_reading_time_rendered(\WP_Post $post): int
    {
        $post_id     = (int) $post->ID;
        $raw_content = (string) $post->post_content;
        $rendered    = $raw_content;

        if (function_exists('do_blocks') && strpos($raw_content, '<!-- wp:') !== false) {
            $prev_post      = $GLOBALS['post'] ?? null;
            $need_swap_post = !($prev_post instanceof \WP_Post) || (int) $prev_post->ID !== $post_id;
            if ($need_swap_post) {
                $GLOBALS['post'] = $post;
            }
            try {
                $rendered = do_blocks($raw_content);
            } finally {
                if ($need_swap_post) {
                    $GLOBALS['post'] = $prev_post;
                }
            }
        }

        $content = strip_shortcodes($rendered);
        $content = wp_strip_all_tags($content);
        $words   = (int) preg_match_all('/\p{L}+/u', $content);

        return max(1, (int) ceil($words / 200));
    }
}

if (!function_exists('laca_ed_extract_block_attr_text')) {
    /**
     * Collect human-readable text strings from parsed block attributes without calling `do_blocks()`.
     *
     * @param mixed $value Parsed attribute value.
     * @param string $key  Attribute key name.
     */
    function laca_ed_extract_block_attr_text($value, string $key = ''): string
    {
        static $skip_keys = [
            'className' => true,
            'align'     => true,
            'anchor'    => true,
            'anchorId'  => true,
            'layout'    => true,
            'surface'   => true,
            'variant'   => true,
            'mode'      => true,
            'url'       => true,
            'href'      => true,
            'linkUrl'   => true,
            'imageUrl'  => true,
            'id'        => true,
            'imageId'   => true,
            'postId'    => true,
            'termSlug'  => true,
        ];

        if ($key !== '' && isset($skip_keys[$key])) {
            return '';
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || preg_match('#^https?://|^/#i', $trimmed)) {
                return '';
            }
            return ' ' . wp_strip_all_tags($trimmed);
        }

        if (is_array($value)) {
            $out = '';
            foreach ($value as $k => $item) {
                $out .= laca_ed_extract_block_attr_text($item, is_string($k) ? $k : '');
            }
            return $out;
        }

        return '';
    }
}

if (!function_exists('laca_ed_calculate_reading_time_fast')) {
    /**
     * Fast fallback reading-time estimate on raw `post_content` + block attributes (NO `do_blocks()`).
     * Used on archive/list cards when `_laca_reading_time` post meta has not been saved yet.
     */
    function laca_ed_calculate_reading_time_fast(string $raw_content): int
    {
        $text = wp_strip_all_tags(strip_shortcodes($raw_content));

        if (function_exists('parse_blocks') && strpos($raw_content, '<!-- wp:') !== false) {
            $blocks = parse_blocks($raw_content);
            $stack  = is_array($blocks) ? $blocks : [];
            while (!empty($stack)) {
                $block = array_shift($stack);
                if (!empty($block['attrs']) && is_array($block['attrs'])) {
                    $text .= laca_ed_extract_block_attr_text($block['attrs']);
                }
                if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                    foreach ($block['innerBlocks'] as $child) {
                        $stack[] = $child;
                    }
                }
            }
        }

        $words = (int) preg_match_all('/\p{L}+/u', $text);
        return max(1, (int) ceil($words / 200));
    }
}

if (!function_exists('laca_ed_update_reading_time_meta')) {
    /**
     * Recompute and persist `_laca_reading_time` + `_laca_reading_time_mod` on post save.
     */
    function laca_ed_update_reading_time_meta(int $post_id, \WP_Post $post): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        if ($post->post_status === 'auto-draft') {
            return;
        }

        $minutes = laca_ed_calculate_reading_time_rendered($post);
        $mod_gmt = (string) $post->post_modified_gmt;

        update_post_meta($post_id, '_laca_reading_time', $minutes);
        update_post_meta($post_id, '_laca_reading_time_mod', $mod_gmt);

        $cache_key = 'rt_v3_' . $post_id . '_' . (int) strtotime($mod_gmt);
        wp_cache_set($cache_key, $minutes, 'laca_ed', HOUR_IN_SECONDS);
    }
}
add_action('save_post_post', 'laca_ed_update_reading_time_meta', 25, 2);
add_action('save_post_blog', 'laca_ed_update_reading_time_meta', 25, 2);

if (!function_exists('laca_ed_reading_time')) {
    /**
     * Estimate reading time in minutes for a post (200 words/minute, Unicode-aware).
     *
     * Reads persisted `_laca_reading_time` post meta when `post_modified_gmt` matches.
     * Falls back to `do_blocks()` + meta write ONLY when viewing that post directly;
     * archive/card loops use the fast non-rendering estimator (never calls `do_blocks()`).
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

        $mod_gmt     = (string) $post->post_modified_gmt;
        $modified_ts = (int) strtotime($mod_gmt);
        $cache_key   = 'rt_v3_' . $post_id . '_' . $modified_ts;
        $cached      = wp_cache_get($cache_key, 'laca_ed');
        if (false !== $cached) {
            return (int) $cached;
        }

        $saved_min = (int) get_post_meta($post_id, '_laca_reading_time', true);
        $saved_mod = (string) get_post_meta($post_id, '_laca_reading_time_mod', true);
        if ($saved_min > 0 && $saved_mod === $mod_gmt) {
            wp_cache_set($cache_key, $saved_min, 'laca_ed', HOUR_IN_SECONDS);
            return $saved_min;
        }

        if ($post_id === (int) get_queried_object_id() && is_singular()) {
            $minutes = laca_ed_calculate_reading_time_rendered($post);
            update_post_meta($post_id, '_laca_reading_time', $minutes);
            update_post_meta($post_id, '_laca_reading_time_mod', $mod_gmt);
        } else {
            $minutes = laca_ed_calculate_reading_time_fast((string) $post->post_content);
        }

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
            'location'   => 'trip_location',
            'days'       => 'trip_days',
            'distance'   => 'trip_distance_km',
            'vehicle'    => 'trip_vehicle',
            'cost'       => 'trip_cost',
            'season'     => 'trip_season',
            'route'      => 'trip_route',
            'difficulty' => 'trip_difficulty',
            'map_url'    => 'trip_map_url',
            'gpx'        => 'trip_gpx',
        ];

        $result = [];
        foreach ($field_map as $key => $meta_name) {
            // Read directly via get_post_meta so update_meta_cache() eliminates Carbon Fields N+1 SQL queries.
            $raw = get_post_meta($post_id, '_' . $meta_name, true);
            $result[$key] = is_scalar($raw) ? sanitize_text_field(trim((string) $raw)) : '';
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

        return implode(' | ', $parts);
    }
}

if (!function_exists('laca_ed_date_format')) {
    /**
     * Return editorial display date format (translatable via context).
     *
     * VI default: "16 tháng 12, 2026"
     * EN translation: "F j, Y" -> "December 16, 2026"
     */
    function laca_ed_date_format(): string
    {
        /* translators: PHP date format for editorial cards and featured posts (e.g. "F j, Y" in English) */
        return _x('j \t\há\n\g n, Y', 'định dạng ngày editorial', 'laca');
    }
}

if (!function_exists('laca_ed_post_card')) {
    /**
     * Render a single editorial post card.
     *
     * Shared across journal-split, post-feed, featured-post, and related posts.
     *
     * @param int    $post_id Post ID.
     * @param string $variant Card variant: 'row' | 'compact' | 'photo' | 'photo-sm' | 'journey-row' | 'journey-tile' | 'journey-poster' | 'case-study'.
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

        $allowed_variants = ['row', 'list', 'text', 'compact', 'photo', 'photo-sm', 'journey-row', 'journey-tile', 'journey-poster', 'case-study'];
        if (!in_array($variant, $allowed_variants, true)) {
            $variant = 'row';
        }

        $heading_tag = isset($args['heading_tag']) && in_array($args['heading_tag'], ['h2', 'h3', 'h4'], true)
            ? $args['heading_tag']
            : 'h3';

        $permalink = get_permalink($post_id);
        $title     = get_the_title($post_id);

        if ($variant === 'case-study') {
            $image_size   = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'tablet';
            $is_priority  = !empty($args['priority']);
            $is_protected = post_password_required($post_id);
            $thumb_id     = (int) get_post_thumbnail_id($post_id);
            $cs_meta      = function_exists('laca_cs_meta') ? laca_cs_meta($post_id) : [];

            $eyebrow_line = '';
            $outcome      = '';
            $top_metric   = null;

            if (!$is_protected) {
                $primary_svc_id   = (int) ($cs_meta['primary_service'] ?? 0);
                $primary_svc_name = '';
                if (
                    !empty($args['service_title'])
                    && (!empty($args['service_id']) ? (int) $args['service_id'] === $primary_svc_id : true)
                ) {
                    $primary_svc_name = (string) $args['service_title'];
                } elseif ($primary_svc_id > 0 && function_exists('laca_cs_services_map')) {
                    $svc_map = laca_cs_services_map();
                    if (isset($svc_map[$primary_svc_id])) {
                        $primary_svc_name = (string) $svc_map[$primary_svc_id]['title'];
                    }
                }
                $cs_year = (string) ($cs_meta['year'] ?? '');

                $eyebrow_parts = array_filter([$primary_svc_name, $cs_year], static fn($v) => $v !== '');
                $eyebrow_line  = implode(' · ', $eyebrow_parts);

                $outcome = !empty($cs_meta['outcome'])
                    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $cs_meta['outcome'], $cs_meta) : (string) $cs_meta['outcome'])
                    : '';

                $top_metric = !empty($cs_meta['metrics'][0]) && is_array($cs_meta['metrics'][0])
                    ? $cs_meta['metrics'][0]
                    : null;
            }

            $display_title = function_exists('laca_cs_scrub_client')
                ? laca_cs_scrub_client($title, $cs_meta)
                : $title;

            $img_attrs = [
                'alt'             => '',
                'data-decorative' => '1',
                'loading'         => $is_priority ? 'eager' : 'lazy',
                'decoding'        => 'async',
            ];
            if ($is_priority) {
                $img_attrs['fetchpriority'] = 'high';
            }

            if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) {
                $cs_frame   = function_exists('laca_cs_media_frame') ? laca_cs_media_frame($post_id) : ['class' => '', 'style' => ''];
                $media_html = '<div class="ed-media ed-media--4x3 ed-card__media' . esc_attr($cs_frame['class']) . '"' . $cs_frame['style'] . '>'
                    . getResponsivePostThumbnail($post_id, $image_size, $img_attrs)
                    . '</div>';
            } else {
                $media_html = '<div class="ed-media ed-media--empty ed-media--4x3 ed-card__media" aria-hidden="true"></div>';
            }

            $html  = '<article class="ed-card ed-card--case-study">';
            $html .= $media_html;
            $html .= '<div class="ed-card__body">';
            if ($eyebrow_line !== '') {
                $html .= '<p class="ed-card__meta ed-eyebrow">' . esc_html($eyebrow_line) . '</p>';
            }
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($display_title) . '</a></' . $heading_tag . '>';
            if ($outcome !== '') {
                $html .= '<p class="ed-card__outcome">' . esc_html($outcome) . '</p>';
            }
            if (function_exists('laca_cs_headline_metric')) {
                $hm = laca_cs_headline_metric($post_id);
                if (!empty($hm['headline'])) {
                    $html .= '<div class="ed-card__metric">';
                    $html .= '<span class="ed-card__metric-val">' . esc_html($hm['headline']) . '</span>';
                    if (!empty($hm['label'])) {
                        $html .= '<span class="ed-card__metric-label">' . esc_html($hm['label']) . '</span>';
                    }
                    $html .= '</div>';
                }
            } elseif (is_array($top_metric)) {
                $m_after = function_exists('laca_cs_scrub_client')
                    ? laca_cs_scrub_client((string) $top_metric['after'], $cs_meta)
                    : (string) $top_metric['after'];
                $m_unit = function_exists('laca_cs_scrub_client')
                    ? laca_cs_scrub_client((string) $top_metric['unit'], $cs_meta)
                    : (string) $top_metric['unit'];
                $m_label = !empty($top_metric['label'])
                    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $top_metric['label'], $cs_meta) : (string) $top_metric['label'])
                    : '';
                $metric_val = function_exists('laca_cs_format_metric_value')
                    ? laca_cs_format_metric_value($m_after, $m_unit)
                    : trim($m_after . $m_unit);
                if ($metric_val !== '') {
                    $html .= '<div class="ed-card__metric">';
                    $html .= '<span class="ed-card__metric-val">' . esc_html($metric_val) . '</span>';
                    if ($m_label !== '') {
                        $html .= '<span class="ed-card__metric-label">' . esc_html($m_label) . '</span>';
                    }
                    $html .= '</div>';
                }
            }
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        $date_iso     = get_the_date('c', $post_id);
        $date_display = get_the_date(laca_ed_date_format(), $post_id);
        $reading_min  = laca_ed_reading_time($post_id);

        /* translators: %d: estimated reading time in minutes */
        $reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);

        $taxonomy = !empty($args['taxonomy'])
            ? sanitize_key((string) $args['taxonomy'])
            : ($post->post_type === 'blog' && taxonomy_exists('blog_cat') ? 'blog_cat' : 'category');

        $term_name = '';
        $is_til    = false;
        $terms     = get_the_terms($post_id, $taxonomy);
        if (is_array($terms) && !empty($terms)) {
            $first_term = reset($terms);
            if ($first_term instanceof \WP_Term) {
                $term_name = $first_term->name;
            }
            foreach ($terms as $t_item) {
                if ($t_item instanceof \WP_Term && $t_item->slug === 'til') {
                    $is_til = true;
                    break;
                }
            }
        }

        $meta_parts = array_filter([$term_name, $reading_label], static fn($v) => $v !== '');
        $meta_line  = implode(' | ', $meta_parts);

        // Optional series label ("‹Tên chuỗi› · Bài x/y") rendered before the card title (HUB-ORDER-SERIES-60).
        // Uses cached `laca_series_post_context()` (primed term cache + 12h transient, 0 extra queries per card).
        $series_badge_html = '';
        if ($post->post_type === 'post' && function_exists('laca_series_post_context')) {
            $s_ctx = laca_series_post_context($post_id);
            if (is_array($s_ctx) && !empty($s_ctx['term']) && $s_ctx['term'] instanceof \WP_Term) {
                /* translators: 1: series name, 2: current article number, 3: total published articles in series */
                $series_label      = sprintf(
                    __('%1$s · Bài %2$d/%3$d', 'laca'),
                    (string) $s_ctx['term']->name,
                    (int) $s_ctx['index'],
                    (int) $s_ctx['total']
                );
                $series_badge_html = '<p class="ed-card__series ed-meta">' . esc_html($series_label) . '</p>';
            }
        }

        if ($variant === 'list') {
            $excerpt   = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 22, '…');
            $thumb_id  = (int) get_post_thumbnail_id($post_id);
            $has_thumb = $thumb_id > 0 && function_exists('getResponsivePostThumbnail');

            $html  = '<article class="ed-card ed-card--list' . ($is_til ? ' ed-card--til' : '') . '">';
            $html .= '<div class="ed-card__body">';
            $html .= '<div class="ed-card__meta ed-meta">';
            if ($is_til) {
                $html .= '<span class="ed-card__badge-til">' . esc_html__('Til', 'laca') . '</span><span aria-hidden="true"> · </span>';
            } elseif ($term_name !== '') {
                $html .= '<span>' . esc_html($term_name) . '</span><span aria-hidden="true"> · </span>';
            }
            $html .= '<time datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';
            if ($reading_label !== '') {
                $html .= '<span aria-hidden="true"> · </span><span>' . esc_html($reading_label) . '</span>';
            }
            $html .= '</div>';
            $html .= $series_badge_html;
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if ($excerpt !== '') {
                $html .= '<p class="ed-card__excerpt">' . esc_html($excerpt) . '</p>';
            }
            $html .= '</div>';

            $html .= '<div class="ed-card__thumb" aria-hidden="true">';
            if ($has_thumb) {
                $html .= '<div class="ed-media ed-media--4x3 ed-card__media">'
                    . getResponsivePostThumbnail($post_id, 'mobile', [
                        'alt'             => '',
                        'data-decorative' => '1',
                        'loading'         => 'lazy',
                        'decoding'        => 'async',
                    ])
                    . '</div>';
            } else {
                $html .= '<div class="ed-media ed-media--empty ed-media--4x3 ed-card__media"></div>';
            }
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'text') {
            $excerpt    = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 24, '…');
            $short_date = get_the_date('d.m', $post_id);

            $html  = '<article class="ed-card ed-card--text">';
            $html .= '<time class="ed-card__date ed-meta" datetime="' . esc_attr($date_iso) . '">' . esc_html($short_date) . '</time>';
            $html .= '<div class="ed-card__body">';
            $html .= $series_badge_html;
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if ($excerpt !== '') {
                $html .= '<p class="ed-card__excerpt">' . esc_html($excerpt) . '</p>';
            }
            if ($term_name !== '') {
                $html .= '<span class="ed-card__cat ed-meta">' . esc_html($term_name) . '</span>';
            }
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'row') {
            $excerpt      = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 36, '…');
            $row_meta     = implode(' | ', array_filter([$term_name, $date_display, $reading_label], static fn($v) => $v !== ''));
            $thumb_id     = (int) get_post_thumbnail_id($post_id);
            $has_thumb    = $thumb_id > 0 && function_exists('getResponsivePostThumbnail');

            $html  = '<article class="ed-card ed-card--row">';
            $html .= '<header class="ed-card__row-head">';
            $html .= $series_badge_html;
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if ($row_meta !== '') {
                $html .= '<div class="ed-card__meta ed-meta">';
                if ($term_name !== '') {
                    $html .= '<span>' . esc_html($term_name) . '</span><span aria-hidden="true"> | </span>';
                }
                $html .= '<time datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';
                if ($reading_label !== '') {
                    $html .= '<span aria-hidden="true"> | </span><span>' . esc_html($reading_label) . '</span>';
                }
                $html .= '</div>';
            }
            $html .= '</header>';

            $html .= '<div class="ed-card__row-body">';
            $html .= '<a class="ed-card__thumb" href="' . esc_url($permalink) . '" tabindex="-1" aria-hidden="true">';
            if ($has_thumb) {
                $html .= '<div class="ed-media ed-media--1x1">'
                    . getResponsivePostThumbnail($post_id, 'tablet', [
                        'alt'             => '',
                        'data-decorative' => '1',
                        'loading'         => 'lazy',
                        'decoding'        => 'async',
                    ])
                    . '</div>';
            } else {
                $html .= '<div class="ed-media ed-media--empty ed-media--1x1"></div>';
            }
            $html .= '</a>';
            $html .= '<div class="ed-card__summary">';
            if ($excerpt !== '') {
                $html .= '<p class="ed-card__excerpt">' . esc_html($excerpt) . '</p>';
            }
            $html .= '<div class="ed-card__actions">';
            $html .= '<a class="ed-btn ed-btn--secondary ed-card__more" href="' . esc_url($permalink) . '">' . esc_html__('Đọc tiếp', 'laca') . '</a>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'compact') {
            if (!empty($args['meta']) && $args['meta'] === 'date') {
                $html  = '<article class="ed-card ed-card--compact ed-card--compact-date">';
                $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
                $html .= '<time class="ed-card__date ed-caption" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';
                $html .= '</article>';

                return $html;
            }

            $compact_meta = implode(' | ', array_filter([$term_name, $date_display], static fn($v) => $v !== ''));
            $html         = '<article class="ed-card ed-card--compact">';
            if ($compact_meta !== '') {
                $html .= '<div class="ed-card__meta ed-meta">' . esc_html($compact_meta) . '</div>';
            }
            $html .= $series_badge_html;
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if ($reading_label !== '') {
                $html .= '<div class="ed-card__reading ed-meta">' . esc_html($reading_label) . '</div>';
            }
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'journey-row') {
            $image_size = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'tablet';
            $thumb_id   = (int) get_post_thumbnail_id($post_id);
            $trip_meta  = laca_ed_trip_meta($post_id);
            $region_tag = function_exists('laca_journey_post_region_name')
                ? laca_journey_post_region_name($post_id, $taxonomy)
                : $term_name;
            $loc_label  = !empty($trip_meta['location']) ? (string) $trip_meta['location'] : $region_tag;
            $stats_html = function_exists('laca_journey_trip_stats_html')
                ? laca_journey_trip_stats_html($post_id, ['days', 'distance', 'season'], 'cells')
                : '';
            $excerpt    = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 28, '…');
            $index_num  = isset($args['index']) ? max(1, (int) $args['index']) : 0;
            $is_reverse = !empty($args['reverse']);

            if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) {
                $media_html = '<div class="ed-media ed-media--3x2 ed-card__media">'
                    . getResponsivePostThumbnail($post_id, $image_size, [
                        'alt'             => '',
                        'data-decorative' => '1',
                        'loading'         => 'lazy',
                        'decoding'        => 'async',
                    ])
                    . '</div>';
            } else {
                $media_html = '<div class="ed-media ed-media--empty ed-media--3x2 ed-card__media" aria-hidden="true"></div>';
            }

            $card_cls = 'ed-card ed-card--journey-row' . ($is_reverse ? ' ed-card--journey-row-reverse' : '');
            $html     = '<article class="' . esc_attr($card_cls) . '">';
            $html    .= $media_html;
            $html    .= '<div class="ed-card__body">';
            if ($index_num > 0 || $loc_label !== '') {
                $html .= '<div class="ed-card__row-meta">';
                if ($index_num > 0) {
                    $html .= '<span class="ed-card__index" aria-hidden="true">' . esc_html(sprintf('%02d', $index_num)) . '</span>';
                }
                if ($loc_label !== '') {
                    $html .= '<span class="ed-card__loc ed-eyebrow">' . esc_html($loc_label) . '</span>';
                }
                $html .= '</div>';
            }
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if ($excerpt !== '') {
                $html .= '<p class="ed-card__excerpt">' . esc_html($excerpt) . '</p>';
            }
            if ($stats_html !== '') {
                $html .= $stats_html;
            }
            if (!empty($trip_meta['route'])) {
                $html .= '<p class="ed-card__route">' . esc_html($trip_meta['route']) . '</p>';
            }
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'journey-poster') {
            $allowed_slots = ['hero', 'side', 'half', 'full'];
            $slot          = isset($args['slot']) && in_array($args['slot'], $allowed_slots, true)
                ? (string) $args['slot']
                : 'half';
            $image_size    = !empty($args['image_size'])
                ? sanitize_key((string) $args['image_size'])
                : ($slot === 'hero' || $slot === 'full' ? 'desktop' : 'tablet');
            $is_priority   = !empty($args['priority']);
            $thumb_id      = (int) get_post_thumbnail_id($post_id);
            $trip_meta     = laca_ed_trip_meta($post_id);
            $region_tag    = function_exists('laca_journey_post_region_name')
                ? laca_journey_post_region_name($post_id, $taxonomy)
                : $term_name;
            $loc_label     = !empty($trip_meta['location']) ? (string) $trip_meta['location'] : $region_tag;
            $km_num        = function_exists('laca_journey_distance_km')
                ? laca_journey_distance_km((string) ($trip_meta['distance'] ?? ''))
                : 0;

            $stamp_html = '';
            if ($km_num > 0) {
                $stamp_html = '<span class="ed-card__km-stamp">'
                    . '<span class="ed-card__km-num">' . esc_html(number_format_i18n($km_num)) . '</span>'
                    . '<span class="ed-card__km-unit">' . esc_html__('km', 'laca') . '</span>'
                    . '</span>';
            }

            $img_attrs = [
                'alt'             => '',
                'data-decorative' => '1',
                'loading'         => $is_priority ? 'eager' : 'lazy',
                'decoding'        => 'async',
            ];
            if ($is_priority) {
                $img_attrs['fetchpriority'] = 'high';
            }

            if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) {
                $media_html = '<div class="ed-media ed-card__media">'
                    . getResponsivePostThumbnail($post_id, $image_size, $img_attrs)
                    . $stamp_html
                    . '</div>';
            } else {
                $aria_attr  = $stamp_html === '' ? ' aria-hidden="true"' : '';
                $media_html = '<div class="ed-media ed-media--empty ed-card__media"' . $aria_attr . '>'
                    . $stamp_html
                    . '</div>';
            }

            $eyebrow_parts = array_filter([
                $loc_label,
                (string) ($trip_meta['days'] ?? ''),
                (string) ($trip_meta['season'] ?? ''),
            ], static fn($v) => trim($v) !== '');
            $eyebrow_text = implode(' · ', $eyebrow_parts);

            $card_cls = 'ed-card ed-card--journey-poster ed-card--poster-' . $slot;
            $html     = '<article class="' . esc_attr($card_cls) . '">';
            $html    .= $media_html;
            $html    .= '<div class="ed-card__body">';
            if ($eyebrow_text !== '') {
                $html .= '<p class="ed-card__meta ed-eyebrow">' . esc_html($eyebrow_text) . '</p>';
            }
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        if ($variant === 'journey-tile') {
            $image_size = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'tablet';
            $thumb_id   = (int) get_post_thumbnail_id($post_id);
            $region_tag = function_exists('laca_journey_post_region_name')
                ? laca_journey_post_region_name($post_id, $taxonomy)
                : $term_name;
            $trip_meta  = laca_ed_trip_meta($post_id);
            $stats_html = function_exists('laca_journey_trip_stats_html')
                ? laca_journey_trip_stats_html($post_id, ['days', 'distance', 'vehicle'], 'chips')
                : '';

            if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) {
                $media_inner = getResponsivePostThumbnail($post_id, $image_size, [
                    'alt'             => '',
                    'data-decorative' => '1',
                    'loading'         => 'lazy',
                    'decoding'        => 'async',
                ]);
                $media_html = '<div class="ed-media ed-media--4x3 ed-card__media">'
                    . $media_inner
                    . ($region_tag !== '' ? '<span class="ed-card__region-tag">' . esc_html($region_tag) . '</span>' : '')
                    . '</div>';
            } else {
                $aria_attr  = $region_tag === '' ? ' aria-hidden="true"' : '';
                $media_html = '<div class="ed-media ed-media--empty ed-media--4x3 ed-card__media"' . $aria_attr . '>'
                    . ($region_tag !== '' ? '<span class="ed-card__region-tag">' . esc_html($region_tag) . '</span>' : '')
                    . '</div>';
            }

            $html  = '<article class="ed-card ed-card--journey-tile">';
            $html .= $media_html;
            $html .= '<div class="ed-card__body">';
            if ($stats_html !== '') {
                $html .= $stats_html;
            }
            $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
            if (!empty($trip_meta['route'])) {
                $html .= '<p class="ed-card__route">' . esc_html($trip_meta['route']) . '</p>';
            }
            $html .= '</div>';
            $html .= '</article>';

            return $html;
        }

        // Photo variants: 'photo' (3:4 default, or 16:9 via $args['ratio']) and 'photo-sm' (4:3)
        if ($variant === 'photo-sm') {
            $ratio_key  = '4x3';
            $image_size = !empty($args['image_size']) ? sanitize_key((string) $args['image_size']) : 'mobile';
        } else {
            $allowed_ratios = ['1x1', '3x2', '3x4', '16x9', '4x3', '4x5', '16x10'];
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
                    'alt'             => '',
                    'data-decorative' => '1',
                    'loading'         => 'lazy',
                    'decoding'        => 'async',
                ])
                . '</div>';
        } else {
            $media_html = '<div class="ed-media ed-media--empty ' . esc_attr($ratio_class) . '" aria-hidden="true"></div>';
        }

        $trip_meta    = laca_ed_trip_meta($post_id);
        $place_or_cat = $trip_meta['location'] !== '' ? $trip_meta['location'] : $term_name;
        $photo_meta   = implode(' | ', array_filter([$place_or_cat, $date_display], static fn($v) => $v !== ''));

        $html  = '<article class="ed-card ed-card--' . esc_attr($variant) . '">';
        $html .= $media_html;
        $html .= '<div class="ed-card__body">';
        if ($photo_meta !== '') {
            $html .= '<div class="ed-card__meta ed-meta">' . esc_html($photo_meta) . '</div>';
        }
        $html .= $series_badge_html;
        $html .= '<' . $heading_tag . ' class="ed-card__title"><a class="ed-card__title-link" href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></' . $heading_tag . '>';
        $html .= '</div>';
        $html .= '</article>';

        return $html;
    }
}

if (!function_exists('laca_ed_social_icon')) {
    /**
     * Return inline monochrome 18px SVG icon for a whitelisted social network key.
     *
     * Supported keys: facebook, linkedin, instagram, tiktok, youtube.
     */
    function laca_ed_social_icon(string $key): string
    {
        static $paths = [
            'facebook'  => '<path d="M12 2C6.477 2 2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.879V14.89h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.989C18.343 21.129 22 16.99 22 12c0-5.523-4.477-10-10-10z"/>',
            'linkedin'  => '<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
            'instagram' => '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/>',
            'tiktok'    => '<path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>',
            'youtube'   => '<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>',
        ];

        $slug = sanitize_key($key);
        if (!isset($paths[$slug])) {
            return '';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">' . $paths[$slug] . '</svg>';
    }
}

if (!function_exists('laca_ed_author_avatar')) {
    /**
     * Render a 48px circular author avatar from `get_avatar()` with an uppercase
     * initial fallback on `--ed-paper-alt` (never falls back to site SVG logo).
     */
    function laca_ed_author_avatar(int $author_id, string $author_name, string $class = 'ed-author__avatar'): string
    {
        $trimmed = trim($author_name);
        $initial = $trimmed !== '' ? mb_strtoupper(mb_substr($trimmed, 0, 1)) : 'L';

        $avatar_url = $author_id > 0 ? (string) get_avatar_url($author_id, ['size' => 96, 'default' => '404']) : '';
        $is_svg_or_logo = $avatar_url === ''
            || (bool) preg_match('/\.svg(\?|$)/i', $avatar_url)
            || stripos($avatar_url, 'logo') !== false;

        $fallback_html = '<span class="' . esc_attr($class . ' ed-author-avatar-fallback') . '" aria-hidden="true">'
            . esc_html($initial)
            . '</span>';

        if ($is_svg_or_logo) {
            return $fallback_html;
        }

        $avatar_img = get_avatar($author_id, 96, '404', $author_name, [
            'class'      => $class . ' ed-author-avatar-img',
            'extra_attr' => 'width="48" height="48"',
        ]);

        if (!is_string($avatar_img) || trim($avatar_img) === '') {
            return $fallback_html;
        }

        return '<span class="ed-author-avatar-wrap">'
            . $fallback_html
            . $avatar_img
            . '</span>';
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

if (!function_exists('laca_ed_notebook_root')) {
    /**
     * Resolve the root WP_Term of one of the two editorial notebooks (`craft` | `journey`)
     * in the requested or current Polylang language, falling back to the VI root term.
     *
     * @param string      $key      Notebook key: 'craft' (ghi-chep-nghe) or 'journey' (hanh-trinh).
     * @param string      $taxonomy Taxonomy name (default 'category').
     * @param string|null $lang     Optional Polylang language slug; null uses current language.
     * @return \WP_Term|null
     */
    function laca_ed_notebook_root(string $key, string $taxonomy = 'category', ?string $lang = null): ?\WP_Term
    {
        static $cache = [];

        $slug_map = [
            'craft'   => 'ghi-chep-nghe',
            'journey' => 'hanh-trinh',
        ];
        if (!isset($slug_map[$key])) {
            return null;
        }

        $target_lang = $lang;
        if ($target_lang === null || $target_lang === '') {
            $target_lang = function_exists('pll_current_language')
                ? (string) pll_current_language('slug')
                : '';
        }

        $cache_key = $key . '|' . $taxonomy . '|' . $target_lang;
        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        // Look up VI root term without Polylang current-language filtering so EN requests still find it.
        $vi_terms = get_terms([
            'taxonomy'   => $taxonomy,
            'slug'       => $slug_map[$key],
            'hide_empty' => false,
            'number'     => 1,
            'lang'       => '',
        ]);

        $vi_term = (is_array($vi_terms) && !empty($vi_terms) && $vi_terms[0] instanceof \WP_Term)
            ? $vi_terms[0]
            : null;

        if (!$vi_term instanceof \WP_Term) {
            $cache[$cache_key] = null;
            return null;
        }

        $resolved = $vi_term;
        if ($target_lang !== '' && function_exists('pll_get_term')) {
            $tr_id = (int) pll_get_term((int) $vi_term->term_id, $target_lang);
            if ($tr_id > 0) {
                $tr_term = get_term($tr_id, $taxonomy);
                if ($tr_term instanceof \WP_Term) {
                    $resolved = $tr_term;
                }
            }
        }

        $cache[$cache_key] = $resolved;
        return $resolved;
    }
}

if (!function_exists('laca_ed_term_in_notebook')) {
    /**
     * Check whether a WP_Term is the root of notebook `$key` (in its own language) or a descendant of it.
     */
    function laca_ed_term_in_notebook(\WP_Term $term, string $key): bool
    {
        $term_lang = function_exists('pll_get_term_language')
            ? (string) pll_get_term_language((int) $term->term_id)
            : '';

        $root = laca_ed_notebook_root($key, $term->taxonomy, $term_lang !== '' ? $term_lang : null);
        if (!$root instanceof \WP_Term) {
            return false;
        }

        if ((int) $term->term_id === (int) $root->term_id) {
            return true;
        }

        $ancestor_ids = get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy');
        if (empty($ancestor_ids)) {
            return false;
        }

        return in_array((int) $root->term_id, array_map('intval', $ancestor_ids), true);
    }
}

if (!function_exists('laca_ed_feed_layout')) {
    /**
     * Resolve feed layout ('list' | 'grid' | 'text') for Blog hub or Craft notebook categories.
     *
     * - Craft term: walks term -> ancestors reading `crb_craft_layout`; first non-`inherit` wins; root `inherit` -> 'list'.
     * - No term / Blog hub / other archive: reads shared theme option `blog_archive_layout` -> 'list'.
     *
     * @param \WP_Term|null $term Current category term, or null for Blog hub.
     * @return string One of 'list', 'grid', 'text'.
     */
    function laca_ed_feed_layout(?\WP_Term $term = null): string
    {
        $allowed = ['list', 'grid', 'text'];

        if ($term instanceof \WP_Term && function_exists('laca_ed_term_in_notebook') && laca_ed_term_in_notebook($term, 'craft')) {
            $term_ids = array_merge([(int) $term->term_id], array_map('intval', get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy')));
            foreach ($term_ids as $tid) {
                $val = function_exists('carbon_get_term_meta')
                    ? (string) carbon_get_term_meta($tid, 'crb_craft_layout')
                    : (string) get_term_meta($tid, '_crb_craft_layout', true);
                $val = sanitize_key($val);
                if ($val !== '' && $val !== 'inherit' && in_array($val, $allowed, true)) {
                    return $val;
                }
            }
            return 'list';
        }

        $opt = function_exists('laca_theme_option')
            ? (string) laca_theme_option('blog_archive_layout', 'list')
            : (function_exists('carbon_get_theme_option') ? (string) carbon_get_theme_option('blog_archive_layout') : 'list');
        $opt = sanitize_key($opt);

        return in_array($opt, $allowed, true) ? $opt : 'list';
    }
}

if (!function_exists('laca_ed_is_notebook_root')) {
    /**
     * Return 'craft' or 'journey' if `$term` is the exact root term of that notebook in its language, else null.
     */
    function laca_ed_is_notebook_root(\WP_Term $term): ?string
    {
        $term_lang = function_exists('pll_get_term_language')
            ? (string) pll_get_term_language((int) $term->term_id)
            : '';

        foreach (['craft', 'journey'] as $key) {
            $root = laca_ed_notebook_root($key, $term->taxonomy, $term_lang !== '' ? $term_lang : null);
            if ($root instanceof \WP_Term && (int) $root->term_id === (int) $term->term_id) {
                return $key;
            }
        }

        return null;
    }
}

if (!function_exists('laca_ed_blog_page_id')) {
    /**
     * Resolve the `page_for_posts` page ID in the requested or current Polylang language.
     *
     * @param string|null $lang Optional Polylang language slug; null uses current language.
     * @return int Page ID or 0 when not configured / not translated for target language.
     */
    function laca_ed_blog_page_id(?string $lang = null): int
    {
        $base_id = (int) get_option('page_for_posts');
        if ($base_id <= 0) {
            return 0;
        }

        if (function_exists('pll_get_post')) {
            $target_lang = ($lang !== null && $lang !== '')
                ? $lang
                : (function_exists('pll_current_language') ? (string) pll_current_language('slug') : '');

            if ($target_lang !== '') {
                $tr_id = (int) pll_get_post($base_id, $target_lang);
                if ($tr_id > 0) {
                    return $tr_id;
                }
                // If on non-default language without a translation, do not link to VI page.
                $default_lang = function_exists('pll_default_language') ? (string) pll_default_language('slug') : '';
                if ($default_lang !== '' && $target_lang !== $default_lang) {
                    return 0;
                }
            }
        }

        return $base_id;
    }
}

if (!function_exists('laca_ed_notebook_tabs')) {
    /**
     * Build the shared 3-tab list for Blog hub & the 2 editorial notebooks:
     * [Blog page (when page_for_posts > 0), Craft notebook, Journey notebook].
     *
     * @param string $active_key Active tab key: 'blog' | 'craft' | 'journey' | ''.
     * @param string $taxonomy   Taxonomy name (default 'category').
     * @return array<int, array{key: string, label: string, href: string, active: bool}>
     */
    function laca_ed_notebook_tabs(string $active_key = '', string $taxonomy = 'category'): array
    {
        $tabs = [];

        $blog_id = laca_ed_blog_page_id();
        if ($blog_id > 0) {
            $blog_url   = get_permalink($blog_id);
            $blog_title = trim(wp_strip_all_tags((string) get_the_title($blog_id)));
            if (is_string($blog_url) && $blog_url !== '' && $blog_title !== '') {
                $tabs[] = [
                    'key'    => 'blog',
                    'label'  => $blog_title,
                    'href'   => $blog_url,
                    'active' => ($active_key === 'blog'),
                ];
            }
        }

        $craft_term = laca_ed_notebook_root('craft', $taxonomy);
        if ($craft_term instanceof \WP_Term) {
            $craft_link = get_term_link($craft_term);
            if (!is_wp_error($craft_link)) {
                $tabs[] = [
                    'key'    => 'craft',
                    'label'  => (string) $craft_term->name,
                    'href'   => (string) $craft_link,
                    'active' => ($active_key === 'craft'),
                ];
            }
        }

        $journey_term = laca_ed_notebook_root('journey', $taxonomy);
        if ($journey_term instanceof \WP_Term) {
            $journey_link = get_term_link($journey_term);
            if (!is_wp_error($journey_link)) {
                $tabs[] = [
                    'key'    => 'journey',
                    'label'  => (string) $journey_term->name,
                    'href'   => (string) $journey_link,
                    'active' => ($active_key === 'journey'),
                ];
            }
        }

        return $tabs;
    }
}

if (!function_exists('laca_ed_branch_term_count')) {
    /**
     * Count published posts in a notebook root term + its descendants using WP term counts (0 post queries).
     *
     * @param \WP_Term $root Root term.
     * @return int
     */
    function laca_ed_branch_term_count(\WP_Term $root): int
    {
        $total = (int) $root->count;
        $children = get_terms([
            'taxonomy'   => $root->taxonomy,
            'child_of'   => (int) $root->term_id,
            'hide_empty' => false,
        ]);
        if (is_array($children)) {
            foreach ($children as $child) {
                if ($child instanceof \WP_Term) {
                    $total += (int) $child->count;
                }
            }
        }
        return $total;
    }
}

if (!function_exists('laca_ed_post_in_notebook')) {
    /**
     * Check whether a post belongs to notebook `$key` ('craft' | 'journey') in any language.
     */
    function laca_ed_post_in_notebook(int $post_id, string $key): bool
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
            if ($term instanceof \WP_Term && laca_ed_term_in_notebook($term, $key)) {
                return true;
            }
        }

        return false;
    }
}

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
     * @param \WP_Query $query      Query object.
     * @param int       $paged      Current page number (>= 1).
     * @param string    $aria_label Optional custom nav aria-label (defaults to "Phân trang").
     * @return string HTML markup.
     */
    function laca_ed_pagination(\WP_Query $query, int $paged = 1, string $aria_label = ''): string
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

        $nav_label = $aria_label !== '' ? $aria_label : __('Phân trang', 'laca');
        $html      = '<nav class="ed-pagination" aria-label="' . esc_attr($nav_label) . '"><ul class="ed-pagination__list">';
        foreach ($links as $link) {
            $is_current = strpos($link, 'current') !== false;
            $is_dots    = strpos($link, 'dots') !== false;
            $li_class   = 'ed-pagination__item';
            if ($is_current) {
                $li_class .= ' is-active';
            } elseif ($is_dots) {
                $li_class .= ' is-dots';
            }
            if (strpos($link, '<a ') !== false) {
                $link = (string) preg_replace('/<a\s+/i', '<a data-ed-nav="page" ', $link, 1);
            }
            $html .= '<li class="' . esc_attr($li_class) . '">' . $link . '</li>';
        }
        $html .= '</ul></nav>';

        return $html;
    }
}

/**
 * Enrich breadcrumbs on editorial journal sub-categories and template categories (C13).
 *
 * Runs on `laca_seo/frontend/breadcrumb/items` so both HTML breadcrumbs and JSON-LD
 * BreadcrumbList schema receive identical, ordered crumbs.
 */
add_filter('laca_seo/frontend/breadcrumb/items', static function (array $crumbs): array {
    if (empty($crumbs)) {
        return $crumbs;
    }

    $normalize_url = static function (string $url): string {
        return untrailingslashit(trim($url));
    };

    // 1. Journal sub-categories under `ghi-chep-nghe` or `hanh-trinh`: insert parent crumb(s).
    if (is_category() || is_tax('blog_cat')) {
        $term = get_queried_object();
        if (
            $term instanceof \WP_Term
            && (int) $term->parent > 0
            && function_exists('laca_ed_term_in_notebook')
            && (laca_ed_term_in_notebook($term, 'craft') || laca_ed_term_in_notebook($term, 'journey'))
        ) {
            $ancestor_ids = array_reverse(get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy'));
            if (!empty($ancestor_ids)) {
                $existing_urls  = [];
                $existing_names = [];
                foreach ($crumbs as $crumb) {
                    if (!empty($crumb[1])) {
                        $existing_urls[$normalize_url((string) $crumb[1])] = true;
                    }
                    if (!empty($crumb[0])) {
                        $existing_names[(string) $crumb[0]] = true;
                    }
                }

                $to_insert = [];
                foreach ($ancestor_ids as $aid) {
                    $ancestor = get_term((int) $aid, $term->taxonomy);
                    if (!$ancestor instanceof \WP_Term) {
                        continue;
                    }
                    $link = get_term_link($ancestor);
                    if (is_wp_error($link) || !is_string($link)) {
                        continue;
                    }
                    $norm = $normalize_url($link);
                    if (isset($existing_urls[$norm]) || isset($existing_names[$ancestor->name])) {
                        continue;
                    }
                    $to_insert[] = [
                        $ancestor->name,
                        $link,
                        'hide_in_schema' => false,
                    ];
                }

                if (!empty($to_insert)) {
                    $term_link = get_term_link($term);
                    $term_norm = is_string($term_link) ? $normalize_url($term_link) : '';
                    $insert_at = max(0, count($crumbs) - 1);
                    foreach ($crumbs as $idx => $crumb) {
                        if ($term_norm !== '' && !empty($crumb[1]) && $normalize_url((string) $crumb[1]) === $term_norm) {
                            $insert_at = (int) $idx;
                            break;
                        }
                    }
                    array_splice($crumbs, $insert_at, 0, $to_insert);
                }
            }
        }
        return $crumbs;
    }

    // 2. Template category archive (`template_cat`): replace taxonomy label crumb with
    //    "Giao diện mẫu" linked to the `template` CPT archive.
    if (is_tax('template_cat')) {
        $archive_link = (string) get_post_type_archive_link('template');
        if ($archive_link === '') {
            return $crumbs;
        }

        $archive_crumb = [
            __('Giao diện mẫu', 'laca'),
            $archive_link,
            'hide_in_schema' => false,
        ];
        $archive_norm  = $normalize_url($archive_link);

        foreach ($crumbs as $crumb) {
            if (!empty($crumb[1]) && $normalize_url((string) $crumb[1]) === $archive_norm) {
                return $crumbs;
            }
        }

        $taxonomy  = get_taxonomy('template_cat');
        $tax_label = ($taxonomy && !empty($taxonomy->labels->name)) ? (string) $taxonomy->labels->name : '';
        $replaced  = false;

        foreach ($crumbs as $idx => $crumb) {
            $is_empty_link = empty($crumb[1]);
            $matches_tax   = $tax_label !== '' && isset($crumb[0]) && (string) $crumb[0] === $tax_label;
            if ($is_empty_link && $matches_tax) {
                $crumbs[$idx] = $archive_crumb;
                $replaced     = true;
                break;
            }
        }

        if (!$replaced) {
            $term      = get_queried_object();
            $term_link = ($term instanceof \WP_Term) ? get_term_link($term) : '';
            $term_norm = is_string($term_link) ? $normalize_url($term_link) : '';
            $insert_at = min(1, count($crumbs));
            foreach ($crumbs as $idx => $crumb) {
                if ($term_norm !== '' && !empty($crumb[1]) && $normalize_url((string) $crumb[1]) === $term_norm) {
                    $insert_at = (int) $idx;
                    break;
                }
            }
            array_splice($crumbs, $insert_at, 0, [$archive_crumb]);
        }
    }

    return $crumbs;
}, 20);

/**
 * Ensure above-the-fold editorial block CSS loads in <head> (prevents footer-CSS CLS)
 * and programmatically rendered archive block CSS handles are enqueued.
 */
add_action('wp_enqueue_scripts', static function (): void {
    if (is_singular() && function_exists('has_block')) {
        $post_id = (int) get_queried_object_id();
        if ($post_id > 0) {
            foreach ([
                'lacadev/hero-editorial-block' => 'lacadev-block-hero-editorial-block',
                'lacadev/page-intro-block'     => 'lacadev-block-page-intro-block',
            ] as $block_name => $handle) {
                if (has_block($block_name, $post_id) && wp_style_is($handle, 'registered')) {
                    wp_enqueue_style($handle);
                }
            }
        }
        return;
    }

    if (is_post_type_archive('template') || is_tax('template_cat')) {
        if (wp_style_is('lacadev-block-page-intro-block', 'registered')) {
            wp_enqueue_style('lacadev-block-page-intro-block');
        }
        return;
    }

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

if (!function_exists('laca_cs_hex_is_light')) {
    /**
     * Check whether a sanitized 3- or 6-digit hex color is light enough for multiply blending.
     * Uses linear relative luminance (0.2126*R + 0.7152*G + 0.0722*B) on 0..1 channels.
     */
    function laca_cs_hex_is_light(string $hex): bool
    {
        $h = ltrim(trim($hex), '#');
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        if (strlen($h) !== 6 || !ctype_xdigit($h)) {
            return true;
        }

        $r = hexdec(substr($h, 0, 2)) / 255.0;
        $g = hexdec(substr($h, 2, 2)) / 255.0;
        $b = hexdec(substr($h, 4, 2)) / 255.0;

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) >= 0.6;
    }
}

if (!function_exists('laca_cs_media_frame')) {
    /**
     * Build extra class and inline style attributes for a `case_study` thumbnail frame.
     * Always applies `.ed-media--framed` for case studies; adds `.ed-media--logo`, optional
     * `--ed-media-bg`, and `.ed-media--logo-blend` (for default or light custom backgrounds)
     * when `cs_thumb_style` is set to `logo`.
     *
     * @param int $post_id Case study post ID.
     * @return array{class:string,style:string}
     */
    function laca_cs_media_frame(int $post_id): array
    {
        if ($post_id <= 0) {
            return ['class' => ' ed-media--framed', 'style' => ''];
        }

        $raw_style = function_exists('carbon_get_post_meta')
            ? carbon_get_post_meta($post_id, 'cs_thumb_style')
            : '';
        if (!is_string($raw_style) || $raw_style === '') {
            $raw_style = (string) get_post_meta($post_id, '_cs_thumb_style', true);
        }
        $thumb_style = in_array($raw_style, ['photo', 'logo'], true) ? $raw_style : 'photo';

        $class = ' ed-media--framed';
        $style = '';

        if ($thumb_style === 'logo') {
            $class .= ' ed-media--logo';

            $raw_bg = function_exists('carbon_get_post_meta')
                ? carbon_get_post_meta($post_id, 'cs_thumb_bg')
                : '';
            if (!is_string($raw_bg) || $raw_bg === '') {
                $raw_bg = (string) get_post_meta($post_id, '_cs_thumb_bg', true);
            }
            $hex = sanitize_hex_color(trim($raw_bg));
            if (is_string($hex) && $hex !== '') {
                $style = ' style="' . esc_attr('--ed-media-bg:' . $hex) . '"';
                if (laca_cs_hex_is_light($hex)) {
                    $class .= ' ed-media--logo-blend';
                }
            } else {
                $class .= ' ed-media--logo-blend';
            }
        }

        return [
            'class' => $class,
            'style' => $style,
        ];
    }
}
