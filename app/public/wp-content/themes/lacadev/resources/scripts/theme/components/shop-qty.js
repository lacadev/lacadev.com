/**
 * WooCommerce Quantity Input − / + Button Handler.
 *
 * Uses single document-level click delegation so buttons continue to work
 * after WooCommerce cart fragments or variation form updates.
 */

let qtyBound = false;

export function initShopQuantityButtons() {
	if ( qtyBound ) {
		return;
	}
	qtyBound = true;

	document.addEventListener( 'click', ( event ) => {
		const btn = event.target.closest( '[data-ed-qty]' );
		if ( ! btn ) {
			return;
		}

		const wrapper = btn.closest( '.quantity' );
		if ( ! wrapper ) {
			return;
		}

		const input = wrapper.querySelector( 'input.qty' );
		if ( ! input || input.disabled || input.readOnly ) {
			return;
		}

		const step = parseFloat( input.step ) || 1;
		const min = input.min !== '' ? parseFloat( input.min ) : 1;
		const max = input.max !== '' ? parseFloat( input.max ) : Infinity;
		const current = parseFloat( input.value );
		const baseVal = Number.isNaN( current ) ? min : current;

		let nextVal =
			btn.dataset.edQty === 'plus' ? baseVal + step : baseVal - step;

		if ( nextVal < min ) {
			nextVal = min;
		}
		if ( nextVal > max ) {
			nextVal = max;
		}

		// Avoid floating point noise for fractional steps.
		const decimals = ( String( step ).split( '.' )[ 1 ] || '' ).length;
		input.value =
			decimals > 0
				? nextVal.toFixed( decimals )
				: String( Math.round( nextVal ) );

		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	} );
}

/**
 * Keep header cart badge accurate even when full-page caching serves stale HTML.
 *
 * Strategy:
 * 1. If WooCommerce stored a fresh `a.header__cart` fragment in sessionStorage,
 *    hydrate count + aria-label immediately with 0 network requests.
 * 2. If cookie `woocommerce_items_in_cart=1` is present and the displayed count is 0
 *    (stale cached page, new tab), fetch `/?wc-ajax=get_refreshed_fragments` once.
 * 3. If cookie `woocommerce_items_in_cart` is absent and displayed count > 0, reset to 0.
 */
export function initHeaderCartSync() {
	const cartLink = document.querySelector( 'a.header__cart' );
	if ( ! cartLink ) {
		return;
	}

	const applyFragmentHtml = ( html ) => {
		if ( typeof html !== 'string' || ! html.includes( 'header__cart' ) ) {
			return false;
		}
		const doc = new window.DOMParser().parseFromString( html, 'text/html' );
		const next = doc.querySelector( 'a.header__cart' );
		if ( ! next ) {
			return false;
		}
		const nextCount = next.querySelector( '.header__cart-count' );
		const curCount = cartLink.querySelector( '.header__cart-count' );
		if ( nextCount && curCount ) {
			const countNum = parseInt( nextCount.textContent || '0', 10 ) || 0;
			curCount.textContent = String( countNum );
			curCount.classList.toggle(
				'header__cart-count--empty',
				countNum <= 0
			);
		}
		const nextLabel = next.getAttribute( 'aria-label' );
		if ( nextLabel ) {
			cartLink.setAttribute( 'aria-label', nextLabel );
		}
		return true;
	};

	const hasItemsCookie = /(?:^|;\s*)woocommerce_items_in_cart=1(?:;|$)/.test(
		document.cookie
	);

	// 1. Try WooCommerce sessionStorage fragments first (0 network cost).
	let syncedFromStorage = false;
	try {
		for ( let i = 0; i < window.sessionStorage.length; i++ ) {
			const key = window.sessionStorage.key( i );
			if ( ! key || ! key.startsWith( 'wc_fragments_' ) ) {
				continue;
			}
			const parsed = JSON.parse(
				window.sessionStorage.getItem( key ) || '{}'
			);
			if ( parsed && typeof parsed[ 'a.header__cart' ] === 'string' ) {
				syncedFromStorage = applyFragmentHtml(
					parsed[ 'a.header__cart' ]
				);
				if ( syncedFromStorage ) {
					break;
				}
			}
		}
	} catch ( e ) {
		// Ignore storage access errors in private browsing modes.
	}

	const countEl = cartLink.querySelector( '.header__cart-count' );
	const currentCount = parseInt( countEl?.textContent || '0', 10 ) || 0;

	// 2. Cookie indicates cart has items, but cached HTML still says 0.
	if ( hasItemsCookie && ! syncedFromStorage && currentCount === 0 ) {
		const endpoint = cartLink.dataset.wcAjaxFragments;
		if ( endpoint ) {
			window
				.fetch( endpoint, {
					method: 'POST',
					credentials: 'same-origin',
				} )
				.then( ( res ) => ( res.ok ? res.json() : null ) )
				.then( ( data ) => {
					if ( data?.fragments?.[ 'a.header__cart' ] ) {
						applyFragmentHtml( data.fragments[ 'a.header__cart' ] );
					}
				} )
				.catch( () => {} );
		}
		return;
	}

	// 3. No cart items cookie, yet cached HTML shows stale count > 0.
	if ( ! hasItemsCookie && ! syncedFromStorage && currentCount > 0 ) {
		if ( countEl ) {
			countEl.textContent = '0';
			countEl.classList.add( 'header__cart-count--empty' );
		}
		if ( cartLink.dataset.emptyLabel ) {
			cartLink.setAttribute( 'aria-label', cartLink.dataset.emptyLabel );
		}
	}
}
