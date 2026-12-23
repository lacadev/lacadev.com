<?php
/**
 * WooCommerce Editorial Integration (Hooks + Minimal Markup).
 *
 * Uses WooCommerce hooks instead of template overrides wherever possible so
 * WooCommerce updates remain clean and maintenance-free.
 *
 * Only 1 template override is used:
 * - `theme/woocommerce/coming-soon/coming-soon-store-only.php` (@version 11.4.0)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WooCommerce')) {
    return;
}

/**
 * Determine whether the current visitor sees the WooCommerce store-only Coming Soon screen.
 */
function laca_wc_is_coming_soon_for_visitor(): bool
{
    if (get_option('woocommerce_coming_soon') !== 'yes') {
        return false;
    }

    if (current_user_can('manage_woocommerce')) {
        return false;
    }

    return true;
}

/**
 * Disable WooCommerce legacy stylesheets (`woocommerce-general`, `woocommerce-layout`,
 * `woocommerce-smallscreen`) so legacy `.woocommerce img { height: auto }` / float rules
 * do not collide with the editorial header or CSS Grid shop layout.
 * All visual styling is driven by `resources/styles/theme/pages/_shop.scss` with `--ed-*` tokens
 * (WooCommerce Cart & Checkout blocks keep their own block styles).
 */
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

/**
 * Conditionally enqueue standalone shop stylesheet (`dist/styles/shop.css`),
 * editorial block styles needed on WC/Coming Soon pages, and WC cart fragments.
 */
add_action('wp_enqueue_scripts', static function (): void {
    $is_wc_page = (function_exists('is_woocommerce') && is_woocommerce())
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page());

    $has_product_grid = is_singular()
        && function_exists('has_block')
        && has_block('lacadev/product-grid-block', (int) get_queried_object_id());

    if ($is_wc_page || $has_product_grid) {
        $theme_root_dir = dirname(get_stylesheet_directory());
        $theme_root_uri = dirname(get_stylesheet_directory_uri());
        $shop_css_path  = $theme_root_dir . '/dist/styles/shop.css';

        if (file_exists($shop_css_path)) {
            wp_enqueue_style(
                'theme-shop-css',
                $theme_root_uri . '/dist/styles/shop.css',
                ['theme-css-bundle'],
                (string) filemtime($shop_css_path)
            );
        }
    }

    if (!$is_wc_page) {
        return;
    }

    if (wp_script_is('wc-cart-fragments', 'registered')) {
        wp_enqueue_script('wc-cart-fragments');
    }

    if (wp_style_is('lacadev-block-page-intro-block', 'registered')) {
        wp_enqueue_style('lacadev-block-page-intro-block');
    }

    if (laca_wc_is_coming_soon_for_visitor() && wp_style_is('lacadev-block-shop-teaser-block', 'registered')) {
        wp_enqueue_style('lacadev-block-shop-teaser-block');
    }
}, 25);

/**
 * Use editorial date format (`laca_ed_date_format()`) for WooCommerce product review dates
 * without modifying the site's global `date_format` option.
 */
add_filter('woocommerce_date_format', static function (string $format): string {
    if (function_exists('laca_ed_date_format') && is_product()) {
        return laca_ed_date_format();
    }
    return $format;
});

/**
 * Set default shop loop columns to 3 on desktop.
 */
add_filter('loop_shop_columns', static fn(): int => 3);

/**
 * Replace default WC sale badge with minimal editorial text meta.
 */
add_filter('woocommerce_sale_flash', static function (): string {
    return '<span class="ed-shop-sale-meta ed-meta">' . esc_html__('Giảm giá', 'laca') . '</span>';
});

/**
 * Replace WooCommerce main content wrappers and remove sidebar + duplicate breadcrumb.
 */
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

add_action('woocommerce_before_main_content', static function (): void {
    $is_archive = is_shop() || is_product_taxonomy();
    if ($is_archive) {
        echo '<div class="ed-shop-page ed-shop-archive" data-ed-swap="archive">';
    } else {
        echo '<div class="ed-shop-page ed-shop-single">';
    }
}, 10);

