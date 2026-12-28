/**
 * UI Utilities
 *
 * 3 lightweight frontend features:
 *   1. Back to Top button
 *   2. Copy Code button (auto-inject vào <pre><code>)
 *   3. Image Lightbox (click-to-zoom cho ảnh trong bài viết)
 *
 * @package
 */

// ─── 1. Back to Top ──────────────────────────────────────────────────────────

export function initBackToTop() {
	const btn = document.getElementById( 'laca-back-top' );
	if ( ! btn || btn.dataset.bttReady === '1' ) {
		return;
	}
	btn.dataset.bttReady = '1';

	const threshold = btn.closest( '.laca-floating-stack' ) ? 600 : 300;
	const toggle = () => {
		const show = window.scrollY > threshold;
		btn.classList.toggle( 'is-visible', show );
	};

	window.addEventListener( 'scroll', toggle, { passive: true } );
	btn.addEventListener( 'click', () => {
		const reduced =
			window.matchMedia &&
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		window.scrollTo( {
			top: 0,
			behavior: reduced ? 'instant' : 'smooth',
		} );
	} );
	toggle();
}

// ─── 2. Copy Code Button ──────────────────────────────────────────────────────

export function initCopyCode( root = document ) {
	root.querySelectorAll( 'pre code, .wp-block-code code' ).forEach(
		( code ) => {
			const pre = code.closest( 'pre' );
			if ( ! pre || pre.querySelector( '.laca-copy-btn' ) ) {
				return;
			}

			pre.style.position = 'relative';

			const btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'laca-copy-btn';
			btn.textContent = 'Copy';
			btn.setAttribute( 'aria-label', 'Copy code' );

			btn.addEventListener( 'click', () => {
				navigator.clipboard
					.writeText( code.innerText )
					.then( () => {
						btn.textContent = '✓ Copied';
						btn.classList.add( 'is-copied' );
						setTimeout( () => {
							btn.textContent = 'Copy';
							btn.classList.remove( 'is-copied' );
						}, 1800 );
					} )
					.catch( () => {
						btn.textContent = 'Lỗi';
						setTimeout( () => {
							btn.textContent = 'Copy';
						}, 1500 );
					} );
			} );

			pre.appendChild( btn );
		}
	);
}

// ─── 3. Image Lightbox (single + grouped [data-laca-gallery]) ─────────────────

let lightboxApi = null;

function getLightboxStrings() {
	const cfg =
		( typeof window !== 'undefined' &&
			window.themeData &&
			window.themeData.lightbox ) ||
		{};
	return {
		dialogLabel: cfg.dialogLabel || 'Xem ảnh lớn',
		close: cfg.close || 'Đóng',
		prev: cfg.prev || 'Ảnh trước',
		next: cfg.next || 'Ảnh sau',
		counter: cfg.counter || '%1$d / %2$d',
		loading: cfg.loading || 'Đang tải ảnh…',
	};
}

function formatCounter( tpl, index, total ) {
	return String( tpl )
		.replace( '%1$d', String( index ) )
		.replace( '%2$d', String( total ) );
}

