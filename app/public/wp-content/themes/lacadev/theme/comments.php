<?php
/**
 * Editorial Comments Template.
 *
 * Renders flat hairline-separated nested comments and a clean editorial form
 * (comment textarea first, author + email 2-col row below, no URL field).
 * Works cleanly in both logged-in and logged-out states without changing DB options.
 *
 * @package WPEmergeTheme
 */

if (post_password_required()) {
    return;
}

$comment_count = (int) get_comments_number();
$has_list      = have_comments() && $comment_count > 0;
if ($comment_count > 0) {
    /* translators: %s: comment count */
    $comments_heading = sprintf(_n('%s bình luận', '%s bình luận', $comment_count, 'laca'), number_format_i18n($comment_count));
} else {
    $comments_heading = __('Bình luận', 'laca');
}
?>
<section
    class="ed-comments<?php echo $has_list ? ' ed-comments--has-list' : ''; ?>"
    id="comments"
    data-submit-label="<?php esc_attr_e('Gửi bình luận', 'laca'); ?>"
    data-submitting-label="<?php esc_attr_e('Đang gửi…', 'laca'); ?>"
    data-err-comment="<?php esc_attr_e('Vui lòng nhập nội dung bình luận.', 'laca'); ?>"
    data-err-name="<?php esc_attr_e('Vui lòng nhập tên của bạn.', 'laca'); ?>"
    data-err-email="<?php esc_attr_e('Vui lòng nhập email của bạn.', 'laca'); ?>"
    data-err-email-invalid="<?php esc_attr_e('Email không hợp lệ.', 'laca'); ?>"
    data-err-title="<?php esc_attr_e('Lỗi', 'laca'); ?>"
    data-ok-title="<?php esc_attr_e('Đã gửi bình luận', 'laca'); ?>"
    data-ok-text="<?php esc_attr_e('Bình luận của bạn đã được ghi nhận.', 'laca'); ?>"
    data-close-label="<?php esc_attr_e('Đóng', 'laca'); ?>"
    data-err-generic="<?php esc_attr_e('Có lỗi xảy ra khi gửi bình luận. Vui lòng thử lại sau.', 'laca'); ?>"
    data-err-network="<?php esc_attr_e('Không thể kết nối đến máy chủ. Vui lòng kiểm tra kết nối mạng.', 'laca'); ?>"
