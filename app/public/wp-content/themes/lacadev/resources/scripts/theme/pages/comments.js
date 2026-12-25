import { loadSwal } from '../utils/swal.js';

function setSubmitLabel( btn, label ) {
	if ( ! btn ) {
		return;
	}
	if ( btn.tagName === 'INPUT' ) {
		btn.value = label;
	} else {
		btn.textContent = label;
	}
}

export const initCommentForm = () => {
	const form = document.getElementById( 'commentform' );
	if ( ! form || form.dataset.lacaCommentReady === '1' ) {
		return;
	}
	form.dataset.lacaCommentReady = '1';

	const wrapper = form.closest( '.ed-comments' );
	const labels = wrapper ? wrapper.dataset : {};
	const submitBtn = form.querySelector(
		'button[type="submit"], input[type="submit"]'
	);

	const defaultSubmitLabel =
		labels.submitLabel ||
		( submitBtn
			? submitBtn.textContent.trim() || submitBtn.value || ''
			: '' );
	const submittingLabel = labels.submittingLabel || defaultSubmitLabel;

	const getThemeColors = () => {
		const isDark =
			document.documentElement.getAttribute( 'data-theme' ) === 'dark';
		const styles = window.getComputedStyle( document.documentElement );
		const paper = styles.getPropertyValue( '--ed-paper' ).trim();
		const ink = styles.getPropertyValue( '--ed-ink' ).trim();
		return {
			background: paper || ( isDark ? '#141413' : '#ffffff' ),
			color: ink || ( isDark ? '#f2f0ec' : '#121212' ),
		};
	};

	form.addEventListener( 'submit', async function ( e ) {
		let isValid = true;
		let errorMessage = '';

		const commentEl = form.querySelector( '#comment' );
		const comment = commentEl ? commentEl.value.trim() : '';
		const authorField = form.querySelector( '#author' );
		const emailField = form.querySelector( '#email' );

		if ( ! comment ) {
			isValid = false;
			errorMessage = labels.errComment || '';
		} else if (
			authorField &&
			authorField.hasAttribute( 'required' ) &&
			! authorField.value.trim()
		) {
			isValid = false;
			errorMessage = labels.errName || '';
		} else if (
			emailField &&
			emailField.hasAttribute( 'required' ) &&
			! emailField.value.trim()
		) {
			isValid = false;
			errorMessage = labels.errEmail || '';
		} else if (
			emailField &&
			emailField.value.trim() &&
			! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( emailField.value.trim() )
		) {
			isValid = false;
			errorMessage = labels.errEmailInvalid || '';
		}

		if ( ! isValid ) {
			e.preventDefault();
			const Swal = await loadSwal();
			Swal.fire( {
				title: labels.errTitle || '',
				text: errorMessage,
				icon: 'warning',
				confirmButtonText: labels.closeLabel,
				...getThemeColors(),
			} );
			return;
		}

		if ( submitBtn ) {
			setSubmitLabel( submitBtn, submittingLabel );
			submitBtn.disabled = true;
		}

		const formData = new FormData( form );
		e.preventDefault();

		fetch( form.action, {
			method: 'POST',
			body: formData,
		} )
			.then( async ( response ) => {
				if ( response.ok ) {
					const Swal = await loadSwal();
					Swal.fire( {
						title: labels.okTitle || '',
						text: labels.okText || '',
						icon: 'success',
						confirmButtonText: labels.closeLabel,
						...getThemeColors(),
					} ).then( () => {
						form.reset();
						if ( submitBtn ) {
							setSubmitLabel( submitBtn, defaultSubmitLabel );
							submitBtn.disabled = false;
						}
						window.location.reload();
					} );
				} else {
					const text = await response.text();
					let errText = labels.errGeneric || '';
					if ( text.includes( '<p>' ) ) {
						const match = text.match( /<p>(.*?)<\/p>/ );
						if ( match && match[ 1 ] ) {
							errText = match[ 1 ].replace( /(<([^>]+)>)/gi, '' );
						}
					}

					const Swal = await loadSwal();
					Swal.fire( {
						title: labels.errTitle || '',
						text: errText,
						icon: 'error',
						confirmButtonText: labels.closeLabel,
						...getThemeColors(),
					} );

					if ( submitBtn ) {
						setSubmitLabel( submitBtn, defaultSubmitLabel );
						submitBtn.disabled = false;
					}
				}
			} )
			.catch( async () => {
				const Swal = await loadSwal();
				Swal.fire( {
					title: labels.errTitle || '',
					text: labels.errNetwork || '',
					icon: 'error',
					confirmButtonText: labels.closeLabel,
					...getThemeColors(),
				} );
				if ( submitBtn ) {
					setSubmitLabel( submitBtn, defaultSubmitLabel );
					submitBtn.disabled = false;
				}
			} );
	} );
};