add_action('woocommerce_after_main_content', static function (): void {
    $is_archive = is_shop() || is_product_taxonomy();
    if ($is_archive) {
        echo '</div></div>'; // close .ed-wrap + .ed-shop-catalog section opened before loop
    }
    echo '</div>'; // close .ed-shop-page

    if ($is_archive) {
        echo '<div class="screen-reader-text" aria-live="polite" data-ed-nav-live'
            . ' data-loading-text="' . esc_attr__('Đang tải…', 'laca') . '"'
            . ' data-loaded-text="' . esc_attr__('Đã hiển thị: %s', 'laca') . '"'
            . ' data-error-text="' . esc_attr__('Không tải được, đang mở lại trang…', 'laca') . '"></div>';
    }
}, 10);

/**
 * Editorial Shop / Category Archive Header + Product Category Filter Chips (instant-nav).
 */
remove_action('woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10);

add_action('woocommerce_shop_loop_header', static function (): void {
    $is_tax       = is_product_category() || is_product_tag();
    $current_term = $is_tax ? get_queried_object() : null;
    $is_term_obj  = ($current_term instanceof \WP_Term);

    $title = $is_term_obj
        ? (string) $current_term->name
        : __('Cửa hàng', 'laca');

    $lead = $is_term_obj
        ? trim(wp_strip_all_tags((string) $current_term->description))
        : __('Theme WordPress, bộ block và vài món đồ mang theo trên đường.', 'laca');

    $shop_url = (string) wc_get_page_permalink('shop');
    $terms    = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => 0,
    ]);
    if (!is_array($terms)) {
        $terms = [];
    }

    echo render_block([
        'blockName'    => 'lacadev/page-intro-block',
        'attrs'        => [
            'variant'        => 'default',
            'showBreadcrumb' => true,
            'title'          => $title,
            'lead'           => $lead,
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);

    if (!empty($terms)) :
        ?>
        <section class="ed-archive-toolbar ed-shop-toolbar">
            <div class="ed-wrap">
                <div class="ed-archive-toolbar__inner">
                    <nav class="ed-archive-toolbar__chips" aria-label="<?php esc_attr_e('Lọc sản phẩm theo danh mục', 'laca'); ?>">
                        <?php if ($shop_url !== '') :
                            $all_active = !$is_term_obj;
                        ?>
                            <a
                                class="ed-chip<?php echo $all_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($shop_url); ?>"
                                data-ed-nav="chip"
                                <?php echo $all_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php esc_html_e('Tất cả', 'laca'); ?>
                            </a>
                        <?php endif; ?>

                        <?php foreach ($terms as $term) :
                            if (!$term instanceof \WP_Term) {
                                continue;
                            }
                            $term_link = get_term_link($term);
                            if (is_wp_error($term_link)) {
                                continue;
                            }
                            $term_active = $is_term_obj && ((int) $current_term->term_id === (int) $term->term_id);
                        ?>
                            <a
                                class="ed-chip<?php echo $term_active ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($term_link); ?>"
                                data-ed-nav="chip"
                                <?php echo $term_active ? 'aria-current="page"' : ''; ?>
                            >
                                <?php echo esc_html($term->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>
        </section>
        <?php
    endif;

    // Open catalog section + .ed-wrap (closed in woocommerce_after_main_content)
    echo '<div class="ed-section ed-shop-catalog"><div class="ed-wrap">';
}, 10);

/**
 * Wrap result count & catalog ordering in an editorial controls bar.
 */
add_action('woocommerce_before_shop_loop', static function (): void {
    echo '<div class="ed-shop-controls">';
}, 15);

add_action('woocommerce_before_shop_loop', static function (): void {
    echo '</div>';
}, 35);

/**
 * Customize product loop card structure (no Add to Cart button, no star rating, no badge overlay).
 */
remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);

add_action('woocommerce_before_shop_loop_item_title', static function (): void {
    echo '<div class="ed-media ed-media--1x1 ed-shop-card__media">';
}, 8);

add_action('woocommerce_before_shop_loop_item_title', static function (): void {
    echo '</div>';
}, 12);

add_action('woocommerce_shop_loop_item_title', static function (): void {
    global $product;
    echo '<div class="ed-shop-card__body">';

    if (!$product instanceof \WC_Product) {
        return;
    }

    $cat_names = [];
    $terms     = get_the_terms($product->get_id(), 'product_cat');
    if (is_array($terms)) {
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term) {
                $cat_names[] = $term->name;
            }
        }
    }

    $status_label = '';
    if (!$product->is_in_stock()) {
        $status_label = __('Hết hàng', 'laca');
    } elseif ($product->is_on_sale()) {
        $status_label = __('Giảm giá', 'laca');
    }

    $meta_parts = array_filter([
        implode(', ', $cat_names),
        $status_label,
    ], static fn($v) => $v !== '');

    if (!empty($meta_parts)) {
        echo '<div class="ed-shop-card__meta ed-meta">' . esc_html(implode(' | ', $meta_parts)) . '</div>';
    }
}, 5);

