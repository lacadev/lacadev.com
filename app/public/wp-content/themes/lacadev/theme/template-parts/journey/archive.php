<?php
/**
 * Journey Archive Router (`hanh-trinh` branch).
 *
 * Prepares shared archive data once (layout, stats, nav terms, featured + feed posts,
 * primed meta/term/thumbnail caches), renders the compact 1-line breadcrumb + 2-tab bar
 * inside `[data-ed-swap="archive"]`, and dispatches to the resolved layout partial.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$current_term = get_queried_object();
if (!$current_term instanceof \WP_Term) {
    return;
}

$taxonomy  = $current_term->taxonomy;
$post_type = ($taxonomy === 'blog_cat' && post_type_exists('blog')) ? 'blog' : 'post';

$craft_term   = get_term_by('slug', 'ghi-chep-nghe', $taxonomy);
$journey_term = get_term_by('slug', 'hanh-trinh', $taxonomy);
$is_root      = ($current_term->slug === 'hanh-trinh');

$tabs = [];
if ($craft_term instanceof \WP_Term) {
    $craft_link = get_term_link($craft_term);
    if (!is_wp_error($craft_link)) {
        $tabs[] = [
            'label'  => (string) $craft_term->name,
            'href'   => (string) $craft_link,
            'active' => false,
        ];
    }
}
if ($journey_term instanceof \WP_Term) {
    $journey_link = get_term_link($journey_term);
    if (!is_wp_error($journey_link)) {
        $tabs[] = [
            'label'  => (string) $journey_term->name,
            'href'   => (string) $journey_link,
            'active' => true,
        ];
    }
}

$layout = function_exists('laca_journey_layout')
    ? laca_journey_layout($current_term)
    : 'regions';

// Resolve layout partial (in Đợt 1, notebook/poster fall back cleanly to regions until Đợt 2 adds them).
$render_layout = $layout;
if (locate_template('template-parts/journey/layout-' . $render_layout . '.php') === '') {
    $render_layout = 'regions';
}

$stats = function_exists('laca_journey_term_stats')
    ? laca_journey_term_stats($current_term)
    : ['trips' => 0, 'km' => 0, 'days' => 0];

$nav_terms = function_exists('laca_journey_nav_terms')
    ? laca_journey_nav_terms($current_term)
    : [];

// Resolve the "Tất cả" chip target: current term when it has children, else parent term.
$has_active_nav = false;
foreach ($nav_terms as $nav_item) {
    if (!empty($nav_item['active'])) {
        $has_active_nav = true;
        break;
    }
}

$all_term   = $current_term;
$all_active = true;
$all_count  = (int) $stats['trips'];
if ($has_active_nav && (int) $current_term->parent > 0) {
    $parent_term = get_term((int) $current_term->parent, $taxonomy);
    if ($parent_term instanceof \WP_Term) {
        $all_term   = $parent_term;
        $all_active = false;
        $parent_st  = function_exists('laca_journey_term_stats') ? laca_journey_term_stats($parent_term) : null;
        $all_count  = is_array($parent_st) ? (int) $parent_st['trips'] : (int) $parent_term->count;
    }
}

$paged = max(1, (int) get_query_var('paged'));

// Preload post, meta, term, and thumbnail attachment caches for main query (zero N+1 queries).
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];
if (!empty($main_posts)) {
    update_post_caches($main_posts, $post_type, true, true);
    $post_ids = wp_list_pluck($main_posts, 'ID');
    update_object_term_cache($post_ids, $post_type);

    $thumb_ids = [];
    foreach ($post_ids as $pid) {
        $tid = (int) get_post_thumbnail_id((int) $pid);
        if ($tid > 0) {
            $thumb_ids[] = $tid;
        }
    }
    if (!empty($thumb_ids)) {
        _prime_post_caches(array_values(array_unique($thumb_ids)), false, true);
    }
}

$featured_post = ($paged === 1 && !empty($main_posts) && $main_posts[0] instanceof \WP_Post)
    ? $main_posts[0]
    : null;
$feed_posts = $featured_post instanceof \WP_Post ? array_slice($main_posts, 1) : $main_posts;

$bc_html      = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$journey_url  = ($journey_term instanceof \WP_Term && !is_wp_error(get_term_link($journey_term)))
    ? (string) get_term_link($journey_term)
    : home_url('/');

$context = [
    'current_term'  => $current_term,
    'journey_term'  => $journey_term,
    'journey_url'   => $journey_url,
    'is_root'       => $is_root,
    'taxonomy'      => $taxonomy,
    'post_type'     => $post_type,
    'layout'        => $layout,
    'render_layout' => $render_layout,
    'stats'         => $stats,
    'nav_terms'     => $nav_terms,
    'all_term'      => $all_term,
    'all_active'    => $all_active,
    'all_count'     => $all_count,
    'paged'         => $paged,
    'main_posts'    => $main_posts,
    'featured_post' => $featured_post,
    'feed_posts'    => $feed_posts,
    'wp_query'      => $wp_query,
];
?>

<div
    class="ed-journey ed-journey--<?php echo esc_attr($render_layout); ?>"
    data-ed-swap="archive"
    data-journey-layout="<?php echo esc_attr($layout); ?>"
>
    <div class="ed-journey-topbar">
        <div class="ed-wrap">
            <div class="ed-journey-topbar__inner">
                <?php if ($bc_html !== '') : ?>
                    <div class="ed-journey-topbar__breadcrumb ed-meta">
                        <?php echo wp_kses_post($bc_html); ?>
                    </div>
                <?php else : ?>
                    <nav class="ed-journey-topbar__breadcrumb ed-meta" aria-label="<?php esc_attr_e('Đường dẫn trang', 'laca'); ?>">
                        <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Trang chủ', 'laca'); ?></a>
                        <span class="ed-journey-topbar__bc-sep" aria-hidden="true">/</span>
                        <span aria-current="page"><?php echo esc_html($current_term->name); ?></span>
                    </nav>
                <?php endif; ?>

                <?php if (!empty($tabs)) : ?>
                    <nav class="ed-journey-topbar__tabs" aria-label="<?php esc_attr_e('Chuyển cuốn sổ ghi chép', 'laca'); ?>">
                        <?php foreach ($tabs as $tab) : ?>
                            <?php if ($tab['active'] && $is_root) : ?>
                                <span class="ed-journey-topbar__tab is-active" aria-current="page">
                                    <?php echo esc_html($tab['label']); ?>
                                </span>
                            <?php elseif ($tab['active']) : ?>
                                <a
                                    class="ed-journey-topbar__tab is-active"
                                    href="<?php echo esc_url($tab['href']); ?>"
                                    aria-current="true"
                                    data-ed-nav="tab"
                                >
                                    <?php echo esc_html($tab['label']); ?>
                                </a>
                            <?php else : ?>
                                <a
                                    class="ed-journey-topbar__tab"
                                    href="<?php echo esc_url($tab['href']); ?>"
                                    data-ed-nav="tab"
                                >
                                    <?php echo esc_html($tab['label']); ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php get_template_part('template-parts/journey/layout-' . $render_layout, null, $context); ?>
</div>

<?php get_template_part('template-parts/journey/parts/newsletter', null, $context); ?>
