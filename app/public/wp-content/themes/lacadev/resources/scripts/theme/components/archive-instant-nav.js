/**
 * Instant Archive Navigation (in-page swap without full reload).
 *
 * Progressively enhances `a[data-ed-nav]` links inside archive pages that have
 * a `[data-ed-swap]` container:
 * - Preserves real hrefs (SEO, shareable URLs, Ctrl/Cmd+click, JS-off fallback).
 * - Prefetches on hover (80ms delay), focusin, and touchstart (respects Save-Data).
 * - Caches up to 10 responses for 5 minutes (LRU + TTL).
 * - Loads missing stylesheets before swapping; falls back to full navigation if
 *   unknown scripts appear, status !== 200, cross-origin redirect, or missing swap node.
 * - Uses View Transitions API when supported and motion is allowed; otherwise
 *   uses a subtle 150ms CSS opacity transition.
 * - Syncs title, canonical, meta description, og:*, hreflang alternates,
 *   language switcher `[data-ed-swap-global="lang"]`, and `#wp-admin-bar-edit`.
 * - Manages History API (`pushState`, `popstate`, scroll restoration) and focus/a11y.
 *
 * @package
 */

import { resetHeaderState } from './header.js';

const SWAP_SELECTOR = '[data-ed-swap]';
const NAV_LINK_SELECTOR = 'a[data-ed-nav]';
const LIVE_SELECTOR = '[data-ed-nav-live]';
const LANG_SELECTOR = '[data-ed-swap-global="lang"]';
const TOOLBAR_SELECTOR = '.ed-archive-toolbar';

const CACHE_MAX = 10;
const CACHE_TTL_MS = 5 * 60 * 1000;
const PREFETCH_DELAY_MS = 80;
const CSS_LOAD_TIMEOUT_MS = 4000;

let isInitialized = false;
let isSwapping = false;
let activeController = null;
let activeTransition = null;
let navSeq = 0;
let scrollSaveTimer = null;
let currentContentUrl = '';

/** @type {Map<string, { html: string, finalUrl: string, time: number }>} */
const responseCache = new Map();

/** @type {Map<string, Promise<{ html: string, finalUrl: string } | null>>} */
const inflightPrefetches = new Map();

/** @type {WeakMap<Element, number>} */
const hoverTimers = new WeakMap();

/**
 * Normalize a URL by resolving relative paths and stripping the hash fragment.
 *
 * @param {string} rawUrl Raw URL string.
 * @return {string} Normalized absolute URL or empty string on error.
 */
function normalizeUrl( rawUrl ) {
	try {
		const url = new URL( rawUrl, window.location.href );
		url.hash = '';
		return url.href;
	} catch {
		return '';
	}
}

/**
 * Check whether user prefers reduced motion.
 *
 * @return {boolean} True when reduced motion is active.
 */
function prefersReducedMotion() {
	return Boolean(
		window.matchMedia &&
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
	);
}

/**
 * Check whether prefetching is allowed (disabled on Data Saver).
 *
 * @return {boolean} True if prefetching is allowed.
 */
function canPrefetch() {
	if ( ! document.querySelector( SWAP_SELECTOR ) ) {
		return false;
	}
	const conn = navigator.connection;
	if ( conn && conn.saveData ) {
		return false;
	}
	return true;
}

/**
 * Read a fresh entry from the LRU/TTL response cache.
 *
 * @param {string} url Normalized URL.
 * @return {{ html: string, finalUrl: string, time: number } | null} Cached item or null.
 */
function getCached( url ) {
	const entry = responseCache.get( url );
	if ( ! entry ) {
		return null;
	}
	if ( Date.now() - entry.time > CACHE_TTL_MS ) {
		responseCache.delete( url );
		return null;
	}
	// Refresh LRU recency.
	responseCache.delete( url );
	responseCache.set( url, entry );
	return entry;
}

/**
 * Store a response in the bounded LRU cache.
 *
 * @param {string} url      Normalized request URL.
 * @param {string} html     Response HTML text.
 * @param {string} finalUrl Final resolved URL after any same-origin redirect.
 */
