<?php
/**
 * Case Study Helpers, Cache, Queries & SEO/Schema Protection.
 *
 * Strictly isolated from internal CRM `project` CPT.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_cs_cache_version')) {
    /**
     * Cache version token for case study queries & service counts (group `laca_cs`).
     */
    function laca_cs_cache_version(): int
    {
        $ver = wp_cache_get('cs_cache_ver', 'laca_cs');
        if (false === $ver) {
            $ver = (int) get_option('laca_cs_cache_ver', 1);
            wp_cache_set('cs_cache_ver', $ver, 'laca_cs');
        }
        return (int) $ver;
    }
}

if (!function_exists('laca_cs_flush_cache')) {
    /**
     * Bump cache version token whenever a `case_study` or `service` post changes.
     */
    function laca_cs_flush_cache(int $post_id = 0): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if ($post_id > 0 && (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id))) {
            return;
        }
        $next = (int) laca_cs_cache_version() + 1;
        update_option('laca_cs_cache_ver', $next, true);
        wp_cache_set('cs_cache_ver', $next, 'laca_cs');
    }
}

add_action('save_post_case_study', 'laca_cs_flush_cache', 25, 1);
add_action('save_post_service', 'laca_cs_flush_cache', 25, 1);
add_action('deleted_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'case_study' || $pt === 'service') {
        laca_cs_flush_cache($post_id);
    }
}, 25, 1);
add_action('trashed_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'case_study' || $pt === 'service') {
        laca_cs_flush_cache($post_id);
    }
}, 25, 1);
add_action('untrashed_post', static function (int $post_id): void {
    $pt = get_post_type($post_id);
    if ($pt === 'case_study' || $pt === 'service') {
        laca_cs_flush_cache($post_id);
    }
}, 25, 1);

if (!function_exists('laca_cs_services_map')) {
    /**
     * Return published `service` posts indexed by post ID (cached, 0 N+1 queries).
     *
     * @return array<int, array{id: int, title: string, slug: string, url: string}>
     */
    function laca_cs_services_map(): array
    {
        $ver       = laca_cs_cache_version();
        $cache_key = 'services_map_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_cs');
        if (is_array($cached)) {
            return $cached;
        }

        $trans_key = 'laca_cs_smap_' . $ver;
        $trans     = get_transient($trans_key);
        if (is_array($trans)) {
            wp_cache_set($cache_key, $trans, 'laca_cs', HOUR_IN_SECONDS);
            return $trans;
        }

        $posts = get_posts([
            'post_type'              => 'service',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'orderby'                => ['menu_order' => 'ASC', 'title' => 'ASC'],
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        $map = [];
        if (is_array($posts)) {
            foreach ($posts as $svc) {
                if (!$svc instanceof \WP_Post) {
                    continue;
                }
                $sid       = (int) $svc->ID;
                $map[$sid] = [
                    'id'    => $sid,
                    'title' => (string) $svc->post_title,
                    'slug'  => (string) $svc->post_name,
                    'url'   => (string) get_permalink($sid),
                ];
            }
        }

        wp_cache_set($cache_key, $map, 'laca_cs', HOUR_IN_SECONDS);
        set_transient($trans_key, $map, 6 * HOUR_IN_SECONDS);

        return $map;
    }
}

if (!function_exists('laca_cs_counts_by_service')) {
    /**
     * Count published `case_study` posts grouped by `_cs_primary_service` in 1 SQL query (cached).
     *
     * @return array<int, int> Map of [service_id => count].
     */
    function laca_cs_counts_by_service(): array
    {
        $ver       = laca_cs_cache_version();
        $cache_key = 'counts_by_svc_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_cs');
        if (is_array($cached)) {
            return $cached;
        }

        $trans_key = 'laca_cs_cnt_' . $ver;
        $trans     = get_transient($trans_key);
        if (is_array($trans)) {
            wp_cache_set($cache_key, $trans, 'laca_cs', HOUR_IN_SECONDS);
            return $trans;
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached via wp_cache + versioned transient
        $rows = $wpdb->get_results(
            "SELECT pm.meta_value AS service_id, COUNT(DISTINCT p.ID) AS cnt
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type = 'case_study'
               AND p.post_status = 'publish'
               AND p.post_password = ''
               AND pm.meta_key = '_cs_primary_service'
               AND pm.meta_value != ''
             GROUP BY pm.meta_value",
            ARRAY_A
        );

        $counts = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $sid = absint($row['service_id'] ?? 0);
                $cnt = absint($row['cnt'] ?? 0);
                if ($sid > 0 && $cnt > 0) {
                    $counts[$sid] = $cnt;
                }
            }
        }

        wp_cache_set($cache_key, $counts, 'laca_cs', HOUR_IN_SECONDS);
        set_transient($trans_key, $counts, 6 * HOUR_IN_SECONDS);

        return $counts;
    }
}

if (!function_exists('laca_cs_read_complex_metrics')) {
    /**
     * Read `cs_metrics` from already-primed `wp_postmeta` cache (0 Carbon Fields N+1 SQL).
     * Falls back to `carbon_get_post_meta()` only if raw Carbon keys are absent.
     * Enforces rule: metrics without a non-empty `source` are omitted.
     *
     * @param int $post_id Case study post ID.
     * @return array<int, array{label: string, before: string, after: string, unit: string, source: string}>
     */
    function laca_cs_read_complex_metrics(int $post_id): array
    {
        $all_meta = get_post_meta($post_id);
        $grouped  = [];

        if (is_array($all_meta)) {
            foreach ($all_meta as $mkey => $values) {
                if (preg_match('/^_cs_metrics\|(label|before|after|unit|source)\|(\d+)\|\d+\|value$/', (string) $mkey, $m)) {
                    $field = $m[1];
                    $idx   = (int) $m[2];
                    $val   = is_array($values) && isset($values[0]) ? $values[0] : '';
                    $grouped[$idx][$field] = sanitize_text_field(trim((string) $val));
                }
            }
        }

        if (empty($grouped) && function_exists('carbon_get_post_meta')) {
            $cf = carbon_get_post_meta($post_id, 'cs_metrics');
            if (is_array($cf)) {
                foreach ($cf as $idx => $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $grouped[(int) $idx] = [
                        'label'  => sanitize_text_field(trim((string) ($row['label'] ?? ''))),
                        'before' => sanitize_text_field(trim((string) ($row['before'] ?? ''))),
                        'after'  => sanitize_text_field(trim((string) ($row['after'] ?? ''))),
                        'unit'   => sanitize_text_field(trim((string) ($row['unit'] ?? ''))),
                        'source' => sanitize_text_field(trim((string) ($row['source'] ?? ''))),
                    ];
                }
            }
        }

        ksort($grouped);

        $valid = [];
        foreach ($grouped as $item) {
            $label  = (string) ($item['label'] ?? '');
            $before = (string) ($item['before'] ?? '');
            $after  = (string) ($item['after'] ?? '');
            $unit   = (string) ($item['unit'] ?? '');
            $source = (string) ($item['source'] ?? '');

            // Spec rule: metrics with numbers MUST have a source; omit if source or after value is empty.
            if ($after === '' || $source === '') {
                continue;
            }

            $valid[] = [
                'label'  => $label,
                'before' => $before,
                'after'  => $after,
                'unit'   => $unit,
                'source' => $source,
            ];

            if (count($valid) >= 4) {
                break;
            }
        }

        return $valid;
    }
}

