<?php
/**
 * Tinh chỉnh giao diện WordPress Admin theo chuẩn LacaDev.
 * 
 * - Đổi logo thanh admin bar sang branding LacaDev
 * - Đổi text chân trang (footer) admin
 * - Ẩn menu không dùng (comments...)
 * 
 * @package LacaDev
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ẩn các menu thừa không cần thiết cho workflow LacaDev.
 */
add_action('admin_menu', function () {
    // Ẩn Comments (thường không dùng)
    remove_menu_page('edit-comments.php');
}, 999);

/**
 * Admin bar: ẩn WP logo (nhận diện site dùng node `site-name`, không gắn logo tác giả).
 */
add_action('admin_bar_menu', function (\WP_Admin_Bar $wp_admin_bar) {
    // Ẩn nút WP logo
    $wp_admin_bar->remove_node('wp-logo');
}, 1);

/**
 * Text chân trang bên phải: ẩn phiên bản WP core, chỉ hiện "WordPress + phiên bản".
 */
add_filter('update_footer', function () {
    return sprintf(
        /* translators: %s: WordPress version */
        __('Phiên bản %s', 'laca'),
        esc_html(get_bloginfo('version'))
    );
}, 11);