function setCached( url, html, finalUrl ) {
	if ( responseCache.has( url ) ) {
		responseCache.delete( url );
	}
	while ( responseCache.size >= CACHE_MAX ) {
		const oldestKey = responseCache.keys().next().value;
		if ( ! oldestKey ) {
			break;
		}
		responseCache.delete( oldestKey );
	}
	responseCache.set( url, {
		html,
		finalUrl,
		time: Date.now(),
	} );
}

/**
 * Update the screen-reader live region text.
 *
 * @param {'loading'|'loaded'|'error'} state State key.
 * @param {string}                     label Optional label for `%s` substitution.
 */
function announceLive( state, label = '' ) {
	const liveEl = document.querySelector( LIVE_SELECTOR );
	if ( ! liveEl ) {
		return;
	}
	let msg = '';
	if ( state === 'loading' ) {
		msg = liveEl.dataset.loadingText || '';
	} else if ( state === 'loaded' ) {
		const tpl = liveEl.dataset.loadedText || '';
		msg = tpl.includes( '%s' ) ? tpl.replace( '%s', label ) : label;
	} else if ( state === 'error' ) {
		msg = liveEl.dataset.errorText || '';
	}
	// Clear then set so repeated announcements still trigger assistive tech.
	liveEl.textContent = '';
	if ( msg ) {
		window.requestAnimationFrame( () => {
			liveEl.textContent = msg;
		} );
	}
}

/**
 * Scroll the active filter chip into the center of its horizontally scrollable
 * toolbar rail when it overflows outside the visible area.
 *
 * @param {Document|Element} root Container to inspect.
 */
function scrollActiveChipIntoView( root = document ) {
	const chipBar = root.querySelector( '.ed-archive-toolbar__chips' );
	if ( ! chipBar || chipBar.scrollWidth <= chipBar.clientWidth ) {
		return;
	}
	const activeChip = chipBar.querySelector(
		'.ed-chip.is-active, .ed-chip[aria-current="page"]'
	);
	if ( ! activeChip ) {
		return;
	}
	const barRect = chipBar.getBoundingClientRect();
	const chipRect = activeChip.getBoundingClientRect();
	if ( chipRect.left < barRect.left || chipRect.right > barRect.right ) {
		activeChip.scrollIntoView( {
			block: 'nearest',
			inline: 'center',
			behavior: prefersReducedMotion() ? 'instant' : 'smooth',
		} );
	}
}

/**
 * Fall back to native browser navigation.
 *
 * @param {string}  url       Target URL.
 * @param {boolean} showError Whether to announce error text before navigating.
 */
function fallbackNavigate( url, showError = false ) {
	if ( showError ) {
		announceLive( 'error' );
	}
	window.location.assign( url );
}

/**
 * Fetch HTML document from same origin.
 *
 * @param {string}      url    Absolute URL.
 * @param {AbortSignal} signal Optional abort signal.
 * @return {Promise<{ html: string, finalUrl: string }>} Fetched document payload.
 */
async function fetchDocumentHtml( url, signal ) {
	const response = await fetch( url, {
		credentials: 'same-origin',
		headers: {
			'X-Laca-Nav': '1',
		},
		signal,
	} );

	if ( response.status !== 200 ) {
		throw new Error( `HTTP ${ response.status }` );
	}

	const finalUrlObj = new URL( response.url || url, window.location.href );
	if ( finalUrlObj.origin !== window.location.origin ) {
		throw new Error( 'Cross-origin redirect' );
	}

	const html = await response.text();
	const finalUrl = normalizeUrl( finalUrlObj.href ) || url;

	setCached( url, html, finalUrl );
	if ( finalUrl !== url ) {
		setCached( finalUrl, html, finalUrl );
	}

	return { html, finalUrl };
}

/**
 * Prefetch a URL silently into the cache (deduplicated).
 *
 * @param {string} rawUrl Candidate link URL.
 */
