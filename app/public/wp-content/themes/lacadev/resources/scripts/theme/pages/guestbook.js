/**
 * Guestbook ("Sổ lưu bút") Live-Preview Composer, On-Demand Font Loader & Signature Pad (HUB-GUESTBOOK-45).
 *
 * - Runs only when `.ed-guestbook[data-gb-root]` is present.
 * - All user-facing copy comes from `data-*` attributes rendered by PHP gettext.
 * - Loads selected decorative display & handwriting fonts strictly on demand via `FontFace` (cached per session).
 * - Drawn signature records compact integer SVG path (`M x y L x y ...` in 300x100 space); zero image uploads.
 */

const PAPER_KEYS = [
	'torn',
	'notebook',
	'sticky',
	'card',
	'kraft',
	'grid',
	'aged',
	'stack',
	'ledger',
	'rose',
	'burlap',
	'oldgrid',
	'script',
	'postcard',
];
const ALIGN_KEYS = [ 'left', 'center', 'right' ];
const SIG_MODES = [ 'name', 'style', 'draw' ];
const SIG_STYLE_KEYS = [ 'sig-1', 'sig-2', 'sig-3' ];
const MAX_SIG_POINTS = 600;
const MAX_SIG_CHARS = 6000;
const loadedFonts = new Map();

/**
 * Load a whitelisted display font on demand via FontFace API (at most once per key).
 * Fonts already declared by PHP in `<style id="laca-guestbook-fonts">` resolve immediately without re-fetching.
 *
 * @param {Object} meta         Font metadata object `{ key, family, weight, stack, thin, url }`.
 * @param {Set}    preloadedSet Set of font slugs already declared via server-side `@font-face`.
 * @return {Promise<Object|null>} Resolves with `meta` once font is ready.
 */
function ensureFontLoaded( meta, preloadedSet ) {
	if ( ! meta || ! meta.key || ! meta.url ) {
		return Promise.resolve( meta || null );
	}
	if ( preloadedSet && preloadedSet.has( meta.key ) ) {
		return Promise.resolve( meta );
	}
	if ( ! window.FontFace ) {
		return Promise.resolve( meta );
	}
	if ( loadedFonts.has( meta.key ) ) {
		return loadedFonts.get( meta.key );
	}

	const face = new window.FontFace(
		meta.family,
		`url("${ meta.url }") format("woff2")`,
		{
			weight: String( meta.weight || 400 ),
			style: 'normal',
			display: 'swap',
		}
	);

	const promise = face
		.load()
		.then( ( loaded ) => {
			document.fonts.add( loaded );
			return meta;
		} )
		.catch( () => {
			loadedFonts.delete( meta.key );
			return null;
		} );

	loadedFonts.set( meta.key, promise );
	return promise;
}

/**
 * Build a safe DOM dateline inside `container` using PHP-provided format strings.
 * Never uses innerHTML on user-entered place text.
 *
 * @param {HTMLElement} container    Target paragraph element.
 * @param {string}      place        User-entered place (trimmed).
 * @param {string}      dateDisplay  Formatted d/m/Y date.
 * @param {string}      dateIso      Formatted Y-m-d date.
 * @param {string}      fmtWithPlace Format containing `%1$s` and `%2$s`.
 * @param {string}      fmtPlain     Format containing `%s`.
 */
function renderDateline(
	container,
	place,
	dateDisplay,
	dateIso,
	fmtWithPlace,
	fmtPlain
) {
	if ( ! container ) {
		return;
	}
	container.textContent = '';

	const timeEl = document.createElement( 'time' );
	timeEl.className = 'ed-gb-note__date';
	timeEl.setAttribute( 'datetime', dateIso );
	timeEl.textContent = dateDisplay;

	const token = '\u0000DATE\u0000';
	let formatted = '';
	if ( place !== '' ) {
		formatted = ( fmtWithPlace || '%1$s, ngày %2$s' )
			.replace( '%1$s', place )
			.replace( '%2$s', token );
	} else {
		formatted = ( fmtPlain || 'Ngày %s' ).replace( '%s', token );
	}

	const parts = formatted.split( token );
	if ( parts[ 0 ] ) {
		container.appendChild( document.createTextNode( parts[ 0 ] ) );
	}
	container.appendChild( timeEl );
	if ( parts[ 1 ] ) {
		container.appendChild( document.createTextNode( parts[ 1 ] ) );
	}
}

