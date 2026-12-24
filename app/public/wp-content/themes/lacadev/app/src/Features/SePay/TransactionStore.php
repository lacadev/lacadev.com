<?php

namespace App\Features\SePay;

/**
 * Lưu trữ và truy vấn giao dịch SePay tại bảng `{prefix}laca_sepay_tx`.
 *
 * Schema v1.1.0:
 * - Webhook đặt `sepay_id` > 0 (`source = 'webhook'`, `external_uuid = NULL`) → chống trùng bằng UNIQUE (sepay_id, source).
 * - API v2 đặt `sepay_id = NULL` (`source = 'api'`, `external_uuid = UUID`) → chống trùng bằng UNIQUE (external_uuid),
 *   đồng thời không đụng UNIQUE (sepay_id, source) vì MySQL cho phép nhiều NULL trong chỉ mục UNIQUE.
 */
final class TransactionStore
{
    public const DB_VERSION = '1.2.0';
    public const DB_VERSION_OPTION = 'laca_sepay_db_version';
    public const LAST_TEST_OPTION = 'laca_sepay_last_test';

    public function tableName(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'laca_sepay_tx';
    }

    /**
     * Tạo hoặc nâng cấp bảng bằng dbDelta khi phiên bản schema thay đổi.
     */
    public function maybeInstall(): void
    {
        if ((string) get_option(self::DB_VERSION_OPTION, '') === self::DB_VERSION) {
            return;
        }

        global $wpdb;
        $table = $this->tableName();
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            sepay_id BIGINT UNSIGNED NULL DEFAULT NULL,
            external_uuid VARCHAR(40) NULL,
            source VARCHAR(10) NOT NULL DEFAULT 'webhook',
            gateway VARCHAR(50) NOT NULL DEFAULT '',
            account_number VARCHAR(40) NOT NULL DEFAULT '',
            transfer_type VARCHAR(5) NOT NULL DEFAULT 'in',
            amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
            code VARCHAR(50) NULL,
            content TEXT NULL,
            reference_code VARCHAR(100) NOT NULL DEFAULT '',
            transaction_date DATETIME NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'received',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            object_type VARCHAR(20) NOT NULL DEFAULT '',
            object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            raw LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY sepay_id_source (sepay_id,source),
            UNIQUE KEY external_uuid (external_uuid),
            KEY reference_code (reference_code),
            KEY status (status)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // dbDelta() đôi khi không tự đổi cột NOT NULL sang NULL trên bảng đã tồn tại.
        // Cần đảm bảo sepay_id cho phép NULL để các dòng source='api' (chỉ có external_uuid)
        // không bị ép về 0 và đụng UNIQUE (sepay_id, source).
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $sepayIdCol = $wpdb->get_row("SHOW COLUMNS FROM {$table} LIKE 'sepay_id'");
        if ($sepayIdCol && strtoupper((string) ($sepayIdCol->Null ?? '')) !== 'YES') {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query("ALTER TABLE {$table} MODIFY COLUMN sepay_id BIGINT UNSIGNED NULL DEFAULT NULL");
        }

        update_option(self::DB_VERSION_OPTION, self::DB_VERSION, false);
    }

