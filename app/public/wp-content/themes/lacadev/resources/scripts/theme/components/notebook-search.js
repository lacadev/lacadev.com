/**
 * Notebook Live Search (ARIA Combobox + Title-Prioritized REST Endpoint).
 *
 * Progressive enhancement for `[data-notebook-search]` forms:
 * - Debounced (200ms) GET to `/wp-json/laca/v1/notebook-search` (min 2 chars).
 * - AbortController cancels stale requests; in-session Map caches per root/lang/query.
 * - Renders safely via DOM nodes + textContent (no innerHTML with server data).
 * - Keyboard accessible: ArrowUp/Down, Enter (follows active option or submits form),
 *   Escape (closes panel & retains input focus), outside click closes panel.
 * - Safe to re-invoke on `[data-ed-swap]` updates (idempotent via `data-ns-ready`).
 */

const DEBOUNCE_MS = 200;
const MIN_CHARS = 2;
const MAX_CACHE_ENTRIES = 60;

/** @type {Map<string, { items: Array<object>, more_url: string }>} */
const sessionCache = new Map();

function formatTemplate( template, value ) {
	if ( ! template ) {
		return '';
	}
	return template
		.replace( '%s', String( value ) )
		.replace( '%d', String( value ) );
}

/**
 * Fold Vietnamese diacritics & case for accent-tolerant highlighting without changing original text.
 *
 * @param {string} str Raw string.
 * @return {string} Folded lowercase ASCII-like string with matching character length for BMP chars.
 */
function foldText( str ) {
	return str
		.toLowerCase()
		.replace( /đ/g, 'd' )
		.normalize( 'NFD' )
		.replace( /[\u0300-\u036f]/g, '' );
}

/**
 * Build a DocumentFragment highlighting occurrences of `query` inside `text` using `<mark>`
 * without ever touching `innerHTML`.
 *
 * @param {string} text  Source title text.
 * @param {string} query User query.
 * @return {DocumentFragment} Highlighted text fragment.
 */
function buildHighlightedTitle( text, query ) {
	const frag = document.createDocumentFragment();
	const trimmed = query.trim();
	if ( ! trimmed ) {
		frag.appendChild( document.createTextNode( text ) );
		return frag;
	}

	const lowerText = text.toLowerCase();
	const lowerQuery = trimmed.toLowerCase();
	let idx = lowerText.indexOf( lowerQuery );
	let matchLen = lowerQuery.length;

	if ( idx === -1 ) {
		// Fallback to diacritic-folded match when lengths map 1:1 (true for standard Vietnamese text)
		const foldedText = foldText( text );
		const foldedQuery = foldText( trimmed );
		if ( foldedQuery && foldedText.length === text.length ) {
			idx = foldedText.indexOf( foldedQuery );
			matchLen = foldedQuery.length;
		}
	}

	if ( idx === -1 || matchLen <= 0 ) {
		frag.appendChild( document.createTextNode( text ) );
		return frag;
	}

	if ( idx > 0 ) {
		frag.appendChild( document.createTextNode( text.slice( 0, idx ) ) );
	}
	const mark = document.createElement( 'mark' );
	mark.textContent = text.slice( idx, idx + matchLen );
	frag.appendChild( mark );

	if ( idx + matchLen < text.length ) {
		frag.appendChild(
			document.createTextNode( text.slice( idx + matchLen ) )
		);
	}
	return frag;
}

function setCache( key, value ) {
	if ( sessionCache.size >= MAX_CACHE_ENTRIES ) {
		const firstKey = sessionCache.keys().next().value;
		if ( firstKey !== undefined ) {
			sessionCache.delete( firstKey );
		}
	}
	sessionCache.set( key, value );
}