function ensureLightbox() {
	if ( lightboxApi ) {
		return lightboxApi;
	}

	const strings = getLightboxStrings();
	let box = document.getElementById( 'laca-lightbox' );
	if ( ! box ) {
		box = document.createElement( 'div' );
		box.id = 'laca-lightbox';
		box.className = 'laca-lightbox';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.setAttribute( 'aria-label', strings.dialogLabel );
		box.setAttribute( 'aria-hidden', 'true' );

		box.innerHTML = `
			<div class="laca-lightbox__topbar">
				<p class="laca-lightbox__counter" id="laca-lightbox-counter" hidden></p>
				<button type="button" class="laca-lightbox__btn laca-lightbox__close" id="laca-lightbox-close" aria-label=""></button>
			</div>
			<button type="button" class="laca-lightbox__btn laca-lightbox__nav laca-lightbox__nav--prev" id="laca-lightbox-prev" aria-label="" hidden>&#8249;</button>
			<div class="laca-lightbox__stage" id="laca-lightbox-stage">
				<span class="laca-lightbox__spinner" aria-hidden="true"></span>
				<img class="laca-lightbox__img" alt="" id="laca-lightbox-img">
			</div>
			<button type="button" class="laca-lightbox__btn laca-lightbox__nav laca-lightbox__nav--next" id="laca-lightbox-next" aria-label="" hidden>&#8250;</button>
			<div class="laca-lightbox__foot">
				<p class="laca-lightbox__caption" id="laca-lightbox-caption"></p>
				<p class="laca-lightbox__meta" id="laca-lightbox-meta"></p>
			</div>
		`;
		document.body.appendChild( box );
	}

	const closeBtn = box.querySelector( '#laca-lightbox-close' );
	const prevBtn = box.querySelector( '#laca-lightbox-prev' );
	const nextBtn = box.querySelector( '#laca-lightbox-next' );
	const counterEl = box.querySelector( '#laca-lightbox-counter' );
	const stageEl = box.querySelector( '#laca-lightbox-stage' );
	const imgEl = box.querySelector( '#laca-lightbox-img' );
	const captionEl = box.querySelector( '#laca-lightbox-caption' );
	const metaEl = box.querySelector( '#laca-lightbox-meta' );

	closeBtn.textContent = '✕';
	closeBtn.setAttribute( 'aria-label', strings.close );
	prevBtn.setAttribute( 'aria-label', strings.prev );
	nextBtn.setAttribute( 'aria-label', strings.next );

	let currentItems = [];
	let currentIndex = 0;
	let lastTrigger = null;
	let isOpen = false;
	let loadToken = 0;

	const preloadItem = ( idx ) => {
		if ( idx < 0 || idx >= currentItems.length ) {
			return;
		}
		const url = currentItems[ idx ] && currentItems[ idx ].src;
		if ( ! url ) {
			return;
		}
		const pre = new window.Image();
		pre.src = url;
	};

	const renderSlide = ( idx ) => {
		if ( ! currentItems.length ) {
			return;
		}
		const total = currentItems.length;
		currentIndex = ( ( idx % total ) + total ) % total;
		const item = currentItems[ currentIndex ];

		const multi = total > 1;
		prevBtn.hidden = ! multi;
		nextBtn.hidden = ! multi;
		counterEl.hidden = ! multi;
		if ( multi ) {
			counterEl.textContent = formatCounter(
				strings.counter,
				currentIndex + 1,
				total
			);
		} else {
			counterEl.textContent = '';
		}

		captionEl.textContent = item.caption || '';
		metaEl.textContent = item.meta || '';

		const token = ++loadToken;
		box.classList.add( 'is-loading' );
		imgEl.alt = item.alt || item.caption || '';

		const finishLoad = () => {
			if ( token === loadToken ) {
				box.classList.remove( 'is-loading' );
			}
		};
		imgEl.onload = finishLoad;
		imgEl.onerror = finishLoad;
		imgEl.src = item.src || '';
		if ( imgEl.complete && imgEl.naturalWidth > 0 ) {
			finishLoad();
		}

		if ( multi ) {
			preloadItem( ( currentIndex + 1 ) % total );
			preloadItem( ( currentIndex - 1 + total ) % total );
		}
	};

	const getFocusableControls = () =>
		Array.from(
			box.querySelectorAll( 'button:not([hidden]):not(:disabled)' )
		);

	const close = () => {
		if ( ! isOpen ) {
			return;
		}
		isOpen = false;
		box.classList.remove( 'is-open', 'is-loading' );
		box.setAttribute( 'aria-hidden', 'true' );
		document.body.style.overflow = '';
		imgEl.onload = null;
		imgEl.onerror = null;
		imgEl.removeAttribute( 'src' );
		const trigger = lastTrigger;
		lastTrigger = null;
		if ( trigger && typeof trigger.focus === 'function' ) {
			trigger.focus();
		}
	};

	const open = ( items, startIndex, triggerEl ) => {
		if ( ! Array.isArray( items ) || items.length === 0 ) {
			return;
		}
		currentItems = items;
		lastTrigger = triggerEl || box.ownerDocument.activeElement;
		isOpen = true;
		box.setAttribute( 'aria-hidden', 'false' );
		box.classList.add( 'is-open' );
		document.body.style.overflow = 'hidden';
		renderSlide( startIndex || 0 );
		closeBtn.focus();
	};

	closeBtn.addEventListener( 'click', close );
	prevBtn.addEventListener( 'click', () => renderSlide( currentIndex - 1 ) );
	nextBtn.addEventListener( 'click', () => renderSlide( currentIndex + 1 ) );

	box.addEventListener( 'click', ( e ) => {
		if ( e.target === box || e.target === stageEl ) {
			close();
		}
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if ( ! isOpen ) {
			return;
		}
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			close();
			return;
		}
		if ( e.key === 'ArrowLeft' && currentItems.length > 1 ) {
			e.preventDefault();
			renderSlide( currentIndex - 1 );
			return;
		}
		if ( e.key === 'ArrowRight' && currentItems.length > 1 ) {
			e.preventDefault();
			renderSlide( currentIndex + 1 );
			return;
		}
		if ( e.key === 'Tab' ) {
			const focusables = getFocusableControls();
			if ( focusables.length === 0 ) {
				return;
			}
			const first = focusables[ 0 ];
			const last = focusables[ focusables.length - 1 ];
			const active = box.ownerDocument.activeElement;
			if ( e.shiftKey ) {
				if ( active === first || ! box.contains( active ) ) {
					e.preventDefault();
					last.focus();
				}
			} else if ( active === last || ! box.contains( active ) ) {
				e.preventDefault();
				first.focus();
			}
		}
	} );

	// Horizontal pointer swipe navigation (40px threshold)
	let pointerStartX = null;
	let pointerStartY = null;
	let activePointerId = null;

	stageEl.addEventListener( 'pointerdown', ( e ) => {
		if ( ! isOpen || currentItems.length <= 1 ) {
			return;
		}
		pointerStartX = e.clientX;
		pointerStartY = e.clientY;
		activePointerId = e.pointerId;
	} );

	const handlePointerEnd = ( e ) => {
		if (
			! isOpen ||
			pointerStartX === null ||
			( activePointerId !== null && e.pointerId !== activePointerId )
		) {
			return;
		}
		const dx = e.clientX - pointerStartX;
		const dy = e.clientY - pointerStartY;
		pointerStartX = null;
		pointerStartY = null;
		activePointerId = null;

		if ( Math.abs( dx ) >= 40 && Math.abs( dx ) > Math.abs( dy ) ) {
			if ( dx < 0 ) {
				renderSlide( currentIndex + 1 );
			} else {
				renderSlide( currentIndex - 1 );
			}
		}
	};

	stageEl.addEventListener( 'pointerup', handlePointerEnd );
	stageEl.addEventListener( 'pointercancel', () => {
		pointerStartX = null;
		pointerStartY = null;
		activePointerId = null;
	} );

	lightboxApi = { open, close };
	return lightboxApi;
}

