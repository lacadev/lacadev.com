/**
 * Share Popup & Copy Permalink (Event Delegation on `document`).
 *
 * - `[data-share-popup]`: opens a centered 600×600 share window (`noopener,noreferrer`)
 *   while preserving real `href` for non-JS fallback.
 * - `[data-copy-url]`: copies permalink via Clipboard API (or hidden textarea fallback),
 *   swaps icon to checkmark via `.is-copied` for 2s, and announces `data-copied-text`
 *   in the sibling `[data-copy-live]` aria-live region.
 * - Delegated on `document` so it works seamlessly after instant-nav DOM swaps.
 */

const REVERT_MS = 2000;
let isBound = false;

function fallbackExecCopy( text ) {
	try {
		const ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.setAttribute( 'readonly', '' );
		ta.style.position = 'fixed';
		ta.style.top = '-9999px';
		ta.style.left = '-9999px';
		document.body.appendChild( ta );
		ta.select();
		const ok = document.execCommand( 'copy' );
		document.body.removeChild( ta );
		return ok;
	} catch ( err ) {
		return false;
	}
}

function showCopiedState( btn ) {
	const copiedText = btn.dataset.copiedText || '';
	const item = btn.closest( '.ed-share__item' ) || btn.parentElement;
	const liveEl = item ? item.querySelector( '[data-copy-live]' ) : null;

	btn.classList.add( 'is-copied' );
	if ( liveEl && copiedText ) {
		liveEl.textContent = '';
		window.requestAnimationFrame( () => {
			liveEl.textContent = copiedText;
		} );
	}

	if ( btn._lacaCopyTimer ) {
		window.clearTimeout( btn._lacaCopyTimer );
	}
	btn._lacaCopyTimer = window.setTimeout( () => {
		btn.classList.remove( 'is-copied' );
		btn._lacaCopyTimer = null;
	}, REVERT_MS );
}

export function initCopyLink() {
	if ( isBound ) {
		return;
	}
	isBound = true;

	document.addEventListener( 'click', ( event ) => {
		const target = event.target;
		if ( ! target || typeof target.closest !== 'function' ) {
			return;
		}

		const shareLink = target.closest( '[data-share-popup]' );
		if ( shareLink && shareLink.tagName === 'A' && shareLink.href ) {
			const popup = window.open(
				shareLink.href,
				'laca_share',
				'width=600,height=600,top=150,left=250'
			);
			if ( popup ) {
				popup.opener = null;
				event.preventDefault();
			}
			return;
		}

		const copyBtn = target.closest( '[data-copy-url]' );
		if ( ! copyBtn ) {
			return;
		}

		const url = ( copyBtn.dataset.copyUrl || '' ).trim();
		if ( ! url ) {
			return;
		}
		event.preventDefault();

		if (
			navigator.clipboard &&
			typeof navigator.clipboard.writeText === 'function' &&
			window.isSecureContext
		) {
			navigator.clipboard
				.writeText( url )
				.then( () => showCopiedState( copyBtn ) )
				.catch( () => {
					if ( fallbackExecCopy( url ) ) {
						showCopiedState( copyBtn );
					}
				} );
			return;
		}

		if ( fallbackExecCopy( url ) ) {
			showCopiedState( copyBtn );
		}
	} );
}
