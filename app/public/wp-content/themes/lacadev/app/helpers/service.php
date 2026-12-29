<?php
/**
 * Service Details & Post-to-Service CTA Helpers (HUB-CONTENT-44 Parts B & C).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_service_split_lines')) {
    /**
     * Split a multiline string into trimmed, non-empty lines.
     *
     * @param string $raw Raw multiline text.
     * @return string[]
     */
    function laca_service_split_lines(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/\r\n|\r|\n/', $raw);
        if (!is_array($parts)) {
            return [];
        }

        $lines = [];
        foreach ($parts as $line) {
            $clean = trim((string) $line);
            if ($clean !== '') {
                $lines[] = $clean;
            }
        }

        return $lines;
    }
}

if (!function_exists('laca_service_details')) {
    /**
     * Read structured service details (`deliverables`, `timeline`, `not_for`, `faq`) once per post.
     *
     * Reads directly from primed `wp_postmeta` (0 N+1 SQL), falling back to Carbon Fields API
     * only if raw meta keys are absent.
     *
     * @param int $service_id Service post ID.
     * @return array{
     *     deliverables: string[],
     *     timeline: string,
     *     not_for: string[],
     *     faq: array<int, array{question: string, answer: string}>
     * }
     */
    function laca_service_details(int $service_id): array
    {
        static $memo = [];
        if (isset($memo[$service_id])) {
            return $memo[$service_id];
        }

        if ($service_id <= 0) {
            return [
                'deliverables' => [],
                'timeline'     => '',
                'not_for'      => [],
                'faq'          => [],
            ];
        }

        $all_meta = get_post_meta($service_id);
        $read_str = static function (string $key) use ($service_id, $all_meta): string {
            $meta_key = '_' . $key;
            if (is_array($all_meta) && isset($all_meta[$meta_key][0]) && is_scalar($all_meta[$meta_key][0])) {
                return (string) $all_meta[$meta_key][0];
            }
            if (function_exists('carbon_get_post_meta')) {
                $val = carbon_get_post_meta($service_id, $key);
                return is_scalar($val) ? (string) $val : '';
            }
            return '';
        };

        $deliverables = laca_service_split_lines($read_str('service_deliverables'));
        $timeline     = sanitize_text_field(trim($read_str('service_timeline')));
        $not_for      = laca_service_split_lines($read_str('service_not_for'));

        $grouped_faq = [];
        if (is_array($all_meta)) {
            foreach ($all_meta as $mkey => $values) {
                if (preg_match('/^_service_faq\|(question|answer)\|(\d+)\|\d+\|value$/', (string) $mkey, $m)) {
                    $field = $m[1];
                    $idx   = (int) $m[2];
                    $val   = is_array($values) && isset($values[0]) ? (string) $values[0] : '';
                    $grouped_faq[$idx][$field] = trim($val);
                }
            }
        }

        if (empty($grouped_faq) && function_exists('carbon_get_post_meta')) {
            $cf_faq = carbon_get_post_meta($service_id, 'service_faq');
            if (is_array($cf_faq)) {
                foreach ($cf_faq as $idx => $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $grouped_faq[(int) $idx] = [
                        'question' => trim((string) ($row['question'] ?? '')),
                        'answer'   => trim((string) ($row['answer'] ?? '')),
                    ];
                }
            }
        }

        ksort($grouped_faq);

        $faq = [];
        foreach ($grouped_faq as $entry) {
            $q = sanitize_text_field(trim((string) ($entry['question'] ?? '')));
            $a = sanitize_textarea_field(trim((string) ($entry['answer'] ?? '')));
            if ($q !== '' && $a !== '') {
                $faq[] = [
                    'question' => $q,
                    'answer'   => $a,
                ];
            }
        }

        $result = [
            'deliverables' => $deliverables,
            'timeline'     => $timeline,
            'not_for'      => $not_for,
            'faq'          => $faq,
        ];

        $memo[$service_id] = $result;
        return $result;
    }
}

