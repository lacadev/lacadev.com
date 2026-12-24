/**
 * Slide-over Cart Drawer (Cache-safe, Vanilla JS, WCAG 2.2 AA).
 *
 * - Keeps `<a class="header__cart" href="{cart_url}">` working without JS.
 * - On cart/checkout pages (`body.woocommerce-cart` / `body.woocommerce-checkout`),
 *   lets the link navigate normally instead of opening the drawer.
 * - Always hydrates fresh cart items from WC fragments on open (never relies on cached HTML).
 * - Quantity +/- and remove actions call `/?wc-ajax=laca_cart_update` with fresh nonce
 *   from the rendered fragment body.
 */

let drawerBound = false;

const FOCUSABLE_SELECTOR = [
	'a[href]',
	'button:not([disabled])',
	'input:not([disabled]):not([type="hidden"])',
	'select:not([disabled])',
	'textarea:not([disabled])',
	'[tabindex]:not([tabindex="-1"])',
].join( ', ' );

export function initCartDrawer() {
	if ( drawerBound ) {
		return;
	}

	const drawer = document.getElementById( 'ed-cart-drawer' );
	if ( ! drawer ) {
		return;
	}

	drawerBound = true;

	const panel = drawer.querySelector( '.ed-cart-drawer__panel' );
	const bodyEl = drawer.querySelector( '.ed-cart-drawer__body' );
	if ( ! panel || ! bodyEl ) {
		return;
	}
	const titleEl = drawer.querySelector( '#ed-cart-drawer-title' );

	let isOpen = false;
	let lastTrigger = null;
	let closeTimer = null;
	let pendingFetch = null;

	const prefersReducedMotion = () =>
		Boolean(
			window.matchMedia &&
				window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
		);

	const isCartOrCheckoutPage = () =>
		document.body.classList.contains( 'woocommerce-cart' ) ||
		document.body.classList.contains( 'woocommerce-checkout' );

	const setExpanded = ( expanded ) => {
		document.querySelectorAll( 'a.header__cart' ).forEach( ( link ) => {
			link.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		} );
	};

	const lockBodyScroll = () => {
		const scrollBarW =
			window.innerWidth - document.documentElement.clientWidth;
		if ( scrollBarW > 0 ) {
			document.body.style.paddingRight = `${ scrollBarW }px`;
		}
		document.body.classList.add( 'ed-cart-drawer-open' );
	};

	const unlockBodyScroll = () => {
		document.body.classList.remove( 'ed-cart-drawer-open' );
		document.body.style.paddingRight = '';
	};

	const syncSessionStorageFragments = ( fragments ) => {
		if ( ! fragments || typeof fragments !== 'object' ) {
			return;
		}
		try {
			for ( let i = 0; i < window.sessionStorage.length; i++ ) {
				const key = window.sessionStorage.key( i );
				if ( ! key || ! key.startsWith( 'wc_fragments_' ) ) {
					continue;
				}
				const existing = JSON.parse(
					window.sessionStorage.getItem( key ) || '{}'
				);
				if ( existing && typeof existing === 'object' ) {
					window.sessionStorage.setItem(
						key,
						JSON.stringify( { ...existing, ...fragments } )
					);
				}
			}
		} catch ( e ) {
			// Ignore private browsing / storage quota errors.
		}
	};

	const applyHeaderFragment = ( html ) => {
		if ( typeof html !== 'string' || ! html.includes( 'header__cart' ) ) {
			return;
		}
		const doc = new window.DOMParser().parseFromString( html, 'text/html' );
		const next = doc.querySelector( 'a.header__cart' );
		if ( ! next ) {
			return;
		}
		const nextCount = next.querySelector( '.header__cart-count' );
		const nextLabel = next.getAttribute( 'aria-label' );
		const countNum = nextCount
			? parseInt( nextCount.textContent || '0', 10 ) || 0
			: 0;

		document.querySelectorAll( 'a.header__cart' ).forEach( ( curLink ) => {
			const curCount = curLink.querySelector( '.header__cart-count' );
			if ( curCount ) {
				curCount.textContent = String( countNum );
				curCount.classList.toggle(
					'header__cart-count--empty',
					countNum <= 0
				);
			}
			if ( nextLabel ) {
				curLink.setAttribute( 'aria-label', nextLabel );
			}
			curLink.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		} );
	};

	const applyBodyFragment = ( html ) => {
		if ( typeof html !== 'string' ) {
			return false;
		}
		const doc = new window.DOMParser().parseFromString( html, 'text/html' );
		const nextBody = doc.querySelector( '.ed-cart-drawer__body' );
		if ( ! nextBody ) {
			return false;
		}
		bodyEl.innerHTML = nextBody.innerHTML;
		if ( nextBody.dataset.nonce ) {
			bodyEl.dataset.nonce = nextBody.dataset.nonce;
		} else {
			delete bodyEl.dataset.nonce;
		}
		bodyEl.removeAttribute( 'aria-busy' );
		return true;
	};

	const applyFragments = ( fragments ) => {
		if ( ! fragments || typeof fragments !== 'object' ) {
			return false;
		}
		let updatedBody = false;
		if ( typeof fragments[ 'a.header__cart' ] === 'string' ) {
			applyHeaderFragment( fragments[ 'a.header__cart' ] );
		}
		if ( typeof fragments[ 'div.ed-cart-drawer__body' ] === 'string' ) {
			updatedBody = applyBodyFragment(
				fragments[ 'div.ed-cart-drawer__body' ]
			);
		}
		syncSessionStorageFragments( fragments );
		return updatedBody;
	};

	const renderLoadingState = () => {
		bodyEl.setAttribute( 'aria-busy', 'true' );
		const loadingText = drawer.dataset.loadingText || '';
		bodyEl.innerHTML = '';
		const p = document.createElement( 'p' );
		p.className = 'ed-cart-drawer__status';
		p.textContent = loadingText;
		bodyEl.appendChild( p );
	};

	const renderErrorState = ( message ) => {
		bodyEl.removeAttribute( 'aria-busy' );
		const errorText = message || drawer.dataset.errorText || '';
		const cartUrl = drawer.dataset.cartUrl || '';
		const viewCartLabel = drawer.dataset.viewCartLabel || '';

		bodyEl.innerHTML = '';
		const wrap = document.createElement( 'div' );
		wrap.className = 'ed-cart-drawer__error';

		const p = document.createElement( 'p' );
		p.className = 'ed-cart-drawer__error-text';
		p.textContent = errorText;
		wrap.appendChild( p );

		if ( cartUrl && viewCartLabel ) {
			const link = document.createElement( 'a' );
			link.className = 'ed-link';
			link.href = cartUrl;
			link.textContent = viewCartLabel;
			wrap.appendChild( link );
		}

		bodyEl.appendChild( wrap );
	};

	const fetchRefreshedFragments = ( options = {} ) => {
		const { silent = false } = options;
		const endpoint =
			drawer.dataset.wcAjaxFragments ||
			document.querySelector( 'a.header__cart' )?.dataset
				.wcAjaxFragments ||
			'';
		if ( ! endpoint ) {
			if ( ! silent ) {
				renderErrorState();
			}
			return Promise.resolve( false );
		}

		if ( ! silent ) {
			renderLoadingState();
		}

		const requestId = Symbol( 'cart-fetch' );
		pendingFetch = requestId;

		return window
			.fetch( endpoint, {
				method: 'POST',
				credentials: 'same-origin',
			} )
			.then( ( res ) => ( res.ok ? res.json() : null ) )
			.then( ( data ) => {
				if ( pendingFetch !== requestId ) {
					return false;
				}
				if ( ! data?.fragments || ! applyFragments( data.fragments ) ) {
					if ( ! silent ) {
						renderErrorState();
					}
					return false;
				}
				return true;
			} )
			.catch( () => {
				if ( pendingFetch === requestId && ! silent ) {
					renderErrorState();
				}
				return false;
			} );
	};

	const openDrawer = ( triggerEl, options = {} ) => {
		if ( closeTimer ) {
			window.clearTimeout( closeTimer );
			closeTimer = null;
		}

		lastTrigger =
			triggerEl || document.querySelector( 'a.header__cart' ) || null;
		isOpen = true;

		drawer.hidden = false;
		setExpanded( true );
		lockBodyScroll();

		if ( prefersReducedMotion() ) {
			drawer.classList.add( 'is-open' );
		} else {
			window.requestAnimationFrame( () => {
				if ( isOpen ) {
					drawer.classList.add( 'is-open' );
				}
			} );
		}

		panel.focus( { preventScroll: true } );

		if ( ! options.skipFetch ) {
			fetchRefreshedFragments();
		}
	};

	const finishClose = () => {
		if ( ! isOpen ) {
			drawer.hidden = true;
		}
		if ( closeTimer ) {
			window.clearTimeout( closeTimer );
			closeTimer = null;
		}
	};

	const closeDrawer = () => {
		if ( ! isOpen ) {
			return;
		}
		isOpen = false;
		drawer.classList.remove( 'is-open' );
		setExpanded( false );
		unlockBodyScroll();

		if ( prefersReducedMotion() ) {
			finishClose();
		} else {
			const onEnd = ( e ) => {
				if ( e.target === panel ) {
					panel.removeEventListener( 'transitionend', onEnd );
					finishClose();
				}
			};
			panel.addEventListener( 'transitionend', onEnd );
			closeTimer = window.setTimeout( () => {
				panel.removeEventListener( 'transitionend', onEnd );
				finishClose();
			}, 380 );
		}

		const focusTarget =
			lastTrigger && document.contains( lastTrigger )
				? lastTrigger
				: document.querySelector( 'a.header__cart' );
		if ( focusTarget ) {
			focusTarget.focus( { preventScroll: true } );
		}
	};

	const getFocusableElements = () =>
		Array.from( panel.querySelectorAll( FOCUSABLE_SELECTOR ) ).filter(
			( el ) => {
				if ( el.offsetParent === null ) {
					return false;
				}
				return true;
			}
		);

	const handleFocusTrap = ( e ) => {
		if ( e.key !== 'Tab' || ! isOpen ) {
			return;
		}
		const focusables = getFocusableElements();
		if ( ! focusables.length ) {
			e.preventDefault();
			panel.focus();
			return;
		}
		const first = focusables[ 0 ];
		const last = focusables[ focusables.length - 1 ];
		const active = panel.ownerDocument.activeElement;

		if ( e.shiftKey ) {
			if (
				active === first ||
				active === panel ||
				! panel.contains( active )
			) {
				e.preventDefault();
				last.focus();
			}
		} else if ( active === last || ! panel.contains( active ) ) {
			e.preventDefault();
			first.focus();
		}
	};

	const findCartRow = ( cartKey ) => {
		const escapedKey = window.CSS?.escape
			? window.CSS.escape( cartKey )
			: cartKey.replace( /["\\]/g, '\\$&' );
		return bodyEl.querySelector( `[data-cart-key="${ escapedKey }"]` );
	};

	const updateCartItem = ( itemEl, action, nextQty, hasRetried = false ) => {
		const cartKey = itemEl.dataset.cartKey || '';
		const nonce = bodyEl.dataset.nonce || '';
		const endpoint =
			drawer.dataset.wcAjaxUpdate ||
			document.querySelector( 'a.header__cart' )?.dataset.wcAjaxUpdate ||
			'';

		if ( ! cartKey || ! endpoint || ! nonce ) {
			return;
		}

		const itemButtons = itemEl.querySelectorAll( 'button' );
		itemEl.setAttribute( 'aria-busy', 'true' );
		itemButtons.forEach( ( b ) => {
			b.disabled = true;
		} );

		const payload = new window.URLSearchParams();
		payload.append( 'cart_key', cartKey );
		payload.append( 'quantity', String( Math.max( 0, nextQty ) ) );
		payload.append( 'nonce', nonce );

		window
			.fetch( endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type':
						'application/x-www-form-urlencoded; charset=UTF-8',
				},
				body: payload.toString(),
			} )
			.then( async ( res ) => {
				const json = await res.json().catch( () => null );
				return { ok: res.ok, status: res.status, json };
			} )
			.then( async ( { ok, status, json } ) => {
				if ( ok && json?.fragments ) {
					applyFragments( json.fragments );

					// Restore focus cleanly after DOM replacement.
					const updatedRow = findCartRow( cartKey );
					if ( updatedRow ) {
						const sameBtn = updatedRow.querySelector(
							`[data-cart-action="${ action }"]:not([disabled])`
						);
						const fallbackBtn = updatedRow.querySelector(
							'button:not([disabled]), a[href]'
						);
						if ( sameBtn ) {
							sameBtn.focus();
						} else if ( fallbackBtn ) {
							fallbackBtn.focus();
						} else {
							panel.focus();
						}
					} else if ( titleEl ) {
						titleEl.setAttribute( 'tabindex', '-1' );
						titleEl.focus();
					} else {
						panel.focus();
					}

					if ( window.jQuery ) {
						window
							.jQuery( document.body )
							.trigger( 'wc_fragments_refreshed' );
					}
					return;
				}

				// On first 403 (e.g. expired nonce), refresh fragments to fetch a fresh nonce and retry once.
				if ( status === 403 && ! hasRetried ) {
					const refreshed = await fetchRefreshedFragments( {
						silent: true,
					} );
					const freshNonce = bodyEl.dataset.nonce || '';
					if ( refreshed && freshNonce && freshNonce !== nonce ) {
						const freshRow = findCartRow( cartKey );
						if ( freshRow ) {
							updateCartItem( freshRow, action, nextQty, true );
						} else {
							panel.focus();
						}
						return;
					}
				}

				// Server error (403 after retry / 404 / etc.)
				const errMsg = json?.data?.message || drawer.dataset.errorText;
				renderErrorState( errMsg );
				panel.focus();
			} )
			.catch( () => {
				itemEl.removeAttribute( 'aria-busy' );
				itemButtons.forEach( ( b ) => {
					b.disabled = false;
				} );
				renderErrorState();
				panel.focus();
			} );
	};

	// Document-level delegation for header cart trigger
	document.addEventListener( 'click', ( e ) => {
		const trigger = e.target.closest( 'a.header__cart' );
		if ( ! trigger ) {
			return;
		}
		if ( isCartOrCheckoutPage() ) {
			return;
		}
		e.preventDefault();
		if ( isOpen ) {
			closeDrawer();
		} else {
			openDrawer( trigger );
		}
	} );

	// Close triggers (backdrop + close button) & item controls inside drawer
	drawer.addEventListener( 'click', ( e ) => {
		if ( e.target.closest( '[data-cart-close]' ) ) {
			e.preventDefault();
			closeDrawer();
			return;
		}

		const actionBtn = e.target.closest( '[data-cart-action]' );
		if ( ! actionBtn || actionBtn.disabled ) {
			return;
		}

		const itemEl = actionBtn.closest( '[data-cart-key]' );
		if ( ! itemEl ) {
			return;
		}

		const action = actionBtn.dataset.cartAction;
		if ( action === 'remove' ) {
			e.preventDefault();
			updateCartItem( itemEl, action, 0 );
			return;
		}

		if ( action === 'decrease' || action === 'increase' ) {
			e.preventDefault();
			const qtyEl = itemEl.querySelector( '[data-cart-qty]' );
			const curQty = parseInt( qtyEl?.textContent || '1', 10 ) || 1;
			const nextQty = action === 'increase' ? curQty + 1 : curQty - 1;
			updateCartItem( itemEl, action, Math.max( 0, nextQty ) );
		}
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if ( ! isOpen ) {
			return;
		}
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			closeDrawer();
			return;
		}
		handleFocusTrap( e );
	} );

	// WooCommerce jQuery event bridge (if jQuery is loaded on WC pages)
	if ( window.jQuery ) {
		const $body = window.jQuery( document.body );

		$body.on( 'added_to_cart', ( _event, fragments ) => {
			let hasFreshBody = false;
			if ( fragments && typeof fragments === 'object' ) {
				hasFreshBody = applyFragments( fragments );
			}
			if ( ! isCartOrCheckoutPage() ) {
				openDrawer( null, { skipFetch: hasFreshBody } );
			}
		} );

		$body.on( 'wc_fragments_refreshed', () => {
			// Ensure badge empty-state class stays synchronized after WC's own fragment swap.
			document.querySelectorAll( 'a.header__cart' ).forEach( ( link ) => {
				const countEl = link.querySelector( '.header__cart-count' );
				if ( countEl ) {
					const num = parseInt( countEl.textContent || '0', 10 ) || 0;
					countEl.classList.toggle(
						'header__cart-count--empty',
						num <= 0
					);
				}
				link.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
			} );
		} );
	}
}
