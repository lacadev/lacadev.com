/**
 * Header
 * Ẩn/hiện header khi scroll, thêm class scrolled khi ra khỏi top.
 */

// Giữ lastScrollTop ngoài closure để resetHeaderState() có thể sync lại.
let lastScrollTop = 0;

export function initHeaderScroll() {
	const header = document.getElementById( 'header' );
	if ( ! header ) {
		return;
	}

	const controller = new AbortController();
	const THRESHOLD = 100;

	window.addEventListener(
		'scroll',
		() => {
			const scrollTop =
				window.pageYOffset || document.documentElement.scrollTop;

			header.classList.toggle( 'header--scrolled', scrollTop > 50 );

			if ( scrollTop > THRESHOLD ) {
				header.classList.toggle(
					'header--hidden',
					scrollTop > lastScrollTop
				);
			} else {
				header.classList.remove( 'header--hidden' );
			}

			lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
		},
		{ passive: true, signal: controller.signal }
	);

	return () => controller.abort();
}

/**
 * Đồng bộ lại trạng thái header sau Swup navigation.
 * Phải gọi trên content:replace để tránh header bị kẹt ở trạng thái trang cũ.
 */
export function resetHeaderState() {
	const header = document.getElementById( 'header' );
	if ( ! header ) {
		return;
	}

	const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

	// Sync lastScrollTop về vị trí hiện tại để scroll listener hoạt động đúng ngay từ đầu
	lastScrollTop = scrollTop;

	header.classList.toggle( 'header--scrolled', scrollTop > 50 );
	// Luôn show header khi vào trang mới
	header.classList.remove( 'header--hidden' );
}

/**
 * Desktop Menu (cấp 2 & cấp 3):
 * - Đo getBoundingClientRect() khi mở submenu; nếu tràn mép phải viewport thì gắn .is-flip.
 * - Phím Escape đóng submenu đang mở và trả focus về mục cha cấp 1.
 */
export function initDesktopMenu() {
	const menuList = document.querySelector( '.header__menu-list' );
	if ( ! menuList ) {
		return;
	}

	const controller = new AbortController();
	const { signal } = controller;
	const EDGE_PADDING = 12;
	let suppressingEscFocus = false;

	const updateFlipState = ( li ) => {
		const subMenu = li.querySelector( ':scope > ul.sub-menu' );
		if ( ! subMenu ) {
			return;
		}
		subMenu.classList.remove( 'is-flip' );
		const rect = subMenu.getBoundingClientRect();
		if ( rect.right > window.innerWidth - EDGE_PADDING ) {
			subMenu.classList.add( 'is-flip' );
		}
	};

	menuList.querySelectorAll( 'li.has-children' ).forEach( ( li ) => {
		const handleOpen = () => {
			if ( suppressingEscFocus ) {
				return;
			}
			const topLi = li.closest( '.header__menu-list > li' );
			if ( topLi ) {
				topLi.classList.remove( 'is-esc-closed' );
			}
			updateFlipState( li );
		};

		li.addEventListener( 'mouseenter', handleOpen, { signal } );
		li.addEventListener( 'focusin', handleOpen, { signal } );
	} );

	menuList
		.querySelectorAll( ':scope > li.has-children' )
		.forEach( ( topLi ) => {
			topLi.addEventListener(
				'mouseleave',
				() => {
					topLi.classList.remove( 'is-esc-closed' );
				},
				{ signal }
			);

			topLi.addEventListener(
				'focusout',
				( e ) => {
					if ( ! topLi.contains( e.relatedTarget ) ) {
						topLi.classList.remove( 'is-esc-closed' );
					}
				},
				{ signal }
			);
		} );

	menuList.addEventListener(
		'keydown',
		( e ) => {
			if ( e.key !== 'Escape' ) {
				return;
			}
			const activeEl = menuList.ownerDocument.activeElement;
			if ( ! activeEl || ! menuList.contains( activeEl ) ) {
				return;
			}
			const topLi = activeEl.closest( '.header__menu-list > li' );
			if ( ! topLi ) {
				return;
			}

			e.preventDefault();
			topLi.querySelectorAll( 'li.open' ).forEach( ( node ) => {
				node.classList.remove( 'open' );
			} );
			topLi.classList.remove( 'open' );
			topLi.classList.add( 'is-esc-closed' );

			const topLink = topLi.querySelector( ':scope > a' );
			if ( topLink ) {
				suppressingEscFocus = true;
				topLink.focus();
				suppressingEscFocus = false;
			}
		},
		{ signal }
	);

	return () => controller.abort();
}
