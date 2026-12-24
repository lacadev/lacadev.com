<?php
/**
 * App Layout: layouts/app.php
 *
 * Editorial 404 Error Template.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<section class="ed-section ed-page-404">
    <div class="ed-wrap">
        <div class="ed-page-404__inner ed-reading-col">
            <p class="ed-page-404__eyebrow ed-eyebrow"><?php esc_html_e('Lỗi 404', 'laca'); ?></p>
            <h1 class="ed-page-404__title ed-h1"><?php esc_html_e('La cà hơi xa rồi bạn ơi!', 'laca'); ?></h1>
            <p class="ed-page-404__lead">
                <?php esc_html_e('Chỗ này hoang vu lắm, chưa có nội dung gì đâu.', 'laca'); ?>
            </p>
            <div class="ed-page-404__actions">
                <a class="ed-btn ed-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('Quay về trang chủ', 'laca'); ?>
                </a>
            </div>
        </div>
    </div>
</section>
