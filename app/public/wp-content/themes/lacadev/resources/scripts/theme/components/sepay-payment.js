/**
 * SePay Payment Box — sao chép thông tin chuyển khoản và tự động kiểm tra trạng thái đơn hàng.
 *
 * Chỉ kích hoạt khi trang có phần tử `[data-sepay-box]`.
 * Toàn bộ câu chữ đọc từ thuộc tính `data-*` do PHP in ra qua gettext.
 */

const POLL_INTERVAL_MS = 5000;
const MAX_POLL_DURATION_MS = 30 * 60 * 1000;
const RELOAD_DELAY_MS = 2000;

function formatVnd( amount, currencyFormat ) {
	const safeAmount = Math.max( 0, Math.round( Number( amount ) || 0 ) );
	const formatted = new Intl.NumberFormat( 'vi-VN' ).format( safeAmount );
	return ( currencyFormat || '%s' ).replace( '%s', formatted );
}

function copyText( value ) {
	if (
		window.navigator &&
		window.navigator.clipboard &&
		typeof window.navigator.clipboard.writeText === 'function'
	) {
		return window.navigator.clipboard.writeText( value );
	}

	return new Promise( ( resolve, reject ) => {
		try {
			const textarea = document.createElement( 'textarea' );
			textarea.value = value;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.left = '-9999px';
			document.body.appendChild( textarea );
			textarea.select();
			const ok = document.execCommand( 'copy' );
			document.body.removeChild( textarea );
			if ( ok ) {
				resolve();
			} else {
				reject( new Error( 'copy_failed' ) );
			}
		} catch ( err ) {
			reject( err );
		}
	} );
}

function bindCopyButtons( box ) {
	const copyTextLabel = box.dataset.copyText || '';
	const copiedTextLabel = box.dataset.copiedText || '';
	const announceTpl = box.dataset.copiedAnnounce || '%s';
	const liveEl = box.querySelector( '[data-sepay-copy-live]' );
	const buttons = box.querySelectorAll( '[data-sepay-copy]' );

	buttons.forEach( ( btn ) => {
		let resetTimer = null;

		btn.addEventListener( 'click', () => {
			const val = btn.getAttribute( 'data-sepay-copy' ) || '';
			if ( ! val ) {
				return;
			}

			copyText( val )
				.then( () => {
					if ( copiedTextLabel ) {
						btn.textContent = copiedTextLabel;
					}
					btn.classList.add( 'is-copied' );

					if ( liveEl ) {
						const fieldName =
							btn.getAttribute( 'data-sepay-field' ) || '';
						liveEl.textContent = '';
						window.setTimeout( () => {
							liveEl.textContent = announceTpl.replace(
								'%s',
								fieldName
							);
						}, 20 );
					}

					if ( resetTimer ) {
						window.clearTimeout( resetTimer );
					}
					resetTimer = window.setTimeout( () => {
						if ( copyTextLabel ) {
							btn.textContent = copyTextLabel;
						}
						btn.classList.remove( 'is-copied' );
						resetTimer = null;
					}, 1800 );
				} )
				.catch( () => {} );
		} );
	} );
}

function startPolling( box ) {
	const statusUrl = ( box.dataset.statusUrl || '' ).trim();
	const statusEl = box.querySelector( '[data-sepay-status]' );
	if ( ! statusUrl || ! statusEl ) {
		return;
	}

	const qrEl = box.querySelector( '[data-sepay-qr]' );
	const paidText = box.dataset.paidText || '';
	const underpaidTpl = box.dataset.underpaidText || '';
	const pendingText = box.dataset.pendingText || '';
	const currencyFormat = box.dataset.currencyFormat || '%s';

	const startedAt = Date.now();
	let timerId = null;
	let inFlight = false;
	let stopped = false;

	const stop = () => {
		stopped = true;
		if ( timerId ) {
			window.clearTimeout( timerId );
			timerId = null;
		}
		document.removeEventListener(
			'visibilitychange',
			handleVisibilityChange
		);
	};

	const scheduleNext = () => {
		if ( stopped || document.hidden ) {
			return;
		}
		if ( Date.now() - startedAt >= MAX_POLL_DURATION_MS ) {
			stop();
			return;
		}
		timerId = window.setTimeout( pollOnce, POLL_INTERVAL_MS );
	};

	const applyState = ( data ) => {
		const status = data && data.status ? String( data.status ) : 'pending';

		box.dataset.state = status;
		statusEl.classList.remove(
			'ed-sepay__status--pending',
			'ed-sepay__status--underpaid',
			'ed-sepay__status--paid'
		);

		if ( status === 'paid' ) {
			statusEl.classList.add( 'ed-sepay__status--paid' );
			if ( paidText ) {
				statusEl.textContent = paidText;
			}
			if ( qrEl ) {
				qrEl.setAttribute( 'hidden', '' );
			}
			stop();
			window.setTimeout( () => {
				window.location.reload();
			}, RELOAD_DELAY_MS );
			return;
		}

		if ( status === 'underpaid' ) {
			const paid = Number( data && data.paid ? data.paid : 0 );
			const total = Number( data && data.total ? data.total : 0 );
			const remaining = Math.max( 0, total - paid );
			statusEl.classList.add( 'ed-sepay__status--underpaid' );
			if ( underpaidTpl ) {
				statusEl.textContent = underpaidTpl
					.replace( '%1$s', formatVnd( paid, currencyFormat ) )
					.replace( '%2$s', formatVnd( remaining, currencyFormat ) );
			}
			return;
		}

		statusEl.classList.add( 'ed-sepay__status--pending' );
		if ( pendingText ) {
			statusEl.textContent = pendingText;
		}
	};

	const pollOnce = () => {
		if ( stopped || inFlight || document.hidden ) {
			return;
		}
		if ( Date.now() - startedAt >= MAX_POLL_DURATION_MS ) {
			stop();
			return;
		}

		inFlight = true;
		window
			.fetch( statusUrl, {
				method: 'GET',
				credentials: 'same-origin',
				cache: 'no-store',
				headers: {
					Accept: 'application/json',
				},
			} )
			.then( ( res ) => {
				if ( res.status === 404 ) {
					stop();
					return null;
				}
				if ( ! res.ok ) {
					return null;
				}
				return res.json();
			} )
			.then( ( data ) => {
				if ( data ) {
					applyState( data );
				}
			} )
			.catch( () => {} )
			.finally( () => {
				inFlight = false;
				scheduleNext();
			} );
	};

	function handleVisibilityChange() {
		if ( stopped ) {
			return;
		}
		if ( document.hidden ) {
			if ( timerId ) {
				window.clearTimeout( timerId );
				timerId = null;
			}
		} else {
			pollOnce();
		}
	}

	document.addEventListener( 'visibilitychange', handleVisibilityChange );
	scheduleNext();
}

export function initSepayPayment( root = document ) {
	if ( ! root ) {
		return;
	}

	const boxes = root.querySelectorAll( '[data-sepay-box]' );
	if ( ! boxes.length ) {
		return;
	}

	boxes.forEach( ( box ) => {
		if ( box.dataset.sepayBound === '1' ) {
			return;
		}
		box.dataset.sepayBound = '1';
		bindCopyButtons( box );
		startPolling( box );
	} );
}
