<?php

namespace App\Features\SePay;

/**
 * Điểm khởi động tính năng SePay (VietQR + Webhook + WooCommerce Gateway + Portal + Reconcile).
 *
 * Mọi tham chiếu tới WooCommerce đều được bọc sau class_exists()/function_exists()
 * để không gây fatal khi WooCommerce tắt.
 */
final class SePay
{
    public const CRON_CANCEL_EXPIRED = 'laca_sepay_cancel_expired';
    public const CRON_NOTIFY = 'laca_sepay_notify';
    public const CRON_RECONCILE = 'laca_sepay_reconcile';
    public const CRON_PRUNE = 'laca_sepay_prune';
    public const CRON_RETRY = 'laca_sepay_retry';
    public const META_EXPIRY_NOTED = '_laca_sepay_expiry_noted';

    private TransactionStore $store;
    private PaymentMatcher $matcher;

    public function __construct()
    {
        $this->store = new TransactionStore();
        $this->matcher = new PaymentMatcher($this->store);
    }

    public function boot(): void
    {
        $store = $this->store;
        $matcher = $this->matcher;

        add_action('admin_init', [$store, 'maybeInstall']);

        if (is_admin()) {
            (new AdminPage($store, new Reconciler($store, $matcher)))->register();
        }

        add_action('rest_api_init', static function () use ($store, $matcher): void {
            (new WebhookController($store, $matcher))->registerRoutes();
            (new OrderStatusController())->registerRoutes();
        });

        add_action('wp_enqueue_scripts', [$this, 'enqueuePortalStyles'], 25);

        add_action(self::CRON_CANCEL_EXPIRED, [$this, 'cancelExpiredOrders']);
        if (!wp_next_scheduled(self::CRON_CANCEL_EXPIRED)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CRON_CANCEL_EXPIRED);
        }

        add_action(self::CRON_NOTIFY, [$this, 'handleNotify'], 10, 1);
        add_action(self::CRON_RETRY, [$this, 'handleRetry'], 10, 1);

