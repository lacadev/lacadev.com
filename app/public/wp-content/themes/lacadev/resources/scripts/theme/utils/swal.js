let swalPromise = null;

const BASE_CUSTOM_CLASS = {
	container: 'ed-swal-container',
	popup: 'ed-swal',
	title: 'ed-swal__title',
	htmlContainer: 'ed-swal__text',
	actions: 'ed-swal__actions',
	confirmButton: 'ed-btn ed-btn--primary ed-swal__confirm',
	cancelButton: 'ed-btn ed-btn--outline ed-swal__cancel',
	denyButton: 'ed-btn ed-btn--outline ed-swal__deny',
	icon: 'ed-swal__icon',
	closeButton: 'ed-swal__close',
	timerProgressBar: 'ed-swal__progress',
};

function mergeCustomClass( incoming ) {
	if ( ! incoming || typeof incoming !== 'object' ) {
		return { ...BASE_CUSTOM_CLASS };
	}
	const merged = { ...BASE_CUSTOM_CLASS };
	Object.keys( incoming ).forEach( ( key ) => {
		const extra = String( incoming[ key ] || '' ).trim();
		if ( ! extra ) {
			return;
		}
		if ( ! merged[ key ] ) {
			merged[ key ] = extra;
			return;
		}
		const baseParts = merged[ key ].split( /\s+/ );
		const extraParts = extra
			.split( /\s+/ )
			.filter( ( cls ) => cls && ! baseParts.includes( cls ) );
		merged[ key ] = [ ...baseParts, ...extraParts ].join( ' ' );
	} );
	return merged;
}

export const loadSwal = () => {
	if ( ! swalPromise ) {
		swalPromise = import(
			/* webpackChunkName: "vendor-swal" */ 'sweetalert2'
		).then( ( mod ) => {
			const RawSwal = mod.default || mod;
			const reducedMotion =
				typeof window !== 'undefined' &&
				window.matchMedia &&
				window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

			const EditorialSwal = RawSwal.mixin( {
				buttonsStyling: false,
				reverseButtons: true,
				customClass: { ...BASE_CUSTOM_CLASS },
				showClass: reducedMotion
					? { popup: '', backdrop: '' }
					: {
							popup: 'ed-swal-show',
							backdrop: 'ed-swal-backdrop-show',
					  },
				hideClass: reducedMotion
					? { popup: '', backdrop: '' }
					: {
							popup: 'ed-swal-hide',
							backdrop: 'ed-swal-backdrop-hide',
					  },
			} );

			const originalFire = EditorialSwal.fire.bind( EditorialSwal );
			EditorialSwal.fire = ( ...args ) => {
				if (
					args.length === 1 &&
					args[ 0 ] &&
					typeof args[ 0 ] === 'object'
				) {
					const opts = { ...args[ 0 ] };
					// Let editorial CSS tokens control light/dark paper & ink colors
					delete opts.background;
					delete opts.color;
					opts.customClass = mergeCustomClass( opts.customClass );
					return originalFire( opts );
				}
				return originalFire( ...args );
			};

			if ( typeof window !== 'undefined' ) {
				window.Swal = EditorialSwal;
			}
			return EditorialSwal;
		} );
	}
	return swalPromise;
};
