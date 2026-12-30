<?php
/**
 * Editorial Now Teaser Block ("Dạo này") Render Template (HUB-HOME-58).
 *
 * Reads `lacadev/now-block` items directly from the `/now` page (single source of truth),
 * caches parsed items in `wp_cache` group `laca` keyed by (pageId, lang, post_modified),
 * and displays the first 2–6 entries with last updated date and link to `/now`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow   = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title     = isset($attributes['title']) && trim((string) $attributes['title']) !== ''
    ? trim((string) $attributes['title'])
    : __('Dạo này', 'laca');
$req_id    = !empty($attributes['pageId']) ? absint($attributes['pageId']) : 0;
$count     = isset($attributes['count']) ? max(2, min(6, absint($attributes['count']))) : 4;
$more_text = isset($attributes['moreText']) && trim((string) $attributes['moreText']) !== ''
    ? trim((string) $attributes['moreText'])
    : __('Xem /now →', 'laca');

$curr_lang = function_exists('pll_current_language') ? (string) pll_current_language() : '';

// Resolve target /now page (explicit pageId -> Polylang translation, or auto-discover page containing lacadev/now-block)
// Never expose password-protected pages (checks `post_password === ''` rather than `post_password_required()`
// so an unlocked visitor cookie can never leak private content into full-page cache).
$target_post = null;
if ($req_id > 0) {
    $resolved_id = $req_id;
    if ($curr_lang !== '' && function_exists('pll_get_post')) {
        $tr_id = (int) pll_get_post($req_id, $curr_lang);
        if ($tr_id > 0) {
            $resolved_id = $tr_id;
        }
    }
    $candidate = get_post($resolved_id);
    if ($candidate instanceof \WP_Post && $candidate->post_status === 'publish' && $candidate->post_password === '') {
        $target_post = $candidate;
    }
}

if (!$target_post instanceof \WP_Post) {
    // Prefer page with slug "now" (translated via Polylang when active)
    $by_slug = get_page_by_path('now');
    if ($by_slug instanceof \WP_Post && $by_slug->post_status === 'publish') {
        $slug_id = (int) $by_slug->ID;
        if ($curr_lang !== '' && function_exists('pll_get_post')) {
            $tr_id = (int) pll_get_post($slug_id, $curr_lang);
            if ($tr_id > 0) {
                $tr_post = get_post($tr_id);
                if ($tr_post instanceof \WP_Post && $tr_post->post_status === 'publish' && $tr_post->post_password === '') {
                    $target_post = $tr_post;
                }
            }
        }
        if (!$target_post instanceof \WP_Post && $by_slug->post_password === '' && has_block('lacadev/now-block', $by_slug)) {
            $target_post = $by_slug;
        }
    }
}

if (!$target_post instanceof \WP_Post) {
    // Fallback: search published, non-password-protected pages containing `wp:lacadev/now-block` in current language
    $found_pages = get_posts([
        'post_type'              => 'page',
        'post_status'            => 'publish',
        'has_password'           => false,
        'posts_per_page'         => 1,
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        's'                      => 'wp:lacadev/now-block',
        'lang'                   => $curr_lang,
    ]);
    if (
        !empty($found_pages)
        && $found_pages[0] instanceof \WP_Post
        && $found_pages[0]->post_password === ''
        && has_block('lacadev/now-block', $found_pages[0])
    ) {
        $target_post = $found_pages[0];
    }
}

// Final defense-in-depth check before cache lookup or `parse_blocks()`
if ($target_post instanceof \WP_Post && $target_post->post_password !== '') {
    $target_post = null;
}

$items = [];
if ($target_post instanceof \WP_Post) {
    $cache_key = 'now_teaser_' . (int) $target_post->ID . '_' . ($curr_lang !== '' ? $curr_lang : 'default') . '_' . md5((string) $target_post->post_modified_gmt);
    $cached    = wp_cache_get($cache_key, 'laca');
    if (is_array($cached)) {
        $items = $cached;
    } else {
        $extract_now_items = static function (array $blocks) use (&$extract_now_items): array {
            foreach ($blocks as $block) {
                if (!is_array($block)) {
                    continue;
                }
                if (($block['blockName'] ?? '') === 'lacadev/now-block') {
                    $raw = !empty($block['attrs']['items']) && is_array($block['attrs']['items'])
                        ? $block['attrs']['items']
                        : [];
                    $clean = [];
                    foreach ($raw as $it) {
                        if (!is_array($it)) {
                            continue;
                        }
                        $label   = trim((string) ($it['label'] ?? ''));
                        $content = trim((string) ($it['content'] ?? ''));
                        $url     = !empty($it['url']) ? esc_url_raw((string) $it['url']) : '';
                        if ($label === '' && $content === '') {
                            continue;
                        }
                        $clean[] = [
                            'label'   => $label,
                            'content' => $content,
                            'url'     => $url,
                        ];
                    }
                    if (!empty($clean)) {
                        return $clean;
                    }
                }
                if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                    $nested = $extract_now_items($block['innerBlocks']);
                    if (!empty($nested)) {
                        return $nested;
                    }
                }
            }
            return [];
        };

        $items = $extract_now_items(parse_blocks((string) $target_post->post_content));
        wp_cache_set($cache_key, $items, 'laca', HOUR_IN_SECONDS);
    }
}

if (!$target_post instanceof \WP_Post || empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Không tìm thấy trang /now hoặc khối /now chưa có mục nào. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$visible_items = array_slice($items, 0, $count);
$date_format   = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');
$mod_ts        = (int) get_post_modified_time('U', false, $target_post);
$mod_display   = $mod_ts > 0 ? date_i18n($date_format, $mod_ts) : date_i18n($date_format);
$mod_iso       = (string) get_the_modified_date('c', $target_post);
$now_url       = (string) get_permalink($target_post);

$classes = ['ed-section', 'block-now-teaser'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="ed-section-head">
            <div class="now-teaser__head-copy">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow now-teaser__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>

            <?php if ($now_url !== '' && $more_text !== '') : ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($now_url); ?>">
                    <?php echo esc_html($more_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <p class="ed-meta now-teaser__updated">
            <?php
            $time_html = '<time datetime="' . esc_attr($mod_iso) . '">' . esc_html($mod_display) . '</time>';
            /* translators: %s: last modified date wrapped in <time> element */
            echo sprintf(esc_html__('Cập nhật %s', 'laca'), $time_html); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $time_html escaped above
            ?>
        </p>

        <dl class="now-teaser__list">
            <?php foreach ($visible_items as $entry) : ?>
                <div class="now-teaser__row">
                    <dt class="ed-eyebrow now-teaser__label"><?php echo esc_html($entry['label']); ?></dt>
                    <dd class="now-teaser__content">
                        <p><?php echo esc_html($entry['content']); ?></p>
                    </dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>