function prefetchUrl( rawUrl ) {
	if ( ! canPrefetch() ) {
		return;
	}
	const url = normalizeUrl( rawUrl );
	if ( ! url || url === normalizeUrl( window.location.href ) ) {
		return;
	}
	try {
		if ( new URL( url ).origin !== window.location.origin ) {
			return;
		}
	} catch {
		return;
	}
	if ( getCached( url ) || inflightPrefetches.has( url ) ) {
		return;
	}

	const promise = fetchDocumentHtml( url )
		.catch( () => null )
		.finally( () => {
			inflightPrefetches.delete( url );
		} );

	inflightPrefetches.set( url, promise );
}

/**
 * Resolve HTML either from cache, an in-flight prefetch, or a new fetch.
 *
 * @param {string}      url    Normalized URL.
 * @param {AbortSignal} signal Abort signal for the active navigation.
 * @return {Promise<{ html: string, finalUrl: string, fromCache: boolean }>} Resolved payload.
 */
async function getDocumentHtml( url, signal ) {
	const cached = getCached( url );
	if ( cached ) {
		return {
			html: cached.html,
			finalUrl: cached.finalUrl,
			fromCache: true,
		};
	}

	const pending = inflightPrefetches.get( url );
	if ( pending ) {
		const result = await pending;
		if ( signal.aborted ) {
			throw new DOMException( 'Aborted', 'AbortError' );
		}
		if ( result ) {
			return {
				html: result.html,
				finalUrl: result.finalUrl,
				fromCache: true,
			};
		}
	}

	const fetched = await fetchDocumentHtml( url, signal );
	return {
		html: fetched.html,
		finalUrl: fetched.finalUrl,
		fromCache: false,
	};
}

/**
 * Check if the new document contains any external script[src][id] not yet loaded.
 *
 * @param {Document} newDoc Parsed destination document.
 * @return {boolean} True when an unknown script is present.
 */
