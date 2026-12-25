<?php
/**
 * Khung thông tin chuyển khoản VietQR (dùng chung cho WooCommerce và Client Portal).
 *
 * @var array{
 *     amount?:int,
 *     total?:int,
 *     paid?:int,
 *     content?:string,
 *     qr_url?:string,
 *     bank_label?:string,
 *     account?:string,
 *     holder?:string,
 *     status_url?:string,
 *     hold_hours?:int,
 *     context?:string
 * } $args
 */

if (!defined('ABSPATH')) {
    exit;
}

$amount = max(0, (int) ($args['amount'] ?? 0));
$total = max($amount, (int) ($args['total'] ?? $amount));
$paid = max(0, (int) ($args['paid'] ?? 0));
$content = trim((string) ($args['content'] ?? ''));
$qr_url = (string) ($args['qr_url'] ?? '');
$bank_label = trim((string) ($args['bank_label'] ?? ''));
$account = trim((string) ($args['account'] ?? ''));
$holder = trim((string) ($args['holder'] ?? ''));
$status_url = trim((string) ($args['status_url'] ?? ''));
$hold_hours = max(0, (int) ($args['hold_hours'] ?? 0));
$context = ($args['context'] ?? 'order') === 'project' ? 'project' : 'order';

if ($account === '' || $content === '') {
    return;
}

/* translators: %s: formatted VND amount number */
$currency_format = __('%sđ', 'laca');
$amount_formatted = sprintf($currency_format, number_format_i18n($amount));
$paid_formatted = sprintf($currency_format, number_format_i18n($paid));
$remaining_amount = max(0, $total - $paid);
$remaining_formatted = sprintf($currency_format, number_format_i18n($remaining_amount));

/* translators: %s: transfer content code */
$qr_alt = sprintf(__('Mã QR chuyển khoản %s', 'laca'), $content);

$pending_text = __('Đang chờ thanh toán…', 'laca');
$paid_text = __('Đã nhận thanh toán. Cảm ơn bạn!', 'laca');
/* translators: 1: formatted received amount, 2: formatted remaining amount */
$underpaid_template = __('Đã nhận %1$s, còn thiếu %2$s', 'laca');

$initial_state = ($paid > 0 && $paid < $total) ? 'underpaid' : 'pending';
$initial_status_text = $initial_state === 'underpaid'
    ? sprintf($underpaid_template, $paid_formatted, $remaining_formatted)
    : $pending_text;

$copy_label = __('Sao chép', 'laca');
$copied_label = __('Đã chép', 'laca');
/* translators: %s: field label that was copied */
$copied_announce = __('Đã sao chép %s', 'laca');
?>
<section
    class="ed-sepay"
    data-sepay-box
    data-context="<?php echo esc_attr($context); ?>"
    data-state="<?php echo esc_attr($initial_state); ?>"
    data-status-url="<?php echo esc_url($status_url); ?>"
    data-pending-text="<?php echo esc_attr($pending_text); ?>"
    data-paid-text="<?php echo esc_attr($paid_text); ?>"
    data-underpaid-text="<?php echo esc_attr($underpaid_template); ?>"
    data-currency-format="<?php echo esc_attr($currency_format); ?>"
    data-copy-text="<?php echo esc_attr($copy_label); ?>"
    data-copied-text="<?php echo esc_attr($copied_label); ?>"
    data-copied-announce="<?php echo esc_attr($copied_announce); ?>"
    aria-label="<?php esc_attr_e('Thông tin chuyển khoản ngân hàng', 'laca'); ?>"
