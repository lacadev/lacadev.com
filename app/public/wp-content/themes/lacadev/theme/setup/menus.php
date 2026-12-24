<?php
/**
 * Register menu locations.
 *
 * @link https://developer.wordpress.org/reference/functions/register_nav_menus/
 *
 * @hook    after_setup_theme
 * @package WPEmergeTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Carbon_Fields\Container;
use Carbon_Fields\Field;

register_nav_menus(
[
		'main-menu' => __( 'Main Menu', 'laca' ),
    'footer-menu' => __( 'Footer Menu', 'laca' ),
	]
);

/**
 * Create custom menu metaz
 */
Container::make('nav_menu_item', __('Cài dặt mở rộng'))
  ->add_fields([
      Field::make('html', 'menu_item_extra_info', '')
          ->set_html(
              '<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0">'
              . '<p style="margin:0 0 8px;font-weight:600;color:#0369a1">🔧 Tuỳ chọn hiển thị mục menu</p>'
              . '<p style="margin:0;font-size:13px;color:#374151">Đây là tuỳ chọn hiển thị thêm cho riêng mục menu này (ví dụ: ảnh minh hoạ đi kèm). '
              . 'Tải ảnh lên rồi bấm <strong>Lưu Menu</strong> để áp dụng.</p>'
              . '</div>'
          ),
      Field::make('image', 'menu_img', __('Menu image', 'laca')),
  ]);

/**
 * Remove menu item IDs and simplify classes globally
 */
add_filter('nav_menu_item_id', '__return_empty_string');

/**
 * Clean up default classes and mark active state (including ancestor categories
 * for both taxonomy menu items and custom-link category menus).
 */
add_filter('nav_menu_css_class', function ($classes, $item, $args, $depth) {
    if (!is_array($classes)) {
        return $classes;
    }

    $is_active = !empty(array_intersect($classes, [
        'actived-menu',
        'current-menu-item',
        'current-menu-parent',
        'current-menu-ancestor',
        'current-category-parent',
        'current-category-ancestor',
        'current_page_item',
        'current_page_parent',
        'current_page_ancestor',
    ]));

    // Custom links pointing to a parent/ancestor category term (e.g. /category/hanh-trinh/)
    // do not receive `current-category-ancestor` from WP core; match exact ancestor term paths.
    if (!$is_active && is_object($item) && !empty($item->url) && (is_category() || is_tax())) {
        static $ancestor_paths_cache = [];
        $queried = get_queried_object();
        if ($queried instanceof \WP_Term) {
            $cache_key = $queried->taxonomy . ':' . (int) $queried->term_id;
            if (!isset($ancestor_paths_cache[$cache_key])) {
                $paths    = [];
                $term_ids = array_merge([(int) $queried->term_id], get_ancestors((int) $queried->term_id, $queried->taxonomy, 'taxonomy'));
                foreach ($term_ids as $tid) {
                    $link = get_term_link((int) $tid, $queried->taxonomy);
                    if (!is_wp_error($link) && is_string($link)) {
                        $path = untrailingslashit((string) wp_parse_url($link, PHP_URL_PATH));
                        if ($path !== '') {
                            $paths[$path] = true;
                        }
                    }
                }
                $ancestor_paths_cache[$cache_key] = $paths;
            }

            if (!empty($ancestor_paths_cache[$cache_key])) {
                $item_path = untrailingslashit((string) wp_parse_url((string) $item->url, PHP_URL_PATH));
                if ($item_path !== '' && isset($ancestor_paths_cache[$cache_key][$item_path])) {
                    $is_active = true;
                }
            }
        }
    }

    $result = [];

    if ($is_active) {
        $result[] = 'actived-menu';
    }

    if (in_array('menu-item-has-children', $classes, true)) {
        $result[] = 'menu-item-has-children';
    }

    if (in_array('menu-item-soon', $classes, true)) {
        $result[] = 'menu-item-soon';
    }

    return $result;
}, 10, 4);
