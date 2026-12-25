<?php
/**
 * Shared Notebook Archive Hero (aligned with Journey `ed-jr-hero__intro`).
 *
 * Desktop: single 8/12 column with eyebrow, H1 (`tabindex="-1"`), optional lead,
 * and optional 3-metric stats bar. Works with either explicit `eyebrow/title/lead/stats`
 * (Blog hub, tag/author/date archives) or `current_term` + counts (Craft notebook).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_term = isset($args['current_term']) && $args['current_term'] instanceof \WP_Term ? $args['current_term'] : null;
$root_term    = isset($args['root_term']) && $args['root_term'] instanceof \WP_Term ? $args['root_term'] : null;
$taxonomy     = !empty($args['taxonomy']) ? (string) $args['taxonomy'] : 'category';
$is_root      = !empty($args['is_root']);
$modifier     = !empty($args['modifier']) ? (string) $args['modifier'] : 'craft';

$title = isset($args['title']) ? trim((string) $args['title']) : ($current_term instanceof \WP_Term ? (string) $current_term->name : '');
if ($title === '') {
    return;
}

if (array_key_exists('eyebrow', $args)) {
    $eyebrow_text = trim((string) $args['eyebrow']);
} else {
    $eyebrow_text = __('Sổ tay nghề', 'laca');
    if (!$is_root && $current_term instanceof \WP_Term && (int) $current_term->parent > 0) {
        $parent_obj = get_term((int) $current_term->parent, $taxonomy);
        if ($parent_obj instanceof \WP_Term) {
            $eyebrow_text = (string) $parent_obj->name;
        }
    } elseif (!$is_root && $root_term instanceof \WP_Term) {
        $eyebrow_text = (string) $root_term->name;
    }
}

if (array_key_exists('lead', $args)) {
    $lead_text = trim((string) $args['lead']);
} else {
    $lead_text = $current_term instanceof \WP_Term ? trim(wp_strip_all_tags((string) $current_term->description)) : '';
}

$stat_items = [];
if (array_key_exists('stats', $args)) {
    if (is_array($args['stats'])) {
        $stat_items = $args['stats'];
    }
} else {
    $post_count  = isset($args['post_count']) ? max(0, (int) $args['post_count']) : 0;
    $topic_count = isset($args['topic_count']) ? max(0, (int) $args['topic_count']) : 0;
    $latest_date = isset($args['latest_date']) ? trim((string) $args['latest_date']) : '';

    if ($post_count > 0) {
        $stat_items[] = [
            'value' => number_format_i18n($post_count),
            'label' => __('Bài viết', 'laca'),
        ];
    }
    if ($topic_count > 0) {
        $stat_items[] = [
            'value' => number_format_i18n($topic_count),
            'label' => __('Chủ đề', 'laca'),
        ];
    }
    if ($latest_date !== '') {
        $stat_items[] = [
            'value' => $latest_date,
            'label' => __('Cập nhật', 'laca'),
        ];
    }
}
?>

<header class="ed-notebook-hero ed-jr-hero">
    <div class="ed-wrap">
        <div class="ed-notebook-hero__grid">
            <div class="ed-notebook-hero__intro ed-jr-hero__intro">
                <?php if ($eyebrow_text !== '') : ?>
                    <p class="ed-jr-hero__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow_text); ?></p>
                <?php endif; ?>

                <h1 class="ed-jr-hero__title" tabindex="-1"><?php echo esc_html($title); ?></h1>

                <?php if ($lead_text !== '') : ?>
                    <p class="ed-jr-hero__lead"><?php echo esc_html($lead_text); ?></p>
                <?php endif; ?>

                <?php
                if (!empty($stat_items)) {
                    get_template_part('template-parts/archive/notebook-stats', null, [
                        'items'    => $stat_items,
                        'modifier' => $modifier,
                    ]);
                }
                ?>
            </div>
        </div>
    </div>
</header>
