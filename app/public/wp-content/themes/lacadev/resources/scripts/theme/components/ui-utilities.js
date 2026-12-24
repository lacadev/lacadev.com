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
	if ( document.getElementById( 'laca-back-top' ) ) {
		return;
	}

	const btn = document.createElement( 'button' );
	btn.id = 'laca-back-top';
	btn.type = 'button';
	btn.className = 'ed-back-top';
	btn.setAttribute( 'aria-label', 'Về đầu trang' );
	btn.setAttribute( 'title', 'Về đầu trang' );
	btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none"
		stroke="currentColor" stroke-width="1.5" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true" focusable="false">
		<polyline points="18 15 12 9 6 15"/>
	</svg>`;
	document.body.appendChild( btn );

	const toggle = () => {
		const show = window.scrollY > 300;
		btn.classList.toggle( 'is-visible', show );
	};

	window.addEventListener( 'scroll', toggle, { passive: true } );
	btn.addEventListener( 'click', () =>
		window.scrollTo( { top: 0, behavior: 'smooth' } )
	);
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

// ─── 3. Image Lightbox ────────────────────────────────────────────────────────

export function initImageLightbox( root = document ) {
	// Inject styles once
	if ( ! document.getElementById( 'laca-lightbox-style' ) ) {
		const style = document.createElement( 'style' );
		style.id = 'laca-lightbox-style';
		style.textContent = `
			#laca-lightbox {
				position: fixed; inset: 0; z-index: 99999;
				background: rgba(0,0,0,.92);
				display: flex; align-items: center; justify-content: center;
				opacity: 0; pointer-events: none;
				transition: opacity .25s;
			}
			#laca-lightbox.is-open { opacity: 1; pointer-events: auto; }
			#laca-lightbox img {
				max-width: 92vw; max-height: 88vh;
				border-radius: 4px;
				box-shadow: 0 8px 40px rgba(0,0,0,.6);
				transform: scale(.94);
				transition: transform .25s;
				object-fit: contain;
			}
			#laca-lightbox.is-open img { transform: scale(1); }
			#laca-lightbox-close {
				position: absolute; top: 16px; right: 20px;
				color: #fff; font-size: 32px; cursor: pointer;
				background: none; border: none; line-height: 1;
				opacity: .7; transition: opacity .15s;
			}
			#laca-lightbox-close:hover { opacity: 1; }
			#laca-lightbox-caption {
				position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%);
				color: rgba(255,255,255,.7); font-size: 13px; max-width: 80vw;
				text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
			}
		`;
		document.head.appendChild( style );
	}

	// Build lightbox DOM once
	let box = document.getElementById( 'laca-lightbox' );
	if ( ! box ) {
		box = document.createElement( 'div' );
		box.id = 'laca-lightbox';
		box.innerHTML = `
			<button id="laca-lightbox-close" aria-label="Đóng">✕</button>
			<img alt="" id="laca-lightbox-img">
			<p id="laca-lightbox-caption"></p>
		`;
		document.body.appendChild( box );

		const close = () => {
			box.classList.remove( 'is-open' );
			document.body.style.overflow = '';
			const lbImg = document.getElementById( 'laca-lightbox-img' );
			if ( lbImg ) {
				lbImg.removeAttribute( 'src' );
			}
		};

		document
			.getElementById( 'laca-lightbox-close' )
			.addEventListener( 'click', close );
		box.addEventListener( 'click', ( e ) => {
			if ( e.target === box ) {
				close();
			}
		} );
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' ) {
				close();
			}
		} );
	}

	const img = document.getElementById( 'laca-lightbox-img' );
	const caption = document.getElementById( 'laca-lightbox-caption' );

	// Find all linked images in post content: <a href="*.jpg"><img></a>
	const imgExtRe = /\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i;

	root.querySelectorAll(
		'.post-body a[href], .entry-content a[href], .single-template a[href]'
	).forEach( ( link ) => {
		if ( link.dataset.lacaLightboxBound === '1' ) {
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
			img.src = href;
			img.alt = child.alt || '';
			caption.textContent = child.alt || '';
			box.classList.add( 'is-open' );
			document.body.style.overflow = 'hidden';
		} );
	} );

	// Also handle bare <img> not inside a link (in .post-body only)
	root.querySelectorAll( '.post-body img, .entry-content img' ).forEach(
		( image ) => {
			if ( image.dataset.lacaLightboxBound === '1' ) {
				return;
			}
			if ( image.closest( 'a' ) ) {
				return;
			} // already handled above
			const src = image.getAttribute( 'data-src' ) || image.src;
			if ( ! src || ! imgExtRe.test( src ) ) {
				return;
			}

			image.dataset.lacaLightboxBound = '1';
			image.style.cursor = 'zoom-in';

			image.addEventListener( 'click', () => {
				img.src = src;
				img.alt = image.alt || '';
				caption.textContent = image.alt || '';
				box.classList.add( 'is-open' );
				document.body.style.overflow = 'hidden';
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