export function initImageLightbox( root = document ) {
	const lb = ensureLightbox();

	// 1. Grouped album triggers: [data-laca-gallery="{id}"]
	root.querySelectorAll( '[data-laca-gallery]' ).forEach( ( trigger ) => {
		if ( trigger.dataset.lacaLightboxBound === '1' ) {
			return;
		}
		trigger.dataset.lacaLightboxBound = '1';

		trigger.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			const groupId = trigger.getAttribute( 'data-laca-gallery' ) || '';
			const escapedGroup =
				window.CSS && typeof window.CSS.escape === 'function'
					? window.CSS.escape( groupId )
					: groupId.replace( /[^a-zA-Z0-9_-]/g, '\\$&' );
			const groupNodes = groupId
				? Array.from(
						document.querySelectorAll(
							`[data-laca-gallery="${ escapedGroup }"]`
						)
				  )
				: [ trigger ];

			const items = groupNodes.map( ( node ) => {
				const innerImg = node.querySelector( 'img' );
				const src =
					node.getAttribute( 'data-full' ) ||
					node.getAttribute( 'href' ) ||
					( innerImg && ( innerImg.currentSrc || innerImg.src ) ) ||
					'';
				const alt = ( innerImg && innerImg.alt ) || '';
				const cap =
					node.getAttribute( 'data-caption' ) !== null
						? node.getAttribute( 'data-caption' )
						: alt;
				const meta = node.getAttribute( 'data-meta' ) || '';
				return { src, alt, caption: cap || '', meta };
			} );

			const startIdx = Math.max( 0, groupNodes.indexOf( trigger ) );
			lb.open( items, startIdx, trigger );
		} );
	} );

	// 2. Legacy linked images in post content: <a href="*.jpg"><img></a>
	const imgExtRe = /\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i;

	root.querySelectorAll(
		'.post-body a[href], .entry-content a[href], .single-template a[href]'
	).forEach( ( link ) => {
		if (
			link.dataset.lacaLightboxBound === '1' ||
			link.hasAttribute( 'data-laca-gallery' ) ||
			link.closest( '.block-photo-album' )
		) {
			return;
		}
		const href = link.getAttribute( 'href' ) || '';
		const child = link.querySelector( 'img' );
		if ( ! child || ! imgExtRe.test( href ) ) {
			return;
		}

		link.dataset.lacaLightboxBound = '1';
		link.style.cursor = 'zoom-in';

		link.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			const alt = child.alt || '';
			lb.open( [ { src: href, alt, caption: alt, meta: '' } ], 0, link );
		} );
	} );

	// 3. Legacy bare <img> not inside a link or photo-album block
	root.querySelectorAll( '.post-body img, .entry-content img' ).forEach(
		( image ) => {
			if (
				image.dataset.lacaLightboxBound === '1' ||
				image.closest( 'a, [data-laca-gallery], .block-photo-album' )
			) {
				return;
			}
			const src = image.getAttribute( 'data-src' ) || image.src;
			if ( ! src || ! imgExtRe.test( src ) ) {
				return;
			}

			image.dataset.lacaLightboxBound = '1';
			image.style.cursor = 'zoom-in';

			image.addEventListener( 'click', () => {
				const alt = image.alt || '';
				lb.open( [ { src, alt, caption: alt, meta: '' } ], 0, image );
			} );
		}
	);
}

