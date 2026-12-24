<?php

namespace App\Features\SePay;

/**
 * REST endpoint nhận webhook từ SePay: POST /laca/v1/sepay/webhook.
 */
final class WebhookController
{
    public const NAMESPACE = 'laca/v1';
    public const ROUTE = '/sepay/webhook';
    private const MAX_TIMESTAMP_DRIFT = 300;
    private const RATE_LIMIT_MAX_FAILS = 30;
    private const RATE_LIMIT_WINDOW = 600;

    private TransactionStore $store;
    private PaymentMatcher $matcher;

    public function __construct(TransactionStore $store, PaymentMatcher $matcher)
    {
        $this->store = $store;
        $this->matcher = $matcher;
    }

    public function registerRoutes(): void
    {
        register_rest_route(
            self::NAMESPACE,
            self::ROUTE,
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'handle'],
                // WHY: Xác thực HMAC-SHA256 / Apikey cần đọc raw request body ($request->get_body())
                // và xử lý mã lỗi 503/429/401 đúng chuẩn SePay, nên thực hiện ngay đầu callback handle().
                'permission_callback' => '__return_true',
            ]
        );
    }

    public function handle(\WP_REST_Request $request): \WP_REST_Response
    {
        $this->store->maybeInstall();

        // 1. Chưa cấu hình secret → 503 để SePay tự gửi lại sau khi admin cấu hình xong.
        $secret = Settings::getWebhookSecret();
        if ($secret === null || $secret === '') {
            return new \WP_REST_Response(['success' => false], 503);
        }

        // 2. Giới hạn số lần xác thực sai theo IP (REMOTE_ADDR).
        $rlKey = $this->rateLimitKey();
        if ((int) get_transient($rlKey) > self::RATE_LIMIT_MAX_FAILS) {
            return new \WP_REST_Response(['success' => false], 429);
        }

        $raw = (string) $request->get_body();
        $authMode = Settings::getAuthMode();
        $verified = $authMode === Settings::AUTH_APIKEY
            ? $this->verifyApiKey($request, $secret)
            : $this->verifyHmac($request, $raw, $secret);

        if (!$verified) {
            $fails = (int) get_transient($rlKey) + 1;
            set_transient($rlKey, $fails, self::RATE_LIMIT_WINDOW);
            error_log('[laca-sepay] Webhook authentication failed (mode=' . $authMode . ')');

            return new \WP_REST_Response(['success' => false], 401);
        }

        // 3. Giải mã JSON và kiểm tra các trường bắt buộc.
        $data = json_decode($raw, true);
        if (!$this->isValidPayload($data)) {
            return new \WP_REST_Response(['success' => false], 400);
        }

        $sepayId = (int) $data['id'];

        // 4. Nút "Gửi thử" từ SePay (id = 0): không chèn vào bảng giao dịch để tránh UNIQUE chặn lần thử sau.
        if ($sepayId === 0) {
            $this->store->recordLastTest($data);

            return new \WP_REST_Response(['success' => true], 200);
        }

        // 5. Chèn giao dịch (INSERT IGNORE); trùng → trả 200 ngay.
        $rowId = $this->store->insert([
            'sepay_id'         => $sepayId,
            'source'           => 'webhook',
            'gateway'          => (string) ($data['gateway'] ?? ''),
            'account_number'   => (string) ($data['accountNumber'] ?? ''),
            'transfer_type'    => strtolower((string) $data['transferType']),
            'amount'           => (int) $data['transferAmount'],
            'code'             => array_key_exists('code', $data) && $data['code'] !== null ? (string) $data['code'] : null,
            'content'          => array_key_exists('content', $data) && $data['content'] !== null ? (string) $data['content'] : null,
            'reference_code'   => (string) ($data['referenceCode'] ?? ''),
            'transaction_date' => isset($data['transactionDate']) ? (string) $data['transactionDate'] : null,
            'status'           => 'received',
            'raw'              => $raw,
        ]);

        if ($rowId === null) {
            return new \WP_REST_Response(['success' => true], 200);
        }

        // 6. Chỉ xử lý tiền vào ("in"); tiền ra ("out") ghi nhận trạng thái ignored_out và trả 200.
        if (strtolower((string) $data['transferType']) !== 'in') {
            $this->store->updateStatus($rowId, 'ignored_out');

            return new \WP_REST_Response(['success' => true], 200);
        }

        // 6b. Chống cộng trùng khi webhook đến SAU lượt đối soát API v2 cùng reference_code + amount.
        $referenceCode = sanitize_text_field((string) ($data['referenceCode'] ?? ''));
        if ($referenceCode !== '' && $this->store->existsByRefAndAmount($referenceCode, (int) $data['transferAmount'], $rowId)) {
            $this->store->updateStatus($rowId, 'duplicate_ref');

            return new \WP_REST_Response(['success' => true], 200);
        }

        // 7. Khớp thanh toán trong try/catch để không khiến SePay retry vô hạn nếu gặp lỗi cục bộ.
        try {
            $this->matcher->match($rowId, $data);
        } catch (\Throwable $e) {
            error_log('[laca-sepay] PaymentMatcher error for tx #' . $rowId . ': ' . $e->getMessage());
            $this->store->updateStatus($rowId, 'error');
        }

        // 8. Phản hồi chuẩn bắt buộc của SePay: HTTP 200 + {"success": true}.
        return new \WP_REST_Response(['success' => true], 200);
    }

    private function verifyHmac(\WP_REST_Request $request, string $rawBody, string $secret): bool
    {
        $signatureHeader = trim((string) $request->get_header('x-sepay-signature'));
        $timestampHeader = trim((string) $request->get_header('x-sepay-timestamp'));

        if ($signatureHeader === '' || $timestampHeader === '' || !ctype_digit($timestampHeader)) {
            return false;
        }

        $timestamp = (int) $timestampHeader;
        if (abs(time() - $timestamp) > self::MAX_TIMESTAMP_DRIFT) {
            return false;
        }

        if (!preg_match('/^sha256=([a-f0-9]{64})$/i', $signatureHeader, $matches)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

        return hash_equals($expected, strtolower($matches[1]));
    }

    private function verifyApiKey(\WP_REST_Request $request, string $secret): bool
    {
        $authHeader = trim((string) $request->get_header('authorization'));
        if ($authHeader === '') {
            return false;
        }

        if (!preg_match('/^Apikey\s+(.+)$/i', $authHeader, $matches)) {
            return false;
        }

        return hash_equals($secret, trim($matches[1]));
    }

    /**
     * @param mixed $data
     */
    private function isValidPayload($data): bool
    {
        if (!is_array($data)) {
            return false;
        }

        if (!array_key_exists('id', $data) || !is_numeric($data['id']) || (int) $data['id'] < 0) {
            return false;
        }

        if (!array_key_exists('transferAmount', $data) || !is_numeric($data['transferAmount']) || (int) $data['transferAmount'] < 0) {
            return false;
        }

        if ((int) $data['id'] > 0 && (int) $data['transferAmount'] <= 0) {
            return false;
        }

        if (!isset($data['transferType']) || !is_string($data['transferType'])) {
            return false;
        }

        $type = strtolower($data['transferType']);

        return in_array($type, ['in', 'out'], true);
    }

    private function rateLimitKey(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : 'unknown';

        return 'laca_sepay_rl_' . md5($ip);
    }
}