if (!function_exists('laca_cs_read_multikey_ids')) {
    /**
     * Read Carbon Fields multiselect / media_gallery integer IDs from primed `wp_postmeta` (0 N+1 SQL).
     *
     * @param int    $post_id    Post ID.
     * @param string $field_name Carbon field name without underscore.
     * @return int[]
     */
    function laca_cs_read_multikey_ids(int $post_id, string $field_name): array
    {
        $all_meta = get_post_meta($post_id);
        $indexed  = [];
        $pattern  = '/^_' . preg_quote($field_name, '/') . '\|\|\|(\d+)\|value$/';

        if (is_array($all_meta)) {
            foreach ($all_meta as $mkey => $values) {
                if (preg_match($pattern, (string) $mkey, $m)) {
                    $idx = (int) $m[1];
                    $val = is_array($values) && isset($values[0]) ? absint($values[0]) : 0;
                    if ($val > 0) {
                        $indexed[$idx] = $val;
                    }
                }
            }
        }

        if (!empty($indexed)) {
            ksort($indexed);
            return array_values(array_unique($indexed));
        }

        if (function_exists('carbon_get_post_meta')) {
            $cf = carbon_get_post_meta($post_id, $field_name);
            if (is_array($cf)) {
                return array_values(array_unique(array_filter(array_map('absint', $cf))));
            }
        }

        return [];
    }
}

if (!function_exists('laca_cs_meta')) {
    /**
     * Read & sanitize all case study metadata for a post (cached in-memory per request, 0 N+1 SQL).
     *
     * @param int $post_id Case study post ID.
     * @return array{
     *     client: string,
     *     anonymous: bool,
     *     industry: string,
     *     primary_service: int,
     *     services: int[],
     *     year: string,
     *     duration: string,
     *     url: string,
     *     outcome: string,
     *     metrics: array<int, array{label: string, before: string, after: string, unit: string, source: string}>,
     *     quote: string,
     *     quote_name: string,
     *     quote_role: string,
     *     quote_avatar: int,
     *     before_img: int,
     *     after_img: int,
     *     gallery: int[],
     *     stack: string[]
     * }
     */
    function laca_cs_meta(int $post_id): array
    {
        static $memo = [];
        if (isset($memo[$post_id])) {
            return $memo[$post_id];
        }

        $read_str = static function (string $key) use ($post_id): string {
            $raw = get_post_meta($post_id, '_' . $key, true);
            return is_scalar($raw) ? sanitize_text_field(trim((string) $raw)) : '';
        };

        $anon_raw  = $read_str('cs_anonymous');
        $anonymous = ($anon_raw === 'yes' || $anon_raw === '1' || $anon_raw === 'true');

        $raw_url = get_post_meta($post_id, '_cs_url', true);
        $url     = is_scalar($raw_url) ? esc_url_raw(trim((string) $raw_url)) : '';

        $raw_outcome = get_post_meta($post_id, '_cs_outcome', true);
        $outcome     = is_scalar($raw_outcome) ? sanitize_textarea_field(trim((string) $raw_outcome)) : '';

        $raw_quote = get_post_meta($post_id, '_cs_quote', true);
        $quote     = is_scalar($raw_quote) ? sanitize_textarea_field(trim((string) $raw_quote)) : '';

        $stack_raw = $read_str('cs_stack');
        $stack     = $stack_raw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $stack_raw)), static fn($s) => $s !== ''))
            : [];

        $gallery = array_values(array_filter(
            laca_cs_read_multikey_ids($post_id, 'cs_gallery'),
            static fn(int $aid): bool => $aid > 0
        ));

        $meta = [
            'client'          => $read_str('cs_client'),
            'anonymous'       => $anonymous,
            'industry'        => $read_str('cs_industry'),
            'primary_service' => absint($read_str('cs_primary_service')),
            'services'        => laca_cs_read_multikey_ids($post_id, 'cs_services'),
            'year'            => preg_replace('/[^0-9]/', '', $read_str('cs_year')) ?: '',
            'duration'        => $read_str('cs_duration'),
            'url'             => $url,
            'outcome'         => $outcome,
            'metrics'         => laca_cs_read_complex_metrics($post_id),
            'quote'           => $quote,
            'quote_name'      => $read_str('cs_quote_name'),
            'quote_role'      => $read_str('cs_quote_role'),
            'quote_avatar'    => absint($read_str('cs_quote_avatar')),
            'before_img'      => absint($read_str('cs_before')),
            'after_img'       => absint($read_str('cs_after')),
            'gallery'         => $gallery,
            'stack'           => $stack,
        ];

        $memo[$post_id] = $meta;
        return $meta;
    }
}

if (!function_exists('laca_cs_display_client')) {
    /**
     * Return client display label (replaces with `industry` when `cs_anonymous` is active).
     */
    function laca_cs_display_client(array $meta): string
    {
        if (!empty($meta['anonymous'])) {
            return (string) ($meta['industry'] ?? '');
        }
        $client = (string) ($meta['client'] ?? '');
        return $client !== '' ? $client : (string) ($meta['industry'] ?? '');
    }
}

