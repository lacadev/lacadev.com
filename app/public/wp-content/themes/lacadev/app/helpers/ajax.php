<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Filter Projects by Category (AJAX)
 */
add_action('wp_ajax_nopriv_laca_filter_projects', 'laca_ajax_filter_projects');
add_action('wp_ajax_laca_filter_projects', 'laca_ajax_filter_projects');

function laca_ajax_filter_projects() {
    $category_id        = isset($_POST['category']) ? absint($_POST['category']) : 0;
    $allowed_categories = isset($_POST['allowed_categories']) ? sanitize_text_field($_POST['allowed_categories']) : '';
    $order_by           = isset($_POST['order_by']) ? sanitize_text_field($_POST['order_by']) : 'date';
    $count_desktop      = isset($_POST['count_desktop']) ? absint($_POST['count_desktop']) : 6;
    $count_mobile       = isset($_POST['count_mobile']) ? absint($_POST['count_mobile']) : 4;
    
    $max_count = max($count_desktop, $count_mobile);

    $args = [
        'post_type'      => 'project',
        'post_status'    => 'publish',
        'posts_per_page' => $max_count,
    ];

    if ($order_by === 'rand') {
        $args['orderby'] = 'rand';
    } elseif ($order_by === 'hand_made') {
        $args['meta_key'] = '_is_real';
        $args['meta_value'] = 'yes';
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
    } else {
        $args['orderby'] = 'date';
        $args['order']   = 'DESC';
    }

    // Filter logic
    if ($category_id > 0) {
        // Specific tab selected
        $args['tax_query'] = [
            [
                'taxonomy' => 'project_cat',
                'field'    => 'term_id',
                'terms'    => $category_id,
            ],
        ];
    } elseif (!empty($allowed_categories)) {
        // "All" tab clicked, but restricted by block settings
        $cat_array = array_map('intval', explode(',', $allowed_categories));
        $args['tax_query'] = [
            [
                'taxonomy' => 'project_cat',
                'field'    => 'term_id',
                'terms'    => $cat_array,
            ],
        ];
    }

    $query = new WP_Query($args);
    $html  = '';

    if ($query->have_posts()) {
        $index = 0;
        while ($query->have_posts()) {
            $query->the_post();
            $index++;
            
            $quick_view_img_url = getPostMetaImageUrl( 'quick_view_img', get_the_ID(), null, null );
            
            // Fallback if the helper above doesn't work as expected for this specific field type
            if ( ! $quick_view_img_url ) {
                $quick_view_img_id = carbon_get_post_meta( get_the_ID(), 'quick_view_img' );
                if ( is_numeric( $quick_view_img_id ) ) {
                    $quick_view_img_url = wp_get_attachment_image_url( $quick_view_img_id, 'full' );
                } else {
                    $quick_view_img_url = $quick_view_img_id;
                }
            }
            
            $item_class = 'laca-project-block__item';
            if ($index > $count_mobile) $item_class .= ' hidden-on-mobile';
            if ($index > $count_desktop) $item_class .= ' hidden-on-desktop';

            ob_start();
            ?>
            <div class="<?php echo esc_attr($item_class); ?>">
                <a href="<?php the_permalink(); ?>" class="laca-project-block__card-link">
                    <div class="laca-project-block__image-wrap">
                        <?php if (function_exists('theResponsivePostThumbnail')) : ?>
                            <?php theResponsivePostThumbnail('large', ['alt' => esc_attr(get_the_title()), 'class' => 'laca-project-block__img']); ?>
                        <?php else : ?>
                            <?php the_post_thumbnail('large', ['class' => 'laca-project-block__img']); ?>
                        <?php endif; ?>
                        
                        <?php if ($quick_view_img_url) : ?>
                            <div class="laca-project-block__hover-img-wrap">
                                <img src="<?php echo esc_url($quick_view_img_url); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" class="laca-project-block__hover-img" loading="lazy">
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
            <?php
            $html .= ob_get_clean();
        }
        wp_reset_postdata();
    } else {
        $html = '<p>' . __('No projects found.', 'laca') . '</p>';
    }

    laca_send_json_success(['html' => $html]);
}

/**
 * Custom JSON response helpers with proper Vietnamese encoding
 */
function laca_send_json_success($data = null, $status_code = null) {
    $response = ['success' => true];
    if (isset($data)) {
        $response['data'] = $data;
    }
    
    status_header($status_code ?: 200);
    header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    wp_die('', '', ['response' => null]);
}

function laca_send_json_error($data = null, $status_code = null) {
    $response = ['success' => false];
    if (isset($data)) {
        $response['data'] = $data;
    }
    
    status_header($status_code ?: 400);
    header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    wp_die('', '', ['response' => null]);
}

/**
 * Get Real IP Address
 */
function lacadev_get_real_ip() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    return filter_var(trim($ip), FILTER_VALIDATE_IP) ?: 'unknown';
}

/**
 * Rate limiting helper for AJAX requests
 */
