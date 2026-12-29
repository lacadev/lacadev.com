<?php

namespace App\Features\ContentHealth;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dashboard widget: "Sức khoẻ nội dung" (HUB-CONTENT-44 Part G).
 *
 * Shows actionable content hygiene metrics for site administrators (`manage_options`):
 * - `/now` page staleness (> 30 days)
 * - Latest Craft & Journey posts (> 30 days warning)
 * - Case studies missing `cs_metrics` or `cs_quote` (count + up to 5 edit links)
 * - Services missing `service_faq` or `service_deliverables` (count + up to 5 edit links)
 * - Published posts missing featured image or excerpt (count + filtered list link)
 * - Legal pages still in draft status
 *
 * Results are cached in transient `laca_content_health` for 6 hours and flushed
 * on post save/delete/trash transitions. Queries use `fields => 'ids'`, `no_found_rows`,
 * and `update_meta_cache` to prevent N+1 SQL.
 */
class ContentHealthWidget
{
    public const TRANSIENT_KEY = 'laca_content_health';
    public const WIDGET_ID     = 'laca_content_health_widget';
    private const CACHE_TTL    = 6 * HOUR_IN_SECONDS;
    private const STALE_DAYS   = 30;
    private const MAX_ITEMS    = 5;

    /**
     * Legal page slugs created in HUB-CONTENT-44 Part F.
     *
     * @var string[]
     */
    private const LEGAL_SLUGS = [
        'chinh-sach-bao-mat',
        'privacy-policy',
        'dieu-khoan-su-dung',
        'terms-of-use',
        'chinh-sach-doi-tra',
        'refund-policy',
        'thanh-toan-nhan-hang',
        'payment-delivery',
    ];

    public function register(): void
    {
        add_action('wp_dashboard_setup', [$this, 'registerWidget']);
        add_action('save_post', [self::class, 'flushCache']);
        add_action('deleted_post', [self::class, 'flushCache']);
        add_action('trashed_post', [self::class, 'flushCache']);
        add_action('untrashed_post', [self::class, 'flushCache']);
    }

    public static function flushCache(): void
    {
        delete_transient(self::TRANSIENT_KEY);
    }

    public function registerWidget(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        wp_add_dashboard_widget(
            self::WIDGET_ID,
            __('Sức khoẻ nội dung', 'laca'),
            [$this, 'render']
        );
    }

