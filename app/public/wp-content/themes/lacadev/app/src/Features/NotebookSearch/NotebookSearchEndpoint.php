<?php

namespace App\Features\NotebookSearch;

use WP_Error;
use WP_Post;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_Term;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST endpoint `GET /wp-json/laca/v1/notebook-search`
 *
 * Scoped to one of the two editorial notebook roots (`craft` | `journey`) in any language.
 * Prioritizes title matches (`search_columns => ['post_title']`), then fills remaining slots
 * up to 6 with excerpt/content matches. Never logs keywords or writes to the database.
 */
class NotebookSearchEndpoint
{
    public const REST_NAMESPACE = 'laca/v1';
    public const REST_ROUTE     = '/notebook-search';
    private const MAX_RESULTS         = 6;
    private const MAX_CONTENT_RESULTS = 3;
    private const SNIPPET_MAX_LEN     = 140;
    private const CACHE_GROUP         = 'laca_ed';
    private const CACHE_TTL           = 300; // 5 minutes

    public function init(): void
    {
        add_action('rest_api_init', [$this, 'registerRoute']);
    }

    public function registerRoute(): void
    {
        register_rest_route(
            self::REST_NAMESPACE,
            self::REST_ROUTE,
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'handleSearch'],
                'permission_callback' => '__return_true',
                'args'                => [
                    'q'    => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => static function ($value): string {
                            return trim(sanitize_text_field((string) $value));
                        },
                        'validate_callback' => static function ($value) {
                            $clean = trim(sanitize_text_field((string) $value));
                            $len   = mb_strlen($clean, 'UTF-8');
                            if ($len < 2 || $len > 80) {
                                return new WP_Error(
                                    'laca_invalid_query',
                                    __('Từ khóa tìm kiếm phải từ 2 đến 80 ký tự.', 'laca'),
                                    ['status' => 400]
                                );
                            }
                            return true;
                        },
                    ],
                    'root' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => static function ($value): string {
                            $raw = strtolower(trim(sanitize_text_field((string) $value)));
                            if ($raw === 'all') {
                                return 'all';
                            }
                            return (string) absint($raw);
                        },
                        'validate_callback' => static function ($value) {
                            $raw = strtolower(trim(sanitize_text_field((string) $value)));
                            if ($raw === 'all') {
                                return true;
                            }

                            $root_id = absint($raw);
                            if ($root_id <= 0) {
                                return new WP_Error(
                                    'laca_invalid_root',
                                    __('Thiếu mã gốc cuốn sổ hợp lệ.', 'laca'),
                                    ['status' => 400]
                                );
                            }

                            $taxonomy = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';
                            $term     = get_term($root_id, $taxonomy);
                            if (
                                !$term instanceof WP_Term
                                || !function_exists('laca_ed_is_notebook_root')
                                || laca_ed_is_notebook_root($term) === null
                            ) {
                                return new WP_Error(
                                    'laca_invalid_root',
                                    __('Mã chuyên mục không phải gốc cuốn sổ hợp lệ.', 'laca'),
                                    ['status' => 400]
                                );
                            }

                            return true;
                        },
                    ],
                    'lang' => [
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ]
        );
    }

    /**
     * Handle `GET /wp-json/laca/v1/notebook-search`.
     *
     * @param WP_REST_Request $request REST request.
     * @return WP_REST_Response|WP_Error
     */
    public function handleSearch(WP_REST_Request $request)
    {
        $q        = (string) $request->get_param('q');
        $raw_root = (string) $request->get_param('root');
        $lang     = (string) ($request->get_param('lang') ?? '');
        $is_all   = ($raw_root === 'all');
        $root_id  = $is_all ? 0 : absint($raw_root);

        $taxonomy  = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';
        $post_type = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';

        // Resolve effective Polylang language
        if ($lang === '') {
            if (!$is_all && $root_id > 0 && function_exists('pll_get_term_language')) {
                $lang = (string) pll_get_term_language($root_id);
            } elseif (function_exists('pll_current_language')) {
                $lang = (string) pll_current_language('slug');
            }
        }

        $root_ids = [];
        if ($is_all) {
            if (function_exists('laca_ed_notebook_root')) {
                foreach (['craft', 'journey'] as $key) {
                    $rt = laca_ed_notebook_root($key, $taxonomy, $lang !== '' ? $lang : null);
                    if ($rt instanceof WP_Term) {
                        $root_ids[] = (int) $rt->term_id;
                    }
                }
            }
            $root_ids = array_values(array_unique($root_ids));
        } else {
            $root_ids = [$root_id];
        }

        $scope_key = $is_all ? 'all' : (string) $root_id;
        $cache_key = 'ns3_' . md5(mb_strtolower($q, 'UTF-8') . '|' . $scope_key . '|' . $lang);
        $cached    = wp_cache_get($cache_key, self::CACHE_GROUP);
        if (is_array($cached)) {
            $resp = new WP_REST_Response($cached, 200);
            $resp->header('Cache-Control', 'public, max-age=60');
            return $resp;
        }

        $base_home = ($lang !== '' && function_exists('pll_home_url'))
            ? (string) pll_home_url($lang)
            : home_url('/');

        $more_args = [
            's'         => $q,
            'post_type' => $post_type,
        ];
        if (!$is_all && $root_id > 0) {
            $more_args['cat'] = $root_id;
        }
        $more_url = add_query_arg($more_args, $base_home);

        if (empty($root_ids)) {
            $empty_payload = ['items' => [], 'more_url' => $more_url];
            $resp          = new WP_REST_Response($empty_payload, 200);
            $resp->header('Cache-Control', 'public, max-age=60');
            return $resp;
        }

        $base_args = [
            'post_type'           => $post_type,
            'post_status'         => 'publish',
            'has_password'        => false,
            'no_found_rows'       => true,
            'fields'              => 'ids',
            'ignore_sticky_posts' => true,
            'suppress_filters'    => false,
            'tax_query'           => [
                [
                    'taxonomy'         => $taxonomy,
                    'field'            => 'term_id',
                    'terms'            => $root_ids,
                    'operator'         => 'IN',
                    'include_children' => true,
                ],
            ],
        ];
        if ($lang !== '') {
            $base_args['lang'] = $lang;
        }

        $has_whitespace = (bool) preg_match('/\s/u', $q);

        // 1. Exact phrase in title
        $phrase_title_q   = new WP_Query(array_merge($base_args, [
            's'              => $q,
            'sentence'       => true,
            'search_columns' => ['post_title'],
            'posts_per_page' => self::MAX_RESULTS,
            'orderby'        => 'relevance',
        ]));
        $phrase_title_ids = array_values(array_map('intval', $phrase_title_q->posts));

        // 2. All words in title (skipped for single-word queries where step 1 is identical)
        $title_ids = [];
        $remaining = self::MAX_RESULTS - count($phrase_title_ids);
        if ($has_whitespace && $remaining > 0) {
            $title_args = array_merge($base_args, [
                's'              => $q,
                'search_columns' => ['post_title'],
                'posts_per_page' => $remaining,
                'orderby'        => 'relevance',
            ]);
            if (!empty($phrase_title_ids)) {
                $title_args['post__not_in'] = $phrase_title_ids;
            }
            $title_q   = new WP_Query($title_args);
            $title_ids = array_values(array_map('intval', $title_q->posts));
        }

        // 3. Exact phrase in excerpt/content (capped at MAX_CONTENT_RESULTS, total capped at MAX_RESULTS)
        $content_ids = [];
        $seen_ids    = array_merge($phrase_title_ids, $title_ids);
        $remaining   = min(self::MAX_CONTENT_RESULTS, self::MAX_RESULTS - count($seen_ids));
        if ($remaining > 0) {
            $content_args = array_merge($base_args, [
                's'              => $q,
                'sentence'       => true,
                'search_columns' => ['post_excerpt', 'post_content'],
                'posts_per_page' => $remaining,
                'orderby'        => 'relevance',
            ]);
            if (!empty($seen_ids)) {
                $content_args['post__not_in'] = $seen_ids;
            }
            $content_q   = new WP_Query($content_args);
            $content_ids = array_values(array_map('intval', $content_q->posts));
        }

        $ordered = [];
        foreach ($phrase_title_ids as $pid) {
            $ordered[] = ['id' => $pid, 'match' => 'phrase_title'];
        }
        foreach ($title_ids as $pid) {
            $ordered[] = ['id' => $pid, 'match' => 'title'];
        }
        foreach ($content_ids as $pid) {
            $ordered[] = ['id' => $pid, 'match' => 'content'];
        }

        $all_ids = array_column($ordered, 'id');
        if (!empty($all_ids)) {
            _prime_post_caches($all_ids, true, true);
            update_object_term_cache($all_ids, $post_type);

            $thumb_ids = [];
            foreach ($all_ids as $pid) {
                $tid = (int) get_post_thumbnail_id($pid);
                if ($tid > 0) {
                    $thumb_ids[] = $tid;
                }
            }
            if (!empty($thumb_ids)) {
                _prime_post_caches(array_values(array_unique($thumb_ids)), false, true);
            }
        }

        $switched_locale = false;
        if ($lang !== '' && function_exists('switch_to_locale')) {
            $target_locale = $lang === 'en' ? 'en_US' : $lang;
            if (function_exists('PLL') && isset(PLL()->model)) {
                $lang_obj = PLL()->model->get_language($lang);
                if (is_object($lang_obj) && !empty($lang_obj->locale)) {
                    $loc = (string) $lang_obj->locale;
                    $target_locale = ($loc === 'en') ? 'en_US' : $loc;
                }
            }
            if ($target_locale !== determine_locale()) {
                $switched_locale = switch_to_locale($target_locale);
            }
        }

        $date_format = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');
        $items       = [];

        foreach ($ordered as $entry) {
            $pid  = (int) $entry['id'];
            $post = get_post($pid);
            if (!$post instanceof WP_Post || $post->post_password !== '' || post_password_required($post)) {
                continue;
            }

            $raw_title = wp_strip_all_tags((string) get_the_title($pid));
            $title     = html_entity_decode($raw_title, ENT_QUOTES, 'UTF-8');

            $thumb_id  = (int) get_post_thumbnail_id($pid);
            $thumb_url = '';
            if ($thumb_id > 0) {
                $img = wp_get_attachment_image_url($thumb_id, 'thumbnail');
                if (is_string($img)) {
                    $thumb_url = $img;
                }
            }

            $child_name = '';
            $terms      = get_the_terms($pid, $taxonomy);
            if (is_array($terms)) {
                $best_depth = -1;
                foreach ($terms as $t) {
                    if (!$t instanceof WP_Term || in_array((int) $t->term_id, $root_ids, true)) {
                        continue;
                    }
                    $depth = count(get_ancestors((int) $t->term_id, $taxonomy, 'taxonomy'));
                    if ($depth > $best_depth) {
                        $child_name = html_entity_decode((string) $t->name, ENT_QUOTES, 'UTF-8');
                        $best_depth = $depth;
                    }
                }
                if ($child_name === '' && !empty($terms) && $terms[0] instanceof WP_Term) {
                    $child_name = html_entity_decode((string) $terms[0]->name, ENT_QUOTES, 'UTF-8');
                }
            }

            $item = [
                'id'    => $pid,
                'title' => $title,
                'url'   => (string) get_permalink($pid),
                'date'  => (string) get_the_date($date_format, $pid),
                'term'  => $child_name,
                'thumb' => $thumb_url,
                'match' => $entry['match'],
            ];

            if ($entry['match'] === 'content') {
                $snippet = $this->buildSnippet($post, $q, self::SNIPPET_MAX_LEN);
                if ($snippet !== '') {
                    $item['snippet'] = $snippet;
                }
            }

            $items[] = $item;
        }

        if ($switched_locale && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }

        $payload = [
            'items'    => $items,
            'more_url' => $more_url,
        ];

        wp_cache_set($cache_key, $payload, self::CACHE_GROUP, self::CACHE_TTL);

        $response = new WP_REST_Response($payload, 200);
        $response->header('Cache-Control', 'public, max-age=60');
        return $response;
    }

    /**
     * Extract a plain-text snippet (≤ $max_len chars) centered around the first
     * accent/case-insensitive occurrence of $query in post_excerpt or post_content.
     */
    private function buildSnippet(WP_Post $post, string $query, int $max_len = 140): string
    {
        $sources = [];
        $excerpt = $this->cleanPlainText((string) $post->post_excerpt);
        if ($excerpt !== '') {
            $sources[] = $excerpt;
        }
        $content = $this->cleanPlainText((string) $post->post_content);
        if ($content !== '') {
            $sources[] = $content;
        }

        if (empty($sources)) {
            return '';
        }

        foreach ($sources as $source) {
            $range = $this->findPhraseRange($source, $query);
            if ($range !== null) {
                return $this->sliceAroundRange($source, $range[0], $range[1], $max_len);
            }
        }

        return $this->sliceAroundRange($sources[0], 0, 0, $max_len);
    }

    private function cleanPlainText(string $raw): string
    {
        if ($raw === '') {
            return '';
        }
        $stripped = wp_strip_all_tags(strip_shortcodes($raw), true);
        $decoded  = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    /**
     * Locate accent- and case-insensitive phrase offset and length in $text (in UTF-8 characters).
     *
     * @return array{0: int, 1: int}|null
     */
    private function findPhraseRange(string $text, string $query): ?array
    {
        $norm_query = trim((string) preg_replace('/\s+/u', ' ', $query));
        if ($norm_query === '' || $text === '') {
            return null;
        }

        $direct_pos = mb_stripos($text, $norm_query, 0, 'UTF-8');
        if ($direct_pos !== false) {
            return [$direct_pos, mb_strlen($norm_query, 'UTF-8')];
        }

        $fold_query = mb_strtolower(remove_accents($norm_query), 'UTF-8');
        if ($fold_query === '') {
            return null;
        }

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars) || empty($chars)) {
            return null;
        }

        $folded   = '';
        $char_map = [];
        foreach ($chars as $idx => $ch) {
            $f    = mb_strtolower(remove_accents($ch), 'UTF-8');
            $flen = mb_strlen($f, 'UTF-8');
            for ($k = 0; $k < $flen; $k++) {
                $char_map[] = $idx;
            }
            $folded .= $f;
        }

        $fpos = mb_strpos($folded, $fold_query, 0, 'UTF-8');
        if ($fpos === false) {
            return null;
        }

        $fq_len   = mb_strlen($fold_query, 'UTF-8');
        $orig_pos = $char_map[$fpos] ?? 0;
        $end_pos  = $char_map[min($fpos + $fq_len - 1, count($char_map) - 1)] ?? $orig_pos;

        return [$orig_pos, ($end_pos - $orig_pos) + 1];
    }

    private function sliceAroundRange(string $text, int $pos, int $match_len, int $max_len): string
    {
        $total_len = mb_strlen($text, 'UTF-8');
        if ($total_len <= $max_len) {
            return $text;
        }

        $budget = max(20, $max_len - 2); // reserve room for leading/trailing ellipsis
        $start  = max(0, $pos - 45);

        // Snap start forward to word boundary when slicing mid-text
        if ($start > 0) {
            $next_space = mb_strpos($text, ' ', $start, 'UTF-8');
            if ($next_space !== false && $next_space < $pos && ($next_space - $start) <= 18) {
                $start = $next_space + 1;
            }
        }

        $end = min($total_len, $start + $budget);
        if ($end < $total_len) {
            $chunk      = mb_substr($text, $start, $end - $start, 'UTF-8');
            $last_space = mb_strrpos($chunk, ' ', 0, 'UTF-8');
            if ($last_space !== false && ($start + $last_space) >= ($pos + $match_len)) {
                $end = $start + $last_space;
            }
        }

        $slice  = trim(mb_substr($text, $start, $end - $start, 'UTF-8'));
        $prefix = $start > 0 ? '…' : '';
        $suffix = $end < $total_len ? '…' : '';

        return $prefix . $slice . $suffix;
    }
}
