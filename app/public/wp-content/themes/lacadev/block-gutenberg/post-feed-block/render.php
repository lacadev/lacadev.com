<?php
/**
 * Editorial Post Feed Block Render Template.
 *
 * Variants:
 * - 'list': renders cards via `laca_ed_post_card($id, 'row')`.
 * - 'photo-grid': 3-col auto-fill grid (`minmax(min(100%, 280px), 1fr)`) via `laca_ed_post_card($id, 'photo', ['ratio' => '3x4'])`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$allowed_variants = ['list', 'photo-grid', 'craft-list'];
$variant          = isset($attributes['variant']) && in_array((string) $attributes['variant'], $allowed_variants, true)
    ? (string) $attributes['variant']
    : 'list';
$title           = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$term_slug       = !empty($attributes['termSlug']) ? sanitize_title((string) $attributes['termSlug']) : '';
$count           = isset($attributes['count']) ? max(1, min(24, absint($attributes['count']))) : 6;
$exclude_ids     = !empty($attributes['excludeIds']) && is_array($attributes['excludeIds']) ? array_values(array_filter(array_map('absint', $attributes['excludeIds']))) : [];
$show_pagination = !empty($attributes['showPagination']);
$more_text       = isset($attributes['moreText']) ? trim((string) $attributes['moreText']) : '';
$more_url        = isset($attributes['moreUrl']) ? trim((string) $attributes['moreUrl']) : '';

$post_type = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';
$taxonomy  = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';

$paged = $show_pagination
    ? max(1, (int) get_query_var('paged'), (int) get_query_var('page'))
    : 1;

$query_args = [
    'post_type'              => $post_type,
    'post_status'            => 'publish',
    'posts_per_page'         => $count,
    'paged'                  => $paged,
    'ignore_sticky_posts'    => true,
    'no_found_rows'          => !$show_pagination,
    'update_post_meta_cache' => true,
    'update_post_term_cache' => true,
];

if (!empty($exclude_ids)) {
    $query_args['post__not_in'] = $exclude_ids;
}

if ($term_slug !== '') {
    $query_args['tax_query'] = [
        [
            'taxonomy'         => $taxonomy,
            'field'            => 'slug',
            'terms'            => [$term_slug],
            'include_children' => true,
        ],
    ];
}

$query = new \WP_Query($query_args);

if (!$query->have_posts() && !is_archive()) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có bài viết nào phù hợp. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-post-feed', 'block-post-feed--' . $variant];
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
        <?php if ($title !== '' || ($more_text !== '' && $more_url !== '')) : ?>
            <div class="post-feed__head">
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($more_text !== '' && $more_url !== '') : ?>
                    <a class="ed-link" href="<?php echo esc_url($more_url); ?>">
                        <?php echo esc_html($more_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($query->have_posts()) : ?>
            <?php if ($variant === 'photo-grid') : ?>
                <div class="post-feed__grid">
                    <?php foreach ($query->posts as $post_obj) :
                        echo laca_ed_post_card((int) $post_obj->ID, 'photo', [
                            'ratio'       => '3x4',
                            'heading_tag' => $title !== '' ? 'h3' : 'h2',
                            'taxonomy'    => $taxonomy,
                        ]);
                    endforeach; ?>
                </div>
            <?php elseif ($variant === 'craft-list') : ?>
                <div class="post-feed__craft-list">
                    <?php foreach ($query->posts as $post_obj) :
                        echo laca_ed_post_card((int) $post_obj->ID, 'list', [
                            'heading_tag' => $title !== '' ? 'h3' : 'h2',
                            'taxonomy'    => $taxonomy,
                        ]);
                    endforeach; ?>
                </div>
            <?php else : ?>
                <div class="post-feed__list">
                    <?php foreach ($query->posts as $post_obj) :
                        echo laca_ed_post_card((int) $post_obj->ID, 'row', [
                            'heading_tag' => $title !== '' ? 'h3' : 'h2',
                            'taxonomy'    => $taxonomy,
                        ]);
                    endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($show_pagination && $query->max_num_pages > 1 && function_exists('laca_ed_pagination')) : ?>
                <?php echo laca_ed_pagination($query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
            <?php endif; ?>
        <?php else : ?>
            <p class="post-feed__empty ed-caption"><?php esc_html_e('Chưa có bài viết nào.', 'laca'); ?></p>
        <?php endif; ?>
    </div>
</section>