    /**
     * Compute or retrieve cached content health metrics.
     *
     * @return array<string, mixed>
     */
    public function getReport(): array
    {
        $cached = get_transient(self::TRANSIENT_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        $now_ts = time();

        $report = [
            'generated_at'           => $now_ts,
            'now_page'               => $this->checkNowPage($now_ts),
            'latest_craft'           => $this->checkLatestNotebookPost('craft', $now_ts),
            'latest_journey'         => $this->checkLatestNotebookPost('journey', $now_ts),
            'case_studies_incomplete' => $this->checkIncompleteCaseStudies(),
            'services_incomplete'    => $this->checkIncompleteServices(),
            'posts_missing_meta'     => $this->checkPostsMissingMeta(),
            'legal_drafts'           => $this->checkDraftLegalPages(),
        ];

        set_transient(self::TRANSIENT_KEY, $report, self::CACHE_TTL);
        return $report;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $report   = $this->getReport();
        $now_info = is_array($report['now_page'] ?? null) ? $report['now_page'] : [];
        $craft    = is_array($report['latest_craft'] ?? null) ? $report['latest_craft'] : [];
        $journey  = is_array($report['latest_journey'] ?? null) ? $report['latest_journey'] : [];
        $cs       = is_array($report['case_studies_incomplete'] ?? null) ? $report['case_studies_incomplete'] : [];
        $svc      = is_array($report['services_incomplete'] ?? null) ? $report['services_incomplete'] : [];
        $posts    = is_array($report['posts_missing_meta'] ?? null) ? $report['posts_missing_meta'] : [];
        $legal    = is_array($report['legal_drafts'] ?? null) ? $report['legal_drafts'] : [];
        ?>
        <style>
            .laca-ch-list { margin: 0; padding: 0; list-style: none; }
            .laca-ch-item { display: flex; align-items: flex-start; gap: 10px; padding: 9px 0; border-bottom: 1px solid #dcdcde; }
            .laca-ch-item:last-child { border-bottom: 0; padding-bottom: 0; }
            .laca-ch-item:first-child { padding-top: 2px; }
            .laca-ch-dot { flex: 0 0 9px; width: 9px; height: 9px; border-radius: 50%; margin-top: 5px; background: #00a32a; }
            .laca-ch-dot--warn { background: #dba617; }
            .laca-ch-dot--alert { background: #d63638; }
            .laca-ch-body { flex: 1 1 auto; min-width: 0; font-size: 13px; line-height: 1.45; color: #1d2327; }
            .laca-ch-row { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px; }
            .laca-ch-label { font-weight: 600; }
            .laca-ch-meta { color: #646970; font-size: 12px; }
            .laca-ch-sub { margin: 4px 0 0; padding-left: 16px; list-style: disc; font-size: 12px; color: #50575e; }
            .laca-ch-sub li { margin: 2px 0; }
        </style>
        <ul class="laca-ch-list">
            <?php $this->renderNowRow($now_info); ?>
            <?php $this->renderNotebookRow(__('Ghi chép nghề mới nhất', 'laca'), $craft); ?>
            <?php $this->renderNotebookRow(__('Hành trình mới nhất', 'laca'), $journey); ?>
            <?php $this->renderIncompleteListRow(
                __('Case study thiếu số liệu hoặc trích dẫn', 'laca'),
                $cs,
                admin_url('edit.php?post_type=case_study')
            ); ?>
            <?php $this->renderIncompleteListRow(
                __('Dịch vụ thiếu mục bàn giao hoặc FAQ', 'laca'),
                $svc,
                admin_url('edit.php?post_type=service')
            ); ?>
            <?php $this->renderMissingMetaRow($posts); ?>
            <?php $this->renderLegalDraftsRow($legal); ?>
        </ul>
        <?php
    }

    /**
     * @param array<string, mixed> $info
     */
    private function renderNowRow(array $info): void
    {
        $id       = (int) ($info['id'] ?? 0);
        $days     = (int) ($info['days'] ?? -1);
        $date_str = (string) ($info['date'] ?? '');
        $is_warn  = ($id <= 0 || $days > self::STALE_DAYS);
        $url      = $id > 0 ? (string) get_edit_post_link($id, 'raw') : admin_url('edit.php?post_type=page');
        ?>
        <li class="laca-ch-item">
            <span class="laca-ch-dot<?php echo $is_warn ? ' laca-ch-dot--warn' : ''; ?>" aria-hidden="true"></span>
            <div class="laca-ch-body">
                <div class="laca-ch-row">
                    <span class="laca-ch-label"><?php esc_html_e('Trang /now', 'laca'); ?></span>
                    <a href="<?php echo esc_url($url); ?>"><?php echo $id > 0 ? esc_html__('Cập nhật', 'laca') : esc_html__('Xem trang', 'laca'); ?></a>
                </div>
                <div class="laca-ch-meta">
                    <?php if ($id <= 0) : ?>
                        <?php esc_html_e('Chưa tìm thấy trang /now.', 'laca'); ?>
                    <?php elseif ($days > self::STALE_DAYS) : ?>
                        <?php
                        /* translators: 1: last modified date, 2: days ago */
                        echo esc_html(sprintf(__('Sửa lần cuối %1$s (%2$d ngày trước — nên cập nhật lại).', 'laca'), $date_str, $days));
                        ?>
                    <?php else : ?>
                        <?php
                        /* translators: 1: last modified date, 2: days ago */
                        echo esc_html(sprintf(__('Cập nhật %1$s (%2$d ngày trước).', 'laca'), $date_str, $days));
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </li>
        <?php
    }

    /**
     * @param array<string, mixed> $info
     */
    private function renderNotebookRow(string $label, array $info): void
    {
        $id       = (int) ($info['id'] ?? 0);
        $days     = (int) ($info['days'] ?? -1);
        $date_str = (string) ($info['date'] ?? '');
        $cat_slug = (string) ($info['cat_slug'] ?? '');
        $is_warn  = ($id <= 0 || $days > self::STALE_DAYS);
        $url      = $id > 0
            ? (string) get_edit_post_link($id, 'raw')
            : ($cat_slug !== '' ? admin_url('edit.php?category_name=' . rawurlencode($cat_slug)) : admin_url('edit.php'));
        ?>
        <li class="laca-ch-item">
            <span class="laca-ch-dot<?php echo $is_warn ? ' laca-ch-dot--warn' : ''; ?>" aria-hidden="true"></span>
            <div class="laca-ch-body">
                <div class="laca-ch-row">
                    <span class="laca-ch-label"><?php echo esc_html($label); ?></span>
                    <a href="<?php echo esc_url($url); ?>"><?php echo $id > 0 ? esc_html__('Sửa bài', 'laca') : esc_html__('Viết bài mới', 'laca'); ?></a>
                </div>
                <div class="laca-ch-meta">
                    <?php if ($id <= 0) : ?>
                        <?php esc_html_e('Chưa có bài viết nào được xuất bản.', 'laca'); ?>
                    <?php elseif ($days > self::STALE_DAYS) : ?>
                        <?php
                        /* translators: 1: publish date, 2: days ago */
                        echo esc_html(sprintf(__('%1$s (%2$d ngày trước — quá 30 ngày chưa đăng bài mới).', 'laca'), $date_str, $days));
                        ?>
                    <?php else : ?>
                        <?php
                        /* translators: 1: publish date, 2: days ago */
                        echo esc_html(sprintf(__('%1$s (%2$d ngày trước).', 'laca'), $date_str, $days));
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </li>
        <?php
    }

    /**
     * @param array<string, mixed> $info
     */
    private function renderIncompleteListRow(string $label, array $info, string $list_url): void
    {
        $count = (int) ($info['count'] ?? 0);
        $items = is_array($info['items'] ?? null) ? $info['items'] : [];
        ?>
        <li class="laca-ch-item">
            <span class="laca-ch-dot<?php echo $count > 0 ? ' laca-ch-dot--warn' : ''; ?>" aria-hidden="true"></span>
            <div class="laca-ch-body">
                <div class="laca-ch-row">
                    <span class="laca-ch-label">
                        <?php
                        echo esc_html($label);
                        if ($count > 0) {
                            echo ' (' . esc_html((string) $count) . ')';
                        }
                        ?>
                    </span>
                    <a href="<?php echo esc_url($list_url); ?>"><?php esc_html_e('Xem danh sách', 'laca'); ?></a>
                </div>
                <?php if ($count === 0) : ?>
                    <div class="laca-ch-meta"><?php esc_html_e('Tất cả đều đã đủ thông tin.', 'laca'); ?></div>
                <?php else : ?>
                    <ul class="laca-ch-sub">
                        <?php foreach ($items as $it) :
                            $item_id    = (int) ($it['id'] ?? 0);
                            $item_title = (string) ($it['title'] ?? '');
                            $edit_url   = $item_id > 0 ? (string) get_edit_post_link($item_id, 'raw') : $list_url;
                            ?>
                            <li>
                                <a href="<?php echo esc_url($edit_url); ?>">
                                    <?php echo esc_html($item_title !== '' ? $item_title : ('#' . $item_id)); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </li>
        <?php
    }

    /**
     * @param array<string, mixed> $info
     */
    private function renderMissingMetaRow(array $info): void
    {
        $total           = (int) ($info['total'] ?? 0);
        $missing_thumb   = (int) ($info['missing_thumb'] ?? 0);
        $missing_excerpt = (int) ($info['missing_excerpt'] ?? 0);
        $list_url        = admin_url('edit.php?post_status=publish&post_type=post');
        ?>
        <li class="laca-ch-item">
            <span class="laca-ch-dot<?php echo $total > 0 ? ' laca-ch-dot--warn' : ''; ?>" aria-hidden="true"></span>
            <div class="laca-ch-body">
                <div class="laca-ch-row">
                    <span class="laca-ch-label">
                        <?php
                        /* translators: %d: number of published posts missing thumbnail or excerpt */
                        echo esc_html(sprintf(__('Bài viết thiếu ảnh đại diện hoặc tóm tắt (%d)', 'laca'), $total));
                        ?>
                    </span>
                    <a href="<?php echo esc_url($list_url); ?>"><?php esc_html_e('Danh sách bài', 'laca'); ?></a>
                </div>
                <div class="laca-ch-meta">
                    <?php if ($total === 0) : ?>
                        <?php esc_html_e('Mọi bài đã xuất bản đều đủ ảnh đại diện và tóm tắt.', 'laca'); ?>
                    <?php else : ?>
                        <?php
                        /* translators: 1: count without featured image, 2: count without excerpt */
                        echo esc_html(sprintf(__('Thiếu ảnh đại diện: %1$d · Thiếu tóm tắt: %2$d.', 'laca'), $missing_thumb, $missing_excerpt));
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </li>
        <?php
    }

    /**
     * @param array<string, mixed> $info
     */
    private function renderLegalDraftsRow(array $info): void
    {
        $count    = (int) ($info['count'] ?? 0);
        $items    = is_array($info['items'] ?? null) ? $info['items'] : [];
        $list_url = admin_url('edit.php?post_status=draft&post_type=page');
        ?>
        <li class="laca-ch-item">
            <span class="laca-ch-dot<?php echo $count > 0 ? ' laca-ch-dot--warn' : ''; ?>" aria-hidden="true"></span>
            <div class="laca-ch-body">
                <div class="laca-ch-row">
                    <span class="laca-ch-label">
                        <?php
                        /* translators: %d: count of legal pages still in draft */
                        echo esc_html(sprintf(__('Trang pháp lý còn ở bản nháp (%d)', 'laca'), $count));
                        ?>
                    </span>
                    <a href="<?php echo esc_url($list_url); ?>"><?php esc_html_e('Xem bản nháp', 'laca'); ?></a>
                </div>
                <?php if ($count === 0) : ?>
                    <div class="laca-ch-meta"><?php esc_html_e('Không còn trang pháp lý nào ở trạng thái nháp.', 'laca'); ?></div>
                <?php else : ?>
                    <ul class="laca-ch-sub">
                        <?php foreach ($items as $it) :
                            $item_id    = (int) ($it['id'] ?? 0);
                            $item_title = (string) ($it['title'] ?? '');
                            $edit_url   = $item_id > 0 ? (string) get_edit_post_link($item_id, 'raw') : $list_url;
                            ?>
                            <li>
                                <a href="<?php echo esc_url($edit_url); ?>">
                                    <?php echo esc_html($item_title !== '' ? $item_title : ('#' . $item_id)); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </li>
        <?php
    }

    /**
     * @return array{id: int, days: int, date: string}
     */
    private function checkNowPage(int $now_ts): array
    {
        $ids = get_posts([
            'post_type'              => 'page',
            'name'                   => 'now',
            'post_status'            => ['publish', 'draft'],
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        $id = !empty($ids) ? (int) $ids[0] : 0;
        if ($id <= 0) {
            return ['id' => 0, 'days' => -1, 'date' => ''];
        }

        $mod_gmt = (string) get_post_field('post_modified_gmt', $id);
        $mod_ts  = $mod_gmt !== '' ? (int) strtotime($mod_gmt . ' UTC') : 0;
        $days    = $mod_ts > 0 ? max(0, (int) floor(($now_ts - $mod_ts) / DAY_IN_SECONDS)) : -1;

        return [
            'id'   => $id,
            'days' => $days,
            'date' => (string) get_the_modified_date('d/m/Y', $id),
        ];
    }

    /**
     * @return array{id: int, days: int, date: string, cat_slug: string}
     */
    private function checkLatestNotebookPost(string $notebook_key, int $now_ts): array
    {
        $term = function_exists('laca_ed_notebook_root_term')
            ? laca_ed_notebook_root_term($notebook_key)
            : get_category_by_slug($notebook_key === 'journey' ? 'hanh-trinh' : 'ghi-chep-nghe');

        if (!$term instanceof \WP_Term) {
            return ['id' => 0, 'days' => -1, 'date' => '', 'cat_slug' => ''];
        }

        $ids = get_posts([
            'post_type'              => 'post',
            'post_status'            => 'publish',
            'cat'                    => (int) $term->term_id,
            'posts_per_page'         => 1,
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        $id = !empty($ids) ? (int) $ids[0] : 0;
        if ($id <= 0) {
            return ['id' => 0, 'days' => -1, 'date' => '', 'cat_slug' => (string) $term->slug];
        }

        $pub_gmt = (string) get_post_field('post_date_gmt', $id);
        $pub_ts  = $pub_gmt !== '' ? (int) strtotime($pub_gmt . ' UTC') : 0;
        $days    = $pub_ts > 0 ? max(0, (int) floor(($now_ts - $pub_ts) / DAY_IN_SECONDS)) : -1;

        return [
            'id'       => $id,
            'days'     => $days,
            'date'     => (string) get_the_date('d/m/Y', $id),
            'cat_slug' => (string) $term->slug,
        ];
    }

    /**
     * @return array{count: int, items: array<int, array{id: int, title: string}>}
     */
    private function checkIncompleteCaseStudies(): array
    {
        if (!post_type_exists('case_study')) {
            return ['count' => 0, 'items' => []];
        }

        $ids = get_posts([
            'post_type'              => 'case_study',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        if (empty($ids)) {
            return ['count' => 0, 'items' => []];
        }

        $ids = array_map('intval', $ids);
        update_meta_cache('post', $ids);
        _prime_post_caches($ids, false, false);

        $count = 0;
        $items = [];

        foreach ($ids as $id) {
            $quote   = trim((string) get_post_meta($id, '_cs_quote', true));
            $metrics = function_exists('laca_cs_read_complex_metrics')
                ? laca_cs_read_complex_metrics($id)
                : [];

            if ($quote === '' || empty($metrics)) {
                $count++;
                if (count($items) < self::MAX_ITEMS) {
                    $items[] = [
                        'id'    => $id,
                        'title' => (string) get_the_title($id),
                    ];
                }
            }
        }

        return ['count' => $count, 'items' => $items];
    }

    /**
     * @return array{count: int, items: array<int, array{id: int, title: string}>}
     */
    private function checkIncompleteServices(): array
    {
        if (!post_type_exists('service')) {
            return ['count' => 0, 'items' => []];
        }

        $ids = get_posts([
            'post_type'              => 'service',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        if (empty($ids)) {
            return ['count' => 0, 'items' => []];
        }

        $ids = array_map('intval', $ids);
        update_meta_cache('post', $ids);
        _prime_post_caches($ids, false, false);

        $count = 0;
        $items = [];

        foreach ($ids as $id) {
            $details = function_exists('laca_service_details') ? laca_service_details($id) : [];
            $has_del = !empty($details['deliverables']);
            $has_faq = !empty($details['faq']);

            if (!$has_del || !$has_faq) {
                $count++;
                if (count($items) < self::MAX_ITEMS) {
                    $items[] = [
                        'id'    => $id,
                        'title' => (string) get_the_title($id),
                    ];
                }
            }
        }

        return ['count' => $count, 'items' => $items];
    }

    /**
     * @return array{total: int, missing_thumb: int, missing_excerpt: int}
     */
    private function checkPostsMissingMeta(): array
    {
        $ids = get_posts([
            'post_type'              => 'post',
            'post_status'            => 'publish',
            'posts_per_page'         => 300,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        if (empty($ids)) {
            return ['total' => 0, 'missing_thumb' => 0, 'missing_excerpt' => 0];
        }

        $ids = array_map('intval', $ids);
        update_meta_cache('post', $ids);
        _prime_post_caches($ids, false, false);

        $total           = 0;
        $missing_thumb   = 0;
        $missing_excerpt = 0;

        foreach ($ids as $id) {
            $has_thumb   = (int) get_post_meta($id, '_thumbnail_id', true) > 0;
            $has_excerpt = trim((string) get_post_field('post_excerpt', $id)) !== '';

            if (!$has_thumb) {
                $missing_thumb++;
            }
            if (!$has_excerpt) {
                $missing_excerpt++;
            }
            if (!$has_thumb || !$has_excerpt) {
                $total++;
            }
        }

        return [
            'total'           => $total,
            'missing_thumb'   => $missing_thumb,
            'missing_excerpt' => $missing_excerpt,
        ];
    }

    /**
     * @return array{count: int, items: array<int, array{id: int, title: string}>}
     */
    private function checkDraftLegalPages(): array
    {
        $ids = get_posts([
            'post_type'              => 'page',
            'post_name__in'          => self::LEGAL_SLUGS,
            'post_status'            => ['draft', 'pending'],
            'posts_per_page'         => 20,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'lang'                   => '',
        ]);

        if (empty($ids)) {
            return ['count' => 0, 'items' => []];
        }

        $ids = array_map('intval', $ids);
        _prime_post_caches($ids, false, false);

        $items = [];
        foreach (array_slice($ids, 0, self::MAX_ITEMS) as $id) {
            $items[] = [
                'id'    => $id,
                'title' => (string) get_the_title($id),
            ];
        }

        return [
            'count' => count($ids),
            'items' => $items,
        ];
    }
}
