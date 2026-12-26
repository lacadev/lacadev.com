<?php
/**
 * Shared Editorial Notebook Feed (optional page-1 featured post + configurable list/grid/text feed + pagination + empty state).
 *
 * Reused by `home.php` (Blog hub), `editorial-journal-archive.php` (Craft notebook),
 * and `archive.php` (post tag/author/date archives) with zero markup duplication.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$main_posts = isset($args['main_posts']) && is_array($args['main_posts']) ? $args['main_posts'] : [];
$paged      = isset($args['paged']) ? max(1, (int) $args['paged']) : max(1, (int) get_query_var('paged'));
$taxonomy   = !empty($args['taxonomy']) ? (string) $args['taxonomy'] : 'category';
$post_type  = !empty($args['post_type']) ? (string) $args['post_type'] : 'post';
$wp_query   = isset($args['wp_query']) && $args['wp_query'] instanceof \WP_Query ? $args['wp_query'] : $GLOBALS['wp_query'];
$featured   = array_key_exists('featured', $args) ? (bool) $args['featured'] : true;

$allowed_layouts = ['list', 'grid', 'text'];
$layout          = isset($args['layout']) && in_array($args['layout'], $allowed_layouts, true)
    ? (string) $args['layout']
    : 'list';

$variant_map  = [
    'list' => 'list',
    'grid' => 'photo-sm',
    'text' => 'text',
];
$card_variant = $variant_map[$layout];

if (!empty($main_posts)) {
    update_post_caches($main_posts, $post_type, true, true);
    update_object_term_cache(wp_list_pluck($main_posts, 'ID'), $post_type);
}

$featured_id = 0;
if ($featured && $paged === 1 && !empty($main_posts) && $main_posts[0] instanceof \WP_Post) {
    $featured_id = (int) $main_posts[0]->ID;
}

$feed_posts = $featured_id > 0 ? array_slice($main_posts, 1) : $main_posts;
?>

<?php if ($featured_id > 0) :
    echo render_block([
        'blockName'    => 'lacadev/featured-post-block',
        'attrs'        => [
            'mode'   => 'manual',
            'postId' => $featured_id,
            'label'  => __('Bài nổi bật', 'laca'),
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
endif; ?>

<section class="ed-section block-post-feed block-post-feed--<?php echo esc_attr($layout); ?>">
    <div class="ed-wrap">
        <?php if (!empty($feed_posts)) : ?>
            <div class="post-feed__list post-feed__list--<?php echo esc_attr($layout); ?>">
                <?php foreach ($feed_posts as $post_obj) :
                    if (!$post_obj instanceof \WP_Post) {
                        continue;
                    }
                    echo laca_ed_post_card((int) $post_obj->ID, $card_variant, [
                        'heading_tag' => 'h2',
                        'taxonomy'    => $taxonomy,
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                endforeach; ?>
            </div>
        <?php elseif ($featured_id === 0) : ?>
            <p class="post-feed__empty ed-caption"><?php esc_html_e('Chưa có bài viết nào.', 'laca'); ?></p>
        <?php endif; ?>

        <?php if ($wp_query instanceof \WP_Query && function_exists('laca_ed_pagination')) : ?>
            <?php echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
        <?php endif; ?>
    </div>
</section>
