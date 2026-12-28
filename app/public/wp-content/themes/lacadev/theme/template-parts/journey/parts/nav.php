<?php
/**
 * Journey Archive Part — Filter Chip Bar + Shared Notebook Search.
 *
 * Preserves `data-ed-nav="chip"` instant swap and shares `.ed-archive-toolbar__inner`
 * layout uniformly across all Journey archive categories.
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

if (empty($nav_terms) && !$journey_term instanceof \WP_Term) {
    return;
}

$all_link = ($all_term instanceof \WP_Term && !is_wp_error(get_term_link($all_term)))
    ? (string) get_term_link($all_term)
    : '';
?>

<section class="ed-archive-toolbar ed-journey-nav">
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

                    <?php
                    $laca_map_lang = function_exists('pll_current_language') ? (string) pll_current_language() : 'vi';
                    $laca_map_page = get_page_by_path($laca_map_lang === 'en' ? 'travel-map' : 'ban-do-hanh-trinh');
                    if (!$laca_map_page instanceof \WP_Post) {
                        $laca_map_page = get_page_by_path('ban-do-hanh-trinh');
                    }
                    $laca_map_url = $laca_map_page instanceof \WP_Post
                        ? (string) get_permalink((int) $laca_map_page->ID)
                        : home_url($laca_map_lang === 'en' ? '/en/travel-map/' : '/ban-do-hanh-trinh/');
                    ?>
                    <a class="ed-chip ed-journey-nav__chip ed-journey-nav__chip--map" href="<?php echo esc_url($laca_map_url); ?>">
                        <?php esc_html_e('Xem bản đồ', 'laca'); ?>
                    </a>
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