        add_action(self::CRON_RECONCILE, [$this, 'runReconcile']);
        if (Settings::getApiToken() !== null) {
            if (!wp_next_scheduled(self::CRON_RECONCILE)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CRON_RECONCILE);
            }
        } elseif (wp_next_scheduled(self::CRON_RECONCILE)) {
            wp_clear_scheduled_hook(self::CRON_RECONCILE);
        }

        add_action(self::CRON_PRUNE, [$this, 'pruneOldTransactions']);
        if (!wp_next_scheduled(self::CRON_PRUNE)) {
            wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', self::CRON_PRUNE);
        }

        add_action('switch_theme', static function (): void {
            wp_clear_scheduled_hook(self::CRON_CANCEL_EXPIRED);
            wp_clear_scheduled_hook(self::CRON_RECONCILE);
            wp_clear_scheduled_hook(self::CRON_PRUNE);
            wp_clear_scheduled_hook(self::CRON_RETRY);
        });

        if (class_exists('WC_Payment_Gateway')) {
            add_filter('woocommerce_payment_gateways', static function (array $gateways): array {
                $gateways[] = Gateway::class;

                return $gateways;
            });

            Gateway::registerDisplayHooks();
        }

        add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry): void {
            if (
                class_exists('WC_Payment_Gateway')
                && class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')
                && is_object($registry)
                && method_exists($registry, 'register')
            ) {
                $registry->register(new GatewayBlocks());
            }
        });
    }

    /**
     * Nạp stylesheet riêng cho khung VietQR trên trang Client Portal (không đẩy thêm vào theme.css).
     */
    public function enqueuePortalStyles(): void
    {
        if (!is_page_template('page_templates/template-client-portal.php')) {
            return;
        }

        $themeRootDir = dirname(get_stylesheet_directory());
        $themeRootUri = dirname(get_stylesheet_directory_uri());
        $cssPath = $themeRootDir . '/dist/styles/sepay.css';

        if (file_exists($cssPath)) {
            wp_enqueue_style(
                'theme-sepay-css',
                $themeRootUri . '/dist/styles/sepay.css',
                ['theme-css-bundle'],
                (string) filemtime($cssPath)
            );
        }
    }

    /**
     * Gửi thông báo bất đồng bộ (Telegram + Email) qua ProjectNotificationHandler.
     */
    public function handleNotify(int $rowId): void
    {
        if (!class_exists(\App\Settings\LacaTools\ProjectNotificationHandler::class)) {
            return;
        }

        $row = $this->store->findById($rowId);
        if ($row === null) {
            return;
        }

        $status = (string) ($row['status'] ?? '');
        if (!in_array($status, ['matched', 'underpaid', 'unmatched', 'paid_cancelled', 'needs_review', 'error'], true)) {
            return;
        }

        $amount = max(0, (int) ($row['amount'] ?? 0));
        /* translators: %s: formatted VND amount */
        $amountStr = sprintf(__('%sđ', 'laca'), number_format_i18n($amount));
        $objectType = (string) ($row['object_type'] ?? '');
        $objectId = max(0, (int) ($row['object_id'] ?? 0));
        $reference = trim((string) ($row['reference_code'] ?? ''));
        $gateway = trim((string) ($row['gateway'] ?? ''));
        $refParts = array_filter([$gateway, $reference], static fn (string $v): bool => $v !== '');
        $refLabel = $refParts !== [] ? implode(' · ', $refParts) : 'SePay';

        if ($objectType === 'order' && $objectId > 0) {
            /* translators: %d: WooCommerce order ID */
            $targetLabel = sprintf(__('Đơn #%d', 'laca'), $objectId);
        } elseif ($objectType === 'project' && $objectId > 0) {
            $projectTitle = get_the_title($objectId);
            $targetLabel = $projectTitle !== ''
                /* translators: 1: project ID, 2: project title */
                ? sprintf(__('Dự án #%1$d (%2$s)', 'laca'), $objectId, $projectTitle)
                /* translators: %d: project ID */
                : sprintf(__('Dự án #%d', 'laca'), $objectId);
        } else {
            $targetLabel = __('Không rõ đối tượng', 'laca');
        }

        if ($status === 'matched') {
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: order or project label, 3: gateway and reference code */
                __('SePay: nhận %1$s cho %2$s (%3$s)', 'laca'),
                $amountStr,
                $targetLabel,
                $refLabel
            );
        } elseif ($status === 'underpaid') {
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: order or project label, 3: gateway and reference code */
                __('SePay: nhận thiếu %1$s cho %2$s (%3$s)', 'laca'),
                $amountStr,
                $targetLabel,
                $refLabel
            );
        } elseif ($status === 'paid_cancelled') {
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: order label, 3: gateway and reference code */
                __('SePay: nhận %1$s cho %2$s đã huỷ (%3$s) — cần kiểm tra thủ công', 'laca'),
                $amountStr,
                $targetLabel,
                $refLabel
            );
        } elseif ($status === 'needs_review') {
            $snippet = mb_substr(trim((string) ($row['content'] ?? '')), 0, 80);
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: transfer content snippet, 3: gateway and reference code */
                __('SePay: giao dịch cần kiểm tra %1$s (thiếu mã tham chiếu hoặc dữ liệu đối chiếu) — nội dung "%2$s" (%3$s)', 'laca'),
                $amountStr,
                $snippet !== '' ? $snippet : '—',
                $refLabel
            );
        } elseif ($status === 'error') {
            $snippet = mb_substr(trim((string) ($row['content'] ?? '')), 0, 80);
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: transfer content snippet, 3: gateway and reference code */
                __('SePay: xử lý thất bại sau nhiều lần thử %1$s — nội dung "%2$s" (%3$s), vui lòng kiểm tra thủ công', 'laca'),
                $amountStr,
                $snippet !== '' ? $snippet : '—',
                $refLabel
            );
        } else {
            $snippet = mb_substr(trim((string) ($row['content'] ?? '')), 0, 80);
            $msg = sprintf(
                /* translators: 1: formatted amount, 2: transfer content snippet, 3: gateway and reference code */
                __('SePay: giao dịch chưa khớp %1$s — nội dung "%2$s" (%3$s)', 'laca'),
                $amountStr,
                $snippet !== '' ? $snippet : '—',
                $refLabel
            );
        }

        $intro = __('[LacaDev SePay] Thông báo giao dịch chuyển khoản', 'laca');
        (new \App\Settings\LacaTools\ProjectNotificationHandler())->sendNotificationsFiltered(
            [$msg],
            ['telegram', 'email'],
            $intro
        );
    }

    /**
     * Xử lý lại dòng giao dịch ở trạng thái `retry` (do lần trước không lấy được khoá MySQL sau 5s).
     */
    public function handleRetry(int $rowId): void
    {
        $row = $this->store->findById($rowId);
        if ($row === null || (string) ($row['status'] ?? '') !== 'retry') {
            return;
        }

        $tx = $this->rebuildPayloadFromRow($row);

        try {
            $this->matcher->match($rowId, $tx);
        } catch (\Throwable $e) {
            error_log('[laca-sepay] Retry match error row #' . $rowId . ': ' . $e->getMessage());
            $this->store->updateStatus($rowId, 'error');
            $this->matcher->scheduleNotify($rowId, 'error');
        }
    }

    /**
     * Dựng lại payload chuẩn cho PaymentMatcher từ cột `raw` (fallback cột tóm tắt nếu `raw` rỗng).
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function rebuildPayloadFromRow(array $row): array
    {
        $source = (string) ($row['source'] ?? 'webhook');
        $rawJson = isset($row['raw']) && is_string($row['raw']) ? trim($row['raw']) : '';
        $decoded = $rawJson !== '' ? json_decode($rawJson, true) : null;

        if (is_array($decoded)) {
            if ($source === 'api') {
                return [
                    'id'              => 0,
                    'external_uuid'   => (string) ($row['external_uuid'] ?? ($decoded['id'] ?? '')),
                    'gateway'         => (string) ($decoded['bank_brand_name'] ?? ($decoded['gateway'] ?? ($row['gateway'] ?? ''))),
                    'accountNumber'   => (string) ($decoded['account_number'] ?? ($decoded['accountNumber'] ?? ($row['account_number'] ?? ''))),
                    'subAccount'      => (string) ($decoded['va'] ?? ($decoded['sub_account'] ?? ($decoded['subAccount'] ?? ''))),
                    'transferType'    => 'in',
                    'transferAmount'  => max(0, (int) round((float) ($decoded['amount_in'] ?? ($row['amount'] ?? 0)))),
                    'code'            => array_key_exists('code', $decoded) ? $decoded['code'] : ($row['code'] ?? null),
                    'content'         => (string) ($decoded['transaction_content'] ?? ($decoded['content'] ?? ($row['content'] ?? ''))),
                    'referenceCode'   => (string) ($decoded['reference_number'] ?? ($decoded['referenceCode'] ?? ($row['reference_code'] ?? ''))),
                    'transactionDate' => (string) ($decoded['transaction_date'] ?? ($row['transaction_date'] ?? '')),
                ];
            }

            return $decoded;
        }

        return [
            'id'              => isset($row['sepay_id']) && $row['sepay_id'] !== null ? (int) $row['sepay_id'] : 0,
            'external_uuid'   => (string) ($row['external_uuid'] ?? ''),
            'gateway'         => (string) ($row['gateway'] ?? ''),
            'accountNumber'   => (string) ($row['account_number'] ?? ''),
            'subAccount'      => '',
            'transferType'    => (string) ($row['transfer_type'] ?? 'in'),
            'transferAmount'  => max(0, (int) ($row['amount'] ?? 0)),
            'code'            => array_key_exists('code', $row) ? $row['code'] : null,
            'content'         => (string) ($row['content'] ?? ''),
            'referenceCode'   => (string) ($row['reference_code'] ?? ''),
            'transactionDate' => (string) ($row['transaction_date'] ?? ''),
        ];
    }

    /**
     * Cron hằng ngày đặt `raw = NULL` cho các dòng giao dịch cũ hơn 90 ngày (giữ lại các cột tóm tắt).
     */
    public function pruneOldTransactions(): void
    {
        $this->store->pruneOldRaw(90);
    }

    /**
     * Cron theo giờ đối soát giao dịch qua SePay API v2 (chỉ chạy khi có API token).
     */
    public function runReconcile(): void
    {
        if (Settings::getApiToken() === null) {
            return;
        }

        (new Reconciler($this->store, $this->matcher))->run();
    }

    /**
     * Cron theo giờ tự huỷ đơn SePay (on-hold/pending) quá thời gian giữ đơn mà chưa nhận thanh toán.
     * Đơn đã nhận một phần (_laca_sepay_paid > 0) không tự huỷ, chỉ ghi chú 1 lần và bị loại khỏi các lần truy vấn sau.
     */
    public function cancelExpiredOrders(): void
    {
        if (!function_exists('wc_get_orders')) {
            return;
        }

        $gatewaySettings = get_option('woocommerce_' . Settings::GATEWAY_ID . '_settings', []);
        $holdHours = (is_array($gatewaySettings) && array_key_exists('hold_hours', $gatewaySettings) && $gatewaySettings['hold_hours'] !== '')
            ? max(0, (int) $gatewaySettings['hold_hours'])
            : 24;

        if ($holdHours <= 0) {
            return;
        }

        $cutoff = time() - ($holdHours * HOUR_IN_SECONDS);
        $orders = wc_get_orders([
            'payment_method' => Settings::GATEWAY_ID,
            'status'         => ['on-hold', 'pending'],
            'date_created'   => '<' . $cutoff,
            'limit'          => 50,
            'return'         => 'objects',
            'meta_query'     => [
                [
                    'key'     => self::META_EXPIRY_NOTED,
                    'compare' => 'NOT EXISTS',
                ],
            ],
        ]);

        if (!is_array($orders) || $orders === []) {
            return;
        }

        foreach ($orders as $order) {
            if (!$order instanceof \WC_Order || $order->get_payment_method() !== Settings::GATEWAY_ID) {
                continue;
            }

            $paid = max(0, (int) $order->get_meta(PaymentMatcher::META_PAID, true));
            if ($paid > 0) {
                if (!$order->get_meta(self::META_EXPIRY_NOTED, true)) {
                    /* translators: %s: formatted VND amount */
                    $paidFormatted = sprintf(__('%sđ', 'laca'), number_format_i18n($paid));
                    $order->add_order_note(
                        sprintf(
                            /* translators: 1: hold hours, 2: formatted partial paid amount */
                            __('SePay: đơn đã quá %1$d giờ nhưng đã nhận một phần (%2$s). Không tự huỷ, vui lòng xử lý thủ công.', 'laca'),
                            $holdHours,
                            $paidFormatted
                        )
                    );
                    $order->update_meta_data(self::META_EXPIRY_NOTED, '1');
                    $order->save();
                }
                continue;
            }

            $order->update_status(
                'cancelled',
                sprintf(
                    /* translators: %d: hold hours */
                    __('SePay: quá %d giờ chưa nhận chuyển khoản, tự huỷ đơn.', 'laca'),
                    $holdHours
                )
            );
        }
    }
}
