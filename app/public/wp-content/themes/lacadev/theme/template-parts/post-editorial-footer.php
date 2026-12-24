<?php
/**
 * Single Post Editorial Footer Partial (E6).
 *
 * Renders:
 * 1. Author box (avatar, display name, bio if non-empty)
 * 2. Related posts:
 *    - Journey branch (`hanh-trinh`): heading "Đi tiếp" + 3-col `photo-sm` cards.
 *    - Other posts (e.g. "Ghi chép nghề"): heading "Đọc tiếp" + `compact` cards (no empty photo frames).
 *    - Prefers child terms first; falls back to root branch terms only to fill remaining slots up to 3.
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

$author_id   = (int) get_post_field('post_author', $post_id);
$author_name = $author_id > 0 ? get_the_author_meta('display_name', $author_id) : '';
$author_bio  = $author_id > 0 ? trim((string) get_the_author_meta('description', $author_id)) : '';

$is_journey = function_exists('laca_ed_post_in_branch') && laca_ed_post_in_branch($post_id, 'hanh-trinh');
$taxonomy   = ($post_type === 'blog' && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';
$terms      = get_the_terms($post_id, $taxonomy);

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

// Query 1: prioritize child terms (e.g. same region "Tây Bắc" or sub-topic "SEO")
if (!empty($child_term_ids)) {
    $q_child = new \WP_Query([
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => 3,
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
    $related_posts = $q_child->posts;
    foreach ($related_posts as $p) {
        $exclude_ids[] = (int) $p->ID;
    }
}

// Query 2 (only if fewer than 3 found): backfill from root branch
$remaining = 3 - count($related_posts);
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

$related_heading = $is_journey ? __('Đi tiếp', 'laca') : __('Đọc tiếp', 'laca');
?>

<div class="ed-post-footer">
    <?php if ($author_name !== '') : ?>
        <section class="ed-author-box" aria-label="<?php esc_attr_e('Tác giả bài viết', 'laca'); ?>">
            <div class="ed-author-box__media">
                <?php echo function_exists('laca_ed_author_avatar') ? laca_ed_author_avatar($author_id, $author_name, 'ed-author-box__avatar') : get_avatar($author_id, 96, '', $author_name, ['class' => 'ed-author-box__avatar']); ?>
            </div>
            <div class="ed-author-box__body">
                <p class="ed-author-box__eyebrow ed-eyebrow"><?php esc_html_e('Viết bởi', 'laca'); ?></p>
                <h2 class="ed-author-box__name"><?php echo esc_html($author_name); ?></h2>
                <?php if ($author_bio !== '') : ?>
                    <p class="ed-author-box__bio"><?php echo esc_html($author_bio); ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($related_posts) && function_exists('laca_ed_post_card')) : ?>
        <section class="ed-related-posts">
            <h2 class="ed-related-posts__heading ed-h2<?php echo $is_journey ? '' : ' ed-reading-col'; ?>">
                <?php echo esc_html($related_heading); ?>
            </h2>
            <?php if ($is_journey) : ?>
                <div class="ed-related-posts__grid">
                    <?php foreach ($related_posts as $rel_post) :
                        echo laca_ed_post_card((int) $rel_post->ID, 'photo-sm', [
                            'heading_tag' => 'h3',
                            'taxonomy'    => $taxonomy,
                        ]);
                    endforeach; ?>
                </div>
            <?php else : ?>
                <div class="ed-related-posts__list">
                    <?php foreach ($related_posts as $rel_post) :
                        echo laca_ed_post_card((int) $rel_post->ID, 'compact', [
                            'heading_tag' => 'h3',
                            'taxonomy'    => $taxonomy,
                        ]);
                    endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