if (!function_exists('laca_service_extract_assoc_id')) {
    /**
     * Extract the first associated post ID from Carbon Fields association meta (post or term).
     *
     * @param string $object_type 'post' or 'term'.
     * @param int    $object_id   Post ID or Term ID.
     * @param string $field_name  Carbon Fields field name without leading underscore.
     * @return int Associated post ID or 0.
     */
    function laca_service_extract_assoc_id(string $object_type, int $object_id, string $field_name): int
    {
        if ($object_id <= 0) {
            return 0;
        }

        $all_meta = $object_type === 'term'
            ? get_term_meta($object_id)
            : get_post_meta($object_id);

        $pattern = '/^_' . preg_quote($field_name, '/') . '\|\|\|(\d+)\|id$/';
        $found   = [];
        if (is_array($all_meta)) {
            foreach ($all_meta as $mkey => $values) {
                if (preg_match($pattern, (string) $mkey, $m)) {
                    $idx = (int) $m[1];
                    $val = is_array($values) && isset($values[0]) ? absint($values[0]) : 0;
                    if ($val > 0) {
                        $found[$idx] = $val;
                    }
                }
            }
        }

        if (!empty($found)) {
            ksort($found);
            return (int) reset($found);
        }

        // Fallback to Carbon Fields API.
        $cf = null;
        if ($object_type === 'term' && function_exists('carbon_get_term_meta')) {
            $cf = carbon_get_term_meta($object_id, $field_name);
        } elseif ($object_type === 'post' && function_exists('carbon_get_post_meta')) {
            $cf = carbon_get_post_meta($object_id, $field_name);
        }

        if (is_array($cf)) {
            foreach ($cf as $item) {
                if (is_array($item) && !empty($item['id'])) {
                    return absint($item['id']);
                }
            }
        }

        return 0;
    }
}

if (!function_exists('laca_post_service_cta')) {
    /**
     * Resolve the suggested `service` post for a craft blog post.
     *
     * Priority:
     * 1. Post meta `post_service_cta`
     * 2. First category (or its ancestors) with term meta `crb_default_service`
     * 3. Translated to current/post Polylang language via `pll_get_post()` if available
     * 4. Must be a published `service` post, otherwise null.
     *
     * @param int $post_id Post ID.
     * @return \WP_Post|null
     */
    function laca_post_service_cta(int $post_id): ?\WP_Post
    {
        if ($post_id <= 0) {
            return null;
        }

        $service_id = laca_service_extract_assoc_id('post', $post_id, 'post_service_cta');

        if ($service_id <= 0) {
            $categories = get_the_category($post_id);
            if (is_array($categories)) {
                foreach ($categories as $cat) {
                    if (!$cat instanceof \WP_Term) {
                        continue;
                    }
                    $candidate = laca_service_extract_assoc_id('term', (int) $cat->term_id, 'crb_default_service');
                    if ($candidate > 0) {
                        $service_id = $candidate;
                        break;
                    }
                    $ancestors = get_ancestors((int) $cat->term_id, 'category', 'taxonomy');
                    foreach ((array) $ancestors as $anc_id) {
                        $candidate = laca_service_extract_assoc_id('term', (int) $anc_id, 'crb_default_service');
                        if ($candidate > 0) {
                            $service_id = $candidate;
                            break 2;
                        }
                    }
                }
            }
        }

        if ($service_id <= 0) {
            return null;
        }

        if (function_exists('pll_get_post')) {
            $lang = '';
            if (function_exists('pll_get_post_language')) {
                $lang = (string) pll_get_post_language($post_id);
            }
            if ($lang === '' && function_exists('pll_current_language')) {
                $lang = (string) pll_current_language();
            }
            if ($lang !== '') {
                $translated_id = (int) pll_get_post($service_id, $lang);
                if ($translated_id > 0) {
                    $service_id = $translated_id;
                }
            }
        }

        $service = get_post($service_id);
        if (
            !$service instanceof \WP_Post
            || $service->post_type !== 'service'
            || $service->post_status !== 'publish'
            || $service->post_password !== ''
        ) {
            return null;
        }

        return $service;
    }
}
