/**
 * Accessible LUT color grading modal (preview canvas, split slider, `\` hold-for-original,
 * lazy thumbnail LUT grid, intensity 0-100%, 2-step overwrite confirmation, REST upload).
 */

import { parseCubeText } from './cube-parser';
import { LutRenderEngine } from './webgl-engine';

const parsedLutCache = new Map();
let cachedLutList = null;

function getConfig() {
	return window.lacaLutGrading || {};
}

async function fetchLutList() {
	if ( Array.isArray( cachedLutList ) ) {
		return cachedLutList;
	}
	const cfg = getConfig();
	const res = await fetch( `${ cfg.restBase }/luts`, {
		credentials: 'same-origin',
		headers: { 'X-WP-Nonce': cfg.nonce || '' },
	} );
	if ( ! res.ok ) {
		throw new Error( 'FETCH_LUTS_FAILED' );
	}
	const data = await res.json();
	cachedLutList = Array.isArray( data ) ? data : [];
	return cachedLutList;
}

async function loadParsedLut( lutItem ) {
	if ( ! lutItem ) {
		return null;
	}
	if ( parsedLutCache.has( lutItem.id ) ) {
		return parsedLutCache.get( lutItem.id );
	}
	const res = await fetch( lutItem.url, { credentials: 'same-origin' } );
	if ( ! res.ok ) {
		throw new Error( 'FETCH_CUBE_FAILED' );
	}
	const text = await res.text();
	const parsed = parseCubeText( text );
	parsedLutCache.set( lutItem.id, parsed );
	return parsed;
}

function loadImageWithCors( url ) {
	return new Promise( ( resolve, reject ) => {
		const img = new window.Image();
		img.crossOrigin = 'anonymous';
		img.onload = () => {
			// Probe canvas pixel readability to detect CORS taint immediately
			try {
				const probe = document.createElement( 'canvas' );
				probe.width = 2;
				probe.height = 2;
				const ctx = probe.getContext( '2d' );
				ctx.drawImage( img, 0, 0, 2, 2 );
				ctx.getImageData( 0, 0, 1, 1 );
				resolve( img );
			} catch {
				const err = new Error( 'CORS_TAINTED' );
				err.code = 'CORS_TAINTED';
				reject( err );
			}
		};
		img.onerror = () => {
			const err = new Error( 'IMAGE_LOAD_ERROR' );
			err.code = 'IMAGE_LOAD_ERROR';
			reject( err );
		};
		// Add cache-buster for loading the freshest version without breaking existing query params
		const sep = url.includes( '?' ) ? '&' : '?';
		img.src = `${ url }${ sep }_lut_cb=${ Date.now() }`;
	} );
}

function getFocusableElements( container ) {
	return Array.from(
		container.querySelectorAll(
			'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
		)
	).filter( ( node ) => node.offsetParent !== null );
}

function el( tag, attrs = {}, children = [] ) {
	const node = document.createElement( tag );
	Object.entries( attrs ).forEach( ( [ k, v ] ) => {
		if ( k === 'className' ) {
			node.className = v;
		} else if ( k === 'text' ) {
			node.textContent = v;
		} else if ( k.startsWith( 'data-' ) ) {
			node.setAttribute( k, String( v ) );
		} else if ( v !== null && v !== undefined ) {
			node.setAttribute( k, String( v ) );
		}
	} );
	children.forEach( ( child ) => {
		if ( typeof child === 'string' ) {
			node.appendChild( document.createTextNode( child ) );
		} else if ( child ) {
			node.appendChild( child );
		}
	} );
	return node;
}