if (!function_exists('laca_cs_normalize_match_text')) {
    /**
     * Normalize text for typographic/entity-insensitive matching when scrubbing or detecting client leaks.
     *
     * Decodes HTML entities, folds curly quotes/apostrophes (`’‘ʼ`), double quotes (`“”`),
     * dashes (`–—`), and collapses NBSP/whitespace runs to a single ASCII space.
     */
    function laca_cs_normalize_match_text(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $folded  = str_replace(
            ["\u{2019}", "\u{2018}", "\u{02BC}", "\u{2032}", "\u{201C}", "\u{201D}", "\u{2033}", "\u{2013}", "\u{2014}", "\u{2212}"],
            ["'", "'", "'", "'", '"', '"', '"', '-', '-', '-'],
            $decoded
        );
        $folded  = (string) preg_replace('/-+/', '-', $folded);
        $folded  = (string) preg_replace('/[\s\x{00A0}]+/u', ' ', $folded);

        return trim($folded);
    }
}

if (!function_exists('laca_cs_build_client_regex')) {
    /**
     * Build a Unicode case-insensitive regex matching `$client` across typographic/entity/whitespace variants
     * so only the matching span is replaced and untouched text keeps its original formatting.
     */
    function laca_cs_build_client_regex(string $client, bool $match_html_entities = false): string
    {
        $norm = laca_cs_normalize_match_text($client);
        if ($norm === '') {
            return '';
        }

        $chars = preg_split('//u', $norm, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars) || empty($chars)) {
            return '';
        }

        $parts = [];
        foreach ($chars as $ch) {
            if ($ch === "'") {
                $parts[] = $match_html_entities
                    ? '(?:[\'\x{2019}\x{2018}\x{02BC}\x{2032}]|&#0*39;|&#x0*27;|&apos;|&#0*8217;|&#x0*2019;|&rsquo;|&#0*8216;|&#x0*2018;|&lsquo;)'
                    : '[\'\x{2019}\x{2018}\x{02BC}\x{2032}]';
            } elseif ($ch === '"') {
                $parts[] = $match_html_entities
                    ? '(?:["\x{201C}\x{201D}\x{2033}]|&quot;|&#0*34;|&#x0*22;|&#0*8220;|&#x0*201c;|&ldquo;|&#0*8221;|&#x0*201d;|&rdquo;)'
                    : '["\x{201C}\x{201D}\x{2033}]';
            } elseif ($ch === '-') {
                $parts[] = $match_html_entities
                    ? '(?:[-\x{2013}\x{2014}\x{2212}]|&ndash;|&mdash;|&#0*8211;|&#0*8212;|&#x0*2013;|&#x0*2014;)+'
                    : '[-\x{2013}\x{2014}\x{2212}]+';
            } elseif ($ch === '&') {
                $parts[] = $match_html_entities ? '(?:&amp;|&#0*38;|&#x0*26;|&)' : '&';
            } elseif ($ch === ' ') {
                $parts[] = $match_html_entities
                    ? '(?:[\s\x{00A0}]|&nbsp;|&#0*160;|&#x0*a0;)+'
                    : '[\s\x{00A0}]+';
            } else {
                $parts[] = preg_quote($ch, '/');
            }
        }

        return '/' . implode('', $parts) . '/iu';
    }
}