>
    <?php if ($has_list || !comments_open()) : ?>
        <h2 class="ed-comments__title ed-h3"><?php echo esc_html($comments_heading); ?></h2>
    <?php endif; ?>

    <?php if (have_comments()) : ?>
        <ol class="ed-comments__list">
            <?php
            wp_list_comments([
                'callback'    => 'lacadev_custom_comments_callback',
                'style'       => 'ol',
                'avatar_size' => 40,
                'short_ping'  => true,
            ]);
            ?>
        </ol>

        <?php
        the_comments_navigation([
            'prev_text' => __('Bình luận cũ hơn', 'laca'),
            'next_text' => __('Bình luận mới hơn', 'laca'),
        ]);
        ?>
    <?php endif; ?>

    <?php if (!comments_open()) : ?>
        <p class="ed-comments__closed ed-caption"><?php esc_html_e('Bài viết này đã đóng bình luận.', 'laca'); ?></p>
    <?php endif; ?>

    <?php
    if (comments_open()) :
        $commenter = wp_get_current_commenter();
        $req       = (bool) get_option('require_name_email');
        $html_req  = $req ? ' required="required"' : '';
        $req_mark  = $req ? ' <span class="required" aria-hidden="true">*</span>' : '';

        $site_key    = function_exists('getOption') ? getOption('recaptcha_site_key') : (function_exists('carbon_get_theme_option') ? carbon_get_theme_option('recaptcha_site_key') : '');
        $use_captcha = function_exists('getOption') ? getOption('enable_recaptcha_comment') : (function_exists('carbon_get_theme_option') ? carbon_get_theme_option('enable_recaptcha_comment') : false);

        $recaptcha_notice = '';
        if ($site_key && $use_captcha) {
            $recaptcha_notice = sprintf(
                '<p class="ed-caption ed-comments__captcha">%s <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">%s</a> · <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer">%s</a></p>',
                esc_html__('Được bảo vệ bởi reCAPTCHA —', 'laca'),
                esc_html__('Quyền riêng tư', 'laca'),
                esc_html__('Điều khoản', 'laca')
            );
        }

        $fields = [
            'author' => '<p class="comment-form-author">'
                . '<label for="author">' . esc_html__('Tên', 'laca') . $req_mark . '</label>'
                . '<input id="author" name="author" type="text" value="' . esc_attr($commenter['comment_author']) . '" size="30" maxlength="245" autocomplete="name"' . $html_req . ' />'
                . '</p>',
            'email'  => '<p class="comment-form-email">'
                . '<label for="email">' . esc_html__('Email', 'laca') . $req_mark . '</label>'
                . '<input id="email" name="email" type="email" value="' . esc_attr($commenter['comment_author_email']) . '" size="30" maxlength="100" autocomplete="email"' . $html_req . ' />'
                . '</p>',
        ];

        $user          = wp_get_current_user();
        $user_identity = $user->exists() ? $user->display_name : '';
        $permalink     = (string) apply_filters('the_permalink', get_permalink());

        $must_log_in = '<p class="must-log-in ed-caption">' . wp_kses(
            sprintf(
                /* translators: %s: login URL */
                __('<a href="%s">Đăng nhập</a> để gửi bình luận.', 'laca'),
                esc_url(wp_login_url($permalink))
            ),
            ['a' => ['href' => []]]
        ) . '</p>';

        $logged_in_as = '<p class="logged-in-as ed-caption">' . wp_kses(
            sprintf(
                /* translators: 1: edit profile URL, 2: user display name, 3: logout URL */
                __('Đăng nhập với tên <a href="%1$s">%2$s</a>. <a href="%3$s">Đăng xuất?</a>', 'laca'),
                esc_url(get_edit_user_link()),
                esc_html($user_identity),
                esc_url(wp_logout_url($permalink))
            ),
            ['a' => ['href' => []]]
        ) . '</p>';

        $reorder_fields = static function (array $form_fields): array {
            $ordered = [];
            if (isset($form_fields['comment'])) {
                $ordered['comment'] = $form_fields['comment'];
                unset($form_fields['comment']);
            }
            unset($form_fields['url']);
            return array_merge($ordered, $form_fields);
        };

        add_filter('comment_form_fields', $reorder_fields, 20);

        $reply_title_tag = $has_list ? 'h3' : 'h2';

        comment_form([
            'title_reply'          => __('Viết bình luận', 'laca'),
            /* translators: %s: author name being replied to */
            'title_reply_to'       => __('Trả lời %s', 'laca'),
            'cancel_reply_link'    => __('Huỷ trả lời', 'laca'),
            'title_reply_before'   => '<' . $reply_title_tag . ' id="reply-title" class="comment-reply-title ed-comments__form-title ed-h3">',
            'title_reply_after'    => '</' . $reply_title_tag . '>',
            'comment_notes_before' => '<p class="comment-notes ed-caption">' . esc_html__('Email của bạn sẽ không hiển thị công khai.', 'laca') . '</p>',
            'comment_notes_after'  => '',
            'must_log_in'          => $must_log_in,
            'logged_in_as'         => $logged_in_as,
            'fields'               => apply_filters('comment_form_default_fields', $fields),
            'comment_field'        => '<p class="comment-form-comment">'
                . '<label for="comment">' . esc_html__('Bình luận', 'laca') . ' <span class="required" aria-hidden="true">*</span></label>'
                . '<textarea id="comment" name="comment" cols="45" rows="5" maxlength="65525" required="required"></textarea>'
                . '</p>',
            'class_form'           => 'comment-form ed-comments__form',
            'label_submit'         => __('Gửi bình luận', 'laca'),
            'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="ed-btn ed-btn--primary %3$s">%4$s</button>',
            'submit_field'         => $recaptcha_notice . '<p class="form-submit">%1$s %2$s</p>',
        ]);

        remove_filter('comment_form_fields', $reorder_fields, 20);
    endif;
    ?>
</section>