function hasUnknownScripts( newDoc ) {
	const currentIds = new Set(
		Array.from(
			document.querySelectorAll( 'script[src][id]' ),
			( el ) => el.id
		)
	);
	const incomingScripts = newDoc.querySelectorAll( 'script[src][id]' );
	for ( const scriptEl of incomingScripts ) {
		if ( ! currentIds.has( scriptEl.id ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Inject any missing `link[rel="stylesheet"][id]` from the new document and
 * wait until they finish loading (with a timeout safeguard).
 *
 * @param {Document} newDoc Parsed destination document.
 * @return {Promise<void>} Resolves once all missing stylesheets have loaded.
 */
async function ensureStylesheetsLoaded( newDoc ) {
	const currentIds = new Set(
		Array.from(
			document.querySelectorAll( 'link[rel="stylesheet"][id]' ),
			( el ) => el.id
		)
	);

	const missing = Array.from(
		newDoc.head.querySelectorAll( 'link[rel="stylesheet"][id]' )
	).filter( ( linkEl ) => ! currentIds.has( linkEl.id ) );

	if ( missing.length === 0 ) {
		return;
	}

	await Promise.all(
		missing.map( ( incomingLink ) => {
			return new Promise( ( resolve ) => {
				const link = document.createElement( 'link' );
				link.rel = 'stylesheet';
				link.id = incomingLink.id;
				link.href = incomingLink.href;
				if ( incomingLink.media ) {
					link.media = incomingLink.media;
				}

				let settled = false;
				const done = () => {
					if ( settled ) {
						return;
					}
					settled = true;
					window.clearTimeout( timer );
					resolve();
				};

				const timer = window.setTimeout( done, CSS_LOAD_TIMEOUT_MS );
				link.addEventListener( 'load', done, { once: true } );
				link.addEventListener( 'error', done, { once: true } );
				document.head.appendChild( link );
			} );
		} )
	);
}

/**
 * Synchronize `<head>` metadata, language switcher(s), and admin bar edit link.
 *
 * @param {Document} newDoc Parsed destination document.
 */
function syncHeadAndGlobals( newDoc ) {
	if ( newDoc.title ) {
		document.title = newDoc.title;
	}

	// Canonical link
	const newCanonical = newDoc.head.querySelector( 'link[rel="canonical"]' );
	const curCanonical = document.head.querySelector( 'link[rel="canonical"]' );
	if ( newCanonical ) {
		if ( curCanonical ) {
			curCanonical.href = newCanonical.href;
		} else {
			document.head.appendChild(
				document.importNode( newCanonical, true )
			);
		}
	} else if ( curCanonical ) {
		curCanonical.remove();
	}

	// Meta description
	const newDesc = newDoc.head.querySelector( 'meta[name="description"]' );
	const curDesc = document.head.querySelector( 'meta[name="description"]' );
	if ( newDesc ) {
		if ( curDesc ) {
			curDesc.setAttribute(
				'content',
				newDesc.getAttribute( 'content' ) || ''
			);
		} else {
			document.head.appendChild( document.importNode( newDesc, true ) );
		}
	} else if ( curDesc ) {
		curDesc.remove();
	}

	// Open Graph url/title/description
	const ogProps = [ 'og:url', 'og:title', 'og:description' ];
	ogProps.forEach( ( prop ) => {
		const sel = `meta[property="${ prop }"]`;
		const incoming = newDoc.head.querySelector( sel );
		const current = document.head.querySelector( sel );
		if ( incoming ) {
			if ( current ) {
				current.setAttribute(
					'content',
					incoming.getAttribute( 'content' ) || ''
				);
			} else {
				document.head.appendChild(
					document.importNode( incoming, true )
				);
			}
		} else if ( current ) {
			current.remove();
		}
	} );

	// Hreflang alternates
	document.head
		.querySelectorAll( 'link[rel="alternate"][hreflang]' )
		.forEach( ( el ) => el.remove() );
	newDoc.head
		.querySelectorAll( 'link[rel="alternate"][hreflang]' )
		.forEach( ( el ) => {
			document.head.appendChild( document.importNode( el, true ) );
		} );

	// Language switchers (both desktop header & mobile overlay)
	const newLangs = newDoc.querySelectorAll( LANG_SELECTOR );
	if ( newLangs.length > 0 ) {
		const curLangs = document.querySelectorAll( LANG_SELECTOR );
		curLangs.forEach( ( curEl, idx ) => {
			const match = newLangs[ idx ] || newLangs[ 0 ];
			if ( match ) {
				curEl.replaceWith( document.importNode( match, true ) );
			}
		} );
	}

	// Sync active menu item classes in header navigation (e.g. switching Ghi chép nghề <-> Hành trình)
	const activeClasses = [
		'actived-menu',
		'current-menu-item',
		'current-menu-ancestor',
		'current-menu-parent',
		'current-category-ancestor',
		'current_page_item',
		'current_page_parent',
		'current_page_ancestor',
	];
	const curNavItems = document.querySelectorAll( '#header nav li' );
	const newNavItems = newDoc.querySelectorAll( '#header nav li' );
	if ( curNavItems.length > 0 && curNavItems.length === newNavItems.length ) {
		curNavItems.forEach( ( curLi, idx ) => {
			const newLi = newNavItems[ idx ];
			activeClasses.forEach( ( cls ) => {
				curLi.classList.toggle( cls, newLi.classList.contains( cls ) );
			} );
			const curLink = curLi.querySelector( ':scope > a' );
			const newLink = newLi.querySelector( ':scope > a' );
			if ( curLink && newLink ) {
				const ariaCurrent = newLink.getAttribute( 'aria-current' );
				if ( ariaCurrent ) {
					curLink.setAttribute( 'aria-current', ariaCurrent );
				} else {
					curLink.removeAttribute( 'aria-current' );
				}
			}
		} );
	}

	// WP Admin Bar "Edit Category / Term" link
	const curEdit = document.getElementById( 'wp-admin-bar-edit' );
	const newEdit = newDoc.getElementById( 'wp-admin-bar-edit' );
	if ( curEdit && newEdit ) {
		curEdit.replaceWith( document.importNode( newEdit, true ) );
	} else if ( curEdit && ! newEdit ) {
		curEdit.remove();
	} else if ( ! curEdit && newEdit ) {
		const rootBar = document.getElementById( 'wp-admin-bar-root-default' );
		if ( rootBar ) {
			rootBar.appendChild( document.importNode( newEdit, true ) );
		}
	}
}

/**
 * Compute sticky header + admin bar offset in pixels.
 *
 * @return {number} Top offset in px.
 */
function getStickyHeaderOffset() {
	let offset = 0;
	const adminBar = document.getElementById( 'wpadminbar' );
	if ( adminBar ) {
		offset += adminBar.getBoundingClientRect().height || 0;
	}
	const header = document.getElementById( 'header' );
	if ( header ) {
		const style = window.getComputedStyle( header );
		if ( style.position === 'fixed' || style.position === 'sticky' ) {
			offset += header.getBoundingClientRect().height || 0;
		}
	}
	return offset;
}

/**
 * Scroll cleanly to the top of the new page's article list/featured block and
 * move keyboard focus to the first article title link without scrolling.
 *
 * @param {Element} newSwapEl Freshly inserted `[data-ed-swap]` container.
 * @param {string}  finalUrl  Resolved URL for history state update.
 */
function scrollAndFocusPageNav( newSwapEl, finalUrl ) {
	const reduce = prefersReducedMotion();
	resetHeaderState();

	window.requestAnimationFrame( () => {
		const scrollTarget =
			newSwapEl.querySelector(
				'.block-featured-post, .ed-journey-featured'
			) ||
			newSwapEl.querySelector(
				'.post-feed__list, .ed-jr-grid, .ed-jp-grid, .ed-template-grid, .ed-shop-catalog'
			) ||
			newSwapEl;

		const headerOffset = getStickyHeaderOffset();
		const targetRect = scrollTarget.getBoundingClientRect();
		const targetTop = Math.max(
			0,
			Math.round( window.scrollY + targetRect.top - headerOffset - 24 )
		);

		window.scrollTo( {
			top: targetTop,
			behavior: reduce ? 'instant' : 'smooth',
		} );

		const firstTitleLink = scrollTarget.querySelector(
			'.featured-post__link, .ed-card__title-link, .ed-tpl-card__link, a'
		);
		if ( firstTitleLink ) {
			firstTitleLink.focus( { preventScroll: true } );
		} else {
			const h1 = newSwapEl.querySelector( 'h1' );
			if ( h1 ) {
				if ( ! h1.hasAttribute( 'tabindex' ) ) {
					h1.setAttribute( 'tabindex', '-1' );
				}
				h1.focus( { preventScroll: true } );
			}
		}

		window.history.replaceState(
			{ edNav: true, scrollY: targetTop },
			'',
			finalUrl
		);
	} );
}

/**
 * Manage scroll position and keyboard focus after DOM swap.
 *
 * @param {Element} newSwapEl Freshly inserted `[data-ed-swap]` container.
 * @param {Object}  options   Navigation options.
 */
function handleScrollAndFocus( newSwapEl, options ) {
	const { navType, finalUrl, isPopState, restoreScrollY } = options;

	if ( isPopState ) {
		window.scrollTo( {
			top: typeof restoreScrollY === 'number' ? restoreScrollY : 0,
			behavior: 'instant',
		} );
		resetHeaderState();
		return;
	}

	if ( navType === 'page' ) {
		scrollAndFocusPageNav( newSwapEl, finalUrl );
		return;
	}

	const reduce = prefersReducedMotion();
	const headerOffset = getStickyHeaderOffset();

	if ( navType === 'tab' ) {
		const swapTop = newSwapEl.getBoundingClientRect().top;
		if ( swapTop < headerOffset ) {
			const targetTop = Math.max(
				0,
				window.scrollY + swapTop - headerOffset
			);
			window.scrollTo( {
				top: targetTop,
				behavior: reduce ? 'instant' : 'smooth',
			} );
		}

		const h1 = newSwapEl.querySelector( 'h1' );
		if ( h1 ) {
			if ( ! h1.hasAttribute( 'tabindex' ) ) {
				h1.setAttribute( 'tabindex', '-1' );
			}
			h1.focus( { preventScroll: true } );
		}
		return;
	}

	// Chip click: only scroll if toolbar is scrolled above viewport.
	const toolbar = newSwapEl.querySelector( TOOLBAR_SELECTOR );
	if ( toolbar ) {
		const toolbarTop = toolbar.getBoundingClientRect().top;
		if ( toolbarTop < headerOffset ) {
			const targetTop = Math.max(
				0,
				window.scrollY + toolbarTop - headerOffset
			);
			window.scrollTo( {
				top: targetTop,
				behavior: reduce ? 'instant' : 'smooth',
			} );
		}
	}

	if ( navType === 'chip' ) {
		scrollActiveChipIntoView( newSwapEl );
		const h1 = newSwapEl.querySelector( 'h1' );
		if ( h1 ) {
			if ( ! h1.hasAttribute( 'tabindex' ) ) {
				h1.setAttribute( 'tabindex', '-1' );
			}
			h1.focus( { preventScroll: true } );
			return;
		}
	}

	// Restore focus to the corresponding chip/link in the new DOM (matched by normalized href).
	const normTarget = normalizeUrl( finalUrl );
	const navLinks = newSwapEl.querySelectorAll( NAV_LINK_SELECTOR );
	let matched = null;
	for ( const link of navLinks ) {
		if ( normalizeUrl( link.href ) === normTarget ) {
			matched = link;
			break;
		}
	}

	if ( matched ) {
		matched.focus( { preventScroll: true } );
	}
}

/**
 * Perform in-page archive navigation.
 *
 * @param {string}   rawUrl    Destination URL.
 * @param {Object}   options   Navigation context (`navType`, `isPopState`, `restoreScrollY`).
 * @param {Function} onSwapped Callback to re-initialize features inside the swapped region.
 */
async function navigateTo( rawUrl, options, onSwapped ) {
	const url = normalizeUrl( rawUrl );
	if ( ! url ) {
		fallbackNavigate( rawUrl, true );
		return;
	}

	const currentSwap = document.querySelector( SWAP_SELECTOR );
	if ( ! currentSwap ) {
		fallbackNavigate( url, false );
		return;
	}

	const {
		navType = 'chip',
		isPopState = false,
		restoreScrollY = 0,
	} = options;
	const seq = ++navSeq;

	if ( activeController ) {
		activeController.abort();
	}
	activeController = new AbortController();
	const { signal } = activeController;

	// Persist current scrollY in the leaving history entry before pushing a new state.
	if ( ! isPopState ) {
		window.history.replaceState(
			{
				...( window.history.state || {} ),
				edNav: true,
				scrollY: window.scrollY,
			},
			'',
			window.location.href
		);
	}

	const isCached = Boolean( getCached( url ) );
	if ( ! isCached ) {
		currentSwap.classList.add( 'is-ed-nav-loading' );
		currentSwap.setAttribute( 'aria-busy', 'true' );
		announceLive( 'loading' );
	}

	let payload;
	try {
		payload = await getDocumentHtml( url, signal );
	} catch ( err ) {
		if ( err && err.name === 'AbortError' ) {
			return;
		}
		currentSwap.classList.remove( 'is-ed-nav-loading' );
		currentSwap.removeAttribute( 'aria-busy' );
		fallbackNavigate( url, true );
		return;
	}

	if ( seq !== navSeq ) {
		return;
	}

	const parser = new window.DOMParser();
	const newDoc = parser.parseFromString( payload.html, 'text/html' );
	const newSwap = newDoc.querySelector( SWAP_SELECTOR );

	if ( ! newSwap || hasUnknownScripts( newDoc ) ) {
		currentSwap.classList.remove( 'is-ed-nav-loading' );
		currentSwap.removeAttribute( 'aria-busy' );
		fallbackNavigate( payload.finalUrl || url, false );
		return;
	}

	await ensureStylesheetsLoaded( newDoc );
	if ( seq !== navSeq ) {
		return;
	}

	const finalUrl = payload.finalUrl || url;
	const reduce = prefersReducedMotion();

	const applySwap = ( deferPageScroll = false ) => {
		const liveSwap = document.querySelector( SWAP_SELECTOR );
		if ( ! liveSwap ) {
			fallbackNavigate( finalUrl, false );
			return null;
		}

		isSwapping = true;
		try {
			const imported = document.importNode( newSwap, true );
			liveSwap.replaceWith( imported );

			syncHeadAndGlobals( newDoc );

			if ( ! isPopState ) {
				window.history.pushState(
					{ edNav: true, scrollY: window.scrollY },
					'',
					finalUrl
				);
			}

			currentContentUrl = normalizeUrl( finalUrl );

			if ( ! ( deferPageScroll && navType === 'page' ) ) {
				handleScrollAndFocus( imported, {
					navType,
					finalUrl,
					isPopState,
					restoreScrollY,
				} );

				// Record settled scrollY for the new state right after scroll/focus logic.
				if ( ! isPopState && navType !== 'page' ) {
					window.history.replaceState(
						{ edNav: true, scrollY: window.scrollY },
						'',
						finalUrl
					);
				}
			}

			const h1 = imported.querySelector( 'h1' );
			const headingLabel = h1
				? h1.textContent.trim()
				: ( newDoc.title || '' ).trim();
			announceLive( 'loaded', headingLabel );

			if ( typeof onSwapped === 'function' ) {
				onSwapped( imported );
			}

			return imported;
		} finally {
			isSwapping = false;
		}
	};

	if ( typeof document.startViewTransition === 'function' && ! reduce ) {
		if (
			activeTransition &&
			typeof activeTransition.skipTransition === 'function'
		) {
			try {
				activeTransition.skipTransition();
			} catch {
				// Ignore if already finished.
			}
		}
		document.documentElement.classList.add( 'is-ed-vt-active' );
		let insertedEl = null;
		try {
			const transition = document.startViewTransition( () => {
				insertedEl = applySwap( true );
			} );
			activeTransition = transition;
			await transition.finished;
		} catch {
			// View transition may abort if another starts concurrently; state is already swapped.
		} finally {
			if ( seq === navSeq ) {
				activeTransition = null;
				document.documentElement.classList.remove( 'is-ed-vt-active' );
			}
		}
		if ( seq === navSeq && navType === 'page' && insertedEl ) {
			scrollAndFocusPageNav( insertedEl, finalUrl );
		}
	} else {
		const inserted = applySwap( false );
		if ( inserted && ! reduce ) {
			inserted.classList.add( 'is-ed-nav-entering' );
			window.requestAnimationFrame( () => {
				inserted.classList.remove( 'is-ed-nav-entering' );
			} );
		}
	}
}

/**
 * Initialize document-level instant archive navigation (call ONCE on DOMContentLoaded).
 *
 * @param {Function} onSwapped Callback invoked with the newly swapped root element.
 */
export function initArchiveInstantNav( onSwapped ) {
	if ( isInitialized ) {
		return;
	}
	isInitialized = true;
	currentContentUrl = normalizeUrl( window.location.href );

	// Only take over scroll restoration when the current page uses archive swap.
	if ( document.querySelector( SWAP_SELECTOR ) ) {
		scrollActiveChipIntoView( document );
		if ( 'scrollRestoration' in window.history ) {
			window.history.scrollRestoration = 'manual';
		}
		window.history.replaceState(
			{
				...( window.history.state || {} ),
				edNav: true,
				scrollY: window.scrollY,
			},
			'',
			window.location.href
		);
	}

	// 1. Click delegation
	document.addEventListener( 'click', ( event ) => {
		if ( event.defaultPrevented || event.button !== 0 ) {
			return;
		}
		if (
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		if ( ! document.querySelector( SWAP_SELECTOR ) ) {
			return;
		}

		const targetEl =
			event.target instanceof window.Element ? event.target : null;
		const link = targetEl ? targetEl.closest( NAV_LINK_SELECTOR ) : null;
		if ( ! link ) {
			return;
		}
		if ( link.target && link.target !== '_self' ) {
			return;
		}
		if ( link.hasAttribute( 'download' ) ) {
			return;
		}

		let targetUrl;
		try {
			targetUrl = new URL( link.href, window.location.href );
		} catch {
			return;
		}
		if ( targetUrl.origin !== window.location.origin ) {
			return;
		}

		if (
			normalizeUrl( targetUrl.href ) ===
			normalizeUrl( window.location.href )
		) {
			if ( targetUrl.hash ) {
				return;
			}
			event.preventDefault();
			return;
		}

		event.preventDefault();

		const navType = link.dataset.edNav || 'chip';
		navigateTo( targetUrl.href, { navType }, onSwapped );
	} );

	// 2. Hover prefetch (80ms delay, cancelled on pointer leave)
	document.addEventListener( 'pointerover', ( event ) => {
		const targetEl =
			event.target instanceof window.Element ? event.target : null;
		const link = targetEl ? targetEl.closest( NAV_LINK_SELECTOR ) : null;
		if ( ! link ) {
			return;
		}
		if (
			event.relatedTarget instanceof window.Node &&
			link.contains( event.relatedTarget )
		) {
			return;
		}
		if ( hoverTimers.has( link ) ) {
			window.clearTimeout( hoverTimers.get( link ) );
		}
		const timerId = window.setTimeout( () => {
			hoverTimers.delete( link );
			prefetchUrl( link.href );
		}, PREFETCH_DELAY_MS );
		hoverTimers.set( link, timerId );
	} );

	document.addEventListener( 'pointerout', ( event ) => {
		const targetEl =
			event.target instanceof window.Element ? event.target : null;
		const link = targetEl ? targetEl.closest( NAV_LINK_SELECTOR ) : null;
		if ( ! link ) {
			return;
		}
		if (
			event.relatedTarget instanceof window.Node &&
			link.contains( event.relatedTarget )
		) {
			return;
		}
		if ( hoverTimers.has( link ) ) {
			window.clearTimeout( hoverTimers.get( link ) );
			hoverTimers.delete( link );
		}
	} );

	// 3. Focus & touch prefetch (immediate)
	const handleImmediatePrefetch = ( event ) => {
		const targetEl =
			event.target instanceof window.Element ? event.target : null;
		const link = targetEl ? targetEl.closest( NAV_LINK_SELECTOR ) : null;
		if ( ! link ) {
			return;
		}
		prefetchUrl( link.href );
	};

	document.addEventListener( 'focusin', handleImmediatePrefetch );
	document.addEventListener( 'touchstart', handleImmediatePrefetch, {
		passive: true,
	} );

	// 4. Persist scrollY for accurate Back AND Forward restoration
	window.addEventListener(
		'scroll',
		() => {
			if ( isSwapping || ! document.querySelector( SWAP_SELECTOR ) ) {
				return;
			}
			if ( scrollSaveTimer ) {
				window.clearTimeout( scrollSaveTimer );
			}
			scrollSaveTimer = window.setTimeout( () => {
				scrollSaveTimer = null;
				if ( isSwapping || ! document.querySelector( SWAP_SELECTOR ) ) {
					return;
				}
				window.history.replaceState(
					{
						...( window.history.state || {} ),
						edNav: true,
						scrollY: window.scrollY,
					},
					'',
					window.location.href
				);
			}, 120 );
		},
		{ passive: true }
	);

	// 5. History Back / Forward
	window.addEventListener( 'popstate', ( event ) => {
		if ( ! document.querySelector( SWAP_SELECTOR ) ) {
			return;
		}
		if ( normalizeUrl( window.location.href ) === currentContentUrl ) {
			return;
		}
		const state = event.state;
		const restoreScrollY =
			state && typeof state.scrollY === 'number' ? state.scrollY : 0;

		navigateTo(
			window.location.href,
			{
				navType: 'popstate',
				isPopState: true,
				restoreScrollY,
			},
			onSwapped
		);
	} );
}
