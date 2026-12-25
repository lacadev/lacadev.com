<?php
/**
 * Search Results Template (Minimal Monochrome Editorial)
 *
 * Displays search results categorized by post type with load-more support.
 *
 * @package lacadev
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$search_query = get_search_query();

// Optional notebook category scope (non-JS fallback from notebook-search form)
$scoped_cat_id = absint(get_query_var('cat'));
if ($scoped_cat_id <= 0 && isset($_GET['cat'])) {
    $scoped_cat_id = absint(wp_unslash($_GET['cat']));
}
$scoped_term      = null;
$scoped_post_type = '';
if ($scoped_cat_id > 0) {
    $blog_tax = function_exists('laca_ed_blog_taxonomy') ? laca_ed_blog_taxonomy() : 'category';
    $cand     = get_term($scoped_cat_id, $blog_tax);
    if ($cand instanceof \WP_Term) {
        $scoped_term      = $cand;
        $scoped_post_type = function_exists('laca_ed_blog_post_type') ? laca_ed_blog_post_type() : 'post';
    }
}

theBreadcrumb();
?>

<div class="ed-search-page search-results-page">
    <header class="page-hero ed-page-hero">
        <div class="ed-wrap">
            <div class="hero-content">
                <p class="ed-eyebrow"><?php esc_html_e('Tìm kiếm', 'laca'); ?></p>
                <h1 class="page-title ed-h1"><?php esc_html_e('Kết quả tìm kiếm', 'laca'); ?></h1>
                <p class="page-excerpt">
                    <?php
                    if ($scoped_term instanceof \WP_Term) {
                        /* translators: 1: search query string, 2: notebook category name */
                        printf(esc_html__('Từ khóa: "%1$s" · Trong %2$s', 'laca'), esc_html($search_query), esc_html($scoped_term->name));
                    } else {
                        /* translators: %s: search query string */
                        printf(esc_html__('Từ khóa: "%s"', 'laca'), esc_html($search_query));
                    }
                    ?>
                </p>
            </div>
        </div>
    </header>

    <section class="ed-section">
        <div class="ed-wrap">
            <?php
            $post_types      = get_post_types(['public' => true], 'objects');
            $has_results     = false;
            $organized_types = [
                'product' => [],
                'post'    => [],
                'page'    => [],
                'other'   => [],
            ];

            foreach ($post_types as $post_type) {
                $type_name = $post_type->name;
                if ($type_name === 'attachment') {
                    continue;
                }
                if ($type_name === 'product') {
                    $organized_types['product'][] = $type_name;
                } elseif ($type_name === 'post') {
                    $organized_types['post'][] = $type_name;
                } elseif ($type_name === 'page') {
                    $organized_types['page'][] = $type_name;
                } else {
                    $organized_types['other'][] = $type_name;
                }
            }

            $render_section = static function (string $post_type, string $heading, string $section_mod, string $search_term, string $loop_part, ?\WP_Term $cat_scope = null): bool {
                $paged = max(1, (int) get_query_var('paged_' . $post_type, 1));
                $args  = [
                    'post_type'      => $post_type,
                    'posts_per_page' => 8,
                    's'              => $search_term,
                    'post_status'    => 'publish',
                    'paged'          => $paged,
                ];
                if ($cat_scope instanceof \WP_Term) {
                    $args['tax_query'] = [
                        [
                            'taxonomy'         => $cat_scope->taxonomy,
                            'field'            => 'term_id',
                            'terms'            => [(int) $cat_scope->term_id],
                            'include_children' => true,
                        ],
                    ];
                }
                $q = new \WP_Query($args);

                if (!$q->have_posts()) {
                    return false;
                }

                update_post_caches($q->posts, $post_type, true, true);
                if ($post_type === 'post') {
                    update_object_term_cache(wp_list_pluck($q->posts, 'ID'), 'post');
                }

                $total     = (int) $q->found_posts;
                $displayed = ($paged - 1) * 8 + (int) $q->post_count;
                ?>
                <div class="ed-search-section search-section search-section--<?php echo esc_attr($section_mod); ?>">
                    <div class="ed-section-head">
                        <h2 class="ed-h2"><?php echo esc_html($heading); ?></h2>
                        <span class="ed-eyebrow search-section__count" data-displayed="<?php echo esc_attr((string) $displayed); ?>" data-total="<?php echo esc_attr((string) $total); ?>">
                            <?php
                            /* translators: 1: displayed result count, 2: total result count */
                            printf(esc_html__('Hiển thị %1$d/%2$d', 'laca'), $displayed, $total);
                            ?>
                        </span>
                    </div>

                    <div class="ed-search-grid list-post">
                        <?php
                        while ($q->have_posts()) :
                            $q->the_post();
                            if ($post_type === 'post' && function_exists('laca_ed_post_card')) {
                                echo laca_ed_post_card((int) get_the_ID(), 'photo-sm', ['heading_tag' => 'h3']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper
                            } else {
                                get_template_part('template-parts/loop', $loop_part);
                            }
                        endwhile;
                        wp_reset_postdata();
                        ?>
                    </div>

                    <?php if ($q->max_num_pages > 1) : ?>
                        <div class="ed-search-more load-more-container">
                            <button
                                type="button"
                                class="load-more-btn ed-btn ed-btn--secondary"
                                data-post-type="<?php echo esc_attr($post_type); ?>"
                                data-search="<?php echo esc_attr($search_term); ?>"
                                data-page="1"
                                data-max-pages="<?php echo esc_attr((string) $q->max_num_pages); ?>"
                            >
                                <?php esc_html_e('Xem thêm', 'laca'); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                <?php
                return true;
            };

            if ($scoped_term instanceof \WP_Term && $scoped_post_type !== '') {
                $has_results = $render_section($scoped_post_type, $scoped_term->name, 'posts', $search_query, 'post', $scoped_term);
            } else {
                if (!empty($organized_types['product']) && class_exists('WooCommerce')) {
                    $has_results = $render_section('product', __('Sản phẩm liên quan', 'laca'), 'products', $search_query, 'post') || $has_results;
                }

                if (!empty($organized_types['post'])) {
                    $has_results = $render_section('post', __('Bài viết liên quan', 'laca'), 'posts', $search_query, 'post') || $has_results;
                }

                if (!empty($organized_types['page'])) {
                    $has_results = $render_section('page', __('Trang liên quan', 'laca'), 'pages', $search_query, 'post') || $has_results;
                }

                if (!empty($organized_types['other'])) {
                    foreach ($organized_types['other'] as $custom_type) {
                        $pto = get_post_type_object($custom_type);
                        if (!$pto) {
                            continue;
                        }
                        /* translators: %s: custom post type plural label */
                        $label = sprintf(__('%s liên quan', 'laca'), (string) $pto->labels->name);
                        $has_results = $render_section($custom_type, $label, $custom_type, $search_query, 'post') || $has_results;
                    }
                }
            }

            if (!$has_results) :
                ?>
                <div class="ed-search-empty ed-reading-col">
                    <h2 class="ed-h2">
                        <?php
                        /* translators: %s: search query string */
                        printf(esc_html__('Không tìm thấy kết quả nào cho "%s"', 'laca'), esc_html($search_query));
                        ?>
                    </h2>
                    <p class="ed-prose"><?php esc_html_e('Vui lòng thử lại với từ khóa khác hoặc quay về trang chủ.', 'laca'); ?></p>
                    <a class="ed-btn ed-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                        <?php esc_html_e('Quay về trang chủ', 'laca'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
get_footer();
