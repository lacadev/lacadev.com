<?php
/**
 * Journey Archive Layout B — "Dọc đất nước" (`regions`).
 *
 * Default layout for root `/category/hanh-trinh/`.
 * Structure:
 * 1. 2-col hero: left = H1 (always current category name) + description + 3 aggregate stats;
 *    right = vertical ordered region timeline (120x76 thumb, name, count + up to 2 places),
 *    or featured post card when the term has neither children nor siblings.
 * 2. Page-1 horizontal bordered featured post (7/12 media with fetchpriority=high, 5/12 details).
 * 3. Region filter chip bar (`parts/nav.php`).
 * 4. 2-column 4:3 card grid (`laca_ed_post_card(..., 'journey-tile')`) + pagination.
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
$nav_terms     = is_array($args['nav_terms'] ?? null) ? $args['nav_terms'] : [];
$featured_post = ($args['featured_post'] ?? null) instanceof \WP_Post ? $args['featured_post'] : null;
$feed_posts    = is_array($args['feed_posts'] ?? null) ? $args['feed_posts'] : [];

if (!$current_term instanceof \WP_Term) {
    return;
}

$lead_text = trim(wp_strip_all_tags((string) $current_term->description));

// When there are no child/sibling terms to list on the right, promote the featured post there.
$featured_in_hero = (empty($nav_terms) && $featured_post instanceof \WP_Post);

$eyebrow_text = __('Nhật ký hành trình', 'laca');
if (!$is_root && (int) $current_term->parent > 0) {
    $parent_obj = get_term((int) $current_term->parent, $taxonomy);
    if ($parent_obj instanceof \WP_Term) {
        $eyebrow_text = $parent_obj->name;
    }
}
?>

<header class="ed-jr-hero">
    <div class="ed-wrap">
        <div class="ed-jr-hero__grid">
            <div class="ed-jr-hero__intro">
                <p class="ed-jr-hero__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow_text); ?></p>
                <h1 class="ed-jr-hero__title" tabindex="-1"><?php echo esc_html($current_term->name); ?></h1>
                <?php if ($lead_text !== '') : ?>
                    <p class="ed-jr-hero__lead"><?php echo esc_html($lead_text); ?></p>
                <?php endif; ?>

                <?php
                get_template_part('template-parts/journey/parts/stats', null, [
                    'stats'    => $stats,
                    'modifier' => 'regions',
                ]);
                ?>
            </div>

            <div class="ed-jr-hero__side">
                <?php if (!empty($nav_terms)) : ?>
                    <nav aria-label="<?php esc_attr_e('Danh sách vùng hành trình', 'laca'); ?>">
                        <ol class="ed-jr-regions">
                            <?php foreach ($nav_terms as $idx => $item) :
                                $item_term  = $item['term'];
                                $is_active  = !empty($item['active']);
                                $item_count = (int) ($item['count'] ?? 0);
                                $locations  = is_array($item['locations'] ?? null) ? $item['locations'] : [];

                                /* translators: %d: number of journey articles in a region */
                                $count_text = sprintf(_n('%d bài', '%d bài', $item_count, 'laca'), $item_count);
                                $meta_text  = !empty($locations)
                                    ? $count_text . ' · ' . implode(', ', $locations)
                                    : $count_text;

                                $cover_attrs = $idx === 0
                                    ? ['fetchpriority' => 'high', 'loading' => 'eager', 'decoding' => 'async']
                                    : ['loading' => 'lazy', 'decoding' => 'async'];
                                $cover_html = function_exists('laca_journey_term_cover')
                                    ? laca_journey_term_cover($item_term, 'mobile', $cover_attrs)
                                    : '';
                                ?>
                                <li class="ed-jr-regions__item<?php echo $is_active ? ' is-active' : ''; ?>">
                                    <span class="ed-jr-regions__dot" aria-hidden="true"></span>
                                    <a
                                        class="ed-jr-regions__link"
                                        href="<?php echo esc_url((string) $item['url']); ?>"
                                        data-ed-nav="chip"
                                        <?php echo $is_active ? 'aria-current="page"' : ''; ?>
                                    >
                                        <span class="ed-jr-regions__thumb ed-media<?php echo $cover_html === '' ? ' ed-media--empty' : ''; ?>">
                                            <?php if ($cover_html !== '') : ?>
                                                <?php echo $cover_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                                            <?php else : ?>
                                                <span><?php echo esc_html(mb_substr((string) $item['name'], 0, 1)); ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="ed-jr-regions__body">
                                            <span class="ed-jr-regions__name"><?php echo esc_html((string) $item['name']); ?></span>
                                            <span class="ed-jr-regions__meta"><?php echo esc_html($meta_text); ?></span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                <?php elseif ($featured_in_hero) :
                    echo laca_ed_post_card((int) $featured_post->ID, 'journey-tile', [
                        'heading_tag' => 'h2',
                        'taxonomy'    => $taxonomy,
                        'image_size'  => 'desktop',
                    ]);
                endif; ?>
            </div>
        </div>
    </div>
</header>

<?php if ($featured_post instanceof \WP_Post && !$featured_in_hero) :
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
    <section class="ed-jr-featured" aria-label="<?php esc_attr_e('Bài hành trình nổi bật', 'laca'); ?>">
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
                    <p class="ed-jr-feat__eyebrow ed-eyebrow"><?php echo esc_html($feat_eyebrow); ?></p>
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
<?php endif; ?>

<?php
get_template_part('template-parts/journey/parts/nav', null, array_merge($args, ['variant' => 'regions']));
?>

<?php
$wp_query_obj = ($args['wp_query'] ?? null) instanceof \WP_Query ? $args['wp_query'] : null;
$has_pages    = ($wp_query_obj instanceof \WP_Query && $wp_query_obj->max_num_pages > 1);
if (!empty($feed_posts) || !$featured_post instanceof \WP_Post || $has_pages) :
?>
<section class="ed-jr-feed">
    <div class="ed-wrap">
        <?php if (!empty($feed_posts)) : ?>
            <div class="ed-jr-grid">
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
<?php endif; ?>
