<?php
/**
 * Editorial Journal Split Block ("Hai cuốn sổ") Render Template.
 *
 * Uses `.ed-section-head` and `laca_ed_post_card()`:
 * - Left ("Ghi chép nghề"): text-only Lix-style list (`compact` variant: META | TITLE | READING TIME).
 * - Right ("Hành trình"): 2–3 square-corner 3:2 photos + meta + title below.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Ghi chép', 'laca');

$lead = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$left_title = !empty($attributes['leftTitle'])
    ? (string) $attributes['leftTitle']
    : __('Ghi chép nghề', 'laca');

$left_slug  = !empty($attributes['leftTermSlug']) ? sanitize_title((string) $attributes['leftTermSlug']) : 'ghi-chep-nghe';
$left_count = isset($attributes['leftCount']) ? max(1, min(10, absint($attributes['leftCount']))) : 4;

$right_title = !empty($attributes['rightTitle'])
    ? (string) $attributes['rightTitle']
    : __('Hành trình', 'laca');

$right_slug = !empty($attributes['rightTermSlug']) ? sanitize_title((string) $attributes['rightTermSlug']) : 'hanh-trinh';

$allowed_right_layouts = ['default', 'notebook', 'regions', 'poster'];
$right_layout          = isset($attributes['rightLayout']) && in_array((string) $attributes['rightLayout'], $allowed_right_layouts, true)
    ? (string) $attributes['rightLayout']
    : 'default';

$right_count = $right_layout === 'default'
    ? 3
    : (isset($attributes['rightCount']) ? max(1, min(6, absint($attributes['rightCount']))) : 3);

$more_text = !empty($attributes['moreText'])
    ? (string) $attributes['moreText']
    : __('Xem tất cả', 'laca');

$post_type        = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';
$taxonomy         = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';
$exclude_featured = !empty($GLOBALS['laca_home_featured_id']) ? absint($GLOBALS['laca_home_featured_id']) : 0;

$left_posts = [];
$left_url   = '';
if ($left_slug !== '') {
    $left_term = get_term_by('slug', $left_slug, $taxonomy);
    if ($left_term instanceof \WP_Term) {
        $t_link   = get_term_link($left_term);
        $left_url = is_wp_error($t_link) ? '' : (string) $t_link;

        $left_args = [
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => $left_count,
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
            'tax_query'              => [
                [
                    'taxonomy'         => $taxonomy,
                    'field'            => 'slug',
                    'terms'            => [$left_slug],
                    'include_children' => true,
                ],
            ],
        ];
        if ($exclude_featured > 0) {
            $left_args['post__not_in'] = [$exclude_featured];
        }
        $left_q     = new \WP_Query($left_args);
        $left_posts = $left_q->posts;
    }
}

$right_posts = [];
$right_url   = '';
$right_term  = null;
if ($right_slug !== '') {
    $found_right = get_term_by('slug', $right_slug, $taxonomy);
    if ($found_right instanceof \WP_Term) {
        $right_term = $found_right;
        $t_link     = get_term_link($right_term);
        $right_url  = is_wp_error($t_link) ? '' : (string) $t_link;

        $right_args = [
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => $right_count,
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
            'tax_query'              => [
                [
                    'taxonomy'         => $taxonomy,
                    'field'            => 'slug',
                    'terms'            => [$right_slug],
                    'include_children' => true,
                ],
            ],
        ];
        if ($exclude_featured > 0) {
            $right_args['post__not_in'] = [$exclude_featured];
        }
        $right_q     = new \WP_Query($right_args);
        $right_posts = $right_q->posts;
    }
}

$has_left  = !empty($left_posts);
$has_right = !empty($right_posts);

if (!$has_left && !$has_right) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có bài viết trong các chuyên mục đã chọn. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-journal-split'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';

$head_all_url  = $left_url !== '' ? $left_url : $right_url;
$grid_modifier = ($has_left && $has_right) ? '' : ' journal-split__grid--single';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="ed-section-head">
            <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            <?php if ($head_all_url !== '' && $more_text !== '') : ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($head_all_url); ?>">
                    <?php echo esc_html($more_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($lead !== '') : ?>
            <p class="journal-split__lead"><?php echo esc_html($lead); ?></p>
        <?php endif; ?>

        <div class="journal-split__grid<?php echo esc_attr($grid_modifier); ?>">
            <?php if ($has_left) : ?>
                <div class="journal-split__col">
                    <div class="journal-split__col-head">
                        <h3 class="journal-split__col-title"><?php echo esc_html($left_title); ?></h3>
                        <?php if ($left_url !== '' && $more_text !== '') : ?>
                            <a class="ed-link" href="<?php echo esc_url($left_url); ?>">
                                <?php echo esc_html($more_text); ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="journal-split__compact-list">
                        <?php foreach ($left_posts as $post_obj) :
                            echo laca_ed_post_card((int) $post_obj->ID, 'compact', [
                                'heading_tag' => 'h4',
                                'taxonomy'    => $taxonomy,
                            ]);
                        endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($has_right) : ?>
                <div class="journal-split__col">
                    <div class="journal-split__col-head">
                        <h3 class="journal-split__col-title"><?php echo esc_html($right_title); ?></h3>
                        <?php if ($right_url !== '' && $more_text !== '') : ?>
                            <a class="ed-link" href="<?php echo esc_url($right_url); ?>">
                                <?php echo esc_html($more_text); ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="journal-split__journey journal-split__journey--<?php echo esc_attr($right_layout); ?>">
                        <?php if ($right_layout !== 'default' && $right_term instanceof \WP_Term) :
                            get_template_part('template-parts/journey/mini/' . $right_layout, null, [
                                'term'     => $right_term,
                                'posts'    => $right_posts,
                                'taxonomy' => $taxonomy,
                                'more_url' => $right_url,
                            ]);
                        else : ?>
                            <div class="journal-split__photos">
                                <?php
                                $lead_trip = $right_posts[0];
                                echo laca_ed_post_card((int) $lead_trip->ID, 'photo', [
                                    'ratio'       => '3x2',
                                    'heading_tag' => 'h4',
                                    'image_size'  => 'desktop',
                                    'taxonomy'    => $taxonomy,
                                ]);

                                $sub_trips = array_slice($right_posts, 1, 2);
                                if (!empty($sub_trips)) :
                                ?>
                                    <div class="journal-split__subgrid">
                                        <?php foreach ($sub_trips as $sub_post) :
                                            echo laca_ed_post_card((int) $sub_post->ID, 'photo', [
                                                'ratio'       => '3x2',
                                                'heading_tag' => 'h4',
                                                'image_size'  => 'mobile',
                                                'taxonomy'    => $taxonomy,
                                            ]);
                                        endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
