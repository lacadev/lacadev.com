<?php
/**
 * Post Series Helpers, Meta Registration, Course Metadata, Rewrite Rules & Transient Cache
 * (HUB-32 + HUB-ORDER-SERIES-60).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (defined('APP_APP_SETUP_TAXONOMY_DIR') && file_exists(APP_APP_SETUP_TAXONOMY_DIR . 'series.php')) {
    require_once APP_APP_SETUP_TAXONOMY_DIR . 'series.php';
}

/**
 * Register `_series_order` post meta for REST / Gutenberg sidebar panel.
 */
add_action('init', static function (): void {
    register_post_meta('post', '_series_order', [
        'type'              => 'integer',
        'single'            => true,
        'default'           => 0,
        'show_in_rest'      => true,
        'sanitize_callback' => 'absint',
        'auth_callback'     => static function ($allowed, $meta_key, $object_id): bool {
            return current_user_can('edit_post', (int) $object_id);
        },
    ]);
}, 15);

/**
 * Register `/series/` (and `/<lang>/series/` for Polylang non-default languages) index route
 * without creating a page in the database.
 */
add_filter('query_vars', static function (array $vars): array {
    $vars[] = 'laca_series_index';
    return $vars;
});

add_action('init', static function (): void {
    add_rewrite_rule('^series/?$', 'index.php?laca_series_index=1', 'top');

    if (function_exists('pll_languages_list')) {
        $langs        = pll_languages_list(['fields' => 'slug', 'hide_empty' => false]);
        $default_lang = function_exists('pll_default_language') ? (string) pll_default_language('slug') : '';
        if (is_array($langs)) {
            foreach ($langs as $lang_slug) {
                $slug = sanitize_key((string) $lang_slug);
                if ($slug === '' || $slug === $default_lang) {
                    continue;
                }
                add_rewrite_rule('^' . preg_quote($slug, '/') . '/series/?$', 'index.php?lang=' . $slug . '&laca_series_index=1', 'top');
            }
        }
    }
}, 20);

add_action('init', static function (): void {
    $version = '2';
    if (get_option('laca_series_rewrite_ver', '') === $version) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('laca_series_rewrite_ver', $version, true);
}, 99);

add_action('after_switch_theme', static function (): void {
    delete_option('laca_series_rewrite_ver');
});

/**
 * Ensure `/series/` and `/<lang>/series/` return HTTP 200 and load `theme/series-index.php`.
 */
add_action('pre_get_posts', static function (\WP_Query $query): void {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    if ((int) $query->get('laca_series_index') !== 1) {
        return;
    }
    $query->is_home    = false;
    $query->is_archive = true;
    $query->is_404     = false;
    $query->set('posts_per_page', 1);
    $query->set('no_found_rows', true);
}, 5);

add_filter('template_include', static function (string $template): string {
    if ((int) get_query_var('laca_series_index') !== 1) {
        return $template;
    }

    global $wp_query;
    if ($wp_query instanceof \WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);

    $index_tpl = locate_template('series-index.php');
    if (is_string($index_tpl) && $index_tpl !== '' && file_exists($index_tpl)) {
        return $index_tpl;
    }

    $fallback = get_stylesheet_directory() . '/series-index.php';
    if (file_exists($fallback)) {
        return $fallback;
    }

    return $template;
}, 99);

add_filter('document_title_parts', static function (array $parts): array {
    if ((int) get_query_var('laca_series_index') === 1) {
        $parts['title'] = __('Chuỗi bài', 'laca');
    }
    return $parts;
}, 20);

if (!function_exists('laca_series_index_description')) {
    /**
     * Return translated lead/meta description for the `/series/` index page.
     */
    function laca_series_index_description(): string
    {
        return __('Những chủ đề dài hơi được chia thành từng phần theo thứ tự — đọc liền mạch từ đầu tới cuối như một cuốn sổ tay nhỏ.', 'laca');
    }
}

