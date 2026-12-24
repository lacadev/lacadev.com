<?php
/**
 * Slide-over Cart Drawer Shell (rendered once in footer outside instant-nav swap region).
 *
 * Intentionally does NOT render cart items in the initial HTML because full-page caching
 * may serve stale pages. Body markup is hydrated fresh on open via WooCommerce fragments.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_ed_header_cart_markup') || laca_ed_header_cart_markup() === '') {
    return;
}

$cart_url = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : '';
?>
<div
    class="ed-cart-drawer"
    id="ed-cart-drawer"
    hidden
    data-loading-text="<?php esc_attr_e('Đang tải giỏ hàng…', 'laca'); ?>"
    data-error-text="<?php esc_attr_e('Không tải được giỏ hàng. Vui lòng thử lại hoặc mở trang giỏ hàng.', 'laca'); ?>"
    data-cart-url="<?php echo esc_url($cart_url); ?>"
    data-view-cart-label="<?php esc_attr_e('Xem giỏ hàng', 'laca'); ?>"
    data-wc-ajax-fragments="<?php echo esc_url(home_url('/?wc-ajax=get_refreshed_fragments')); ?>"
    data-wc-ajax-update="<?php echo esc_url(home_url('/?wc-ajax=laca_cart_update')); ?>"
>
    <div class="ed-cart-drawer__backdrop" data-cart-close></div>
    <div
        class="ed-cart-drawer__panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ed-cart-drawer-title"
        tabindex="-1"
    >
        <div class="ed-cart-drawer__head">
            <h2 class="ed-cart-drawer__title" id="ed-cart-drawer-title">
                <?php esc_html_e('Giỏ hàng', 'laca'); ?>
            </h2>
            <button
                type="button"
                class="ed-cart-drawer__close"
                data-cart-close
                aria-label="<?php esc_attr_e('Đóng giỏ hàng', 'laca'); ?>"
            >
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <div class="ed-cart-drawer__body" aria-live="polite">
            <p class="ed-cart-drawer__status"><?php esc_html_e('Đang tải giỏ hàng…', 'laca'); ?></p>
        </div>
    </div>
</div>
