( function () {
	const initStrip = ( wrap ) => {
		if ( ! wrap || wrap.dataset.paStripReady === '1' ) {
			return;
		}
		wrap.dataset.paStripReady = '1';

		const track = wrap.querySelector( '[data-pa-strip-track]' );
		if ( ! track ) {
			return;
		}
		const prevBtn = wrap.querySelector( '[data-pa-prev]' );
		const nextBtn = wrap.querySelector( '[data-pa-next]' );

		const reduced = () =>
			window.matchMedia &&
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		const syncButtons = () => {
			const maxScroll = Math.max(
				0,
				track.scrollWidth - track.clientWidth - 2
			);
			if ( prevBtn ) {
				prevBtn.disabled = track.scrollLeft <= 2;
			}
			if ( nextBtn ) {
				nextBtn.disabled = track.scrollLeft >= maxScroll;
			}
		};

		const scrollByStep = ( dir ) => {
			const step = Math.max(
				240,
				Math.round( track.clientWidth * 0.72 )
			);
			track.scrollBy( {
				left: dir * step,
				behavior: reduced() ? 'instant' : 'smooth',
			} );
		};

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', () => scrollByStep( -1 ) );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', () => scrollByStep( 1 ) );
		}

		track.addEventListener( 'scroll', syncButtons, { passive: true } );
		window.addEventListener( 'resize', syncButtons );
		syncButtons();
	};

	const initBigword = ( layoutEl ) => {
		if ( ! layoutEl || layoutEl.dataset.paBigwordReady === '1' ) {
			return;
		}
		layoutEl.dataset.paBigwordReady = '1';

		const grid = layoutEl.querySelector(
			'.block-photo-album__bigword-grid'
		);
		const col = layoutEl.querySelector( '.block-photo-album__bigword-col' );
		const title = layoutEl.querySelector(
			'.block-photo-album__bigword-title'
		);
		if ( ! grid || ! col || ! title ) {
			return;
		}

		let timer = 0;

		const measure = () => {
			const gridRect = grid.getBoundingClientRect();
			const colRect = col.getBoundingClientRect();
			const gridH = Math.round( gridRect.height );
			const colW = Math.round( colRect.width );
			if ( gridH <= 0 || colW <= 0 ) {
				return;
			}

			layoutEl.style.setProperty( '--grid-h', `${ gridH }px` );
			layoutEl.style.setProperty( '--bw-col-w', `${ colW }px` );

			// Clear previous fitted override so CSS baseline recalculates cleanly.
			title.style.fontSize = '';

			const cs = window.getComputedStyle( title );
			if (
				! cs.writingMode ||
				! cs.writingMode.startsWith( 'vertical' )
			) {
				return;
			}

			// Measure actual rendered vertical text box and shrink proportionally if it exceeds grid or column.
			const maxH = gridH - 2;
			const maxW = colW - 2;
			for ( let pass = 0; pass < 2; pass++ ) {
				const rect = title.getBoundingClientRect();
				if ( rect.height <= maxH && rect.width <= maxW ) {
					break;
				}
				const curPx = parseFloat(
					window.getComputedStyle( title ).fontSize
				);
				if ( ! curPx || curPx <= 16 ) {
					break;
				}
				const ratioH = rect.height > maxH ? maxH / rect.height : 1;
				const ratioW = rect.width > maxW ? maxW / rect.width : 1;
				const nextPx = Math.max(
					16,
					Math.floor( curPx * Math.min( ratioH, ratioW ) * 0.98 )
				);
				if ( nextPx >= curPx ) {
					break;
				}
				title.style.fontSize = `${ nextPx }px`;
			}
		};

		const schedule = () => {
			if ( timer ) {
				window.clearTimeout( timer );
			}
			timer = window.setTimeout( () => {
				timer = 0;
				measure();
			}, 60 );
		};

		if ( typeof window.ResizeObserver === 'function' ) {
			const ro = new window.ResizeObserver( schedule );
			ro.observe( grid );
			ro.observe( layoutEl );
		} else {
			window.addEventListener( 'resize', schedule );
		}

		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( measure ).catch( () => {} );
		}

		measure();
	};

	const boot = () => {
		document
			.querySelectorAll( '[data-pa-strip-wrap]' )
			.forEach( initStrip );
		document.querySelectorAll( '[data-pa-bigword]' ).forEach( initBigword );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	document.addEventListener( 'laca:navigated', boot );
} )();
