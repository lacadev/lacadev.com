<?php

/**
 * Carbon Fields Helper Functions
 *
 * @package WPEmergeTheme
 */

/**
 * Bootstrap Carbon Fields container definitions.
 */
function app_bootstrap_carbon_fields_register_fields() {
    // Chỉ nạp theme-options của lacadev-client-child khi site thực sự đang chạy child theme này.
    // Tránh hub (theme lacadev) nạp nhầm Theme Options của child mẫu nằm cùng thư mục themes/.
    $child_theme_options = get_theme_root() . '/lacadev-client-child/theme/setup/theme-options.php';
    if (
        in_array(get_stylesheet(), ['lacadev-client-child', 'lacadev-client-child/theme'], true)
        && file_exists($child_theme_options)
    ) {
        include_once $child_theme_options;
    } else {
        $theme_options = locate_template('theme/setup/theme-options.php');
        if ($theme_options) {
            include_once $theme_options;
        } else {
            $parent_theme_options = APP_APP_SETUP_DIR . 'theme-options.php';
            if (file_exists($parent_theme_options)) {
                include_once $parent_theme_options;
            }
        }
    }

    if (file_exists(APP_APP_SETUP_DIR . 'category_meta.php')) {
        include_once APP_APP_SETUP_DIR . 'category_meta.php';
    }

    if (file_exists(APP_APP_SETUP_DIR . 'series_meta.php')) {
        include_once APP_APP_SETUP_DIR . 'series_meta.php';
    }

    if (file_exists(APP_APP_SETUP_DIR . 'contact_page_meta.php')) {
        include_once APP_APP_SETUP_DIR . 'contact_page_meta.php';
    }

    if (file_exists(APP_APP_SETUP_DIR . 'post_trip_meta.php')) {
        include_once APP_APP_SETUP_DIR . 'post_trip_meta.php';
    }

    // `_series_order` is now registered via `register_post_meta` + Gutenberg sidebar panel
    // (`resources/scripts/editor/series-order-panel.js`) to avoid classic metabox overwrites.

    if (file_exists(APP_APP_SETUP_DIR . 'post_service_cta_meta.php')) {
        include_once APP_APP_SETUP_DIR . 'post_service_cta_meta.php';
    }
}

/**
 * Get a theme option with a default value.
 *
 * @param  string $name
 * @param  mixed  $default
 * @return mixed
 */
function app_get_theme_option( $name, $default = null ) {
    if ( function_exists( 'laca_theme_option' ) ) {
        $value = laca_theme_option( $name, $default );
        if ( ! empty( $value ) || is_null( $default ) ) {
            return $value;
        }
        return $default;
    }

    $value = function_exists( 'carbon_get_theme_option' ) ? carbon_get_theme_option( $name ) : null;

    if ( empty( $value ) && ! is_null( $default ) ) {
        return $default;
    }

    return $value;
}