function bindNotebookSearchForm( form ) {
	if ( ! form || form.dataset.nsReady === '1' ) {
		return;
	}
	form.dataset.nsReady = '1';

	const input = form.querySelector( 'input[name="s"]' );
	const panel = form.querySelector( '[data-ns-panel]' );
	const list = form.querySelector( '[data-ns-list]' );
	const statusEl = form.querySelector( '[data-ns-status]' );
	const moreEl = form.querySelector( '[data-ns-more]' );

	if ( ! input || ! panel || ! list || ! statusEl || ! moreEl ) {
		return;
	}

	const endpoint = form.dataset.endpoint || '';
	const rootId = form.dataset.root || '';
	const lang = form.dataset.lang || '';
	if ( ! endpoint || ! rootId ) {
		return;
	}

	const liveEl = form.querySelector( '[data-ns-live]' );

	const loadingText = form.dataset.loadingText || '';
	const emptyTextTpl = form.dataset.emptyText || '';
	const errorText = form.dataset.errorText || '';
	const moreTextTpl = form.dataset.moreText || '';
	const countTextTpl = form.dataset.resultsCountText || '';

	let debounceTimer = null;
	let activeController = null;
	let activeIndex = -1;
	let currentOptions = [];

	function announce( message ) {
		if ( ! liveEl ) {
			return;
		}
		liveEl.textContent = '';
		window.requestAnimationFrame( () => {
			liveEl.textContent = message;
		} );
	}

	function setActiveOption( nextIndex ) {
		currentOptions.forEach( ( opt, idx ) => {
			const isSelected = idx === nextIndex;
			opt.setAttribute( 'aria-selected', isSelected ? 'true' : 'false' );
			opt.classList.toggle( 'is-active', isSelected );
		} );
		activeIndex = nextIndex;
		if ( nextIndex >= 0 && currentOptions[ nextIndex ] ) {
			input.setAttribute(
				'aria-activedescendant',
				currentOptions[ nextIndex ].id
			);
			currentOptions[ nextIndex ].scrollIntoView( { block: 'nearest' } );
		} else {
			input.removeAttribute( 'aria-activedescendant' );
		}
	}

	function closePanel() {
		panel.hidden = true;
		input.setAttribute( 'aria-expanded', 'false' );
		setActiveOption( -1 );
	}

	function openPanel() {
		panel.hidden = false;
		input.setAttribute( 'aria-expanded', 'true' );
	}

	function clearList() {
		list.textContent = '';
		currentOptions = [];
		activeIndex = -1;
		input.removeAttribute( 'aria-activedescendant' );
	}

	function showStatus( text, isError = false ) {
		clearList();
		moreEl.hidden = true;
		statusEl.textContent = text;
		statusEl.classList.toggle( 'is-error', isError );
		statusEl.hidden = false;
		openPanel();
	}

	function renderResults( data, query ) {
		clearList();
		statusEl.hidden = true;
		statusEl.classList.remove( 'is-error' );

		const items = Array.isArray( data?.items ) ? data.items : [];
		if ( items.length === 0 ) {
			const msg = formatTemplate( emptyTextTpl, query );
			showStatus( msg, false );
			announce( msg );
			return;
		}

		const listIdPrefix = list.id || 'ed-ns-opt';
		const frag = document.createDocumentFragment();

		items.forEach( ( item, idx ) => {
			const li = document.createElement( 'li' );
			li.id = `${ listIdPrefix }-opt-${ idx }`;
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'aria-selected', 'false' );
			li.className = 'ed-notebook-search__option';

			const link = document.createElement( 'a' );
			link.className = 'ed-notebook-search__link';
			link.href = item.url || '#';
			link.tabIndex = -1;

			if ( item.thumb ) {
				const thumbWrap = document.createElement( 'span' );
				thumbWrap.className = 'ed-notebook-search__thumb';
				const img = document.createElement( 'img' );
				img.src = item.thumb;
				img.alt = '';
				img.width = 48;
				img.height = 48;
				img.loading = 'lazy';
				img.decoding = 'async';
				thumbWrap.appendChild( img );
				link.appendChild( thumbWrap );
			}

			const body = document.createElement( 'span' );
			body.className = 'ed-notebook-search__body';

			const titleEl = document.createElement( 'span' );
			titleEl.className = 'ed-notebook-search__title';
			titleEl.appendChild(
				buildHighlightedTitle( item.title || '', query )
			);
			body.appendChild( titleEl );

			if ( item.match === 'content' && item.snippet ) {
				const snippetEl = document.createElement( 'span' );
				snippetEl.className = 'ed-notebook-search__snippet ed-caption';
				snippetEl.appendChild(
					buildHighlightedTitle( item.snippet, query )
				);
				body.appendChild( snippetEl );
			}

			const metaParts = [];
			if ( item.term ) {
				metaParts.push( item.term );
			}
			if ( item.date ) {
				metaParts.push( item.date );
			}
			if ( metaParts.length > 0 ) {
				const metaEl = document.createElement( 'span' );
				metaEl.className = 'ed-notebook-search__meta ed-meta';
				metaEl.textContent = metaParts.join( ' · ' );
				body.appendChild( metaEl );
			}

			link.appendChild( body );
			li.appendChild( link );
			li.addEventListener( 'mouseenter', () => setActiveOption( idx ) );
			frag.appendChild( li );
			currentOptions.push( li );
		} );

		list.appendChild( frag );

		if ( data?.more_url ) {
			moreEl.href = data.more_url;
			moreEl.textContent = formatTemplate( moreTextTpl, query );
			moreEl.hidden = false;
		} else {
			moreEl.hidden = true;
		}

		openPanel();
		announce( formatTemplate( countTextTpl, items.length ) );
	}

	async function runSearch( query ) {
		const cacheKey = `${ rootId }|${ lang }|${ query.toLowerCase() }`;
		if ( sessionCache.has( cacheKey ) ) {
			renderResults( sessionCache.get( cacheKey ), query );
			return;
		}

		if ( activeController ) {
			activeController.abort();
		}
		activeController = new window.AbortController();

		showStatus( loadingText, false );

		try {
			const url = new URL( endpoint, window.location.origin );
			url.searchParams.set( 'q', query );
			url.searchParams.set( 'root', rootId );
			if ( lang ) {
				url.searchParams.set( 'lang', lang );
			}

			const response = await window.fetch( url.toString(), {
				method: 'GET',
				headers: { Accept: 'application/json' },
				signal: activeController.signal,
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			setCache( cacheKey, data );
			renderResults( data, query );
		} catch ( err ) {
			if ( err && err.name === 'AbortError' ) {
				return;
			}
			showStatus( errorText, true );
			announce( errorText );
		}
	}

	input.addEventListener( 'input', () => {
		const q = input.value.trim();
		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
			debounceTimer = null;
		}
		if ( q.length < MIN_CHARS ) {
			if ( activeController ) {
				activeController.abort();
				activeController = null;
			}
			closePanel();
			return;
		}
		debounceTimer = window.setTimeout( () => {
			debounceTimer = null;
			runSearch( q );
		}, DEBOUNCE_MS );
	} );

	input.addEventListener( 'focus', () => {
		const q = input.value.trim();
		if ( q.length >= MIN_CHARS && panel.hidden ) {
			const cacheKey = `${ rootId }|${ lang }|${ q.toLowerCase() }`;
			if ( sessionCache.has( cacheKey ) ) {
				renderResults( sessionCache.get( cacheKey ), q );
			}
		}
	} );

	input.addEventListener( 'keydown', ( event ) => {
		if ( panel.hidden ) {
			return;
		}

		if ( event.key === 'ArrowDown' ) {
			if ( currentOptions.length === 0 ) {
				return;
			}
			event.preventDefault();
			const next =
				activeIndex < currentOptions.length - 1 ? activeIndex + 1 : 0;
			setActiveOption( next );
		} else if ( event.key === 'ArrowUp' ) {
			if ( currentOptions.length === 0 ) {
				return;
			}
			event.preventDefault();
			const next =
				activeIndex > 0 ? activeIndex - 1 : currentOptions.length - 1;
			setActiveOption( next );
		} else if ( event.key === 'Escape' ) {
			event.preventDefault();
			closePanel();
			input.focus();
		} else if ( event.key === 'Enter' && activeIndex >= 0 ) {
			const targetOpt = currentOptions[ activeIndex ];
			const link = targetOpt
				? targetOpt.querySelector( 'a[href]' )
				: null;
			if ( link ) {
				event.preventDefault();
				window.location.href = link.href;
			}
		}
	} );

	document.addEventListener( 'click', ( event ) => {
		if ( ! form.isConnected ) {
			return;
		}
		if ( ! form.contains( event.target ) ) {
			closePanel();
		}
	} );
}

/**
 * Initialize all notebook search combobox forms inside `root`.
 *
 * @param {Document|Element} root Container scope (defaults to document).
 */
export function initNotebookSearch( root = document ) {
	if ( ! root || typeof root.querySelectorAll !== 'function' ) {
		return;
	}
	const forms = root.querySelectorAll( '[data-notebook-search]' );
	forms.forEach( bindNotebookSearchForm );
}
