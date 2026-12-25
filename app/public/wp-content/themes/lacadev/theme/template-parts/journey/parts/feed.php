<?php
/**
 * Journey Archive Unified Feed Part (`feed.php`).
 *
 * Responsive `journey-tile` card grid (3 cols >= $lg, 2 cols <= $lg, 1 col <= $sm),
 * empty state, and pagination. Shared identically by all 3 Journey featured styles.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$taxonomy      = (string) ($args['taxonomy'] ?? 'category');
$is_root       = !empty($args['is_root']);
$journey_url   = (string) ($args['journey_url'] ?? home_url('/'));
$featured_post = ($args['featured_post'] ?? null) instanceof \WP_Post ? $args['featured_post'] : null;
$feed_posts    = is_array($args['feed_posts'] ?? null) ? $args['feed_posts'] : [];
$wp_query_obj  = ($args['wp_query'] ?? null) instanceof \WP_Query ? $args['wp_query'] : null;
$has_pages     = ($wp_query_obj instanceof \WP_Query && $wp_query_obj->max_num_pages > 1);

if (empty($feed_posts) && $featured_post instanceof \WP_Post && !$has_pages) {
    return;
}
?>

<section class="ed-jr-feed">
    <div class="ed-wrap">
        <?php if (!empty($feed_posts)) : ?>
            <div class="ed-jr-grid ed-journey-grid">
                <?php foreach ($feed_posts as $post_obj) :
                    if (!$post_obj instanceof \WP_Post) {
                        continue;
                    }
                    echo laca_ed_post_card((int) $post_obj->ID, 'journey-tile', [
                        'heading_tag' => 'h2',
                        'taxonomy'    => $taxonomy,
                        'image_size'  => 'tablet',
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                endforeach; ?>
            </div>
        <?php elseif (!$featured_post instanceof \WP_Post) : ?>
            <div class="ed-jr-empty">
                <p class="ed-jr-empty__text"><?php esc_html_e('Chưa có hành trình nào trong mục này.', 'laca'); ?></p>
                <?php if (!$is_root && $journey_url !== '') : ?>
                    <a class="ed-btn ed-btn--secondary" href="<?php echo esc_url($journey_url); ?>" data-ed-nav="chip">
                        <?php esc_html_e('Về trang Hành trình', 'laca'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php get_template_part('template-parts/journey/parts/pagination', null, $args); ?>
    </div>
</section>
