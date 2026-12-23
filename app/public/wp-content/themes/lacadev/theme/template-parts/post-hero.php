<?php
/**
 * Single Post Hero Partial.
 *
 * - Posts in `hanh-trinh` branch (E1): full-bleed featured image hero with bottom dark gradient,
 *   white text (breadcrumb · location · reading time, H1, date), eager LCP image.
 * - All other posts: preserves existing `.post-hero` text hero layout unchanged.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id    = (int) get_the_ID();
$is_journey = function_exists('laca_ed_post_in_branch') && laca_ed_post_in_branch($post_id, 'hanh-trinh');

if ($is_journey) :
    $taxonomy     = (get_post_type($post_id) === 'blog' && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';
    $terms        = get_the_terms($post_id, $taxonomy);
    $region_term  = null;
    $journey_term = get_term_by('slug', 'hanh-trinh', $taxonomy);

    if (is_array($terms)) {
        foreach ($terms as $t) {
            if ($t instanceof \WP_Term && $t->slug !== 'hanh-trinh' && function_exists('laca_ed_term_in_branch') && laca_ed_term_in_branch($t, 'hanh-trinh')) {
                $region_term = $t;
                break;
            }
        }
    }

    $trip_meta   = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($post_id) : [];
    $region_name = !empty($trip_meta['location'])
        ? $trip_meta['location']
        : ($region_term instanceof \WP_Term ? $region_term->name : '');

    $reading_min = function_exists('laca_ed_reading_time') ? laca_ed_reading_time($post_id) : 1;
    /* translators: %d: estimated reading time in minutes */
    $reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);
    $has_thumb     = has_post_thumbnail($post_id);
?>
<header class="ed-journey-hero<?php echo $has_thumb ? '' : ' ed-journey-hero--no-image'; ?>">
    <?php if ($has_thumb && function_exists('getResponsivePostThumbnail')) : ?>
        <div class="ed-journey-hero__bg" aria-hidden="true">
            <?php
            echo getResponsivePostThumbnail($post_id, 'full', [
                'alt'           => '',
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'decoding'      => 'async',
            ]);
            ?>
        </div>
    <?php endif; ?>

    <div class="ed-journey-hero__scrim" aria-hidden="true"></div>

    <div class="ed-wrap ed-journey-hero__inner">
        <div class="ed-journey-hero__meta">
            <nav class="ed-journey-hero__bc" aria-label="<?php esc_attr_e('Đường dẫn bài viết', 'laca'); ?>">
                <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Trang chủ', 'laca'); ?></a>
                <?php if ($journey_term instanceof \WP_Term) :
                    $j_link = get_term_link($journey_term);
                    if (!is_wp_error($j_link)) :
                ?>
                    <span aria-hidden="true">/</span>
                    <a href="<?php echo esc_url($j_link); ?>"><?php echo esc_html($journey_term->name); ?></a>
                <?php
                    endif;
                endif;
                ?>
            </nav>

            <?php if ($region_name !== '') : ?>
                <span aria-hidden="true">·</span>
                <span><?php echo esc_html($region_name); ?></span>
            <?php endif; ?>

            <span aria-hidden="true">·</span>
            <span><?php echo esc_html($reading_label); ?></span>
        </div>

        <h1 class="ed-journey-hero__title"><?php the_title(); ?></h1>

        <time class="ed-journey-hero__date" datetime="<?php echo esc_attr(get_the_date('c', $post_id)); ?>">
            <?php echo esc_html(get_the_date(get_option('date_format'), $post_id)); ?>
        </time>
    </div>
</header>
<?php else : ?>
<!-- Hero Section -->
<div class="post-hero">
    <div class="container">
        <h1 class="post-title"><?php the_title(); ?></h1>
        <div class="post-meta">
            <span class="meta-item">
                <?php
                if (get_post_type() === 'service') {
                    _e('Dịch vụ chuyên nghiệp', 'laca');
                } else {
                    the_category(', ');
                }
                ?>
            </span>
            <span class="meta-separator">•</span>
            <span class="meta-item"><?php echo esc_html(get_the_date('d/m/Y')); ?></span>
            <span class="meta-separator">•</span>
            <span class="meta-item meta-item--viewcount"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php theViewCount(); ?> <?php esc_html_e('lượt xem', 'laca'); ?></span>
        </div>
    </div>
</div>
<?php endif; ?>
