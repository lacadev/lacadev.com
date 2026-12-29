<?php

namespace App\Cli;

use App\Features\MediaOffload\MediaOffload;
use App\Features\MediaOffload\OffloadBatch;
use App\Features\MediaOffload\R2Client;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WP-CLI commands for Cloudflare R2 Media Offload (`wp laca-media status|push|pull|verify`).
 */
class LacaMediaCommand
{
    /**
     * Show Media Offload configuration, usage, and attachment counts.
     *
     * ## EXAMPLES
     *
     *     wp laca-media status
     *
     * @param array<int, string>    $args
     * @param array<string, string> $assocArgs
     */
    public function status(array $args = [], array $assocArgs = []): void
    {
        $settings   = MediaOffload::getSettings();
        $hasCreds   = MediaOffload::hasCredentials();
        $missing    = MediaOffload::getMissingConstants();
        $usageBytes = MediaOffload::getUsageBytes();
        $quotaBytes = MediaOffload::getQuotaBytes();
        $counts     = MediaOffload::getAttachmentCounts();

        $accSrc    = MediaOffload::credentialSource('LACA_R2_ACCOUNT_ID');
        $akSrc     = MediaOffload::credentialSource('LACA_R2_ACCESS_KEY_ID');
        $skSrc     = MediaOffload::credentialSource('LACA_R2_SECRET_ACCESS_KEY');
        $bucketSrc = MediaOffload::credentialSource('LACA_R2_BUCKET');
        $pubSrc    = MediaOffload::credentialSource('LACA_R2_PUBLIC_URL');

        $skValue = $skSrc !== 'missing'
            ? '***'
            : (MediaOffload::secretDecryptFailed() ? 'DECRYPT_FAILED' : '-');

        $rows = [
            ['key' => 'credentials',       'value' => $hasCreds ? 'OK' : 'MISSING (' . implode(', ', $missing) . ')', 'source' => '-'],
            ['key' => 'account_id',        'value' => $accSrc !== 'missing' ? MediaOffload::getNonSecretCredential('LACA_R2_ACCOUNT_ID') : '-', 'source' => $accSrc],
            ['key' => 'access_key_id',     'value' => $akSrc !== 'missing' ? '***' . MediaOffload::getCredentialLast4('LACA_R2_ACCESS_KEY_ID') : '-', 'source' => $akSrc],
            ['key' => 'secret_access_key', 'value' => $skValue, 'source' => $skSrc],
            ['key' => 'bucket',            'value' => $bucketSrc !== 'missing' ? MediaOffload::getBucket() : '-', 'source' => $bucketSrc],
            ['key' => 'public_url',        'value' => $pubSrc !== 'missing' ? MediaOffload::getPublicUrl() : '-', 'source' => $pubSrc],
            ['key' => 'enabled',           'value' => $settings['enabled'] ? 'true' : 'false', 'source' => '-'],
            ['key' => 'active',            'value' => MediaOffload::isActive() ? 'true' : 'false', 'source' => '-'],
            ['key' => 'prefix',            'value' => $settings['prefix'], 'source' => '-'],
            ['key' => 'delete_local',      'value' => $settings['delete_local'] ? 'true' : 'false', 'source' => '-'],
            ['key' => 'quota_gb',          'value' => (string) $settings['quota_gb'] . ' GB (' . $settings['on_quota'] . ')', 'source' => '-'],
            ['key' => 'usage',             'value' => size_format($usageBytes, 2) . ' / ' . size_format($quotaBytes, 2), 'source' => '-'],
            ['key' => 'offloaded',         'value' => (string) $counts['offloaded'], 'source' => '-'],
            ['key' => 'local_only',        'value' => (string) $counts['local'], 'source' => '-'],
            ['key' => 'local_deleted',     'value' => (string) $counts['local_deleted'], 'source' => '-'],
        ];

        self::formatTable($rows, ['key', 'value', 'source']);
    }

