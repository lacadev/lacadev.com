/**
 * Floating Contact Toggle (HUB-28B)
 *
 * Manages expand/collapse of the bottom-right quick-contact stack,
 * keyboard Escape dismissal, and outside-click dismissal.
 */

export function initFloatingContact() {
	const root = document.getElementById( 'laca-floating-contact' );
	if ( ! root || root.dataset.fcReady === '1' ) {
		return;
	}
	root.dataset.fcReady = '1';

	const toggle = document.getElementById( 'laca-floating-contact-toggle' );
	const list = document.getElementById( 'laca-floating-contact-list' );
	if ( ! toggle || ! list ) {
		return;
	}

	const labelOpen = toggle.dataset.labelOpen || '';
	const labelClose = toggle.dataset.labelClose || '';

	const setOpen = ( isOpen ) => {
		root.classList.toggle( 'is-open', isOpen );
		toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		if ( isOpen && labelClose ) {
			toggle.setAttribute( 'aria-label', labelClose );
		} else if ( ! isOpen && labelOpen ) {
			toggle.setAttribute( 'aria-label', labelOpen );
		}
		list.hidden = ! isOpen;
	};

	toggle.addEventListener( 'click', ( e ) => {
		e.stopPropagation();
		const nextState = toggle.getAttribute( 'aria-expanded' ) !== 'true';
		setOpen( nextState );
	} );

	document.addEventListener( 'click', ( e ) => {
		if (
			toggle.getAttribute( 'aria-expanded' ) === 'true' &&
			! root.contains( e.target )
		) {
			setOpen( false );
		}
	} );

	document.addEventListener( 'keydown', ( e ) => {
		if (
			e.key === 'Escape' &&
			toggle.getAttribute( 'aria-expanded' ) === 'true'
		) {
			setOpen( false );
			toggle.focus();
		}
	} );
}
