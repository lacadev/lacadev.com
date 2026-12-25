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
 * Check whether a nav menu item points to the Posts page (`page_for_posts`)
 * or any of its Polylang translations.
 *
 * @param mixed $item Nav menu item object.
 */
function laca_menu_item_is_posts_page($item): bool
{
    if (!is_object($item) || ($item->object ?? '') !== 'page') {
        return false;
    }

    $item_id = (int) ($item->object_id ?? 0);
    if ($item_id <= 0) {
        return false;
    }

    $posts_page_id = (int) get_option('page_for_posts');
    if ($posts_page_id <= 0) {
        return false;
    }

    if ($item_id === $posts_page_id) {
        return true;
    }

    if (function_exists('pll_get_post_translations')) {
        $translations = pll_get_post_translations($posts_page_id);
        if (is_array($translations) && in_array($item_id, array_map('intval', $translations), true)) {
            return true;
        }
    } elseif (function_exists('pll_get_post')) {
        $translated = (int) pll_get_post($posts_page_id);
        if ($translated > 0 && $item_id === $translated) {
            return true;
        }
    }

    return false;
}

/**
 * Check whether the current main query is a blog/post context.
 */
function laca_is_blog_context(): bool
{
    return is_home() || is_singular('post') || is_category() || is_tag() || is_author() || is_date();
}

/**
 * Clean up default classes and mark active state (including ancestor categories
 * for both taxonomy menu items and custom-link category menus).
 */
add_filter('nav_menu_css_class', function ($classes, $item, $args, $depth) {
    if (!is_array($classes)) {
        return $classes;
    }

    if (laca_menu_item_is_posts_page($item)) {
        // WordPress core adds `current_page_parent` to the Posts page on CPT
        // archives/singles; only mark it active in genuine blog contexts.
        $is_active = laca_is_blog_context();
    } else {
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
