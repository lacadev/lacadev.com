<?php
/**
 * Shared Editorial Journal Archive Partial (Artboard 3).
 *
 * Composes editorial blocks + shared helpers without duplicating card/form markup:
 * 1. `page-intro-block` (variant `journal-tabs`) — 2 notebook tabs
 * 2. Child term filter chips + blog-scoped search form (`get_search_form`)
 * 3. `featured-post-block` (page 1 only, uses first post of main query — 0 extra queries)
 * 4. Feed (`photo-grid` for `hanh-trinh` branch, `list` for others) via `laca_ed_post_card()` + chip pagination
 * 5. `newsletter-block`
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

$craft_slug   = 'ghi-chep-nghe';
$journey_slug = 'hanh-trinh';

$craft_term   = get_term_by('slug', $craft_slug, $taxonomy);
$journey_term = get_term_by('slug', $journey_slug, $taxonomy);

$is_journey = function_exists('laca_ed_term_in_branch') && laca_ed_term_in_branch($current_term, $journey_slug);
$is_craft   = function_exists('laca_ed_term_in_branch') && laca_ed_term_in_branch($current_term, $craft_slug);

$tabs = [];
if ($craft_term instanceof \WP_Term) {
    $craft_link = get_term_link($craft_term);
    if (!is_wp_error($craft_link)) {
        $tabs[] = [
            'label'  => $craft_term->name,
            'href'   => (string) $craft_link,
            'active' => $is_craft,
        ];
    }
}
if ($journey_term instanceof \WP_Term) {
    $journey_link = get_term_link($journey_term);
    if (!is_wp_error($journey_link)) {
        $tabs[] = [
            'label'  => $journey_term->name,
            'href'   => (string) $journey_link,
            'active' => $is_journey,
        ];
    }
}

$active_root = $is_journey && $journey_term instanceof \WP_Term
    ? $journey_term
    : ($is_craft && $craft_term instanceof \WP_Term ? $craft_term : $current_term);

$child_terms = get_terms([
    'taxonomy'   => $taxonomy,
    'parent'     => (int) $active_root->term_id,
    'hide_empty' => false,
]);
if (!is_array($child_terms)) {
    $child_terms = [];
}

$paged = max(1, (int) get_query_var('paged'));

// Preload post meta & term caches for the main query loop (prevents N+1 queries)
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];
if (!empty($main_posts)) {
    update_post_caches($main_posts, $post_type, true, true);
    update_object_term_cache(wp_list_pluck($main_posts, 'ID'), $post_type);
}

$featured_id = 0;
if ($paged === 1 && !empty($main_posts) && $main_posts[0] instanceof \WP_Post) {
    $featured_id = (int) $main_posts[0]->ID;
}

$feed_posts = $featured_id > 0 ? array_slice($main_posts, 1) : $main_posts;
$is_photo   = $is_journey;
$search_id  = wp_unique_id('ed-archive-search-');
?>

<div class="ed-journal-archive" data-ed-swap="archive">
    <?php
    echo render_block([
        'blockName'    => 'lacadev/page-intro-block',
        'attrs'        => [
            'variant'        => !empty($tabs) ? 'journal-tabs' : 'default',
            'showBreadcrumb' => true,
            'title'          => $current_term->name,
            'lead'           => trim(wp_strip_all_tags((string) $current_term->description)),
            'tabs'           => $tabs,
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    ?>

    <section class="ed-archive-toolbar">
        <div class="ed-wrap">
            <div class="ed-archive-toolbar__inner">
                <?php if (!empty($child_terms)) :
                    $root_link = get_term_link($active_root);
                ?>
                    <nav class="ed-archive-toolbar__chips" aria-label="<?php esc_attr_e('Lọc theo chuyên mục con', 'laca'); ?>">
                        <?php if (!is_wp_error($root_link)) :
                            $root_active = ((int) $current_term->term_id === (int) $active_root->term_id);
                        ?>
                            <a
                                class="ed-chip<?php echo $root_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($root_link); ?>"
                                data-ed-nav="chip"
                                <?php echo $root_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php esc_html_e('Tất cả', 'laca'); ?>
                            </a>
                        <?php endif; ?>

                        <?php foreach ($child_terms as $child) :
                            $child_link = get_term_link($child);
                            if (is_wp_error($child_link)) {
                                continue;
                            }
                            $child_active = ((int) $current_term->term_id === (int) $child->term_id);
                        ?>
                            <a
                                class="ed-chip<?php echo $child_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($child_link); ?>"
                                data-ed-nav="chip"
                                <?php echo $child_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php echo esc_html($child->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>

                <div class="ed-archive-toolbar__search">
                    <form role="search" method="get" class="ed-archive-search" action="<?php echo esc_url(home_url('/')); ?>">
                        <label class="screen-reader-text" for="<?php echo esc_attr($search_id); ?>">
                            <?php esc_html_e('Tìm bài viết', 'laca'); ?>
                        </label>
                        <input
                            type="search"
                            id="<?php echo esc_attr($search_id); ?>"
                            name="s"
                            class="ed-archive-search__input"
                            placeholder="<?php esc_attr_e('Tìm bài viết…', 'laca'); ?>"
                            value="<?php echo esc_attr(get_search_query()); ?>"
                        />
                        <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>" />
                        <button type="submit" class="ed-archive-search__submit" aria-label="<?php esc_attr_e('Tìm bài viết', 'laca'); ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php if ($featured_id > 0) :
        echo render_block([
            'blockName'    => 'lacadev/featured-post-block',
            'attrs'        => [
                'mode'   => 'manual',
                'postId' => $featured_id,
                'label'  => __('Bài nổi bật', 'laca'),
            ],
            'innerBlocks'  => [],
            'innerHTML'    => '',
            'innerContent' => [],
        ]);
    endif; ?>

    <section class="ed-section block-post-feed block-post-feed--<?php echo $is_photo ? 'photo-grid' : 'list'; ?>">
        <div class="ed-wrap">
            <?php if (!empty($feed_posts)) : ?>
                <?php if ($is_photo) : ?>
                    <div class="post-feed__grid">
                        <?php foreach ($feed_posts as $post_obj) :
                            echo laca_ed_post_card((int) $post_obj->ID, 'photo', [
                                'ratio'       => '3x4',
                                'heading_tag' => 'h2',
                                'taxonomy'    => $taxonomy,
                            ]);
                        endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="post-feed__list">
                        <?php foreach ($feed_posts as $post_obj) :
                            echo laca_ed_post_card((int) $post_obj->ID, 'row', [
                                'heading_tag' => 'h2',
                                'taxonomy'    => $taxonomy,
                            ]);
                        endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($featured_id === 0) : ?>
                <p class="post-feed__empty ed-meta"><?php esc_html_e('Chưa có bài viết nào.', 'laca'); ?></p>
            <?php endif; ?>

            <?php if (function_exists('laca_ed_pagination')) : ?>
                <?php echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
            <?php endif; ?>
        </div>
    </section>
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
