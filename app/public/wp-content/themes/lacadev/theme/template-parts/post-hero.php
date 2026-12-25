<?php
/**
 * Single Post Hero Partial (Minimal Monochrome Editorial).
 *
 * Unified for both Journey (`hanh-trinh`) and Craft (`ghi-chep-nghe`) / standard posts:
 * - Breadcrumb meta (Be Vietnam Pro 12px `--ed-muted`, `/` separator)
 * - H1 Be Vietnam Pro SemiBold inside 760px reading column
 * - Meta line below (`CHUYÊN MỤC | NGÀY | X PHÚT ĐỌC`, or `ĐỊA ĐIỂM | NGÀY | X PHÚT ĐỌC`)
 * - Featured image below title with square corners (eager LCP)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id    = (int) get_the_ID();
$is_journey = function_exists('laca_ed_post_in_notebook') && laca_ed_post_in_notebook($post_id, 'journey');
$post_type  = get_post_type($post_id);
$taxonomy   = ($post_type === 'blog' && taxonomy_exists('blog_cat')) ? 'blog_cat' : 'category';

$reading_min = function_exists('laca_ed_reading_time') ? laca_ed_reading_time($post_id) : 1;
/* translators: %d: estimated reading time in minutes */
$reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);

$date_format  = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');
$date_iso     = get_the_date('c', $post_id);
$date_display = get_the_date($date_format, $post_id);

$primary_label = '';
if ($is_journey) {
    $trip_meta = function_exists('laca_ed_trip_meta') ? laca_ed_trip_meta($post_id) : [];
    if (!empty($trip_meta['location'])) {
        $primary_label = $trip_meta['location'];
    } else {
        $terms = get_the_terms($post_id, $taxonomy);
        if (is_array($terms)) {
            $post_lang    = function_exists('pll_get_post_language') ? (string) pll_get_post_language($post_id) : '';
            $journey_root = function_exists('laca_ed_notebook_root')
                ? laca_ed_notebook_root('journey', $taxonomy, $post_lang !== '' ? $post_lang : null)
                : null;
            $journey_root_id = $journey_root instanceof \WP_Term ? (int) $journey_root->term_id : 0;
            foreach ($terms as $t) {
                if (
                    $t instanceof \WP_Term
                    && (int) $t->term_id !== $journey_root_id
                    && function_exists('laca_ed_term_in_notebook')
                    && laca_ed_term_in_notebook($t, 'journey')
                ) {
                    $primary_label = $t->name;
                    break;
                }
            }
        }
    }
} elseif ($post_type === 'service') {
    $primary_label = __('Dịch vụ chuyên nghiệp', 'laca');
} elseif ($post_type === 'template') {
    $tpl_terms = taxonomy_exists('template_cat') ? get_the_terms($post_id, 'template_cat') : false;
    if (is_array($tpl_terms) && !empty($tpl_terms)) {
        $first_tpl = reset($tpl_terms);
        $primary_label = $first_tpl instanceof \WP_Term ? $first_tpl->name : __('Giao diện mẫu', 'laca');
    } else {
        $primary_label = __('Giao diện mẫu', 'laca');
    }
} else {
    $terms = get_the_terms($post_id, $taxonomy);
    if (is_array($terms) && !empty($terms)) {
        $first = reset($terms);
        if ($first instanceof \WP_Term) {
            $primary_label = $first->name;
        }
    }
}

$bc_html = function_exists('laca_seo_get_breadcrumbs')
    ? trim((string) laca_seo_get_breadcrumbs(['separator' => '/']))
    : '';

$has_thumb = has_post_thumbnail($post_id);

$comment_count      = (int) get_comments_number($post_id);
$show_comments_meta = ($comment_count > 0 || comments_open($post_id));
$comments_label     = '';
if ($show_comments_meta) {
    if ($comment_count > 0) {
        /* translators: %s: comment count */
        $comments_label = sprintf(_n('%s bình luận', '%s bình luận', $comment_count, 'laca'), number_format_i18n($comment_count));
    } else {
        $comments_label = __('Bình luận', 'laca');
    }
}
?>
<header class="post-hero ed-post-hero">
    <div class="ed-wrap">
        <div class="ed-reading-col">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-post-hero__bc ed-meta">
                    <?php echo wp_kses_post($bc_html); ?>
                </div>
            <?php endif; ?>

            <h1 class="post-title ed-post-hero__title"><?php the_title(); ?></h1>

            <div class="post-meta ed-post-hero__meta ed-meta">
                <?php if ($primary_label !== '') : ?>
                    <span class="meta-item"><?php echo esc_html($primary_label); ?></span>
                    <span class="meta-separator" aria-hidden="true">|</span>
                <?php endif; ?>
                <time class="meta-item" datetime="<?php echo esc_attr($date_iso); ?>">
                    <?php echo esc_html($date_display); ?>
                </time>
                <span class="meta-separator" aria-hidden="true">|</span>
                <span class="meta-item meta-item--readtime"><?php echo esc_html($reading_label); ?></span>
                <?php if ($show_comments_meta && $comments_label !== '') : ?>
                    <span class="meta-separator" aria-hidden="true">|</span>
                    <a class="meta-item meta-item--comments" href="#comments"><?php echo esc_html($comments_label); ?></a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($has_thumb && function_exists('getResponsivePostThumbnail')) : ?>
            <div class="ed-post-hero__media<?php echo $is_journey ? ' ed-post-hero__media--wide' : ' ed-reading-col'; ?>">
                <div class="ed-media <?php echo $is_journey ? 'ed-media--16x9' : 'ed-media--3x2'; ?>">
                    <?php
                    echo getResponsivePostThumbnail($post_id, 'full', [
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                    ]);
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
