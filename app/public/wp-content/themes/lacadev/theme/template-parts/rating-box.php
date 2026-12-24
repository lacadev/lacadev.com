<?php
/**
 * Unified Editorial Rating Box (post, service, template).
 *
 * Uses kk-star-ratings with auto-embed disabled via `Bhittani\StarRating\core\filters\embed`.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('kk_star_ratings')) {
    return;
}

/* translators: %d: star rating value from 1 to 5 */
$star_label_tpl = __('Đánh giá %d sao', 'laca');
?>
<section class="ed-rating-box rating-box" aria-label="<?php esc_attr_e('Đánh giá nội dung', 'laca'); ?>" data-star-label="<?php echo esc_attr($star_label_tpl); ?>">
    <p class="ed-rating-box__eyebrow ed-eyebrow"><?php esc_html_e('Đánh giá', 'laca'); ?></p>
    <p class="ed-rating-box__prompt"><?php esc_html_e('Tiếp thêm nhiên liệu cho Trạm Laca nhé người anh em!', 'laca'); ?></p>
    <div class="ed-rating-box__stars rating-stars">
        <?php echo kk_star_ratings(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin HTML ?>
    </div>
</section>