if (!function_exists('laca_series_index_seo_title')) {
    /**
     * Format the `/series/` index SEO title using LacaSeo's site separator & site name.
     */
    function laca_series_index_seo_title(): string
    {
        $base = __('Chuỗi bài', 'laca');
        if (class_exists('\App\Features\LacaSeo\Core\Variables')) {
            $suffix = trim(\App\Features\LacaSeo\Core\Variables::replace('%sep% %sitename%'));
            if ($suffix !== '') {
                return trim($base . ' ' . $suffix);
            }
        }
        return $base;
    }
}

if (!function_exists('laca_series_strip_title_prefix')) {
    /**
     * Strip redundant leading "{series_name} [—|–|-|:] " prefix from a post title
     * for cleaner display in series TOC / navigation without altering DB titles.
     */
    function laca_series_strip_title_prefix(string $post_title, string $series_name): string
    {
        $clean_title  = trim($post_title);
        $clean_series = trim($series_name);

        if ($clean_title === '' || $clean_series === '') {
            return $clean_title;
        }

        $decoded_title  = html_entity_decode($clean_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded_series = html_entity_decode($clean_series, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $pattern  = '/^' . preg_quote($decoded_series, '/') . '\s*(?:—|–|-|:)\s*/u';
        $stripped = preg_replace($pattern, '', $decoded_title, 1);

        if (!is_string($stripped)) {
            return $clean_title;
        }

        $stripped = trim($stripped);
        return $stripped !== '' ? $stripped : $clean_title;
    }
}

add_filter('laca_seo/frontend/title', static function (string $title): string {
    if ((int) get_query_var('laca_series_index') === 1) {
        return laca_series_index_seo_title();
    }
    return $title;
}, 20);

add_filter('laca_seo/frontend/description', static function (string $description): string {
    if ((int) get_query_var('laca_series_index') === 1) {
        return laca_series_index_description();
    }
    return $description;
}, 20);

add_filter('laca_seo/frontend/canonical', static function (string $canonical): string {
    if ((int) get_query_var('laca_series_index') === 1) {
        return laca_series_index_url();
    }
    return $canonical;
}, 20);

add_filter('laca_seo/frontend/breadcrumb/items', static function (array $crumbs): array {
    if ((int) get_query_var('laca_series_index') !== 1) {
        return $crumbs;
    }

    $home_crumb = !empty($crumbs[0]) && is_array($crumbs[0])
        ? $crumbs[0]
        : [
            __('Trang chủ', 'laca'),
            function_exists('pll_home_url') ? (string) pll_home_url() : home_url('/'),
            'hide_in_schema' => false,
        ];

    return [
        $home_crumb,
        [
            __('Chuỗi bài', 'laca'),
            laca_series_index_url(),
            'hide_in_schema' => false,
        ],
    ];
}, 20);

if (!function_exists('laca_series_index_url')) {
    /**
     * Return `/series/` URL for the current (or requested) language.
     */
    function laca_series_index_url(string $lang = ''): string
    {
        if (function_exists('pll_home_url')) {
            $base = $lang !== '' ? (string) pll_home_url($lang) : (string) pll_home_url();
            if ($base !== '') {
                return trailingslashit($base) . 'series/';
            }
        }
        return home_url('/series/');
    }
}

if (!function_exists('laca_series_transient_key')) {
    function laca_series_transient_key(int $term_id): string
    {
        return 'laca_series_posts_v2_' . $term_id;
    }
}

if (!function_exists('laca_series_flush_term_cache')) {
    function laca_series_flush_term_cache(int $term_id): void
    {
        if ($term_id > 0) {
            delete_transient(laca_series_transient_key($term_id));
            delete_transient('laca_series_posts_' . $term_id);
            wp_cache_delete('series_meta_' . $term_id, 'laca_series');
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

$laca_series_flush_on_order_meta = static function ($meta_id, int $object_id, string $meta_key): void {
    if ($meta_key === '_series_order') {
        laca_series_flush_post_cache($object_id);
    }
};
add_action('added_post_meta', $laca_series_flush_on_order_meta, 25, 3);
add_action('updated_post_meta', $laca_series_flush_on_order_meta, 25, 3);
add_action('deleted_post_meta', $laca_series_flush_on_order_meta, 25, 3);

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

if (!function_exists('laca_series_level_labels')) {
    /**
     * Whitelisted series difficulty level labels.
     *
     * @return array<string, string>
     */
    function laca_series_level_labels(): array
    {
        return [
            'co-ban'    => __('Cơ bản', 'laca'),
            'trung-cap' => __('Trung cấp', 'laca'),
            'nang-cao'  => __('Nâng cao', 'laca'),
        ];
    }
}

if (!function_exists('laca_series_status_labels')) {
    /**
     * Whitelisted series status labels.
     *
     * @return array<string, string>
     */
    function laca_series_status_labels(): array
    {
        return [
            'dang-viet'  => __('Đang viết', 'laca'),
            'hoan-thanh' => __('Hoàn thành', 'laca'),
            'tam-dung'   => __('Tạm dừng', 'laca'),
        ];
    }
}

if (!function_exists('laca_series_meta')) {
    /**
     * Read course-like metadata for a `series` term (cached per term).
     *
     * @param int $term_id Series term ID.
     * @return array{
     *     cover_id: int,
     *     level: string,
     *     level_label: string,
     *     status: string,
     *     status_label: string,
     *     group: string,
     *     planned: string[]
     * }
     */
    function laca_series_meta(int $term_id): array
    {
        static $memo = [];
        if ($term_id <= 0) {
            return [
                'cover_id'     => 0,
                'level'        => '',
                'level_label'  => '',
                'status'       => 'dang-viet',
                'status_label' => __('Đang viết', 'laca'),
                'group'        => '',
                'planned'      => [],
            ];
        }

        if (isset($memo[$term_id])) {
            return $memo[$term_id];
        }

        $cached = wp_cache_get('series_meta_' . $term_id, 'laca_series');
        if (is_array($cached)) {
            $memo[$term_id] = $cached;
            return $cached;
        }

        $all_meta = get_term_meta($term_id);
        $read_str = static function (string $key) use ($term_id, $all_meta): string {
            $raw_key = '_' . $key;
            if (is_array($all_meta) && isset($all_meta[$raw_key][0]) && is_scalar($all_meta[$raw_key][0])) {
                return trim((string) $all_meta[$raw_key][0]);
            }
            if (function_exists('carbon_get_term_meta')) {
                $val = carbon_get_term_meta($term_id, $key);
                if (is_scalar($val)) {
                    return trim((string) $val);
                }
            }
            return '';
        };

        $cover_id   = absint($read_str('crb_series_cover'));
        $raw_level  = sanitize_key($read_str('crb_series_level'));
        $raw_status = sanitize_key($read_str('crb_series_status'));
        $group      = sanitize_text_field($read_str('crb_series_group'));

        $levels   = laca_series_level_labels();
        $statuses = laca_series_status_labels();

        $level        = array_key_exists($raw_level, $levels) ? $raw_level : '';
        $level_label  = $level !== '' ? $levels[$level] : '';
        $status       = array_key_exists($raw_status, $statuses) ? $raw_status : 'dang-viet';
        $status_label = $statuses[$status];

        $planned_indexed = [];
        if (is_array($all_meta)) {
            foreach ($all_meta as $mkey => $values) {
                if (preg_match('/^_crb_series_planned\|title\|(\d+)\|\d+\|value$/', (string) $mkey, $m)) {
                    $idx = (int) $m[1];
                    $val = is_array($values) && isset($values[0]) ? sanitize_text_field(trim((string) $values[0])) : '';
                    if ($val !== '') {
                        $planned_indexed[$idx] = $val;
                    }
                }
            }
        }
        if (empty($planned_indexed) && function_exists('carbon_get_term_meta')) {
            $cf_planned = carbon_get_term_meta($term_id, 'crb_series_planned');
            if (is_array($cf_planned)) {
                foreach ($cf_planned as $idx => $row) {
                    if (is_array($row) && !empty($row['title'])) {
                        $clean_title = sanitize_text_field(trim((string) $row['title']));
                        if ($clean_title !== '') {
                            $planned_indexed[(int) $idx] = $clean_title;
                        }
                    }
                }
            }
        }
        ksort($planned_indexed);
        $planned = array_slice(array_values($planned_indexed), 0, 30);

        $result = [
            'cover_id'     => $cover_id,
            'level'        => $level,
            'level_label'  => $level_label,
            'status'       => $status,
            'status_label' => $status_label,
            'group'        => $group,
            'planned'      => $planned,
        ];

        wp_cache_set('series_meta_' . $term_id, $result, 'laca_series', HOUR_IN_SECONDS);
        $memo[$term_id] = $result;
        return $result;
    }
}

if (!function_exists('laca_series_get_posts')) {
    /**
     * Fetch ordered published posts for a `series` term (cached in transient for 12 hours).
     *
     * @param int $term_id Series term ID.
     * @return array<int, array{id: int, title: string, url: string, order: int, reading_time: int, date_iso: string, date_display: string}>
     */
    function laca_series_get_posts(int $term_id): array
    {
        if ($term_id <= 0 || !taxonomy_exists('series')) {
            return [];
        }

        static $memo = [];
        if (isset($memo[$term_id])) {
            return $memo[$term_id];
        }

        $key    = laca_series_transient_key($term_id);
        $cached = get_transient($key);
        if (is_array($cached)) {
            $memo[$term_id] = $cached;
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

        $date_format = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');
        $items       = [];

        foreach ($q->posts as $post_obj) {
            if (!$post_obj instanceof \WP_Post) {
                continue;
            }
            $pid       = (int) $post_obj->ID;
            $raw_order = get_post_meta($pid, '_series_order', true);
            $order     = is_numeric($raw_order) && (int) $raw_order > 0 ? (int) $raw_order : PHP_INT_MAX;
            $rt        = function_exists('laca_ed_reading_time') ? (int) laca_ed_reading_time($pid) : 1;

            $items[] = [
                'id'           => $pid,
                'title'        => (string) get_the_title($pid),
                'url'          => (string) get_permalink($pid),
                'order'        => $order,
                'reading_time' => max(1, $rt),
                'date_iso'     => (string) get_the_date('c', $pid),
                'date_display' => (string) get_the_date($date_format, $pid),
                'timestamp'    => (int) get_post_time('U', true, $pid),
            ];
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['order'] !== $b['order']) {
                return $a['order'] <=> $b['order'];
            }
            return $a['timestamp'] <=> $b['timestamp'];
        });

        $clean = array_map(static fn(array $row): array => [
            'id'           => $row['id'],
            'title'        => $row['title'],
            'url'          => $row['url'],
            'order'        => $row['order'] === PHP_INT_MAX ? 0 : $row['order'],
            'reading_time' => $row['reading_time'],
            'date_iso'     => $row['date_iso'],
            'date_display' => $row['date_display'],
        ], $items);

        set_transient($key, $clean, 12 * HOUR_IN_SECONDS);
        $memo[$term_id] = $clean;
        return $clean;
    }
}

if (!function_exists('laca_series_post_context')) {
    /**
     * Resolve series navigation context for a single post (in-memory cached per request).
     *
     * @param int $post_id Post ID.
     * @return array{
     *     term: \WP_Term,
     *     term_url: string,
     *     items: array<int, array{id: int, title: string, url: string, order: int, reading_time: int, date_iso: string, date_display: string}>,
     *     planned: string[],
     *     index: int,
     *     total: int,
     *     prev: ?array{id: int, title: string, url: string, order: int, reading_time: int, date_iso: string, date_display: string},
     *     next: ?array{id: int, title: string, url: string, order: int, reading_time: int, date_iso: string, date_display: string}
     * }|null
     */
    function laca_series_post_context(int $post_id): ?array
    {
        if ($post_id <= 0 || !taxonomy_exists('series')) {
            return null;
        }

        static $memo = [];
        if (array_key_exists($post_id, $memo)) {
            return $memo[$post_id];
        }

        $terms = get_the_terms($post_id, 'series');
        if (!is_array($terms) || empty($terms)) {
            $memo[$post_id] = null;
            return null;
        }

        $term = reset($terms);
        if (!$term instanceof \WP_Term) {
            $memo[$post_id] = null;
            return null;
        }

        $items = laca_series_get_posts((int) $term->term_id);
        $total = count($items);
        $meta  = laca_series_meta((int) $term->term_id);
        if ($total < 2 && empty($meta['planned'])) {
            $memo[$post_id] = null;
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
            $memo[$post_id] = null;
            return null;
        }

        $term_link      = get_term_link($term);
        $memo[$post_id] = [
            'term'     => $term,
            'term_url' => is_wp_error($term_link) ? '' : (string) $term_link,
            'items'    => $items,
            'planned'  => $meta['planned'],
            'index'    => $current_pos + 1,
            'total'    => $total,
            'prev'     => $current_pos > 0 ? $items[$current_pos - 1] : null,
            'next'     => $current_pos < ($total - 1) ? $items[$current_pos + 1] : null,
        ];

        return $memo[$post_id];
    }
}

/**
 * Series archive main query: show all ordered posts without pagination.
 */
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
    $query->set('posts_per_page', count($ordered_ids));
    $query->set('nopaging', true);
});

/**
 * Render drag-and-drop post orderer on the `series` term edit screen (`term.php?taxonomy=series`).
 */
add_action('series_edit_form_fields', static function (\WP_Term $term): void {
    $items = laca_series_get_posts((int) $term->term_id);
    ?>
    <tr class="form-field">
        <th scope="row">
            <label><?php esc_html_e('Thứ tự bài viết trong chuỗi', 'laca'); ?></label>
        </th>
        <td>
            <?php if (empty($items)) : ?>
                <p class="description"><?php esc_html_e('Chưa có bài viết đã xuất bản nào trong chuỗi này.', 'laca'); ?></p>
            <?php else : ?>
                <div class="laca-series-sort-wrap">
                    <div class="laca-series-sort-head">
                        <span class="description"><?php esc_html_e('Kéo biểu tượng ⋮⋮ (hoặc dùng Alt + ↑/↓) để sắp xếp thứ tự bài viết trong chuỗi.', 'laca'); ?></span>
                        <span class="laca-sort-status" role="status" aria-live="polite" data-laca-series-sort-status></span>
                    </div>
                    <ol class="laca-series-sort-list" data-laca-series-sortable>
                        <?php foreach ($items as $idx => $item) :
                            $pid      = (int) $item['id'];
                            $can_edit = current_user_can('edit_post', $pid);
                            $edit_url = $can_edit ? (string) get_edit_post_link($pid) : '';
                            ?>
                            <li class="laca-series-sort-item" data-post-id="<?php echo esc_attr((string) $pid); ?>">
                                <?php if ($can_edit) : ?>
                                    <button
                                        type="button"
                                        class="laca-sort-handle"
                                        data-post-id="<?php echo esc_attr((string) $pid); ?>"
                                        aria-label="<?php esc_attr_e('Kéo để sắp xếp (hoặc bấm Alt + mũi tên lên/xuống)', 'laca'); ?>"
                                        title="<?php esc_attr_e('Kéo để sắp xếp (Alt+↑/↓)', 'laca'); ?>"
                                    >
                                        <span aria-hidden="true">⋮⋮</span>
                                    </button>
                                <?php else : ?>
                                    <span class="laca-sort-handle laca-sort-handle--disabled" aria-hidden="true">—</span>
                                <?php endif; ?>
                                <span class="laca-sort-order-val"><?php echo esc_html((string) ($idx + 1)); ?></span>
                                <?php if ($edit_url !== '') : ?>
                                    <a class="laca-series-sort-item__title" href="<?php echo esc_url($edit_url); ?>">
                                        <?php echo esc_html($item['title']); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="laca-series-sort-item__title"><?php echo esc_html($item['title']); ?></span>
                                <?php endif; ?>
                                <span class="laca-series-sort-item__meta"><?php echo esc_html($item['date_display']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}, 15, 1);
