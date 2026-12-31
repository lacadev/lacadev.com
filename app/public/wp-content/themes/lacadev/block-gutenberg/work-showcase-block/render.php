<?php
/**
 * Editorial Work Showcase Block Render Template (Minimal 2-3 Col 4:3 Square Grid).
 *
 * Queries ONLY CPT `template` with `_is_real = yes` (NEVER `project` CRM).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Dự án tiêu biểu', 'laca');

$mode        = isset($attributes['mode']) && $attributes['mode'] === 'manual' ? 'manual' : 'latest';
$post_ids    = !empty($attributes['postIds']) && is_array($attributes['postIds']) ? array_values(array_filter(array_map('absint', $attributes['postIds']))) : [];
$count       = isset($attributes['count']) ? max(1, min(12, absint($attributes['count']))) : 3;
$show_filter = !isset($attributes['showFilter']) || (bool) $attributes['showFilter'];
$term_ids    = !empty($attributes['termIds']) && is_array($attributes['termIds']) ? array_values(array_filter(array_map('absint', $attributes['termIds']))) : [];

// Cached post IDs lookup in group `laca_ed` (invalidated on `save_post_template`)
$cache_ver = function_exists('laca_ed_template_cache_version') ? laca_ed_template_cache_version() : 1;
$cache_key = 'work_showcase_' . $cache_ver . '_' . md5(wp_json_encode([
    'mode'     => $mode,
    'postIds'  => $post_ids,
    'count'    => $count,
    'termIds'  => $term_ids,
]));

$cached_ids = wp_cache_get($cache_key, 'laca_ed');

if (false === $cached_ids || !is_array($cached_ids)) {
    $query_args = [
        'post_type'              => 'template',
        'post_status'            => 'publish',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'fields'                 => 'ids',
        'meta_query'             => [
            [
                'key'   => '_is_real',
                'value' => 'yes',
            ],
        ],
    ];

    if ($mode === 'manual' && !empty($post_ids)) {
        $query_args['post__in']       = $post_ids;
        $query_args['posts_per_page'] = count($post_ids);
        $query_args['orderby']        = 'post__in';
    } else {
        $query_args['posts_per_page'] = $count;
        $query_args['orderby']        = 'date';
        $query_args['order']          = 'DESC';

        if (!empty($term_ids)) {
            $query_args['tax_query'] = [
                [
                    'taxonomy' => 'template_cat',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ],
            ];
        }
    }

    $id_query   = new \WP_Query($query_args);
    $cached_ids = array_map('intval', $id_query->posts);
    wp_cache_set($cache_key, $cached_ids, 'laca_ed', 30 * MINUTE_IN_SECONDS);
}

$posts = [];
if (!empty($cached_ids)) {
    $posts_query = new \WP_Query([
        'post_type'              => 'template',
        'post_status'            => 'publish',
        'post__in'               => $cached_ids,
        'posts_per_page'         => count($cached_ids),
        'orderby'                => 'post__in',
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
    ]);
    $posts = $posts_query->posts;
}

if (empty($posts)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có mẫu nào đánh dấu "đã làm thực tế". Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$archive_url  = (string) get_post_type_archive_link('template');
$filter_terms = [];
if ($show_filter && taxonomy_exists('template_cat')) {
    $term_args = [
        'taxonomy'   => 'template_cat',
        'hide_empty' => true,
    ];
    if (!empty($term_ids)) {
        $term_args['include'] = $term_ids;
    }
    $found_terms = get_terms($term_args);
    if (is_array($found_terms) && count($found_terms) >= 2) {
        $filter_terms = $found_terms;
    }
}

$classes = ['ed-section', 'block-work-showcase'];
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
            <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>

            <?php if ($archive_url !== '') : ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($archive_url); ?>">
                    <?php esc_html_e('Xem tất cả', 'laca'); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if (!empty($filter_terms)) : ?>
            <nav class="work-sc__filters" aria-label="<?php esc_attr_e('Lọc dự án theo danh mục', 'laca'); ?>">
                <?php foreach ($filter_terms as $term) :
                    $term_link = get_term_link($term);
                    if (is_wp_error($term_link)) {
                        continue;
                    }
                ?>
                    <a class="ed-chip" href="<?php echo esc_url($term_link); ?>">
                        <?php echo esc_html($term->name); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if (!empty($posts)) : ?>
            <div class="work-sc__grid">
                <?php foreach ($posts as $post_obj) :
                    $pid        = (int) $post_obj->ID;
                    $card_title = get_the_title($pid);
                    $permalink  = get_permalink($pid);
                    $year       = get_the_date('Y', $pid);

                    $cat_names = [];
                    $post_cats = get_the_terms($pid, 'template_cat');
                    if (is_array($post_cats)) {
                        foreach ($post_cats as $cat) {
                            if ($cat instanceof \WP_Term) {
                                $cat_names[] = $cat->name;
                            }
                        }
                    }
                    $meta_parts = array_filter([implode(', ', $cat_names), $year], static fn($v) => $v !== '');
                    $meta_line  = implode(' | ', $meta_parts);

                    // Image fallback chain: post thumbnail -> quick_view_img -> .ed-media--empty
                    $thumb_id = (int) get_post_thumbnail_id($pid);
                    $qv_id    = 0;
                    if ($thumb_id <= 0) {
                        $raw_qv = function_exists('carbon_get_post_meta')
                            ? carbon_get_post_meta($pid, 'quick_view_img')
                            : get_post_meta($pid, '_quick_view_img', true);
                        $qv_id  = absint($raw_qv);
                    }
                    $cs_frame = (get_post_type($pid) === 'case_study' && function_exists('laca_cs_media_frame'))
                        ? laca_cs_media_frame($pid)
                        : ['class' => '', 'style' => ''];
                ?>
                    <article class="work-sc__card">
                        <a class="work-sc__link" href="<?php echo esc_url($permalink); ?>">
                            <?php if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                                <div class="ed-media ed-media--4x3<?php echo esc_attr($cs_frame['class']); ?>"<?php echo $cs_frame['style']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>>
                                    <?php
                                    echo getResponsivePostThumbnail($pid, 'tablet', [
                                        'alt'             => '',
                                        'data-decorative' => '1',
                                        'loading'         => 'lazy',
                                        'decoding'        => 'async',
                                    ]);
                                    ?>
                                </div>
                            <?php elseif ($qv_id > 0 && function_exists('getResponsiveImage')) : ?>
                                <div class="ed-media ed-media--4x3<?php echo esc_attr($cs_frame['class']); ?>"<?php echo $cs_frame['style']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>>
                                    <?php
                                    echo getResponsiveImage($qv_id, 'tablet', [
                                        'alt'             => '',
                                        'data-decorative' => '1',
                                        'loading'         => 'lazy',
                                        'decoding'        => 'async',
                                    ]);
                                    ?>
                                </div>
                            <?php else : ?>
                                <div class="ed-media ed-media--empty ed-media--4x3" aria-hidden="true"></div>
                            <?php endif; ?>

                            <div class="work-sc__body">
                                <?php if ($meta_line !== '') : ?>
                                    <div class="work-sc__meta ed-meta"><?php echo esc_html($meta_line); ?></div>
                                <?php endif; ?>
                                <h3 class="work-sc__title"><?php echo esc_html($card_title); ?></h3>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
