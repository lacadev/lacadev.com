<?php
/**
 * Guestbook ("Sổ lưu bút") Comment Hooks & Validation (HUB-IDEAS-38 E4).
 *
 * Scoped STRICTLY to pages using `page_templates/template-guestbook.php`:
 * - Form shows only Name + Message (email/url/cookies fields hidden)
 * - Hidden honeypot field (`laca_gb_website`)
 * - Server-side 280-character limit in `preprocess_comment`
 * - Mandatory moderation (`pre_comment_approved => 0`) for non-moderators
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_is_guestbook_post')) {
    function laca_is_guestbook_post(int $post_id): bool
    {
        if ($post_id <= 0) {
            return false;
        }
        return get_page_template_slug($post_id) === 'page_templates/template-guestbook.php';
    }
}

add_filter('comment_form_default_fields', static function (array $fields): array {
    if (!is_page_template('page_templates/template-guestbook.php')) {
        return $fields;
    }
    unset($fields['email'], $fields['url'], $fields['cookies']);
    $commenter = wp_get_current_commenter();
    $fields['author'] = '<p class="ed-guestbook__field">'
        . '<label for="author">' . esc_html__('Tên của bạn', 'laca') . ' <span aria-hidden="true">*</span></label>'
        . '<input id="author" name="author" type="text" value="' . esc_attr((string) ($commenter['comment_author'] ?? '')) . '" maxlength="60" required placeholder="' . esc_attr__('Tên hoặc biệt danh…', 'laca') . '" />'
        . '</p>'
        . '<p class="screen-reader-text" aria-hidden="true">'
        . '<label for="laca-gb-hp">' . esc_html__('Website', 'laca') . '</label>'
        . '<input id="laca-gb-hp" name="laca_gb_website" type="text" value="" tabindex="-1" autocomplete="off" />'
        . '</p>';
    return $fields;
}, 20);

add_filter('pre_option_require_name_email', static function ($pre) {
    $post_id = 0;
    if (isset($_POST['comment_post_ID'])) {
        $post_id = absint($_POST['comment_post_ID']);
    } elseif (is_singular()) {
        $post_id = (int) get_queried_object_id();
    }
    if ($post_id > 0 && laca_is_guestbook_post($post_id)) {
        return '0';
    }
    return $pre;
});

add_filter('pre_option_comment_registration', static function ($pre) {
    $post_id = 0;
    if (isset($_POST['comment_post_ID'])) {
        $post_id = absint($_POST['comment_post_ID']);
    } elseif (is_singular()) {
        $post_id = (int) get_queried_object_id();
    }
    if ($post_id > 0 && laca_is_guestbook_post($post_id)) {
        return '0';
    }
    return $pre;
});

add_filter('preprocess_comment', static function (array $commentdata): array {
    $post_id = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
    if (!laca_is_guestbook_post($post_id)) {
        return $commentdata;
    }

    // Honeypot check
    $hp = isset($_POST['laca_gb_website']) && is_scalar($_POST['laca_gb_website'])
        ? trim((string) wp_unslash($_POST['laca_gb_website']))
        : '';
    if ($hp !== '') {
        wp_die(
            esc_html__('Yêu cầu không hợp lệ.', 'laca'),
            esc_html__('Lỗi gửi lời nhắn', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    $author  = trim((string) ($commentdata['comment_author'] ?? ''));
    $content = trim(wp_strip_all_tags((string) ($commentdata['comment_content'] ?? '')));

    if ($author === '' && empty($commentdata['user_id'])) {
        wp_die(
            esc_html__('Vui lòng nhập tên của bạn trước khi gửi lời nhắn.', 'laca'),
            esc_html__('Thiếu tên', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    if ($content === '') {
        wp_die(
            esc_html__('Vui lòng viết lời nhắn của bạn.', 'laca'),
            esc_html__('Thiếu nội dung', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    if (mb_strlen($content, 'UTF-8') > 280) {
        wp_die(
            esc_html__('Lời nhắn trong Sổ lưu bút tối đa 280 ký tự.', 'laca'),
            esc_html__('Lời nhắn quá dài', 'laca'),
            ['response' => 400, 'back_link' => true]
        );
    }

    $commentdata['comment_content'] = $content;
    return $commentdata;
}, 10);

add_filter('pre_comment_approved', static function ($approved, array $commentdata) {
    $post_id = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
    if (!laca_is_guestbook_post($post_id)) {
        return $approved;
    }
    // Only demote approved (1 / '1') to pending (0); preserve 'spam', 'trash', WP_Error, etc.
    if (($approved === 1 || $approved === '1') && !current_user_can('moderate_comments')) {
        return 0;
    }
    return $approved;
}, 20, 2);
