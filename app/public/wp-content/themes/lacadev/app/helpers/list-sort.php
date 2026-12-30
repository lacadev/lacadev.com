<?php
/**
 * Admin List Drag-and-Drop Sorting for Sortable CPTs (`service`, `case_study`) — HUB-ORDER-SERIES-60.
 *
 * - Default admin list order: `menu_order ASC, title ASC` (when no `orderby` query param is set).
 * - Adds narrow drag handle column (`⋮⋮`) and numeric "Thứ tự" column.
 * - Automatically disables drag handle and displays a subtle hint when filtering, searching,
 *   sorting by another column, viewing a specific post_status subset, or viewing page > 1.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_sortable_post_types')) {
    /**
     * Post types enabled for admin drag-and-drop `menu_order` sorting.
     *
     * @return string[]
     */
    function laca_sortable_post_types(): array
    {
        $types = apply_filters('laca_sortable_post_types', ['service', 'case_study']);
        if (!is_array($types)) {
            return ['service', 'case_study'];
        }
        return array_values(array_unique(array_filter(array_map('sanitize_key', $types))));
    }
}

if (!function_exists('laca_list_sort_is_filtering')) {
    /**
     * Determine whether the current `edit.php` request is filtered, searched, paginated past page 1,
     * or sorted by a column other than `menu_order`.
     */
    function laca_list_sort_is_filtering(): bool
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only WP list table query state
        if (!empty($_GET['s'])) {
            return true;
        }
        if (!empty($_GET['orderby'])) {
            $orderby = sanitize_key((string) wp_unslash($_GET['orderby']));
            if ($orderby !== '' && $orderby !== 'menu_order') {
                return true;
            }
        }
        if (!empty($_GET['post_status'])) {
            $status = sanitize_key((string) wp_unslash($_GET['post_status']));
            if ($status !== '' && $status !== 'all') {
                return true;
            }
        }
        if (!empty($_GET['m']) && (int) $_GET['m'] > 0) {
            return true;
        }
        if (!empty($_GET['cat']) && (int) $_GET['cat'] > 0) {
            return true;
        }
        if (!empty($_GET['author']) && (int) $_GET['author'] > 0) {
            return true;
        }
        if (!empty($_GET['paged']) && absint($_GET['paged']) > 1) {
            return true;
        }
        // Check active taxonomy filters on the current post type
        $pt = !empty($_GET['post_type']) ? sanitize_key((string) wp_unslash($_GET['post_type'])) : '';
        if ($pt !== '' && post_type_exists($pt)) {
            $taxes = get_object_taxonomies($pt, 'objects');
            if (is_array($taxes)) {
                foreach ($taxes as $tax_name => $tax_obj) {
                    if ($tax_name === 'language' || $tax_name === 'post_translations') {
                        continue;
                    }
                    $qvar = !empty($tax_obj->query_var) ? (string) $tax_obj->query_var : $tax_name;
                    if (!empty($_GET[$qvar]) && (string) $_GET[$qvar] !== '0') {
                        return true;
                    }
                }
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return false;
    }
}

if (!function_exists('laca_list_sort_can_sort_screen')) {
    /**
     * Check whether the given WP_Screen is an eligible `edit.php` table for drag-and-drop sorting.
     */
    function laca_list_sort_can_sort_screen(?\WP_Screen $screen = null): bool
    {
        if (!$screen instanceof \WP_Screen && function_exists('get_current_screen')) {
            $screen = get_current_screen();
        }
        if (!$screen instanceof \WP_Screen || $screen->base !== 'edit') {
            return false;
        }
        $pt = (string) $screen->post_type;
        if ($pt === '' || !in_array($pt, laca_sortable_post_types(), true)) {
            return false;
        }
        $pt_obj = get_post_type_object($pt);
        if (!$pt_obj instanceof \WP_Post_Type || empty($pt_obj->cap->edit_posts) || !current_user_can($pt_obj->cap->edit_posts)) {
            return false;
        }
        return !laca_list_sort_is_filtering();
    }
}

/**
 * Default admin list ordering: `menu_order ASC, title ASC` for sortable post types.
 */
add_action('pre_get_posts', static function (\WP_Query $query): void {
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    global $pagenow;
    if ($pagenow !== 'edit.php') {
        return;
    }

    $pt = $query->get('post_type');
    if (!is_string($pt) || !in_array($pt, laca_sortable_post_types(), true)) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list table sort param
    if (!empty($_GET['orderby'])) {
        return;
    }

    $query->set('orderby', [
        'menu_order' => 'ASC',
        'title'      => 'ASC',
    ]);
}, 20);

/**
 * Register drag handle & "Thứ tự" columns on sortable post types.
 */
add_action('admin_init', static function (): void {
    foreach (laca_sortable_post_types() as $pt) {
        add_filter("manage_{$pt}_posts_columns", static function (array $columns): array {
            $can_sort = !laca_list_sort_is_filtering();
            $out      = [];

            if (isset($columns['cb'])) {
                $out['cb'] = $columns['cb'];
                unset($columns['cb']);
            }

            // Replace inline-editor's static `laca_menu_order` column with our live-synced `laca_sort_order` column
            unset($columns['laca_menu_order']);

            if ($can_sort) {
                $out['laca_sort_handle'] = '<span class="screen-reader-text">' . esc_html__('Sắp xếp', 'laca') . '</span><span aria-hidden="true">⋮⋮</span>';
            }

            foreach ($columns as $key => $label) {
                $out[$key] = $label;
                if ($key === 'title') {
                    $out['laca_sort_order'] = __('Thứ tự', 'laca');
                }
            }

            if (!isset($out['laca_sort_order'])) {
                $out['laca_sort_order'] = __('Thứ tự', 'laca');
            }

            return $out;
        }, 10010);

        add_action("manage_{$pt}_posts_custom_column", static function (string $column, int $post_id): void {
            if ($column === 'laca_sort_handle') {
                if (!current_user_can('edit_post', $post_id)) {
                    echo '<span class="laca-sort-handle laca-sort-handle--disabled" aria-hidden="true">—</span>';
                    return;
                }
                printf(
                    '<button type="button" class="laca-sort-handle" data-post-id="%1$d" aria-label="%2$s" title="%3$s"><span aria-hidden="true">⋮⋮</span></button>',
                    (int) $post_id,
                    esc_attr__('Kéo để sắp xếp (hoặc bấm Alt + mũi tên lên/xuống)', 'laca'),
                    esc_attr__('Kéo để sắp xếp (Alt+↑/↓)', 'laca')
                );
                return;
            }

            if ($column === 'laca_sort_order') {
                $order = (int) get_post_field('menu_order', $post_id);
                printf(
                    '<span class="laca-sort-order-val" data-post-id="%1$d">%2$d</span>',
                    (int) $post_id,
                    $order
                );
            }
        }, 10, 2);
    }
});

/**
 * Print live status region (or "clear filters" hint) above sortable CPT tables.
 */
add_action('manage_posts_extra_tablenav', static function (string $which): void {
    if ($which !== 'top') {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen instanceof \WP_Screen || $screen->base !== 'edit') {
        return;
    }

    $pt = (string) $screen->post_type;
    if ($pt === '' || !in_array($pt, laca_sortable_post_types(), true)) {
        return;
    }

    if (laca_list_sort_is_filtering()) {
        echo '<div class="alignleft actions laca-sort-bar"><span class="laca-sort-hint">'
            . esc_html__('Bỏ lọc để kéo-thả sắp xếp', 'laca')
            . '</span></div>';
    } else {
        echo '<div class="alignleft actions laca-sort-bar"><span class="laca-sort-status" role="status" aria-live="polite" data-laca-sort-status></span></div>';
    }
}, 20);
