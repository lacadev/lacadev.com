<?php
/**
 * Child Theme Asset Enqueue
 *
 * Parent theme đã enqueue toàn bộ assets chính.
 * File này chỉ nạp CSS/JS riêng của child theme.
 *
 * @package LacaDevClientChild
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue child theme frontend assets.
 * Chạy SAU parent's app_action_theme_enqueue_assets() nhờ priority cao hơn.
 */
function child_enqueue_frontend_assets()
{
    $child_dir_uri = dirname(get_stylesheet_directory_uri());

    // CSS build từ resources/styles/child.scss → dist/styles/child.css
    $child_dist_css = CHILD_DIST_DIR . 'styles' . DIRECTORY_SEPARATOR . 'child.css';
    if (file_exists($child_dist_css)) {
        wp_enqueue_style(
            'child-dist-css',
            $child_dir_uri . '/dist/styles/child.css',
            ['theme-css-bundle'], // load sau parent CSS
            filemtime($child_dist_css)
        );
    }

    // JS build từ resources/scripts/theme/index.js → dist/child.js
    $child_dist_js = CHILD_DIST_DIR . 'child.js';
    if (file_exists($child_dist_js)) {
        wp_enqueue_script(
            'child-theme-js',
            $child_dir_uri . '/dist/child.js',
            ['theme-js-bundle'], // load sau parent JS
            filemtime($child_dist_js),
            true // in footer
        );
    }
}
add_action('wp_enqueue_scripts', 'child_enqueue_frontend_assets', 20); // priority 20 — sau parent (10)
