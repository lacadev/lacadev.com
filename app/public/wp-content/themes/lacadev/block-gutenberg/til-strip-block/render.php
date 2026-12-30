<?php
/**
 * Editorial TIL Strip Block ("Mẹo nhanh") Render Template (HUB-HOME-58).
 *
 * Displays 3–8 latest posts from the TIL category as border-ruled text-only cards
 * (01..0N, 2-line clamped title, date + reading time). Desktop 3-col grid,
 * tablet 2-col, mobile horizontal scroll-snap rail.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow   = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title     = isset($attributes['title']) && trim((string) $attributes['title']) !== ''
    ? trim((string) $attributes['title'])
    : __('Mẹo nhanh', 'laca');
$term_slug = isset($attributes['termSlug']) && trim((string) $attributes['termSlug']) !== ''
    ? sanitize_title((string) $attributes['termSlug'])
    : 'til';
$count     = isset($attributes['count']) ? max(3, min(8, absint($attributes['count']))) : 6;
$more_text = isset($attributes['moreText']) && trim((string) $attributes['moreText']) !== ''
    ? trim((string) $attributes['moreText'])
    : __('Xem tất cả mẹo →', 'laca');

$post_type = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';
$taxonomy  = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';

$target_term = null;
$raw_term    = get_term_by('slug', $term_slug, $taxonomy);
if ($raw_term instanceof \WP_Term) {
    if (function_exists('pll_current_language') && function_exists('pll_get_term')) {
        $curr_lang = (string) pll_current_language();
        if ($curr_lang !== '') {
            $tr_id = (int) pll_get_term((int) $raw_term->term_id, $curr_lang);
            if ($tr_id > 0) {
                $tr_term = get_term($tr_id, $taxonomy);
                if ($tr_term instanceof \WP_Term) {
                    $target_term = $tr_term;
                }
            } else {
                $term_lang = function_exists('pll_get_term_language') ? (string) pll_get_term_language((int) $raw_term->term_id) : '';
                if ($term_lang === '' || $term_lang === $curr_lang) {
                    $target_term = $raw_term;
                }
            }
        } else {
            $target_term = $raw_term;
        }
    } else {
        $target_term = $raw_term;
    }
}

$posts    = [];
$more_url = '';
if ($target_term instanceof \WP_Term) {
    $link = get_term_link($target_term);
    if (!is_wp_error($link) && is_string($link)) {
        $more_url = $link;
    }

    $til_args = [
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => $count,
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'tax_query'              => [
            [
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => [(int) $target_term->term_id],
                'include_children' => true,
            ],
        ],
    ];
    $exclude_featured = !empty($GLOBALS['laca_home_featured_id']) ? absint($GLOBALS['laca_home_featured_id']) : 0;
    if ($exclude_featured > 0) {
        $til_args['post__not_in'] = [$exclude_featured];
    }
    $q     = new \WP_Query($til_args);
    $posts = $q->posts;
}

if (empty($posts)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có bài viết trong chuyên mục TIL đã chọn cho ngôn ngữ này. Khối sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$date_format = function_exists('laca_ed_date_format') ? laca_ed_date_format() : (string) get_option('date_format');

$classes = ['ed-section', 'block-til-strip'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="ed-section-head">
            <div class="til-strip__head-copy">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow til-strip__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>

            <?php if ($more_url !== '' && $more_text !== '') : ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($more_url); ?>">
                    <?php echo esc_html($more_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <div
            class="til-strip__scroller"
            tabindex="0"
            role="region"
            aria-label="<?php echo esc_attr($title); ?>"
        >
            <ol class="til-strip__grid">
                <?php
                $index = 0;
                foreach ($posts as $post_obj) :
                    if (!$post_obj instanceof \WP_Post) {
                        continue;
                    }
                    $index++;
                    $pid           = (int) $post_obj->ID;
                    $permalink     = (string) get_permalink($pid);
                    $post_title    = (string) get_the_title($pid);
                    $date_display  = (string) get_the_date($date_format, $pid);
                    $date_iso      = (string) get_the_date('c', $pid);
                    $reading_min   = function_exists('laca_ed_reading_time') ? laca_ed_reading_time($pid) : 1;
                    /* translators: %d: estimated reading time in minutes */
                    $reading_label = sprintf(_n('%d phút đọc', '%d phút đọc', $reading_min, 'laca'), $reading_min);
                    $num_str       = sprintf('%02d', $index);
                    ?>
                    <li class="til-strip__item">
                        <a class="til-strip__link" href="<?php echo esc_url($permalink); ?>">
                            <span class="til-strip__num ed-eyebrow" aria-hidden="true"><?php echo esc_html($num_str); ?></span>
                            <h3 class="til-strip__title"><?php echo esc_html($post_title); ?></h3>
                            <p class="til-strip__meta ed-meta">
                                <time datetime="<?php echo esc_attr($date_iso); ?>"><?php echo esc_html($date_display); ?></time>
                                <span aria-hidden="true"> · </span>
                                <span><?php echo esc_html($reading_label); ?></span>
                            </p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>
