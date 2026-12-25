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

$post_type = get_post_type();
if ($post_type === 'service') {
    $rating_prompt = __('Bạn thấy dịch vụ này thế nào?', 'laca');
} elseif ($post_type === 'template') {
    $rating_prompt = __('Bạn thấy giao diện này thế nào?', 'laca');
} else {
    $rating_prompt = __('Bạn thấy bài này thế nào?', 'laca');
}
?>
<section class="ed-rating-box rating-box" aria-label="<?php esc_attr_e('Đánh giá nội dung', 'laca'); ?>" data-star-label="<?php echo esc_attr($star_label_tpl); ?>">
    <p class="ed-rating-box__prompt ed-caption"><?php echo esc_html($rating_prompt); ?></p>
    <div class="ed-rating-box__stars rating-stars">
        <?php echo kk_star_ratings(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin HTML ?>
    </div>
</section>
