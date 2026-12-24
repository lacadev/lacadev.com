<?php

namespace App\Features\SePay;

/**
 * Đối soát giao dịch bị sót webhook qua SePay API v2:
 * GET https://userapi.sepay.vn/v2/transactions
 */
final class Reconciler
{
    public const LAST_RECONCILE_OPTION = 'laca_sepay_last_reconcile';
    private const API_ENDPOINT = 'https://userapi.sepay.vn/v2/transactions';
    private const MAX_PAGES = 10;
    private const PER_PAGE = 100;
    private const LOOKBACK_HOURS = 48;

    private TransactionStore $store;
    private PaymentMatcher $matcher;

    public function __construct(TransactionStore $store, PaymentMatcher $matcher)
    {
        $this->store = $store;
        $this->matcher = $matcher;
    }

    /**
     * Chạy một lượt đối soát 48 giờ gần nhất (tối đa 10 trang × 100 dòng).
     *
     * @return array{time:string,ok:bool,message:string,fetched:int,inserted:int,matched:int,skipped:int}
     */
    public function run(): array
    {
        $this->store->maybeInstall();

        $token = Settings::getApiToken();
        if ($token === null || $token === '') {
            $result = [
                'time'     => current_time('mysql'),
                'ok'       => false,
                'message'  => __('Chưa cấu hình API Token SePay.', 'laca'),
                'fetched'  => 0,
                'inserted' => 0,
                'matched'  => 0,
                'skipped'  => 0,
            ];
            update_option(self::LAST_RECONCILE_OPTION, $result, false);

            return $result;
        }

        $fromDate = wp_date('Y-m-d H:i:s', time() - self::LOOKBACK_HOURS * HOUR_IN_SECONDS);
        $fetched = 0;
        $inserted = 0;
        $matched = 0;
        $skipped = 0;

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $query = http_build_query(
                [
                    'transfer_type'         => 'in',
                    'transaction_date_from' => $fromDate,
                    'transaction_date_sort' => 'asc',
                    'per_page'              => self::PER_PAGE,
                    'page'                  => $page,
                ],
                '',
                '&',
                PHP_QUERY_RFC3986
            );

            $response = wp_remote_get(
                self::API_ENDPOINT . '?' . $query,
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                        'Accept'        => 'application/json',
                    ],
                    'timeout' => 15,
                ]
            );

            if (is_wp_error($response)) {
                return $this->saveResult(
                    false,
                    sprintf(
                        /* translators: %s: WP_Error message */
                        __('Lỗi kết nối SePay API v2: %s', 'laca'),
                        $response->get_error_message()
                    ),
                    $fetched,
                    $inserted,
                    $matched,
                    $skipped
                );
            }

            $httpCode = (int) wp_remote_retrieve_response_code($response);
            if ($httpCode !== 200) {
                return $this->saveResult(
                    false,
                    sprintf(
                        /* translators: %d: HTTP status code */
                        __('SePay API v2 trả mã HTTP %d.', 'laca'),
                        $httpCode
                    ),
                    $fetched,
                    $inserted,
                    $matched,
                    $skipped
                );
            }

            $body = json_decode((string) wp_remote_retrieve_body($response), true);
            if (!is_array($body)) {
                return $this->saveResult(
                    false,
                    __('Phản hồi SePay API v2 không phải JSON hợp lệ.', 'laca'),
                    $fetched,
                    $inserted,
                    $matched,
                    $skipped
                );
            }

            $items = [];
            if (isset($body['data']) && is_array($body['data'])) {
                $items = $body['data'];
            } elseif (isset($body['transactions']) && is_array($body['transactions'])) {
                $items = $body['transactions'];
            }

            foreach ($items as $apiTx) {
                if (!is_array($apiTx)) {
                    continue;
                }
                $fetched++;

                $uuid = mb_substr(sanitize_text_field((string) ($apiTx['id'] ?? '')), 0, 40);
                $amount = max(0, (int) round((float) ($apiTx['amount_in'] ?? 0)));
                if ($uuid === '' || $amount <= 0) {
                    $skipped++;
                    continue;
                }

                $reference = mb_substr(sanitize_text_field((string) ($apiTx['reference_number'] ?? ($apiTx['referenceCode'] ?? ''))), 0, 100);
                $gateway = (string) ($apiTx['bank_brand_name'] ?? ($apiTx['gateway'] ?? Settings::getBank()));
                $accountNumber = (string) ($apiTx['account_number'] ?? ($apiTx['accountNumber'] ?? ''));
                $subAccount = (string) ($apiTx['va'] ?? ($apiTx['sub_account'] ?? ($apiTx['subAccount'] ?? '')));
                $code = array_key_exists('code', $apiTx) && $apiTx['code'] !== null ? (string) $apiTx['code'] : null;
                $content = (string) ($apiTx['transaction_content'] ?? ($apiTx['content'] ?? ''));
                $txDate = (string) ($apiTx['transaction_date'] ?? '');

                $dedupTx = [
                    'amount'           => $amount,
                    'reference_code'   => $reference,
                    'account_number'   => $accountNumber,
                    'content'          => $content,
                    'transaction_date' => $txDate,
                ];

                if ($this->store->findCrossSourceDuplicate($dedupTx, 'api', null) !== null) {
                    $skipped++;
                    continue;
                }

                $rowId = $this->store->insert([
                    'sepay_id'         => null,
                    'external_uuid'    => $uuid,
                    'source'           => 'api',
                    'gateway'          => $gateway,
                    'account_number'   => $accountNumber,
                    'transfer_type'    => 'in',
                    'amount'           => $amount,
                    'code'             => $code,
                    'content'          => $content,
                    'reference_code'   => $reference,
                    'transaction_date' => $txDate !== '' ? $txDate : null,
                    'status'           => 'received',
                    'raw'              => wp_json_encode($apiTx) ?: null,
                ]);

                if ($rowId === null) {
                    $skipped++;
                    continue;
                }

                $inserted++;

                // Kiểm lại sau insert đề phòng dòng nguồn khác vừa chèn đồng thời.
                if ($this->store->findCrossSourceDuplicate($dedupTx, 'api', $rowId) !== null) {
                    $this->store->updateStatus($rowId, 'duplicate_ref');
                    $skipped++;
                    continue;
                }

                if ($this->store->hasInsufficientDedupData($dedupTx)) {
                    $this->store->updateStatus($rowId, 'needs_review');
                    $this->matcher->scheduleNotify($rowId, 'needs_review');
                    continue;
                }
                $normalized = [
                    'id'              => 0,
                    'external_uuid'   => $uuid,
                    'gateway'         => $gateway,
                    'accountNumber'   => $accountNumber,
                    'subAccount'      => $subAccount,
                    'transferType'    => 'in',
                    'transferAmount'  => $amount,
                    'code'            => $code,
                    'content'         => $content,
                    'referenceCode'   => $reference,
                    'transactionDate' => $txDate,
                ];

                try {
                    $matchStatus = $this->matcher->match($rowId, $normalized);
                    if ($matchStatus === 'matched') {
                        $matched++;
                    }
                } catch (\Throwable $e) {
                    error_log('[laca-sepay] Reconcile match error row #' . $rowId . ': ' . $e->getMessage());
                    $this->store->updateStatus($rowId, 'error');
                }
            }

            $hasMore = !empty($body['meta']['pagination']['has_more']);
            if (!$hasMore) {
                break;
            }
        }

        return $this->saveResult(
            true,
            sprintf(
                /* translators: 1: fetched count, 2: newly inserted count, 3: matched count, 4: skipped count */
                __('Đã đọc %1$d giao dịch: thêm mới %2$d, khớp %3$d, bỏ qua trùng %4$d.', 'laca'),
                $fetched,
                $inserted,
                $matched,
                $skipped
            ),
            $fetched,
            $inserted,
            $matched,
            $skipped
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function getLastResult(): ?array
    {
        $data = get_option(self::LAST_RECONCILE_OPTION, null);

        return is_array($data) && !empty($data['time']) ? $data : null;
    }

    /**
     * @return array{time:string,ok:bool,message:string,fetched:int,inserted:int,matched:int,skipped:int}
     */
    private function saveResult(bool $ok, string $message, int $fetched, int $inserted, int $matched, int $skipped): array
    {
        $result = [
            'time'     => current_time('mysql'),
            'ok'       => $ok,
            'message'  => $message,
            'fetched'  => $fetched,
            'inserted' => $inserted,
            'matched'  => $matched,
            'skipped'  => $skipped,
        ];

        update_option(self::LAST_RECONCILE_OPTION, $result, false);

        return $result;
    }
}