    /**
     * Chèn giao dịch mới bằng INSERT IGNORE để chống trùng theo (sepay_id, source) hoặc external_uuid.
     *
     * @param array<string,mixed> $tx
     * @return int|null ID dòng mới, hoặc null nếu trùng giao dịch đã có.
     */
    public function insert(array $tx): ?int
    {
        global $wpdb;

        $table = $this->tableName();
        $sepayId = array_key_exists('sepay_id', $tx) && $tx['sepay_id'] !== null
            ? max(0, (int) $tx['sepay_id'])
            : null;
        $externalUuid = isset($tx['external_uuid']) && is_string($tx['external_uuid']) && trim($tx['external_uuid']) !== ''
            ? mb_substr(sanitize_text_field($tx['external_uuid']), 0, 40)
            : null;
        $source = sanitize_key((string) ($tx['source'] ?? 'webhook'));
        if ($source === '') {
            $source = 'webhook';
        }
        $gateway = mb_substr(sanitize_text_field((string) ($tx['gateway'] ?? '')), 0, 50);
        $accountNumber = mb_substr(sanitize_text_field((string) ($tx['account_number'] ?? '')), 0, 40);
        $transferType = strtolower(sanitize_text_field((string) ($tx['transfer_type'] ?? 'in')));
        $transferType = in_array($transferType, ['in', 'out'], true) ? $transferType : 'in';
        $amount = max(0, (int) ($tx['amount'] ?? 0));
        $code = isset($tx['code']) && $tx['code'] !== null ? mb_substr(sanitize_text_field((string) $tx['code']), 0, 50) : null;
        $content = isset($tx['content']) && $tx['content'] !== null ? (string) $tx['content'] : null;
        $referenceCode = mb_substr(sanitize_text_field((string) ($tx['reference_code'] ?? '')), 0, 100);
        $transactionDate = $this->normalizeDatetime($tx['transaction_date'] ?? null);
        $status = mb_substr(sanitize_key((string) ($tx['status'] ?? 'received')), 0, 20);
        $objectType = mb_substr(sanitize_key((string) ($tx['object_type'] ?? '')), 0, 20);
        $objectId = max(0, (int) ($tx['object_id'] ?? 0));
        $raw = isset($tx['raw']) && $tx['raw'] !== null ? (string) $tx['raw'] : null;
        $createdAt = current_time('mysql');

        $sepayIdPlaceholder = $sepayId === null ? 'NULL' : '%d';
        $uuidPlaceholder = $externalUuid === null ? 'NULL' : '%s';
        $codePlaceholder = $code === null ? 'NULL' : '%s';
        $contentPlaceholder = $content === null ? 'NULL' : '%s';
        $txDatePlaceholder = $transactionDate === null ? 'NULL' : '%s';
        $rawPlaceholder = $raw === null ? 'NULL' : '%s';

        $sql = "INSERT IGNORE INTO {$table}
            (sepay_id, external_uuid, source, gateway, account_number, transfer_type, amount, code, content, reference_code, transaction_date, status, object_type, object_id, raw, created_at)
            VALUES ({$sepayIdPlaceholder}, {$uuidPlaceholder}, %s, %s, %s, %s, %d, {$codePlaceholder}, {$contentPlaceholder}, %s, {$txDatePlaceholder}, %s, %s, %d, {$rawPlaceholder}, %s)";

        $params = [];
        if ($sepayId !== null) {
            $params[] = $sepayId;
        }
        if ($externalUuid !== null) {
            $params[] = $externalUuid;
        }
        $params[] = $source;
        $params[] = $gateway;
        $params[] = $accountNumber;
        $params[] = $transferType;
        $params[] = $amount;
        if ($code !== null) {
            $params[] = $code;
        }
        if ($content !== null) {
            $params[] = $content;
        }
        $params[] = $referenceCode;
        if ($transactionDate !== null) {
            $params[] = $transactionDate;
        }
        $params[] = $status;
        $params[] = $objectType;
        $params[] = $objectId;
        if ($raw !== null) {
            $params[] = $raw;
        }
        $params[] = $createdAt;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql built with placeholders only and prepared below
        $prepared = $wpdb->prepare($sql, $params);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $wpdb->query($prepared);

        if ((int) $wpdb->rows_affected === 0) {
            return null;
        }

        return (int) $wpdb->insert_id;
    }

