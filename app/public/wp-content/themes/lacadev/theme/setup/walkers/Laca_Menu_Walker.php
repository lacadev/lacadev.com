<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom menu walker to simplify HTML output and class handling.
 *
 * @since 0.1
 */
class Laca_Menu_Walker extends Walker_Nav_Menu
{
    /**
     * Submenu ID generated in start_el() for the next start_lvl() call.
     */
    private string $pending_submenu_id = '';

    /**
     * Custom method to add a button before the menu
     * This will be called from the walker_nav_menu_start_el filter
     *
     * @param string   $output The menu HTML output
     * @param array    $args   Menu arguments
     * @return string Modified menu HTML
     */
    public static function add_menu_button($output, $args)
    {
        if (is_object($args) && isset($args->menu_class) && $args->menu_class === 'main-menu' && !isset($args->button_added)) {
            // Set a flag to prevent adding the button multiple times
            $args->button_added = true;
            return '<button class="act-menu">menu</button>' . $output;
        }
        return $output;
    }

    /**
     * {@inheritdoc}
     */
    function start_lvl(&$output, $depth = 0, $args = [])
    {
        $id_attr = $this->pending_submenu_id !== ''
            ? ' id="' . esc_attr($this->pending_submenu_id) . '"'
            : '';
        $this->pending_submenu_id = '';

        $output .= '<ul class="sub-menu"' . $id_attr . '>';
    }

    /**
     * {@inheritdoc}
     */
    function end_lvl(&$output, $depth = 0, $args = [])
    {
        $output .= '</ul>';
    }

    /**
     * {@inheritdoc}
     */
    function start_el(&$output, $item, $depth = 0, $args = [], $id = 0)
    {
        $classes = empty($item->classes) ? [] : (array)$item->classes;
        $classes = (array) apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth);

        // Chỉ giữ lại class cần thiết cho trạng thái active/children và nhãn editorial.
        $allowed_classes = [
            'actived-menu',
            'current-menu-item',
            'current-menu-parent',
            'current-menu-ancestor',
            'current-category-parent',
            'current-category-ancestor',
            'current_page_item',
            'current_page_parent',
            'current_page_ancestor',
            'menu-item-has-children',
            'menu-item-soon',
        ];

        $new_classes = array_values(array_intersect($classes, $allowed_classes));

        // Gom mọi trạng thái current* về 1 class hiển thị chung.
        $active_markers = [
            'actived-menu',
            'current-menu-item',
            'current-menu-parent',
            'current-menu-ancestor',
            'current-category-parent',
            'current-category-ancestor',
            'current_page_item',
            'current_page_parent',
            'current_page_ancestor',
        ];
        if (!empty(array_intersect($new_classes, $active_markers))) {
            $new_classes[] = 'actived-menu';
        }

        // Final output keeps only actived state, children state, and editorial badge marker.
        $new_classes = array_values(array_intersect($new_classes, [
            'actived-menu',
            'has-children',
            'menu-item-has-children',
            'menu-item-soon',
        ]));

        // Thêm class nếu có menu con
        $has_children = in_array('menu-item-has-children', $classes, true)
            || (is_object($args) && !empty($args->has_children))
            || $this->has_children;

        if ($has_children) {
            $new_classes[] = 'has-children';
            $new_classes[] = 'menu-item-has-children';
        }

        $is_overlay = is_object($args)
            && isset($args->menu_class)
            && $args->menu_class === 'header__overlay-menu-list';

        $submenu_id = '';
        if ($has_children) {
            $submenu_id = ($is_overlay ? 'mobile' : 'desktop') . '-submenu-' . absint($item->ID);
        }
        $this->pending_submenu_id = $submenu_id;

        // Tạo chuỗi class gọn gàng
        $class_names = join(' ', array_filter(array_unique($new_classes)));
        $class_names = $class_names ? ' class="menu-item ' . esc_attr($class_names) . '"' : ' class="menu-item"';

        $output .= '<li' . $class_names . '>';

        $attributes = !empty($item->attr_title) ? ' title="' . esc_attr($item->attr_title) . '"' : '';
        $attributes .= !empty($item->target) ? ' target="' . esc_attr($item->target) . '"' : '';
        $attributes .= !empty($item->xfn) ? ' rel="' . esc_attr($item->xfn) . '"' : '';
        $attributes .= !empty($item->url) ? ' href="' . esc_attr($item->url) . '"' : '';

        $before = (is_object($args) && isset($args->before)) ? $args->before : '';
        $link_before = (is_object($args) && isset($args->link_before)) ? $args->link_before : '';
        $link_after = (is_object($args) && isset($args->link_after)) ? $args->link_after : '';
        $after = (is_object($args) && isset($args->after)) ? $args->after : '';

        $rendered_title = (string) apply_filters('the_title', $item->title, $item->ID);

        $link_html = '<a' . $attributes . '>';
        // Hiển thị menu_img nếu có
        $menu_img_id = function_exists('carbon_get_nav_menu_item_meta') ? carbon_get_nav_menu_item_meta($item->ID, 'menu_img') : '';
        if ($menu_img_id) {
            $menu_img_url = wp_get_attachment_image_url($menu_img_id, 'thumbnail');
            if ($menu_img_url) {
                $link_html .= '<img src="' . esc_url($menu_img_url) . '" alt="' . esc_attr($item->title) . '" class="menu-img">';
            }
        }
        $link_html .= $link_before . $rendered_title . $link_after;
        if (in_array('menu-item-soon', $classes, true)) {
            $link_html .= ' <span class="menu-item-soon__badge">' . esc_html__('sắp mở', 'laca') . '</span>';
        }
        $link_html .= '</a>';

        $item_output = $before;
        if ($is_overlay && $has_children && $submenu_id !== '') {
            $plain_title = trim(wp_strip_all_tags($rendered_title));
            /* translators: %s: menu item title */
            $label_expand = sprintf(__('Mở menu con %s', 'laca'), $plain_title);
            /* translators: %s: menu item title */
            $label_collapse = sprintf(__('Đóng menu con %s', 'laca'), $plain_title);

            $item_output .= '<div class="header__overlay-item-row">';
            $item_output .= $link_html;
            $item_output .= sprintf(
                '<button type="button" class="header__submenu-toggle" aria-expanded="false" aria-controls="%s" aria-label="%s" data-label-expand="%s" data-label-collapse="%s"><span class="header__submenu-toggle-icon" aria-hidden="true"></span></button>',
                esc_attr($submenu_id),
                esc_attr($label_expand),
                esc_attr($label_expand),
                esc_attr($label_collapse)
            );
            $item_output .= '</div>';
        } else {
            $item_output .= $link_html;
        }
        $item_output .= $after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }

    /**
     * {@inheritdoc}
     */
    function end_el(&$output, $item, $depth = 0, $args = [])
    {
        $output .= "</li>";
    }
}
