<?php

namespace App\Features\SePay;

/**
 * Tách mã thanh toán từ giao dịch SePay và khớp với đơn hàng WooCommerce (Đợt 1).
 *
 * Chỉ dùng API WC_Order (tương thích hoàn toàn với HPOS), không dùng get_post_meta cho đơn hàng.
 */
final class PaymentMatcher
{
    public const META_PAID = '_laca_sepay_paid';
    public const META_TX_IDS = '_laca_sepay_tx_ids';
    public const META_REFS = '_laca_sepay_refs';

    private TransactionStore $store;

    public function __construct(TransactionStore $store)
    {
        $this->store = $store;
    }

    /**
     * Tách mã thanh toán từ trường `code` (ưu tiên) hoặc từ `content`.
     *
     * @return array{type:string,prefix:string,id:int,raw_code:string}|null
     */
    public function extractCode(?string $code, string $content): ?array
    {
        $orderPrefix = Settings::getOrderPrefix();
        $projectPrefix = Settings::getProjectPrefix();

        $prefixMap = [
            strtoupper($orderPrefix)   => 'order',
            strtoupper($projectPrefix) => 'project',
        ];

        $quoted = array_map(static fn (string $p): string => preg_quote($p, '/'), array_keys($prefixMap));
        $pattern = '/\b(' . implode('|', $quoted) . ')\s*-?\s*(\d{1,10})\b/i';

        $parse = static function (string $text) use ($pattern, $prefixMap): ?array {
            if ($text === '') {
                return null;
            }
            if (!preg_match($pattern, $text, $matches)) {
                return null;
            }
            $matchedPrefix = strtoupper($matches[1]);
            $id = (int) $matches[2];
            if ($id <= 0 || !isset($prefixMap[$matchedPrefix])) {
                return null;
            }

            return [
                'type'     => $prefixMap[$matchedPrefix],
                'prefix'   => $matchedPrefix,
                'id'       => $id,
                'raw_code' => $matchedPrefix . $id,
            ];
        };

        // `code` có thể là null (khác chuỗi rỗng) → kiểm chặt === null.
        if ($code !== null && trim($code) !== '') {
            $parsed = $parse(trim($code));
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return $parse($content);
    }

    /**
     * Khớp một giao dịch đã lưu trong TransactionStore.
     *
     * @param array<string,mixed> $tx Payload giao dịch SePay.
     * @return string Trạng thái sau khi xử lý.
     */
    public function match(int $rowId, array $tx): string
    {
        if (!$this->isExpectedReceivingAccount($tx)) {
            $this->store->updateStatus($rowId, 'other_account');

            return 'other_account';
        }

        $rawCode = array_key_exists('code', $tx) && $tx['code'] !== null ? (string) $tx['code'] : null;
        $content = (string) ($tx['content'] ?? '');

        $parsed = $this->extractCode($rawCode, $content);
        if ($parsed === null) {
            $this->store->updateStatus($rowId, 'unmatched');
            $this->scheduleNotify($rowId, 'unmatched');

            return 'unmatched';
        }

        if ($parsed['type'] === 'order') {
            $result = $this->matchOrder($rowId, $parsed['id'], $tx);
            $this->scheduleNotify($rowId, $result);

            return $result;
        }

        if ($parsed['type'] === 'project') {
            $result = $this->matchProject($rowId, $parsed['id'], $tx);
            $this->scheduleNotify($rowId, $result);

            return $result;
        }

        $this->store->updateStatus($rowId, 'unmatched');
        $this->scheduleNotify($rowId, 'unmatched');

        return 'unmatched';
    }

    /**
     * Lên lịch gửi thông báo không đồng bộ (Telegram + Email) sau khi khớp/không khớp giao dịch.
     */
    public function scheduleNotify(int $rowId, string $status): void
    {
        if (!in_array($status, ['matched', 'underpaid', 'unmatched', 'paid_cancelled', 'needs_review'], true)) {
            return;
        }

        if (function_exists('wp_schedule_single_event')) {
            wp_schedule_single_event(time(), SePay::CRON_NOTIFY, [$rowId]);
        }
    }

    /**
     * Khoá nguyên tử theo đối tượng (`add_option` → UNIQUE `option_name`) để 2 tiến trình đồng thời
     * (webhook + cron đối soát) không cùng đọc-cộng-ghi `_laca_sepay_paid` / `payment_history`.
     *
     * @param callable():string $callback
     */
    private function withObjectLock(string $type, int $objectId, callable $callback): string
    {
        global $wpdb;

        $lockKey = 'laca_sepay_lock_' . sanitize_key($type) . '_' . $objectId;
        $acquired = false;
        $maxRetries = 10;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            wp_cache_delete($lockKey, 'options');
            wp_cache_delete('notoptions', 'options');

            if (add_option($lockKey, time(), '', 'no')) {
                $acquired = true;
                break;
            }

            // Khoá cũ quá 30 giây coi như tiến trình trước đã chết → xoá và thử lấy lại.
            $existingTs = $wpdb->get_var(
                $wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $lockKey)
            );
            if ($existingTs !== null && (time() - (int) $existingTs) > 30) {
                delete_option($lockKey);
                wp_cache_delete($lockKey, 'options');
                wp_cache_delete('notoptions', 'options');
                if (add_option($lockKey, time(), '', 'no')) {
                    $acquired = true;
                    break;
                }
            }

            if ($attempt < $maxRetries) {
                usleep(200000);
            }
        }

