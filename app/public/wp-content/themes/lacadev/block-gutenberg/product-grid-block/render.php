<?php
/**
 * Editorial Product Grid Block Render Template (WooCommerce Phase 2).
 *
 * Queries ONLY when `class_exists('WooCommerce')`.
 * When WooCommerce is inactive, renders nothing on frontend and shows a WP-style
 * yellow editor notice during REST editor preview.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('WooCommerce chưa được kích hoạt. Khối lưới sản phẩm sẽ tự ẩn ngoài trang cho đến khi bật WooCommerce.', 'laca') . '</div>';
    }
    return;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Cửa hàng', 'laca');

$description  = isset($attributes['description']) ? trim((string) $attributes['description']) : '';
$category_ids = !empty($attributes['categoryIds']) && is_array($attributes['categoryIds'])
    ? array_values(array_filter(array_map('absint', $attributes['categoryIds'])))
    : [];
$count    = isset($attributes['count']) ? max(1, min(24, absint($attributes['count']))) : 8;
$order_by = isset($attributes['orderBy']) ? sanitize_key((string) $attributes['orderBy']) : 'date';

$query_args = [
    'post_type'              => 'product',
    'post_status'            => 'publish',
    'posts_per_page'         => $count,
    'ignore_sticky_posts'    => true,
    'no_found_rows'          => true,
    'update_post_meta_cache' => true,
    'update_post_term_cache' => true,
];

switch ($order_by) {
    case 'price-asc':
        $query_args['meta_key'] = '_price';
        $query_args['orderby']  = 'meta_value_num';
        $query_args['order']    = 'ASC';
        break;
    case 'price-desc':
        $query_args['meta_key'] = '_price';
        $query_args['orderby']  = 'meta_value_num';
        $query_args['order']    = 'DESC';
        break;
    case 'popularity':
        $query_args['meta_key'] = 'total_sales';
        $query_args['orderby']  = 'meta_value_num';
        $query_args['order']    = 'DESC';
        break;
    case 'title':
        $query_args['orderby'] = 'title';
        $query_args['order']   = 'ASC';
        break;
    default:
        $query_args['orderby'] = 'date';
        $query_args['order']   = 'DESC';
        break;
}

$tax_query = [];
if (!empty($category_ids)) {
    $tax_query[] = [
        'taxonomy'         => 'product_cat',
        'field'            => 'term_id',
        'terms'            => $category_ids,
        'include_children' => true,
    ];
}

if (taxonomy_exists('product_visibility')) {
    $excluded = ['exclude-from-catalog'];
    if (get_option('woocommerce_hide_out_of_stock_items') === 'yes') {
        $excluded[] = 'outofstock';
    }
    $tax_query[] = [
        'taxonomy' => 'product_visibility',
        'field'    => 'name',
        'terms'    => $excluded,
        'operator' => 'NOT IN',
    ];
}

if (!empty($tax_query)) {
    if (count($tax_query) > 1) {
        $tax_query['relation'] = 'AND';
    }
    $query_args['tax_query'] = $tax_query;
}

$query = new \WP_Query($query_args);

if (!$query->have_posts()) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có sản phẩm nào phù hợp. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-product-grid'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="product-grid__head ed-section-head">
            <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            <?php
            $shop_page_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '';
            if ($shop_page_url !== '') :
            ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($shop_page_url); ?>">
                    <?php esc_html_e('Xem tất cả', 'laca'); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php if ($description !== '') : ?>
            <p class="product-grid__desc"><?php echo esc_html($description); ?></p>
        <?php endif; ?>

        <div class="product-grid__list">
            <?php foreach ($query->posts as $post_obj) :
                $pid     = (int) $post_obj->ID;
                $product = wc_get_product($pid);
                if (!$product) {
                    continue;
                }

                $permalink   = get_permalink($pid);
                $prod_title  = get_the_title($pid);
                $is_in_stock = $product->is_in_stock();
                $price_html  = (string) $product->get_price_html();
                $thumb_id    = (int) get_post_thumbnail_id($pid);

                $cat_names = [];
                $terms     = get_the_terms($pid, 'product_cat');
                if (is_array($terms)) {
                    foreach ($terms as $term) {
                        if ($term instanceof \WP_Term) {
                            $cat_names[] = $term->name;
                        }
                    }
                }
                $is_on_sale = $product->is_on_sale();
                $meta_parts = array_filter([
                    implode(', ', $cat_names),
                    !$is_in_stock ? __('Hết hàng', 'laca') : ($is_on_sale ? __('Giảm giá', 'laca') : ''),
                ], static fn($v) => $v !== '');
                $cat_line = implode(' | ', $meta_parts);

                $card_cls = 'product-grid__card';
                if (!$is_in_stock) {
                    $card_cls .= ' product-grid__card--out';
                }
            ?>
                <article class="<?php echo esc_attr($card_cls); ?>">
                    <a class="product-grid__link" href="<?php echo esc_url($permalink); ?>">
                        <div class="product-grid__media-wrap">
                            <?php if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
                                <div class="ed-media ed-media--1x1 product-grid__media">
                                    <?php
                                    echo getResponsivePostThumbnail($pid, 'tablet', [
                                        'alt'             => '',
                                        'data-decorative' => '1',
                                        'loading'         => 'lazy',
                                        'decoding'        => 'async',
                                    ]);
                                    ?>
                                </div>
                            <?php else : ?>
                                <div class="ed-media ed-media--empty ed-media--1x1 product-grid__media">
                                    <span><?php esc_html_e('Chưa có ảnh', 'laca'); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="product-grid__body">
                            <?php if ($cat_line !== '') : ?>
                                <div class="product-grid__meta ed-meta"><?php echo esc_html($cat_line); ?></div>
                            <?php endif; ?>

                            <h3 class="product-grid__title"><?php echo esc_html($prod_title); ?></h3>

                            <?php if ($price_html !== '') : ?>
                                <div class="product-grid__price">
                                    <?php echo wp_kses_post($price_html); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
