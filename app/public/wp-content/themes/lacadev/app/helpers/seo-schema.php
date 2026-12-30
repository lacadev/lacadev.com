<?php
/**
 * HUB-30 — Laca SEO Structured Data Extensions.
 *
 * Adds Schema.org `Service` (with `AggregateOffer` in VND derived from
 * `lacadev/pricing-block` or `_service_price_from`) on single `service` pages,
 * reusing the existing Knowledge Graph `#person` / `#organization` entity so
 * Person/Organization is never duplicated.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('laca_seo/schema/can_add_global_entities', static function (bool $can_add): bool {
    if ((is_singular('service') || is_singular('page') || is_singular('snippet')) && !post_password_required()) {
        return true;
    }
    return $can_add;
});

if (!function_exists('laca_seo_parse_vnd_amount')) {
    /**
     * Parse human Vietnamese/English price strings (e.g. "15 triệu", "5 triệu/tháng",
     * "15.000.000đ", "8M") into an integer VND amount. Returns 0 when unparseable.
     */
    function laca_seo_parse_vnd_amount(string $raw): int
    {
        $text = mb_strtolower(trim($raw), 'UTF-8');
        if ($text === '') {
            return 0;
        }

        // Millions: "15 triệu", "5,5 triệu/tháng", "15tr", "15m"
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:triệu|trieu|tr\b|m\b|million)/u', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return (int) round($num * 1000000);
        }

        // Thousands: "500k", "500 nghìn"
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:nghìn|nghin|ngàn|ngan|k\b)/u', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return (int) round($num * 1000);
        }

        // Explicit full VND digits (e.g. "15.000.000" or "15,000,000đ")
        if (preg_match('/\b(\d{1,3}(?:[.,]\d{3})+)\b/', $text, $m)) {
            return (int) preg_replace('/\D/', '', $m[1]);
        }

        return 0;
    }
}

if (!function_exists('laca_seo_extract_service_prices')) {
    /**
     * Extract numeric VND prices from `lacadev/pricing-block` plans in post_content
     * or fallback `_service_price_from` meta.
     *
     * @param int $post_id Service post ID.
     * @return int[] Sorted positive VND integers.
     */
    function laca_seo_extract_service_prices(int $post_id): array
    {
        $prices  = [];
        $content = (string) get_post_field('post_content', $post_id);

        if ($content !== '' && str_contains($content, 'lacadev/pricing-block')) {
            $blocks = parse_blocks($content);
            $stack  = $blocks;
            while (!empty($stack)) {
                $block = array_shift($stack);
                if (($block['blockName'] ?? '') === 'lacadev/pricing-block') {
                    $plans = $block['attrs']['plans'] ?? [];
                    if (is_array($plans)) {
                        foreach ($plans as $plan) {
                            if (!is_array($plan)) {
                                continue;
                            }
                            $raw = trim((string) ($plan['price'] ?? ''));
                            $vnd = laca_seo_parse_vnd_amount($raw);
                            if ($vnd > 0) {
                                $prices[] = $vnd;
                            }
                        }
                    }
                }
                if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                    foreach ($block['innerBlocks'] as $inner) {
                        $stack[] = $inner;
                    }
                }
            }
        }

        if (empty($prices)) {
            $from = trim((string) get_post_meta($post_id, '_service_price_from', true));
            if ($from === '' && function_exists('carbon_get_post_meta')) {
                $from = trim((string) carbon_get_post_meta($post_id, 'service_price_from'));
            }
            $vnd = laca_seo_parse_vnd_amount($from);
            if ($vnd > 0) {
                $prices[] = $vnd;
            }
        }

        $prices = array_values(array_unique(array_filter($prices, static fn(int $v): bool => $v > 0)));
        sort($prices);
        return $prices;
    }
}

add_filter('laca_seo/schema/validated_data', static function (array $data): array {
    if (!is_singular('service') || post_password_required()) {
        return $data;
    }

    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0) {
        return $data;
    }

    $canonical = '';
    if (isset($data['WebPage']['url']) && is_string($data['WebPage']['url'])) {
        $canonical = $data['WebPage']['url'];
    }
    if ($canonical === '') {
        $canonical = (string) get_permalink($post_id);
    }

    // Reuse existing Knowledge Graph publisher/person entity @id to avoid duplicating Person/Organization
    $provider_id = '';
    if (isset($data['publisher']['@id']) && is_string($data['publisher']['@id'])) {
        $provider_id = $data['publisher']['@id'];
    } elseif (isset($data['Person']['@id']) && is_string($data['Person']['@id'])) {
        $provider_id = $data['Person']['@id'];
    } else {
        $kg_type     = class_exists(\App\Features\LacaSeo\Core\Settings::class)
            ? (string) \App\Features\LacaSeo\Core\Settings::get('titles.knowledgegraph_type', 'person')
            : 'person';
        $provider_id = home_url($kg_type === 'company' ? '/#organization' : '/#person');
    }

    $title       = wp_strip_all_tags((string) get_the_title($post_id));
    $description = wp_strip_all_tags((string) get_the_excerpt($post_id));
    if ($description === '' && isset($data['WebPage']['description'])) {
        $description = (string) $data['WebPage']['description'];
    }

    $service_entity = [
        '@type'       => 'Service',
        '@id'         => $canonical . '#service',
        'name'        => $title,
        'serviceType' => $title,
        'url'         => $canonical,
        'provider'    => ['@id' => $provider_id],
        'areaServed'  => [
            '@type' => 'Country',
            'name'  => 'Vietnam',
        ],
    ];

    if ($description !== '') {
        $service_entity['description'] = $description;
    }

    $prices = laca_seo_extract_service_prices($post_id);
    if (!empty($prices)) {
        $service_entity['offers'] = [
            '@type'         => 'AggregateOffer',
            'priceCurrency' => 'VND',
            'lowPrice'      => (string) min($prices),
            'highPrice'     => (string) max($prices),
            'offerCount'    => count($prices),
        ];
    }

    if (isset($data['WebPage']['@id'])) {
        $service_entity['mainEntityOfPage'] = ['@id' => $data['WebPage']['@id']];
        $data['WebPage']['mainEntity']      = ['@id' => $service_entity['@id']];
    }

    $data['Service'] = $service_entity;
    return $data;
}, 20);