        if (!$acquired) {
            throw new \RuntimeException(sprintf('Could not acquire SePay lock for %s #%d', $type, $objectId));
        }

        try {
            return $callback();
        } finally {
            delete_option($lockKey);
            wp_cache_delete($lockKey, 'options');
        }
    }

    /**
     * Ghi nhận thanh toán cho dự án (`DA{id}`) vào Carbon Fields `payment_history`
     * và tính lại `_payment_status` qua `ProjectPaymentService::recalculate()`.
     *
     * @param array<string,mixed> $tx
     */
    private function matchProject(int $rowId, int $projectId, array $tx): string
    {
        return $this->withObjectLock('project', $projectId, function () use ($rowId, $projectId, $tx): string {
            clean_post_cache($projectId);
            wp_cache_delete($projectId, 'post_meta');

            $post = get_post($projectId);
            if (!$post instanceof \WP_Post || $post->post_type !== 'project' || in_array($post->post_status, ['trash', 'auto-draft'], true)) {
                $this->store->updateStatus($rowId, 'unmatched');

                return 'unmatched';
            }

            $amount = max(0, (int) ($tx['transferAmount'] ?? 0));
            if ($amount <= 0) {
                $this->store->updateStatus($rowId, 'unmatched', 'project', $projectId);

                return 'unmatched';
            }

            $sepayId = max(0, (int) ($tx['id'] ?? 0));
            $externalUuid = sanitize_text_field((string) ($tx['external_uuid'] ?? ''));
            $referenceCode = sanitize_text_field((string) ($tx['referenceCode'] ?? ''));
            $refToken = $referenceCode !== ''
                ? $referenceCode
                : ($sepayId > 0 ? 'sepay-' . $sepayId : ($externalUuid !== '' ? $externalUuid : 'row-' . $rowId));

            $rows = function_exists('carbon_get_post_meta') ? carbon_get_post_meta($projectId, 'payment_history') : [];
            if (!is_array($rows)) {
                $rows = [];
            }

            // Chống trùng lớp 2: bỏ qua nếu lịch sử thanh toán đã có dòng chứa referenceCode/refToken này.
            foreach ($rows as $existing) {
                $note = is_array($existing) ? (string) ($existing['pay_note'] ?? '') : '';
                if ($refToken !== '' && $note !== '' && stripos($note, $refToken) !== false) {
                    $this->store->updateStatus($rowId, 'duplicate_paid', 'project', $projectId);

                    return 'duplicate_paid';
                }
            }

            $payDate = $this->extractDateYmd((string) ($tx['transactionDate'] ?? ''));
            $rows[] = [
                'pay_date'   => $payDate,
                'pay_amount' => (string) $amount,
                'pay_note'   => 'SePay ' . $refToken,
            ];

            if (function_exists('carbon_set_post_meta')) {
                carbon_set_post_meta($projectId, 'payment_history', $rows);
            }

            if (class_exists(\App\Features\ProjectManagement\ProjectPaymentService::class)) {
                (new \App\Features\ProjectManagement\ProjectPaymentService())->recalculate($projectId);
            }

            $this->store->updateStatus($rowId, 'matched', 'project', $projectId);

            return 'matched';
        });
    }

    private function extractDateYmd(string $datetime): string
    {
        $trimmed = trim($datetime);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $trimmed, $m)) {
            return $m[1];
        }

        $ts = $trimmed !== '' ? strtotime($trimmed) : false;

        return false !== $ts ? gmdate('Y-m-d', $ts) : current_time('Y-m-d');
    }

    /**
     * Kiểm tra tài khoản nhận tiền trong webhook có khớp tài khoản/VA đã cấu hình hay không.
     *
     * @param array<string,mixed> $tx
     */
    private function isExpectedReceivingAccount(array $tx): bool
    {
        $txAccount = Settings::sanitizeAccount((string) ($tx['accountNumber'] ?? ''));
        $txSubAccount = Settings::sanitizeAccount((string) ($tx['subAccount'] ?? ''));

        $cfgAccount = Settings::getAccountNumber();
        $cfgVa = Settings::getVaNumber();

        if ($cfgVa !== '') {
            if ($txSubAccount !== '' && $txSubAccount === $cfgVa) {
                return true;
            }

            return $cfgAccount !== '' && $txAccount !== '' && $txAccount === $cfgAccount;
        }

        return $cfgAccount !== '' && $txAccount !== '' && $txAccount === $cfgAccount;
    }

    /**
     * @param array<string,mixed> $tx
     */
    private function matchOrder(int $rowId, int $orderId, array $tx): string
    {
        if (!function_exists('wc_get_order')) {
            $this->store->updateStatus($rowId, 'unmatched');

            return 'unmatched';
        }

        return $this->withObjectLock('order', $orderId, function () use ($rowId, $orderId, $tx): string {
            // Xoá cache đơn hàng cục bộ để luôn đọc số tiền `_laca_sepay_paid` mới nhất sau khi tiến trình trước nhả khoá.
            wp_cache_delete('order-' . $orderId, 'orders');
            wp_cache_delete($orderId, 'order_meta');

            $order = wc_get_order($orderId);
            if (!$order instanceof \WC_Order || $order->get_payment_method() !== Settings::GATEWAY_ID) {
                $this->store->updateStatus($rowId, 'unmatched');

                return 'unmatched';
            }

            $status = $order->get_status();
            $amount = max(0, (int) ($tx['transferAmount'] ?? 0));
            $sepayId = max(0, (int) ($tx['id'] ?? 0));
            $gatewayName = sanitize_text_field((string) ($tx['gateway'] ?? ''));
            $referenceCode = sanitize_text_field((string) ($tx['referenceCode'] ?? ''));
            $txRef = $referenceCode !== '' ? $referenceCode : ('sepay-' . $sepayId);
            $bankDisplay = $gatewayName !== '' ? $gatewayName : 'SePay';

            if (in_array($status, ['processing', 'completed'], true)) {
                $order->add_order_note(
                    sprintf(
                        /* translators: 1: formatted amount, 2: bank name, 3: transaction reference code */
                        __('SePay: nhận giao dịch trùng %1$s qua %2$s, mã GD %3$s (đơn đã thanh toán trước đó).', 'laca'),
                        $this->formatVnd($amount),
                        $bankDisplay,
                        $txRef
                    )
                );
                $this->store->updateStatus($rowId, 'duplicate_paid', 'order', $orderId);

                return 'duplicate_paid';
            }

            if (!in_array($status, ['pending', 'on-hold', 'cancelled'], true)) {
                $this->store->updateStatus($rowId, 'unmatched', 'order', $orderId);

                return 'unmatched';
            }

            if ($status === 'cancelled') {
                $refDate = $order->get_date_modified() ?: $order->get_date_created();
                if ($refDate && (time() - $refDate->getTimestamp()) > 7 * DAY_IN_SECONDS) {
                    $this->store->updateStatus($rowId, 'unmatched', 'order', $orderId);

                    return 'unmatched';
                }
            }

            $txIds = $order->get_meta(self::META_TX_IDS, true);
            if (!is_array($txIds)) {
                $txIds = [];
            }
            $txIds = array_map('intval', $txIds);

            $refs = $order->get_meta(self::META_REFS, true);
            if (!is_array($refs)) {
                $refs = [];
            }
            $refs = array_values(array_filter(array_map('strval', $refs), static fn (string $v): bool => $v !== ''));

            $externalUuid = sanitize_text_field((string) ($tx['external_uuid'] ?? ''));
            $refKey = $referenceCode !== ''
                ? $referenceCode
                : ($externalUuid !== '' ? 'uuid:' . $externalUuid : '');

            // Chống cộng dồn trùng ở cấp đơn hàng theo sepay_id hoặc mã tham chiếu (webhook ↔ API v2).
            if ($sepayId > 0 && in_array($sepayId, $txIds, true)) {
                $this->store->updateStatus($rowId, 'duplicate_paid', 'order', $orderId);

                return 'duplicate_paid';
            }
            if ($refKey !== '' && in_array($refKey, $refs, true)) {
                $this->store->updateStatus($rowId, 'duplicate_ref', 'order', $orderId);

                return 'duplicate_ref';
            }

            $paid = (int) $order->get_meta(self::META_PAID, true) + $amount;
            if ($sepayId > 0) {
                $txIds[] = $sepayId;
            }
            if ($refKey !== '') {
                $refs[] = $refKey;
            }

            $order->update_meta_data(self::META_PAID, $paid);
            $order->update_meta_data(self::META_TX_IDS, array_values(array_unique($txIds)));
            $order->update_meta_data(self::META_REFS, array_values(array_unique($refs)));
            $order->save();

            $orderTotal = (int) round((float) $order->get_total());

            if ($paid >= $orderTotal) {
                if ($status === 'cancelled') {
                    $order->add_order_note(
                        sprintf(
                            /* translators: 1: formatted total paid, 2: bank name, 3: transaction reference code */
                            __('Cảnh báo SePay: đơn đã huỷ nhưng nhận đủ %1$s qua %2$s, mã GD %3$s. Không tự mở lại đơn vì tồn kho đã hoàn, vui lòng kiểm tra thủ công.', 'laca'),
                            $this->formatVnd($paid),
                            $bankDisplay,
                            $txRef
                        )
                    );
                    $this->store->updateStatus($rowId, 'paid_cancelled', 'order', $orderId);

                    return 'paid_cancelled';
                }

                $order->payment_complete($txRef);
                $order->add_order_note(
                    sprintf(
                        /* translators: 1: formatted amount, 2: bank name, 3: transaction reference code */
                        __('SePay: đã nhận %1$s qua %2$s, mã GD %3$s', 'laca'),
                        $this->formatVnd($amount),
                        $bankDisplay,
                        $txRef
                    )
                );

                if ($paid > $orderTotal) {
                    $excess = $paid - $orderTotal;
                    $order->add_order_note(
                        sprintf(
                            /* translators: %s: formatted overpaid amount */
                            __('SePay: khách chuyển thừa %s so với tổng đơn hàng.', 'laca'),
                            $this->formatVnd($excess)
                        )
                    );
                }

                $this->store->updateStatus($rowId, 'matched', 'order', $orderId);

                return 'matched';
            }

            $order->add_order_note(
                sprintf(
                    /* translators: 1: formatted paid amount, 2: formatted order total */
                    __('Đã nhận %1$s / %2$s', 'laca'),
                    $this->formatVnd($paid),
                    $this->formatVnd($orderTotal)
                )
            );
            $this->store->updateStatus($rowId, 'underpaid', 'order', $orderId);

            return 'underpaid';
        });
    }

    private function formatVnd(int $amount): string
    {
        /* translators: %s: formatted VND amount number */
        return sprintf(__('%sđ', 'laca'), number_format_i18n($amount));
    }
}