function lacadev_check_rate_limit($action_name, $limit = 20, $period = 60) {
    $ip = lacadev_get_real_ip();
    $transient_key = 'rate_limit_' . $action_name . '_' . md5($ip);
    $request_count = get_transient($transient_key);
    
    if ($request_count === false) {
        set_transient($transient_key, 1, $period);
        return true;
    }
    
    if ($request_count >= $limit) {
        wp_send_json_error([
            'message' => __('Quá nhiều requests. Vui lòng thử lại sau.', 'laca')
        ], 429);
        exit;
    }
    
    set_transient($transient_key, $request_count + 1, $period);
    return true;
}

/**
 * Improve search: ONLY search in title, accent-insensitive (Vietnamese support)
 */
function lacadev_improve_search_relevance($search, $wp_query) {
    global $wpdb;
    
    if (empty($wp_query->query_vars['s'])) {
        return $search;
    }
    
    $search_term = $wpdb->esc_like(trim($wp_query->query_vars['s']));
    
    // Search ONLY in post_title with accent-insensitive collation 
    // Secure query with $wpdb->prepare to prevent SQLi
    $search = $wpdb->prepare(" AND ({$wpdb->posts}.post_title COLLATE utf8mb4_unicode_ci LIKE %s)", '%' . $search_term . '%');
    
    return $search;
}

/**
 * AJAX Search Handler
 */
add_action('wp_ajax_nopriv_ajax_search', 'mms_ajax_search');
add_action('wp_ajax_ajax_search', 'mms_ajax_search');

function mms_ajax_search() {
    // Rate limiting: 20 requests per minute
    lacadev_check_rate_limit('ajax_search', 20, 60);
    
    // Thao tác chỉ đọc: hỗ trợ full-page cache (không chặn nếu HTML cache giữ nonce cũ)
    if (!empty($_REQUEST['nonce'])) {
        wp_verify_nonce((string) $_REQUEST['nonce'], 'theme_search_nonce');
    }

    // Get search query
    $search_query = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    
    // Add search relevance filter (title-only, accent-insensitive)
    add_filter('posts_search', 'lacadev_improve_search_relevance', 10, 2);
    
    $post_types = get_post_types(['public' => true]);
    unset($post_types['attachment']); // Remove standard attachment from search

    // 1 Query to Rule Them All
    $query = new WP_Query([
        'post_type'      => array_keys($post_types),
        'posts_per_page' => 10, // Giới hạn tổng record tránh overload
        's'              => $search_query,
        'post_status'    => 'publish',
        'no_found_rows'  => true, // Tăng cường hiệu năng, bỏ qua đếm SQL_CALC_FOUND_ROWS
        'orderby'        => 'date',
        'order'          => 'DESC'
    ]);

    // Bỏ filter sau khi đã query
    remove_filter('posts_search', 'lacadev_improve_search_relevance', 10);

    if (!$query->have_posts()) {
        $html = '<div class="search-results__empty">';
        $html .= '<p>Không tìm thấy kết quả nào cho "<strong>' . esc_html($search_query) . '</strong>"</p>';
        $html .= '</div>';
        echo $html;
        wp_die();
    }

    // Grouping records by post type using PHP (no extra queries)
    $grouped_results = [];
    foreach ($query->posts as $post) {
        $grouped_results[$post->post_type][] = $post;
    }

    $html = '';
    // Custom label ordering
    $preferred_order = ['product', 'post', 'page'];
    uksort($grouped_results, function ($a, $b) use ($preferred_order) {
        $pos_a = array_search($a, $preferred_order);
        $pos_b = array_search($b, $preferred_order);
        if ($pos_a !== false && $pos_b !== false) return $pos_a <=> $pos_b;
        if ($pos_a !== false) return -1;
        if ($pos_b !== false) return 1;
        return strcmp($a, $b);
    });

    // Render grouped views correctly
    foreach ($grouped_results as $type => $posts) {
        $post_type_obj = get_post_type_object($type);
        $type_label = $post_type_obj->labels->name ?? ucfirst($type);
        $html .= lacadev_render_search_section($type_label, $posts);
    }

    echo $html;
    wp_die();
}

/**
 * Html Partial cho mỗi section
 */
