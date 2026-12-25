<?php
/**
 * Mini Journey Layout A ("Sổ tay cung đường" — `notebook`) for `journal-split-block` right column.
 *
 * Reuses `laca_journey_post_region_name`, `laca_journey_trip_stats_html`, and `laca_ed_post_card(..., 'journey-row')`.
 * Headings use `<h4>` only (never `<h1>` or `<h2>`); no nav chips, pagination, or newsletter band.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$term     = ($args['term'] ?? null) instanceof \WP_Term ? $args['term'] : null;
$posts    = is_array($args['posts'] ?? null) ? array_values($args['posts']) : [];
$taxonomy = !empty($args['taxonomy']) ? sanitize_key((string) $args['taxonomy']) : 'category';

if (empty($posts)) {
    return;
}

$lead_post = $posts[0] instanceof \WP_Post ? $posts[0] : null;
$sub_posts = array_slice($posts, 1);
?>

<?php if ($lead_post instanceof \WP_Post) :
    $feat_id       = (int) $lead_post->ID;
    $feat_url      = (string) get_permalink($feat_id);
    $feat_title    = (string) get_the_title($feat_id);
    $feat_meta     = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($feat_id) : [];
    $feat_region   = function_exists('laca_journey_post_region_name')
        ? laca_journey_post_region_name($feat_id, $taxonomy)
        : '';
    $feat_eyebrow  = $feat_region !== ''
        ? $feat_region
        : (!empty($feat_meta['location']) ? (string) $feat_meta['location'] : ($term instanceof \WP_Term ? $term->name : ''));
    $feat_stats    = function_exists('laca_journey_trip_stats_html')
        ? laca_journey_trip_stats_html($feat_id, ['days', 'distance', 'vehicle', 'season'], 'cells')
        : '';
    $feat_thumb_id = (int) get_post_thumbnail_id($feat_id);
    ?>
    <article class="ed-card ed-jn-mini__feat">
        <div class="ed-jn-mini__media">
            <?php if ($feat_thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                <div class="ed-media ed-media--3x2 ed-jn-mini__frame">
                    <?php
                    echo getResponsivePostThumbnail($feat_id, 'tablet', [
                        'alt'             => '',
                        'data-decorative' => '1',
                        'loading'         => 'lazy',
                        'decoding'        => 'async',
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                    ?>
                </div>
            <?php else : ?>
                <div class="ed-media ed-media--empty ed-media--3x2 ed-jn-mini__frame">
                    <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="ed-jn-mini__box">
            <?php if ($feat_eyebrow !== '') : ?>
                <p class="ed-jn-mini__eyebrow ed-eyebrow"><?php echo esc_html($feat_eyebrow); ?></p>
            <?php endif; ?>

            <h4 class="ed-card__title ed-jn-mini__title">
                <a class="ed-card__title-link" href="<?php echo esc_url($feat_url); ?>">
                    <?php echo esc_html($feat_title); ?>
                </a>
            </h4>

            <?php if ($feat_stats !== '') : ?>
                <?php echo $feat_stats; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
            <?php endif; ?>

            <?php if (!empty($feat_meta['route'])) : ?>
                <p class="ed-jn-mini__route"><?php echo esc_html((string) $feat_meta['route']); ?></p>
            <?php endif; ?>
        </div>
    </article>
<?php endif; ?>

<?php if (!empty($sub_posts)) : ?>
    <div class="ed-jn-list">
        <?php foreach ($sub_posts as $idx => $post_obj) :
            if (!$post_obj instanceof \WP_Post) {
                continue;
            }
            echo laca_ed_post_card((int) $post_obj->ID, 'journey-row', [
                'heading_tag' => 'h4',
                'taxonomy'    => $taxonomy,
                'image_size'  => 'mobile',
                'index'       => $idx + 2,
                'reverse'     => false,
            ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
        endforeach; ?>
    </div>
<?php endif; ?>
