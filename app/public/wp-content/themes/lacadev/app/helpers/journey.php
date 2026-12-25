<?php
/**
 * Journey Archive Helpers
 *
 * Shared data, layout resolution, aggregate statistics, term covers,
 * navigation terms, and trip stat markup for the Hành trình archive branch.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_journey_cache_version')) {
    /**
     * Cache version token for journey archive summaries (group `laca_journey`).
     */
    function laca_journey_cache_version(): int
    {
        $ver = wp_cache_get('journey_cache_ver', 'laca_journey');
        if (false === $ver) {
            $ver = (int) get_option('laca_journey_cache_ver', 1);
            wp_cache_set('journey_cache_ver', $ver, 'laca_journey');
        }
        return (int) $ver;
    }
}

if (!function_exists('laca_journey_flush_cache')) {
    /**
     * Bump cache version token to invalidate all cached journey stats/covers/nav items.
     */
    function laca_journey_flush_cache(): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        $next = (int) laca_journey_cache_version() + 1;
        update_option('laca_journey_cache_ver', $next, false);
        wp_cache_set('journey_cache_ver', $next, 'laca_journey');
    }
}

add_action('save_post_post', static function (int $post_id): void {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    laca_journey_flush_cache();
}, 25, 1);

add_action('save_post_blog', static function (int $post_id): void {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    laca_journey_flush_cache();
}, 25, 1);

add_action('deleted_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'post' || $pt === 'blog') {
        laca_journey_flush_cache();
    }
}, 25, 1);

add_action('trashed_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'post' || $pt === 'blog') {
        laca_journey_flush_cache();
    }
}, 25, 1);

add_action('untrashed_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'post' || $pt === 'blog') {
        laca_journey_flush_cache();
    }
}, 25, 1);

add_action('set_object_terms', static function ($object_id, $terms, $tt_ids, string $taxonomy): void {
    if ($taxonomy === 'category' || $taxonomy === 'blog_cat') {
        laca_journey_flush_cache();
    }
}, 25, 4);

add_action('edited_category', 'laca_journey_flush_cache', 25);
add_action('created_category', 'laca_journey_flush_cache', 25);
add_action('delete_category', 'laca_journey_flush_cache', 25);
add_action('edited_blog_cat', 'laca_journey_flush_cache', 25);
add_action('created_blog_cat', 'laca_journey_flush_cache', 25);
add_action('delete_blog_cat', 'laca_journey_flush_cache', 25);

if (!function_exists('laca_journey_read_term_meta')) {
    /**
     * Read Carbon Fields term meta safely with raw meta fallback.
     *
     * @param int    $term_id Term ID.
     * @param string $key     Field name (without leading underscore).
     * @return string
     */
    function laca_journey_read_term_meta(int $term_id, string $key): string
    {
        if ($term_id <= 0) {
            return '';
        }

        // Read directly via get_term_meta so update_termmeta_cache() eliminates Carbon Fields N+1 SQL queries.
        $raw = get_term_meta($term_id, '_' . $key, true);
        if (is_scalar($raw) && $raw !== '') {
            return sanitize_text_field(trim((string) $raw));
        }

        return '';
    }
}

if (!function_exists('laca_journey_layout')) {
    /**
     * Resolve effective journey archive layout for a term (strictly whitelisted).
     *
     * Resolution order:
     * 1. Own `crb_journey_layout` if set to notebook | regions | poster.
     * 2. Walk up ancestors (nearest first) until reaching `hanh-trinh`.
     * 3. Default if still empty/inherit: root `hanh-trinh` -> `regions` (B),
     *    descendant terms -> `notebook` (A).
     *
     * @param \WP_Term $term Target category/blog_cat term.
     * @return string One of 'notebook', 'regions', 'poster'.
     */
    function laca_journey_layout(\WP_Term $term): string
    {
        $allowed = ['notebook', 'regions', 'poster'];

        $own = laca_journey_read_term_meta((int) $term->term_id, 'crb_journey_layout');
        if (in_array($own, $allowed, true)) {
            return $own;
        }

        $term_lang    = function_exists('pll_get_term_language') ? (string) pll_get_term_language((int) $term->term_id) : '';
        $journey_root = function_exists('laca_ed_notebook_root')
            ? laca_ed_notebook_root('journey', $term->taxonomy, $term_lang !== '' ? $term_lang : null)
            : null;
        $is_root = ($journey_root instanceof \WP_Term)
            ? ((int) $term->term_id === (int) $journey_root->term_id)
            : ($term->slug === 'hanh-trinh');

        if (!$is_root) {
            $ancestor_ids = get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy');
            foreach ($ancestor_ids as $ancestor_id) {
                $ancestor = get_term((int) $ancestor_id, $term->taxonomy);
                if (!$ancestor instanceof \WP_Term) {
                    continue;
                }
                $anc_val = laca_journey_read_term_meta((int) $ancestor->term_id, 'crb_journey_layout');
                if (in_array($anc_val, $allowed, true)) {
                    return $anc_val;
                }
                $anc_is_root = ($journey_root instanceof \WP_Term)
                    ? ((int) $ancestor->term_id === (int) $journey_root->term_id)
                    : ($ancestor->slug === 'hanh-trinh');
                if ($anc_is_root) {
                    break;
                }
            }
        }

        return $is_root ? 'regions' : 'notebook';
    }
}