    /**
     * Push un-offloaded media attachments to Cloudflare R2.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Maximum number of attachments to process (0 = all).
     * ---
     * default: 0
     * ---
     *
     * ## EXAMPLES
     *
     *     wp laca-media push --limit=50
     *
     * @param array<int, string>    $args
     * @param array<string, string> $assocArgs
     */
    public function push(array $args = [], array $assocArgs = []): void
    {
        if (!MediaOffload::isActive()) {
            self::cli('error', __('Media Offload chưa bật hoặc thiếu thông tin kết nối R2 (nhập ở trang Media Offload hoặc khai báo hằng số LACA_R2_*).', 'laca'));
            return;
        }

        $maxLimit  = isset($assocArgs['limit']) ? max(0, (int) $assocArgs['limit']) : 0;
        $processed = 0;
        $succeeded = 0;
        $skipped   = 0;
        $failed    = 0;
        $lastId    = 0;

        while (true) {
            $batchSize = OffloadBatch::BATCH_SIZE;
            if ($maxLimit > 0) {
                $remaining = $maxLimit - $processed;
                if ($remaining <= 0) {
                    break;
                }
                $batchSize = min($batchSize, $remaining);
            }

            $res        = OffloadBatch::runPushBatch($batchSize, $lastId);
            $processed += $res['processed'];
            $succeeded += $res['succeeded'];
            $skipped   += $res['skipped'];
            $failed    += $res['failed'];
            $lastId     = $res['last_id'];

            if ($res['quota_reached']) {
                self::cli('warning', __('Đã chạm ngưỡng hạn mức dung lượng, dừng đẩy thêm tệp.', 'laca'));
                break;
            }
            if ($res['done'] || $res['processed'] === 0) {
                break;
            }
        }

        self::cli(
            'success',
            sprintf(
                /* translators: 1: processed count, 2: uploaded count, 3: skipped count, 4: failed count */
                __('Hoàn tất push: đã xử lý %1$d (đẩy lên: %2$d, bỏ qua: %3$d, lỗi: %4$d).', 'laca'),
                $processed,
                $succeeded,
                $skipped,
                $failed
            )
        );
    }

    /**
     * Pull offloaded attachments back to local hosting, verify byte sizes, delete their objects on R2,
     * and remove `_laca_offload` meta. Failed R2 deletes are queued into `laca_media_offload_orphans`.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Maximum number of attachments to pull (0 = all).
     * ---
     * default: 0
     * ---
     *
     * ## EXAMPLES
     *
     *     wp laca-media pull --limit=50
     *
     * @param array<int, string>    $args
     * @param array<string, string> $assocArgs
     */
    public function pull(array $args = [], array $assocArgs = []): void
    {
        $maxLimit      = isset($assocArgs['limit']) ? max(0, (int) $assocArgs['limit']) : 0;
        $processed     = 0;
        $succeeded     = 0;
        $failed        = 0;
        $restoredFiles = 0;
        $lastId        = 0;

        while (true) {
            $batchSize = OffloadBatch::BATCH_SIZE;
            if ($maxLimit > 0) {
                $remaining = $maxLimit - $processed;
                if ($remaining <= 0) {
                    break;
                }
                $batchSize = min($batchSize, $remaining);
            }

            $res            = OffloadBatch::runPullBatch($batchSize, $lastId);
            $processed     += $res['processed'];
            $succeeded     += $res['succeeded'];
            $failed        += $res['failed'];
            $restoredFiles += $res['restored_files'];
            $lastId         = $res['last_id'];

            if ($res['done'] || $res['processed'] === 0) {
                break;
            }
        }

        self::cli(
            'success',
            sprintf(
                /* translators: 1: processed count, 2: succeeded count, 3: restored files, 4: failed count */
                __('Hoàn tất pull: đã xử lý %1$d (thành công: %2$d, tải lại: %3$d tệp, lỗi: %4$d).', 'laca'),
                $processed,
                $succeeded,
                $restoredFiles,
                $failed
            )
        );
    }

