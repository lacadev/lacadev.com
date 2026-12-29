<?php

namespace App\Features\MediaOffload;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Batch push/pull/recalc & connection-test AJAX handlers for Media Offload (R2).
 *
 * Processes 20 attachments per AJAX request with `manage_options` + nonce verification.
 */
class OffloadBatch
{
    public const NONCE_ACTION = 'laca_media_offload_nonce';
    public const BATCH_SIZE   = 20;

    public function register(): void
    {
        add_action('wp_ajax_laca_offload_test', [$this, 'ajaxTestConnection']);
        add_action('wp_ajax_laca_offload_batch_push', [$this, 'ajaxBatchPush']);
        add_action('wp_ajax_laca_offload_batch_pull', [$this, 'ajaxBatchPull']);
        add_action('wp_ajax_laca_offload_recalc_usage', [$this, 'ajaxRecalcUsage']);
    }

    private function guardRequest(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Bạn không có quyền thực hiện thao tác này.', 'laca')], 403);
        }
        check_ajax_referer(self::NONCE_ACTION, 'nonce');
    }

    /**
     * AJAX: PUT -> HEAD -> DELETE `{prefix}/.laca-healthcheck.txt`.
     */
    public function ajaxTestConnection(): void
    {
        $this->guardRequest();

        $client = MediaOffload::createClient();
        if (!$client instanceof R2Client) {
            wp_send_json_error([
                'message' => __('Thiếu thông tin kết nối R2 — hãy nhập ở trang Media Offload hoặc khai báo hằng số.', 'laca'),
            ], 400);
        }

        $settings = MediaOffload::getSettings();
        $res      = $client->testConnection($settings['prefix']);
        if (!$res['ok']) {
            wp_send_json_error([
                /* translators: 1: step name (PUT/HEAD/DELETE), 2: HTTP status code or error */
                'message' => sprintf(__('Kết nối thất bại ở bước %1$s (%2$s).', 'laca'), $res['step'], $res['error']),
            ], 502);
        }

        wp_send_json_success([
            'message' => __('Kết nối thành công (PUT → HEAD → DELETE tệp thử hợp lệ).', 'laca'),
        ]);
    }

    /**
     * AJAX: Push up to 20 un-offloaded attachments to R2.
     */
    public function ajaxBatchPush(): void
    {
        $this->guardRequest();

        if (!MediaOffload::isActive()) {
            wp_send_json_error([
                'message' => __('Hãy bật Media Offload và nhập đủ thông tin kết nối R2 trước khi đẩy file.', 'laca'),
            ], 400);
        }

        $lastId = isset($_POST['last_id']) ? max(0, (int) $_POST['last_id']) : 0;
        $result = self::runPushBatch(self::BATCH_SIZE, $lastId);

        wp_send_json_success(array_merge($result, [
            'usage_bytes' => MediaOffload::getUsageBytes(),
            'quota_bytes' => MediaOffload::getQuotaBytes(),
            'counts'      => MediaOffload::getAttachmentCounts(),
        ]));
    }

    /**
     * AJAX: Pull up to 20 offloaded attachments back to local hosting.
     */
    public function ajaxBatchPull(): void
    {
        $this->guardRequest();

        $lastId = isset($_POST['last_id']) ? max(0, (int) $_POST['last_id']) : 0;
        $result = self::runPullBatch(self::BATCH_SIZE, $lastId);

        wp_send_json_success(array_merge($result, [
            'usage_bytes' => MediaOffload::getUsageBytes(),
            'quota_bytes' => MediaOffload::getQuotaBytes(),
            'counts'      => MediaOffload::getAttachmentCounts(),
        ]));
    }

    /**
     * AJAX: Recalculate usage bytes from `_laca_offload` meta.
     */
    public function ajaxRecalcUsage(): void
    {
        $this->guardRequest();

        $usage = MediaOffload::recalculateUsageBytes();
        wp_send_json_success([
            'usage_bytes' => $usage,
            'quota_bytes' => MediaOffload::getQuotaBytes(),
            'counts'      => MediaOffload::getAttachmentCounts(),
            'message'     => __('Đã tính lại dung lượng sử dụng.', 'laca'),
        ]);
    }

    /**
     * Fetch IDs of un-offloaded attachments after `$lastId`.
     *
     * @return array<int, int>
     */
    public static function getUnOffloadedIds(int $limit = self::BATCH_SIZE, int $lastId = 0): array
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = %s)
                 WHERE p.post_type = 'attachment'
                   AND p.post_status = 'inherit'
                   AND pm.meta_id IS NULL
                   AND p.ID > %d
                 ORDER BY p.ID ASC
                 LIMIT %d",
                MediaOffload::META_KEY,
                $lastId,
                max(1, $limit)
            )
        );

        return array_map('intval', is_array($ids) ? $ids : []);
    }

    /**
     * Fetch IDs of offloaded attachments after `$lastId`.
     *
     * @return array<int, int>
     */
    public static function getOffloadedIds(int $limit = self::BATCH_SIZE, int $lastId = 0): array
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = %s)
                 WHERE p.post_type = 'attachment'
                   AND p.ID > %d
                 ORDER BY p.ID ASC
                 LIMIT %d",
                MediaOffload::META_KEY,
                $lastId,
                max(1, $limit)
            )
        );

        return array_map('intval', is_array($ids) ? $ids : []);
    }

    /**
     * Execute one push batch (reused by both AJAX and WP-CLI).
     *
     * @return array{processed: int, succeeded: int, skipped: int, failed: int, quota_reached: bool, last_id: int, done: bool}
     */
    public static function runPushBatch(int $limit = self::BATCH_SIZE, int $lastId = 0): array
    {
        $ids          = self::getUnOffloadedIds($limit, $lastId);
        $processed    = 0;
        $succeeded    = 0;
        $skipped      = 0;
        $failed       = 0;
        $quotaReached = false;
        $cursor       = $lastId;

        foreach ($ids as $id) {
            $cursor = $id;
            $processed++;
            $res = MediaOffload::offloadAttachment($id);
            if ($res['ok']) {
                if ($res['reason'] === 'uploaded') {
                    $succeeded++;
                } else {
                    $skipped++;
                }
            } elseif ($res['reason'] === 'quota_exceeded') {
                $quotaReached = true;
                break;
            } elseif (in_array($res['reason'], ['mime_skipped', 'no_files', 'video_too_large'], true)) {
                $skipped++;
            } else {
                $failed++;
            }
        }

        $done = $quotaReached || count($ids) < $limit;

        return [
            'processed'     => $processed,
            'succeeded'     => $succeeded,
            'skipped'       => $skipped,
            'failed'        => $failed,
            'quota_reached' => $quotaReached,
            'last_id'       => $cursor,
            'done'          => $done,
        ];
    }

    /**
     * Execute one pull batch (reused by both AJAX and WP-CLI).
     *
     * @return array{processed: int, succeeded: int, failed: int, restored_files: int, last_id: int, done: bool}
     */
    public static function runPullBatch(int $limit = self::BATCH_SIZE, int $lastId = 0): array
    {
        $ids           = self::getOffloadedIds($limit, $lastId);
        $processed     = 0;
        $succeeded     = 0;
        $failed        = 0;
        $restoredFiles = 0;
        $cursor        = $lastId;

        foreach ($ids as $id) {
            $cursor = $id;
            $processed++;
            $res = MediaOffload::pullAttachment($id);
            if ($res['ok']) {
                $succeeded++;
                $restoredFiles += $res['restored_files'];
            } else {
                $failed++;
            }
        }

        return [
            'processed'      => $processed,
            'succeeded'      => $succeeded,
            'failed'         => $failed,
            'restored_files' => $restoredFiles,
            'last_id'        => $cursor,
            'done'           => count($ids) < $limit,
        ];
    }
}
