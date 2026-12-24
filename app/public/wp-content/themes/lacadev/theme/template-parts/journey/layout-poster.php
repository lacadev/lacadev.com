<?php
/**
 * Journey Archive Layout C — "Poster ảnh" (`poster`).
 *
 * Structure:
 * 1. Forest-green hero band (`--ed-j-forest-band`): vertical label "Nhật ký · {year} · {km} km" (desktop),
 *    5 staggered vertical photo strips (falls back to 1 full-width horizontal photo when < 3 images;
 *    horizontal scroll-snap strip on mobile without page overflow), giant display H1 (category name) + lead.
 * 2. Large-type filter chip bar (`parts/nav.php` variant `poster`).
 * 3. 12-column editorial grid (`journey-poster` cards with circular km stamp when `distance` exists):
 *    slot pattern 7-col tall + 2×5-col + 2×6-col repeating (graceful full/half span for 1–2 posts) + pagination.
 * 4. Clay-orange newsletter band (styled via `.ed-journey--poster ~ .block-newsletter`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_term = $args['current_term'] ?? null;
$taxonomy     = (string) ($args['taxonomy'] ?? 'category');
$is_root      = !empty($args['is_root']);
$journey_url  = (string) ($args['journey_url'] ?? home_url('/'));
$stats        = is_array($args['stats'] ?? null) ? $args['stats'] : ['trips' => 0, 'km' => 0, 'days' => 0];
$nav_terms    = is_array($args['nav_terms'] ?? null) ? $args['nav_terms'] : [];
$main_posts   = is_array($args['main_posts'] ?? null) ? $args['main_posts'] : [];

if (!$current_term instanceof \WP_Term) {
    return;
}

$lead_text = trim(wp_strip_all_tags((string) $current_term->description));

// Latest post year or current year for the vertical label.
$latest_year = !empty($main_posts) && $main_posts[0] instanceof \WP_Post
    ? (string) get_the_date('Y', (int) $main_posts[0]->ID)
    : wp_date('Y');

$total_km = (int) ($stats['km'] ?? 0);
if ($total_km > 0) {
    /* translators: 1: year (e.g. 2026), 2: formatted kilometers */
    $vertical_label = sprintf(__('Nhật ký · %1$s · %2$s km', 'laca'), $latest_year, number_format_i18n($total_km));
} else {
    /* translators: %s: year (e.g. 2026) */
    $vertical_label = sprintf(__('Nhật ký · %s', 'laca'), $latest_year);
}

$strips = function_exists('laca_journey_poster_strips')
    ? laca_journey_poster_strips($current_term, $main_posts, $nav_terms)
    : [];
$strip_count    = count($strips);
$use_strips     = ($strip_count >= 3);
$single_hero    = (!$use_strips && function_exists('laca_journey_poster_hero_cover'))
    ? laca_journey_poster_hero_cover($current_term, $main_posts)
    : null;
$has_hero_media = ($use_strips || is_array($single_hero));
$hero_modifier  = $use_strips ? 'ed-jp-hero--strips' : (is_array($single_hero) ? 'ed-jp-hero--single' : 'ed-jp-hero--minimal');
$post_count     = count($main_posts);
?>

