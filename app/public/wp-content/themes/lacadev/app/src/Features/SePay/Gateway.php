<?php

namespace App\Features\SePay;

/**
 * Cổng thanh toán chuyển khoản ngân hàng VietQR (SePay) cho WooCommerce.
 *
 * Chỉ được nạp khi WC_Payment_Gateway tồn tại. Sử dụng hoàn toàn API WC_Order (tương thích HPOS).
 */
class Gateway extends \WC_Payment_Gateway
{
    public const ID = Settings::GATEWAY_ID;

    public int $hold_hours = 24;

    public function __construct()
    {
        $this->id = self::ID;
        $this->icon = '';
        $this->has_fields = false;
        $this->method_title = __('Chuyển khoản ngân hàng (SePay)', 'laca');
        $this->method_description = __('Nhận chuyển khoản qua mã VietQR và tự động xác nhận đơn hàng khi SePay gửi webhook.', 'laca');
        $this->supports = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->enabled = (string) $this->get_option('enabled', 'no');
        $this->title = (string) $this->get_option('title', __('Chuyển khoản / quét mã QR', 'laca'));
        $this->description = (string) $this->get_option(
            'description',
            __('Quét mã VietQR hoặc chuyển khoản ngân hàng. Hệ thống tự động xác nhận trong 1–2 phút.', 'laca')
        );
        $this->hold_hours = max(0, (int) $this->get_option('hold_hours', 24));

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    /**
     * Đăng ký các hook hiển thị 1 lần duy nhất từ SePay::boot() (tránh lặp khi WC khởi tạo nhiều instance gateway).
     */
    public static function registerDisplayHooks(): void
    {
        add_action('woocommerce_thankyou_' . self::ID, [self::class, 'renderThankyouBox'], 10, 1);
        add_action('woocommerce_view_order', [self::class, 'renderViewOrderBox'], 5, 1);
        add_action('woocommerce_email_before_order_table', [self::class, 'renderEmailInstructions'], 10, 4);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled' => [
                'title'   => __('Bật/Tắt', 'laca'),
                'type'    => 'checkbox',
                'label'   => __('Bật chuyển khoản ngân hàng qua SePay', 'laca'),
                'default' => 'no',
            ],
            'title' => [
                'title'       => __('Tiêu đề', 'laca'),
                'type'        => 'text',
                'description' => __('Tên phương thức thanh toán hiển thị ở trang thanh toán.', 'laca'),
                'default'     => __('Chuyển khoản / quét mã QR', 'laca'),
                'desc_tip'    => true,
            ],
            'description' => [
                'title'       => __('Mô tả', 'laca'),
                'type'        => 'textarea',
                'description' => __('Mô tả ngắn hiển thị khi khách chọn phương thức này.', 'laca'),
                'default'     => __('Quét mã VietQR hoặc chuyển khoản ngân hàng. Hệ thống tự động xác nhận trong 1–2 phút.', 'laca'),
                'desc_tip'    => true,
            ],
            'hold_hours' => [
                'title'             => __('Thời gian giữ đơn (giờ)', 'laca'),
                'type'              => 'number',
                'description'       => __('Số giờ giữ đơn trước khi tự huỷ (mặc định 24 giờ; đặt 0 để không tự huỷ).', 'laca'),
                'default'           => '24',
                'custom_attributes' => [
                    'min'  => '0',
                    'max'  => '168',
                    'step' => '1',
                ],
            ],
        ];
    }

    public function is_available(): bool
    {
        if (!parent::is_available()) {
            return false;
        }

        if (!Settings::isConfigured()) {
            return false;
        }

        if (!function_exists('get_woocommerce_currency') || get_woocommerce_currency() !== 'VND') {
            return false;
        }

        return true;
    }

    /**
     * @param int $order_id
     * @return array{result:string,redirect?:string}
     */
    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);
        if (!$order instanceof \WC_Order) {
            return ['result' => 'failure'];
        }

        $order->update_status('on-hold', __('Chờ chuyển khoản qua SePay.', 'laca'));

        if (function_exists('wc_reduce_stock_levels')) {
            wc_reduce_stock_levels($order_id);
        }

        if (function_exists('WC') && WC()->cart) {
            WC()->cart->empty_cart();
        }

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url($order),
        ];
    }

    public static function renderThankyouBox(int $orderId): void
    {
        if (!function_exists('wc_get_order')) {
            return;
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order || $order->get_payment_method() !== self::ID) {
            return;
        }

        if ($order->is_paid() || in_array($order->get_status(), ['processing', 'completed'], true)) {
            echo '<div class="ed-sepay-paid-banner" role="status">'
                . esc_html__('Đã nhận thanh toán. Cảm ơn bạn!', 'laca')
                . '</div>';

            return;
        }

        $args = self::buildBoxArgs($order);
        if ($args === null) {
            return;
        }

        get_template_part('template-parts/sepay-payment-box', null, $args);
    }

    public static function renderViewOrderBox(int $orderId): void
    {
        if (!function_exists('wc_get_order')) {
            return;
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order || $order->get_payment_method() !== self::ID) {
            return;
        }

        // Chỉ hiện khung chuyển khoản khi đơn chưa thanh toán.
        if (!in_array($order->get_status(), ['pending', 'on-hold'], true)) {
            return;
        }

        $args = self::buildBoxArgs($order);
        if ($args === null) {
            return;
        }

        get_template_part('template-parts/sepay-payment-box', null, $args);
    }

    /**
     * Chèn hướng dẫn chuyển khoản và mã QR vào email "Đơn hàng đang tạm giữ" gửi khách.
     *
     * @param \WC_Order $order
     * @param bool      $sentToAdmin
     * @param bool      $plainText
     * @param mixed     $email
     */
    public static function renderEmailInstructions($order, bool $sentToAdmin, bool $plainText, $email): void
    {
        if ($sentToAdmin || !$order instanceof \WC_Order || $order->get_payment_method() !== self::ID) {
            return;
        }

        if (!is_object($email) || ($email->id ?? '') !== 'customer_on_hold_order') {
            return;
        }

        if (!Settings::isConfigured()) {
            return;
        }

        $total = (int) round((float) $order->get_total());
        $paid = (int) $order->get_meta(PaymentMatcher::META_PAID, true);
        $amount = max(0, $total - $paid);
        if ($amount <= 0) {
            $amount = $total;
        }

        $code = QrBuilder::buildOrderCode($order->get_id());
        $content = QrBuilder::buildTransferContent($code);
        $qrUrl = QrBuilder::buildUrl($amount, $content);
        $bankLabel = Settings::getBankLabel();
        $account = Settings::getEffectiveAccount();
        $holder = Settings::getAccountHolder();
        /* translators: %s: formatted VND amount */
        $amountFormatted = sprintf(__('%sđ', 'laca'), number_format_i18n($amount));

        if ($plainText) {
            echo "\n" . wp_strip_all_tags(__('THÔNG TIN CHUYỂN KHOẢN', 'laca')) . "\n";
            echo wp_strip_all_tags(__('Ngân hàng:', 'laca')) . ' ' . wp_strip_all_tags($bankLabel) . "\n";
            echo wp_strip_all_tags(__('Số tài khoản:', 'laca')) . ' ' . wp_strip_all_tags($account) . "\n";
            if ($holder !== '') {
                echo wp_strip_all_tags(__('Chủ tài khoản:', 'laca')) . ' ' . wp_strip_all_tags($holder) . "\n";
            }
            echo wp_strip_all_tags(__('Số tiền:', 'laca')) . ' ' . wp_strip_all_tags($amountFormatted) . "\n";
            echo wp_strip_all_tags(__('Nội dung chuyển khoản:', 'laca')) . ' ' . wp_strip_all_tags($content) . "\n";
            echo wp_strip_all_tags(__('Nhập đúng nội dung chuyển khoản để hệ thống tự xác nhận trong 1–2 phút.', 'laca')) . "\n\n";

            return;
        }

        /* translators: %s: transfer content code */
        $qrAlt = sprintf(__('Mã QR chuyển khoản %s', 'laca'), $content);
        ?>
        <div style="margin:0 0 24px;padding:20px;border:1px solid #e9e9e9;background:#f7f7f5;">
            <h2 style="margin:0 0 12px;font-size:16px;color:#121212;"><?php esc_html_e('Thông tin chuyển khoản', 'laca'); ?></h2>
            <?php if ($qrUrl !== '') : ?>
                <p style="margin:0 0 16px;">
                    <img src="<?php echo esc_url($qrUrl); ?>" width="220" height="220" alt="<?php echo esc_attr($qrAlt); ?>" style="display:block;border:1px solid #e9e9e9;background:#ffffff;">
                </p>
            <?php endif; ?>
            <table cellspacing="0" cellpadding="6" border="0" style="width:100%;border-collapse:collapse;font-size:14px;color:#121212;">
                <tr>
                    <td style="padding:6px 0;color:#767676;width:40%;"><?php esc_html_e('Ngân hàng', 'laca'); ?></td>
                    <td style="padding:6px 0;font-weight:600;"><?php echo esc_html($bankLabel); ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#767676;"><?php esc_html_e('Số tài khoản', 'laca'); ?></td>
                    <td style="padding:6px 0;font-weight:600;"><?php echo esc_html($account); ?></td>
                </tr>
                <?php if ($holder !== '') : ?>
                    <tr>
                        <td style="padding:6px 0;color:#767676;"><?php esc_html_e('Chủ tài khoản', 'laca'); ?></td>
                        <td style="padding:6px 0;font-weight:600;"><?php echo esc_html($holder); ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td style="padding:6px 0;color:#767676;"><?php esc_html_e('Số tiền', 'laca'); ?></td>
                    <td style="padding:6px 0;font-weight:700;"><?php echo esc_html($amountFormatted); ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#767676;"><?php esc_html_e('Nội dung chuyển khoản', 'laca'); ?></td>
                    <td style="padding:6px 0;font-weight:700;"><?php echo esc_html($content); ?></td>
                </tr>
            </table>
            <p style="margin:12px 0 0;font-size:13px;color:#333333;">
                <?php esc_html_e('Nhập đúng nội dung chuyển khoản để hệ thống tự xác nhận trong 1–2 phút.', 'laca'); ?>
            </p>
        </div>
        <?php
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function buildBoxArgs(\WC_Order $order): ?array
    {
        if (!Settings::isConfigured()) {
            return null;
        }

        if (!in_array($order->get_status(), ['pending', 'on-hold'], true)) {
            return null;
        }

        $total = (int) round((float) $order->get_total());
        $paid = max(0, (int) $order->get_meta(PaymentMatcher::META_PAID, true));
        $remaining = max(0, $total - $paid);
        $amount = $remaining > 0 ? $remaining : $total;

        $code = QrBuilder::buildOrderCode($order->get_id());
        $content = QrBuilder::buildTransferContent($code);
        $qrUrl = QrBuilder::buildUrl($amount, $content);

        $statusUrl = add_query_arg(
            [
                'order_id' => $order->get_id(),
                'key'      => $order->get_order_key(),
            ],
            rest_url(OrderStatusController::NAMESPACE . OrderStatusController::ROUTE)
        );

        $gatewaySettings = get_option('woocommerce_' . self::ID . '_settings', []);
        $holdHours = (is_array($gatewaySettings) && array_key_exists('hold_hours', $gatewaySettings) && $gatewaySettings['hold_hours'] !== '')
            ? max(0, (int) $gatewaySettings['hold_hours'])
            : 24;

        return [
            'amount'     => $amount,
            'total'      => $total,
            'paid'       => $paid,
            'content'    => $content,
            'qr_url'     => $qrUrl,
            'bank_label' => Settings::getBankLabel(),
            'account'    => Settings::getEffectiveAccount(),
            'holder'     => Settings::getAccountHolder(),
            'status_url' => $statusUrl,
            'hold_hours' => $holdHours,
            'context'    => 'order',
        ];
    }
}