    /**
     * Verify all offloaded objects exist on R2 via HEAD and match expected byte sizes.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Maximum number of attachments to verify (0 = all).
     * ---
     * default: 0
     * ---
     *
     * ## EXAMPLES
     *
     *     wp laca-media verify
     *
     * @param array<int, string>    $args
     * @param array<string, string> $assocArgs
     */
    public function verify(array $args = [], array $assocArgs = []): void
    {
        $client = MediaOffload::createClient();
        if (!$client instanceof R2Client) {
            self::cli('error', __('Thiếu thông tin kết nối R2 (nhập ở trang Media Offload hoặc khai báo hằng số LACA_R2_*).', 'laca'));
            return;
        }

        $maxLimit   = isset($assocArgs['limit']) ? max(0, (int) $assocArgs['limit']) : 0;
        $checked    = 0;
        $okFiles    = 0;
        $missing    = [];
        $lastId     = 0;

        while (true) {
            $batchSize = OffloadBatch::BATCH_SIZE;
            if ($maxLimit > 0) {
                $remaining = $maxLimit - $checked;
                if ($remaining <= 0) {
                    break;
                }
                $batchSize = min($batchSize, $remaining);
            }

            $ids = OffloadBatch::getOffloadedIds($batchSize, $lastId);
            if (empty($ids)) {
                break;
            }

            foreach ($ids as $id) {
                $lastId = $id;
                $checked++;
                $meta = get_post_meta($id, MediaOffload::META_KEY, true);
                if (!is_array($meta) || empty($meta['files']) || !is_array($meta['files'])) {
                    continue;
                }
                $prefix = isset($meta['prefix']) ? MediaOffload::sanitizePrefix((string) $meta['prefix']) : '';
                foreach ($meta['files'] as $relPath => $expectedBytes) {
                    $key  = ($prefix !== '' ? $prefix . '/' : '') . ltrim((string) $relPath, '/');
                    $head = $client->headObject($key);
                    $exp  = max(0, (int) $expectedBytes);
                    if ($head['ok'] && ($exp === 0 || $head['size'] === $exp)) {
                        $okFiles++;
                    } else {
                        $missing[] = [
                            'attachment_id' => $id,
                            'key'           => $key,
                            'http'          => $head['code'],
                            'expected'      => $exp,
                            'actual'        => $head['size'],
                        ];
                    }
                }
            }

            if (count($ids) < $batchSize) {
                break;
            }
        }

        if (!empty($missing)) {
            self::formatTable($missing, ['attachment_id', 'key', 'http', 'expected', 'actual']);
            self::cli(
                'warning',
                sprintf(
                    /* translators: 1: missing count, 2: valid files count, 3: checked attachments count */
                    __('Phát hiện %1$d tệp thiếu hoặc lệch kích thước (hợp lệ: %2$d tệp, đã kiểm: %3$d attachment).', 'laca'),
                    count($missing),
                    $okFiles,
                    $checked
                )
            );
            return;
        }

        self::cli(
            'success',
            sprintf(
                /* translators: 1: valid files count, 2: checked attachments count */
                __('Xác minh sạch: %1$d tệp trên %2$d attachment đều hợp lệ trên R2.', 'laca'),
                $okFiles,
                $checked
            )
        );
    }

    /**
     * Call a static WP_CLI method cleanly without requiring WP_CLI stubs in PHPStan.
     */
    private static function cli(string $method, string $message): void
    {
        $cls = '\\WP_CLI';
        if (class_exists($cls)) {
            call_user_func([$cls, $method], $message);
        }
    }

    /**
     * Render a WP-CLI table cleanly without requiring WP_CLI\Utils stubs in PHPStan.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, string>               $fields
     */
    private static function formatTable(array $rows, array $fields): void
    {
        $fn = '\\WP_CLI\\Utils\\format_items';
        if (function_exists($fn)) {
            call_user_func($fn, 'table', $rows, $fields);
        }
    }
}
