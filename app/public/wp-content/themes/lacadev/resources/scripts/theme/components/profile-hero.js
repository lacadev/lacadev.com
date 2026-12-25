/**
 * Profile Hero — Copy Email interaction.
 *
 * Copies `data-copy-email` to clipboard, swaps button label to `data-copied-text`
 * for 2 seconds, and falls back to `mailto:` if clipboard copy fails.
 */

const REVERT_MS = 2000;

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

export function initProfileCopyEmail( root = document ) {
	if ( ! root ) {
		return;
	}

	root.querySelectorAll( '[data-copy-email]' ).forEach( ( trigger ) => {
		if ( trigger.dataset.lacaCopyEmailReady === '1' ) {
			return;
		}
		trigger.dataset.lacaCopyEmailReady = '1';

		let revertTimer = null;

		const markCopied = () => {
			const defaultText =
				trigger.dataset.defaultText || trigger.textContent.trim();
			const copiedText = trigger.dataset.copiedText || defaultText;

			trigger.textContent = copiedText;
			trigger.classList.add( 'is-copied' );

			if ( revertTimer ) {
				window.clearTimeout( revertTimer );
			}
			revertTimer = window.setTimeout( () => {
				trigger.textContent = defaultText;
				trigger.classList.remove( 'is-copied' );
				revertTimer = null;
			}, REVERT_MS );
		};

		trigger.addEventListener( 'click', ( event ) => {
			const email = ( trigger.dataset.copyEmail || '' ).trim();
			if ( ! email ) {
				return;
			}
			event.preventDefault();

			const fallbackMailto = () => {
				const href = trigger.getAttribute( 'href' );
				if ( href && href.startsWith( 'mailto:' ) ) {
					window.location.href = href;
				}
			};

			if (
				navigator.clipboard &&
				typeof navigator.clipboard.writeText === 'function' &&
				window.isSecureContext
			) {
				navigator.clipboard
					.writeText( email )
					.then( markCopied )
					.catch( () => {
						if ( fallbackExecCopy( email ) ) {
							markCopied();
						} else {
							fallbackMailto();
						}
					} );
				return;
			}

			if ( fallbackExecCopy( email ) ) {
				markCopied();
			} else {
				fallbackMailto();
			}
		} );
	} );
}
