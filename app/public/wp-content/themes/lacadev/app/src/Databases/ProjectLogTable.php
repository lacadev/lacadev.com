<?php

namespace App\Databases;

/**
 * Quản lý custom table wp_laca_project_logs
 * Ghi lại toàn bộ lịch sử hoạt động của mỗi dự án:
 * cập nhật plugin, sửa code, deploy, ghi chú, v.v.
 */
class ProjectLogTable
{
    const TABLE_NAME             = 'laca_project_logs';
    const TABLE_VERSION          = '1.1.1';
    const VERSION_KEY            = 'laca_project_log_table_version';
    const CRON_HOOK              = 'laca_project_logs_purge';
    const DEFAULT_RETENTION_DAYS = 180;
    /** Các loại log quan trọng luôn được giữ lại (không bị cron dọn tự động). */
    const PROTECTED_LOG_TYPES    = [
        'security',
        'file_changed',
        'file_suspicious',
        'bug_fix',
        'deployment',
        'client_request',
        'monthly_summary',
        'maintenance_summary',
        'payment',
    ];

    /**
     * Lấy tên table có prefix của WordPress
     */
    public static function getTableName(): string
    {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_NAME;
    }

    /**
     * Tạo bảng nếu chưa tồn tại hoặc cần upgrade
     * Gọi qua after_switch_theme hook
     */
    public static function install(): void
    {
        global $wpdb;

        $currentVersion = get_option(self::VERSION_KEY, '0');
        if (version_compare($currentVersion, self::TABLE_VERSION, '>=')) {
            return; // Đã đúng version, không cần tạo lại
        }

        $tableName   = self::getTableName();
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id  BIGINT(20) UNSIGNED NOT NULL,
            log_date    DATE NOT NULL,
            log_type    VARCHAR(50) NOT NULL DEFAULT 'note',
            log_content TEXT NOT NULL,
            log_by      VARCHAR(150) NOT NULL DEFAULT '',
            is_auto     TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1 = ghi tự động qua tracker, 0 = ghi thủ công',
            meta        TEXT NULL COMMENT 'JSON metadata tuỳ chọn (version cũ, version mới, ...)',
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY project_id (project_id),
            KEY log_date   (log_date),
            KEY log_type   (log_type),
            KEY created_at (created_at)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        update_option(self::VERSION_KEY, self::TABLE_VERSION);
    }

    /**
     * Đăng ký cron dọn log dự án cũ hàng ngày.
     */
    public static function registerCron(): void
    {
        add_action(self::CRON_HOOK, [self::class, 'handlePurgeCron']);

        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK);
        }
    }

    /**
     * Callback cron void để tương thích WordPress action và có thể remove_action().
     */
    public static function handlePurgeCron(): void
    {
        self::purgeOldLogs();
    }

    /**
     * Xoá log tự động (is_auto = 1) không quan trọng cũ hơn N ngày (mặc định 180 ngày,
     * lọc qua `laca_project_log_retention_days`) theo lô LIMIT 1000.
     * Log ghi tay (is_auto = 0) và các loại trong `laca_project_log_protected_types` không bao giờ bị xoá.
     */
    public static function purgeOldLogs(): int
    {
        global $wpdb;

        $table = self::getTableName();
        // Kiểm tra bảng tồn tại trước khi xoá
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return 0;
        }

        $retentionDays  = max(1, (int) apply_filters('laca_project_log_retention_days', self::DEFAULT_RETENTION_DAYS));
        $cutoff         = gmdate('Y-m-d H:i:s', time() - ($retentionDays * DAY_IN_SECONDS));
        $protectedTypes = (array) apply_filters('laca_project_log_protected_types', self::PROTECTED_LOG_TYPES);
        $protectedTypes = array_values(array_unique(array_filter(array_map('sanitize_key', $protectedTypes))));

        $batchSize    = 1000;
        $totalDeleted = 0;
        $maxBatches   = 500;

        for ($i = 0; $i < $maxBatches; $i++) {
            if (!empty($protectedTypes)) {
                $placeholders = implode(', ', array_fill(0, count($protectedTypes), '%s'));
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $sql = $wpdb->prepare(
                    "DELETE FROM {$table} WHERE is_auto = 1 AND log_type NOT IN ({$placeholders}) AND created_at < %s LIMIT %d",
                    array_merge($protectedTypes, [$cutoff, $batchSize])
                );
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $sql = $wpdb->prepare(
                    "DELETE FROM {$table} WHERE is_auto = 1 AND created_at < %s LIMIT %d",
                    $cutoff,
                    $batchSize
                );
            }

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $deleted = (int) $wpdb->query($sql);
            $totalDeleted += $deleted;
            if ($deleted < $batchSize) {
                break;
            }
        }

        return $totalDeleted;
    }

    /**
     * Xoá bảng khi cần (dùng khi uninstall)
     */
    public static function uninstall(): void
    {
        global $wpdb;
        $tableName = self::getTableName();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query("DROP TABLE IF EXISTS {$tableName}");
        delete_option(self::VERSION_KEY);
    }
}
