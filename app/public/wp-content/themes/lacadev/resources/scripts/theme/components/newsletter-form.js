/**
 * Shared Editorial Newsletter Form Handler (vanilla JS).
 * All user-facing strings are read from `data-*` attributes rendered by PHP gettext.
 */

function setStatus( statusEl, message, type ) {
	if ( ! statusEl ) {
		return;
	}
	statusEl.textContent = message;
	statusEl.classList.remove(
		'ed-nl-form__status--success',
		'ed-nl-form__status--error'
	);
	if ( type ) {
		statusEl.classList.add( `ed-nl-form__status--${ type }` );
	}
}

function bindNewsletterForm( form ) {
	if ( form.dataset.edNlBound === '1' ) {
		return;
	}
	form.dataset.edNlBound = '1';

	const emailInput = form.querySelector( 'input[name="email"]' );
	const submitBtn = form.querySelector( 'button[type="submit"]' );

	if ( ! emailInput || ! submitBtn ) {
		return;
	}

	const hpInput = form.querySelector( 'input[name="website"]' );
	const leadMagnetInput = form.querySelector( 'input[name="lead_magnet"]' );
	const langInput = form.querySelector( 'input[name="lang"]' );
	const statusEl = form.querySelector( '.ed-nl-form__status' );

	const originalBtnText = submitBtn.textContent.trim();

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();

		const email = emailInput.value.trim();
		const isValidEmail =
			email !== '' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );

		if ( ! isValidEmail ) {
			setStatus( statusEl, form.dataset.invalidEmailText || '', 'error' );
			emailInput.focus();
			return;
		}

		const ajaxUrl = form.dataset.ajaxUrl || '';
		const nonce = form.dataset.nonce || '';
		if ( ! ajaxUrl ) {
			return;
		}

		submitBtn.disabled = true;
		if ( form.dataset.loadingText ) {
			submitBtn.textContent = form.dataset.loadingText;
		}
		setStatus( statusEl, '', '' );

		const body = new window.FormData();
		body.append( 'action', 'laca_newsletter_subscribe' );
		body.append( 'nonce', nonce );
		body.append( 'email', email );
		body.append( 'source', form.dataset.source || 'newsletter' );
		body.append( 'page_url', window.location.href );
		body.append( 'website', hpInput ? hpInput.value : '' );
		if ( leadMagnetInput && leadMagnetInput.value ) {
			body.append( 'lead_magnet', leadMagnetInput.value );
		}
		if ( langInput && langInput.value ) {
			body.append( 'lang', langInput.value );
		}

		try {
			const response = await window.fetch( ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} );

			const result = await response.json();
			const message =
				typeof result?.data === 'string' && result.data !== ''
					? result.data
					: '';

			if ( response.ok && result?.success ) {
				setStatus(
					statusEl,
					message || form.dataset.successText || '',
					'success'
				);
				emailInput.value = '';
			} else {
				setStatus(
					statusEl,
					message || form.dataset.errorText || '',
					'error'
				);
			}
		} catch ( err ) {
			setStatus( statusEl, form.dataset.errorText || '', 'error' );
		} finally {
			submitBtn.disabled = false;
			submitBtn.textContent = originalBtnText;
		}
	} );
}

export function initNewsletterForms() {
	const forms = document.querySelectorAll( '[data-ed-newsletter-form]' );
	forms.forEach( bindNewsletterForm );
}
