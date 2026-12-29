<?php

namespace App\Features\LutGrading;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Laca Admin -> Thư viện LUT (`admin.php?page=laca-lut-library`).
 */
class LutSettingsPage
{
    public const PAGE_SLUG       = 'laca-lut-library';
    public const UPLOAD_ACTION   = 'laca_lut_upload';
    public const DELETE_ACTION   = 'laca_lut_delete';
    public const UPLOAD_NONCE    = 'laca_lut_upload';
    private const FEEDBACK_PREFIX = 'laca_lut_fb_';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 30);
        add_action('admin_post_' . self::UPLOAD_ACTION, [$this, 'handleUpload']);
        add_action('admin_post_' . self::DELETE_ACTION, [$this, 'handleDelete']);
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'laca-admin',
            __('Thư viện LUT', 'laca'),
            __('Thư viện LUT', 'laca'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_upload`.
     */
    public function handleUpload(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::UPLOAD_NONCE);

        $userId = get_current_user_id();
        $fbKey  = self::FEEDBACK_PREFIX . $userId;

        $displayName = isset($_POST['laca_lut_name']) && is_scalar($_POST['laca_lut_name'])
            ? sanitize_text_field((string) wp_unslash($_POST['laca_lut_name']))
            : '';

        if (empty($_FILES['laca_lut_file']) || !is_array($_FILES['laca_lut_file'])) {
            set_transient($fbKey, ['type' => 'error', 'message' => __('Vui lòng chọn tệp .cube để tải lên.', 'laca')], 60);
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
            exit;
        }

        $file    = $_FILES['laca_lut_file'];
        $errCode = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        $tmpName = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
        $origName = isset($file['name']) && is_string($file['name']) ? $file['name'] : 'lut.cube';
        $size    = isset($file['size']) ? (int) $file['size'] : 0;

        if ($errCode !== UPLOAD_ERR_OK || $tmpName === '' || !is_uploaded_file($tmpName)) {
            set_transient($fbKey, ['type' => 'error', 'message' => __('Tải tệp LUT lên thất bại. Vui lòng thử lại.', 'laca')], 60);
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
            exit;
        }

        if ($size <= 0 || $size > LutLibrary::MAX_FILE_BYTES) {
            set_transient($fbKey, ['type' => 'error', 'message' => __('Tệp LUT phải nhỏ hơn hoặc bằng 6 MB.', 'laca')], 60);
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
            exit;
        }

        $raw = file_get_contents($tmpName);
        if (!is_string($raw)) {
            set_transient($fbKey, ['type' => 'error', 'message' => __('Không đọc được nội dung tệp LUT vừa tải lên.', 'laca')], 60);
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
            exit;
        }

        $saved = LutLibrary::saveUploadedLut($displayName, $raw, $origName, $userId);
        if (is_wp_error($saved)) {
            set_transient($fbKey, ['type' => 'error', 'message' => $saved->get_error_message()], 60);
        } else {
            set_transient(
                $fbKey,
                [
                    'type'    => 'success',
                    'message' => sprintf(
                        /* translators: %s: uploaded LUT display name */
                        __('Đã thêm LUT "%s" vào thư viện.', 'laca'),
                        $saved['name']
                    ),
                ],
                60
            );
        }

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_delete`.
     */
    public function handleDelete(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $id = isset($_POST['laca_lut_id']) && is_scalar($_POST['laca_lut_id'])
            ? sanitize_key((string) wp_unslash($_POST['laca_lut_id']))
            : '';

        check_admin_referer('laca_lut_delete_' . $id);

        $fbKey   = self::FEEDBACK_PREFIX . get_current_user_id();
        $deleted = LutLibrary::deleteUploadedLut($id);

        set_transient(
            $fbKey,
            [
                'type'    => $deleted ? 'success' : 'error',
                'message' => $deleted
                    ? __('Đã xoá LUT khỏi thư viện.', 'laca')
                    : __('Không tìm thấy LUT cần xoá.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
        exit;
    }

    private static function fullLink(string $url): string
    {
        return sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url($url),
            esc_html($url)
        );
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'laca'));
        }

        $fbKey    = self::FEEDBACK_PREFIX . get_current_user_id();
        $feedback = get_transient($fbKey);
        if (is_array($feedback)) {
            delete_transient($fbKey);
        } else {
            $feedback = null;
        }

        $luts = LutLibrary::getAll();
        ?>
        <div class="wrap laca-lut-page">
            <h1><?php esc_html_e('Thư viện LUT (.cube)', 'laca'); ?></h1>
            <p class="description">
                <?php esc_html_e('Quản lý các tệp LUT 3D (.cube) dùng để chỉnh màu ảnh trực tiếp trong Thư viện Media và khung chọn ảnh của trình soạn thảo.', 'laca'); ?>
            </p>

            <?php if (is_array($feedback) && !empty($feedback['message'])) : ?>
                <?php $isSuccess = ($feedback['type'] ?? '') === 'success'; ?>
                <div class="laca-alert <?php echo $isSuccess ? 'laca-alert--success notice notice-success' : 'laca-alert--error notice notice-error'; ?> inline" role="<?php echo $isSuccess ? 'status' : 'alert'; ?>">
                    <div class="laca-alert__content">
                        <p><?php echo esc_html((string) $feedback['message']); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="laca-lut-page__grid">
                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Danh sách LUT hiện có', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Mở bất kỳ ảnh JPEG, PNG hoặc WebP nào trong Thư viện Media rồi bấm "Chỉnh màu (LUT)" để xem trước và áp màu.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Tên LUT', 'laca'); ?></th>
                                    <th><?php esc_html_e('Kích thước lưới', 'laca'); ?></th>
                                    <th><?php esc_html_e('Nguồn', 'laca'); ?></th>
                                    <th><?php esc_html_e('Thao tác', 'laca'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($luts as $lut) : ?>
                                    <?php
                                    $size = (int) $lut['size'];
                                    $isUpload = ($lut['source'] ?? '') === 'upload';
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo esc_html((string) $lut['name']); ?></strong>
                                            <br />
                                            <code><?php echo esc_html((string) $lut['file']); ?></code>
                                        </td>
                                        <td><?php echo esc_html(sprintf('%1$d×%1$d×%1$d', $size)); ?></td>
                                        <td>
                                            <?php
                                            echo esc_html(
                                                $isUpload
                                                    ? __('Tải lên', 'laca')
                                                    : __('Có sẵn (theme)', 'laca')
                                            );
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($isUpload) : ?>
                                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="laca-lut-delete-form">
                                                    <input type="hidden" name="action" value="<?php echo esc_attr(self::DELETE_ACTION); ?>" />
                                                    <input type="hidden" name="laca_lut_id" value="<?php echo esc_attr((string) $lut['id']); ?>" />
                                                    <?php wp_nonce_field('laca_lut_delete_' . (string) $lut['id']); ?>
                                                    <button type="submit" class="button button-small button-link-delete">
                                                        <?php esc_html_e('Xoá', 'laca'); ?>
                                                    </button>
                                                </form>
                                            <?php else : ?>
                                                <span class="description">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Tải lên tệp LUT (.cube)', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Chỉ hỗ trợ định dạng Adobe .cube 3D (kích thước lưới 2–65, dung lượng tối đa 6 MB). Tệp được kiểm tra và chuẩn hoá lại trước khi lưu.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::UPLOAD_ACTION); ?>" />
                            <?php wp_nonce_field(self::UPLOAD_NONCE); ?>

                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">
                                        <label for="laca-lut-name"><?php esc_html_e('Tên hiển thị', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input
                                            type="text"
                                            id="laca-lut-name"
                                            name="laca_lut_name"
                                            class="regular-text"
                                            maxlength="80"
                                            placeholder="<?php esc_attr_e('vd: Hoàng hôn Đà Lạt', 'laca'); ?>"
                                        />
                                        <p class="description">
                                            <?php esc_html_e('Để trống sẽ tự lấy dòng TITLE trong tệp hoặc tên tệp.', 'laca'); ?>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="laca-lut-file"><?php esc_html_e('Tệp .cube', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input
                                            type="file"
                                            id="laca-lut-file"
                                            name="laca_lut_file"
                                            accept=".cube,text/plain"
                                            required
                                        />
                                    </td>
                                </tr>
                            </table>

                            <p class="laca-lut-page__actions">
                                <button type="submit" class="button button-primary">
                                    <?php esc_html_e('Tải lên LUT', 'laca'); ?>
                                </button>
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <div class="laca-card laca-lut-page__notes">
                <div class="laca-card__header">
                    <h2 class="laca-card__header-title"><?php esc_html_e('Lưu ý khi chọn & sử dụng LUT', 'laca'); ?></h2>
                </div>
                <div class="laca-card__body">
                    <ul>
                        <li>
                            <?php esc_html_e('Chỉ dùng LUT dành cho ảnh thường (Rec.709 / sRGB). Không dùng LUT dành cho footage log/flat (S-Log, C-Log, V-Log…) vì sẽ làm ảnh cháy sáng hoặc bệt tương phản.', 'laca'); ?>
                        </li>
                        <li>
                            <?php esc_html_e('Tự kiểm tra giấy phép trước khi tải về: giấy phép CC0 dùng thoải mái, CC BY cần ghi công tác giả, còn các gói "free" thương mại thường cấm đóng gói/phát hành lại.', 'laca'); ?>
                        </li>
                        <li>
                            <?php
                            printf(
                                /* translators: 1-4: full URL links to external LUT resources */
                                esc_html__('Một số nguồn tham khảo LUT miễn phí: %1$s · %2$s · %3$s · %4$s', 'laca'),
                                self::fullLink('https://www.clipabay.com/free-luts'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                self::fullLink('https://daedal.art/luts'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                self::fullLink('https://cubelut.com'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                self::fullLink('https://luttie.app/luts') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
}