if (!function_exists('laca_journey_days')) {
    /**
     * Extract the first integer day count from free-text duration (e.g. "4 ngày 3 đêm" -> 4).
     */
    function laca_journey_days(string $raw): int
    {
        $clean = sanitize_text_field(trim($raw));
        if ($clean === '') {
            return 0;
        }
        if (preg_match('/(\d+)/', $clean, $matches)) {
            return max(0, (int) $matches[1]);
        }
        return 0;
    }
}

if (!function_exists('laca_journey_distance_km')) {
    /**
     * Parse numeric kilometers from a sanitized trip distance string.
     */
    function laca_journey_distance_km(string $raw): int
    {
        $clean = sanitize_text_field(trim($raw));
        if ($clean === '') {
            return 0;
        }

        // Handle thousand-grouped numbers like "1.250" or "1,250"
        if (preg_match('/\b(\d{1,3}(?:[.,]\d{3})+)\b/', $clean, $m)) {
            return max(0, (int) str_replace(['.', ','], '', $m[1]));
        }

        // Handle plain integer or decimal numbers like "445" or "445.5 km"
        if (preg_match('/(\d+(?:[.,]\d{1,2})?)/', $clean, $m)) {
            return max(0, (int) round((float) str_replace(',', '.', $m[1])));
        }

        return 0;
    }
}

if (!function_exists('laca_journey_term_summary')) {
    /**
     * Compute and cache aggregate stats + cover fallback + top locations for a term (and descendants).
     *
     * Uses 1 lightweight ID query (`fields => ids`, `no_found_rows => true`,
     * `update_post_term_cache => false`) + 1 `update_meta_cache('post', $ids)` call.
     *
     * @param \WP_Term $term Term object.
     * @return array{
     *     trips: int,
     *     km: int,
     *     days: int,
     *     latest_thumb_id: int,
     *     locations: string[]
     * }
     */
    function laca_journey_term_summary(\WP_Term $term): array
    {
        $ver       = laca_journey_cache_version();
        $cache_key = 'summary_' . (int) $term->term_id . '_' . sanitize_key($term->taxonomy) . '_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_journey');
        if (is_array($cached)) {
            return $cached;
        }

        $trans_key = 'laca_js_' . (int) $term->term_id . '_' . $ver;
        $trans     = get_transient($trans_key);
        if (is_array($trans)) {
            wp_cache_set($cache_key, $trans, 'laca_journey', HOUR_IN_SECONDS);
            return $trans;
        }

        $post_type = ($term->taxonomy === 'blog_cat' && post_type_exists('blog')) ? 'blog' : 'post';

        $q = new \WP_Query([
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'update_post_meta_cache' => false,
            'ignore_sticky_posts'    => true,
            'tax_query'              => [[
                'taxonomy'         => $term->taxonomy,
                'field'            => 'term_id',
                'terms'            => [(int) $term->term_id],
                'include_children' => true,
            ]],
        ]);

        $ids = is_array($q->posts) ? array_map('intval', $q->posts) : [];

        $summary = [
            'trips'           => count($ids),
            'km'              => 0,
            'days'            => 0,
            'latest_thumb_id' => 0,
            'locations'       => [],
        ];

        if (!empty($ids)) {
            update_meta_cache('post', $ids);

            $seen_locations = [];
            foreach ($ids as $pid) {
                if ($summary['latest_thumb_id'] === 0) {
                    $tid = (int) get_post_thumbnail_id($pid);
                    if ($tid > 0) {
                        $summary['latest_thumb_id'] = $tid;
                    }
                }

                $meta = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($pid) : [];
                if (!empty($meta['distance'])) {
                    $summary['km'] += laca_journey_distance_km((string) $meta['distance']);
                }
                if (!empty($meta['days'])) {
                    $summary['days'] += laca_journey_days((string) $meta['days']);
                }
                if (!empty($meta['location']) && count($summary['locations']) < 2) {
                    $loc     = (string) $meta['location'];
                    $loc_key = function_exists('mb_strtolower') ? mb_strtolower($loc, 'UTF-8') : strtolower($loc);
                    if (!isset($seen_locations[$loc_key])) {
                        $seen_locations[$loc_key] = true;
                        $summary['locations'][]   = $loc;
                    }
                }
            }
        }

        wp_cache_set($cache_key, $summary, 'laca_journey', HOUR_IN_SECONDS);
        set_transient($trans_key, $summary, 6 * HOUR_IN_SECONDS);

        return $summary;
    }
}

