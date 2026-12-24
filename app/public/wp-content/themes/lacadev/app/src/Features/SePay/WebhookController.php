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

        // 2. Xác thực chữ ký TRƯỚC. Request ký đúng không bao giờ bị 429;
        //    nhưng khi IP đã vượt ngưỡng lỗi, chặn sớm request KHÔNG có header xác thực đúng định dạng
        //    (không chạy verify*()) để giảm tải và tránh dò khoá, đồng thời vẫn cho SePay thật đi qua xác thực.
        $authMode = Settings::getAuthMode();
        $rlKey = $this->rateLimitKey();
        $currentFails = (int) get_transient($rlKey);

        if ($currentFails > self::RATE_LIMIT_MAX_FAILS && !$this->hasValidAuthHeaderFormat($request, $authMode)) {
            $this->logAuthFailureOnce($authMode, true);

            return new \WP_REST_Response(['success' => false], 429);
        }

        $raw = (string) $request->get_body();
        $verified = $authMode === Settings::AUTH_APIKEY
            ? $this->verifyApiKey($request, $secret)
            : $this->verifyHmac($request, $raw, $secret);

        if (!$verified) {
            $fails = $currentFails + 1;
            set_transient($rlKey, $fails, self::RATE_LIMIT_WINDOW);

            if ($fails > self::RATE_LIMIT_MAX_FAILS) {
                $this->logAuthFailureOnce($authMode, true);

                return new \WP_REST_Response(['success' => false], 429);
            }

            $this->logAuthFailureOnce($authMode, false);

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

        // 6b. Chống cộng trùng chéo nguồn (webhook ↔ API v2) kể cả khi ngân hàng không trả referenceCode.
        $dedupTx = [
            'amount'           => (int) $data['transferAmount'],
            'reference_code'   => (string) ($data['referenceCode'] ?? ''),
            'account_number'   => (string) ($data['accountNumber'] ?? ''),
            'content'          => array_key_exists('content', $data) && $data['content'] !== null ? (string) $data['content'] : '',
            'transaction_date' => isset($data['transactionDate']) ? (string) $data['transactionDate'] : null,
        ];

        if ($this->store->findCrossSourceDuplicate($dedupTx, 'webhook', $rowId) !== null) {
            $this->store->updateStatus($rowId, 'duplicate_ref');

            return new \WP_REST_Response(['success' => true], 200);
        }

        // Không đủ dữ liệu để kết luận chống trùng (ref rỗng VÀ content hoặc transactionDate rỗng) → needs_review.
        if ($this->store->hasInsufficientDedupData($dedupTx)) {
            $this->store->updateStatus($rowId, 'needs_review');
            $this->matcher->scheduleNotify($rowId, 'needs_review');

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

    private function hasValidAuthHeaderFormat(\WP_REST_Request $request, string $authMode): bool
    {
        if ($authMode === Settings::AUTH_APIKEY) {
            $authHeader = trim((string) $request->get_header('authorization'));

            return (bool) preg_match('/^Apikey\s+\S{32,}$/i', $authHeader);
        }

        $signatureHeader = trim((string) $request->get_header('x-sepay-signature'));
        $timestampHeader = trim((string) $request->get_header('x-sepay-timestamp'));

        return $timestampHeader !== ''
            && ctype_digit($timestampHeader)
            && (bool) preg_match('/^sha256=[a-f0-9]{64}$/i', $signatureHeader);
    }

    /**
     * Ghi error_log tối đa 1 lần / 10 phút / IP để không tràn log khi bị spam/dò khoá.
     */
    private function logAuthFailureOnce(string $authMode, bool $rateLimited): void
    {
        $logKey = $this->rateLimitKey() . '_logged';
        if (false !== get_transient($logKey)) {
            return;
        }

        set_transient($logKey, 1, self::RATE_LIMIT_WINDOW);
        $label = $rateLimited ? 'rate-limited after auth failures' : 'authentication failed';
        error_log('[laca-sepay] Webhook ' . $label . ' (mode=' . $authMode . ')');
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
        // WHY: Chỉ đọc REMOTE_ADDR, không tin X-Forwarded-For/CF-Connecting-IP vì client có thể giả mạo header
        // để vượt rate limit. Request ký đúng không bao giờ đi vào nhánh đếm/429 nên không sợ khoá nhầm qua proxy.
        $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : 'unknown';

        return 'laca_sepay_rl_' . md5($ip);
    }
}
