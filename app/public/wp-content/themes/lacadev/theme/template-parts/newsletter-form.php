<?php
/**
 * Shared Newsletter / Email Notification Form Partial.
 *
 * Used by `shop-teaser-block` (B7) and `newsletter-block` (D3).
 *
 * Expected `$args`:
 * - 'button_text' (string)
 * - 'placeholder' (string)
 * - 'label'       (string)
 * - 'source'      (string) Lead source tag, e.g. 'newsletter' | 'shop-teaser'
 * - 'note'        (string) Optional small helper note below the form
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$args = isset($args) && is_array($args) ? $args : [];

$button_text = !empty($args['button_text'])
    ? (string) $args['button_text']
    : __('Đăng ký', 'laca');

$placeholder = !empty($args['placeholder'])
    ? (string) $args['placeholder']
    : __('Email của bạn…', 'laca');

$label_text = !empty($args['label'])
    ? (string) $args['label']
    : __('Địa chỉ email', 'laca');

$source = !empty($args['source'])
    ? sanitize_key((string) $args['source'])
    : 'newsletter';

$note              = isset($args['note']) ? trim((string) $args['note']) : '';
$lead_magnet       = isset($args['lead_magnet']) ? sanitize_key((string) $args['lead_magnet']) : '';
$lead_magnet_title = isset($args['lead_magnet_title']) ? trim((string) $args['lead_magnet_title']) : '';
$current_locale    = function_exists('pll_current_language')
    ? (string) pll_current_language('locale')
    : determine_locale();

$input_id = wp_unique_id('ed-nl-email-');
$hp_id    = wp_unique_id('ed-nl-hp-');
?>

<form
    class="ed-nl-form"
    method="post"
    novalidate
    data-ed-newsletter-form
    data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
    data-nonce="<?php echo esc_attr(wp_create_nonce('laca_newsletter_subscribe')); ?>"
    data-source="<?php echo esc_attr($source); ?>"
    data-loading-text="<?php esc_attr_e('Đang gửi…', 'laca'); ?>"
    data-success-text="<?php esc_attr_e('Đã ghi nhận email của bạn. Cảm ơn bạn!', 'laca'); ?>"
    data-error-text="<?php esc_attr_e('Có lỗi xảy ra, vui lòng thử lại sau.', 'laca'); ?>"
    data-invalid-email-text="<?php esc_attr_e('Vui lòng nhập địa chỉ email hợp lệ.', 'laca'); ?>"
>
    <div class="ed-nl-form__row">
        <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>">
            <?php echo esc_html($label_text); ?>
        </label>
        <input
            type="email"
            id="<?php echo esc_attr($input_id); ?>"
            name="email"
            class="ed-nl-form__input"
            placeholder="<?php echo esc_attr($placeholder); ?>"
            autocomplete="email"
            required
        />
        <span class="ed-nl-form__hp" aria-hidden="true">
            <label for="<?php echo esc_attr($hp_id); ?>"><?php esc_html_e('Website', 'laca'); ?></label>
            <input type="text" id="<?php echo esc_attr($hp_id); ?>" name="website" tabindex="-1" autocomplete="off" value="" />
        </span>
        <button type="submit" class="ed-btn ed-btn--primary ed-nl-form__submit">
            <?php echo esc_html($button_text); ?>
        </button>
    </div>

    <?php if ($current_locale !== '') : ?>
        <input type="hidden" name="lang" value="<?php echo esc_attr($current_locale); ?>" />
    <?php endif; ?>

    <?php if ($lead_magnet !== '' && $lead_magnet_title !== '') : ?>
        <input type="hidden" name="lead_magnet" value="<?php echo esc_attr($lead_magnet); ?>" />
        <p class="ed-nl-form__gift ed-caption">
            <?php
            /* translators: %s: lead magnet title */
            echo esc_html(sprintf(__('Nhận ngay: %s', 'laca'), $lead_magnet_title));
            ?>
        </p>
    <?php endif; ?>

    <?php if ($note !== '') : ?>
        <p class="ed-nl-form__note ed-caption"><?php echo esc_html($note); ?></p>
    <?php endif; ?>

    <p class="ed-nl-form__status ed-caption" role="status" aria-live="polite"></p>
</form>