add_action('woocommerce_after_shop_loop_item_title', static function (): void {
    echo '</div>';
}, 20);

/**
 * Editorial pagination on shop archive (uses laca_ed_pagination with data-ed-nav="page").
 */
remove_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);

add_action('woocommerce_after_shop_loop', static function (): void {
    global $wp_query;
    if (function_exists('laca_ed_pagination') && $wp_query instanceof \WP_Query) {
        $paged = max(1, (int) get_query_var('paged'));
        echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
    }
}, 10);

/**
 * Editorial empty state for shop archive / product category.
 */
remove_action('woocommerce_no_products_found', 'wc_no_products_found', 10);

add_action('woocommerce_no_products_found', static function (): void {
    $shop_url = (string) wc_get_page_permalink('shop');
    echo '<div class="ed-shop-empty">';
    echo '<p class="ed-shop-empty__text">' . esc_html__('Chưa có sản phẩm nào trong mục này.', 'laca') . '</p>';
    if ($shop_url !== '') {
        echo '<a class="ed-link" href="' . esc_url($shop_url) . '" data-ed-nav="chip">' . esc_html__('Xem toàn bộ cửa hàng', 'laca') . '</a>';
    }
    echo '</div>';
}, 10);

/**
 * Single Product Page Layout & Editorial Sections.
 */
remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);

add_action('woocommerce_before_single_product', static function (): void {
    echo '<div class="ed-wrap">';
}, 5);

add_action('woocommerce_after_single_product', static function (): void {
    echo '</div>';
}, 99);

add_action('woocommerce_before_single_product_summary', static function (): void {
    echo '<div class="ed-single-product__grid">';
}, 5);

add_action('woocommerce_after_single_product_summary', static function (): void {
    echo '</div>'; // close .ed-single-product__grid
}, 1);

add_action('woocommerce_single_product_summary', static function (): void {
    global $product;

    if (function_exists('laca_seo_get_breadcrumbs')) {
        $bc = trim((string) laca_seo_get_breadcrumbs(['separator' => '/']));
        if ($bc !== '') {
            echo '<div class="ed-single-product__bc ed-meta">' . wp_kses_post($bc) . '</div>';
        }
    }

    if ($product instanceof \WC_Product) {
        $status = '';
        if (!$product->is_in_stock()) {
            $status = __('Hết hàng', 'laca');
        } elseif ($product->is_on_sale()) {
            $status = __('Giảm giá', 'laca');
        }
        if ($status !== '') {
            echo '<p class="ed-single-product__status ed-meta">' . esc_html($status) . '</p>';
        }
    }
}, 1);

add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if ($product instanceof \WC_Product && ($product->is_virtual() || $product->is_downloadable())) {
        echo '<p class="ed-single-product__digital ed-meta">'
            . esc_html__('Sản phẩm số — nhận file sau khi thanh toán', 'laca')
            . '</p>';
    }
}, 35);

/**
 * Quantity input − / + buttons (44px touch target, aria-label).
 */
add_action('woocommerce_before_quantity_input_field', static function (): void {
    echo '<button type="button" class="ed-qty-btn ed-qty-btn--minus" data-ed-qty="minus" aria-label="'
        . esc_attr__('Giảm số lượng', 'laca')
        . '">−</button>';
});

add_action('woocommerce_after_quantity_input_field', static function (): void {
    echo '<button type="button" class="ed-qty-btn ed-qty-btn--plus" data-ed-qty="plus" aria-label="'
        . esc_attr__('Tăng số lượng', 'laca')
        . '">+</button>';
});