if (!function_exists('laca_journey_term_stats')) {
    /**
     * Return aggregate stats (`trips`, `km`, `days`) for a term and all its descendants.
     *
     * @param \WP_Term $term Term object.
     * @return array{trips: int, km: int, days: int}
     */
    function laca_journey_term_stats(\WP_Term $term): array
    {
        $summary = laca_journey_term_summary($term);
        return [
            'trips' => (int) $summary['trips'],
            'km'    => (int) $summary['km'],
            'days'  => (int) $summary['days'],
        ];
    }
}

if (!function_exists('laca_journey_term_gallery_ids')) {
    /**
     * Read and cache up to 5 image attachment IDs from `crb_journey_gallery` (Carbon Fields media_gallery).
     *
     * Uses `carbon_get_term_meta()` (media_gallery stores multi-key rows in termmeta),
     * filters valid image attachments, and caches with the shared `laca_journey_cache_version()`.
     *
     * @param \WP_Term $term Term object.
     * @return int[] Up to 5 valid image attachment IDs in admin-defined order.
     */
    function laca_journey_term_gallery_ids(\WP_Term $term): array
    {
        $ver       = laca_journey_cache_version();
        $cache_key = 'gallery_' . (int) $term->term_id . '_' . sanitize_key($term->taxonomy) . '_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_journey');
        if (is_array($cached)) {
            return $cached;
        }

        $trans_key = 'laca_jg_' . (int) $term->term_id . '_' . $ver;
        $trans     = get_transient($trans_key);
        if (is_array($trans)) {
            wp_cache_set($cache_key, $trans, 'laca_journey', HOUR_IN_SECONDS);
            return $trans;
        }

        $ids = [];
        if (function_exists('carbon_get_term_meta')) {
            $raw = carbon_get_term_meta((int) $term->term_id, 'crb_journey_gallery');
            if (is_array($raw) && !empty($raw)) {
                $candidates = array_values(array_unique(array_filter(array_map('absint', $raw))));
                if (!empty($candidates)) {
                    _prime_post_caches($candidates, false, true);
                    foreach ($candidates as $aid) {
                        if ($aid > 0 && wp_attachment_is_image($aid)) {
                            $ids[] = $aid;
                            if (count($ids) >= 5) {
                                break;
                            }
                        }
                    }
                }
            }
        }

        wp_cache_set($cache_key, $ids, 'laca_journey', HOUR_IN_SECONDS);
        set_transient($trans_key, $ids, 6 * HOUR_IN_SECONDS);

        return $ids;
    }
}

if (!function_exists('laca_journey_term_cover_id')) {
    /**
     * Resolve cover attachment ID for a journey term:
     * 1. `crb_journey_cover`
     * 2. First image of `crb_journey_gallery`
     * 3. Latest post featured thumbnail in the term (or descendants)
     */
    function laca_journey_term_cover_id(\WP_Term $term): int
    {
        $meta_id = (int) laca_journey_read_term_meta((int) $term->term_id, 'crb_journey_cover');
        if ($meta_id > 0) {
            return $meta_id;
        }

        $gallery_ids = laca_journey_term_gallery_ids($term);
        if (!empty($gallery_ids)) {
            return (int) $gallery_ids[0];
        }

        $summary = laca_journey_term_summary($term);
        return (int) $summary['latest_thumb_id'];
    }
}

