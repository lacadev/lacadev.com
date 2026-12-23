<?php

/**
 * Register custom taxonomies.
 *
 * @link https://developer.wordpress.org/reference/functions/register_taxonomy/
 *
 * @hook    init
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container;
use Carbon_Fields\Field\Field;

if (!defined('ABSPATH')) {
    exit;
}

// Custom hierarchical taxonomy (like categories).
// phpcs:disable

add_action('init', function () {
    register_taxonomy(
        'template_cat',
        array('template'),
        array(
            'labels'            => array(
                'name'              => __('Danh mục giao diện', 'laca'),
                'singular_name'     => __('Danh mục giao diện', 'laca'),
                'search_items'      => __('Tìm danh mục', 'laca'),
                'all_items'         => __('Tất cả danh mục', 'laca'),
                'parent_item'       => __('Danh mục cha', 'laca'),
                'parent_item_colon' => __('Danh mục cha:', 'laca'),
                'view_item'         => __('Xem danh mục', 'laca'),
                'edit_item'         => __('Sửa danh mục', 'laca'),
                'update_item'       => __('Cập nhật danh mục', 'laca'),
                'add_new_item'      => __('Thêm danh mục mới', 'laca'),
                'new_item_name'     => __('Tên danh mục mới', 'laca'),
                'menu_name'         => __('Danh mục giao diện', 'laca'),
            ),
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rest_base'         => 'template_cat',
            'rewrite'           => array('slug' => 'template-category'),
        )
    );
});

// phpcs:enable
