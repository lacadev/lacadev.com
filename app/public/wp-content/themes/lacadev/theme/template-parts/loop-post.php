<?php
/**
 * Editorial Loop Card fallback for search / archive grids.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id    = (int) get_the_ID();
$permalink  = get_permalink($post_id);
$title      = get_the_title($post_id);
$excerpt    = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($post_id)), 24, '…');
$has_thumb  = has_post_thumbnail($post_id) && function_exists('getResponsivePostThumbnail');
$post_type_slug = (string) get_post_type($post_id);
if ($post_type_slug === 'product') {
    $type_label = __('Sản phẩm', 'laca');
} else {
    $post_type  = get_post_type_object($post_type_slug);
    $type_label = ($post_type && !empty($post_type->labels->singular_name)) ? (string) $post_type->labels->singular_name : '';
}
?>
<article class="ed-card ed-card--photo-sm">
    <?php if ($has_thumb) : ?>
        <div class="ed-media ed-media--4x3">
            <?php
            echo getResponsivePostThumbnail($post_id, 'mobile', [
                'alt'             => '',
                'data-decorative' => '1',
                'loading'         => 'lazy',
                'decoding'        => 'async',
            ]);
            ?>
        </div>
    <?php else : ?>
        <div class="ed-media ed-media--empty ed-media--4x3">
            <span><?php echo esc_html($type_label !== '' ? $type_label : __('Nội dung', 'laca')); ?></span>
        </div>
    <?php endif; ?>

    <div class="ed-card__body">
        <?php if ($type_label !== '') : ?>
            <div class="ed-card__meta ed-meta"><?php echo esc_html($type_label); ?></div>
        <?php endif; ?>
        <?php if ($title !== '') : ?>
            <h3 class="ed-card__title">
                <a class="ed-card__title-link" href="<?php echo esc_url($permalink); ?>">
                    <?php echo esc_html($title); ?>
                </a>
            </h3>
        <?php endif; ?>
        <?php if ($excerpt !== '') : ?>
            <p class="ed-card__excerpt"><?php echo esc_html($excerpt); ?></p>
        <?php endif; ?>
    </div>
</article>
