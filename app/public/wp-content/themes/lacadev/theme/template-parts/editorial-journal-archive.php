<?php
/**
 * Shared Editorial Journal Archive Partial (`Ghi chép nghề` / `Work notes` branch).
 *
 * Uses the same topbar, hero rhythm, and toolbar + AJAX search as the Journey branch:
 * 1. `archive/notebook-topbar.php` — breadcrumb left + notebook tabs right
 * 2. `archive/notebook-hero.php` — eyebrow + H1 + lead (no stats)
 * 3. `ed-archive-toolbar` — child topic chips left + `archive/notebook-search.php` right
 * 4. `featured-post-block` (page 1 only, uses first post of main query — 0 extra queries)
 * 5. Feed (`list`) via `laca_ed_post_card()` + chip pagination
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

$craft_term   = function_exists('laca_ed_notebook_root') ? laca_ed_notebook_root('craft', $taxonomy) : get_term_by('slug', 'ghi-chep-nghe', $taxonomy);
$journey_term = function_exists('laca_ed_notebook_root') ? laca_ed_notebook_root('journey', $taxonomy) : get_term_by('slug', 'hanh-trinh', $taxonomy);

$is_journey = function_exists('laca_ed_term_in_notebook') && laca_ed_term_in_notebook($current_term, 'journey');
if ($is_journey) {
    get_template_part('template-parts/journey/archive', null, $args);
    return;
}
$is_craft = function_exists('laca_ed_term_in_notebook') && laca_ed_term_in_notebook($current_term, 'craft');

$tabs = function_exists('laca_ed_notebook_tabs')
    ? laca_ed_notebook_tabs($is_craft ? 'craft' : '', $taxonomy)
    : [];

$active_root = ($is_craft && $craft_term instanceof \WP_Term) ? $craft_term : $current_term;
$is_root     = ($active_root instanceof \WP_Term && (int) $current_term->term_id === (int) $active_root->term_id);

$child_terms = get_terms([
    'taxonomy'   => $taxonomy,
    'parent'     => (int) $active_root->term_id,
    'hide_empty' => false,
]);
if (!is_array($child_terms)) {
    $child_terms = [];
}

$paged      = max(1, (int) get_query_var('paged'));
$main_posts = !empty($wp_query->posts) && is_array($wp_query->posts) ? $wp_query->posts : [];
?>

<div class="ed-journal-archive" data-ed-swap="archive">
    <?php
    get_template_part('template-parts/archive/notebook-topbar', null, [
        'current_term' => $current_term,
        'tabs'         => $tabs,
        'is_root'      => $is_root,
    ]);

    get_template_part('template-parts/archive/notebook-hero', null, [
        'current_term' => $current_term,
        'root_term'    => $active_root,
        'taxonomy'     => $taxonomy,
        'is_root'      => $is_root,
        'stats'        => false,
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

                <?php
                get_template_part('template-parts/archive/notebook-search', null, [
                    'root_term' => $active_root,
                    'post_type' => $post_type,
                ]);
                ?>
            </div>
        </div>
    </section>

    <?php
    $feed_layout = function_exists('laca_ed_feed_layout') ? laca_ed_feed_layout($current_term) : 'list';
    get_template_part('template-parts/archive/notebook-feed', null, [
        'main_posts' => $main_posts,
        'paged'      => $paged,
        'taxonomy'   => $taxonomy,
        'post_type'  => $post_type,
        'wp_query'   => $wp_query,
        'featured'   => true,
        'layout'     => $feed_layout,
    ]);

    // B4: Dải "Series" trên trang gốc Ghi chép nghề
    if ($is_craft && $is_root && taxonomy_exists('series')) :
        $series_terms = get_terms([
            'taxonomy'   => 'series',
            'hide_empty' => true,
            'number'     => 6,
        ]);
        if (is_array($series_terms) && !empty($series_terms)) :
            ?>
            <section class="ed-section ed-section--alt ed-craft-series-strip" aria-label="<?php esc_attr_e('Chuỗi bài viết', 'laca'); ?>">
                <div class="ed-wrap">
                    <div class="ed-section-head">
                        <h2 class="ed-h2"><?php esc_html_e('Series', 'laca'); ?></h2>
                        <?php if (function_exists('laca_series_index_url')) : ?>
                            <a class="ed-section-head__link" href="<?php echo esc_url(laca_series_index_url()); ?>">
                                <?php esc_html_e('Tất cả chuỗi bài →', 'laca'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="ed-craft-series-strip__grid">
                        <?php foreach ($series_terms as $s_term) :
                            if (!$s_term instanceof \WP_Term) {
                                continue;
                            }
                            $s_link = get_term_link($s_term);
                            if (is_wp_error($s_link)) {
                                continue;
                            }
                        ?>
                            <a class="ed-craft-series-strip__card" href="<?php echo esc_url((string) $s_link); ?>">
                                <span class="ed-craft-series-strip__name"><?php echo esc_html($s_term->name); ?></span>
                                <span class="ed-meta">
                                    <?php
                                    /* translators: %d: number of posts in series */
                                    echo esc_html(sprintf(_n('%d bài', '%d bài', (int) $s_term->count, 'laca'), (int) $s_term->count));
                                    ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php
        endif;
    endif;

    // C6: Dải "Code ở đâu cũng được" (3 bài mới nhất) trên trang gốc Ghi chép nghề
    if ($is_craft && $is_root) :
        $work_cat = get_category_by_slug('code-o-dau-cung-duoc');
        if ($work_cat instanceof \WP_Term) :
            $work_q = new \WP_Query([
                'post_type'              => 'post',
                'post_status'            => 'publish',
                'posts_per_page'         => 3,
                'cat'                    => (int) $work_cat->term_id,
                'no_found_rows'          => true,
                'ignore_sticky_posts'    => true,
                'update_post_meta_cache' => true,
                'update_post_term_cache' => true,
            ]);
            if (!empty($work_q->posts)) :
                $work_link = get_term_link($work_cat);
                ?>
                <section class="ed-section ed-craft-workspace-strip" aria-label="<?php esc_attr_e('Code ở đâu cũng được', 'laca'); ?>">
                    <div class="ed-wrap">
                        <div class="ed-section-head">
                            <h2 class="ed-h2"><?php esc_html_e('Code ở đâu cũng được', 'laca'); ?></h2>
                            <?php if (!is_wp_error($work_link)) : ?>
                                <a class="ed-section-head__link" href="<?php echo esc_url((string) $work_link); ?>">
                                    <?php esc_html_e('Xem tất cả', 'laca'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="ed-craft-workspace-strip__grid">
                            <?php foreach ($work_q->posts as $wp_post) :
                                if ($wp_post instanceof \WP_Post) {
                                    echo laca_ed_post_card((int) $wp_post->ID, 'photo-sm', [
                                        'heading_tag' => 'h3',
                                        'taxonomy'    => $taxonomy,
                                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                }
                            endforeach; ?>
                        </div>
                    </div>
                </section>
                <?php
            endif;
        endif;
    endif;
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
