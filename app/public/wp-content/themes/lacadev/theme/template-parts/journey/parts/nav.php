<?php
/**
 * Journey Archive Part — Filter Chip Bar + Shared Notebook Search.
 *
 * Preserves `data-ed-nav="chip"` instant swap and shares `.ed-archive-toolbar__inner`
 * layout with the Craft notebook toolbar across all 3 variants (`regions|notebook|poster`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$nav_terms    = isset($args['nav_terms']) && is_array($args['nav_terms']) ? $args['nav_terms'] : [];
$all_term     = isset($args['all_term']) && $args['all_term'] instanceof \WP_Term ? $args['all_term'] : null;
$journey_term = isset($args['journey_term']) && $args['journey_term'] instanceof \WP_Term ? $args['journey_term'] : null;
$post_type    = !empty($args['post_type']) ? (string) $args['post_type'] : 'post';
$all_active   = !empty($args['all_active']);
$all_count    = isset($args['all_count']) ? (int) $args['all_count'] : 0;
$variant      = !empty($args['variant']) ? sanitize_key((string) $args['variant']) : 'regions';

if (empty($nav_terms) && !$journey_term instanceof \WP_Term) {
    return;
}

$all_link = ($all_term instanceof \WP_Term && !is_wp_error(get_term_link($all_term)))
    ? (string) get_term_link($all_term)
    : '';
?>

<section class="ed-archive-toolbar ed-journey-nav ed-journey-nav--<?php echo esc_attr($variant); ?>">
    <div class="ed-wrap">
        <div class="ed-archive-toolbar__inner">
            <?php if (!empty($nav_terms)) : ?>
                <nav class="ed-archive-toolbar__chips ed-journey-nav__chips" aria-label="<?php esc_attr_e('Lọc hành trình theo vùng', 'laca'); ?>">
                    <?php if ($all_link !== '') : ?>
                        <a
                            class="ed-chip ed-journey-nav__chip<?php echo $all_active ? ' is-active' : ''; ?>"
                            href="<?php echo esc_url($all_link); ?>"
                            data-ed-nav="chip"
                            <?php echo $all_active ? 'aria-current="page"' : ''; ?>
                        >
                            <span><?php esc_html_e('Tất cả', 'laca'); ?></span>
                            <?php if ($all_count > 0) : ?>
                                <span class="ed-journey-nav__count">(<?php echo esc_html(number_format_i18n($all_count)); ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <?php foreach ($nav_terms as $item) :
                        $is_active = !empty($item['active']);
                        $count     = (int) ($item['count'] ?? 0);
                        ?>
                        <a
                            class="ed-chip ed-journey-nav__chip<?php echo $is_active ? ' is-active' : ''; ?>"
                            href="<?php echo esc_url((string) $item['url']); ?>"
                            data-ed-nav="chip"
                            <?php echo $is_active ? 'aria-current="page"' : ''; ?>
                        >
                            <span><?php echo esc_html((string) $item['name']); ?></span>
                            <?php if ($count > 0) : ?>
                                <span class="ed-journey-nav__count">(<?php echo esc_html(number_format_i18n($count)); ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php
            if ($journey_term instanceof \WP_Term) {
                get_template_part('template-parts/archive/notebook-search', null, [
                    'root_term' => $journey_term,
                    'post_type' => $post_type,
                ]);
            }
            ?>
        </div>
    </div>
</section>
