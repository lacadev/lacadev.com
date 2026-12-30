<?php
/**
 * Editorial Featured Post Block Render Template.
 *
 * Frame `--ed-paper-alt` with `rem(28)` border-radius, 16:10 image left + meta/title/excerpt/date right.
 * Decorative image uses `alt=""` because the whole card is a single link with a visible title.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$attributes = isset($attributes) && is_array($attributes) ? $attributes : [];

$raw_mode          = isset($attributes['mode']) ? (string) $attributes['mode'] : 'latest-in-term';
$mode              = in_array($raw_mode, ['manual', 'latest', 'latest-in-term'], true) ? $raw_mode : 'latest-in-term';
$post_id           = !empty($attributes['postId']) ? absint($attributes['postId']) : 0;
$term_slug         = !empty($attributes['termSlug']) ? sanitize_title((string) $attributes['termSlug']) : '';
$require_thumbnail = !empty($attributes['requireThumbnail']);
$exclude_terms_raw = isset($attributes['excludeTerms']) ? trim((string) $attributes['excludeTerms']) : '';
$label             = isset($attributes['label']) ? trim((string) $attributes['label']) : '';
$surface   = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$post_type = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';
$taxonomy  = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';

$target_post = null;

if ($mode === 'manual' && $post_id > 0) {
    $candidate = get_post($post_id);
    if ($candidate instanceof \WP_Post && $candidate->post_status === 'publish') {
        $target_post = $candidate;
    }
} else {
    $query_args = [
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => 1,
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
    ];

    if ($mode === 'latest') {
        if ($require_thumbnail) {
            $query_args['meta_query'] = [
                [
                    'key'     => '_thumbnail_id',
                    'value'   => 0,
                    'compare' => '>',
                    'type'    => 'NUMERIC',
                ],
            ];
        }

        if ($exclude_terms_raw !== '') {
            $exclude_ids = [];
            $curr_lang   = function_exists('pll_current_language') ? (string) pll_current_language() : '';
            foreach (explode(',', $exclude_terms_raw) as $raw_slug) {
                $slug = sanitize_title(trim($raw_slug));
                if ($slug === '') {
                    continue;
                }
                $term = get_term_by('slug', $slug, $taxonomy);
                if (!$term instanceof \WP_Term) {
                    continue;
                }
                $tid = (int) $term->term_id;
                if ($tid > 0) {
                    $exclude_ids[$tid] = $tid;
                    if ($curr_lang !== '' && function_exists('pll_get_term')) {
                        $tr_id = (int) pll_get_term($tid, $curr_lang);
                        if ($tr_id > 0) {
                            $exclude_ids[$tr_id] = $tr_id;
                        }
                    }
                }
            }
            if (!empty($exclude_ids)) {
                $query_args['tax_query'] = [
                    [
                        'taxonomy'         => $taxonomy,
                        'field'            => 'term_id',
                        'terms'            => array_values($exclude_ids),
                        'operator'         => 'NOT IN',
                        'include_children' => true,
                    ],
                ];
            }
        }
    } elseif ($term_slug !== '') {
        $query_args['tax_query'] = [
            [
                'taxonomy'         => $taxonomy,
                'field'            => 'slug',
                'terms'            => [$term_slug],
                'include_children' => true,
            ],
        ];
    }

    $q = new \WP_Query($query_args);
    if (!empty($q->posts) && $q->posts[0] instanceof \WP_Post) {
        $target_post = $q->posts[0];
    }
}

if (!$target_post instanceof \WP_Post) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có bài viết phù hợp để hiển thị nổi bật. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$pid          = (int) $target_post->ID;
$GLOBALS['laca_home_featured_id'] = $pid;
$permalink    = get_permalink($pid);
$post_title   = get_the_title($pid);
$excerpt      = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($pid)), 30, '…');
$date_iso     = get_the_date('c', $pid);
$date_format  = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');
$date_display = get_the_date($date_format, $pid);

$reading_min = function_exists('laca_ed_reading_time') ? laca_ed_reading_time($pid) : 1;
/* translators: %d: estimated reading time in minutes */
$reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);

$term_name = '';
$terms     = get_the_terms($pid, $taxonomy);
if (is_array($terms) && !empty($terms)) {
    $first = reset($terms);
    if ($first instanceof \WP_Term) {
        $term_name = $first->name;
    }
}

$trip_meta = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($pid) : [];
$location  = !empty($trip_meta['location']) ? $trip_meta['location'] : '';
$meta_line = $location !== ''
    ? implode(' | ', array_filter([$location, $date_display, $reading_label], static fn($v) => $v !== ''))
    : implode(' | ', array_filter([$term_name, $date_display, $reading_label], static fn($v) => $v !== ''));

$thumb_id = (int) get_post_thumbnail_id($pid);

$classes = ['ed-section', 'block-featured-post'];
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
        <article class="featured-post__card">
            <a class="featured-post__link" href="<?php echo esc_url($permalink); ?>">
                <?php if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                    <div class="ed-media ed-media--3x2 featured-post__media">
                        <?php
                        echo getResponsivePostThumbnail($pid, 'desktop', [
                            'alt'             => '',
                            'data-decorative' => '1',
                            'loading'         => 'eager',
                            'fetchpriority'   => 'high',
                            'decoding'        => 'async',
                        ]);
                        ?>
                    </div>
                <?php else : ?>
                    <div class="ed-media ed-media--empty ed-media--3x2 featured-post__media" aria-hidden="true"></div>
                <?php endif; ?>

                <div class="featured-post__body">
                    <?php if ($label !== '') : ?>
                        <span class="featured-post__label ed-meta"><?php echo esc_html($label); ?></span>
                    <?php endif; ?>

                    <?php if ($meta_line !== '') : ?>
                        <div class="featured-post__meta ed-meta"><?php echo esc_html($meta_line); ?></div>
                    <?php endif; ?>

                    <h2 class="featured-post__title"><?php echo esc_html($post_title); ?></h2>

                    <?php if ($excerpt !== '') : ?>
                        <p class="featured-post__excerpt"><?php echo esc_html($excerpt); ?></p>
                    <?php endif; ?>
                </div>
            </a>
        </article>
    </div>
</section>