export function openLutModal( { id, url, mime, title, onApplied } ) {
	const cfg = getConfig();
	const i18n = cfg.i18n || {};
	const ownerDoc = document.body.ownerDocument;
	const openerEl = ownerDoc.activeElement;

	let activeLutItem = null;
	let activeParsedLut = null;
	let intensity = 1.0;
	let split = 0.0;
	let holdingOriginal = false;
	let isBusy = false;
	let isClosed = false;
	let thumbObserver = null;

	// Build dialog DOM cleanly (no innerHTML with untrusted data)
	const backdrop = el( 'div', {
		className: 'laca-lut-modal',
		role: 'dialog',
		'aria-modal': 'true',
		'aria-label': i18n.dialogLabel || 'LUT',
	} );

	const closeBtn = el( 'button', {
		type: 'button',
		className: 'laca-lut-modal__close',
		'aria-label': i18n.close || 'Close',
		text: '×',
	} );

	const headerTitle = el( 'h2', {
		className: 'laca-lut-modal__title',
		text: title
			? `${ i18n.dialogLabel || 'LUT' } — ${ title }`
			: i18n.dialogLabel || 'LUT',
	} );

	const header = el( 'div', { className: 'laca-lut-modal__header' }, [
		headerTitle,
		closeBtn,
	] );

	// Left preview stage
	const canvas = el( 'canvas', { className: 'laca-lut-modal__canvas' } );
	const splitLine = el( 'div', {
		className: 'laca-lut-modal__split-line',
		hidden: '',
	} );
	const beforeBadge = el( 'span', {
		className: 'laca-lut-modal__badge laca-lut-modal__badge--before',
		text: i18n.beforeLabel || 'Before',
		hidden: '',
	} );
	const afterBadge = el( 'span', {
		className: 'laca-lut-modal__badge laca-lut-modal__badge--after',
		text: i18n.afterLabel || 'After',
		hidden: '',
	} );
	const stageCanvasWrap = el(
		'div',
		{ className: 'laca-lut-modal__canvas-wrap' },
		[ canvas, splitLine, beforeBadge, afterBadge ]
	);

	const splitInput = el( 'input', {
		type: 'range',
		className: 'laca-lut-modal__split-range',
		min: '0',
		max: '100',
		value: '0',
		'aria-label': i18n.splitHint || 'Split',
	} );
	const splitHint = el( 'p', {
		className: 'laca-lut-modal__split-hint',
		text: i18n.splitHint || '',
	} );
	const stageStatus = el( 'div', {
		className: 'laca-lut-modal__status',
		role: 'status',
		'aria-live': 'polite',
	} );
	const stageError = el( 'div', {
		className: 'laca-lut-modal__error',
		role: 'alert',
		hidden: '',
	} );

	const stage = el( 'div', { className: 'laca-lut-modal__stage' }, [
		stageCanvasWrap,
		el( 'div', { className: 'laca-lut-modal__split-bar' }, [
			splitInput,
			splitHint,
		] ),
		stageStatus,
		stageError,
	] );

	// Right sidebar
	const lutGrid = el( 'div', {
		className: 'laca-lut-modal__grid',
		role: 'listbox',
		'aria-label': i18n.dialogLabel || 'LUT',
	} );

	const intensityVal = el( 'span', {
		className: 'laca-lut-modal__intensity-val',
		text: '100%',
	} );
	const intensityInput = el( 'input', {
		type: 'range',
		id: 'laca-lut-intensity',
		className: 'laca-lut-modal__intensity-range',
		min: '0',
		max: '100',
		value: '100',
	} );
	const intensityWrap = el( 'div', { className: 'laca-lut-modal__control' }, [
		el( 'div', { className: 'laca-lut-modal__control-head' }, [
			el( 'label', {
				for: 'laca-lut-intensity',
				text: i18n.intensityLabel || 'Intensity',
			} ),
			intensityVal,
		] ),
		intensityInput,
	] );

	const overwriteNote = el( 'p', {
		className: 'laca-lut-modal__warning',
		text: i18n.overwriteNotice || '',
	} );

	const applyBtn = el( 'button', {
		type: 'button',
		className: 'button button-primary laca-lut-modal__apply',
		disabled: '',
		text: i18n.applyButton || 'Apply',
	} );
	const cancelBtn = el( 'button', {
		type: 'button',
		className: 'button button-secondary',
		text: i18n.close || 'Close',
	} );
	const manageLink = cfg.lutLibraryUrl
		? el( 'a', {
				href: cfg.lutLibraryUrl,
				target: '_blank',
				rel: 'noopener noreferrer',
				className: 'laca-lut-modal__manage-link',
				text: i18n.manageLuts || 'LUT Library',
		  } )
		: null;

	const actions = el( 'div', { className: 'laca-lut-modal__actions' }, [
		applyBtn,
		cancelBtn,
		manageLink,
	] );

	// 2nd confirmation inline drawer inside modal
	const confirmProceedBtn = el( 'button', {
		type: 'button',
		className: 'button button-primary laca-lut-modal__confirm-yes',
		text: i18n.confirmProceed || 'Confirm',
	} );
	const confirmCancelBtn = el( 'button', {
		type: 'button',
		className: 'button button-secondary laca-lut-modal__confirm-no',
		text: i18n.cancel || 'Cancel',
	} );
	const confirmBox = el(
		'div',
		{
			className: 'laca-lut-modal__confirm',
			role: 'alertdialog',
			hidden: '',
		},
		[
			el( 'strong', { text: i18n.confirmTitle || 'Confirm?' } ),
			el( 'p', { text: i18n.confirmMessage || '' } ),
			el( 'div', { className: 'laca-lut-modal__confirm-actions' }, [
				confirmProceedBtn,
				confirmCancelBtn,
			] ),
		]
	);

	const sidebar = el( 'div', { className: 'laca-lut-modal__sidebar' }, [
		lutGrid,
		intensityWrap,
		overwriteNote,
		confirmBox,
		actions,
	] );

	const panel = el( 'div', { className: 'laca-lut-modal__panel' }, [
		header,
		el( 'div', { className: 'laca-lut-modal__body' }, [ stage, sidebar ] ),
	] );

	backdrop.appendChild( panel );
	document.body.appendChild( backdrop );

	const engine = new LutRenderEngine( canvas );

	function setError( message, includeCorsLink = false ) {
		stageError.textContent = '';
		if ( ! message ) {
			stageError.hidden = true;
			return;
		}
		stageError.hidden = false;
		stageError.appendChild( document.createTextNode( message ) );
		if ( includeCorsLink && cfg.mediaOffloadUrl ) {
			stageError.appendChild( document.createTextNode( ' ' ) );
			stageError.appendChild(
				el( 'a', {
					href: cfg.mediaOffloadUrl,
					target: '_blank',
					rel: 'noopener noreferrer',
					text: i18n.corsLinkText || 'Media Offload',
				} )
			);
		}
	}

	function setStatus( text ) {
		stageStatus.textContent = text || '';
	}

	function updateSplitVisual() {
		const activeSplit = holdingOriginal ? 1.0 : split;
		const pct = Math.round( activeSplit * 100 );
		const showSplit = Boolean( activeParsedLut ) && pct > 0 && pct < 100;
		splitLine.hidden = ! showSplit;
		beforeBadge.hidden = ! showSplit && ! holdingOriginal;
		afterBadge.hidden = ! showSplit;
		if ( showSplit ) {
			splitLine.style.left = `${ pct }%`;
		}
	}

	async function redraw() {
		if ( isClosed ) {
			return;
		}
		const effectiveSplit = holdingOriginal ? 1.0 : split;
		updateSplitVisual();
		await engine.renderPreview(
			activeParsedLut,
			intensity,
			effectiveSplit
		);
	}

	function updateApplyButtonState() {
		applyBtn.disabled = isBusy || ! activeLutItem || ! activeParsedLut;
	}

	function closeModal() {
		if ( isBusy || isClosed ) {
			return;
		}
		isClosed = true;
		document.removeEventListener( 'keydown', onKeyDown, true );
		document.removeEventListener( 'keyup', onKeyUp, true );
		if ( thumbObserver ) {
			thumbObserver.disconnect();
			thumbObserver = null;
		}
		engine.dispose();
		backdrop.remove();
		if ( openerEl && typeof openerEl.focus === 'function' ) {
			openerEl.focus();
		}
	}

	function onKeyDown( e ) {
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			e.stopPropagation();
			if ( ! confirmBox.hidden ) {
				confirmBox.hidden = true;
				applyBtn.focus();
			} else {
				closeModal();
			}
			return;
		}
		if ( e.key === '\\' && ! holdingOriginal && ! isBusy ) {
			holdingOriginal = true;
			redraw();
			return;
		}
		if ( e.key === 'Tab' ) {
			const focusables = getFocusableElements( panel );
			if ( focusables.length === 0 ) {
				return;
			}
			const first = focusables[ 0 ];
			const last = focusables[ focusables.length - 1 ];
			const activeEl = panel.ownerDocument.activeElement;
			if ( e.shiftKey && activeEl === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && activeEl === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function onKeyUp( e ) {
		if ( e.key === '\\' && holdingOriginal ) {
			holdingOriginal = false;
			redraw();
		}
	}

	document.addEventListener( 'keydown', onKeyDown, true );
	document.addEventListener( 'keyup', onKeyUp, true );

	closeBtn.addEventListener( 'click', closeModal );
	cancelBtn.addEventListener( 'click', closeModal );
	backdrop.addEventListener( 'click', ( e ) => {
		if ( e.target === backdrop ) {
			closeModal();
		}
	} );

	splitInput.addEventListener( 'input', () => {
		split = Number( splitInput.value ) / 100;
		redraw();
	} );

	intensityInput.addEventListener( 'input', () => {
		const val = Number( intensityInput.value );
		intensityVal.textContent = `${ val }%`;
		intensity = val / 100;
		redraw();
	} );

	applyBtn.addEventListener( 'click', () => {
		if ( ! activeLutItem || ! activeParsedLut || isBusy ) {
			setError( i18n.selectLutFirst || '' );
			return;
		}
		setError( '' );
		confirmBox.hidden = false;
		confirmProceedBtn.focus();
	} );

	confirmCancelBtn.addEventListener( 'click', () => {
		confirmBox.hidden = true;
		applyBtn.focus();
	} );

	confirmProceedBtn.addEventListener( 'click', async () => {
		if ( isBusy || ! activeLutItem || ! activeParsedLut ) {
			return;
		}
		isBusy = true;
		confirmBox.hidden = true;
		applyBtn.disabled = true;
		cancelBtn.disabled = true;
		closeBtn.disabled = true;
		intensityInput.disabled = true;
		splitInput.disabled = true;
		setError( '' );
		setStatus( i18n.applying || 'Applying…' );

		try {
			const blob = await engine.exportFullSizeBlob(
				activeParsedLut,
				intensity,
				mime
			);
			const extMap = {
				'image/png': 'png',
				'image/webp': 'webp',
				'image/jpeg': 'jpg',
			};
			const ext = extMap[ mime ] || 'jpg';
			const fd = new FormData();
			fd.append( 'file', blob, `lut-graded.${ ext }` );
			fd.append( 'lut_id', activeLutItem.id );
			fd.append( 'intensity', String( Math.round( intensity * 100 ) ) );

			const res = await fetch( `${ cfg.restBase }/media/${ id }/lut`, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': cfg.nonce || '' },
				body: fd,
			} );

			const payload = await res.json().catch( () => ( {} ) );
			if ( ! res.ok || ! payload.success ) {
				throw new Error(
					payload.message || i18n.applyError || 'Apply failed'
				);
			}

			isBusy = false;
			if ( typeof onApplied === 'function' ) {
				onApplied( payload );
			}
			closeModal();
		} catch ( err ) {
			isBusy = false;
			cancelBtn.disabled = false;
			closeBtn.disabled = false;
			intensityInput.disabled = false;
			splitInput.disabled = false;
			updateApplyButtonState();
			setStatus( '' );
			if ( err && err.code === 'MAX_TEXTURE_SIZE' ) {
				setError( i18n.maxTexError || err.message );
			} else {
				setError(
					( err && err.message ) || i18n.applyError || 'Error'
				);
			}
		}
	} );

	function selectTile( tileBtn, lutItem ) {
		lutGrid.querySelectorAll( '.laca-lut-tile' ).forEach( ( btn ) => {
			const selected = btn === tileBtn;
			btn.classList.toggle( 'is-selected', selected );
			btn.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
		} );

		confirmBox.hidden = true;
		setError( '' );

		if ( ! lutItem ) {
			activeLutItem = null;
			activeParsedLut = null;
			updateApplyButtonState();
			redraw();
			return;
		}

		activeLutItem = lutItem;
		setStatus( i18n.renderingLut || '' );
		loadParsedLut( lutItem )
			.then( ( parsed ) => {
				if ( isClosed || activeLutItem !== lutItem ) {
					return;
				}
				activeParsedLut = parsed;
				setStatus( engine.usingCpu ? i18n.fallbackCpuNote || '' : '' );
				updateApplyButtonState();
				redraw();
			} )
			.catch( () => {
				if ( isClosed ) {
					return;
				}
				activeParsedLut = null;
				setStatus( '' );
				setError( i18n.loadLutFileError || 'Failed to parse LUT' );
				updateApplyButtonState();
			} );
	}

	function createTile( lutItem, isNone ) {
		const thumbImg = el( 'img', {
			className: 'laca-lut-tile__img',
			alt: '',
		} );
		const label = el( 'span', {
			className: 'laca-lut-tile__name',
			text: isNone ? i18n.nonePreset || 'None' : lutItem.name,
		} );
		const btn = el(
			'button',
			{
				type: 'button',
				className: `laca-lut-tile${ isNone ? ' is-selected' : '' }`,
				role: 'option',
				'aria-selected': isNone ? 'true' : 'false',
				'data-lut-id': isNone ? '' : lutItem.id,
			},
			[
				el( 'span', { className: 'laca-lut-tile__thumb' }, [
					thumbImg,
				] ),
				label,
			]
		);
		btn.addEventListener( 'click', () =>
			selectTile( btn, isNone ? null : lutItem )
		);
		return { btn, thumbImg, lutItem, isNone, rendered: false };
	}

	// Initialization sequence: load image + LUT list in parallel
	closeBtn.focus();
	setStatus( i18n.loadingImage || '' );

	Promise.all( [ loadImageWithCors( url ), fetchLutList() ] )
		.then( async ( [ img, luts ] ) => {
			if ( isClosed ) {
				return;
			}
			engine.setImage( img );
			await redraw();
			setStatus( engine.usingCpu ? i18n.fallbackCpuNote || '' : '' );

			const tiles = [
				createTile( null, true ),
				...luts.map( ( item ) => createTile( item, false ) ),
			];
			tiles.forEach( ( t ) => lutGrid.appendChild( t.btn ) );

			// Render "None" thumbnail immediately
			const baseThumbUrl = await engine.renderThumbnailDataUrl( null );
			if ( ! isClosed && baseThumbUrl ) {
				tiles[ 0 ].thumbImg.src = baseThumbUrl;
				tiles[ 0 ].rendered = true;
			}

			// Lazy render LUT thumbnails as they enter the scroll viewport
			const queue = [];
			let draining = false;

			async function drainQueue() {
				if ( draining || isClosed ) {
					return;
				}
				draining = true;
				while ( queue.length > 0 && ! isClosed ) {
					const tile = queue.shift();
					if ( tile.rendered ) {
						continue;
					}
					tile.rendered = true;
					try {
						const parsed = await loadParsedLut( tile.lutItem );
						if ( isClosed ) {
							break;
						}
						const dataUrl =
							await engine.renderThumbnailDataUrl( parsed );
						if ( ! isClosed && dataUrl ) {
							tile.thumbImg.src = dataUrl;
						}
					} catch {
						// Keep placeholder thumbnail silently; error surfaces if user clicks tile
						if ( baseThumbUrl ) {
							tile.thumbImg.src = baseThumbUrl;
						}
					}
				}
				draining = false;
			}

			if ( typeof IntersectionObserver !== 'undefined' ) {
				thumbObserver = new IntersectionObserver(
					( entries ) => {
						entries.forEach( ( entry ) => {
							if ( ! entry.isIntersecting ) {
								return;
							}
							const target = entry.target;
							thumbObserver.unobserve( target );
							const found = tiles.find(
								( t ) => t.btn === target
							);
							if ( found && ! found.rendered ) {
								queue.push( found );
								drainQueue();
							}
						} );
					},
					{ root: lutGrid, rootMargin: '80px' }
				);
				tiles
					.slice( 1 )
					.forEach( ( t ) => thumbObserver.observe( t.btn ) );
			} else {
				tiles.slice( 1 ).forEach( ( t ) => queue.push( t ) );
				drainQueue();
			}
		} )
		.catch( ( err ) => {
			if ( isClosed ) {
				return;
			}
			setStatus( '' );
			if ( err && err.code === 'CORS_TAINTED' ) {
				setError( i18n.corsError || 'CORS error', true );
			} else if ( err && err.message === 'FETCH_LUTS_FAILED' ) {
				setError( i18n.loadLutsError || 'Failed to load LUTs' );
			} else {
				setError( i18n.loadImageError || 'Failed to load image' );
			}
		} );
}