>
    <div class="ed-sepay__header">
        <h2 class="ed-sepay__title"><?php esc_html_e('Chuyển khoản ngân hàng', 'laca'); ?></h2>
        <?php if ($context === 'order' && $hold_hours > 0) : ?>
            <p class="ed-sepay__hold ed-caption">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %d: number of hours the order is held */
                        __('Đơn được giữ trong %d giờ', 'laca'),
                        $hold_hours
                    )
                );
                ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="ed-sepay__grid">
        <?php if ($qr_url !== '') : ?>
            <div class="ed-sepay__qr" data-sepay-qr>
                <div class="ed-sepay__qr-frame">
                    <img
                        src="<?php echo esc_url($qr_url); ?>"
                        width="240"
                        height="240"
                        loading="eager"
                        decoding="async"
                        alt="<?php echo esc_attr($qr_alt); ?>"
                        class="ed-sepay__qr-img"
                    >
                </div>
                <p class="ed-sepay__qr-caption ed-caption">
                    <?php esc_html_e('Mở ứng dụng ngân hàng để quét mã VietQR', 'laca'); ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="ed-sepay__details">
            <dl class="ed-sepay__dl">
                <?php if ($bank_label !== '') : ?>
                    <div class="ed-sepay__row">
                        <dt class="ed-sepay__dt"><?php esc_html_e('Ngân hàng', 'laca'); ?></dt>
                        <dd class="ed-sepay__dd">
                            <span class="ed-sepay__value"><?php echo esc_html($bank_label); ?></span>
                        </dd>
                    </div>
                <?php endif; ?>

                <div class="ed-sepay__row">
                    <dt class="ed-sepay__dt"><?php esc_html_e('Số tài khoản', 'laca'); ?></dt>
                    <dd class="ed-sepay__dd">
                        <span class="ed-sepay__value ed-sepay__value--mono"><?php echo esc_html($account); ?></span>
                        <button
                            type="button"
                            class="ed-sepay__copy"
                            data-sepay-copy="<?php echo esc_attr($account); ?>"
                            data-sepay-field="<?php esc_attr_e('số tài khoản', 'laca'); ?>"
                            aria-label="<?php esc_attr_e('Sao chép số tài khoản', 'laca'); ?>"
                        >
                            <?php echo esc_html($copy_label); ?>
                        </button>
                    </dd>
                </div>

                <?php if ($holder !== '') : ?>
                    <div class="ed-sepay__row">
                        <dt class="ed-sepay__dt"><?php esc_html_e('Chủ tài khoản', 'laca'); ?></dt>
                        <dd class="ed-sepay__dd">
                            <span class="ed-sepay__value"><?php echo esc_html($holder); ?></span>
                        </dd>
                    </div>
                <?php endif; ?>

                <div class="ed-sepay__row">
                    <dt class="ed-sepay__dt"><?php esc_html_e('Số tiền', 'laca'); ?></dt>
                    <dd class="ed-sepay__dd">
                        <span class="ed-sepay__value ed-sepay__value--amount"><?php echo esc_html($amount_formatted); ?></span>
                        <button
                            type="button"
                            class="ed-sepay__copy"
                            data-sepay-copy="<?php echo esc_attr((string) $amount); ?>"
                            data-sepay-field="<?php esc_attr_e('số tiền', 'laca'); ?>"
                            aria-label="<?php esc_attr_e('Sao chép số tiền', 'laca'); ?>"
                        >
                            <?php echo esc_html($copy_label); ?>
                        </button>
                    </dd>
                </div>

                <div class="ed-sepay__row ed-sepay__row--code">
                    <dt class="ed-sepay__dt"><?php esc_html_e('Nội dung chuyển khoản', 'laca'); ?></dt>
                    <dd class="ed-sepay__dd">
                        <span class="ed-sepay__value ed-sepay__value--code"><?php echo esc_html($content); ?></span>
                        <button
                            type="button"
                            class="ed-sepay__copy"
                            data-sepay-copy="<?php echo esc_attr($content); ?>"
                            data-sepay-field="<?php esc_attr_e('nội dung chuyển khoản', 'laca'); ?>"
                            aria-label="<?php esc_attr_e('Sao chép nội dung chuyển khoản', 'laca'); ?>"
                        >
                            <?php echo esc_html($copy_label); ?>
                        </button>
                    </dd>
                </div>
            </dl>

            <p class="ed-sepay__note">
                <?php
                if ($context === 'project') {
                    esc_html_e('Trạng thái cập nhật sau khi hệ thống nhận tiền — tải lại trang để xem.', 'laca');
                } else {
                    esc_html_e('Nhập đúng nội dung chuyển khoản để hệ thống tự xác nhận trong 1–2 phút.', 'laca');
                }
                ?>
            </p>

            <?php if ($status_url !== '') : ?>
                <div
                    class="ed-sepay__status ed-sepay__status--<?php echo esc_attr($initial_state); ?>"
                    role="status"
                    aria-live="polite"
                    data-sepay-status
                >
                    <?php echo esc_html($initial_status_text); ?>
                </div>
            <?php endif; ?>

            <div class="screen-reader-text" aria-live="polite" data-sepay-copy-live></div>
        </div>
    </div>
</section>