<header class="ed-jp-hero <?php echo esc_attr($hero_modifier); ?>">
    <div class="ed-wrap">
        <?php if ($has_hero_media) : ?>
            <div class="ed-jp-hero__top">
                <p class="ed-jp-hero__vert" aria-hidden="true"><?php echo esc_html($vertical_label); ?></p>

                <?php if ($use_strips) : ?>
                    <div
                        class="ed-jp-strips"
                        style="--ed-jp-strip-cols: <?php echo esc_attr((string) $strip_count); ?>;"
                    >
                        <?php foreach ($strips as $s_idx => $strip) :
                            $img_attr = [
                                'alt'             => '',
                                'data-decorative' => '1',
                                'loading'         => $s_idx < 2 ? 'eager' : 'lazy',
                                'decoding'        => 'async',
                            ];
                            if ($s_idx === 0) {
                                $img_attr['fetchpriority'] = 'high';
                            }
                            $img_html = function_exists('getResponsiveImage')
                                ? getResponsiveImage((int) $strip['img_id'], 'tablet', $img_attr)
                                : wp_get_attachment_image((int) $strip['img_id'], 'medium_large', false, $img_attr);
                            $offset_cls = ($s_idx % 2 === 1) ? ' is-offset' : '';
                            ?>
                            <a class="ed-jp-strips__item<?php echo esc_attr($offset_cls); ?>" href="<?php echo esc_url((string) $strip['url']); ?>">
                                <span class="ed-media ed-jp-strips__media">
                                    <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                                </span>
                                <?php if (!empty($strip['label'])) : ?>
                                    <span class="ed-jp-strips__label"><?php echo esc_html((string) $strip['label']); ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php elseif (is_array($single_hero)) :
                    $hero_img = function_exists('getResponsiveImage')
                        ? getResponsiveImage((int) $single_hero['img_id'], 'large', [
                            'alt'             => '',
                            'data-decorative' => '1',
                            'fetchpriority'   => 'high',
                            'loading'         => 'eager',
                            'decoding'        => 'async',
                        ])
                        : wp_get_attachment_image((int) $single_hero['img_id'], 'large', false, [
                            'alt'           => '',
                            'fetchpriority' => 'high',
                            'loading'       => 'eager',
                        ]);
                    ?>
                    <div class="ed-jp-hero__banner">
                        <div class="ed-media ed-jp-hero__banner-media">
                            <?php echo $hero_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                        </div>
                        <?php if (!empty($single_hero['label'])) : ?>
                            <span class="ed-jp-strips__label"><?php echo esc_html((string) $single_hero['label']); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ed-jp-hero__bottom">
                <h1 class="ed-jp-hero__title" tabindex="-1"><?php echo esc_html($current_term->name); ?></h1>
                <?php if ($lead_text !== '') : ?>
                    <p class="ed-jp-hero__lead"><?php echo esc_html($lead_text); ?></p>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="ed-jp-hero__minimal-row">
                <p class="ed-jp-hero__vert" aria-hidden="true"><?php echo esc_html($vertical_label); ?></p>
                <div class="ed-jp-hero__bottom">
                    <h1 class="ed-jp-hero__title" tabindex="-1"><?php echo esc_html($current_term->name); ?></h1>
                    <?php if ($lead_text !== '') : ?>
                        <p class="ed-jp-hero__lead"><?php echo esc_html($lead_text); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php
get_template_part('template-parts/journey/parts/nav', null, array_merge($args, ['variant' => 'poster']));
?>

<section class="ed-jp-feed">
    <div class="ed-wrap">
        <?php if (!empty($main_posts)) : ?>
            <div class="ed-jp-grid">
                <?php foreach ($main_posts as $idx => $post_obj) :
                    if (!$post_obj instanceof \WP_Post) {
                        continue;
                    }

                    if ($post_count === 1) {
                        $slot = 'full';
                    } elseif ($post_count === 2) {
                        $slot = 'half';
                    } else {
                        $mod = $idx % 5;
                        if ($mod === 0) {
                            $slot = 'hero';
                        } elseif ($mod === 1 || $mod === 2) {
                            $slot = 'side';
                        } else {
                            $slot = 'half';
                        }
                    }

                    echo laca_ed_post_card((int) $post_obj->ID, 'journey-poster', [
                        'heading_tag' => $idx === 0 ? 'h2' : 'h3',
                        'taxonomy'    => $taxonomy,
                        'slot'        => $slot,
                        'priority'    => ($idx === 0 && !$has_hero_media),
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                endforeach; ?>
            </div>
        <?php else : ?>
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