function lacadev_render_search_section($title, $posts) {
    ob_start();
    ?>
    <div class="search-results__section">
        <h3 class="search-results__title">
            <strong><?php echo esc_html($title); ?> liên quan</strong> 
            <span class="search-results__count">(<?php echo count($posts); ?> kết quả)</span>:
        </h3>
        <div class="search-results__list">
            <?php foreach ($posts as $p): ?>
                <a href="<?php echo esc_url(get_permalink($p->ID)); ?>" class="search-results__item">
                    <div class="search-results__image">
                        <?php echo getResponsivePostThumbnail($p->ID, 'mobile', ['alt' => get_the_title($p->ID)]); ?>
                    </div>
                    <div class="search-results__content">
                        <h4 class="search-results__item-title"><?php echo esc_html(get_the_title($p->ID)); ?></h4>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// =============================================================================
// AJAX HANDLERS - CUSTOM SORT, THUMBNAIL, CONTACT FORM, LOAD PAGE
// =============================================================================

if (!defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// AJAX: Update Custom Sort Order (HUB-ORDER-SERIES-60)
// -----------------------------------------------------------------------------
/**
 * Cập nhật thứ tự sắp xếp (`menu_order` = 1..n) cho các CPT được phép qua Ajax.
 *
 * Bảo mật:
 * - `check_ajax_referer` trước mọi thao tác.
 * - Whitelist `post_type` qua filter `laca_sortable_post_types`.
 * - Kiểm tra đúng `post_type` và `current_user_can('edit_post', $id)` cho TỪNG bài (fail-closed: sai 1 bài → 403, không ghi gì).
 * - Đồng bộ `menu_order` sang các bản dịch Polylang của từng bài.
 * - Xoá cache bài viết + cache `laca_cs_flush_cache()`.
 *
 * @action wp_ajax_update_custom_sort_order
 */
add_action('wp_ajax_update_custom_sort_order', 'updateCustomSortOrder');
function updateCustomSortOrder() {
    check_ajax_referer('laca_sort_posts', 'nonce');

    $post_type = isset($_POST['post_type']) ? sanitize_key((string) wp_unslash($_POST['post_type'])) : '';
    $allowed   = function_exists('laca_sortable_post_types')
        ? laca_sortable_post_types()
        : (array) apply_filters('laca_sortable_post_types', ['service', 'case_study']);

    if ($post_type === '' || !in_array($post_type, $allowed, true)) {
        wp_send_json_error(['message' => __('Loại nội dung này không hỗ trợ sắp xếp.', 'laca')], 403);
    }

    $raw_ids = isset($_POST['post_ids']) ? wp_unslash($_POST['post_ids']) : [];
    if (!is_array($raw_ids) || empty($raw_ids)) {
        wp_send_json_error(['message' => __('Thiếu danh sách bài cần sắp xếp.', 'laca')], 400);
    }

    if (count($raw_ids) > 200) {
        wp_send_json_error(['message' => __('Chỉ hỗ trợ sắp xếp tối đa 200 mục mỗi lần.', 'laca')], 400);
    }

    $post_ids = [];
    foreach ($raw_ids as $raw_id) {
        $id = absint($raw_id);
        if ($id <= 0 || isset($post_ids[$id])) {
            wp_send_json_error(['message' => __('Danh sách ID không hợp lệ.', 'laca')], 400);
        }
        $post_ids[$id] = $id;
    }
    $post_ids = array_values($post_ids);

    // Pre-validate EVERY post BEFORE touching the database (atomic all-or-nothing check)
    $validated = [];
    foreach ($post_ids as $id) {
        $post_obj = get_post($id);
        if (
            !$post_obj instanceof \WP_Post
            || $post_obj->post_type !== $post_type
            || !current_user_can('edit_post', $id)
        ) {
            wp_send_json_error(['message' => __('Bạn không có quyền sắp xếp một hoặc nhiều mục trong danh sách.', 'laca')], 403);
        }
        $validated[] = $post_obj;
    }

    global $wpdb;
    $updated = 0;

    foreach ($validated as $idx => $post_obj) {
        $new_order = $idx + 1;
        $target_ids = [(int) $post_obj->ID];

        if (function_exists('pll_get_post_translations')) {
            $translations = pll_get_post_translations((int) $post_obj->ID);
            if (is_array($translations)) {
                foreach ($translations as $tr_id) {
                    $tr_id = absint($tr_id);
                    if ($tr_id > 0 && !in_array($tr_id, $target_ids, true)) {
                        $target_ids[] = $tr_id;
                    }
                }
            }
        }

        foreach ($target_ids as $tid) {
            if ($tid !== (int) $post_obj->ID && !current_user_can('edit_post', $tid)) {
                continue;
            }
            $target_post = $tid === (int) $post_obj->ID ? $post_obj : get_post($tid);
            if (!$target_post instanceof \WP_Post || $target_post->post_type !== $post_type) {
                continue;
            }
            if ((int) $target_post->menu_order === $new_order) {
                continue;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- lightweight batch menu_order update followed by clean_post_cache()
            $res = $wpdb->update(
                $wpdb->posts,
                ['menu_order' => $new_order],
                ['ID' => $tid],
                ['%d'],
                ['%d']
            );
            if ($res !== false) {
                clean_post_cache($tid);
                $updated++;
            }
        }
    }

    if (function_exists('laca_cs_flush_cache')) {
        laca_cs_flush_cache();
    }

    wp_send_json_success([
        'updated' => $updated,
        'message' => __('Đã lưu thứ tự.', 'laca'),
    ]);
}

// -----------------------------------------------------------------------------
// AJAX: Update Series Posts Order (`_series_order`) (HUB-ORDER-SERIES-60)
// -----------------------------------------------------------------------------
add_action('wp_ajax_laca_sort_series_posts', 'lacaSortSeriesPosts');
function lacaSortSeriesPosts() {
    check_ajax_referer('laca_sort_series', 'nonce');

    $term_id = isset($_POST['term_id']) ? absint(wp_unslash($_POST['term_id'])) : 0;
    $term    = $term_id > 0 ? get_term($term_id, 'series') : null;
    if (!$term instanceof \WP_Term) {
        wp_send_json_error(['message' => __('Chuỗi bài không tồn tại.', 'laca')], 404);
    }

    $raw_ids = isset($_POST['post_ids']) ? wp_unslash($_POST['post_ids']) : [];
    if (!is_array($raw_ids) || empty($raw_ids)) {
        wp_send_json_error(['message' => __('Thiếu danh sách bài viết.', 'laca')], 400);
    }

    if (count($raw_ids) > 200) {
        wp_send_json_error(['message' => __('Chỉ hỗ trợ sắp xếp tối đa 200 bài mỗi lần.', 'laca')], 400);
    }

    $post_ids = [];
    foreach ($raw_ids as $raw_id) {
        $id = absint($raw_id);
        if ($id <= 0 || isset($post_ids[$id])) {
            wp_send_json_error(['message' => __('Danh sách ID bài viết không hợp lệ.', 'laca')], 400);
        }
        $post_ids[$id] = $id;
    }
    $post_ids = array_values($post_ids);

    foreach ($post_ids as $pid) {
        $p = get_post($pid);
        if (
            !$p instanceof \WP_Post
            || $p->post_type !== 'post'
            || !current_user_can('edit_post', $pid)
            || !has_term($term_id, 'series', $pid)
        ) {
            wp_send_json_error(['message' => __('Bạn không có quyền sắp xếp bài viết trong chuỗi này.', 'laca')], 403);
        }
    }

    $updated = 0;
    foreach ($post_ids as $idx => $pid) {
        $new_order = $idx + 1;
        $cur_order = (int) get_post_meta($pid, '_series_order', true);
        if ($cur_order !== $new_order) {
            update_post_meta($pid, '_series_order', $new_order);
            $updated++;
        }
    }

    if (function_exists('laca_series_flush_term_cache')) {
        laca_series_flush_term_cache($term_id);
    }

    wp_send_json_success([
        'updated' => $updated,
        'message' => __('Đã lưu thứ tự chuỗi bài.', 'laca'),
    ]);
}

// -----------------------------------------------------------------------------
// AJAX: Update Post Thumbnail ID
// -----------------------------------------------------------------------------
/**
 * Cập nhật thumbnail (ảnh đại diện) cho post qua Ajax.
 *
 * @action wp_ajax_update_post_thumbnail_id
 */
add_action('wp_ajax_update_post_thumbnail_id', 'updatePostThumbnailId');

function updatePostThumbnailId() {
    // Kiểm tra nonce để bảo vệ CSRF
    check_ajax_referer('update_post_thumbnail', 'nonce');

    $postId       = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
    $attachmentId = isset($_POST['attachment_id']) ? absint(wp_unslash($_POST['attachment_id'])) : 0;

    if (!$postId || !$attachmentId) {
        wp_send_json_error(['message' => __('Thiếu tham số bắt buộc.', 'laca')], 400);
    }

    if (!current_user_can('edit_post', $postId)) {
        wp_send_json_error(['message' => __('Bạn không có quyền chỉnh sửa mục này.', 'laca')], 403);
    }

    if (!wp_attachment_is_image($attachmentId)) {
        wp_send_json_error(['message' => __('Tệp được chọn không phải là ảnh hợp lệ.', 'laca')], 400);
    }

    $currentThumbId = (int) get_post_thumbnail_id($postId);
    if ($currentThumbId === $attachmentId || set_post_thumbnail($postId, $attachmentId)) {
        if (get_post_type($postId) === 'product' && function_exists('wc_delete_product_transients')) {
            wc_delete_product_transients($postId);
        }
        wp_send_json_success(['message' => __('Đã cập nhật ảnh đại diện.', 'laca')]);
    } else {
        wp_send_json_error(['message' => __('Không thể cập nhật ảnh đại diện.', 'laca')], 500);
    }
}

// -----------------------------------------------------------------------------
// AJAX: Remove Post Thumbnail
// -----------------------------------------------------------------------------
/**
 * Xóa thumbnail (ảnh đại diện) cho post qua Ajax.
 *
 * @action wp_ajax_remove_post_thumbnail
 */
add_action('wp_ajax_remove_post_thumbnail', 'removePostThumbnail');

function removePostThumbnail() {
    // Kiểm tra nonce để bảo vệ CSRF
    check_ajax_referer('update_post_thumbnail', 'nonce');

    $postId = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
    if (!$postId) {
        wp_send_json_error(['message' => __('Thiếu mã bài viết.', 'laca')], 400);
    }

    if (!current_user_can('edit_post', $postId)) {
        wp_send_json_error(['message' => __('Bạn không có quyền chỉnh sửa mục này.', 'laca')], 403);
    }

    if (!has_post_thumbnail($postId) || delete_post_thumbnail($postId)) {
        if (get_post_type($postId) === 'product' && function_exists('wc_delete_product_transients')) {
            wc_delete_product_transients($postId);
        }
        wp_send_json_success(['message' => __('Đã gỡ ảnh đại diện.', 'laca')]);
    } else {
        wp_send_json_error(['message' => __('Không thể gỡ ảnh đại diện.', 'laca')], 500);
    }
}

// -----------------------------------------------------------------------------
// AJAX: Check submission status for returning users
// -----------------------------------------------------------------------------
add_action('wp_ajax_laca_check_submission_status', 'lacadev_check_submission_status');
add_action('wp_ajax_nopriv_laca_check_submission_status', 'lacadev_check_submission_status');

function lacadev_check_submission_status() {
    $ip = lacadev_get_real_ip();
    $last_submission = get_transient('laca_contact_' . md5($ip));
    
    if ($last_submission) {
        wp_send_json_success([
            'submitted' => true,
            'time' => date_i18n('H:i - d/m/Y', $last_submission),
            'message' => sprintf(__('Bạn đã gửi lời nhắn vào lúc %s. Bạn có muốn gửi thêm nội dung khác?', 'laca'), date_i18n('H:i - d/m/Y', $last_submission))
        ]);
    }
    
    wp_send_json_success(['submitted' => false]);
}

// -----------------------------------------------------------------------------
// AJAX: Gửi form liên hệ (Contact Form) — form legacy của page template "Liên hệ" (template-contact.php).
// KHÔNG gộp vào ContactFormAjaxHandler: khác nonce (laca_contact_nonce/field "nonce") và khác cấu trúc field.
// -----------------------------------------------------------------------------
if (!function_exists('laca_contact_prepend_selection')) {
    /**
     * Whitelist optional contact form service/budget keys and prepend localized summary lines to message.
     *
     * @param string $message     Sanitized message body.
     * @param string $service_key Raw service key from POST.
     * @param string $budget_key  Raw budget key from POST.
     * @return string
     */
    function laca_contact_prepend_selection(string $message, string $service_key = '', string $budget_key = ''): string
    {
        $service_map = [
            'website'  => __('Website', 'laca'),
            'branding' => __('Thương hiệu', 'laca'),
            'seo'      => __('SEO', 'laca'),
            'other'    => __('Khác', 'laca'),
        ];
        $budget_map = [
            'lt15'    => __('Dưới 15 triệu', 'laca'),
            '15-30'   => __('15–30 triệu', 'laca'),
            'gt30'    => __('Trên 30 triệu', 'laca'),
            'unknown' => __('Chưa rõ', 'laca'),
        ];

        $s_key = sanitize_key($service_key);
        $b_key = sanitize_key($budget_key);

        $prefix_lines = [];
        if ($s_key !== '' && isset($service_map[$s_key])) {
            /* translators: %s: selected service label */
            $prefix_lines[] = sprintf(__('Dịch vụ: %s', 'laca'), $service_map[$s_key]);
        }
        if ($b_key !== '' && isset($budget_map[$b_key])) {
            /* translators: %s: selected budget range label */
            $prefix_lines[] = sprintf(__('Ngân sách: %s', 'laca'), $budget_map[$b_key]);
        }

        if (empty($prefix_lines)) {
            return $message;
        }

        return implode("\n", $prefix_lines) . "\n\n" . $message;
    }
}

add_action('wp_ajax_nopriv_laca_contact_submit', 'lacadev_handle_contact_submit');
add_action('wp_ajax_laca_contact_submit', 'lacadev_handle_contact_submit');

function lacadev_handle_contact_submit() {
    // 1. Security check
    check_ajax_referer('laca_contact_nonce', 'nonce');

    // 2. Rate Limiting Check
    $ip = lacadev_get_real_ip();
    $transient_key = 'laca_contact_' . md5($ip);
    $last_submission = get_transient($transient_key);
    
    // If they haven't explicitly confirmed they want to resubmit
    if ($last_submission && !isset($_POST['resubmit_confirmed'])) {
         laca_send_json_error([
             'code' => 'recently_submitted',
             'time' => date_i18n('H:i - d/m/Y', $last_submission),
             /* translators: %s: formatted time of previous contact submission */
             'message' => sprintf(__('Mình vừa nhận tin nhắn của bạn lúc %s rồi. Nếu cần bổ sung gì thêm, bạn có thể đợi vài phút hoặc gửi tiếp ngay nhé.', 'laca'), date_i18n('H:i - d/m/Y', $last_submission))
         ], 429);
    }

    // 3. Verify reCAPTCHA v3
    $recaptcha_response = isset($_POST['recaptcha_response']) ? sanitize_text_field($_POST['recaptcha_response']) : '';
    $secret_key = carbon_get_theme_option('recaptcha_secret_key');
    $score_threshold = (float) carbon_get_theme_option('recaptcha_score') ?: 0.5;

    // Bypass reCAPTCHA check entirely for local development environments
    // Chỉ dựa vào cấu hình server: Host header do client tự đặt được, còn IP 127.0.0.1 là IP của MỌI request khi có reverse proxy
    $is_localhost = wp_get_environment_type() === 'local';

    if (!empty($secret_key) && !$is_localhost) {
        // Debug: Check if token is empty
        if (empty($recaptcha_response)) {
            laca_send_json_error([
                'message' => __('Token reCAPTCHA không được gửi. Vui lòng thử lại.', 'laca'),
                'debug' => [
                    'token_empty' => true,
                    'secret_key_length' => strlen($secret_key)
                ]
            ], 400);
        }

        $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'body' => [
                'secret'   => $secret_key,
                'response' => $recaptcha_response,
                'remoteip' => $ip
            ],
            'timeout' => 10
        ]);

        if (is_wp_error($response)) {
             laca_send_json_error([
                 'message' => __('Không thể kết nối với Google reCAPTCHA.', 'laca'),
                 'debug' => [
                     'error' => $response->get_error_message()
                 ]
             ], 500);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // Debug: Log full response for troubleshooting
        if (!$data['success']) {
            $error_codes = isset($data['error-codes']) ? $data['error-codes'] : [];
            $readable_errors = [];
            
            // Translate error codes
            foreach ($error_codes as $code) {
                switch ($code) {
                    case 'missing-input-secret':
                        $readable_errors[] = 'Secret Key bị thiếu';
                        break;
                    case 'invalid-input-secret':
                        $readable_errors[] = 'Secret Key không đúng';
                        break;
                    case 'missing-input-response':
                        $readable_errors[] = 'Token reCAPTCHA bị thiếu';
                        break;
                    case 'invalid-input-response':
                        $readable_errors[] = 'Token reCAPTCHA không hợp lệ hoặc đã hết hạn';
                        break;
                    case 'bad-request':
                        $readable_errors[] = 'Request không hợp lệ';
                        break;
                    case 'timeout-or-duplicate':
                        $readable_errors[] = 'Token đã được sử dụng hoặc timeout';
                        break;
                    default:
                        $readable_errors[] = $code;
                }
            }
            
            laca_send_json_error([
                'message' => __('Xác thực reCAPTCHA thất bại: ', 'laca') . implode(', ', $readable_errors),
                'debug' => [
                    'error_codes' => $error_codes,
                    'hostname' => isset($data['hostname']) ? $data['hostname'] : '',
                    'token_length' => strlen($recaptcha_response)
                ]
            ], 403);
        }
        
        if ($data['score'] < $score_threshold) {
             laca_send_json_error([
                 'message' => sprintf(__('Hệ thống nghi ngờ bạn là bot (Điểm: %s/%s).', 'laca'), $data['score'], $score_threshold),
                 'debug' => [
                     'score' => $data['score'],
                     'threshold' => $score_threshold,
                     'action' => isset($data['action']) ? $data['action'] : ''
                 ]
             ], 403);
        }
    }

    // 4. Sanitize Input
    $name    = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
    $phone   = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $email   = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
    $service = isset($_POST['service']) ? sanitize_key((string) $_POST['service']) : '';
    $budget  = isset($_POST['budget']) ? sanitize_key((string) $_POST['budget']) : '';

    if (empty($name) || empty($phone) || empty($message)) {
        laca_send_json_error([
            'message' => __('Vui lòng điền đầy đủ các thông tin bắt buộc.', 'laca')
        ], 400);
    }

    if (!preg_match('/^(03|05|07|08|09|01[2|6|8|9])+([0-9]{8})$/', $phone)) {
        laca_send_json_error([
            'message' => __('Số điện thoại không hợp lệ.', 'laca')
        ], 400);
    }

    if (!empty($email) && !is_email($email)) {
        laca_send_json_error([
            'message' => __('Địa chỉ email không hợp lệ.', 'laca')
        ], 400);
    }

    $message = laca_contact_prepend_selection($message, $service, $budget);

    // 5. Prepare Email Data
    $admin_email = carbon_get_theme_option('email') ?: get_option('admin_email');
    $site_name = get_bloginfo('name');
    $author_name = 'La cà dev';
    
    // 6. Send Email to Admin (Notification)
    $admin_subject = sprintf('[%s] Lời nhắn mới từ %s', $site_name, $name);

    $admin_headers = [
        'Content-Type: text/html; charset=UTF-8',
    ];
    
    if (!empty($email)) {
        $admin_headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
    }

    $admin_body = lacadev_get_admin_email_template($name, $email, $phone, $message, $site_name);
    $admin_sent = wp_mail($admin_email, $admin_subject, $admin_body, $admin_headers);

    // 7. Send Confirmation Email to Customer
    $customer_subject = sprintf('Cảm ơn bạn đã liên hệ với %s!', $site_name);
    
    $customer_headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $author_name . ' <' . $admin_email . '>',
        'Reply-To: ' . $admin_email
    ];

    $customer_body = lacadev_get_customer_email_template($name, $email, $phone, $message);
    $customer_sent = false;
    
    if (!empty($email)) {
        $customer_sent = wp_mail($email, $customer_subject, $customer_body, $customer_headers);
    } else {
        $customer_sent = true; // No email provided, but we don't consider it an error
    }

    // 8. Handle Results
    $sent = ($admin_sent && $customer_sent);

    if ($sent) {
        // Both emails sent successfully
        set_transient($transient_key, time(), 30 * MINUTE_IN_SECONDS);
        laca_send_json_success([
            'message' => __('Lời nhắn đã được gửi thành công! Vui lòng kiểm tra email để xác nhận.', 'laca')
        ], 200);
    } elseif ($admin_sent && !$customer_sent) {
        // Admin email OK, customer confirmation failed (still success)
        set_transient($transient_key, time(), 30 * MINUTE_IN_SECONDS);
        laca_send_json_success([
            'message' => __('Lời nhắn đã được gửi. Email xác nhận có thể bị lỗi, nhưng tôi sẽ phản hồi sớm!', 'laca')
        ], 200);
    } else {
        // Failed to send admin email (critical)
        laca_send_json_error([
            'message' => __('Đã có lỗi xảy ra khi gửi email. Vui lòng thử lại sau hoặc liên hệ: 0776.41.00.43', 'laca'),
            'debug' => [
                'admin_sent' => $admin_sent,
                'customer_sent' => $customer_sent
            ]
        ], 500);
    }
}

/**
 * Get Admin Email Template
 * Email gửi cho admin khi có liên hệ mới
 */
function lacadev_get_admin_email_template($name, $email, $phone, $message, $site_name) {
    $current_time = date_i18n('H:i - d/m/Y');
    $current_year = date('Y');
    $site_url = get_bloginfo('url');
    
    return "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'></head>
    <body style='margin:0;padding:40px 20px;background:#ffffff;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#111111;line-height:1.6'>
        <div style='max-width:540px;margin:0 auto;border:1px solid #e5e5e5;padding:40px'>
            <div style='margin-bottom:30px'>
                <h1 style='margin:0 0 5px;font-size:20px;font-weight:600;letter-spacing:-0.5px'>Thông báo liên hệ mới</h1>
                <p style='margin:0;font-size:13px;color:#666666'>{$current_time}</p>
            </div>
            
            <div style='margin-bottom:30px;padding-bottom:30px;border-bottom:1px solid #eeeeee'>
                <p style='margin:0 0 10px;font-size:14px'><strong>Người gửi:</strong> {$name}</p>
                <p style='margin:0 0 10px;font-size:14px'><strong>Số điện thoại:</strong> <a href='tel:{$phone}' style='color:#111111;text-decoration:none'>{$phone}</a></p>
                " . (!empty($email) ? "<p style='margin:0;font-size:14px'><strong>Email:</strong> <a href='mailto:{$email}' style='color:#111111;text-decoration:underline'>{$email}</a></p>" : "") . "
            </div>

            <div style='margin-bottom:40px'>
                <p style='margin:0;white-space:pre-wrap;font-size:15px;line-height:1.7;color:#333333'>" . nl2br(esc_html($message)) . "</p>
            </div>

            " . (!empty($email) ? "<div>
                <a href='mailto:{$email}?subject=Re: Liên hệ từ {$site_name}' style='display:inline-block;background:#111111;color:#ffffff;text-decoration:none;padding:12px 24px;font-size:14px;font-weight:500'>Trả lời email</a>
            </div>" : "<div>
                <a href='tel:{$phone}' style='display:inline-block;background:#111111;color:#ffffff;text-decoration:none;padding:12px 24px;font-size:14px;font-weight:500'>Gọi điện thoại</a>
            </div>") . "
            
            <div style='margin-top:40px;padding-top:20px;border-top:1px solid #eeeeee'>
                <p style='margin:0;font-size:12px;color:#999999'>Hệ thống {$site_name} &mdash; <a href='{$site_url}' style='color:#999999;text-decoration:none'>{$site_url}</a></p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Get Customer Confirmation Email Template
 * Email xác nhận gửi cho khách hàng
 */
function lacadev_get_customer_email_template($name, $email, $phone, $message) {
    $current_year = date('Y');
    $first_name = explode(' ', trim($name))[0];
    $site_name = get_bloginfo('name');
    $site_url = get_bloginfo('url');
    
    // Thông tin tác giả
    $author_name = 'La cà dev';
    $author_title = 'WordPress Developer';
    $author_phone = '0776.41.00.43';
    $author_email = function_exists('laca_theme_option') ? laca_theme_option('email') : (function_exists('carbon_get_theme_option') ? carbon_get_theme_option('email') : '');
    if (empty($author_email)) {
        $author_email = get_option('admin_email');
    }
    
    return "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'></head>
    <body style='margin:0;padding:40px 20px;background:#ffffff;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#111111;line-height:1.6'>
        <div style='max-width:540px;margin:0 auto;border:1px solid #e5e5e5;padding:40px'>
            
            <div style='margin-bottom:30px'>
                <h1 style='margin:0 0 5px;font-size:20px;font-weight:600;letter-spacing:-0.5px'>Đã nhận lời nhắn</h1>
                <p style='margin:0;font-size:13px;color:#666666'>Cảm ơn bạn đã liên hệ với {$site_name}</p>
            </div>
            
            <div style='margin-bottom:30px'>
                <p style='margin:0 0 15px;font-size:15px'>Chào <strong>{$first_name}</strong>,</p>
                <p style='margin:0;font-size:15px;color:#444444'>Tôi đã nhận được tin nhắn cùng số điện thoại <strong>{$phone}</strong> của bạn.</p>
                <p style='margin:10px 0 0;font-size:15px;color:#444444'>Tôi sẽ xem xét và phản hồi trong vòng 24 giờ.</p>
            </div>
            
            <div style='margin-bottom:30px;padding:25px;background:#fafafa;border:1px solid #eeeeee'>
                <p style='margin:0 0 10px;font-size:12px;color:#888888;text-transform:uppercase;letter-spacing:0.5px'>Tóm tắt nội dung</p>
                <p style='margin:0;font-size:14px;color:#555555'>\"" . mb_substr(strip_tags($message), 0, 100) . (mb_strlen($message) > 100 ? '...' : '') . "\"</p>
            </div>
            
            <div style='margin-bottom:40px'>
                <p style='margin:0 0 15px;font-size:15px'>Trân trọng,</p>
                <p style='margin:0 0 2px;font-size:15px;font-weight:600'>{$author_name}</p>
                <p style='margin:0;font-size:13px;color:#666666'>{$author_title}</p>
                <div style='margin-top:12px'>
                    <a href='mailto:{$author_email}' style='color:#111111;text-decoration:underline;font-size:13px;margin-right:15px'>{$author_email}</a>
                    <a href='tel:{$author_phone}' style='color:#111111;text-decoration:underline;font-size:13px'>{$author_phone}</a>
                </div>
            </div>
            
            <div style='margin-top:40px;padding-top:20px;border-top:1px solid #eeeeee'>
                <p style='margin:0;font-size:12px;color:#999999'>&copy; {$current_year} {$site_name}. Đây là email xác nhận tự động.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// -----------------------------------------------------------------------------
// AJAX: Load Page Content
// -----------------------------------------------------------------------------
/**
 * Tải nội dung trang qua Ajax (dùng cho các yêu cầu động).
 *
 * @action wp_ajax_nopriv_get_page
 * @action wp_ajax_get_page
 */
add_action('wp_ajax_nopriv_get_page', 'ajaxGetPage');
add_action('wp_ajax_get_page', 'ajaxGetPage');

function ajaxGetPage() {
    // Thao tác chỉ đọc: hỗ trợ full-page cache
    if (!empty($_REQUEST['nonce'])) {
        wp_verify_nonce((string) $_REQUEST['nonce'], 'theme_nonce');
    }

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    
    if (!$post_id) {
        wp_send_json_error(['message' => 'Missing Post ID']);
    }

    // Setup global post data
    global $post;
    $post = get_post($post_id);
    
    if (!$post || ($post->post_status !== 'publish' && !current_user_can('read_post', $post_id))) {
        wp_send_json_error(['message' => 'Post not found or unauthorized']);
    }
    
    setup_postdata($post);

    ob_start();
    // Load the page template. Note: This will load 'page.php' from the theme root.
    // If you need a specific part, use get_template_part('template-parts/content', 'page');
    get_template_part('page'); 
    $content = ob_get_clean();
    
    wp_reset_postdata();
    wp_send_json_success($content);
}

// -----------------------------------------------------------------------------
// AJAX: Load More Search Results
// -----------------------------------------------------------------------------
/**
 * Load more search results for specific post type
 *
 * @action wp_ajax_nopriv_load_more_search
 * @action wp_ajax_load_more_search
 */
add_action('wp_ajax_nopriv_load_more_search', 'lacadev_load_more_search');
add_action('wp_ajax_load_more_search', 'lacadev_load_more_search');

function lacadev_load_more_search() {
    // Thao tác chỉ đọc: hỗ trợ full-page cache
    if (!empty($_REQUEST['nonce'])) {
        wp_verify_nonce((string) $_REQUEST['nonce'], 'theme_search_nonce');
    }
    
    // Get parameters
    $post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : '';
    $search_query = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
    $paged = isset($_POST['paged']) ? absint($_POST['paged']) : 1;
    
    if (empty($post_type) || empty($search_query)) {
        wp_send_json_error(['message' => 'Missing parameters']);
        return;
    }
    
    // Add search filter (title-only, accent-insensitive)
    add_filter('posts_search', 'lacadev_improve_search_relevance', 10, 2);
    
    // Query posts
    $query = new WP_Query([
        'post_type' => $post_type,
        'posts_per_page' => 8,
        's' => $search_query,
        'post_status' => 'publish',
        'paged' => $paged,
    ]);
    
    // Remove search filter
    remove_filter('posts_search', 'lacadev_improve_search_relevance', 10);
    
    if (!$query->have_posts()) {
        wp_send_json_error(['message' => 'No more posts']);
        return;
    }
    
    // Map post_type to template part
    // Pages use 'post' template since loop-page.php doesn't exist. Cùng lý
    // do, Dynamic CPT tạo qua DynamicCptManager chỉ tự sinh archive/single,
    // KHÔNG sinh template-parts/loop-{slug}.php — fallback về 'post' cho
    // MỌI post type thiếu file loop riêng, để "Xem thêm" không âm thầm trả
    // về rỗng với các CPT mới tạo sau này.
    $template_slug = $post_type;
    if (!locate_template("template-parts/loop-{$template_slug}.php")) {
        $template_slug = 'post';
    }
    
    // Generate HTML
    ob_start();
    while ($query->have_posts()) {
        $query->the_post();
        get_template_part('template-parts/loop', $template_slug);
    }
    wp_reset_postdata();
    $html = ob_get_clean();
    
    // Return response
    wp_send_json_success([
        'html' => $html,
        'has_more' => $paged < $query->max_num_pages,
        'next_page' => $paged + 1,
        'max_pages' => $query->max_num_pages,
    ]);
}