if (!function_exists('laca_journey_term_cover')) {
    /**
     * Render responsive cover image HTML for a journey term.
     *
     * Uses `crb_journey_cover` term meta if set; otherwise falls back to the
     * featured image of the latest published post in the term (or descendants).
     * Returns empty string when neither exists (never outputs a default site logo).
     *
     * @param \WP_Term $term Term object.
     * @param string   $size Theme responsive image size ('mobile' | 'tablet' | 'desktop' | 'large').
     * @param array    $attr Optional image attributes override.
     * @return string HTML markup or empty string.
     */
    function laca_journey_term_cover(\WP_Term $term, string $size = 'mobile', array $attr = []): string
    {
        $attachment_id = laca_journey_term_cover_id($term);
        if ($attachment_id <= 0) {
            return '';
        }

        $merged_attr = array_merge([
            'alt'             => '',
            'data-decorative' => '1',
            'loading'         => 'lazy',
            'decoding'        => 'async',
        ], $attr);

        if (function_exists('getResponsiveImage')) {
            return (string) getResponsiveImage($attachment_id, $size, $merged_attr);
        }

        return (string) wp_get_attachment_image($attachment_id, $size, false, $merged_attr);
    }
}

if (!function_exists('laca_journey_nav_terms')) {
    /**
     * Build navigation items for journey filter chips and region list.
     *
     * - If `$term` has direct children: returns its direct children.
     * - If `$term` is a leaf (no children) and has a parent: returns its siblings
     *   (children of parent) with `active => true` on `$term`.
     * - Sorted by `crb_journey_order` numeric ASC (empty last), then term name ASC.
     * - Includes total post count (term + descendants), up to 2 recent locations,
     *   and preloaded cover attachment IDs.
     *
     * @param \WP_Term $term Current term.
     * @return array<int, array{
     *     term: \WP_Term,
     *     term_id: int,
     *     name: string,
     *     slug: string,
     *     url: string,
     *     count: int,
     *     active: bool,
     *     locations: string[],
     *     cover_id: int,
     *     order: ?int
     * }>
     */
    function laca_journey_nav_terms(\WP_Term $term): array
    {
        $ver       = laca_journey_cache_version();
        $cache_key = 'nav_' . (int) $term->term_id . '_' . sanitize_key($term->taxonomy) . '_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_journey');
        if (is_array($cached)) {
            return $cached;
        }

        $children = get_terms([
            'taxonomy'   => $term->taxonomy,
            'parent'     => (int) $term->term_id,
            'hide_empty' => false,
        ]);

        if (is_wp_error($children) || !is_array($children)) {
            $children = [];
        }

        $target_terms = $children;
        if (empty($target_terms) && (int) $term->parent > 0) {
            $siblings = get_terms([
                'taxonomy'   => $term->taxonomy,
                'parent'     => (int) $term->parent,
                'hide_empty' => false,
            ]);
            if (!is_wp_error($siblings) && is_array($siblings)) {
                $target_terms = $siblings;
            }
        }

        if (empty($target_terms)) {
            wp_cache_set($cache_key, [], 'laca_journey', HOUR_IN_SECONDS);
            return [];
        }

        $term_ids = array_map(static fn(\WP_Term $t): int => (int) $t->term_id, $target_terms);
        update_termmeta_cache($term_ids);

        $items     = [];
        $cover_ids = [];

        foreach ($target_terms as $item_term) {
            if (!$item_term instanceof \WP_Term) {
                continue;
            }
            $link = get_term_link($item_term);
            if (is_wp_error($link) || !is_string($link)) {
                continue;
            }

            $raw_order = laca_journey_read_term_meta((int) $item_term->term_id, 'crb_journey_order');
            $order_val = ($raw_order !== '' && is_numeric($raw_order)) ? (int) $raw_order : null;

            $summary  = laca_journey_term_summary($item_term);
            $cover_id = laca_journey_term_cover_id($item_term);
            if ($cover_id > 0) {
                $cover_ids[] = $cover_id;
            }

            $items[] = [
                'term'      => $item_term,
                'term_id'   => (int) $item_term->term_id,
                'name'      => (string) $item_term->name,
                'slug'      => (string) $item_term->slug,
                'url'       => $link,
                'count'     => (int) $summary['trips'],
                'active'    => ((int) $item_term->term_id === (int) $term->term_id),
                'locations' => $summary['locations'],
                'cover_id'  => $cover_id,
                'order'     => $order_val,
            ];
        }

        // Preload attachment post & meta caches in one query to avoid N+1 on region thumbnails.
        if (!empty($cover_ids)) {
            $unique_covers = array_values(array_unique($cover_ids));
            _prime_post_caches($unique_covers, false, true);
        }

        usort($items, static function (array $a, array $b): int {
            $ao = $a['order'];
            $bo = $b['order'];
            if ($ao !== null && $bo !== null && $ao !== $bo) {
                return $ao <=> $bo;
            }
            if ($ao !== null && $bo === null) {
                return -1;
            }
            if ($ao === null && $bo !== null) {
                return 1;
            }
            $an = function_exists('remove_accents') ? remove_accents($a['name']) : $a['name'];
            $bn = function_exists('remove_accents') ? remove_accents($b['name']) : $b['name'];
            return strcasecmp($an, $bn);
        });

        wp_cache_set($cache_key, $items, 'laca_journey', HOUR_IN_SECONDS);
        return $items;
    }
}

