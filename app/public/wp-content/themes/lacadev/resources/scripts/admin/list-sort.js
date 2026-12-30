/**
 * Admin Drag-and-Drop List Sorting (`edit.php` for sortable CPTs & `term.php?taxonomy=series`)
 * — HUB-ORDER-SERIES-60.
 *
 * Uses existing `sortablejs` dependency; supports pointer drag and keyboard Alt+ArrowUp/Down
 * on focusable `.laca-sort-handle` buttons; rolls back DOM order on AJAX failure; announces
 * status updates via an `aria-live="polite"` region.
 */

import Sortable from 'sortablejs';

function createSortController( config ) {
	const {
		listEl,
		rowSelector,
		getRowId,
		ajaxUrl,
		action,
		nonce,
		extraParams = {},
		statusEl,
		i18n = {},
	} = config;

	if ( ! listEl || ! ajaxUrl || ! action || ! nonce ) {
		return;
	}

	let isSaving = false;
	let previousRows = Array.from( listEl.querySelectorAll( rowSelector ) );

	const setStatus = ( text, state = '' ) => {
		if ( ! statusEl ) {
			return;
		}
		statusEl.textContent = text;
		statusEl.className =
			'laca-sort-status' + ( state ? ` is-${ state }` : '' );
	};

	const updateDisplayedNumbers = () => {
		const rows = Array.from( listEl.querySelectorAll( rowSelector ) );
		rows.forEach( ( row, index ) => {
			const numEl = row.querySelector( '.laca-sort-order-val' );
			if ( numEl ) {
				numEl.textContent = String( index + 1 );
			}
		} );
	};

	const rollbackOrder = ( snapshot ) => {
		snapshot.forEach( ( row ) => {
			if ( row && row.parentNode === listEl ) {
				listEl.appendChild( row );
			}
		} );
	};

	const persistOrder = async ( snapshotBefore ) => {
		const rows = Array.from( listEl.querySelectorAll( rowSelector ) );
		const ids = rows.map( getRowId ).filter( ( id ) => id > 0 );
		if ( ! ids.length ) {
			return;
		}

		isSaving = true;
		listEl.classList.add( 'is-laca-sorting-busy' );
		setStatus( i18n.saving || '', 'saving' );

		const body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', nonce );
		Object.entries( extraParams ).forEach( ( [ key, val ] ) => {
			body.append( key, String( val ) );
		} );
		ids.forEach( ( id ) => {
			body.append( 'post_ids[]', String( id ) );
		} );

		try {
			const resp = await window.fetch( ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type':
						'application/x-www-form-urlencoded; charset=UTF-8',
				},
				body: body.toString(),
			} );

			let json = null;
			try {
				json = await resp.json();
			} catch ( parseErr ) {
				json = null;
			}

			if ( ! resp.ok || ! json || ! json.success ) {
				rollbackOrder( snapshotBefore );
				const errMsg =
					( json && json.data && json.data.message ) ||
					i18n.error ||
					'';
				setStatus( errMsg, 'error' );
				return;
			}

			previousRows = Array.from( listEl.querySelectorAll( rowSelector ) );
			updateDisplayedNumbers();
			setStatus(
				( json.data && json.data.message ) || i18n.saved || '',
				'saved'
			);
		} catch ( netErr ) {
			rollbackOrder( snapshotBefore );
			setStatus( i18n.error || '', 'error' );
		} finally {
			isSaving = false;
			listEl.classList.remove( 'is-laca-sorting-busy' );
		}
	};

	Sortable.create( listEl, {
		handle: '.laca-sort-handle',
		draggable: rowSelector,
		animation: 150,
		ghostClass: 'laca-sort-ghost',
		chosenClass: 'laca-sort-chosen',
		dragClass: 'laca-sort-dragging',
		onStart() {
			previousRows = Array.from( listEl.querySelectorAll( rowSelector ) );
		},
		onEnd( evt ) {
			if ( evt.oldIndex === evt.newIndex ) {
				return;
			}
			persistOrder( previousRows );
		},
	} );

	// Keyboard accessibility: Alt + ArrowUp / Alt + ArrowDown on focused handle button
	listEl.addEventListener( 'keydown', ( evt ) => {
		if ( isSaving || ! evt.altKey ) {
			return;
		}
		if ( evt.key !== 'ArrowUp' && evt.key !== 'ArrowDown' ) {
			return;
		}

		const handle = evt.target.closest( '.laca-sort-handle' );
		if ( ! handle ) {
			return;
		}

		const row = handle.closest( rowSelector );
		if ( ! row || row.parentNode !== listEl ) {
			return;
		}

		const rows = Array.from( listEl.querySelectorAll( rowSelector ) );
		const idx = rows.indexOf( row );
		if ( idx < 0 ) {
			return;
		}

		const snapshotBefore = rows.slice();

		if ( evt.key === 'ArrowUp' && idx > 0 ) {
			evt.preventDefault();
			listEl.insertBefore( row, rows[ idx - 1 ] );
			handle.focus();
			persistOrder( snapshotBefore );
		} else if ( evt.key === 'ArrowDown' && idx < rows.length - 1 ) {
			evt.preventDefault();
			listEl.insertBefore( rows[ idx + 1 ], row );
			handle.focus();
			persistOrder( snapshotBefore );
		}
	} );
}

export function initListSort() {
	const cfg =
		typeof window.lacaListSort === 'object' && window.lacaListSort
			? window.lacaListSort
			: null;

	if ( ! cfg ) {
		return;
	}

	// Mode 1: WP_List_Table on edit.php (service / case_study)
	if ( cfg.mode === 'posts' && cfg.postType ) {
		const tbody = document.getElementById( 'the-list' );
		const statusEl = document.querySelector( '[data-laca-sort-status]' );
		if ( tbody && tbody.querySelector( '.laca-sort-handle' ) ) {
			createSortController( {
				listEl: tbody,
				rowSelector: 'tr[id^="post-"]',
				getRowId: ( row ) => {
					const handle = row.querySelector(
						'.laca-sort-handle[data-post-id]'
					);
					if ( handle ) {
						return Number( handle.dataset.postId ) || 0;
					}
					const match = String( row.id || '' ).match(
						/^post-(\d+)$/
					);
					return match ? Number( match[ 1 ] ) : 0;
				},
				ajaxUrl: cfg.ajaxUrl,
				action: cfg.action,
				nonce: cfg.nonce,
				extraParams: { post_type: cfg.postType },
				statusEl,
				i18n: cfg.i18n || {},
			} );
		}
	}

	// Mode 2: Series term edit screen post list
	const seriesList = document.querySelector( '[data-laca-series-sortable]' );
	if ( seriesList && cfg.mode === 'series' && cfg.termId ) {
		const statusEl = document.querySelector(
			'[data-laca-series-sort-status]'
		);
		createSortController( {
			listEl: seriesList,
			rowSelector: 'li[data-post-id]',
			getRowId: ( row ) => Number( row.dataset.postId ) || 0,
			ajaxUrl: cfg.ajaxUrl,
			action: cfg.action,
			nonce: cfg.nonce,
			extraParams: { term_id: cfg.termId },
			statusEl,
			i18n: cfg.i18n || {},
		} );
	}
}