// ─── 4. Rating Stars Keyboard Accessibility (kk-star-ratings) ────────────────

export function initRatingStarsA11y( root = document ) {
	root.querySelectorAll( '.ed-rating-box' ).forEach( ( box ) => {
		const tpl = box.getAttribute( 'data-star-label' ) || '%d';
		box.querySelectorAll( '.kksr-stars-inactive .kksr-star' ).forEach(
			( star ) => {
				if ( star.dataset.lacaKeyBound === '1' ) {
					return;
				}
				const val = star.getAttribute( 'data-star' ) || '';
				star.dataset.lacaKeyBound = '1';
				star.setAttribute( 'tabindex', '0' );
				star.setAttribute( 'role', 'button' );
				star.setAttribute( 'aria-label', tpl.replace( '%d', val ) );

				star.addEventListener( 'keydown', ( e ) => {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						star.click();
					}
				} );
			}
		);
	} );
}

// ─── 5. Author Avatar Graceful Fallback (404 Gravatar → initial badge) ───────

export function initAuthorAvatarFallback( root = document ) {
	root.querySelectorAll( '.ed-author-avatar-img' ).forEach( ( img ) => {
		if ( img.dataset.lacaFallbackBound === '1' ) {
			return;
		}
		img.dataset.lacaFallbackBound = '1';

		const hideBroken = () => {
			img.style.display = 'none';
		};

		if ( img.complete && img.naturalWidth === 0 ) {
			hideBroken();
		} else {
			img.addEventListener( 'error', hideBroken, { once: true } );
		}
	} );
}