add_filter('laca_seo/schema/validated_data', static function (array $data): array {
    if (!is_singular('snippet') || post_password_required()) {
        return $data;
    }

    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0) {
        return $data;
    }

    $canonical = isset($data['WebPage']['url']) && is_string($data['WebPage']['url'])
        ? $data['WebPage']['url']
        : (string) get_permalink($post_id);

    $lang = trim((string) get_post_meta($post_id, '_snippet_language', true));
    if ($lang === '') {
        $lang = 'PHP';
    }
    $runtime = trim((string) get_post_meta($post_id, '_snippet_runtime', true));
    if ($runtime === '') {
        $runtime = 'WordPress';
    }

    $entity = [
        '@type'               => 'SoftwareSourceCode',
        '@id'                 => $canonical . '#sourcecode',
        'name'                => wp_strip_all_tags((string) get_the_title($post_id)),
        'description'         => wp_strip_all_tags((string) get_the_excerpt($post_id)),
        'url'                 => $canonical,
        'programmingLanguage' => $lang,
        'runtimePlatform'     => $runtime,
        'datePublished'       => (string) get_the_date('c', $post_id),
        'dateModified'        => (string) get_the_modified_date('c', $post_id),
    ];

    if (isset($data['publisher']['@id']) && is_string($data['publisher']['@id'])) {
        $entity['author'] = ['@id' => $data['publisher']['@id']];
    }
    if (isset($data['WebPage']['@id'])) {
        $entity['mainEntityOfPage']    = ['@id' => $data['WebPage']['@id']];
        $data['WebPage']['mainEntity'] = ['@id' => $entity['@id']];
    }

    $data['SoftwareSourceCode'] = $entity;
    return $data;
}, 20);

add_filter('laca_seo/schema/validated_data', static function (array $data): array {
    if (!is_singular('service') || isset($data['FAQPage'])) {
        return $data;
    }

    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0 || post_password_required($post_id)) {
        return $data;
    }

    $content = (string) get_post_field('post_content', $post_id);
    if (
        ($content !== '' && str_contains($content, 'lacadev/seo-faq-block'))
        || (function_exists('has_block') && has_block('lacadev/seo-faq-block', $post_id))
    ) {
        return $data;
    }

    $details = function_exists('laca_service_details') ? laca_service_details($post_id) : [];
    $faqs    = isset($details['faq']) && is_array($details['faq']) ? $details['faq'] : [];
    if (count($faqs) < 2) {
        return $data;
    }

    $main_entity = [];
    foreach ($faqs as $item) {
        $q = trim(wp_strip_all_tags((string) ($item['question'] ?? '')));
        $a = trim(wp_strip_all_tags((string) ($item['answer'] ?? '')));
        if ($q === '' || $a === '') {
            continue;
        }
        $main_entity[] = [
            '@type'          => 'Question',
            'name'           => $q,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $a,
            ],
        ];
    }

    if (count($main_entity) < 2) {
        return $data;
    }

    $canonical = isset($data['WebPage']['url']) && is_string($data['WebPage']['url'])
        ? $data['WebPage']['url']
        : (string) get_permalink($post_id);

    $faq_entity = [
        '@type'      => 'FAQPage',
        '@id'        => $canonical . '#faq',
        'url'        => $canonical,
        'mainEntity' => $main_entity,
    ];

    if (isset($data['WebPage']['@id'])) {
        $faq_entity['mainEntityOfPage'] = ['@id' => $data['WebPage']['@id']];
    }

    $data['FAQPage'] = $faq_entity;
    return $data;
}, 20);

/**
 * Schema.org `ItemList` on `series` taxonomy archives (published posts only — HUB-ORDER-SERIES-60).
 */
add_filter('laca_seo/schema/validated_data', static function (array $data): array {
    if (!is_tax('series') || !function_exists('laca_series_get_posts')) {
        return $data;
    }

    $term = get_queried_object();
    if (!$term instanceof \WP_Term) {
        return $data;
    }

    $items = laca_series_get_posts((int) $term->term_id);
    if (empty($items)) {
        return $data;
    }

    $term_url = get_term_link($term);
    $base_url = is_wp_error($term_url) ? '' : (string) $term_url;

    $elements = [];
    foreach ($items as $idx => $item) {
        $elements[] = [
            '@type'    => 'ListItem',
            'position' => $idx + 1,
            'name'     => wp_strip_all_tags((string) $item['title']),
            'url'      => (string) $item['url'],
        ];
    }

    $entity = [
        '@type'           => 'ItemList',
        '@id'             => ($base_url !== '' ? $base_url : home_url('/')) . '#series-list',
        'name'            => wp_strip_all_tags((string) $term->name),
        'numberOfItems'   => count($elements),
        'itemListOrder'   => 'https://schema.org/ItemListOrderAscending',
        'itemListElement' => $elements,
    ];

    $desc = trim(wp_strip_all_tags((string) term_description((int) $term->term_id, 'series')));
    if ($desc !== '') {
        $entity['description'] = $desc;
    }

    $data['ItemList'] = $entity;
    return $data;
}, 35);
