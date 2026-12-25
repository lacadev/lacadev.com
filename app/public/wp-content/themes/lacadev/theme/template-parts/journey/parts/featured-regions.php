<?php
/**
 * Journey Archive Featured Part — Regions style (`featured-regions`).
 *
 * Regions style: 7/12 media + 5/12 details card with chip trip stats,
 * excerpt, and read link.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$featured_post = ($args['featured_post'] ?? null) instanceof \WP_Post ? $args['featured_post'] : null;
$taxonomy      = (string) ($args['taxonomy'] ?? 'category');

if (!$featured_post instanceof \WP_Post) {
    return;
}

$feat_id     = (int) $featured_post->ID;
$feat_url    = (string) get_permalink($feat_id);
$feat_title  = (string) get_the_title($feat_id);
$feat_region = function_exists('laca_journey_post_region_name')
    ? laca_journey_post_region_name($feat_id, $taxonomy)
    : '';
$feat_meta   = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($feat_id) : [];
$feat_stats  = function_exists('laca_journey_trip_stats_html')
    ? laca_journey_trip_stats_html($feat_id, ['days', 'distance', 'vehicle', 'season'], 'chips')
    : '';
$feat_excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($feat_id)), 32, '…');
if ($feat_excerpt === '' && !empty($feat_meta['route'])) {
    $feat_excerpt = (string) $feat_meta['route'];
}
$feat_thumb_id = (int) get_post_thumbnail_id($feat_id);
$feat_eyebrow  = $feat_region !== ''
    /* translators: %s: region name */
    ? sprintf(__('Bài nổi bật · %s', 'laca'), $feat_region)
    : __('Bài nổi bật', 'laca');
?>

<section class="ed-journey-featured ed-jr-featured" aria-label="<?php esc_attr_e('Bài hành trình nổi bật', 'laca'); ?>">
    <div class="ed-wrap">
        <article class="ed-card ed-jr-feat">
            <div class="ed-jr-feat__media">
                <?php if ($feat_thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                    <div class="ed-media ed-media--16x10">
                        <?php
                        echo getResponsivePostThumbnail($feat_id, 'desktop', [
                            'alt'             => '',
                            'data-decorative' => '1',
                            'fetchpriority'   => 'high',
                            'loading'         => 'eager',
                            'decoding'        => 'async',
                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                        ?>
                    </div>
                <?php else : ?>
                    <div class="ed-media ed-media--empty ed-media--16x10">
                        <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ed-jr-feat__body">
                <p class="ed-jr-feat__eyebrow ed-meta"><?php echo esc_html($feat_eyebrow); ?></p>
                <h2 class="ed-card__title ed-jr-feat__title">
                    <a class="ed-card__title-link" href="<?php echo esc_url($feat_url); ?>">
                        <?php echo esc_html($feat_title); ?>
                    </a>
                </h2>

                <?php if ($feat_stats !== '') : ?>
                    <?php echo $feat_stats; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                <?php endif; ?>

                <?php if ($feat_excerpt !== '') : ?>
                    <p class="ed-jr-feat__excerpt"><?php echo esc_html($feat_excerpt); ?></p>
                <?php endif; ?>

                <span class="ed-jr-feat__cta ed-eyebrow" aria-hidden="true">
                    <?php esc_html_e('Đọc nhật ký →', 'laca'); ?>
                </span>
            </div>
        </article>
    </div>
</section>