if (!function_exists('laca_journey_trip_stats_html')) {
    /**
     * Render trip metadata stats as a semantic `<dl>` shared across all 3 journey layouts.
     *
     * Omits any key whose value is empty. Returns empty string when all requested keys are empty.
     *
     * @param int    $post_id Post ID.
     * @param array  $keys    Ordered keys from: 'days', 'distance', 'vehicle', 'season', 'cost'.
     * @param string $variant Display variant: 'chips' | 'cells' | 'inline'.
     * @return string Escaped HTML markup.
     */
    function laca_journey_trip_stats_html(
        int $post_id,
        array $keys = ['days', 'distance', 'vehicle', 'season'],
        string $variant = 'chips'
    ): string {
        if ($post_id <= 0 || !function_exists('laca_ed_trip_meta')) {
            return '';
        }

        $allowed_variants = ['chips', 'cells', 'inline'];
        if (!in_array($variant, $allowed_variants, true)) {
            $variant = 'chips';
        }

        $labels = [
            'days'     => __('Thời gian', 'laca'),
            'distance' => __('Quãng đường', 'laca'),
            'vehicle'  => __('Phương tiện', 'laca'),
            'season'   => __('Mùa đẹp', 'laca'),
            'cost'     => __('Chi phí', 'laca'),
        ];

        $meta  = laca_ed_trip_meta($post_id);
        $items = [];

        foreach ($keys as $key) {
            if (!isset($labels[$key])) {
                continue;
            }
            $val = isset($meta[$key]) ? trim((string) $meta[$key]) : '';
            if ($val === '') {
                continue;
            }

            if ($key === 'distance') {
                $km = laca_journey_distance_km($val);
                if ($km > 0 && preg_match('/^[\d.,\s]+(?:km)?$/i', $val)) {
                    /* translators: %s: distance in kilometers */
                    $val = sprintf(__('%s km', 'laca'), number_format_i18n($km));
                }
            } elseif ($key === 'days' && preg_match('/^\d+$/', $val)) {
                $days_num = (int) $val;
                if ($days_num <= 0) {
                    continue;
                }
                /* translators: %d: number of days in a trip */
                $val = sprintf(_n('%d ngày', '%d ngày', $days_num, 'laca'), $days_num);
            }

            $items[] = [
                'key'   => $key,
                'label' => $labels[$key],
                'value' => $val,
            ];
        }

        if (empty($items)) {
            return '';
        }

        $dt_class = $variant === 'chips'
            ? 'ed-trip-stats__label screen-reader-text'
            : 'ed-trip-stats__label';

        $html = '<dl class="ed-trip-stats ed-trip-stats--' . esc_attr($variant) . '">';
        foreach ($items as $item) {
            $html .= '<div class="ed-trip-stats__item ed-trip-stats__item--' . esc_attr($item['key']) . '">';
            $html .= '<dt class="' . esc_attr($dt_class) . '">' . esc_html($item['label']) . '</dt>';
            $html .= '<dd class="ed-trip-stats__value">' . esc_html($item['value']) . '</dd>';
            $html .= '</div>';
        }
        $html .= '</dl>';

        return $html;
    }
}

