<?php
/**
 * Single Post Editorial Footer Partial.
 *
 * Renders related posts below `.ed-post-end`:
 * - Journey branch (`hanh-trinh`): heading "Đi tiếp" + 3-col `photo-sm` grid (full `ed-wrap`).
 * - Craft / other posts: heading "Đọc thêm" + 5-item `compact` date-only list inside `.ed-reading-col`
 *   so left edge aligns exactly with H1, body prose, post-end bar, and comments.
 * - Prefers child terms first; backfills from root branch only to reach target count.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id   = (int) get_the_ID();
$post_type = get_post_type($post_id);
if (!$post_id || !in_array($post_type, ['post', 'blog'], true)) {
    return;
}

$is_journey = function_exists('laca_ed_post_in_notebook') && laca_ed_post_in_notebook($post_id, 'journey');
$taxonomy   = ($post_type === 'blog' && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';
$terms      = get_the_terms($post_id, $taxonomy);
$limit      = $is_journey ? 3 : 5;

$child_term_ids = [];
$root_term_ids  = [];

if (is_array($terms)) {
    foreach ($terms as $term) {
        if (!$term instanceof \WP_Term) {
            continue;
        }
        if ((int) $term->parent > 0) {
            $child_term_ids[] = (int) $term->term_id;
            $ancestors        = get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy');
            if (!empty($ancestors)) {
                $root_term_ids[] = (int) end($ancestors);
            }
        } else {
            $root_term_ids[] = (int) $term->term_id;
        }
    }
}

$child_term_ids = array_values(array_unique($child_term_ids));
$root_term_ids  = array_values(array_unique($root_term_ids));

$related_posts = [];
$exclude_ids   = [$post_id];

// Query 0 (HUB-32): prioritize posts in the same `series` first
if ($post_type === 'post' && taxonomy_exists('series')) {
    $series_terms = get_the_terms($post_id, 'series');
    if (is_array($series_terms) && !empty($series_terms)) {
        $series_term_ids = array_values(array_filter(array_map(
            static fn($t) => $t instanceof \WP_Term ? (int) $t->term_id : 0,
            $series_terms
        )));
        if (!empty($series_term_ids)) {
            $q_series = new \WP_Query([
                'post_type'              => 'post',
                'post_status'            => 'publish',
                'posts_per_page'         => $limit,
                'post__not_in'           => $exclude_ids,
                'ignore_sticky_posts'    => true,
                'no_found_rows'          => true,
                'update_post_meta_cache' => true,
                'update_post_term_cache' => true,
                'tax_query'              => [
                    [
                        'taxonomy' => 'series',
                        'field'    => 'term_id',
                        'terms'    => $series_term_ids,
                    ],
                ],
            ]);
            if (!empty($q_series->posts)) {
                $related_posts = $q_series->posts;
                foreach ($related_posts as $p) {
                    $exclude_ids[] = (int) $p->ID;
                }
            }
        }
    }
}

// Query 1: prioritize child terms (same region or sub-topic)
$remaining_after_series = $limit - count($related_posts);
if ($remaining_after_series > 0 && !empty($child_term_ids)) {
    $q_child = new \WP_Query([
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => $remaining_after_series,
        'post__not_in'           => $exclude_ids,
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
        'tax_query'              => [
            [
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $child_term_ids,
                'include_children' => true,
            ],
        ],
    ]);
    if (!empty($q_child->posts)) {
        $related_posts = array_merge($related_posts, $q_child->posts);
        foreach ($q_child->posts as $p) {
            $exclude_ids[] = (int) $p->ID;
        }
    }
}

// Query 2 (only if fewer than $limit found): backfill from root branch
$remaining = $limit - count($related_posts);
if ($remaining > 0 && !empty($root_term_ids)) {
    $q_root = new \WP_Query([
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => $remaining,
        'post__not_in'           => $exclude_ids,
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
        'tax_query'              => [
            [
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => $root_term_ids,
                'include_children' => true,
            ],
        ],
    ]);
    if (!empty($q_root->posts)) {
        $related_posts = array_merge($related_posts, $q_root->posts);
    }
}

$related_heading = $is_journey ? __('Đi tiếp', 'laca') : __('Đọc thêm', 'laca');

if (empty($related_posts) || !function_exists('laca_ed_post_card')) {
    return;
}
?>

<div class="ed-post-footer">
    <section class="ed-related-posts">
        <?php if ($is_journey) : ?>
            <h2 class="ed-related-posts__heading ed-h3">
                <?php echo esc_html($related_heading); ?>
            </h2>
            <div class="ed-related-posts__grid">
                <?php foreach ($related_posts as $rel_post) :
                    echo laca_ed_post_card((int) $rel_post->ID, 'photo-sm', [
                        'heading_tag' => 'h3',
                        'taxonomy'    => $taxonomy,
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                endforeach; ?>
            </div>
        <?php else : ?>
            <div class="ed-reading-col">
                <h2 class="ed-related-posts__heading ed-h3">
                    <?php echo esc_html($related_heading); ?>
                </h2>
                <div class="ed-related-posts__list">
                    <?php foreach ($related_posts as $rel_post) :
                        echo laca_ed_post_card((int) $rel_post->ID, 'compact', [
                            'heading_tag' => 'h3',
                            'taxonomy'    => $taxonomy,
                            'meta'        => 'date',
                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                    endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
