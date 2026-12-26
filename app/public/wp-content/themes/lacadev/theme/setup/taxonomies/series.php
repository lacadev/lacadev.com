<?php
/**
 * Custom Taxonomy: Post Series (`series`) — HUB-32.
 *
 * Non-hierarchical taxonomy for grouping long-form `post` articles into ordered reading series.
 * Supports Gutenberg REST API (`show_in_rest => true`) and Polylang multilingual taxonomy sync.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', static function (): void {
    register_taxonomy('series', ['post'], [
        'labels'            => [
            'name'                       => __('Chuỗi bài', 'laca'),
            'singular_name'              => __('Chuỗi bài', 'laca'),
            'search_items'               => __('Tìm chuỗi bài', 'laca'),
            'popular_items'              => __('Chuỗi bài phổ biến', 'laca'),
            'all_items'                  => __('Tất cả chuỗi bài', 'laca'),
            'edit_item'                  => __('Sửa chuỗi bài', 'laca'),
            'update_item'                => __('Cập nhật chuỗi bài', 'laca'),
            'add_new_item'               => __('Thêm chuỗi bài mới', 'laca'),
            'new_item_name'              => __('Tên chuỗi bài mới', 'laca'),
            'separate_items_with_commas' => __('Phân tách chuỗi bài bằng dấu phẩy', 'laca'),
            'add_or_remove_items'        => __('Thêm hoặc gỡ chuỗi bài', 'laca'),
            'choose_from_most_used'      => __('Chọn từ chuỗi bài dùng nhiều', 'laca'),
            'not_found'                  => __('Không tìm thấy chuỗi bài nào.', 'laca'),
            'menu_name'                  => __('Chuỗi bài', 'laca'),
        ],
        'public'            => true,
        'hierarchical'      => false,
        'show_ui'           => true,
        'show_in_menu'      => true,
        'show_in_nav_menus' => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => [
            'slug'       => 'series',
            'with_front' => false,
        ],
    ]);
}, 10);

add_filter('pll_get_taxonomies', static function (array $taxonomies): array {
    $taxonomies['series'] = 'series';
    return $taxonomies;
}, 10, 1);
