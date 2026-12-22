let swalPromise = null;

export const loadSwal = () => {
	if ( ! swalPromise ) {
		swalPromise = import(
			/* webpackChunkName: "vendor-swal" */ 'sweetalert2'
		).then( ( mod ) => {
			const Swal = mod.default || mod;
			if ( typeof window !== 'undefined' ) {
				window.Swal = Swal;
			}
			return Swal;
		} );
	}
	return swalPromise;
};
