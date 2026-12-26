<?php
/**
 * Post Series Helpers & Transient Cache (HUB-32).
 *
 * Manages ordered lists of posts belonging to a `series` taxonomy term,
 * cached via transients and automatically invalidated on post/term mutations.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (defined('APP_APP_SETUP_TAXONOMY_DIR') && file_exists(APP_APP_SETUP_TAXONOMY_DIR . 'series.php')) {
    require_once APP_APP_SETUP_TAXONOMY_DIR . 'series.php';
}

if (!function_exists('laca_series_transient_key')) {
    function laca_series_transient_key(int $term_id): string
    {
        return 'laca_series_posts_' . $term_id;
    }
}

if (!function_exists('laca_series_flush_term_cache')) {
    function laca_series_flush_term_cache(int $term_id): void
    {
        if ($term_id > 0) {
            delete_transient(laca_series_transient_key($term_id));
        }
    }
}

if (!function_exists('laca_series_flush_post_cache')) {
    function laca_series_flush_post_cache(int $post_id): void
    {
        if ($post_id <= 0 || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        if (get_post_type($post_id) !== 'post') {
            return;
        }
        $terms = get_the_terms($post_id, 'series');
        if (is_array($terms)) {
            foreach ($terms as $t) {
                if ($t instanceof \WP_Term) {
                    laca_series_flush_term_cache((int) $t->term_id);
                }
            }
        }
    }
}

add_action('save_post_post', 'laca_series_flush_post_cache', 25, 1);
add_action('before_delete_post', 'laca_series_flush_post_cache', 10, 1);
add_action('trashed_post', 'laca_series_flush_post_cache', 25, 1);
add_action('untrashed_post', 'laca_series_flush_post_cache', 25, 1);
add_action('edited_series', 'laca_series_flush_term_cache', 25, 1);
add_action('delete_series', 'laca_series_flush_term_cache', 25, 1);
add_action('set_object_terms', static function (int $object_id, array $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids): void {
    if ($taxonomy !== 'series') {
        return;
    }
    $all_tt = array_unique(array_map('intval', array_merge($tt_ids, $old_tt_ids)));
    foreach ($all_tt as $tt_id) {
        $term = get_term_by('term_taxonomy_id', $tt_id, 'series');
        if ($term instanceof \WP_Term) {
            laca_series_flush_term_cache((int) $term->term_id);
        }
    }
}, 25, 6);

if (!function_exists('laca_series_get_posts')) {
    /**
     * Fetch ordered published posts for a `series` term (cached in transient for 12 hours).
     *
     * @param int $term_id Series term ID.
     * @return array<int, array{id: int, title: string, url: string, order: int}>
     */
    function laca_series_get_posts(int $term_id): array
    {
        if ($term_id <= 0 || !taxonomy_exists('series')) {
            return [];
        }

        $key    = laca_series_transient_key($term_id);
        $cached = get_transient($key);
        if (is_array($cached)) {
            return $cached;
        }

        $q = new \WP_Query([
            'post_type'              => 'post',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'orderby'                => 'date',
            'order'                  => 'ASC',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
            'tax_query'              => [
                [
                    'taxonomy' => 'series',
                    'field'    => 'term_id',
                    'terms'    => [$term_id],
                ],
            ],
        ]);

        $items = [];
        foreach ($q->posts as $post_obj) {
            if (!$post_obj instanceof \WP_Post) {
                continue;
            }
            $pid       = (int) $post_obj->ID;
            $raw_order = get_post_meta($pid, '_series_order', true);
            $order     = is_numeric($raw_order) && (int) $raw_order > 0 ? (int) $raw_order : PHP_INT_MAX;
            $items[]   = [
                'id'        => $pid,
                'title'     => (string) get_the_title($pid),
                'url'       => (string) get_permalink($pid),
                'order'     => $order,
                'timestamp' => (int) get_post_time('U', true, $pid),
            ];
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['order'] !== $b['order']) {
                return $a['order'] <=> $b['order'];
            }
            return $a['timestamp'] <=> $b['timestamp'];
        });

        $clean = array_map(static fn(array $row): array => [
            'id'    => $row['id'],
            'title' => $row['title'],
            'url'   => $row['url'],
            'order' => $row['order'] === PHP_INT_MAX ? 0 : $row['order'],
        ], $items);

        set_transient($key, $clean, 12 * HOUR_IN_SECONDS);
        return $clean;
    }
}

if (!function_exists('laca_series_post_context')) {
    /**
     * Resolve series navigation context for a single post.
     *
     * @param int $post_id Post ID.
     * @return array{
     *     term: \WP_Term,
     *     term_url: string,
     *     items: array<int, array{id: int, title: string, url: string, order: int}>,
     *     index: int,
     *     total: int,
     *     prev: ?array{id: int, title: string, url: string, order: int},
     *     next: ?array{id: int, title: string, url: string, order: int}
     * }|null
     */
    function laca_series_post_context(int $post_id): ?array
    {
        if ($post_id <= 0 || !taxonomy_exists('series')) {
            return null;
        }

        $terms = get_the_terms($post_id, 'series');
        if (!is_array($terms) || empty($terms)) {
            return null;
        }

        $term = reset($terms);
        if (!$term instanceof \WP_Term) {
            return null;
        }

        $items = laca_series_get_posts((int) $term->term_id);
        $total = count($items);
        if ($total < 2) {
            return null;
        }

        $current_pos = -1;
        foreach ($items as $idx => $item) {
            if ((int) $item['id'] === $post_id) {
                $current_pos = $idx;
                break;
            }
        }
        if ($current_pos < 0) {
            return null;
        }

        $term_link = get_term_link($term);
        return [
            'term'     => $term,
            'term_url' => is_wp_error($term_link) ? '' : (string) $term_link,
            'items'    => $items,
            'index'    => $current_pos + 1,
            'total'    => $total,
            'prev'     => $current_pos > 0 ? $items[$current_pos - 1] : null,
            'next'     => $current_pos < ($total - 1) ? $items[$current_pos + 1] : null,
        ];
    }
}

add_action('pre_get_posts', static function (\WP_Query $query): void {
    if (is_admin() || !$query->is_main_query() || !$query->is_tax('series')) {
        return;
    }

    $term = $query->get_queried_object();
    if (!$term instanceof \WP_Term) {
        $slug = (string) $query->get('series');
        if ($slug !== '') {
            $found = get_term_by('slug', $slug, 'series');
            if ($found instanceof \WP_Term) {
                $term = $found;
            }
        }
    }

    if (!$term instanceof \WP_Term) {
        return;
    }

    $ordered = laca_series_get_posts((int) $term->term_id);
    if (empty($ordered)) {
        return;
    }

    $ordered_ids = array_values(array_map(
        static fn(array $row): int => (int) $row['id'],
        $ordered
    ));

    $query->set('post__in', $ordered_ids);
    $query->set('orderby', 'post__in');
});