/**
 * Serialize drawn strokes (`Array<Array<{x:number,y:number}>>`) into a compact
 * integer SVG path string (`M x y L x y ...`) within 600 points and 6000 chars.
 *
 * @param {Array} strokes Recorded strokes.
 * @return {string} Validated SVG path string or empty string if < 2 points.
 */
function serializeStrokes( strokes ) {
	const parts = [];
	let totalPoints = 0;

	for ( let s = 0; s < strokes.length; s++ ) {
		const pts = strokes[ s ];
		if ( ! pts || pts.length < 2 ) {
			continue;
		}
		for ( let i = 0; i < pts.length; i++ ) {
			if ( totalPoints >= MAX_SIG_POINTS ) {
				break;
			}
			const cmd = i === 0 ? 'M' : 'L';
			const seg = `${ cmd } ${ pts[ i ].x } ${ pts[ i ].y }`;
			const nextLen =
				( parts.length > 0 ? parts.join( ' ' ).length + 1 : 0 ) +
				seg.length;
			if ( nextLen > MAX_SIG_CHARS ) {
				break;
			}
			parts.push( seg );
			totalPoints += 1;
		}
	}

	return totalPoints >= 2 ? parts.join( ' ' ) : '';
}

function bindGuestbookComposer( root ) {
	if ( ! root || root.dataset.gbBound === '1' ) {
		return;
	}
	root.dataset.gbBound = '1';

	const form = root.querySelector( '#commentform, form.comment-form' );
	const previewCard = root.querySelector( '[data-gb-preview]' );
	if ( ! form || ! previewCard ) {
		return;
	}

	const authorInput = form.querySelector( 'input[name="author"]' );
	const titleInput = form.querySelector( 'input[name="laca_gb_title"]' );
	const placeInput = form.querySelector( 'input[name="laca_gb_place"]' );
	const bodyInput = form.querySelector( 'textarea[name="comment"]' );
	const fontSelect = form.querySelector( 'select[name="laca_gb_font"]' );
	const handSelect = form.querySelector( 'select[name="laca_gb_hand"]' );
	const paperRadios = Array.from(
		form.querySelectorAll( 'input[name="laca_gb_paper"]' )
	);
	const alignRadios = Array.from(
		form.querySelectorAll( 'input[name="laca_gb_align"]' )
	);
	const sigModeRadios = Array.from(
		form.querySelectorAll( 'input[name="laca_gb_sig"]' )
	);
	const sigStyleRadios = Array.from(
		form.querySelectorAll( 'input[name="laca_gb_sig_style"]' )
	);

	const counterEl = form.querySelector( '[data-gb-counter]' );
	const fontHintEl = form.querySelector( '[data-gb-font-hint]' );
	const sigPanelStyle = form.querySelector( '[data-gb-sig-panel="style"]' );
	const sigPanelDraw = form.querySelector( '[data-gb-sig-panel="draw"]' );
	const sigSamples = Array.from(
		form.querySelectorAll( '[data-gb-sig-sample]' )
	);
	const sigPad = form.querySelector( '[data-gb-sig-pad]' );
	const sigCanvas = form.querySelector( '[data-gb-sig-canvas]' );
	const sigClearBtn = form.querySelector( '[data-gb-sig-clear]' );
	const sigPathInput = form.querySelector( '[data-gb-sig-path]' );

	const previewTitle = previewCard.querySelector( '[data-gb-preview-title]' );
	const previewBody = previewCard.querySelector( '[data-gb-preview-body]' );
	const previewDateline = previewCard.querySelector(
		'[data-gb-preview-dateline]'
	);
	const previewAuthorNameWrap = previewCard.querySelector(
		'[data-gb-preview-author-name]'
	);
	const previewAuthor = previewCard.querySelector(
		'[data-gb-preview-author]'
	);
	const previewSigStyled = previewCard.querySelector(
		'[data-gb-preview-sig-styled]'
	);
	const previewSigSvg = previewCard.querySelector(
		'[data-gb-preview-sig-svg]'
	);
	const previewSigPath = previewCard.querySelector(
		'[data-gb-preview-sig-path]'
	);
	const previewAuthorSub = previewCard.querySelector(
		'[data-gb-preview-author-sub]'
	);

	const placeholderBody = root.dataset.placeholderBody || '';
	const placeholderAuthor = root.dataset.placeholderAuthor || '';
	const hintLocked = root.dataset.fontHintLocked || '';
	const hintReady = root.dataset.fontHintReady || '';
	const todayDisplay = root.dataset.todayDisplay || '';
	const todayIso = root.dataset.todayIso || '';
	const dateFmtPlace = root.dataset.dateFmtPlace || '%1$s, ngày %2$s';
	const dateFmtPlain = root.dataset.dateFmtPlain || 'Ngày %s';
	const sigAriaFmt = root.dataset.sigAriaFmt || 'Chữ ký của %s';
	const defaultHand = root.dataset.defaultHand || 'vet-tay';

	const fontMap = new Map();
	try {
		const parsed = JSON.parse( root.dataset.fonts || '[]' );
		if ( Array.isArray( parsed ) ) {
			parsed.forEach( ( item ) => {
				if ( item && item.key && item.family && item.url ) {
					fontMap.set( item.key, item );
				}
			} );
		}
	} catch ( e ) {
		// Ignore malformed JSON
	}

	const preloadedSet = new Set();
	try {
		const pre = JSON.parse( root.dataset.preloadedFonts || '[]' );
		if ( Array.isArray( pre ) ) {
			pre.forEach( ( slug ) => {
				if ( typeof slug === 'string' && slug ) {
					preloadedSet.add( slug );
				}
			} );
		}
	} catch ( e ) {
		// Ignore malformed JSON
	}

	let sigStylesMap = {};
	try {
		const parsedSig = JSON.parse( root.dataset.sigStyles || '{}' );
		if ( parsedSig && typeof parsedSig === 'object' ) {
			sigStylesMap = parsedSig;
		}
	} catch ( e ) {
		sigStylesMap = {};
	}

	let activeFontRequest = '';
	let activeHandRequest = '';
	let activeSigFontsLoaded = false;

	const getDisplayAuthor = () => {
		const val = authorInput ? authorInput.value.trim() : '';
		return val || placeholderAuthor;
	};

	const clearTitleFont = () => {
		if ( ! previewTitle ) {
			return;
		}
		previewTitle.classList.remove( 'has-laca-font', 'has-laca-font--thin' );
		previewTitle.style.removeProperty( '--laca-font' );
		previewTitle.style.removeProperty( '--laca-font-weight' );
	};

	const applyTitleFont = ( fontKey ) => {
		if ( ! previewTitle ) {
			return;
		}
		const hasTitle = Boolean( titleInput && titleInput.value.trim() );
		if ( ! hasTitle || ! fontKey || ! fontMap.has( fontKey ) ) {
			activeFontRequest = '';
			clearTitleFont();
			return;
		}

		const meta = fontMap.get( fontKey );
		activeFontRequest = fontKey;

		ensureFontLoaded( meta, preloadedSet ).then( ( loaded ) => {
			if ( ! loaded || activeFontRequest !== fontKey ) {
				return;
			}
			previewTitle.style.setProperty( '--laca-font', loaded.stack );
			previewTitle.style.setProperty(
				'--laca-font-weight',
				String( loaded.weight || 400 )
			);
			previewTitle.classList.add( 'has-laca-font' );
			previewTitle.classList.toggle(
				'has-laca-font--thin',
				Boolean( loaded.thin )
			);
		} );
	};

	const applyHandFont = ( handKey ) => {
		const key = handKey || defaultHand;
		if ( key === 'print' || ! fontMap.has( key ) ) {
			activeHandRequest = 'print';
			previewCard.classList.remove( 'ed-gb-note--hand' );
			previewCard.style.removeProperty( '--gb-hand-font' );
			previewCard.style.removeProperty( '--gb-hand-weight' );
			return;
		}

		const meta = fontMap.get( key );
		activeHandRequest = key;

		ensureFontLoaded( meta, preloadedSet ).then( ( loaded ) => {
			if ( ! loaded || activeHandRequest !== key ) {
				return;
			}
			previewCard.style.setProperty( '--gb-hand-font', loaded.stack );
			previewCard.style.setProperty(
				'--gb-hand-weight',
				String( loaded.weight || 400 )
			);
			previewCard.classList.add( 'ed-gb-note--hand' );
		} );
	};

	const loadSigStyleFonts = () => {
		if ( activeSigFontsLoaded ) {
			return;
		}
		activeSigFontsLoaded = true;
		Object.values( sigStylesMap ).forEach( ( def ) => {
			if ( def && def.font && fontMap.has( def.font ) ) {
				ensureFontLoaded( fontMap.get( def.font ), preloadedSet );
			}
		} );
	};

	// --- Signature Pad (Pointer Events, 300x100 integer path, DPR-scaled) ---
	let strokes = [];
	let currentStroke = null;
	let activePointerId = null;
	let totalRecordedPoints = 0;

	const getCanvasInkAndPaper = () => {
		const cs = window.getComputedStyle( previewCard );
		const ink = cs.getPropertyValue( '--gb-ink' ).trim() || '#1d1b18';
		const paper = cs.getPropertyValue( '--gb-paper' ).trim() || '#fbf8f1';
		return { ink, paper };
	};

	const redrawCanvas = () => {
		if ( ! sigCanvas ) {
			return;
		}
		const dpr = Math.min( window.devicePixelRatio || 1, 2 );
		const targetW = Math.round( 300 * dpr );
		const targetH = Math.round( 100 * dpr );
		if ( sigCanvas.width !== targetW || sigCanvas.height !== targetH ) {
			sigCanvas.width = targetW;
			sigCanvas.height = targetH;
		}
		const ctx = sigCanvas.getContext( '2d' );
		if ( ! ctx ) {
			return;
		}

		const { ink, paper } = getCanvasInkAndPaper();
		if ( sigPad ) {
			sigPad.style.setProperty( '--gb-pad-bg', paper );
			sigPad.style.setProperty( '--gb-pad-ink', ink );
		}

		ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		ctx.clearRect( 0, 0, 300, 100 );
		ctx.strokeStyle = ink;
		ctx.lineWidth = 2.2;
		ctx.lineCap = 'round';
		ctx.lineJoin = 'round';

		for ( let s = 0; s < strokes.length; s++ ) {
			const pts = strokes[ s ];
			if ( pts.length < 2 ) {
				continue;
			}
			ctx.beginPath();
			ctx.moveTo( pts[ 0 ].x, pts[ 0 ].y );
			for ( let i = 1; i < pts.length; i++ ) {
				ctx.lineTo( pts[ i ].x, pts[ i ].y );
			}
			ctx.stroke();
		}
	};

	const getActiveSigMode = () => {
		const checked = sigModeRadios.find( ( r ) => r.checked );
		return checked && SIG_MODES.includes( checked.value )
			? checked.value
			: 'name';
	};

	const getActiveSigStyle = () => {
		const checked = sigStyleRadios.find( ( r ) => r.checked );
		return checked && SIG_STYLE_KEYS.includes( checked.value )
			? checked.value
			: 'sig-1';
	};

	const syncSignaturePreview = () => {
		const mode = getActiveSigMode();
		const name = getDisplayAuthor();
		const pathStr = serializeStrokes( strokes );

		if ( sigPathInput ) {
			sigPathInput.value = mode === 'draw' ? pathStr : '';
		}

		if ( sigPanelStyle ) {
			sigPanelStyle.hidden = mode !== 'style';
		}
		if ( sigPanelDraw ) {
			sigPanelDraw.hidden = mode !== 'draw';
		}

		if ( mode === 'style' ) {
			loadSigStyleFonts();
		} else if ( mode === 'draw' ) {
			redrawCanvas();
		}

		sigSamples.forEach( ( el ) => {
			el.textContent = name;
		} );

		if ( previewAuthor ) {
			previewAuthor.textContent = name;
		}
		if ( previewAuthorSub ) {
			previewAuthorSub.textContent = name;
		}

		const showDraw = mode === 'draw' && pathStr !== '';
		const showStyle = mode === 'style';
		const showName = ! showDraw && ! showStyle;

		if ( previewAuthorNameWrap ) {
			previewAuthorNameWrap.hidden = ! showName;
		}

		if ( previewSigStyled ) {
			previewSigStyled.hidden = ! showStyle;
			if ( showStyle ) {
				const stKey = getActiveSigStyle();
				const def = sigStylesMap[ stKey ] || {};
				SIG_STYLE_KEYS.forEach( ( k ) => {
					previewSigStyled.classList.toggle(
						`ed-gb-sig-styled--${ k }`,
						k === stKey
					);
				} );
				if ( def.stack ) {
					previewSigStyled.style.setProperty(
						'--gb-sig-font',
						def.stack
					);
				}
				if ( def.weight ) {
					previewSigStyled.style.setProperty(
						'--gb-sig-weight',
						String( def.weight )
					);
				}
				previewSigStyled.textContent = name;
			}
		}

		if ( previewSigSvg && previewSigPath ) {
			if ( showDraw ) {
				previewSigSvg.removeAttribute( 'hidden' );
				previewSigPath.setAttribute( 'd', pathStr );
				previewSigSvg.setAttribute(
					'aria-label',
					sigAriaFmt.replace( '%s', name )
				);
			} else {
				previewSigSvg.setAttribute( 'hidden', '' );
			}
		}

		if ( previewAuthorSub ) {
			previewAuthorSub.hidden = ! showDraw;
		}
	};

	const toCanvasPoint = ( clientX, clientY ) => {
		const rect = sigCanvas.getBoundingClientRect();
		if ( rect.width <= 0 || rect.height <= 0 ) {
			return null;
		}
		const rx = ( ( clientX - rect.left ) / rect.width ) * 300;
		const ry = ( ( clientY - rect.top ) / rect.height ) * 100;
		return {
			x: Math.max( 0, Math.min( 300, Math.round( rx ) ) ),
			y: Math.max( 0, Math.min( 100, Math.round( ry ) ) ),
		};
	};

	if ( sigCanvas ) {
		const startStroke = ( clientX, clientY ) => {
			if ( totalRecordedPoints >= MAX_SIG_POINTS ) {
				return;
			}
			const pt = toCanvasPoint( clientX, clientY );
			if ( ! pt ) {
				return;
			}
			currentStroke = [ pt ];
			strokes.push( currentStroke );
			totalRecordedPoints += 1;
		};

		const extendStroke = ( clientX, clientY ) => {
			if ( ! currentStroke || totalRecordedPoints >= MAX_SIG_POINTS ) {
				return;
			}
			const pt = toCanvasPoint( clientX, clientY );
			if ( ! pt ) {
				return;
			}
			const prev = currentStroke[ currentStroke.length - 1 ];
			const dx = pt.x - prev.x;
			const dy = pt.y - prev.y;
			if ( Math.hypot( dx, dy ) < 2 ) {
				return;
			}
			currentStroke.push( pt );
			totalRecordedPoints += 1;
			redrawCanvas();
			syncSignaturePreview();
		};

		const finishStroke = () => {
			if ( currentStroke && currentStroke.length < 2 ) {
				strokes.pop();
				totalRecordedPoints = Math.max( 0, totalRecordedPoints - 1 );
			}
			currentStroke = null;
			activePointerId = null;
			redrawCanvas();
			syncSignaturePreview();
		};

		sigCanvas.addEventListener( 'pointerdown', ( e ) => {
			if (
				e.button !== undefined &&
				e.button !== 0 &&
				e.pointerType === 'mouse'
			) {
				return;
			}
			e.preventDefault();
			activePointerId = e.pointerId;
			if ( sigCanvas.setPointerCapture ) {
				try {
					sigCanvas.setPointerCapture( e.pointerId );
				} catch ( err ) {
					// Synthetic events may lack active pointer capture
				}
			}
			startStroke( e.clientX, e.clientY );
		} );

		sigCanvas.addEventListener( 'pointermove', ( e ) => {
			if ( activePointerId === null || e.pointerId !== activePointerId ) {
				return;
			}
			e.preventDefault();
			extendStroke( e.clientX, e.clientY );
		} );

		sigCanvas.addEventListener( 'pointerup', ( e ) => {
			if ( activePointerId === null || e.pointerId !== activePointerId ) {
				return;
			}
			e.preventDefault();
			finishStroke();
		} );

		sigCanvas.addEventListener( 'pointercancel', () => {
			if ( activePointerId !== null ) {
				finishStroke();
			}
		} );

		// Prevent scroll on touch devices even when touchstart fires ahead of pointer events
		sigCanvas.addEventListener(
			'touchstart',
			( e ) => {
				e.preventDefault();
			},
			{ passive: false }
		);
		sigCanvas.addEventListener(
			'touchmove',
			( e ) => {
				e.preventDefault();
			},
			{ passive: false }
		);
	}

	if ( sigClearBtn ) {
		sigClearBtn.addEventListener( 'click', () => {
			strokes = [];
			currentStroke = null;
			activePointerId = null;
			totalRecordedPoints = 0;
			redrawCanvas();
			syncSignaturePreview();
		} );
	}

	const syncPaper = () => {
		const checked = paperRadios.find( ( r ) => r.checked );
		const key =
			checked && PAPER_KEYS.includes( checked.value )
				? checked.value
				: 'card';
		PAPER_KEYS.forEach( ( k ) => {
			previewCard.classList.toggle( `ed-gb-note--${ k }`, k === key );
		} );
		if ( getActiveSigMode() === 'draw' ) {
			redrawCanvas();
		}
	};

	const syncAlign = () => {
		const checked = alignRadios.find( ( r ) => r.checked );
		const key =
			checked && ALIGN_KEYS.includes( checked.value )
				? checked.value
				: 'left';
		ALIGN_KEYS.forEach( ( k ) => {
			previewCard.classList.toggle(
				`ed-gb-note--align-${ k }`,
				k === key
			);
		} );
	};

	const syncPlace = () => {
		const place = placeInput ? placeInput.value.trim() : '';
		renderDateline(
			previewDateline,
			place,
			todayDisplay,
			todayIso,
			dateFmtPlace,
			dateFmtPlain
		);
	};

	const syncAuthor = () => {
		syncSignaturePreview();
	};

	const syncTitleAndFontLock = () => {
		const raw = titleInput ? titleInput.value.trim() : '';
		const hasTitle = raw !== '';

		if ( previewTitle ) {
			previewTitle.textContent = raw;
			previewTitle.hidden = ! hasTitle;
		}

		if ( fontSelect ) {
			fontSelect.disabled = ! hasTitle;
		}
		if ( fontHintEl ) {
			fontHintEl.textContent = hasTitle ? hintReady : hintLocked;
		}

		if ( hasTitle && fontSelect && fontSelect.value ) {
			applyTitleFont( fontSelect.value );
		} else {
			clearTitleFont();
		}
	};

	const syncBodyAndCounter = () => {
		if ( ! bodyInput ) {
			return;
		}
		const val = bodyInput.value;
		const len = Array.from( val ).length;

		if ( counterEl ) {
			counterEl.textContent = `${ len }/280`;
			counterEl.classList.toggle( 'is-warn', len > 260 );
		}

		if ( previewBody ) {
			const trimmed = val.trim();
			previewBody.textContent = trimmed || placeholderBody;
			previewBody.classList.toggle( 'is-placeholder', trimmed === '' );
		}
	};

	if ( authorInput ) {
		authorInput.addEventListener( 'input', syncAuthor );
	}
	if ( titleInput ) {
		titleInput.addEventListener( 'input', syncTitleAndFontLock );
	}
	if ( placeInput ) {
		placeInput.addEventListener( 'input', syncPlace );
	}
	if ( bodyInput ) {
		bodyInput.addEventListener( 'input', syncBodyAndCounter );
	}
	paperRadios.forEach( ( r ) => r.addEventListener( 'change', syncPaper ) );
	alignRadios.forEach( ( r ) => r.addEventListener( 'change', syncAlign ) );
	sigModeRadios.forEach( ( r ) =>
		r.addEventListener( 'change', syncSignaturePreview )
	);
	sigStyleRadios.forEach( ( r ) =>
		r.addEventListener( 'change', syncSignaturePreview )
	);
	if ( fontSelect ) {
		fontSelect.addEventListener( 'change', () => {
			applyTitleFont( fontSelect.value );
		} );
	}
	if ( handSelect ) {
		handSelect.addEventListener( 'change', () => {
			applyHandFont( handSelect.value );
		} );
	}

	// Keep drawn canvas colors synced when user toggles dark/light mode
	if ( window.MutationObserver ) {
		const themeObserver = new window.MutationObserver( () => {
			if ( getActiveSigMode() === 'draw' ) {
				redrawCanvas();
			}
		} );
		themeObserver.observe( document.documentElement, {
			attributes: true,
			attributeFilter: [ 'data-theme' ],
		} );
	}

	syncPaper();
	syncAlign();
	syncPlace();
	syncTitleAndFontLock();
	syncBodyAndCounter();
	if ( handSelect ) {
		applyHandFont( handSelect.value );
	}
	syncSignaturePreview();
}

export function initGuestbookComposer( root = document ) {
	if ( ! root ) {
		return;
	}
	const containers = root.querySelectorAll( '[data-gb-root]' );
	containers.forEach( bindGuestbookComposer );
}
