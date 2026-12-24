/**
 * WooCommerce Checkout Block integration cho cổng SePay (`laca_sepay`).
 *
 * Dùng trực tiếp global `window.wc.*` và `window.wp.*` đã khai báo ở deps PHP
 * (không cần cài thêm `@woocommerce/dependency-extraction-webpack-plugin`).
 * Toàn bộ nhãn và mô tả lấy từ `laca_sepay_data` (PHP gettext), không ghi cứng.
 */

( function registerSepayBlockMethod() {
	if (
		! window.wc ||
		! window.wc.wcBlocksRegistry ||
		! window.wc.wcSettings ||
		! window.wp ||
		! window.wp.element ||
		! window.wp.htmlEntities
	) {
		return;
	}

	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { getSetting } = window.wc.wcSettings;
	const { createElement } = window.wp.element;
	const { decodeEntities } = window.wp.htmlEntities;

	const settings = getSetting( 'laca_sepay_data', {} );
	const title = decodeEntities( settings.title || '' );
	const description = decodeEntities( settings.description || '' );
	const features = Array.isArray( settings.supports )
		? settings.supports
		: [ 'products' ];

	const Content = () =>
		description ? createElement( 'p', null, description ) : null;

	const Label = ( props ) => {
		const { PaymentMethodLabel } = props.components;
		return createElement( PaymentMethodLabel, { text: title } );
	};

	registerPaymentMethod( {
		name: 'laca_sepay',
		label: createElement( Label, null ),
		content: createElement( Content, null ),
		edit: createElement( Content, null ),
		canMakePayment: () => true,
		ariaLabel: title,
		supports: {
			features,
		},
	} );
} )();
