<?php
/**
 * Store-only Coming Soon content for classic themes.
 *
 * Overrides WooCommerce store-only coming soon screen to keep the site's
 * editorial header, footer, and `shop-teaser-block` notification form.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.4.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

$shop_page_id  = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
$teaser_attrs  = [
    'badge'       => __( 'Sắp mở cửa hàng', 'laca' ),
    'title'       => __( 'Góc cửa hàng nhỏ của La Cà Dev', 'laca' ),
    'description' => __( 'Theme WordPress, bộ block và vài món đồ mang theo trên đường đang được hoàn thiện. Để lại email để nhận thông báo ngay khi lên kệ.', 'laca' ),
    'buttonText'  => __( 'Nhận thông báo', 'laca' ),
    'note'        => __( 'Chỉ gửi một email duy nhất khi cửa hàng mở cửa.', 'laca' ),
    'shopUrl'     => '',
];

if ( $shop_page_id > 0 ) {
    $shop_post = get_post( $shop_page_id );
    if ( $shop_post instanceof WP_Post && function_exists( 'parse_blocks' ) ) {
        foreach ( parse_blocks( (string) $shop_post->post_content ) as $parsed_block ) {
            if ( ! empty( $parsed_block['blockName'] ) && $parsed_block['blockName'] === 'lacadev/shop-teaser-block' ) {
                $parsed_attrs = is_array( $parsed_block['attrs'] ?? null ) ? $parsed_block['attrs'] : [];
                $teaser_attrs = array_merge( $teaser_attrs, $parsed_attrs );
                // Always keep shopUrl empty in Coming Soon view so the notification form renders.
                $teaser_attrs['shopUrl'] = '';
                break;
            }
        }
    }
}
?>
<div class="ed-shop-coming-soon">
	<?php
	echo render_block( [
		'blockName'    => 'lacadev/page-intro-block',
		'attrs'        => [
			'variant'        => 'default',
			'showBreadcrumb' => true,
			'title'          => __( 'Cửa hàng', 'laca' ),
			'lead'           => __( 'Cửa hàng đang được hoàn thiện và sẽ sớm mở bán.', 'laca' ),
		],
		'innerBlocks'  => [],
		'innerHTML'    => '',
		'innerContent' => [],
	] );

	echo render_block( [
		'blockName'    => 'lacadev/shop-teaser-block',
		'attrs'        => $teaser_attrs,
		'innerBlocks'  => [],
		'innerHTML'    => '',
		'innerContent' => [],
	] );
	?>
</div>
<?php
get_footer();
