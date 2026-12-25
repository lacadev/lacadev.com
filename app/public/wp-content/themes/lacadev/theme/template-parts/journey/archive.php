<?php
/**
 * Journey Archive Unified Frame (`hanh-trinh` branch).
 *
 * Renders the single unified archive structure for root and all child regions:
 * 1. `archive/notebook-topbar` — breadcrumb + notebook tabs
 * 2. `archive/notebook-hero` — eyebrow + H1 (`tabindex="-1"`) + lead (no stats)
 * 3. `journey/parts/nav` — filter chips + AJAX search
 * 4. `journey/parts/featured-{notebook|regions|poster}` — page 1 featured block only
 * 5. `journey/parts/feed` — unified responsive card grid + empty state + pagination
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

$journey_term = function_exists('laca_ed_notebook_root') ? laca_ed_notebook_root('journey', $taxonomy) : get_term_by('slug', 'hanh-trinh', $taxonomy);
$is_root      = ($journey_term instanceof \WP_Term && (int) $current_term->term_id === (int) $journey_term->term_id);

$tabs = function_exists('laca_ed_notebook_tabs')
    ? laca_ed_notebook_tabs('journey', $taxonomy)
    : [];

$layout = function_exists('laca_journey_layout')
    ? laca_journey_layout($current_term)
    : 'regions';

$render_layout = in_array($layout, ['notebook', 'regions', 'poster'], true)
    ? $layout
    : 'regions';
if (locate_template('template-parts/journey/parts/featured-' . $render_layout . '.php') === '') {
    $render_layout = 'regions';
}

// Kept for the "Tất cả" chip count (`all_count`), not rendered as a stats bar.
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

$journey_url = ($journey_term instanceof \WP_Term && !is_wp_error(get_term_link($journey_term)))
    ? (string) get_term_link($journey_term)
    : home_url('/');

$lead_text    = trim(wp_strip_all_tags((string) $current_term->description));
$eyebrow_text = __('Nhật ký hành trình', 'laca');
if (!$is_root && (int) $current_term->parent > 0) {
    $parent_obj = get_term((int) $current_term->parent, $taxonomy);
    if ($parent_obj instanceof \WP_Term) {
        $eyebrow_text = (string) $parent_obj->name;
    }
}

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
    <?php
    get_template_part('template-parts/archive/notebook-topbar', null, [
        'current_term' => $current_term,
        'tabs'         => $tabs,
        'is_root'      => $is_root,
    ]);

    get_template_part('template-parts/archive/notebook-hero', null, [
        'eyebrow'  => $eyebrow_text,
        'title'    => (string) $current_term->name,
        'lead'     => $lead_text,
        'stats'    => false,
        'modifier' => 'journey',
    ]);

    get_template_part('template-parts/journey/parts/nav', null, $context);

    if ($featured_post instanceof \WP_Post) {
        get_template_part('template-parts/journey/parts/featured-' . $render_layout, null, $context);
    }

    get_template_part('template-parts/journey/parts/feed', null, $context);
    ?>
</div>

<?php get_template_part('template-parts/journey/parts/newsletter', null, $context); ?>