if (!function_exists('laca_cs_scrub_client')) {
    /**
     * Scrub `cs_client` from a string when `cs_anonymous` is active.
     *
     * Matches across normalized typographic quotes, dashes, entities, and whitespace runs
     * while preserving untouched formatting elsewhere. Uses `preg_replace_callback` so `$1`/`\1`
     * in `$replacement` are never treated as backreferences.
     * Always escapes the replacement with `esc_html()` and re-encodes any entity-decoded
     * safety-net output via `htmlspecialchars(..., ENT_QUOTES | ENT_HTML5, 'UTF-8', false)`
     * so decoded HTML tags (e.g. `&lt;script&gt;`) can never become executable markup.
     */
    function laca_cs_scrub_client(string $text, array $meta): string
    {
        if (empty($meta['anonymous'])) {
            return $text;
        }
        $client = trim((string) ($meta['client'] ?? ''));
        if ($client === '' || $text === '') {
            return $text;
        }
        $replacement = trim((string) ($meta['industry'] ?? ''));
        if ($replacement === '') {
            $replacement = __('khách hàng', 'laca');
        }

        $escaped_replacement = esc_html($replacement);
        $pattern             = laca_cs_build_client_regex($client, true);
        if ($pattern === '') {
            return $text;
        }

        $result = preg_replace_callback($pattern, static fn(): string => $escaped_replacement, $text);
        $out    = is_string($result) ? $result : $text;

        // Safety net if exotic numeric entities hid characters inside text.
        // Re-encode with htmlspecialchars (double_encode=false) so we NEVER return raw decoded HTML.
        $client_norm = laca_cs_normalize_match_text($client);
        if ($client_norm !== '' && mb_stripos(laca_cs_normalize_match_text($out), $client_norm) !== false) {
            $decoded      = html_entity_decode($out, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $plain_pat    = laca_cs_build_client_regex($client, false);
            $decoded_done = $plain_pat !== ''
                ? preg_replace_callback($plain_pat, static fn(): string => $replacement, $decoded)
                : $decoded;
            if (is_string($decoded_done)) {
                return htmlspecialchars($decoded_done, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
            }
        }

        return $out;
    }
}

if (!function_exists('laca_cs_scrub_client_html')) {
    /**
     * Scrub `cs_client` safely inside rendered HTML when `cs_anonymous` is active.
     *
     * Only replaces in text nodes (using `esc_html($replacement)`) and in text attributes
     * (`alt`, `title`, `aria-label`) via `WP_HTML_Tag_Processor` (which auto-escapes attribute values).
     * Matches across entity-encoded and texturized variants (`’‘ʼ`, `“”`, `–—`, `&nbsp;`) without
     * altering untouched text. Never touches tag names, attribute names, `href`, `src`, `class`,
     * or `<script>`/`<style>` contents.
     */
    function laca_cs_scrub_client_html(string $html, array $meta): string
    {
        if (empty($meta['anonymous']) || $html === '') {
            return $html;
        }

        $client = trim((string) ($meta['client'] ?? ''));
        if ($client === '') {
            return $html;
        }

        $replacement = trim((string) ($meta['industry'] ?? ''));
        if ($replacement === '') {
            $replacement = __('khách hàng', 'laca');
        }

        $escaped_replacement = esc_html($replacement);
        $html_pattern        = laca_cs_build_client_regex($client, true);
        $plain_pattern       = laca_cs_build_client_regex($client, false);
        $client_norm         = laca_cs_normalize_match_text($client);

        if ($html_pattern === '') {
            return $html;
        }

        $text_attrs = ['alt', 'title', 'aria-label'];
        $chunks     = wp_html_split($html);
        $in_raw_tag = '';

        foreach ($chunks as &$chunk) {
            if ($chunk === '') {
                continue;
            }

            if ($chunk[0] === '<') {
                // Track `<script>` / `<style>` blocks so we never mutate inline code.
                if (preg_match('/^<\s*(script|style)\b/i', $chunk, $m)) {
                    $in_raw_tag = strtolower($m[1]);
                    continue;
                }
                if ($in_raw_tag !== '' && preg_match('/^<\s*\/\s*' . preg_quote($in_raw_tag, '/') . '\b/i', $chunk)) {
                    $in_raw_tag = '';
                    continue;
                }
                if ($in_raw_tag !== '' || str_starts_with($chunk, '<!--') || str_starts_with($chunk, '</')) {
                    continue;
                }

                if (class_exists('\WP_HTML_Tag_Processor')) {
                    $processor = new \WP_HTML_Tag_Processor($chunk);
                    if ($processor->next_tag()) {
                        $changed = false;
                        foreach ($text_attrs as $attr_name) {
                            $val = $processor->get_attribute($attr_name);
                            if (is_string($val) && $val !== '') {
                                $scrubbed = laca_cs_scrub_client($val, $meta);
                                if ($scrubbed !== $val) {
                                    // set_attribute() expects raw text and performs attribute escaping itself.
                                    $processor->set_attribute(
                                        $attr_name,
                                        html_entity_decode($scrubbed, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                    );
                                    $changed = true;
                                }
                            }
                        }
                        if ($changed) {
                            $chunk = $processor->get_updated_html();
                        }
                    }
                }
                continue;
            }

            if ($in_raw_tag !== '') {
                continue;
            }

            $updated = preg_replace_callback($html_pattern, static fn(): string => $escaped_replacement, $chunk);
            if (is_string($updated)) {
                $chunk = $updated;
            }

            // Safety net when arbitrary numeric entities hid letters inside the text node.
            if ($client_norm !== '' && mb_stripos(laca_cs_normalize_match_text($chunk), $client_norm) !== false) {
                $decoded  = html_entity_decode($chunk, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $replaced = $plain_pattern !== ''
                    ? preg_replace_callback($plain_pattern, static fn(): string => $replacement, $decoded)
                    : $decoded;
                if (is_string($replaced)) {
                    $chunk = esc_html($replaced);
                }
            }
        }
        unset($chunk);

        return implode('', $chunks);
    }
}

if (!function_exists('laca_cs_detect_anonymous_leaks')) {
    /**
     * Detect places where `cs_client` (or its sanitized slug) still appears on an anonymous case study,
     * as well as `cs_url` or metrics leaking client info.
     *
     * Checks `cs_url`, `post_name`, `post_title`, `post_content`, `post_excerpt`, `cs_metrics`
     * (label/source), and alt/caption/filename of featured image, `cs_gallery`, `cs_before`,
     * `cs_after`, and `cs_quote_avatar`.
     *
     * @param int $post_id Case study post ID.
     * @return string[] Translated labels of leaked locations (empty if none or not anonymous).
     */
    function laca_cs_detect_anonymous_leaks(int $post_id): array
    {
        $post = get_post($post_id);
        if (!$post instanceof \WP_Post || $post->post_type !== 'case_study') {
            return [];
        }

        $meta = laca_cs_meta($post_id);
        if (empty($meta['anonymous'])) {
            return [];
        }

        $leaks = [];

        if (!empty($meta['url'])) {
            $leaks[] = __('Link website', 'laca');
        }

        $client = trim((string) ($meta['client'] ?? ''));
        if ($client === '') {
            return array_values(array_unique($leaks));
        }

        $client_norm   = laca_cs_normalize_match_text($client);
        $client_slug   = sanitize_title($client_norm);
        $industry_slug = sanitize_title(laca_cs_normalize_match_text((string) ($meta['industry'] ?? '')));

        // Distinctive brand remainder when client name includes industry words (e.g. "Nha Khoa BrandXYZ").
        $brand_slug = '';
        if ($client_slug !== '' && $industry_slug !== '') {
            $industry_parts = array_filter(explode('-', $industry_slug));
            $client_parts   = array_values(array_filter(
                explode('-', $client_slug),
                static fn(string $tok): bool => $tok !== '' && !in_array($tok, $industry_parts, true)
            ));
            $candidate = implode('-', $client_parts);
            if (strlen($candidate) >= 5 && $candidate !== $client_slug) {
                $brand_slug = $candidate;
            }
        }

        $has_text = static function (string $haystack) use ($client_norm, $brand_slug): bool {
            if ($haystack === '') {
                return false;
            }
            $norm = laca_cs_normalize_match_text($haystack);
            if ($client_norm !== '' && mb_stripos($norm, $client_norm) !== false) {
                return true;
            }
            if ($brand_slug !== '' && mb_stripos(sanitize_title($norm), $brand_slug) !== false) {
                return true;
            }
            return false;
        };

        $has_slug = static function (string $haystack) use ($client_norm, $client_slug, $brand_slug): bool {
            if ($haystack === '') {
                return false;
            }
            $norm = laca_cs_normalize_match_text($haystack);
            if ($client_norm !== '' && mb_stripos($norm, $client_norm) !== false) {
                return true;
            }
            if ($client_slug !== '' && mb_stripos($norm, $client_slug) !== false) {
                return true;
            }
            if ($brand_slug !== '' && mb_stripos($norm, $brand_slug) !== false) {
                return true;
            }
            return false;
        };

        if ($has_slug((string) $post->post_name)) {
            $leaks[] = __('Đường dẫn', 'laca');
        }
        if ($has_text((string) $post->post_title)) {
            $leaks[] = __('Tiêu đề', 'laca');
        }
        $raw_content = (string) $post->post_content;
        if ($has_text($raw_content) || $has_text(wp_strip_all_tags($raw_content))) {
            $leaks[] = __('Nội dung', 'laca');
        }
        if ($has_text((string) $post->post_excerpt)) {
            $leaks[] = __('Tóm tắt', 'laca');
        }

        if (!empty($meta['metrics']) && is_array($meta['metrics'])) {
            foreach ($meta['metrics'] as $m) {
                if (!is_array($m)) {
                    continue;
                }
                if (
                    $has_text((string) ($m['label'] ?? ''))
                    || $has_text((string) ($m['source'] ?? ''))
                    || $has_text((string) ($m['before'] ?? ''))
                    || $has_text((string) ($m['after'] ?? ''))
                ) {
                    $leaks[] = __('Số liệu', 'laca');
                    break;
                }
            }
        }

        $att_ids = array_values(array_unique(array_filter(array_map('absint', array_merge(
            [
                (int) get_post_thumbnail_id($post_id),
                (int) ($meta['before_img'] ?? 0),
                (int) ($meta['after_img'] ?? 0),
                (int) ($meta['quote_avatar'] ?? 0),
            ],
            is_array($meta['gallery'] ?? null) ? $meta['gallery'] : []
        )))));

        if (!empty($att_ids)) {
            _prime_post_caches($att_ids, false, true);

            $leak_alt     = false;
            $leak_caption = false;
            $leak_file    = false;

            foreach ($att_ids as $aid) {
                $att = get_post($aid);
                if (!$att instanceof \WP_Post) {
                    continue;
                }

                if (!$leak_alt) {
                    $alt = (string) get_post_meta($aid, '_wp_attachment_image_alt', true);
                    if ($has_text($alt)) {
                        $leak_alt = true;
                    }
                }

                if (!$leak_caption && $has_text((string) $att->post_excerpt)) {
                    $leak_caption = true;
                }

                if (!$leak_file) {
                    $file_path = (string) get_attached_file($aid);
                    if ($file_path === '') {
                        $file_path = (string) get_post_meta($aid, '_wp_attached_file', true);
                    }
                    $filename = $file_path !== '' ? basename($file_path) : '';
                    $stem     = $filename !== '' ? sanitize_title((string) pathinfo($filename, PATHINFO_FILENAME)) : '';
                    if ($has_slug($filename) || ($stem !== '' && $has_slug($stem))) {
                        $leak_file = true;
                    }
                }
            }

            if ($leak_alt) {
                $leaks[] = __('Ảnh: văn bản thay thế (alt)', 'laca');
            }
            if ($leak_caption) {
                $leaks[] = __('Ảnh: chú thích', 'laca');
            }
            if ($leak_file) {
                $leaks[] = __('Ảnh: tên file', 'laca');
            }
        }

        return array_values(array_unique($leaks));
    }
}

if (!function_exists('laca_cs_format_metric_value')) {
    /**
     * Format a metric number + unit cleanly (e.g. "1.6s" or "+140%").
     */
    function laca_cs_format_metric_value(string $val, string $unit = ''): string
    {
        $val  = trim($val);
        $unit = trim($unit);
        if ($val === '') {
            return '';
        }
        if ($unit === '') {
            return $val;
        }
        // No space before %, s, ms, x; space before words like "điểm", "lượt/tháng"
        $tight_units = ['%', 's', 'ms', 'x', '×', 'k', 'M'];
        $sep         = in_array($unit, $tight_units, true) ? '' : ' ';
        return $val . $sep . $unit;
    }
}

if (!function_exists('laca_cs_headline_metric')) {
    /**
     * Return the primary headline outcome metric (`cs_metrics[0]`) for a case study,
     * formatted as "before → after" when `before` is present, or "after" otherwise.
     * Respects `cs_anonymous` client scrubbing.
     *
     * @param int $post_id Case study post ID.
     * @return array{headline: string, label: string, before: string, after: string, source: string} Empty array when no metric exists.
     */
    function laca_cs_headline_metric(int $post_id): array
    {
        if ($post_id <= 0) {
            return [];
        }
        $meta = laca_cs_meta($post_id);
        if (empty($meta['metrics'][0]) || !is_array($meta['metrics'][0])) {
            return [];
        }

        $m      = $meta['metrics'][0];
        $scrub  = static fn(string $v): string => function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client($v, $meta) : $v;
        $before = $scrub(trim((string) ($m['before'] ?? '')));
        $after  = $scrub(trim((string) ($m['after'] ?? '')));
        $unit   = $scrub(trim((string) ($m['unit'] ?? '')));
        $label  = $scrub(trim((string) ($m['label'] ?? '')));
        $source = $scrub(trim((string) ($m['source'] ?? '')));

        if ($after === '') {
            return [];
        }

        $after_fmt  = laca_cs_format_metric_value($after, $unit);
        $before_fmt = '';
        if ($before !== '') {
            // Append unit to `before` only for physical units or absolute % (never relative +X% / -X% deltas)
            $is_relative_pct = $unit === '%' && (str_starts_with($after, '+') || str_starts_with($after, '-'));
            $unit_on_before  = preg_match('/^\d+(?:[.,]\d+)?$/', $before)
                && in_array($unit, ['s', 'ms', '%', 'điểm', 'giây'], true)
                && !$is_relative_pct;
            $before_fmt      = $unit_on_before ? laca_cs_format_metric_value($before, $unit) : $before;
        }

        $headline = $before_fmt !== '' ? ($before_fmt . ' → ' . $after_fmt) : $after_fmt;

        return [
            'headline' => $headline,
            'label'    => $label,
            'before'   => $before_fmt,
            'after'    => $after_fmt,
            'source'   => $source,
        ];
    }
}

if (!function_exists('laca_cs_headline_metrics_by_service')) {
    /**
     * Batch-fetch one representative headline metric per `service` ID (cached, 0 N+1 in service archive loop).
     *
     * @return array<int, array{headline: string, label: string, post_id: int, url: string}>
     */
    function laca_cs_headline_metrics_by_service(): array
    {
        $ver       = laca_cs_cache_version();
        $cache_key = 'headline_metrics_by_svc_v' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_cs');
        if (is_array($cached)) {
            return $cached;
        }

        $posts = get_posts([
            'post_type'              => 'case_study',
            'post_status'            => 'publish',
            'has_password'           => false,
            'posts_per_page'         => 50,
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        $map = [];
        if (is_array($posts)) {
            foreach ($posts as $cs) {
                if (!$cs instanceof \WP_Post) {
                    continue;
                }
                $cid     = (int) $cs->ID;
                $meta    = laca_cs_meta($cid);
                $svc_ids = array_values(array_unique(array_filter(array_merge(
                    [(int) ($meta['primary_service'] ?? 0)],
                    is_array($meta['services'] ?? null) ? $meta['services'] : []
                ))));
                if (empty($svc_ids)) {
                    continue;
                }
                $hm = laca_cs_headline_metric($cid);
                if (empty($hm['headline'])) {
                    continue;
                }
                foreach ($svc_ids as $sid) {
                    if (!isset($map[$sid])) {
                        $map[$sid] = [
                            'headline' => $hm['headline'],
                            'label'    => $hm['label'],
                            'post_id'  => $cid,
                            'url'      => (string) get_permalink($cid),
                        ];
                    }
                }
            }
        }

        wp_cache_set($cache_key, $map, 'laca_cs', HOUR_IN_SECONDS);
        return $map;
    }
}

if (!function_exists('laca_cs_prime_posts')) {
    /**
     * Prime post, meta, and featured thumbnail caches in batch for an array of case study posts.
     *
     * @param \WP_Post[] $posts Posts to prime.
     */
    function laca_cs_prime_posts(array $posts): void
    {
        if (empty($posts)) {
            return;
        }
        update_post_caches($posts, 'case_study', false, true);

        $thumb_ids = [];
        foreach ($posts as $p) {
            if ($p instanceof \WP_Post) {
                $tid = (int) get_post_thumbnail_id((int) $p->ID);
                if ($tid > 0) {
                    $thumb_ids[] = $tid;
                }
            }
        }
        if (!empty($thumb_ids)) {
            _prime_post_caches(array_values(array_unique($thumb_ids)), false, true);
        }
    }
}

if (!function_exists('laca_cs_for_service')) {
    /**
     * Fetch up to `$limit` case studies for a service page (`single-service.php`).
     *
     * Priority:
     * 1. Manual `service_case_studies` Carbon association on the service (preserves order).
     * 2. Fallback: published `case_study` posts where `_cs_primary_service = $service_id`.
     *
     * Minimizes SQL queries (<= 2 queries total, `no_found_rows => true`, batch cache priming).
     *
     * @param int $service_id Service post ID.
     * @param int $limit      Max posts (default 3).
     * @return \WP_Post[]
     */
    function laca_cs_for_service(int $service_id, int $limit = 3): array
    {
        if ($service_id <= 0) {
            return [];
        }

        $ver       = laca_cs_cache_version();
        $cache_key = 'svc_cases_' . $service_id . '_' . $limit . '_v' . $ver;
        $trans_key = 'laca_cs_svc_' . $service_id . '_' . $limit . '_' . $ver;

        $cached = wp_cache_get($cache_key, 'laca_cs');
        if (!is_array($cached)) {
            $trans = get_transient($trans_key);
            if (is_array($trans)) {
                $cached = $trans;
                wp_cache_set($cache_key, $cached, 'laca_cs', HOUR_IN_SECONDS);
            }
        }

        if (is_array($cached) && isset($cached['post_ids']) && is_array($cached['post_ids'])) {
            $post_ids  = array_values(array_filter(array_map('absint', $cached['post_ids'])));
            $thumb_ids = isset($cached['thumb_ids']) && is_array($cached['thumb_ids'])
                ? array_values(array_filter(array_map('absint', $cached['thumb_ids'])))
                : [];
            if (empty($post_ids)) {
                return [];
            }

            // Prime BOTH case study posts and their thumbnail attachments in a single batch (2 SQL queries total).
            _prime_post_caches(array_values(array_unique(array_merge($post_ids, $thumb_ids))), false, true);

            $posts = [];
            foreach ($post_ids as $cid) {
                $p = get_post($cid);
                if ($p instanceof \WP_Post && $p->post_status === 'publish' && $p->post_password === '') {
                    $posts[] = $p;
                }
            }
            return $posts;
        }

        // Read manual Carbon association from primed service postmeta without extra Carbon SQL.
        $manual_ids = [];
        $all_meta   = get_post_meta($service_id);
        if (is_array($all_meta)) {
            $indexed = [];
            foreach ($all_meta as $mkey => $values) {
                if (preg_match('/^_service_case_studies\|\|\|(\d+)\|id$/', (string) $mkey, $m)) {
                    $idx = (int) $m[1];
                    $val = is_array($values) && isset($values[0]) ? absint($values[0]) : 0;
                    if ($val > 0) {
                        $indexed[$idx] = $val;
                    }
                }
            }
            if (!empty($indexed)) {
                ksort($indexed);
                $manual_ids = array_slice(array_values(array_unique($indexed)), 0, $limit);
            }
        }

        $posts = [];
        if (!empty($manual_ids)) {
            $q = new \WP_Query([
                'post_type'              => 'case_study',
                'post_status'            => 'publish',
                'has_password'           => false,
                'post__in'               => $manual_ids,
                'orderby'                => 'post__in',
                'posts_per_page'         => $limit,
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
                'update_post_meta_cache' => true,
            ]);
            $posts = is_array($q->posts) ? $q->posts : [];
        }

        if (empty($posts)) {
            $q = new \WP_Query([
                'post_type'              => 'case_study',
                'post_status'            => 'publish',
                'has_password'           => false,
                'posts_per_page'         => $limit,
                'orderby'                => ['menu_order' => 'ASC', 'date' => 'DESC'],
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
                'update_post_meta_cache' => true,
                'meta_query'             => [[
                    'key'     => '_cs_primary_service',
                    'value'   => (string) $service_id,
                    'compare' => '=',
                ]],
            ]);
            $posts = is_array($q->posts) ? $q->posts : [];
        }

        $post_ids  = [];
        $thumb_ids = [];
        if (!empty($posts)) {
            laca_cs_prime_posts($posts);
            foreach ($posts as $p) {
                if ($p instanceof \WP_Post) {
                    $pid        = (int) $p->ID;
                    $post_ids[] = $pid;
                    $tid        = (int) get_post_thumbnail_id($pid);
                    if ($tid > 0) {
                        $thumb_ids[] = $tid;
                    }
                }
            }
        }

        $payload = [
            'post_ids'  => $post_ids,
            'thumb_ids' => array_values(array_unique($thumb_ids)),
        ];
        wp_cache_set($cache_key, $payload, 'laca_cs', HOUR_IN_SECONDS);
        set_transient($trans_key, $payload, 6 * HOUR_IN_SECONDS);

        return $posts;
    }
}

if (!function_exists('laca_cs_related')) {
    /**
     * Fetch up to `$limit` related case studies sharing the same primary service (excluding current post).
     *
     * @param int $post_id    Current case study ID.
     * @param int $service_id Primary service ID.
     * @param int $limit      Max items (default 2).
     * @return \WP_Post[]
     */
    function laca_cs_related(int $post_id, int $service_id, int $limit = 2): array
    {
        if ($service_id <= 0) {
            return [];
        }

        $q = new \WP_Query([
            'post_type'              => 'case_study',
            'post_status'            => 'publish',
            'has_password'           => false,
            'post__not_in'           => [$post_id],
            'posts_per_page'         => $limit,
            'orderby'                => ['menu_order' => 'ASC', 'date' => 'DESC'],
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'update_post_meta_cache' => true,
            'meta_query'             => [[
                'key'     => '_cs_primary_service',
                'value'   => (string) $service_id,
                'compare' => '=',
            ]],
        ]);

        $posts = is_array($q->posts) ? $q->posts : [];
        if (!empty($posts)) {
            laca_cs_prime_posts($posts);
        }

        return $posts;
    }
}

// =============================================================================
// SEO: Article Schema (never Review/AggregateRating) & Anonymous Client Scrub
// =============================================================================

if (!function_exists('laca_cs_scrub_array_recursive')) {
    /**
     * Recursively scrub `cs_client` from schema arrays and strip forbidden Review/AggregateRating nodes.
     */
    function laca_cs_scrub_array_recursive(mixed $data, array $meta): mixed
    {
        if (is_string($data)) {
            return laca_cs_scrub_client($data, $meta);
        }
        if (!is_array($data)) {
            return $data;
        }

        $forbidden_types = ['Review', 'AggregateRating'];
        foreach ($data as $k => $v) {
            if (is_array($v) && isset($v['@type'])) {
                $types = is_array($v['@type']) ? $v['@type'] : [$v['@type']];
                if (!empty(array_intersect($types, $forbidden_types))) {
                    unset($data[$k]);
                    continue;
                }
            }
            if ($k === 'review' || $k === 'aggregateRating') {
                unset($data[$k]);
                continue;
            }
            $data[$k] = laca_cs_scrub_array_recursive($v, $meta);
        }

        return $data;
    }
}

add_filter('laca_seo/json_ld', static function (array $data): array {
    if (!is_singular('case_study') || post_password_required()) {
        return $data;
    }

    $post_id = (int) get_queried_object_id();
    $post    = get_post($post_id);
    if (!$post instanceof \WP_Post) {
        return $data;
    }

    $meta        = laca_cs_meta($post_id);
    $permalink   = (string) get_permalink($post_id);
    $headline    = laca_cs_scrub_client((string) get_the_title($post_id), $meta);
    $description = $meta['outcome'] !== ''
        ? $meta['outcome']
        : wp_strip_all_tags((string) get_the_excerpt($post_id));
    $description = laca_cs_scrub_client($description, $meta);
    $image_url   = (string) get_the_post_thumbnail_url($post_id, 'large');
    $site_name   = (string) get_bloginfo('name');

    // Remove any conflicting generic singular/review entity before setting clean Article schema.
    unset($data['richSnippet'], $data['Article'], $data['BlogPosting'], $data['Review']);

    $article = [
        '@type'            => 'Article',
        '@id'              => $permalink . '#article',
        'headline'         => $headline,
        'description'      => $description,
        'datePublished'    => (string) get_the_date('c', $post_id),
        'dateModified'     => (string) get_the_modified_date('c', $post_id),
        'inLanguage'       => (string) get_bloginfo('language'),
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id'   => $permalink,
        ],
        'author'           => [
            '@type' => 'Organization',
            'name'  => $site_name,
            'url'   => home_url('/'),
        ],
        'publisher'        => [
            '@type' => 'Organization',
            'name'  => $site_name,
            'url'   => home_url('/'),
        ],
    ];

    if ($image_url !== '') {
        $article['image'] = [
            '@type' => 'ImageObject',
            'url'   => $image_url,
        ];
    }

    $data['CaseStudyArticle'] = $article;

    return laca_cs_scrub_array_recursive($data, $meta);
}, 25, 1);

add_filter('laca_seo/schema/validated_data', static function (mixed $data): mixed {
    if (!is_singular('case_study')) {
        return $data;
    }
    $meta = laca_cs_meta((int) get_queried_object_id());
    return laca_cs_scrub_array_recursive($data, $meta);
}, 1000, 1);

// Scrub `cs_client` from SEO titles, descriptions, OG tags, and document title when `cs_anonymous` is active.
foreach ([
    'laca_seo/frontend/title',
    'laca_seo/frontend/description',
    'laca_seo/opengraph/facebook/og_title',
    'laca_seo/opengraph/facebook/og_description',
    'laca_seo/opengraph/twitter/title',
    'laca_seo/opengraph/twitter/description',
] as $laca_cs_seo_hook) {
    add_filter($laca_cs_seo_hook, static function ($val) {
        if (!is_singular('case_study') || !is_string($val) || $val === '') {
            return $val;
        }
        return laca_cs_scrub_client($val, laca_cs_meta((int) get_queried_object_id()));
    }, 99);
}

add_filter('the_title', static function ($title, $post_id = 0) {
    if (!is_string($title) || $title === '' || (is_admin() && !wp_doing_ajax())) {
        return $title;
    }
    $post_id = $post_id instanceof \WP_Post ? (int) $post_id->ID : (int) $post_id;
    if ($post_id <= 0 || get_post_type($post_id) !== 'case_study') {
        return $title;
    }
    if (current_user_can('edit_post', $post_id)) {
        return $title;
    }
    $meta = laca_cs_meta($post_id);
    if (empty($meta['anonymous'])) {
        return $title;
    }
    return laca_cs_scrub_client($title, $meta);
}, 20, 2);

add_filter('document_title_parts', static function ($parts) {
    if (!is_array($parts) || !is_singular('case_study')) {
        return $parts;
    }
    $meta = laca_cs_meta((int) get_queried_object_id());
    if (!empty($meta['anonymous']) && isset($parts['title']) && is_string($parts['title'])) {
        $parts['title'] = laca_cs_scrub_client($parts['title'], $meta);
    }
    return $parts;
}, 99);

add_filter('pre_get_document_title', static function ($title) {
    if (!is_string($title) || $title === '' || !is_singular('case_study')) {
        return $title;
    }
    $meta = laca_cs_meta((int) get_queried_object_id());
    return !empty($meta['anonymous']) ? laca_cs_scrub_client($title, $meta) : $title;
}, 25, 1);

add_filter('get_the_excerpt', static function ($excerpt, $post = null) {
    if (!is_string($excerpt) || $excerpt === '' || (is_admin() && !wp_doing_ajax())) {
        return $excerpt;
    }
    $post = get_post($post);
    if (!$post instanceof \WP_Post || $post->post_type !== 'case_study' || post_password_required($post)) {
        return $excerpt;
    }
    if (current_user_can('edit_post', $post->ID)) {
        return $excerpt;
    }
    $meta = laca_cs_meta((int) $post->ID);
    return !empty($meta['anonymous']) ? laca_cs_scrub_client_html($excerpt, $meta) : $excerpt;
}, 20, 2);

// =============================================================================
// REST API, oEmbed & RSS Feed Protection for Anonymous / Password-Protected Case Studies
// =============================================================================

add_filter('rest_prepare_case_study', static function (\WP_REST_Response $response, \WP_Post $post): \WP_REST_Response {
    if (current_user_can('edit_post', $post->ID)) {
        return $response;
    }

    $data = $response->get_data();
    if (!is_array($data)) {
        return $response;
    }

    // Never expose raw postmeta / Carbon fields to unauthenticated or non-editor REST consumers.
    unset($data['meta'], $data['carbon_fields']);
    foreach (array_keys($data) as $key) {
        if (is_string($key) && str_starts_with($key, 'cs_')) {
            unset($data[$key]);
        }
    }

    $meta = laca_cs_meta((int) $post->ID);

    // Always scrub title BEFORE password-required return so protected anonymous posts never leak client in title.
    if (!empty($meta['anonymous']) && isset($data['title']) && is_array($data['title'])) {
        if (isset($data['title']['rendered']) && is_string($data['title']['rendered'])) {
            $data['title']['rendered'] = laca_cs_scrub_client_html($data['title']['rendered'], $meta);
        }
        unset($data['title']['raw']);
    }

    if (post_password_required($post)) {
        if (isset($data['content']) && is_array($data['content'])) {
            $data['content']['rendered'] = '';
            unset($data['content']['raw']);
        }
        if (isset($data['excerpt']) && is_array($data['excerpt'])) {
            $data['excerpt']['rendered'] = '';
            unset($data['excerpt']['raw']);
        }
        $response->set_data($data);
        return $response;
    }

    if (!empty($meta['anonymous'])) {
        foreach (['excerpt', 'content'] as $field) {
            if (isset($data[$field]) && is_array($data[$field])) {
                if (isset($data[$field]['rendered']) && is_string($data[$field]['rendered'])) {
                    $data[$field]['rendered'] = laca_cs_scrub_client_html($data[$field]['rendered'], $meta);
                }
                unset($data[$field]['raw']);
            }
        }
    }

    $response->set_data($data);
    return $response;
}, 20, 2);

add_filter('oembed_response_data', static function (array $data, \WP_Post $post): array {
    if ($post->post_type !== 'case_study') {
        return $data;
    }
    $meta = laca_cs_meta((int) $post->ID);
    if (empty($meta['anonymous'])) {
        return $data;
    }
    if (isset($data['title']) && is_string($data['title'])) {
        $data['title'] = laca_cs_scrub_client($data['title'], $meta);
    }
    if (isset($data['html']) && is_string($data['html'])) {
        $data['html'] = laca_cs_scrub_client_html($data['html'], $meta);
    }
    return $data;
}, 20, 2);

add_filter('the_title_rss', static function ($title) {
    if (!is_string($title) || $title === '' || get_post_type() !== 'case_study') {
        return $title;
    }
    $meta = laca_cs_meta((int) get_the_ID());
    return !empty($meta['anonymous']) ? laca_cs_scrub_client($title, $meta) : $title;
}, 5, 1);

add_filter('the_excerpt_rss', static function ($excerpt) {
    if (!is_string($excerpt) || $excerpt === '' || get_post_type() !== 'case_study') {
        return $excerpt;
    }
    $meta = laca_cs_meta((int) get_the_ID());
    return !empty($meta['anonymous']) ? laca_cs_scrub_client_html($excerpt, $meta) : $excerpt;
}, 20, 1);

add_filter('the_content_feed', static function ($content) {
    if (!is_string($content) || $content === '' || get_post_type() !== 'case_study') {
        return $content;
    }
    $meta = laca_cs_meta((int) get_the_ID());
    return !empty($meta['anonymous']) ? laca_cs_scrub_client_html($content, $meta) : $content;
}, 20, 1);