if (!function_exists('laca_journey_post_region_name')) {
    /**
     * Resolve the most specific category name for a journey post (preferring child term over `hanh-trinh`).
     */
    function laca_journey_post_region_name(int $post_id, string $taxonomy = 'category'): string
    {
        $terms = get_the_terms($post_id, $taxonomy);
        if (!is_array($terms) || empty($terms)) {
            return '';
        }

        $post_lang    = function_exists('pll_get_post_language') ? (string) pll_get_post_language($post_id) : '';
        $journey_root = function_exists('laca_ed_notebook_root')
            ? laca_ed_notebook_root('journey', $taxonomy, $post_lang !== '' ? $post_lang : null)
            : null;
        $root_id = $journey_root instanceof \WP_Term ? (int) $journey_root->term_id : 0;

        $best       = null;
        $best_depth = -1;
        foreach ($terms as $t) {
            if (!$t instanceof \WP_Term) {
                continue;
            }
            $is_root = $root_id > 0 ? ((int) $t->term_id === $root_id) : ($t->slug === 'hanh-trinh');
            $depth   = count(get_ancestors((int) $t->term_id, $taxonomy, 'taxonomy'));
            if (!$is_root && $depth > $best_depth) {
                $best       = $t;
                $best_depth = $depth;
            } elseif ($best === null) {
                $best = $t;
            }
        }

        return $best instanceof \WP_Term ? (string) $best->name : '';
    }
}

if (!function_exists('laca_journey_poster_strips')) {
    /**
     * Collect up to 5 photo strip items for Layout C (Poster) without extra SQL queries.
     *
     * Priority:
     * 1. Featured images from the current archive's latest posts (up to 5).
     * 2. If fewer than 5 AND the current term has direct child categories (not siblings),
     *    supplement with distinct child-category cover images.
     *
     * Returns an array of items: `['img_id' => int, 'label' => string, 'url' => string]`.
     * Callers fall back to 1 full-width hero photo when `count($strips) < 3`.
     *
     * @param \WP_Term   $term       Current term.
     * @param \WP_Post[] $main_posts Main query posts already preloaded.
     * @param array      $nav_terms  Nav terms returned by `laca_journey_nav_terms()`.
     * @return array<int, array{img_id: int, label: string, url: string}>
     */
    function laca_journey_poster_strips(\WP_Term $term, array $main_posts, array $nav_terms = []): array
    {
        $strips   = [];
        $seen_ids = [];

        foreach ($main_posts as $post_obj) {
            if (count($strips) >= 5) {
                break;
            }
            if (!$post_obj instanceof \WP_Post) {
                continue;
            }
            $pid    = (int) $post_obj->ID;
            $img_id = (int) get_post_thumbnail_id($pid);
            if ($img_id <= 0 || isset($seen_ids[$img_id])) {
                continue;
            }
            $seen_ids[$img_id] = true;

            $meta  = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($pid) : [];
            $label = !empty($meta['location'])
                ? (string) $meta['location']
                : laca_journey_post_region_name($pid, $term->taxonomy);
            if ($label === '') {
                $label = (string) $post_obj->post_title;
            }

            $strips[] = [
                'img_id' => $img_id,
                'label'  => $label,
                'url'    => (string) get_permalink($pid),
            ];
        }

        // Only supplement from direct children of `$term` (never from unrelated sibling regions).
        if (count($strips) < 5 && !empty($nav_terms)) {
            foreach ($nav_terms as $nav_item) {
                if (count($strips) >= 5) {
                    break;
                }
                $child_term = $nav_item['term'] ?? null;
                if (!$child_term instanceof \WP_Term || (int) $child_term->parent !== (int) $term->term_id) {
                    continue;
                }
                $cover_id = (int) ($nav_item['cover_id'] ?? 0);
                if ($cover_id <= 0 || isset($seen_ids[$cover_id])) {
                    continue;
                }
                $seen_ids[$cover_id] = true;

                $strips[] = [
                    'img_id' => $cover_id,
                    'label'  => (string) ($nav_item['name'] ?? ''),
                    'url'    => (string) ($nav_item['url'] ?? ''),
                ];
            }
        }

        return $strips;
    }
}

