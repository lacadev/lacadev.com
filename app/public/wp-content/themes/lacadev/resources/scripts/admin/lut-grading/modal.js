/**
 * Accessible LUT + Procedural Film Grain + Overlay Texture modal.
 * Pipeline: Original -> LUT (intensity) -> Procedural Grain -> Overlay Texture (blend + opacity).
 */

import { parseCubeText } from './cube-parser';
import { LutRenderEngine } from './webgl-engine';

const parsedLutCache = new Map();
const loadedOverlayCache = new Map();

function getConfig() {
	return window.lacaLutGrading || {};
}

async function fetchLutList() {
	const cfg = getConfig();
	const res = await fetch( `${ cfg.restBase }/luts`, {
		credentials: 'same-origin',
		headers: { 'X-WP-Nonce': cfg.nonce || '' },
	} );
	if ( ! res.ok ) {
		throw new Error( 'FETCH_LUTS_FAILED' );
	}
	const data = await res.json();
	return Array.isArray( data ) ? data : [];
}

async function fetchOverlayList() {
	const cfg = getConfig();
	const res = await fetch( `${ cfg.restBase }/overlays`, {
		credentials: 'same-origin',
		headers: { 'X-WP-Nonce': cfg.nonce || '' },
	} );
	if ( ! res.ok ) {
		throw new Error( 'FETCH_OVERLAYS_FAILED' );
	}
	const data = await res.json();
	return Array.isArray( data ) ? data : [];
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

function loadImageWithCors( url, bustCache = true ) {
	return new Promise( ( resolve, reject ) => {
		const img = new window.Image();
		img.crossOrigin = 'anonymous';
		img.onload = () => {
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
		if ( bustCache ) {
			const sep = url.includes( '?' ) ? '&' : '?';
			img.src = `${ url }${ sep }_lut_cb=${ Date.now() }`;
		} else {
			img.src = url;
		}
	} );
}

async function loadOverlayImage( overlayItem ) {
	if ( ! overlayItem || ! overlayItem.url ) {
		return null;
	}
	if ( loadedOverlayCache.has( overlayItem.url ) ) {
		return loadedOverlayCache.get( overlayItem.url );
	}
	const img = await loadImageWithCors( overlayItem.url, false );
	loadedOverlayCache.set( overlayItem.url, img );
	return img;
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
	const blendModes = i18n.blendModes || {
		screen: 'Screen',
		multiply: 'Multiply',
		overlay: 'Overlay',
		soft_light: 'Soft light',
		lighten: 'Lighten',
		darken: 'Darken',
	};
	const ownerDoc = document.body.ownerDocument;
	const openerEl = ownerDoc.activeElement;

	let activeLutItem = null;
	let activeParsedLut = null;
	let intensity = 1.0;

	let grainAmount = 0.0;
	let grainSize = 1.5;
	let grainSeed = 1;

	let activeOverlayItem = null;
	let activeOverlayImg = null;
	let overlayBlend = 'screen';
	let overlayOpacity = 0.7;
	let overlayFlipH = false;
	let overlayFlipV = false;
	let overlayRotate = 0;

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

	// --- Sidebar Section 1: LUT ---
	const lutGrid = el( 'div', {
		className: 'laca-lut-modal__grid',
		role: 'listbox',
		'aria-label': i18n.lutSection || 'LUT',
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
	const lutSection = el( 'div', { className: 'laca-lut-modal__section' }, [
		el( 'h3', {
			className: 'laca-lut-modal__section-title',
			text: i18n.lutSection || 'LUT',
		} ),
		lutGrid,
		el( 'div', { className: 'laca-lut-modal__control' }, [
			el( 'div', { className: 'laca-lut-modal__control-head' }, [
				el( 'label', {
					for: 'laca-lut-intensity',
					text: i18n.intensityLabel || 'Intensity',
				} ),
				intensityVal,
			] ),
			intensityInput,
		] ),
	] );

	// --- Sidebar Section 2: Procedural Film Grain ---
	const grainAmountVal = el( 'span', {
		className: 'laca-lut-modal__intensity-val',
		text: '0%',
	} );
	const grainAmountInput = el( 'input', {
		type: 'range',
		id: 'laca-lut-grain-amount',
		className: 'laca-lut-modal__intensity-range',
		min: '0',
		max: '100',
		value: '0',
	} );
	const grainSizeVal = el( 'span', {
		className: 'laca-lut-modal__intensity-val',
		text: '1.5px',
	} );
	const grainSizeInput = el( 'input', {
		type: 'range',
		id: 'laca-lut-grain-size',
		className: 'laca-lut-modal__intensity-range',
		min: '1',
		max: '4',
		step: '0.5',
		value: '1.5',
	} );
	const grainReseedBtn = el( 'button', {
		type: 'button',
		className: 'button button-small laca-lut-modal__reseed',
		text: i18n.grainReseed || 'Reseed',
	} );

	const grainSection = el(
		'div',
		{ className: 'laca-lut-modal__section', 'data-section': 'grain' },
		[
			el( 'div', { className: 'laca-lut-modal__section-head' }, [
				el( 'h3', {
					className: 'laca-lut-modal__section-title',
					text: i18n.grainSection || 'Film grain',
				} ),
				grainReseedBtn,
			] ),
			el( 'div', { className: 'laca-lut-modal__control' }, [
				el( 'div', { className: 'laca-lut-modal__control-head' }, [
					el( 'label', {
						for: 'laca-lut-grain-amount',
						text: i18n.grainAmountLabel || 'Grain',
					} ),
					grainAmountVal,
				] ),
				grainAmountInput,
			] ),
			el( 'div', { className: 'laca-lut-modal__control' }, [
				el( 'div', { className: 'laca-lut-modal__control-head' }, [
					el( 'label', {
						for: 'laca-lut-grain-size',
						text: i18n.grainSizeLabel || 'Grain size',
					} ),
					grainSizeVal,
				] ),
				grainSizeInput,
			] ),
		]
	);

	// --- Sidebar Section 3: Overlay Texture ---
	const overlayGrid = el( 'div', {
		className: 'laca-lut-modal__grid laca-lut-modal__grid--overlays',
		role: 'listbox',
		'aria-label': i18n.overlaySection || 'Overlay texture',
	} );
	const overlayEmptyNote = el( 'p', {
		className: 'laca-lut-modal__hint',
		text: i18n.overlayEmptyHint || '',
		hidden: '',
	} );

	const overlayBlendSelect = el( 'select', {
		id: 'laca-lut-overlay-blend',
		className: 'laca-lut-modal__select',
	} );
	Object.entries( blendModes ).forEach( ( [ key, label ] ) => {
		overlayBlendSelect.appendChild(
			el( 'option', { value: key, text: label } )
		);
	} );
	overlayBlendSelect.value = 'screen';

	const overlayOpacityVal = el( 'span', {
		className: 'laca-lut-modal__intensity-val',
		text: '70%',
	} );
	const overlayOpacityInput = el( 'input', {
		type: 'range',
		id: 'laca-lut-overlay-opacity',
		className: 'laca-lut-modal__intensity-range',
		min: '0',
		max: '100',
		value: '70',
	} );

	const flipHBtn = el( 'button', {
		type: 'button',
		className: 'button button-small laca-lut-modal__toggle-btn',
		'aria-pressed': 'false',
		'data-action': 'flip-h',
		text: i18n.overlayFlipH || 'Flip H',
	} );
	const flipVBtn = el( 'button', {
		type: 'button',
		className: 'button button-small laca-lut-modal__toggle-btn',
		'aria-pressed': 'false',
		'data-action': 'flip-v',
		text: i18n.overlayFlipV || 'Flip V',
	} );

	const rotateBtns = [ 0, 90, 180, 270 ].map( ( deg ) =>
		el( 'button', {
			type: 'button',
			className: `button button-small laca-lut-modal__rot-btn${
				deg === 0 ? ' is-active' : ''
			}`,
			'aria-pressed': deg === 0 ? 'true' : 'false',
			'data-rotate': String( deg ),
			text: `${ deg }°`,
		} )
	);

	const overlayControls = el(
		'div',
		{ className: 'laca-lut-modal__overlay-controls' },
		[
			el( 'div', { className: 'laca-lut-modal__control' }, [
				el( 'div', { className: 'laca-lut-modal__control-head' }, [
					el( 'label', {
						for: 'laca-lut-overlay-blend',
						text: i18n.overlayBlendLabel || 'Blend mode',
					} ),
				] ),
				overlayBlendSelect,
			] ),
			el( 'div', { className: 'laca-lut-modal__control' }, [
				el( 'div', { className: 'laca-lut-modal__control-head' }, [
					el( 'label', {
						for: 'laca-lut-overlay-opacity',
						text: i18n.overlayOpacityLabel || 'Opacity',
					} ),
					overlayOpacityVal,
				] ),
				overlayOpacityInput,
			] ),
			el( 'div', { className: 'laca-lut-modal__transform-row' }, [
				flipHBtn,
				flipVBtn,
			] ),
			el( 'div', { className: 'laca-lut-modal__control' }, [
				el( 'div', { className: 'laca-lut-modal__control-head' }, [
					el( 'span', {
						text: i18n.overlayRotateLabel || 'Rotate',
					} ),
				] ),
				el( 'div', { className: 'laca-lut-modal__rotate-row' }, [
					...rotateBtns,
				] ),
			] ),
			el( 'p', {
				className: 'laca-lut-modal__hint',
				text: i18n.overlayHint || '',
			} ),
		]
	);

	const overlaySection = el(
		'div',
		{ className: 'laca-lut-modal__section', 'data-section': 'overlay' },
		[
			el( 'h3', {
				className: 'laca-lut-modal__section-title',
				text: i18n.overlaySection || 'Overlay texture',
			} ),
			overlayGrid,
			overlayEmptyNote,
			overlayControls,
		]
	);

	// Footer controls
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
	const resetBtn = el( 'button', {
		type: 'button',
		className: 'button button-secondary laca-lut-modal__reset',
		text: i18n.resetButton || 'Reset',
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
		resetBtn,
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
		lutSection,
		grainSection,
		overlaySection,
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

	function getCurrentEffects() {
		return {
			grainAmount,
			grainSize,
			grainSeed,
			overlayImage: activeOverlayImg,
			overlayBlend,
			overlayOpacity,
			overlayFlipH,
			overlayFlipV,
			overlayRotate,
		};
	}

	function hasAnyEffect() {
		const hasLut = Boolean( activeParsedLut && intensity > 0 );
		const hasGrain = grainAmount > 0;
		const hasOv = Boolean( activeOverlayImg && overlayOpacity > 0 );
		return hasLut || hasGrain || hasOv;
	}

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
		const showSplit = hasAnyEffect() && pct > 0 && pct < 100;
		splitLine.hidden = ! showSplit;
		beforeBadge.hidden = ! showSplit && ! holdingOriginal;
		afterBadge.hidden = ! showSplit;
		if ( showSplit ) {
			splitLine.style.left = `${ pct }%`;
		}
	}

	function updateApplyButtonState() {
		const pendingLut = Boolean( activeLutItem && ! activeParsedLut );
		const pendingOv = Boolean( activeOverlayItem && ! activeOverlayImg );
		applyBtn.disabled =
			isBusy || pendingLut || pendingOv || ! hasAnyEffect();
	}

	async function redraw() {
		if ( isClosed ) {
			return;
		}
		const effectiveSplit = holdingOriginal ? 1.0 : split;
		updateSplitVisual();
		updateApplyButtonState();
		await engine.renderPreview(
			activeParsedLut,
			intensity,
			effectiveSplit,
			getCurrentEffects()
		);
	}

	function setControlsDisabled( disabled ) {
		applyBtn.disabled = disabled;
		resetBtn.disabled = disabled;
		cancelBtn.disabled = disabled;
		closeBtn.disabled = disabled;
		intensityInput.disabled = disabled;
		grainAmountInput.disabled = disabled;
		grainSizeInput.disabled = disabled;
		grainReseedBtn.disabled = disabled;
		overlayBlendSelect.disabled = disabled;
		overlayOpacityInput.disabled = disabled;
		flipHBtn.disabled = disabled;
		flipVBtn.disabled = disabled;
		rotateBtns.forEach( ( b ) => {
			b.disabled = disabled;
		} );
		splitInput.disabled = disabled;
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

	grainAmountInput.addEventListener( 'input', () => {
		const val = Number( grainAmountInput.value );
		grainAmountVal.textContent = `${ val }%`;
		grainAmount = val / 100;
		redraw();
	} );

	grainSizeInput.addEventListener( 'input', () => {
		const val = Number( grainSizeInput.value );
		grainSizeVal.textContent = `${ val }px`;
		grainSize = val;
		redraw();
	} );

	grainReseedBtn.addEventListener( 'click', () => {
		grainSeed = Math.floor( Math.random() * 9999 ) + 1;
		redraw();
	} );

	overlayBlendSelect.addEventListener( 'change', () => {
		overlayBlend = overlayBlendSelect.value;
		redraw();
	} );

	overlayOpacityInput.addEventListener( 'input', () => {
		const val = Number( overlayOpacityInput.value );
		overlayOpacityVal.textContent = `${ val }%`;
		overlayOpacity = val / 100;
		redraw();
	} );

	flipHBtn.addEventListener( 'click', () => {
		overlayFlipH = ! overlayFlipH;
		flipHBtn.setAttribute(
			'aria-pressed',
			overlayFlipH ? 'true' : 'false'
		);
		flipHBtn.classList.toggle( 'is-active', overlayFlipH );
		redraw();
	} );

	flipVBtn.addEventListener( 'click', () => {
		overlayFlipV = ! overlayFlipV;
		flipVBtn.setAttribute(
			'aria-pressed',
			overlayFlipV ? 'true' : 'false'
		);
		flipVBtn.classList.toggle( 'is-active', overlayFlipV );
		redraw();
	} );

	rotateBtns.forEach( ( btn ) => {
		btn.addEventListener( 'click', () => {
			overlayRotate = Number( btn.getAttribute( 'data-rotate' ) || '0' );
			rotateBtns.forEach( ( b ) => {
				const active = b === btn;
				b.classList.toggle( 'is-active', active );
				b.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			redraw();
		} );
	} );

	function selectLutTile( tileBtn, lutItem ) {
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
			redraw();
			return;
		}

		activeLutItem = lutItem;
		activeParsedLut = null;
		updateApplyButtonState();
		setStatus( i18n.renderingLut || '' );
		loadParsedLut( lutItem )
			.then( ( parsed ) => {
				if ( isClosed || activeLutItem !== lutItem ) {
					return;
				}
				activeParsedLut = parsed;
				setStatus( engine.usingCpu ? i18n.fallbackCpuNote || '' : '' );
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

	function selectOverlayTile( tileBtn, overlayItem ) {
		overlayGrid.querySelectorAll( '.laca-lut-tile' ).forEach( ( btn ) => {
			const selected = btn === tileBtn;
			btn.classList.toggle( 'is-selected', selected );
			btn.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
		} );

		confirmBox.hidden = true;
		setError( '' );

		if ( ! overlayItem ) {
			activeOverlayItem = null;
			activeOverlayImg = null;
			redraw();
			return;
		}

		activeOverlayItem = overlayItem;
		activeOverlayImg = null;
		if (
			overlayItem.blend_default &&
			Object.prototype.hasOwnProperty.call(
				blendModes,
				overlayItem.blend_default
			)
		) {
			overlayBlend = overlayItem.blend_default;
			overlayBlendSelect.value = overlayBlend;
		}
		updateApplyButtonState();
		setStatus( i18n.loadingOverlay || '' );

		loadOverlayImage( overlayItem )
			.then( ( ovImg ) => {
				if ( isClosed || activeOverlayItem !== overlayItem ) {
					return;
				}
				activeOverlayImg = ovImg;
				setStatus( engine.usingCpu ? i18n.fallbackCpuNote || '' : '' );
				redraw();
			} )
			.catch( ( err ) => {
				if ( isClosed ) {
					return;
				}
				activeOverlayImg = null;
				setStatus( '' );
				if ( err && err.code === 'CORS_TAINTED' ) {
					setError( i18n.corsError || 'CORS error', true );
				} else {
					setError(
						i18n.loadOverlayImgErr || 'Failed to load overlay'
					);
				}
				updateApplyButtonState();
			} );
	}

	resetBtn.addEventListener( 'click', () => {
		if ( isBusy ) {
			return;
		}
		confirmBox.hidden = true;
		setError( '' );

		// Reset LUT
		const noneLutBtn = lutGrid.querySelector( '[data-lut-id=""]' );
		if ( noneLutBtn ) {
			selectLutTile( noneLutBtn, null );
		} else {
			activeLutItem = null;
			activeParsedLut = null;
		}
		intensity = 1.0;
		intensityInput.value = '100';
		intensityVal.textContent = '100%';

		// Reset Grain
		grainAmount = 0.0;
		grainAmountInput.value = '0';
		grainAmountVal.textContent = '0%';
		grainSize = 1.5;
		grainSizeInput.value = '1.5';
		grainSizeVal.textContent = '1.5px';
		grainSeed = 1;

		// Reset Overlay
		const noneOvBtn = overlayGrid.querySelector( '[data-overlay-id=""]' );
		if ( noneOvBtn ) {
			selectOverlayTile( noneOvBtn, null );
		} else {
			activeOverlayItem = null;
			activeOverlayImg = null;
		}
		overlayBlend = 'screen';
		overlayBlendSelect.value = 'screen';
		overlayOpacity = 0.7;
		overlayOpacityInput.value = '70';
		overlayOpacityVal.textContent = '70%';
		overlayFlipH = false;
		overlayFlipV = false;
		flipHBtn.setAttribute( 'aria-pressed', 'false' );
		flipHBtn.classList.remove( 'is-active' );
		flipVBtn.setAttribute( 'aria-pressed', 'false' );
		flipVBtn.classList.remove( 'is-active' );
		overlayRotate = 0;
		rotateBtns.forEach( ( b ) => {
			const isZero = b.getAttribute( 'data-rotate' ) === '0';
			b.classList.toggle( 'is-active', isZero );
			b.setAttribute( 'aria-pressed', isZero ? 'true' : 'false' );
		} );

		// Reset split
		split = 0.0;
		splitInput.value = '0';

		redraw();
	} );

	applyBtn.addEventListener( 'click', () => {
		if ( ! hasAnyEffect() || isBusy ) {
			setError( i18n.selectEffectFirst || '' );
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
		if ( isBusy || ! hasAnyEffect() ) {
			return;
		}
		isBusy = true;
		confirmBox.hidden = true;
		setControlsDisabled( true );
		setError( '' );
		setStatus( i18n.applying || 'Applying…' );

		try {
			const blob = await engine.exportFullSizeBlob(
				activeParsedLut,
				intensity,
				mime,
				getCurrentEffects()
			);
			const extMap = {
				'image/png': 'png',
				'image/webp': 'webp',
				'image/jpeg': 'jpg',
			};
			const ext = extMap[ mime ] || 'jpg';
			const fd = new FormData();
			fd.append( 'file', blob, `lut-graded.${ ext }` );
			fd.append( 'lut_id', activeLutItem ? activeLutItem.id : 'none' );
			fd.append(
				'intensity',
				String( activeLutItem ? Math.round( intensity * 100 ) : 0 )
			);
			fd.append(
				'overlay_id',
				activeOverlayItem ? activeOverlayItem.id : ''
			);
			fd.append( 'overlay_blend', activeOverlayItem ? overlayBlend : '' );
			fd.append(
				'overlay_opacity',
				String(
					activeOverlayItem ? Math.round( overlayOpacity * 100 ) : 0
				)
			);
			fd.append( 'grain', String( Math.round( grainAmount * 100 ) ) );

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
			setControlsDisabled( false );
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

	function createLutTile( lutItem, isNone ) {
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
			selectLutTile( btn, isNone ? null : lutItem )
		);
		return { btn, thumbImg, lutItem, isNone, rendered: false };
	}

	function createOverlayTile( ovItem, isNone ) {
		const thumbBox = isNone
			? el(
					'span',
					{
						className:
							'laca-lut-tile__thumb laca-lut-tile__thumb--none',
					},
					[ '∅' ]
			  )
			: el( 'span', { className: 'laca-lut-tile__thumb' }, [
					el( 'img', {
						className: 'laca-lut-tile__img',
						src: ovItem.thumb_url || ovItem.url,
						alt: '',
						loading: 'lazy',
					} ),
			  ] );
		const label = el( 'span', {
			className: 'laca-lut-tile__name',
			text: isNone ? i18n.nonePreset || 'None' : ovItem.name,
		} );
		const btn = el(
			'button',
			{
				type: 'button',
				className: `laca-lut-tile${ isNone ? ' is-selected' : '' }`,
				role: 'option',
				'aria-selected': isNone ? 'true' : 'false',
				'data-overlay-id': isNone ? '' : ovItem.id,
			},
			[ thumbBox, label ]
		);
		btn.addEventListener( 'click', () =>
			selectOverlayTile( btn, isNone ? null : ovItem )
		);
		return btn;
	}

	// Initialization sequence: load image + LUT list + overlay list in parallel
	closeBtn.focus();
	setStatus( i18n.loadingImage || '' );

	Promise.all( [
		loadImageWithCors( url ),
		fetchLutList(),
		fetchOverlayList().catch( () => [] ),
	] )
		.then( async ( [ img, luts, overlays ] ) => {
			if ( isClosed ) {
				return;
			}
			engine.setImage( img );
			await redraw();
			setStatus( engine.usingCpu ? i18n.fallbackCpuNote || '' : '' );

			// Populate Overlay grid
			overlayGrid.appendChild( createOverlayTile( null, true ) );
			if ( overlays.length === 0 ) {
				overlayEmptyNote.hidden = false;
			} else {
				overlays.forEach( ( ov ) =>
					overlayGrid.appendChild( createOverlayTile( ov, false ) )
				);
			}

			// Populate LUT grid
			const tiles = [
				createLutTile( null, true ),
				...luts.map( ( item ) => createLutTile( item, false ) ),
			];
			tiles.forEach( ( t ) => lutGrid.appendChild( t.btn ) );

			const baseThumbUrl = await engine.renderThumbnailDataUrl( null );
			if ( ! isClosed && baseThumbUrl ) {
				tiles[ 0 ].thumbImg.src = baseThumbUrl;
				tiles[ 0 ].rendered = true;
			}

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
