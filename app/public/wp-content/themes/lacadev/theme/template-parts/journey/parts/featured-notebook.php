<?php
/**
 * Journey Archive Featured Part — Notebook style (`featured-notebook`).
 *
 * Notebook style: 21:9 desktop image + overlapping card on `$edPaper`
 * with 4-cell trip stats and route (stacks cleanly below image on mobile).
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

$feat_id      = (int) $featured_post->ID;
$feat_url     = (string) get_permalink($feat_id);
$feat_title   = (string) get_the_title($feat_id);
$feat_meta    = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($feat_id) : [];
$feat_loc     = !empty($feat_meta['location'])
    ? (string) $feat_meta['location']
    : (function_exists('laca_journey_post_region_name') ? laca_journey_post_region_name($feat_id, $taxonomy) : '');
$feat_date    = get_the_date(function_exists('laca_ed_date_format') ? laca_ed_date_format() : '', $feat_id);
$feat_eyebrow = implode(' · ', array_filter([
    __('Bài nổi bật', 'laca'),
    $feat_loc,
    (string) $feat_date,
], static fn($v) => trim($v) !== ''));
$feat_stats = function_exists('laca_journey_trip_stats_html')
    ? laca_journey_trip_stats_html($feat_id, ['days', 'distance', 'vehicle', 'season'], 'cells')
    : '';
$feat_thumb_id = (int) get_post_thumbnail_id($feat_id);
?>

<section class="ed-journey-featured ed-jn-featured" aria-label="<?php esc_attr_e('Bài hành trình nổi bật', 'laca'); ?>">
    <div class="ed-wrap">
        <article class="ed-card ed-jn-feat">
            <div class="ed-jn-feat__media">
                <?php if ($feat_thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                    <div class="ed-media ed-jn-feat__frame">
                        <?php
                        echo getResponsivePostThumbnail($feat_id, 'large', [
                            'alt'             => '',
                            'data-decorative' => '1',
                            'fetchpriority'   => 'high',
                            'loading'         => 'eager',
                            'decoding'        => 'async',
                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                        ?>
                    </div>
                <?php else : ?>
                    <div class="ed-media ed-media--empty ed-jn-feat__frame">
                        <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ed-jn-feat__box">
                <p class="ed-jn-feat__eyebrow ed-meta"><?php echo esc_html($feat_eyebrow); ?></p>
                <h2 class="ed-card__title ed-jn-feat__title">
                    <a class="ed-card__title-link" href="<?php echo esc_url($feat_url); ?>">
                        <?php echo esc_html($feat_title); ?>
                    </a>
                </h2>

                <?php if ($feat_stats !== '') : ?>
                    <?php echo $feat_stats; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                <?php endif; ?>

                <?php if (!empty($feat_meta['route'])) : ?>
                    <p class="ed-jn-feat__route"><?php echo esc_html((string) $feat_meta['route']); ?></p>
                <?php endif; ?>

                <span class="ed-jn-feat__cta ed-eyebrow" aria-hidden="true">
                    <?php esc_html_e('Đọc nhật ký →', 'laca'); ?>
                </span>
            </div>
        </article>
    </div>
</section>
