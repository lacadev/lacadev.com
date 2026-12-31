<?php
/**
 * Editorial Case Study Showcase Block Render Template.
 *
 * Queries CPT `case_study` (manual IDs or latest, max 3, no_found_rows, primed caches).
 * Each row shows a full-width 16:9 cover image, title + client/industry + link on the left,
 * and 1–2 sourced outcome metrics (or outcome summary fallback) on the right.
 * Respects `cs_anonymous` via `laca_cs_display_client()`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!post_type_exists('case_study')) {
    return;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title   = !empty($attributes['title'])
    ? trim((string) $attributes['title'])
    : __('Dự án tiêu biểu', 'laca');

$mode     = isset($attributes['mode']) && $attributes['mode'] === 'manual' ? 'manual' : 'latest';
$post_ids = !empty($attributes['postIds']) && is_array($attributes['postIds'])
    ? array_slice(array_values(array_filter(array_map('absint', $attributes['postIds']))), 0, 3)
    : [];
$count = isset($attributes['count']) ? max(1, min(3, absint($attributes['count']))) : 3;

$cta_label = !empty($attributes['ctaLabel'])
    ? trim((string) $attributes['ctaLabel'])
    : __('Xem case study', 'laca');

$archive_link_text = isset($attributes['archiveLinkText']) ? trim((string) $attributes['archiveLinkText']) : '';

$cache_ver = function_exists('laca_cs_cache_version') ? laca_cs_cache_version() : 1;
$cache_key = 'cs_showcase2_v' . $cache_ver . '_' . md5(wp_json_encode([
    'mode'    => $mode,
    'postIds' => $post_ids,
    'count'   => $count,
]));

$cached_ids = wp_cache_get($cache_key, 'laca_cs');
if (false === $cached_ids || !is_array($cached_ids)) {
    $query_args = [
        'post_type'              => 'case_study',
        'post_status'            => 'publish',
        'has_password'           => false,
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'fields'                 => 'ids',
        'lang'                   => '',
    ];

    if ($mode === 'manual' && !empty($post_ids)) {
        $query_args['post__in']       = $post_ids;
        $query_args['posts_per_page'] = count($post_ids);
        $query_args['orderby']        = 'post__in';
    } else {
        $query_args['posts_per_page'] = $count;
        $query_args['orderby']        = ['menu_order' => 'ASC', 'date' => 'DESC'];
    }

    $id_q       = new \WP_Query($query_args);
    $cached_ids = array_values(array_map('intval', $id_q->posts));
    wp_cache_set($cache_key, $cached_ids, 'laca_cs', 30 * MINUTE_IN_SECONDS);
}

$posts = [];
if (!empty($cached_ids)) {
    $posts_q = new \WP_Query([
        'post_type'              => 'case_study',
        'post_status'            => 'publish',
        'has_password'           => false,
        'post__in'               => $cached_ids,
        'posts_per_page'         => count($cached_ids),
        'orderby'                => 'post__in',
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
        'lang'                   => '',
    ]);
    $posts = $posts_q->posts;

    $thumb_ids = [];
    foreach ($posts as $p) {
        $tid = (int) get_post_thumbnail_id((int) $p->ID);
        if ($tid > 0) {
            $thumb_ids[] = $tid;
        }
    }
    if (!empty($thumb_ids)) {
        _prime_post_caches(array_values(array_unique($thumb_ids)), false, true);
    }
}

if (empty($posts)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có dự án (case study) nào được xuất bản. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$archive_url = (string) get_post_type_archive_link('case_study');

$classes = ['ed-section', 'block-case-study-showcase'];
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
        <div class="cs-showcase__head">
            <div class="cs-showcase__head-main">
                <?php if ($eyebrow !== '') : ?>
                    <p class="cs-showcase__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>

            <?php if ($archive_link_text !== '' && $archive_url !== '') : ?>
                <a class="ed-link" href="<?php echo esc_url($archive_url); ?>">
                    <?php echo esc_html($archive_link_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="cs-showcase__list">
            <?php foreach ($posts as $cs_post) :
                if (!$cs_post instanceof \WP_Post || $cs_post->post_password !== '' || post_password_required($cs_post)) {
                    continue;
                }
                $pid        = (int) $cs_post->ID;
                $permalink  = (string) get_permalink($pid);
                $meta       = function_exists('laca_cs_meta') ? laca_cs_meta($pid) : [];
                $scrub      = static function (string $val) use ($meta): string {
                    return function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client($val, $meta) : $val;
                };
                $post_title = $scrub((string) get_the_title($pid));
                $client     = function_exists('laca_cs_display_client') ? laca_cs_display_client($meta) : '';
                $year       = (string) ($meta['year'] ?? '');
                $outcome    = $scrub((string) ($meta['outcome'] ?? ''));
                $metrics    = !empty($meta['metrics']) && is_array($meta['metrics']) ? array_slice($meta['metrics'], 0, 2) : [];

                $meta_parts = array_values(array_filter([$client, $year], static fn($s) => $s !== ''));
                $has_thumb  = has_post_thumbnail($pid);
                $cs_frame   = function_exists('laca_cs_media_frame') ? laca_cs_media_frame($pid) : ['class' => '', 'style' => ''];
                ?>
                <article class="cs-showcase__row">
                    <?php if ($has_thumb) : ?>
                        <a
                            class="cs-showcase__media ed-media ed-media--16x9<?php echo esc_attr($cs_frame['class']); ?>"<?php echo $cs_frame['style']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                            href="<?php echo esc_url($permalink); ?>"
                            tabindex="-1"
                            aria-hidden="true"
                        >
                            <?php
                            $thumb_attrs = [
                                'alt'             => '',
                                'data-decorative' => '1',
                                'loading'         => 'lazy',
                                'decoding'        => 'async',
                            ];
                            if (function_exists('getResponsivePostThumbnail')) {
                                echo getResponsivePostThumbnail($pid, 'large', $thumb_attrs);
                            } else {
                                echo get_the_post_thumbnail($pid, 'large', $thumb_attrs);
                            }
                            ?>
                        </a>
                    <?php else : ?>
                        <a
                            class="cs-showcase__media ed-media ed-media--empty ed-media--16x9"
                            href="<?php echo esc_url($permalink); ?>"
                            tabindex="-1"
                            aria-hidden="true"
                        ></a>
                    <?php endif; ?>

                    <div class="cs-showcase__foot">
                        <div class="cs-showcase__main">
                            <?php if (!empty($meta_parts)) : ?>
                                <p class="cs-showcase__client ed-meta"><?php echo esc_html(implode(' · ', $meta_parts)); ?></p>
                            <?php endif; ?>

                            <h3 class="cs-showcase__title ed-h3">
                                <a href="<?php echo esc_url($permalink); ?>">
                                    <?php echo esc_html($post_title); ?>
                                </a>
                            </h3>

                            <a class="cs-showcase__cta ed-link" href="<?php echo esc_url($permalink); ?>">
                                <?php echo esc_html($cta_label); ?>
                            </a>
                        </div>

                        <?php if (!empty($metrics) || $outcome !== '') : ?>
                            <div class="cs-showcase__results">
                                <?php if (!empty($metrics)) : ?>
                                    <ul class="cs-showcase__metrics<?php echo count($metrics) === 1 ? ' cs-showcase__metrics--single' : ''; ?>">
                                        <?php foreach ($metrics as $metric) :
                                            $after = $scrub((string) ($metric['after'] ?? ''));
                                            $unit  = $scrub((string) ($metric['unit'] ?? ''));
                                            $label = $scrub((string) ($metric['label'] ?? ''));
                                            if ($after === '') {
                                                continue;
                                            }
                                            $val_text = function_exists('laca_cs_format_metric_value')
                                                ? laca_cs_format_metric_value($after, $unit)
                                                : ($unit !== '' ? $after . (preg_match('/^[%×x]/u', $unit) ? $unit : ' ' . $unit) : $after);
                                            ?>
                                            <li class="cs-showcase__metric">
                                                <span class="cs-showcase__metric-value"><?php echo esc_html($val_text); ?></span>
                                                <?php if ($label !== '') : ?>
                                                    <span class="cs-showcase__metric-label ed-caption"><?php echo esc_html($label); ?></span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php elseif ($outcome !== '') : ?>
                                    <p class="cs-showcase__outcome ed-caption"><?php echo esc_html($outcome); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