/**
 * Stacked sections replacing WooCommerce tabs: Mô tả, Thông tin thêm, Đánh giá.
 */
add_action('woocommerce_after_single_product_summary', static function (): void {
    global $product, $post;
    if (!$product instanceof \WC_Product) {
        return;
    }

    echo '<div class="ed-single-product__sections">';

    // 1. Mô tả (qua filter the_content chuẩn để giữ oEmbed, iframe, srcset và lazy-load)
    $raw_content = ($post instanceof \WP_Post) ? trim((string) $post->post_content) : '';
    if ($raw_content !== '') {
        $rendered_desc = apply_filters('the_content', $post->post_content);
        $rendered_desc = str_replace(']]>', ']]&gt;', (string) $rendered_desc);
        echo '<section class="ed-single-product__section">';
        echo '<div class="ed-section-head"><h2 class="ed-h2">' . esc_html__('Mô tả', 'laca') . '</h2></div>';
        echo '<div class="ed-single-product__content ed-prose">';
        echo $rendered_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered via core the_content filter
        echo '</div>';
        echo '</section>';
    }

    // 2. Thông tin thêm (chỉ hiện khi có thuộc tính / kích thước / trọng lượng)
    if ($product->has_attributes() || $product->has_weight() || $product->has_dimensions()) {
        echo '<section class="ed-single-product__section">';
        echo '<div class="ed-section-head"><h2 class="ed-h2">' . esc_html__('Thông tin thêm', 'laca') . '</h2></div>';
        echo '<div class="ed-single-product__attributes">';
        wc_display_product_attributes($product);
        echo '</div>';
        echo '</section>';
    }

    // 3. Đánh giá (chỉ hiện khi bật review)
    if (comments_open()) {
        echo '<section class="ed-single-product__section ed-single-product__reviews">';
        echo '<div class="ed-section-head"><h2 class="ed-h2">' . esc_html__('Đánh giá', 'laca') . '</h2></div>';
        comments_template();
        echo '</section>';
    }

    echo '</div>';
}, 10);

/**
 * Related products: 4 columns, 4 items, localized heading.
 */
add_filter('woocommerce_output_related_products_args', static function (array $args): array {
    $args['posts_per_page'] = 4;
    $args['columns']        = 4;
    return $args;
});

add_filter('woocommerce_product_related_products_heading', static fn(): string => __('Sản phẩm liên quan', 'laca'));

/**
 * Header Cart Icon Markup + AJAX Fragments (2.B.7).
 */
function laca_ed_header_cart_markup(): string
{
    if (!class_exists('WooCommerce') || !function_exists('WC') || laca_wc_is_coming_soon_for_visitor()) {
        return '';
    }

    $cart_url = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : '';
    if ($cart_url === '') {
        return '';
    }

    $count = (WC()->cart instanceof \WC_Cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
    /* translators: %d: number of items in shopping cart */
    $aria_label  = sprintf(_n('Giỏ hàng (%d sản phẩm)', 'Giỏ hàng (%d sản phẩm)', $count, 'laca'), $count);
    $empty_label = sprintf(_n('Giỏ hàng (%d sản phẩm)', 'Giỏ hàng (%d sản phẩm)', 0, 'laca'), 0);

    $html  = '<a href="' . esc_url($cart_url) . '" class="header__cart" aria-label="' . esc_attr($aria_label) . '" data-empty-label="' . esc_attr($empty_label) . '" data-wc-ajax-fragments="' . esc_url(home_url('/?wc-ajax=get_refreshed_fragments')) . '">';
    $html .= '<svg class="header__cart-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true" focusable="false">';
    $html .= '<path d="M6 7h12l1 13H5L6 7z"></path>';
    $html .= '<path d="M9 7V6a3 3 0 0 1 6 0v1"></path>';
    $html .= '</svg>';
    $html .= '<span class="header__cart-count" aria-hidden="true">' . esc_html((string) $count) . '</span>';
    $html .= '</a>';

    return $html;
}

add_filter('woocommerce_add_to_cart_fragments', static function (array $fragments): array {
    $markup = laca_ed_header_cart_markup();
    if ($markup !== '') {
        $fragments['a.header__cart'] = $markup;
    }
    return $fragments;
});
