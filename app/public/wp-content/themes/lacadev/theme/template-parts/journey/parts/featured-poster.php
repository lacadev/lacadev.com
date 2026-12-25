<?php
/**
 * Journey Archive Featured Part — Poster style (`featured-poster`).
 *
 * Frameless staggered vertical strips floating directly on `$edPaper`:
 * - 3–5 gallery images: separate strips alternating top (odd) / bottom (even),
 *   caption carried in `alt` and optional hover tooltip on desktop `>= $md`.
 * - < 3 images: single cover / featured image sliced seamlessly across 5 staggered strips.
 * - No image at all: omits media container and renders text column only.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_term  = $args['current_term'] ?? null;
$taxonomy      = (string) ($args['taxonomy'] ?? 'category');
$nav_terms     = is_array($args['nav_terms'] ?? null) ? $args['nav_terms'] : [];
$main_posts    = is_array($args['main_posts'] ?? null) ? $args['main_posts'] : [];
$featured_post = ($args['featured_post'] ?? null) instanceof \WP_Post ? $args['featured_post'] : null;

if (!$current_term instanceof \WP_Term || !$featured_post instanceof \WP_Post) {
    return;
}

$hero_media = function_exists('laca_journey_poster_hero_media')
    ? laca_journey_poster_hero_media($current_term, $main_posts, $nav_terms)
    : ['mode' => 'minimal', 'strips' => [], 'single' => null];
$hero_media = (array) apply_filters('laca_journey_featured_poster_media', $hero_media, $current_term, $main_posts, $nav_terms);

$hero_mode   = (string) ($hero_media['mode'] ?? 'minimal');
$strips      = is_array($hero_media['strips'] ?? null) ? $hero_media['strips'] : [];
$single_hero = is_array($hero_media['single'] ?? null) ? $hero_media['single'] : null;
$strip_count = count($strips);
$use_strips  = ($hero_mode === 'strips' && $strip_count >= 3);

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
$feat_excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($feat_id)), 32, '…');
if ($feat_excerpt === '' && !empty($feat_meta['route'])) {
    $feat_excerpt = (string) $feat_meta['route'];
}

// Resolve single-image slice fallback when < 3 gallery strips exist.
$slice_img_id  = 0;
$slice_img_url = '';
$slice_alt     = $feat_title;
if (!$use_strips) {
    if (is_array($single_hero) && !empty($single_hero['img_id'])) {
        $slice_img_id = (int) $single_hero['img_id'];
        $candidate_alt = trim((string) ($single_hero['alt'] ?? ''));
        if ($candidate_alt === '' && !empty($single_hero['label'])) {
            $candidate_alt = trim((string) $single_hero['label']);
        }
        if ($candidate_alt !== '') {
            $slice_alt = $candidate_alt;
        }
    } elseif (function_exists('laca_journey_term_cover_id')) {
        $slice_img_id = (int) laca_journey_term_cover_id($current_term);
    }

    if ($slice_img_id <= 0) {
        $slice_img_id = (int) get_post_thumbnail_id($feat_id);
    }

    if ($slice_img_id > 0) {
        $resolved_url = wp_get_attachment_image_url($slice_img_id, 'large');
        if (is_string($resolved_url) && $resolved_url !== '') {
            $slice_img_url = $resolved_url;
        }
    }
}
?>

<section class="ed-journey-featured ed-jp-featured" aria-label="<?php esc_attr_e('Bài hành trình nổi bật', 'laca'); ?>">
    <div class="ed-wrap">
        <article class="ed-card ed-jp-feat">
            <?php if ($use_strips) : ?>
                <a class="ed-jp-feat__media" href="<?php echo esc_url($feat_url); ?>" tabindex="-1">
                    <div
                        class="ed-jp-strips"
                        style="--ed-jp-strip-cols: <?php echo esc_attr((string) $strip_count); ?>;"
                    >
                        <?php foreach ($strips as $s_idx => $strip) :
                            $caption  = trim((string) ($strip['label'] ?? ''));
                            $alt_text = trim((string) ($strip['alt'] ?? ''));
                            if ($alt_text === '' && $caption !== '') {
                                $alt_text = $caption;
                            }
                            $img_attr = [
                                'alt'      => $alt_text,
                                'loading'  => $s_idx === 0 ? 'eager' : 'lazy',
                                'decoding' => 'async',
                            ];
                            if ($alt_text === '') {
                                $img_attr['data-decorative'] = '1';
                            }
                            if ($s_idx === 0) {
                                $img_attr['fetchpriority'] = 'high';
                            }
                            $img_html = function_exists('getResponsiveImage')
                                ? getResponsiveImage((int) $strip['img_id'], 'tablet', $img_attr)
                                : wp_get_attachment_image((int) $strip['img_id'], 'medium_large', false, $img_attr);
                            ?>
                            <span class="ed-jp-strips__item">
                                <span class="ed-media ed-jp-strips__media">
                                    <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                                </span>
                                <?php if ($caption !== '') : ?>
                                    <span class="ed-jp-strips__tip" aria-hidden="true"><?php echo esc_html($caption); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </a>
            <?php elseif ($slice_img_url !== '') : ?>
                <a class="ed-jp-feat__media" href="<?php echo esc_url($feat_url); ?>" tabindex="-1">
                    <div
                        class="ed-jp-strips ed-jp-strips--sliced"
                        role="img"
                        aria-label="<?php echo esc_attr($slice_alt); ?>"
                        style="--ed-jp-strip-cols: 5; --ed-jp-slice-img: url('<?php echo esc_url($slice_img_url); ?>');"
                    >
                        <?php for ($slice_i = 0; $slice_i < 5; $slice_i++) : ?>
                            <span
                                class="ed-jp-strips__item ed-jp-strips__item--slice"
                                style="--i: <?php echo esc_attr((string) $slice_i); ?>;"
                                aria-hidden="true"
                            ></span>
                        <?php endfor; ?>
                    </div>
                </a>
            <?php endif; ?>

            <div class="ed-jp-feat__body">
                <p class="ed-jp-feat__meta ed-meta"><?php echo esc_html($feat_eyebrow); ?></p>
                <h2 class="ed-card__title ed-jp-feat__title">
                    <a class="ed-card__title-link" href="<?php echo esc_url($feat_url); ?>">
                        <?php echo esc_html($feat_title); ?>
                    </a>
                </h2>

                <?php if ($feat_excerpt !== '') : ?>
                    <p class="ed-jp-feat__excerpt"><?php echo esc_html($feat_excerpt); ?></p>
                <?php endif; ?>

                <span class="ed-jp-feat__cta ed-eyebrow" aria-hidden="true">
                    <?php esc_html_e('Đọc nhật ký →', 'laca'); ?>
                </span>
            </div>
        </article>
    </div>
</section>