    public function updateStatus(int $rowId, string $status, string $objectType = '', int $objectId = 0): bool
    {
        global $wpdb;

        $table = $this->tableName();
        $cleanStatus = mb_substr(sanitize_key($status), 0, 20);

        if ($objectType !== '' || $objectId > 0) {
            $cleanType = mb_substr(sanitize_key($objectType), 0, 20);
            $prepared = $wpdb->prepare(
                "UPDATE {$table} SET status = %s, object_type = %s, object_id = %d WHERE id = %d",
                $cleanStatus,
                $cleanType,
                max(0, $objectId),
                $rowId
            );
        } else {
            $prepared = $wpdb->prepare(
                "UPDATE {$table} SET status = %s WHERE id = %d",
                $cleanStatus,
                $rowId
            );
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return false !== $wpdb->query($prepared);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function findById(int $rowId): ?array
    {
        global $wpdb;

        $table = $this->tableName();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $prepared = $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $rowId);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $row = $wpdb->get_row($prepared, ARRAY_A);

        return is_array($row) ? $row : null;
    }

    public function incrementAttempts(int $rowId): int
    {
        global $wpdb;

        $table = $this->tableName();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query($wpdb->prepare("UPDATE {$table} SET attempts = attempts + 1 WHERE id = %d", $rowId));
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $val = $wpdb->get_var($wpdb->prepare("SELECT attempts FROM {$table} WHERE id = %d LIMIT 1", $rowId));

        return max(0, (int) $val);
    }

    /**
     * Tìm dòng trùng chéo nguồn (webhook ↔ api) có id NHỎ HƠN `$beforeRowId` (nếu truyền):
     * - Khi có `reference_code`: đối chiếu `reference_code + amount`.
     * - Khi `reference_code` rỗng: tìm dòng có `source` KHÁC, cùng `amount`, cùng `account_number` (đã chuẩn hoá),
     *   `transaction_date` lệch ≤ 120 giây, và `content` giống hệt (sau khi gộp khoảng trắng).
     *
     * Quy tắc `id < $beforeRowId` đảm bảo khi webhook và đối soát chèn gần như đồng thời,
     * chỉ dòng có id lớn hơn bị đánh dấu `duplicate_ref`, dòng id nhỏ hơn luôn được xử lý đúng 1 lần.
     *
     * @param array<string,mixed> $tx
     */
    public function findCrossSourceDuplicate(array $tx, string $source, ?int $beforeRowId = null): ?int
    {
        global $wpdb;

        $amount = max(0, (int) ($tx['amount'] ?? ($tx['transferAmount'] ?? 0)));
        if ($amount <= 0) {
            return null;
        }

        $table = $this->tableName();
        $cleanRef = trim(sanitize_text_field((string) ($tx['reference_code'] ?? ($tx['referenceCode'] ?? ''))));

        if ($cleanRef !== '') {
            if ($beforeRowId !== null && $beforeRowId > 0) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $prepared = $wpdb->prepare(
                    "SELECT id FROM {$table} WHERE reference_code = %s AND amount = %d AND id < %d LIMIT 1",
                    $cleanRef,
                    $amount,
                    $beforeRowId
                );
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $prepared = $wpdb->prepare(
                    "SELECT id FROM {$table} WHERE reference_code = %s AND amount = %d LIMIT 1",
                    $cleanRef,
                    $amount
                );
            }
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $found = $wpdb->get_var($prepared);

            return $found !== null ? (int) $found : null;
        }

        $cleanSource = sanitize_key($source);
        $contentNorm = self::normalizeContent((string) ($tx['content'] ?? ($tx['transaction_content'] ?? '')));
        $txDate = $this->normalizeDatetime($tx['transaction_date'] ?? ($tx['transactionDate'] ?? null));
        if ($cleanSource === '' || $contentNorm === '' || $txDate === null) {
            return null;
        }

        $accountNorm = Settings::sanitizeAccount((string) ($tx['account_number'] ?? ($tx['accountNumber'] ?? '')));

        if ($beforeRowId !== null && $beforeRowId > 0) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $prepared = $wpdb->prepare(
                "SELECT id, account_number, content FROM {$table}
                 WHERE source != %s
                   AND amount = %d
                   AND transaction_date IS NOT NULL
                   AND ABS(TIMESTAMPDIFF(SECOND, transaction_date, %s)) <= 120
                   AND id < %d
                 LIMIT 50",
                $cleanSource,
                $amount,
                $txDate,
                $beforeRowId
            );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $prepared = $wpdb->prepare(
                "SELECT id, account_number, content FROM {$table}
                 WHERE source != %s
                   AND amount = %d
                   AND transaction_date IS NOT NULL
                   AND ABS(TIMESTAMPDIFF(SECOND, transaction_date, %s)) <= 120
                 LIMIT 50",
                $cleanSource,
                $amount,
                $txDate
            );
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $candidates = $wpdb->get_results($prepared, ARRAY_A);
        if (!is_array($candidates) || $candidates === []) {
            return null;
        }

        foreach ($candidates as $cand) {
            $candAcc = Settings::sanitizeAccount((string) ($cand['account_number'] ?? ''));
            $candContent = self::normalizeContent((string) ($cand['content'] ?? ''));
            if ($candAcc === $accountNorm && $candContent === $contentNorm) {
                return (int) $cand['id'];
            }
        }

        return null;
    }

