<?php
/**
 * App Layout: layouts/app.php
 *
 * Editorial Blog Hub (`page_for_posts`: `/blog/` VI, `/en/blog/` EN).
 * Shares identical topbar, hero rhythm, stats bar, toolbar + AJAX search, and feed
 * with the two editorial notebooks (`Ghi chép nghề` / `Hành trình`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$taxonomy  = 'category';
$post_type = 'post';

$blog_page_id = function_exists('laca_ed_blog_page_id') ? laca_ed_blog_page_id() : (int) get_option('page_for_posts');
$blog_page    = $blog_page_id > 0 ? get_post($blog_page_id) : null;

$blog_title = ($blog_page instanceof \WP_Post && trim((string) $blog_page->post_title) !== '')
    ? trim((string) $blog_page->post_title)
    : __('Blog', 'laca');

$blog_lead = ($blog_page instanceof \WP_Post && trim((string) $blog_page->post_excerpt) !== '')
    ? trim(wp_strip_all_tags((string) $blog_page->post_excerpt))
    : __('Ghi chép nghề làm web và nhật ký những chuyến đi — cập nhật đều đặn.', 'laca');

$craft_term   = function_exists('laca_ed_notebook_root') ? laca_ed_notebook_root('craft', $taxonomy) : null;
$journey_term = function_exists('laca_ed_notebook_root') ? laca_ed_notebook_root('journey', $taxonomy) : null;

$tabs = function_exists('laca_ed_notebook_tabs') ? laca_ed_notebook_tabs('blog', $taxonomy) : [];

$total_posts = (int) $wp_query->found_posts;
$craft_count = ($craft_term instanceof \WP_Term && function_exists('laca_ed_branch_term_count'))
    ? laca_ed_branch_term_count($craft_term)
    : 0;
$journey_count = ($journey_term instanceof \WP_Term && function_exists('laca_ed_branch_term_count'))
    ? laca_ed_branch_term_count($journey_term)
    : 0;

$stat_items = [
    [
        'value' => number_format_i18n($total_posts),
        'label' => __('Bài viết', 'laca'),
    ],
];
if ($craft_term instanceof \WP_Term) {
    $stat_items[] = [
        'value' => number_format_i18n($craft_count),
        'label' => (string) $craft_term->name,
    ];
}
if ($journey_term instanceof \WP_Term) {
    $stat_items[] = [
        'value' => number_format_i18n($journey_count),
        'label' => (string) $journey_term->name,
    ];
}

$paged      = max(1, (int) get_query_var('paged'));
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];
?>

<div class="ed-journal-archive ed-blog-hub" data-ed-swap="archive">
    <?php
    get_template_part('template-parts/archive/notebook-topbar', null, [
        'current_term' => null,
        'title'        => $blog_title,
        'tabs'         => $tabs,
        'is_root'      => true,
    ]);

    get_template_part('template-parts/archive/notebook-hero', null, [
        'eyebrow'  => __('Nhật ký La Cà Dev', 'laca'),
        'title'    => $blog_title,
        'lead'     => $blog_lead,
        'stats'    => $stat_items,
        'modifier' => 'blog',
    ]);
    ?>

    <section class="ed-archive-toolbar">
        <div class="ed-wrap">
            <div class="ed-archive-toolbar__inner">
                <?php
                get_template_part('template-parts/archive/notebook-search', null, [
                    'root'        => 'all',
                    'scope_label' => $blog_title,
                    'post_type'   => $post_type,
                ]);
                ?>
            </div>
        </div>
    </section>

    <?php
    get_template_part('template-parts/archive/notebook-feed', null, [
        'main_posts' => $main_posts,
        'paged'      => $paged,
        'taxonomy'   => $taxonomy,
        'post_type'  => $post_type,
        'wp_query'   => $wp_query,
        'featured'   => true,
    ]);
    ?>
</div>

<div
    class="screen-reader-text"
    aria-live="polite"
    data-ed-nav-live
    data-loading-text="<?php esc_attr_e('Đang tải…', 'laca'); ?>"
    data-loaded-text="<?php /* translators: %s: tên chuyên mục */ esc_attr_e('Đã hiển thị: %s', 'laca'); ?>"
    data-error-text="<?php esc_attr_e('Không tải được, đang mở lại trang…', 'laca'); ?>"
></div>

<?php
echo render_block([
    'blockName'    => 'lacadev/newsletter-block',
    'attrs'        => [],
    'innerBlocks'  => [],
    'innerHTML'    => '',
    'innerContent' => [],
]);
?>