if (!function_exists('laca_journey_poster_hero_media')) {
    /**
     * Resolve hero media for Layout C (Poster) following priority order:
     * 1. Term `crb_journey_gallery` >= 3 images -> 3–5 strips (label = attachment caption).
     * 2. Term `crb_journey_gallery` 1–2 images -> single wide banner (first gallery image).
     * 3. Term `crb_journey_gallery` empty -> fallback to post/child strips (>= 3),
     *    else `crb_journey_cover` if distinct from card thumbnails (--single),
     *    else typography-only forest band (--minimal).
     *
     * Primes attachment post & meta caches once to prevent N+1 queries.
     *
     * @param \WP_Term   $term       Current term.
     * @param \WP_Post[] $main_posts Main query posts rendered in the grid.
     * @param array      $nav_terms  Nav terms returned by `laca_journey_nav_terms()`.
     * @return array{
     *     mode: string,
     *     strips: array<int, array{img_id: int, label: string, url: string, alt: string}>,
     *     single: ?array{img_id: int, label: string, url: string, alt: string}
     * }
     */
    function laca_journey_poster_hero_media(\WP_Term $term, array $main_posts, array $nav_terms = []): array
    {
        $gallery_ids = laca_journey_term_gallery_ids($term);

        if (!empty($gallery_ids)) {
            _prime_post_caches($gallery_ids, false, true);

            if (count($gallery_ids) >= 3) {
                $strips = [];
                foreach ($gallery_ids as $aid) {
                    $strips[] = [
                        'img_id' => (int) $aid,
                        'label'  => trim((string) wp_get_attachment_caption($aid)),
                        'url'    => '',
                        'alt'    => trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true)),
                    ];
                }
                return [
                    'mode'   => 'strips',
                    'strips' => $strips,
                    'single' => null,
                ];
            }

            $first_id = (int) $gallery_ids[0];
            return [
                'mode'   => 'single',
                'strips' => [],
                'single' => [
                    'img_id' => $first_id,
                    'label'  => trim((string) wp_get_attachment_caption($first_id)),
                    'url'    => '',
                    'alt'    => trim((string) get_post_meta($first_id, '_wp_attachment_image_alt', true)),
                ],
            ];
        }

        // Gallery empty: keep existing fallback logic.
        $strips = laca_journey_poster_strips($term, $main_posts, $nav_terms);
        if (count($strips) >= 3) {
            $strip_ids = array_values(array_unique(array_filter(array_map(
                static fn(array $s): int => (int) ($s['img_id'] ?? 0),
                $strips
            ))));
            if (!empty($strip_ids)) {
                _prime_post_caches($strip_ids, false, true);
            }
            foreach ($strips as $idx => $s) {
                $aid                 = (int) ($s['img_id'] ?? 0);
                $strips[$idx]['alt'] = $aid > 0 ? trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true)) : '';
            }
            return [
                'mode'   => 'strips',
                'strips' => $strips,
                'single' => null,
            ];
        }

        $single = laca_journey_poster_hero_cover($term, $main_posts);
        if (is_array($single) && !empty($single['img_id'])) {
            $aid = (int) $single['img_id'];
            _prime_post_caches([$aid], false, true);
            $single['alt'] = trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true));
            return [
                'mode'   => 'single',
                'strips' => [],
                'single' => $single,
            ];
        }

        return [
            'mode'   => 'minimal',
            'strips' => [],
            'single' => null,
        ];
    }
}

if (!function_exists('laca_journey_poster_hero_cover')) {
    /**
     * Resolve a single hero banner image for Layout C when fewer than 3 strips are available.
     *
     * Prevents the same attachment image from appearing twice on the same page:
     * prefers the category's cover (`laca_journey_term_cover_id`) ONLY when it differs
     * from every featured image rendered in the post grid below. Returns null otherwise
     * so the hero renders cleanly as a typography-only forest band.
     *
     * @param \WP_Term   $term       Current term.
     * @param \WP_Post[] $main_posts Main query posts rendered in the grid.
     * @return ?array{img_id: int, label: string, url: string}
     */
    function laca_journey_poster_hero_cover(\WP_Term $term, array $main_posts): ?array
    {
        $cover_id = laca_journey_term_cover_id($term);
        if ($cover_id <= 0) {
            return null;
        }

        $card_thumb_ids = [];
        foreach ($main_posts as $post_obj) {
            if (!$post_obj instanceof \WP_Post) {
                continue;
            }
            $tid = (int) get_post_thumbnail_id((int) $post_obj->ID);
            if ($tid > 0) {
                $card_thumb_ids[$tid] = true;
            }
        }

        if (isset($card_thumb_ids[$cover_id])) {
            return null;
        }

        $term_link = get_term_link($term);
        return [
            'img_id' => $cover_id,
            'label'  => (string) $term->name,
            'url'    => (!is_wp_error($term_link) && is_string($term_link)) ? $term_link : '',
        ];
    }
}