    /**
     * Kiểm tra giao dịch thiếu dữ liệu để chống trùng chéo nguồn:
     * reference_code rỗng VÀ (content rỗng HOẶC transaction_date rỗng/không hợp lệ).
     *
     * @param array<string,mixed> $tx
     */
    public function hasInsufficientDedupData(array $tx): bool
    {
        $cleanRef = trim(sanitize_text_field((string) ($tx['reference_code'] ?? ($tx['referenceCode'] ?? ''))));
        if ($cleanRef !== '') {
            return false;
        }

        $contentNorm = self::normalizeContent((string) ($tx['content'] ?? ($tx['transaction_content'] ?? '')));
        $txDate = $this->normalizeDatetime($tx['transaction_date'] ?? ($tx['transactionDate'] ?? null));

        return $contentNorm === '' || $txDate === null;
    }

    /**
     * Kiểm tra giao dịch đã tồn tại theo reference_code + amount (chống trùng giữa webhook và API v2).
     */
    public function existsByRefAndAmount(string $referenceCode, int $amount, ?int $beforeRowId = null): bool
    {
        return $this->findCrossSourceDuplicate(
            ['reference_code' => $referenceCode, 'amount' => $amount],
            'webhook',
            $beforeRowId
        ) !== null;
    }

    /**
     * Xoá payload `raw` của các dòng cũ hơn `$days` ngày (giữ lại các cột tóm tắt).
     */
    public function pruneOldRaw(int $days = 90): int
    {
        global $wpdb;

        $table = $this->tableName();
        $cutoff = wp_date('Y-m-d H:i:s', time() - max(1, $days) * DAY_IN_SECONDS);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $prepared = $wpdb->prepare(
            "UPDATE {$table} SET raw = NULL WHERE raw IS NOT NULL AND created_at < %s",
            $cutoff
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $affected = $wpdb->query($prepared);

        return is_int($affected) ? $affected : 0;
    }

    public static function normalizeContent(string $content): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($content));

        return is_string($collapsed) ? $collapsed : trim($content);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function recent(int $limit = 30): array
    {
        global $wpdb;

        $table = $this->tableName();
        $safeLimit = max(1, min(200, $limit));

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $prepared = $wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $safeLimit);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results($prepared, ARRAY_A);

        return is_array($rows) ? $rows : [];
    }

    /**
     * Ghi nhận lần bấm "Gửi thử" (id = 0) vào option riêng thay vì insert vào bảng giao dịch.
     *
     * @param array<string,mixed> $payload
     */
    public function recordLastTest(array $payload): void
    {
        $summary = [
            'time'           => current_time('mysql'),
            'timestamp'      => time(),
            'gateway'        => mb_substr(sanitize_text_field((string) ($payload['gateway'] ?? '')), 0, 50),
            'account_number' => mb_substr(sanitize_text_field((string) ($payload['accountNumber'] ?? '')), 0, 40),
            'transfer_type'  => sanitize_text_field((string) ($payload['transferType'] ?? '')),
            'amount'         => max(0, (int) ($payload['transferAmount'] ?? 0)),
            'code'           => isset($payload['code']) && $payload['code'] !== null
                ? mb_substr(sanitize_text_field((string) $payload['code']), 0, 50)
                : '',
            'content'        => mb_substr(sanitize_text_field((string) ($payload['content'] ?? '')), 0, 160),
            'reference_code' => mb_substr(sanitize_text_field((string) ($payload['referenceCode'] ?? '')), 0, 100),
        ];

        update_option(self::LAST_TEST_OPTION, $summary, false);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getLastTest(): ?array
    {
        $data = get_option(self::LAST_TEST_OPTION, null);

        return is_array($data) && !empty($data['time']) ? $data : null;
    }

    private function normalizeDatetime($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed;
        }

        $ts = strtotime($trimmed);

        return false !== $ts ? gmdate('Y-m-d H:i:s', $ts) : null;
    }
}
