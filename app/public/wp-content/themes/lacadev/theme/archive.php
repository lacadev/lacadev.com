<?php
/**
 * App Layout: layouts/app.php
 *
 * This is the template that is used for displaying all posts by default.
 * Post tag / author / date archives render with the unified editorial notebook shell.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$queried_post_type = get_query_var('post_type');
$is_core_post_arch = (empty($queried_post_type) || $queried_post_type === 'post');

if ($is_core_post_arch && (is_tax('series') || is_tag() || is_author() || is_date())) {
    global $wp_query;

    if (is_tax('series')) {
        $arch_eyebrow = __('Chuỗi bài', 'laca');
        $arch_lead    = trim(wp_strip_all_tags((string) term_description()));
        $arch_term    = get_queried_object() instanceof \WP_Term ? get_queried_object() : null;
    } elseif (is_tag()) {
        $arch_eyebrow = __('Thẻ', 'laca');
        $arch_lead    = trim(wp_strip_all_tags((string) term_description()));
        $arch_term    = get_queried_object() instanceof \WP_Term ? get_queried_object() : null;
    } elseif (is_author()) {
        $arch_eyebrow = __('Tác giả', 'laca');
        $arch_lead    = '';
        $arch_term    = null;
    } else {
        $arch_eyebrow = __('Lưu trữ', 'laca');
        $arch_lead    = '';
        $arch_term    = null;
    }

    $arch_title = $arch_term instanceof \WP_Term && is_tax('series')
        ? $arch_term->name
        : trim(wp_strip_all_tags((string) get_the_archive_title()));
    $blog_id    = function_exists('laca_ed_blog_page_id') ? laca_ed_blog_page_id() : (int) get_option('page_for_posts');
    $blog_label = ($blog_id > 0 && trim((string) get_the_title($blog_id)) !== '')
        ? trim((string) get_the_title($blog_id))
        : __('Blog', 'laca');

    $tabs       = function_exists('laca_ed_notebook_tabs') ? laca_ed_notebook_tabs('', 'category') : [];
    $paged      = max(1, (int) get_query_var('paged'));
    $main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];
    ?>
    <div class="ed-journal-archive ed-blog-archive" data-ed-swap="archive">
        <?php
        get_template_part('template-parts/archive/notebook-topbar', null, [
            'current_term' => $arch_term,
            'title'        => $arch_title,
            'tabs'         => $tabs,
            'is_root'      => false,
        ]);

        get_template_part('template-parts/archive/notebook-hero', null, [
            'eyebrow' => $arch_eyebrow,
            'title'   => $arch_title,
            'lead'    => $arch_lead,
            'stats'   => false,
        ]);
        ?>

        <section class="ed-archive-toolbar">
            <div class="ed-wrap">
                <div class="ed-archive-toolbar__inner">
                    <?php
                    get_template_part('template-parts/archive/notebook-search', null, [
                        'root'        => 'all',
                        'scope_label' => $blog_label,
                        'post_type'   => 'post',
                    ]);
                    ?>
                </div>
            </div>
        </section>

        <?php
        get_template_part('template-parts/archive/notebook-feed', null, [
            'main_posts' => $main_posts,
            'paged'      => $paged,
            'taxonomy'   => 'category',
            'post_type'  => 'post',
            'wp_query'   => $wp_query,
            'featured'   => false,
            'layout'     => 'list',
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
    return;
}

theBreadcrumb();

// Get the current layout preference for taxonomy archives
$layout = 'card';
if (is_tax() || is_category() || is_tag()) {
    $term_id = get_queried_object_id();
    $layout = carbon_get_term_meta($term_id, 'crb_archive_layout') ?: 'card';
}

// Map 'block-blog' style classes if using card layout
$wrapper_class = ($layout === 'staggered') ? 'block-staggered-blog' : 'block-blog';
?>

<div class="archive-post <?php echo esc_attr($wrapper_class); ?>">
    <?php get_template_part('template-parts/page-hero'); ?>

    <div class="container">
        <div class="archive-content">
            <?php if (have_posts()) : ?>
                <?php
                // START: N+1 Prevention
                $current_post_type = get_post_type() ?: 'post';
                update_post_caches($GLOBALS['wp_query']->posts, $current_post_type, true, true);
                update_object_term_cache(wp_list_pluck($GLOBALS['wp_query']->posts, 'ID'), $current_post_type);
                // END: N+1 Prevention
                ?>

                <div class="<?php echo ($layout === 'staggered') ? 'staggered-list' : 'blog-list'; ?>">
                    <?php 
                    $index = 0;
                    while (have_posts()) : the_post(); 
                        if ($layout === 'staggered') :
                            $is_even = ($index % 2 !== 0);
                            $excerpt = get_the_excerpt();
                            $excerpt = wp_trim_words($excerpt, 50, '...');
                            ?>
                            <div class="staggered-item <?php echo $is_even ? 'staggered-item--even' : 'staggered-item--odd'; ?>">
                                <div class="staggered-item__content">
                                    <h3 class="staggered-item__title">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>
                                    <div class="staggered-item__desc">
                                        <?php echo esc_html($excerpt); ?>
                                    </div>
                                </div>
                                <div class="staggered-item__image">
                                    <a href="<?php the_permalink(); ?>">
                                        <?php theResponsivePostThumbnail('tablet', ['alt' => esc_attr(get_the_title())]); ?>
                                    </a>
                                </div>
                            </div>
                            <?php
                        else :
                            $author_name = get_the_author();
                            $time_diff = human_time_diff(get_the_time('U'), current_time('timestamp'));
                            $time_diff_text = sprintf(__('%s ago', 'laca'), $time_diff);
                            ?>
                            <div class="blog-item">
                                <div class="blog-card">
                                    <a href="<?php the_permalink(); ?>" class="card-link">
                                        <div class="card-image-wrap">
                                            <?php theResponsivePostThumbnail('mobile', ['alt' => esc_attr(get_the_title())]); ?>
                                        </div>
                                        <div class="card-body">
                                            <h3 class="card-title"><?php the_title(); ?></h3>
                                            <div class="card-meta">
                                                <span class="meta-author"><?php printf(__('By %s', 'laca'), esc_html($author_name)); ?></span>
                                                <span class="meta-date"><?php echo esc_html($time_diff_text); ?></span>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <?php
                        endif;
                        $index++;
                    endwhile; 
                    ?>
                </div>

                <?php thePagination(); ?>

            <?php else : ?>
                <div class="no-posts">
                    <p><?php _e('Chưa có bài viết nào trong mục này.', 'laca'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php wp_reset_postdata(); ?>