<?php
/**
 * Single product short description override (HUB-IDEAS-38 D).
 *
 * Adds editorial "Bạn nhận được gì" heading while preserving WooCommerce structure
 * and `woocommerce_short_description` filter.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

global $post;

$short_description = apply_filters('woocommerce_short_description', $post->post_excerpt);

if (!$short_description) {
    return;
}
?>
<div class="woocommerce-product-details__short-description ed-woo-receive">
    <h2 class="ed-woo-receive__title"><?php esc_html_e('Bạn nhận được gì', 'laca'); ?></h2>
    <div class="ed-woo-receive__body">
        <?php echo $short_description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce core filter ?>
    </div>
</div>
