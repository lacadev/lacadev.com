/**
 * Mobile Menu
 * Full-screen overlay menu với accordion submenu và hỗ trợ bàn phím (ARIA + Escape).
 */

// Closure refs để closeMobileMenu() dùng được từ bên ngoài
let _burgerBtn = null;
let _overlay = null;

function setExpandedState( burgerBtn, overlay, expanded ) {
	if ( burgerBtn ) {
		burgerBtn.classList.toggle( 'active', expanded );
		burgerBtn.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		const nextLabel = expanded
			? burgerBtn.getAttribute( 'data-label-close' )
			: burgerBtn.getAttribute( 'data-label-open' );
		if ( nextLabel ) {
			burgerBtn.setAttribute( 'aria-label', nextLabel );
		}
	}
	if ( overlay ) {
		overlay.classList.toggle( 'active', expanded );
		overlay.setAttribute( 'aria-hidden', expanded ? 'false' : 'true' );
	}
	document.body.classList.toggle( 'menu-open', expanded );
}

/**
 * Đóng mobile menu từ bên ngoài (dùng trong Swup content:replace hook).
 */
export function closeMobileMenu() {
	setExpandedState( _burgerBtn, _overlay, false );
}

export function initMobileMenu() {
	const burgerBtn = document.getElementById( 'btn-hamburger' );
	const overlay = document.querySelector( '.header__overlay' );
	if ( ! burgerBtn || ! overlay ) {
		return;
	}

	_burgerBtn = burgerBtn;
	_overlay = overlay;

	const controller = new AbortController();
	const { signal } = controller;

	const setSubmenuOpen = ( li, expanded ) => {
		li.classList.toggle( 'open', expanded );
		const btn = li.querySelector(
			':scope > .header__overlay-item-row > .header__submenu-toggle'
		);
		if ( btn ) {
			btn.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
			const nextLabel = expanded
				? btn.getAttribute( 'data-label-collapse' )
				: btn.getAttribute( 'data-label-expand' );
			if ( nextLabel ) {
				btn.setAttribute( 'aria-label', nextLabel );
			}
		}
		if ( ! expanded ) {
			li.querySelectorAll( 'li.has-children.open' ).forEach(
				( child ) => {
					setSubmenuOpen( child, false );
				}
			);
		}
	};

	const resetAccordions = () => {
		overlay
			.querySelectorAll( 'li.has-children.open' )
			.forEach( ( openLi ) => {
				setSubmenuOpen( openLi, false );
			} );
	};

	const closeMenu = ( restoreFocus = false ) => {
		setExpandedState( burgerBtn, overlay, false );
		resetAccordions();
		if ( restoreFocus ) {
			burgerBtn.focus();
		}
	};

	const openMenu = () => {
		setExpandedState( burgerBtn, overlay, true );
		const firstFocusable = overlay.querySelector(
			'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
		);
		if ( firstFocusable ) {
			requestAnimationFrame( () => firstFocusable.focus() );
		}
	};

	burgerBtn.addEventListener(
		'click',
		() => {
			const isActive = burgerBtn.classList.contains( 'active' );
			if ( isActive ) {
				closeMenu( false );
			} else {
				openMenu();
			}
		},
		{ signal }
	);

	const getFocusableElements = () => {
		const nodes = overlay.querySelectorAll(
			'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'
		);
		const visibleOverlayNodes = Array.from( nodes ).filter(
			( el ) => el.offsetParent !== null
		);
		return [ burgerBtn, ...visibleOverlayNodes ];
	};

	document.addEventListener(
		'keydown',
		( e ) => {
			if ( ! overlay.classList.contains( 'active' ) ) {
				return;
			}

			if ( e.key === 'Escape' ) {
				e.preventDefault();
				closeMenu( true );
				return;
			}

			if ( e.key === 'Tab' ) {
				const focusables = getFocusableElements();
				if ( focusables.length === 0 ) {
					return;
				}
				const first = focusables[ 0 ];
				const last = focusables[ focusables.length - 1 ];
				const activeEl = overlay.ownerDocument.activeElement;

				if ( e.shiftKey ) {
					if (
						activeEl === first ||
						! focusables.includes( activeEl )
					) {
						e.preventDefault();
						last.focus();
					}
				} else if (
					activeEl === last ||
					! focusables.includes( activeEl )
				) {
					e.preventDefault();
					first.focus();
				}
			}
		},
		{ signal }
	);

	overlay.querySelectorAll( '.header__submenu-toggle' ).forEach( ( btn ) => {
		btn.addEventListener(
			'click',
			( e ) => {
				e.preventDefault();
				e.stopPropagation();
				const parentLi = btn.closest( 'li.has-children' );
				if ( ! parentLi ) {
					return;
				}
				const willOpen = ! parentLi.classList.contains( 'open' );
				setSubmenuOpen( parentLi, willOpen );
			},
			{ signal }
		);
	} );

	overlay.querySelectorAll( 'a' ).forEach( ( link ) => {
		link.addEventListener(
			'click',
			() => {
				closeMenu( false );
			},
			{ signal }
		);
	} );

	return () => controller.abort();
}
