<?php
/**
 * Journey Archive Layout A — "Sổ tay cung đường" (`notebook`).
 *
 * Default layout for child categories under `hanh-trinh`.
 * Surface: `--ed-j-paper`, aggregate numbers `--ed-j-forest`, row index `--ed-j-clay-text`.
 * Structure:
 * 1. Header: H1 (always current category name) + description + 3 aggregate stats (Ngày trên xe).
 * 2. Page-1 featured post: 21:9 desktop image (fetchpriority=high) + paper text box overlapping bottom-left
 *    (stacks cleanly below image on mobile), eyebrow, H2 title, 4-cell trip stats, route, read link.
 * 3. Filter chips (`parts/nav.php`) with counts.
 * 4. Alternating photo/text rows (`journey-row`) with continuous 02, 03… numbering across pages + pagination.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_term  = $args['current_term'] ?? null;
$taxonomy      = (string) ($args['taxonomy'] ?? 'category');
$is_root       = !empty($args['is_root']);
$journey_url   = (string) ($args['journey_url'] ?? home_url('/'));
$stats         = is_array($args['stats'] ?? null) ? $args['stats'] : ['trips' => 0, 'km' => 0, 'days' => 0];
$paged         = isset($args['paged']) ? max(1, (int) $args['paged']) : 1;
$featured_post = ($args['featured_post'] ?? null) instanceof \WP_Post ? $args['featured_post'] : null;
$feed_posts    = is_array($args['feed_posts'] ?? null) ? $args['feed_posts'] : [];
$wp_query_obj  = ($args['wp_query'] ?? null) instanceof \WP_Query ? $args['wp_query'] : null;

if (!$current_term instanceof \WP_Term) {
    return;
}

$lead_text    = trim(wp_strip_all_tags((string) $current_term->description));
$eyebrow_text = __('Nhật ký rong ruổi', 'laca');
if (!$is_root && (int) $current_term->parent > 0) {
    $parent_obj = get_term((int) $current_term->parent, $taxonomy);
    if ($parent_obj instanceof \WP_Term) {
        $eyebrow_text = $parent_obj->name;
    }
}

$per_page = ($wp_query_obj instanceof \WP_Query && (int) $wp_query_obj->get('posts_per_page') > 0)
    ? (int) $wp_query_obj->get('posts_per_page')
    : max(1, (int) get_option('posts_per_page', 10));

$start_index = $paged === 1
    ? ($featured_post instanceof \WP_Post ? 2 : 1)
    : (($paged - 1) * $per_page) + 1;
?>

<header class="ed-jn-head">
    <div class="ed-wrap">
        <div class="ed-jn-head__grid">
            <div class="ed-jn-head__intro">
                <p class="ed-jn-head__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow_text); ?></p>
                <h1 class="ed-jn-head__title" tabindex="-1"><?php echo esc_html($current_term->name); ?></h1>
                <?php if ($lead_text !== '') : ?>
                    <p class="ed-jn-head__lead"><?php echo esc_html($lead_text); ?></p>
                <?php endif; ?>
            </div>

            <div class="ed-jn-head__stats">
                <?php
                get_template_part('template-parts/journey/parts/stats', null, [
                    'stats'      => $stats,
                    'days_label' => __('Ngày trên xe', 'laca'),
                    'modifier'   => 'notebook',
                ]);
                ?>
            </div>
        </div>
    </div>
</header>

<?php if ($featured_post instanceof \WP_Post) :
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
    <section class="ed-jn-featured" aria-label="<?php esc_attr_e('Bài hành trình nổi bật', 'laca'); ?>">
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
                    <p class="ed-jn-feat__eyebrow ed-eyebrow"><?php echo esc_html($feat_eyebrow); ?></p>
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
<?php endif; ?>

<?php
get_template_part('template-parts/journey/parts/nav', null, array_merge($args, ['variant' => 'notebook']));
?>

<?php
$has_pages = ($wp_query_obj instanceof \WP_Query && $wp_query_obj->max_num_pages > 1);
if (!empty($feed_posts) || !$featured_post instanceof \WP_Post || $has_pages) :
?>
<section class="ed-jn-feed">
    <div class="ed-wrap">
        <?php if (!empty($feed_posts)) : ?>
            <div class="ed-jn-list">
                <?php foreach ($feed_posts as $idx => $post_obj) :
                    if (!$post_obj instanceof \WP_Post) {
                        continue;
                    }
                    echo laca_ed_post_card((int) $post_obj->ID, 'journey-row', [
                        'heading_tag' => 'h2',
                        'taxonomy'    => $taxonomy,
                        'image_size'  => 'tablet',
                        'index'       => $start_index + $idx,
                        'reverse'     => ($idx % 2 === 1),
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
<?php endif; ?>
