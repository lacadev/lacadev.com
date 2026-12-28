<?php
/**
 * Editorial Testimonial Block Render Template (HUB-29).
 *
 * Modes:
 * - 'auto'      : fetches up to N published `case_study` posts that have a non-empty `_cs_quote`
 * - 'manual_cs' : fetches selected `case_study` IDs (filtering those with non-empty `_cs_quote`)
 * - 'custom'    : renders manual repeater items (`manualItems`)
 *
 * Never fabricates testimonials: renders nothing on frontend when empty, and prints an
 * `.ed-editor-notice` inside Gutenberg editor (`REST_REQUEST && current_user_can('edit_posts')`).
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

$mode = isset($attributes['mode']) && in_array((string) $attributes['mode'], ['auto', 'manual_cs', 'custom'], true)
    ? (string) $attributes['mode']
    : 'auto';

$layout = isset($attributes['layout']) && in_array((string) $attributes['layout'], ['featured', 'grid'], true)
    ? (string) $attributes['layout']
    : 'grid';

$count = isset($attributes['count']) ? max(1, min(6, absint($attributes['count']))) : 3;

$eyebrow    = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title      = isset($attributes['title']) && trim((string) $attributes['title']) !== ''
    ? trim((string) $attributes['title'])
    : __('Khách hàng nói gì', 'laca');
$quote_font = isset($attributes['quoteFont']) ? sanitize_key((string) $attributes['quoteFont']) : '';
$q_stack    = ($quote_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($quote_font) : '';
$q_weight   = ($q_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($quote_font) : 0;
$q_thin     = ($q_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($quote_font) : false;
$q_fallback = ($q_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$quote_font])
    : '';
$q_classes  = ['testimonial-card__quote'];
$q_style    = '';
if ($q_stack !== '') {
    $q_classes[] = 'has-laca-font';
    if ($q_thin) {
        $q_classes[] = 'has-laca-font--thin';
    }
    $q_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($q_stack), $q_weight);
}

$items = [];

if ($mode === 'custom') {
    $raw_manual = !empty($attributes['manualItems']) && is_array($attributes['manualItems']) ? $attributes['manualItems'] : [];
    foreach ($raw_manual as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $quote = isset($entry['quote']) ? trim((string) $entry['quote']) : '';
        if ($quote === '') {
            continue;
        }
        $items[] = [
            'quote'         => $quote,
            'name'          => isset($entry['name']) ? trim((string) $entry['name']) : '',
            'role'          => isset($entry['role']) ? trim((string) $entry['role']) : '',
            'avatar_id'     => 0,
            'project_label' => isset($entry['projectLabel']) ? trim((string) $entry['projectLabel']) : '',
            'project_url'   => isset($entry['projectUrl']) ? esc_url_raw(trim((string) $entry['projectUrl'])) : '',
        ];
    }
} elseif (post_type_exists('case_study')) {
    $post_ids = !empty($attributes['postIds']) && is_array($attributes['postIds'])
        ? array_slice(array_values(array_filter(array_map('absint', $attributes['postIds']))), 0, 6)
        : [];

    $cache_ver = function_exists('laca_cs_cache_version') ? laca_cs_cache_version() : 1;
    $cache_key = 'cs_testimonials_v' . $cache_ver . '_' . md5(wp_json_encode([
        'mode'    => $mode,
        'postIds' => $post_ids,
        'count'   => $count,
    ]));

    $cached_ids = wp_cache_get($cache_key, 'laca_cs');
    if (false === $cached_ids || !is_array($cached_ids)) {
        $query_args = [
            'post_type'              => 'case_study',
            'post_status'            => 'publish',
            'has_password'           => false,
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'fields'                 => 'ids',
            'lang'                   => '',
            'meta_query'             => [
                [
                    'key'     => '_cs_quote',
                    'value'   => '',
                    'compare' => '!=',
                ],
            ],
        ];

        if ($mode === 'manual_cs' && !empty($post_ids)) {
            $query_args['post__in']       = $post_ids;
            $query_args['posts_per_page'] = count($post_ids);
            $query_args['orderby']        = 'post__in';
        } else {
            $query_args['posts_per_page'] = $count;
            $query_args['orderby']        = 'date';
            $query_args['order']          = 'DESC';
        }

        $q          = new \WP_Query($query_args);
        $cached_ids = array_values(array_map('intval', $q->posts));
        wp_cache_set($cache_key, $cached_ids, 'laca_cs', 30 * MINUTE_IN_SECONDS);
    }

    if (!empty($cached_ids)) {
        $posts_q = new \WP_Query([
            'post_type'              => 'case_study',
            'post_status'            => 'publish',
            'has_password'           => false,
            'post__in'               => $cached_ids,
            'posts_per_page'         => count($cached_ids),
            'orderby'                => 'post__in',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        $avatar_ids = [];
        foreach ($posts_q->posts as $cs_post) {
            if (!$cs_post instanceof \WP_Post) {
                continue;
            }
            $cid  = (int) $cs_post->ID;
            $meta = function_exists('laca_cs_meta') ? laca_cs_meta($cid) : [];
            $raw_quote = isset($meta['quote']) ? trim((string) $meta['quote']) : '';
            if ($raw_quote === '') {
                continue;
            }
            $scrub = static function (string $val) use ($meta): string {
                return function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client($val, $meta) : $val;
            };
            $avatar_id = !empty($meta['anonymous']) ? 0 : absint($meta['quote_avatar'] ?? 0);
            if ($avatar_id > 0) {
                $avatar_ids[] = $avatar_id;
            }
            $items[] = [
                'quote'         => $scrub($raw_quote),
                'name'          => $scrub((string) ($meta['quote_name'] ?? '')),
                'role'          => $scrub((string) ($meta['quote_role'] ?? '')),
                'avatar_id'     => $avatar_id,
                'project_label' => $scrub(get_the_title($cid)),
                'project_url'   => (string) get_permalink($cid),
            ];
        }

        if (!empty($avatar_ids)) {
            _prime_post_caches(array_values(array_unique($avatar_ids)), false, true);
        }
    }
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Thêm nhận xét ở Dự án tiêu biểu (hoặc chuyển sang chế độ nhập tay) — khối này tự ẩn ngoài trang khi chưa có nhận xét.', 'laca') . '</div>';
    }
    return;
}

if ($layout === 'featured') {
    $items = [reset($items)];
}

$item_count = count($items);
$cols_class = $layout === 'featured'
    ? 'testimonial-list--featured'
    : 'testimonial-list--grid testimonial-list--cols-' . ($item_count === 1 ? '1' : ($item_count === 2 ? '2' : '3'));

$classes = ['ed-section', 'block-testimonial'];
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

<?php echo $q_fallback; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="ed-section-head">
            <div class="testimonial-head__copy">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow testimonial-head__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>
        </div>

        <div class="testimonial-list <?php echo esc_attr($cols_class); ?>">
            <?php foreach ($items as $entry) : ?>
                <figure class="testimonial-card">
                    <blockquote class="<?php echo esc_attr(implode(' ', $q_classes)); ?>"<?php echo $q_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                        <span class="testimonial-card__mark" aria-hidden="true">“</span>
                        <p><?php echo esc_html($entry['quote']); ?></p>
                    </blockquote>

                    <figcaption class="testimonial-card__footer">
                        <?php if (!empty($entry['avatar_id'])) : ?>
                            <span class="testimonial-card__avatar" aria-hidden="true">
                                <?php
                                echo wp_get_attachment_image((int) $entry['avatar_id'], 'thumbnail', false, [
                                    'loading'  => 'lazy',
                                    'decoding' => 'async',
                                    'alt'      => '',
                                ]);
                                ?>
                            </span>
                        <?php endif; ?>

                        <div class="testimonial-card__meta">
                            <?php if ($entry['name'] !== '') : ?>
                                <span class="testimonial-card__name"><?php echo esc_html($entry['name']); ?></span>
                            <?php endif; ?>

                            <?php if ($entry['role'] !== '') : ?>
                                <span class="testimonial-card__role"><?php echo esc_html($entry['role']); ?></span>
                            <?php endif; ?>

                            <?php if ($entry['project_label'] !== '') : ?>
                                <?php if ($entry['project_url'] !== '') : ?>
                                    <a class="testimonial-card__project" href="<?php echo esc_url($entry['project_url']); ?>">
                                        <?php echo esc_html($entry['project_label']); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="testimonial-card__project testimonial-card__project--static">
                                        <?php echo esc_html($entry['project_label']); ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
