( function () {
	const initMap = ( root ) => {
		if ( ! root || root.dataset.jmReady === '1' ) {
			return;
		}
		root.dataset.jmReady = '1';

		const dataScript = root.querySelector( '.journey-map__data' );
		if ( ! dataScript ) {
			return;
		}

		let payload = {};
		try {
			payload = JSON.parse( dataScript.textContent || '{}' );
		} catch ( e ) {
			return;
		}

		const mapWidth = Number( payload.mapWidth || 600 );
		const mapHeight = Number( payload.mapHeight || 715 );
		const maxPhotos = Math.max(
			1,
			Math.min( 6, Number( payload.calloutImages || 3 ) )
		);
		const i18n = payload.i18n || {};
		const placeholderUrl = payload.placeholderUrl || '';
		const statsByLevel = payload.stats || {};
		const dataByLevel = {
			new: payload.provinces || {},
			old: payload.provincesOld || {},
		};
		const chipsByLevel = {
			new: Array.isArray( payload.chipsNew ) ? payload.chipsNew : [],
			old: Array.isArray( payload.chipsOld ) ? payload.chipsOld : [],
		};
		const pinnedByLevel = {
			new: Array.isArray( payload.pinned ) ? payload.pinned : [],
			old: Array.isArray( payload.pinnedOld ) ? payload.pinnedOld : [],
		};
		const allBboxesByLevel = {
			new: Array.isArray( payload.allBboxesNew )
				? payload.allBboxesNew
				: [],
			old: Array.isArray( payload.allBboxesOld )
				? payload.allBboxesOld
				: [],
		};
		const pinnedMode = [ 'auto', 'on', 'off' ].includes(
			payload.pinnedMode
		)
			? payload.pinnedMode
			: 'auto';
		const showPinnedToggle = payload.showPinnedToggle !== false;
		const pinsFeatureUsable = ! (
			pinnedMode === 'off' && ! showPinnedToggle
		);
		const PINS_STORAGE_KEY = 'laca_jm_pins';

		const panel = root.querySelector( '[data-jm-panel]' );
		const chipsList = root.querySelector( '[data-jm-chips]' );
		const statEl = root.querySelector( '[data-jm-visited-stat]' );
		const pinsToggleBtn = root.querySelector( '[data-jm-pins-toggle]' );
		const pinsToggleLabel = root.querySelector(
			'[data-jm-pins-toggle-label]'
		);
		const tabBtns = Array.from( root.querySelectorAll( '[data-jm-tab]' ) );
		const tabPanels = Array.from(
			root.querySelectorAll( '[data-jm-tabpanel]' )
		);

		const mobileMq = window.matchMedia
			? window.matchMedia( '(max-width: 767px)' )
			: null;
		const desktopPinsMq = window.matchMedia
			? window.matchMedia( '(min-width: 992px)' )
			: null;
		const reducedMq = window.matchMedia
			? window.matchMedia( '(prefers-reduced-motion: reduce)' )
			: null;

		const isMobileLayout = () =>
			mobileMq ? mobileMq.matches : window.innerWidth < 768;
		const isDesktopPins = () =>
			desktopPinsMq ? desktopPinsMq.matches : window.innerWidth >= 992;
		const prefersReduced = () => !! ( reducedMq && reducedMq.matches );

		const readStoredPinsPref = () => {
			try {
				const v = window.localStorage.getItem( PINS_STORAGE_KEY );
				return v === '1' || v === '0' ? v : null;
			} catch ( e ) {
				return null;
			}
		};

		const writeStoredPinsPref = ( enabled ) => {
			try {
				window.localStorage.setItem(
					PINS_STORAGE_KEY,
					enabled ? '1' : '0'
				);
			} catch ( e ) {
				// Ignore storage quota/privacy restrictions
			}
		};

		const resolveInitialPinsEnabled = () => {
			if ( ! pinsFeatureUsable ) {
				return false;
			}
			if ( showPinnedToggle ) {
				const stored = readStoredPinsPref();
				if ( stored === '1' ) {
					return true;
				}
				if ( stored === '0' ) {
					return false;
				}
			}
			if ( pinnedMode === 'on' ) {
				return true;
			}
			if ( pinnedMode === 'off' ) {
				return false;
			}
			return isDesktopPins();
		};

		let pinsEnabled = resolveInitialPinsEnabled();
		const isDesktopPinsActive = () =>
			pinsFeatureUsable && pinsEnabled && isDesktopPins();

		const syncToggleButtonUi = () => {
			if ( ! pinsToggleBtn ) {
				return;
			}
			pinsToggleBtn.setAttribute(
				'aria-pressed',
				pinsEnabled ? 'true' : 'false'
			);
			pinsToggleBtn.classList.toggle( 'is-active', pinsEnabled );
			if ( pinsToggleLabel ) {
				pinsToggleLabel.textContent = pinsEnabled
					? i18n.hidePins || 'Ẩn ảnh'
					: i18n.showPins || 'Hiện ảnh';
			}
		};

		const slugRotation = ( slug, idx ) => {
			let h = 17;
			const str = `${ slug }-${ idx }`;
			for ( let i = 0; i < str.length; i++ ) {
				h = ( h * 31 + str.charCodeAt( i ) ) % 1000003;
			}
			const deg = ( h % 181 ) / 10 - 9;
			return Number( deg.toFixed( 1 ) );
		};

		let activeLevel = payload.defaultMap === 'old' ? 'old' : 'new';
		const controllers = {};

		const getChipButtons = () =>
			chipsList
				? Array.from( chipsList.querySelectorAll( '[data-jm-select]' ) )
				: [];

		const buildMobileCircleStrip = ( photos ) => {
			const list = Array.isArray( photos )
				? photos.slice( 0, maxPhotos )
				: [];
			if ( list.length === 0 ) {
				return null;
			}
			const strip = document.createElement( 'div' );
			strip.className = 'journey-map__panel-circles';
			list.forEach( ( ph ) => {
				const a = document.createElement( 'a' );
				a.className = `journey-map__panel-circle${
					ph.isPlaceholder ? ' is-placeholder' : ''
				}`;
				a.href = ph.postUrl || '#';
				a.setAttribute( 'aria-label', ph.postTitle || ph.alt || '' );
				const img = document.createElement( 'img' );
				img.loading = 'lazy';
				img.decoding = 'async';
				img.src = ph.url || placeholderUrl;
				if ( ph.srcset && ! ph.isPlaceholder ) {
					img.srcset = ph.srcset;
					img.sizes = '72px';
				}
				img.alt = ph.alt || ph.postTitle || '';
				a.appendChild( img );
				strip.appendChild( a );
			} );
			return strip;
		};

		const resetPanel = () => {
			if ( ! panel ) {
				return;
			}
			panel.innerHTML = '';
			const p = document.createElement( 'p' );
			p.className = 'ed-caption journey-map__panel-empty';
			p.textContent = i18n.emptyPanel || '';
			panel.appendChild( p );
		};

		const showPanel = ( slug, fallbackName, level ) => {
			if ( ! panel ) {
				return;
			}
			const provincesData = dataByLevel[ level ] || {};
			const info = provincesData[ slug ];
			const list = info && Array.isArray( info.posts ) ? info.posts : [];
			const name = ( info && info.name ) || fallbackName || slug;

			panel.innerHTML = '';

			const h = document.createElement( 'h3' );
			h.className = 'ed-h3 journey-map__panel-title';
			h.textContent = name;
			panel.appendChild( h );

			if ( info && Array.isArray( info.photos ) && info.photos.length ) {
				const strip = buildMobileCircleStrip( info.photos );
				if ( strip ) {
					panel.appendChild( strip );
				}
			}

			if ( list.length === 0 ) {
				const p = document.createElement( 'p' );
				p.className = 'ed-caption';
				p.textContent = i18n.noPosts || '';
				panel.appendChild( p );
			} else {
				const ul = document.createElement( 'ul' );
				ul.className = 'journey-map__post-list';
				list.forEach( ( item ) => {
					const li = document.createElement( 'li' );
					const a = document.createElement( 'a' );
					a.href = item.url || '#';
					a.className = 'journey-map__post-link';
					a.textContent = item.title || '';
					li.appendChild( a );
					if ( item.date ) {
						const meta = document.createElement( 'span' );
						meta.className = 'ed-meta';
						meta.textContent = item.date;
						li.appendChild( meta );
					}
					ul.appendChild( li );
				} );
				panel.appendChild( ul );
			}

			const ctrl = controllers[ level ];
			if ( ctrl ) {
				ctrl.syncSelectionClasses( slug );
			}
			getChipButtons().forEach( ( btn ) => {
				const active = btn.dataset.jmSelect === slug;
				btn.classList.toggle( 'is-selected', active );
				btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
		};

		// Shared initializer for any map panel (34-province default or 63-province lazy-mounted)
		const bindMapPanel = ( stage, provincesData, level ) => {
			if ( ! stage ) {
				return null;
			}

			// Mount SVG from <template> on first activation
			const tpl = stage.querySelector( 'template[data-jm-tpl]' );
			if ( tpl && tpl.content ) {
				const frag = tpl.content.cloneNode( true );
				const calloutEl = stage.querySelector( '[data-jm-callout]' );
				stage.insertBefore( frag, calloutEl || null );
				tpl.remove();
			}

			const svg = stage.querySelector( '.vn-map__svg' );
			const callout = stage.querySelector( '[data-jm-callout]' );
			const leaderPath = stage.querySelector( '[data-jm-leader]' );
			const leaderDot = stage.querySelector( '[data-jm-leader-dot]' );
			const calloutId =
				stage.dataset.calloutId || ( callout && callout.id ) || '';

			const visitedPaths = Array.from(
				stage.querySelectorAll(
					'.fills .prov.is-visited[data-province]'
				)
			);
			const tinyIsles = stage.querySelectorAll(
				'.tiny-isles .tiny-isle'
			);
			const labels = stage.querySelectorAll( '.vn-map__label' );

			let currentScale = 1.07;
			let pinsContainer = null;
			let stringsSvg = null;
			let mobileStrip = null;
			let resizeTimer = null;
			let omitLogged = false;

			const syncSvgScale = () => {
				if ( ! svg ) {
					return;
				}
				const rect = svg.getBoundingClientRect();
				if ( rect.height > 40 ) {
					currentScale = rect.height / mapHeight;
					svg.style.setProperty(
						'--jm-svg-scale',
						currentScale.toFixed( 4 )
					);
					if ( leaderDot ) {
						leaderDot.setAttribute(
							'r',
							( 3 / currentScale ).toFixed( 2 )
						);
					}
				}
			};
			syncSvgScale();

			const syncSelectionClasses = ( slug ) => {
				visitedPaths.forEach( ( el ) => {
					el.classList.toggle(
						'is-selected',
						slug !== '' && el.dataset.province === slug
					);
				} );
				tinyIsles.forEach( ( el ) => {
					el.classList.toggle(
						'is-selected',
						slug !== '' && el.dataset.province === slug
					);
				} );
				labels.forEach( ( el ) => {
					el.classList.toggle(
						'is-selected',
						slug !== '' && el.dataset.labelFor === slug
					);
				} );
			};

			const setHoverClasses = ( slug ) => {
				visitedPaths.forEach( ( el ) => {
					el.classList.toggle(
						'is-hovered',
						slug !== '' && el.dataset.province === slug
					);
				} );
			};

			const highlightPinSlug = ( slug ) => {
				setHoverClasses( slug );
				if ( pinsContainer ) {
					pinsContainer
						.querySelectorAll( '[data-jm-pin]' )
						.forEach( ( card ) => {
							card.classList.toggle(
								'is-active',
								slug !== '' && card.dataset.jmPin === slug
							);
						} );
				}
				if ( stringsSvg ) {
					stringsSvg
						.querySelectorAll( '[data-jm-string]' )
						.forEach( ( p ) => {
							p.classList.toggle(
								'is-active',
								slug !== '' && p.dataset.jmString === slug
							);
						} );
					stringsSvg
						.querySelectorAll( '[data-jm-string-dot]' )
						.forEach( ( c ) => {
							c.classList.toggle(
								'is-active',
								slug !== '' && c.dataset.jmStringDot === slug
							);
						} );
				}
			};

			const clearPinsDom = () => {
				if ( pinsContainer ) {
					pinsContainer.remove();
					pinsContainer = null;
				}
				if ( stringsSvg ) {
					stringsSvg.remove();
					stringsSvg = null;
				}
				if ( mobileStrip ) {
					mobileStrip.remove();
					mobileStrip = null;
				}
				stage.style.minHeight = '';
				stage.classList.remove( 'has-pinned-photos' );
			};

			const buildPolaroidCard = ( item, idx, isMobileCard ) => {
				const sizeKeys = [ 'm', 'l', 's', 'm', 's', 'l' ];
				const sizeKey = sizeKeys[ idx % sizeKeys.length ];
				const a = document.createElement( 'a' );
				a.className = isMobileCard
					? 'journey-map__pin journey-map__pin--mobile'
					: `journey-map__pin journey-map__pin--${ sizeKey }`;
				a.href = item.href || '#';
				a.dataset.jmPin = item.slug || '';
				a.dataset.pinCount = String( item.count || 1 );
				a.dataset.pinOrder = String( idx );
				a.setAttribute(
					'aria-label',
					item.title || item.alt || item.name || ''
				);

				if ( ! isMobileCard ) {
					const rot = slugRotation( item.slug || '', idx );
					a.dataset.pinRot = String( rot );
					a.style.setProperty( '--pin-rot', `${ rot }deg` );
					const tack = document.createElement( 'span' );
					tack.className = 'journey-map__pin-tack';
					tack.setAttribute( 'aria-hidden', 'true' );
					a.appendChild( tack );
				}

				const frame = document.createElement( 'span' );
				frame.className = 'journey-map__pin-frame';

				const img = document.createElement( 'img' );
				img.loading = 'lazy';
				img.decoding = 'async';
				img.width = 104;
				img.height = 130;
				img.src = item.url || placeholderUrl;
				if ( item.srcset ) {
					img.srcset = item.srcset;
					img.sizes = isMobileCard ? '112px' : '104px';
				}
				img.alt = item.alt || item.title || item.name || '';
				frame.appendChild( img );
				a.appendChild( frame );

				const label = document.createElement( 'span' );
				label.className = 'journey-map__pin-name';
				label.textContent = item.name || '';
				a.appendChild( label );

				if ( isMobileCard ) {
					a.addEventListener( 'click', ( ev ) => {
						if ( a.dataset.armed !== '1' ) {
							ev.preventDefault();
							if ( mobileStrip ) {
								mobileStrip
									.querySelectorAll( '[data-jm-pin]' )
									.forEach( ( other ) => {
										if ( other !== a ) {
											other.dataset.armed = '0';
											other.classList.remove(
												'is-armed'
											);
										}
									} );
							}
							a.dataset.armed = '1';
							a.classList.add( 'is-armed' );
							showPanel(
								item.slug || '',
								item.name || '',
								level
							);
						}
					} );
				} else {
					a.addEventListener( 'mouseenter', () =>
						highlightPinSlug( item.slug || '' )
					);
					a.addEventListener( 'mouseleave', () =>
						highlightPinSlug( '' )
					);
					a.addEventListener( 'focus', () =>
						highlightPinSlug( item.slug || '' )
					);
					a.addEventListener( 'blur', () => highlightPinSlug( '' ) );
				}

				return a;
			};

			const rectIntersects = ( a, b ) =>
				a.left < b.right &&
				a.right > b.left &&
				a.top < b.bottom &&
				a.bottom > b.top;

			const overlapArea = ( a, b ) => {
				const dx =
					Math.min( a.right, b.right ) - Math.max( a.left, b.left );
				const dy =
					Math.min( a.bottom, b.bottom ) - Math.max( a.top, b.top );
				return dx > 0 && dy > 0 ? dx * dy : 0;
			};

			const ccw = ( ax, ay, bx, by, cx, cy ) =>
				( cy - ay ) * ( bx - ax ) > ( by - ay ) * ( cx - ax );

			const segmentsIntersect = ( x1, y1, x2, y2, x3, y3, x4, y4 ) =>
				ccw( x1, y1, x3, y3, x4, y4 ) !==
					ccw( x2, y2, x3, y3, x4, y4 ) &&
				ccw( x1, y1, x2, y2, x3, y3 ) !== ccw( x1, y1, x2, y2, x4, y4 );

			const collectLabelRects = ( stageRect ) => {
				const out = [];
				stage
					.querySelectorAll( '.vn-map__label, .vn-map__archipelago' )
					.forEach( ( el ) => {
						const r = el.getBoundingClientRect();
						if ( r.width > 0.5 && r.height > 0.5 ) {
							out.push( {
								slug: el.dataset.labelFor || '',
								left: r.left - stageRect.left,
								top: r.top - stageRect.top,
								right: r.right - stageRect.left,
								bottom: r.bottom - stageRect.top,
							} );
						}
					} );
				return out;
			};

			// H3: Anchor dot never overlaps any province label (below label +6px, else above -6px, else outside leader start or radial fallback).
			const computeProvinceAnchor = (
				slug,
				info,
				svgRect,
				stageRect,
				labelRects
			) => {
				const scaleX = svgRect.width / mapWidth;
				const scaleY = svgRect.height / mapHeight;
				const svgOffX = svgRect.left - stageRect.left;
				const svgOffY = svgRect.top - stageRect.top;

				const pinX = Number( info.pinX || 300 );
				const pinY = Number( info.pinY || 350 );
				const baseAx = svgOffX + pinX * scaleX;
				const baseAy = svgOffY + pinY * scaleY;

				const dotHitsLabel = ( x, y ) => {
					const dotBox = {
						left: x - 5,
						top: y - 5,
						right: x + 5,
						bottom: y + 5,
					};
					return labelRects.some( ( lr ) =>
						rectIntersects( dotBox, lr )
					);
				};

				// 63-province outside label with leader line: anchor sits at the province end (x1, y1)
				const leaderLineEl = stage.querySelector(
					`[data-label-line-for="${ slug }"]`
				);
				if ( leaderLineEl ) {
					const lx1 = Number( leaderLineEl.getAttribute( 'x1' ) );
					const ly1 = Number( leaderLineEl.getAttribute( 'y1' ) );
					if ( ! Number.isNaN( lx1 ) && ! Number.isNaN( ly1 ) ) {
						const ox = svgOffX + lx1 * scaleX;
						const oy = svgOffY + ly1 * scaleY;
						if ( ! dotHitsLabel( ox, oy ) ) {
							return {
								ax: ox,
								ay: oy,
								svgX: lx1,
								svgY: ly1,
							};
						}
					}
				}

				const bb = Array.isArray( info.bbox )
					? info.bbox
					: [ pinX - 20, pinY - 20, pinX + 20, pinY + 20 ];
				const provRect = {
					left: svgOffX + Number( bb[ 0 ] ) * scaleX - 6,
					top: svgOffY + Number( bb[ 1 ] ) * scaleY - 6,
					right: svgOffX + Number( bb[ 2 ] ) * scaleX + 6,
					bottom: svgOffY + Number( bb[ 3 ] ) * scaleY + 6,
				};

				const ownLabel = labelRects.find( ( r ) => r.slug === slug );
				if ( ownLabel ) {
					const midX = ( ownLabel.left + ownLabel.right ) / 2;
					const midY = ( ownLabel.top + ownLabel.bottom ) / 2;
					const cands = [
						{ x: midX, y: ownLabel.bottom + 6, preferInProv: true },
						{ x: midX, y: ownLabel.top - 6, preferInProv: true },
						{
							x: midX,
							y: ownLabel.bottom + 6,
							preferInProv: false,
						},
						{ x: midX, y: ownLabel.top - 6, preferInProv: false },
						{ x: ownLabel.left - 7, y: midY, preferInProv: false },
						{ x: ownLabel.right + 7, y: midY, preferInProv: false },
					];
					for ( let i = 0; i < cands.length; i++ ) {
						const c = cands[ i ];
						if ( dotHitsLabel( c.x, c.y ) ) {
							continue;
						}
						if (
							c.preferInProv &&
							( c.x < provRect.left ||
								c.x > provRect.right ||
								c.y < provRect.top ||
								c.y > provRect.bottom )
						) {
							continue;
						}
						return {
							ax: c.x,
							ay: c.y,
							svgX: ( c.x - svgOffX ) / scaleX,
							svgY: ( c.y - svgOffY ) / scaleY,
						};
					}
				}

				// Radial fallback pushing away from any intersecting label
				if ( ! dotHitsLabel( baseAx, baseAy ) ) {
					return { ax: baseAx, ay: baseAy, svgX: pinX, svgY: pinY };
				}
				const dirs = [
					[ 0, 1 ],
					[ 0, -1 ],
					[ 1, 0 ],
					[ -1, 0 ],
					[ 1, 1 ],
					[ -1, 1 ],
					[ 1, -1 ],
					[ -1, -1 ],
				];
				for ( let dist = 8; dist <= 36; dist += 6 ) {
					for ( let d = 0; d < dirs.length; d++ ) {
						const tx = baseAx + dirs[ d ][ 0 ] * dist;
						const ty = baseAy + dirs[ d ][ 1 ] * dist;
						if ( ! dotHitsLabel( tx, ty ) ) {
							return {
								ax: tx,
								ay: ty,
								svgX: ( tx - svgOffX ) / scaleX,
								svgY: ( ty - svgOffY ) / scaleY,
							};
						}
					}
				}

				return { ax: baseAx, ay: baseAy, svgX: pinX, svgY: pinY };
			};

			const layoutDesktopPins = ( animateDraw ) => {
				if ( ! pinsContainer || ! stringsSvg || ! svg ) {
					return;
				}
				syncSvgScale();
				stage.style.minHeight = '';

				const cards = Array.from(
					pinsContainer.querySelectorAll( '[data-jm-pin]' )
				);
				if ( cards.length === 0 ) {
					return;
				}

				const svgRect = svg.getBoundingClientRect();
				const stageRect = stage.getBoundingClientRect();
				if ( svgRect.width < 20 || stageRect.width < 400 ) {
					return;
				}

				const scaleX = svgRect.width / mapWidth;
				const scaleY = svgRect.height / mapHeight;
				const svgOffX = svgRect.left - stageRect.left;
				const svgOffY = svgRect.top - stageRect.top;
				const stageW = stageRect.width;
				const stageH = stageRect.height;

				// 1. Build forbidden rects (inflated by 8px): all province bboxes + labels + archipelagos + tiny isles + toolbar
				const pad = 8;
				const labelRects = collectLabelRects( stageRect );
				const forbidden = [];

				const allBbs = allBboxesByLevel[ level ] || [];
				allBbs.forEach( ( bb ) => {
					forbidden.push( {
						left: svgOffX + Number( bb[ 0 ] ) * scaleX - pad,
						top: svgOffY + Number( bb[ 1 ] ) * scaleY - pad,
						right: svgOffX + Number( bb[ 2 ] ) * scaleX + pad,
						bottom: svgOffY + Number( bb[ 3 ] ) * scaleY + pad,
					} );
				} );

				labelRects.forEach( ( lr ) => {
					forbidden.push( {
						left: lr.left - pad,
						top: lr.top - pad,
						right: lr.right + pad,
						bottom: lr.bottom + pad,
					} );
				} );

				stage.querySelectorAll( '.tiny-isle' ).forEach( ( el ) => {
					const r = el.getBoundingClientRect();
					if ( r.width > 0 && r.height > 0 ) {
						forbidden.push( {
							left: r.left - stageRect.left - pad,
							top: r.top - stageRect.top - pad,
							right: r.right - stageRect.left + pad,
							bottom: r.bottom - stageRect.top + pad,
						} );
					}
				} );

				const toolbarEl = root.querySelector( '.journey-map__toolbar' );
				if ( toolbarEl ) {
					const tr = toolbarEl.getBoundingClientRect();
					if ( tr.bottom > stageRect.top ) {
						forbidden.push( {
							left: tr.left - stageRect.left - pad,
							top: tr.top - stageRect.top - pad,
							right: tr.right - stageRect.left + pad,
							bottom: tr.bottom - stageRect.top + pad,
						} );
					}
				}

				// 2. Sort cards by province post count DESC (higher-post provinces placed first)
				const entries = cards.map( ( card ) => {
					card.hidden = false;
					const slug = card.dataset.jmPin || '';
					const info = provincesData[ slug ] || {};
					const anchor = computeProvinceAnchor(
						slug,
						info,
						svgRect,
						stageRect,
						labelRects
					);
					const rotDeg = Number( card.dataset.pinRot || 0 );
					const rad = ( Math.abs( rotDeg ) * Math.PI ) / 180;
					const rawW = card.offsetWidth || 116;
					const rawH = card.offsetHeight || 166;
					const rotW = Math.ceil(
						rawW * Math.cos( rad ) + rawH * Math.sin( rad )
					);
					const rotH = Math.ceil(
						rawW * Math.sin( rad ) + rawH * Math.cos( rad )
					);
					return {
						card,
						slug,
						count: Number( card.dataset.pinCount || 1 ),
						order: Number( card.dataset.pinOrder || 0 ),
						rawW,
						rawH,
						rotW,
						rotH,
						rotPadX: Math.ceil( ( rotW - rawW ) / 2 ) + 2,
						rotPadY: Math.ceil( ( rotH - rawH ) / 2 ) + 2,
						ax: anchor.ax,
						ay: anchor.ay,
					};
				} );

				entries.sort(
					( a, b ) => b.count - a.count || a.order - b.order
				);

				// Zone classifier across 4 quadrants around the S-shape: top / left / right / bottom-sea
				const midMapX = svgOffX + 260 * scaleX;
				const topCutY = svgOffY + 180 * scaleY;
				const botCutY = svgOffY + 460 * scaleY;
				const getZone = ( cx, cy ) => {
					if ( cy < topCutY ) {
						return 'top';
					}
					if ( cy > botCutY ) {
						return 'bottom';
					}
					return cx < midMapX ? 'left' : 'right';
				};

				const placed = [];
				const placedStrings = [];
				const zoneCounts = { top: 0, left: 0, right: 0, bottom: 0 };
				const maxStrLen = stageW * 0.39;
				const step = 20;
				let omitted = 0;

				entries.forEach( ( entry ) => {
					let best = null;

					const minX = 4 + entry.rotPadX;
					const maxX = Math.floor(
						stageW - entry.rawW - 4 - entry.rotPadX
					);
					const minY = 4 + entry.rotPadY;
					const maxY = Math.floor(
						stageH - entry.rawH - 4 - entry.rotPadY
					);

					for ( let y = minY; y <= maxY; y += step ) {
						for ( let x = minX; x <= maxX; x += step ) {
							const tackX = x + entry.rawW / 2;
							const tackY = y + 5;
							const dist = Math.hypot(
								tackX - entry.ax,
								tackY - entry.ay
							);
							if ( dist > maxStrLen ) {
								continue;
							}

							const box = {
								left: x - entry.rotPadX,
								top: y - entry.rotPadY,
								right: x + entry.rawW + entry.rotPadX,
								bottom: y + entry.rawH + entry.rotPadY,
							};

							// Hard check 1: never intersect forbidden zones
							let hitsForbidden = false;
							for ( let f = 0; f < forbidden.length; f++ ) {
								if ( rectIntersects( box, forbidden[ f ] ) ) {
									hitsForbidden = true;
									break;
								}
							}
							if ( hitsForbidden ) {
								continue;
							}

							// Hard check 2: overlap with existing cards <= 12% of smaller area
							const areaSelf =
								( box.right - box.left ) *
								( box.bottom - box.top );
							let tooMuchOverlap = false;
							let overlapPenalty = 0;
							for ( let p = 0; p < placed.length; p++ ) {
								const oArea = overlapArea(
									box,
									placed[ p ].box
								);
								if ( oArea > 0 ) {
									const minArea = Math.min(
										areaSelf,
										placed[ p ].area
									);
									const ratio = oArea / minArea;
									if ( ratio > 0.12 ) {
										tooMuchOverlap = true;
										break;
									}
									overlapPenalty += ratio * 180;
								}
							}
							if ( tooMuchOverlap ) {
								continue;
							}

							// Soft cost: exact quadratic Bezier curve vs ALL labels (incl. own) + string crossings + zone spread
							const baseSag = Math.min(
								24,
								Math.max( 8, dist * 0.08 )
							);
							const sagOptions = [
								{ sag: baseSag, pen: 0 },
								{ sag: baseSag * 0.3, pen: 10 },
								{ sag: -baseSag * 0.55, pen: 24 },
							];
							let bestCurve = null;
							for ( let si = 0; si < sagOptions.length; si++ ) {
								const opt = sagOptions[ si ];
								const cx = ( tackX + entry.ax ) / 2;
								const cy = ( tackY + entry.ay ) / 2 + opt.sag;
								let hits = 0;
								for ( let l = 0; l < labelRects.length; l++ ) {
									const lr = labelRects[ l ];
									const lLeft = lr.left - 2;
									const lTop = lr.top - 2;
									const lRight = lr.right + 2;
									const lBottom = lr.bottom + 2;
									let hitThis = false;
									for ( let k = 1; k <= 15; k++ ) {
										const t = k / 16;
										const mt = 1 - t;
										const px =
											mt * mt * tackX +
											2 * mt * t * cx +
											t * t * entry.ax;
										const py =
											mt * mt * tackY +
											2 * mt * t * cy +
											t * t * entry.ay;
										if (
											px >= lLeft &&
											px <= lRight &&
											py >= lTop &&
											py <= lBottom
										) {
											hitThis = true;
											break;
										}
									}
									if ( hitThis ) {
										hits++;
									}
								}
								if (
									! bestCurve ||
									hits < bestCurve.hits ||
									( hits === bestCurve.hits &&
										opt.pen < bestCurve.pen )
								) {
									bestCurve = {
										cx,
										cy,
										hits,
										pen: opt.pen,
									};
									if ( hits === 0 && opt.pen === 0 ) {
										break;
									}
								}
							}
							const crossedLabels = bestCurve
								? bestCurve.hits
								: 0;

							let crossedStrings = 0;
							for ( let s = 0; s < placedStrings.length; s++ ) {
								const ps = placedStrings[ s ];
								if (
									segmentsIntersect(
										tackX,
										tackY,
										entry.ax,
										entry.ay,
										ps.x1,
										ps.y1,
										ps.x2,
										ps.y2
									)
								) {
									crossedStrings++;
								}
							}

							const zone = getZone(
								x + entry.rawW / 2,
								y + entry.rawH / 2
							);
							const cost =
								dist * 1.15 +
								crossedLabels * 22000 +
								crossedStrings * 3200 +
								zoneCounts[ zone ] * 240 +
								overlapPenalty +
								( bestCurve ? bestCurve.pen : 0 );

							if ( ! best || cost < best.cost ) {
								best = {
									x,
									y,
									tackX,
									tackY,
									cx: bestCurve.cx,
									cy: bestCurve.cy,
									box,
									area: areaSelf,
									zone,
									cost,
								};
							}
						}
					}

					if ( ! best ) {
						entry.card.hidden = true;
						omitted++;
						return;
					}

					entry.card.style.left = `${ best.x }px`;
					entry.card.style.top = `${ best.y }px`;
					entry.card.dataset.pinZone = best.zone;
					zoneCounts[ best.zone ]++;
					placed.push( {
						entry,
						x: best.x,
						y: best.y,
						tackX: best.tackX,
						tackY: best.tackY,
						cx: best.cx,
						cy: best.cy,
						box: best.box,
						area: best.area,
					} );
					placedStrings.push( {
						x1: best.tackX,
						y1: best.tackY,
						x2: entry.ax,
						y2: entry.ay,
					} );
				} );

				if ( omitted > 0 && ! omitLogged ) {
					omitLogged = true;
					// eslint-disable-next-line no-console
					console.debug(
						`[journey-map] omitted ${ omitted } pinned card(s) due to viewport space`
					);
				}

				// Rebuild SVG strings connecting each placed card's tack to its label-free anchor dot
				const svgNS = 'http://www.w3.org/2000/svg';
				stringsSvg.setAttribute(
					'viewBox',
					`0 0 ${ Math.round( stageW ) } ${ Math.ceil( stageH ) }`
				);
				stringsSvg.innerHTML = '';

				placed.forEach( ( item ) => {
					const sx = item.tackX;
					const sy = item.tackY;
					const ex = item.entry.ax;
					const ey = item.entry.ay;
					const cx = item.cx;
					const cy = item.cy;

					const path = document.createElementNS( svgNS, 'path' );
					path.setAttribute( 'class', 'journey-map__string' );
					path.setAttribute( 'data-jm-string', item.entry.slug );
					path.setAttribute(
						'd',
						`M${ sx.toFixed( 1 ) } ${ sy.toFixed(
							1
						) } Q${ cx.toFixed( 1 ) } ${ cy.toFixed(
							1
						) } ${ ex.toFixed( 1 ) } ${ ey.toFixed( 1 ) }`
					);
					stringsSvg.appendChild( path );

					if ( animateDraw && ! prefersReduced() ) {
						const len =
							typeof path.getTotalLength === 'function'
								? path.getTotalLength()
								: 240;
						path.style.strokeDasharray = `${ len }`;
						path.style.strokeDashoffset = `${ len }`;
						path.classList.add( 'is-animating' );
						path.getBoundingClientRect();
						path.style.strokeDashoffset = '0';
					}

					const dot = document.createElementNS( svgNS, 'circle' );
					dot.setAttribute( 'class', 'journey-map__string-dot' );
					dot.setAttribute( 'data-jm-string-dot', item.entry.slug );
					dot.setAttribute( 'cx', ex.toFixed( 1 ) );
					dot.setAttribute( 'cy', ey.toFixed( 1 ) );
					dot.setAttribute( 'r', '3' );
					stringsSvg.appendChild( dot );
				} );
			};

			const syncPinsState = ( animateDraw ) => {
				if ( ! pinsFeatureUsable ) {
					return;
				}
				const items = pinnedByLevel[ level ] || [];
				if ( ! pinsEnabled || items.length === 0 ) {
					clearPinsDom();
					return;
				}

				if ( isDesktopPins() ) {
					hideCalloutImmediate();
					if ( mobileStrip ) {
						mobileStrip.remove();
						mobileStrip = null;
					}
					if ( ! pinsContainer ) {
						pinsContainer = document.createElement( 'div' );
						pinsContainer.className = 'journey-map__pins';
						pinsContainer.setAttribute( 'role', 'region' );
						pinsContainer.setAttribute(
							'aria-label',
							i18n.pinsRegionLabel || 'Ảnh ghim quanh bản đồ'
						);
						items.forEach( ( item, idx ) => {
							pinsContainer.appendChild(
								buildPolaroidCard( item, idx, false )
							);
						} );
						// Insert BEFORE map SVG so Tab order is: toggle -> pinned photos -> provinces
						stage.insertBefore( pinsContainer, svg || null );
					}
					if ( ! stringsSvg ) {
						const svgNS = 'http://www.w3.org/2000/svg';
						stringsSvg = document.createElementNS( svgNS, 'svg' );
						stringsSvg.setAttribute(
							'class',
							'journey-map__strings'
						);
						stringsSvg.setAttribute( 'aria-hidden', 'true' );
						stage.appendChild( stringsSvg );
					}
					stage.classList.add( 'has-pinned-photos' );
					layoutDesktopPins( !! animateDraw );
				} else {
					// Mobile / tablet (< 992px): horizontal scroll-snap strip below stage, NO strings SVG
					if ( pinsContainer ) {
						pinsContainer.remove();
						pinsContainer = null;
					}
					if ( stringsSvg ) {
						stringsSvg.remove();
						stringsSvg = null;
					}
					stage.style.minHeight = '';
					stage.classList.remove( 'has-pinned-photos' );

					if ( ! mobileStrip ) {
						mobileStrip = document.createElement( 'div' );
						mobileStrip.className = 'journey-map__mobile-pins';
						mobileStrip.setAttribute( 'role', 'region' );
						mobileStrip.setAttribute(
							'aria-label',
							i18n.pinsRegionLabel || 'Ảnh ghim quanh bản đồ'
						);
						items.forEach( ( item, idx ) => {
							mobileStrip.appendChild(
								buildPolaroidCard( item, idx, true )
							);
						} );
						stage.insertAdjacentElement( 'afterend', mobileStrip );
					}
				}
			};

			const handleResize = () => {
				syncSvgScale();
				if ( isDesktopPinsActive() && pinsContainer && stringsSvg ) {
					if ( resizeTimer !== null ) {
						window.clearTimeout( resizeTimer );
					}
					resizeTimer = window.setTimeout( () => {
						resizeTimer = null;
						layoutDesktopPins( false );
					}, 150 );
				}
			};

			if ( typeof window.ResizeObserver === 'function' ) {
				const ro = new window.ResizeObserver( handleResize );
				if ( svg ) {
					ro.observe( svg );
				}
				ro.observe( stage );
			} else {
				window.addEventListener( 'resize', handleResize );
			}

			if ( document.fonts && document.fonts.ready ) {
				document.fonts.ready.then( () => {
					if (
						isDesktopPinsActive() &&
						pinsContainer &&
						stringsSvg
					) {
						layoutDesktopPins( false );
					}
				} );
			}

			const calloutCache = new Map();
			let hideTimer = null;
			let activeSlug = '';
			let activePathEl = null;
			let suppressNextFocus = false;

			const clearHideTimer = () => {
				if ( hideTimer !== null ) {
					window.clearTimeout( hideTimer );
					hideTimer = null;
				}
			};

			const hideCalloutImmediate = () => {
				clearHideTimer();
				if ( callout ) {
					callout.classList.remove( 'is-open' );
					callout.hidden = true;
				}
				if ( leaderPath ) {
					leaderPath.setAttribute( 'd', '' );
					leaderPath.classList.remove( 'is-drawn' );
					leaderPath.style.strokeDasharray = '';
					leaderPath.style.strokeDashoffset = '';
				}
				if ( leaderDot ) {
					leaderDot.setAttribute( 'hidden', '' );
				}
				if ( activePathEl ) {
					activePathEl.removeAttribute( 'aria-describedby' );
					activePathEl = null;
				}
				activeSlug = '';
				setHoverClasses( '' );
			};

			const scheduleHideCallout = () => {
				clearHideTimer();
				hideTimer = window.setTimeout( hideCalloutImmediate, 250 );
			};

			const createPhotoLink = (
				ph,
				sizeClass,
				sizesAttr,
				fallbackName
			) => {
				const a = document.createElement( 'a' );
				a.className = `journey-map__callout-item ${ sizeClass }${
					ph.isPlaceholder ? ' is-placeholder' : ''
				}`;
				a.href = ph.postUrl || '#';
				a.setAttribute(
					'aria-label',
					ph.postTitle || ph.alt || fallbackName
				);

				const img = document.createElement( 'img' );
				img.loading = 'lazy';
				img.decoding = 'async';
				img.src = ph.url || placeholderUrl;
				if ( ph.srcset && ! ph.isPlaceholder ) {
					img.srcset = ph.srcset;
					img.sizes = sizesAttr;
				}
				img.alt = ph.alt || ph.postTitle || fallbackName;
				a.appendChild( img );
				return a;
			};

			const getCalloutDom = ( slug ) => {
				if ( calloutCache.has( slug ) ) {
					return calloutCache.get( slug );
				}
				const info = provincesData[ slug ];
				if ( ! info ) {
					return null;
				}

				const photos = Array.isArray( info.photos )
					? info.photos.slice( 0, maxPhotos )
					: [];
				if ( photos.length === 0 ) {
					return null;
				}

				const count = photos.length;
				const fallbackName = info.name || slug;
				const cluster = document.createElement( 'div' );
				cluster.dataset.photoCount = String( count );

				if ( count === 1 ) {
					cluster.className =
						'journey-map__callout-cluster journey-map__callout-cluster--single';
					cluster.appendChild(
						createPhotoLink(
							photos[ 0 ],
							'journey-map__callout-item--single',
							'120px',
							fallbackName
						)
					);
				} else if ( count <= 3 ) {
					cluster.className =
						'journey-map__callout-cluster journey-map__callout-cluster--duo';
					cluster.appendChild(
						createPhotoLink(
							photos[ 0 ],
							'journey-map__callout-item--main',
							'104px',
							fallbackName
						)
					);
					const subs = document.createElement( 'div' );
					subs.className = 'journey-map__callout-subs';
					photos.slice( 1 ).forEach( ( sp ) => {
						subs.appendChild(
							createPhotoLink(
								sp,
								'journey-map__callout-item--sub',
								'64px',
								fallbackName
							)
						);
					} );
					cluster.appendChild( subs );
				} else {
					cluster.className =
						'journey-map__callout-cluster journey-map__callout-cluster--grid';
					photos.forEach( ( ph ) => {
						cluster.appendChild(
							createPhotoLink(
								ph,
								'journey-map__callout-item--grid',
								'72px',
								fallbackName
							)
						);
					} );
				}

				calloutCache.set( slug, cluster );
				return cluster;
			};

			const drawLeaderLine = ( pinX, pinY, endSvgX, endSvgY ) => {
				if ( ! leaderPath || ! leaderDot ) {
					return;
				}
				const d = `M${ pinX.toFixed( 1 ) } ${ pinY.toFixed(
					1
				) } L${ endSvgX.toFixed( 1 ) } ${ endSvgY.toFixed( 1 ) }`;

				leaderPath.setAttribute( 'd', d );
				leaderDot.setAttribute( 'cx', pinX.toFixed( 1 ) );
				leaderDot.setAttribute( 'cy', pinY.toFixed( 1 ) );
				leaderDot.setAttribute(
					'r',
					( 3 / currentScale ).toFixed( 2 )
				);
				leaderDot.removeAttribute( 'hidden' );

				if ( prefersReduced() ) {
					leaderPath.style.strokeDasharray = '';
					leaderPath.style.strokeDashoffset = '';
					leaderPath.classList.add( 'is-drawn' );
					return;
				}

				const len =
					typeof leaderPath.getTotalLength === 'function'
						? leaderPath.getTotalLength()
						: 60;
				leaderPath.classList.remove( 'is-drawn' );
				leaderPath.style.transition = 'none';
				leaderPath.style.strokeDasharray = `${ len }`;
				leaderPath.style.strokeDashoffset = `${ len }`;
				leaderPath.getBoundingClientRect();
				leaderPath.style.transition = '';
				leaderPath.classList.add( 'is-drawn' );
				leaderPath.style.strokeDashoffset = '0';
			};

			const positionAndDraw = ( slug, info ) => {
				if ( ! callout || ! svg ) {
					return;
				}
				syncSvgScale();

				const svgRect = svg.getBoundingClientRect();
				if ( svgRect.width < 20 || svgRect.height < 20 ) {
					return;
				}
				const stageRect = stage.getBoundingClientRect();

				const scaleX = svgRect.width / mapWidth;
				const scaleY = svgRect.height / mapHeight;
				const svgOffX = svgRect.left - stageRect.left;
				const svgOffY = svgRect.top - stageRect.top;

				const pinX = Number( info.pinX || 300 );
				const pinY = Number( info.pinY || 350 );
				const calloutLabelRects = collectLabelRects( stageRect );
				const safeAnchor = computeProvinceAnchor(
					slug,
					info,
					svgRect,
					stageRect,
					calloutLabelRects
				);
				const ax = safeAnchor.ax;
				const ay = safeAnchor.ay;

				// Exclusion box = hovered province mainland bbox unioned with its label bbox
				const bb = Array.isArray( info.bbox )
					? info.bbox
					: [ pinX - 20, pinY - 20, pinX + 20, pinY + 20 ];
				const pad = 6;
				let exLeft = svgOffX + Number( bb[ 0 ] ) * scaleX - pad;
				let exTop = svgOffY + Number( bb[ 1 ] ) * scaleY - pad;
				let exRight = svgOffX + Number( bb[ 2 ] ) * scaleX + pad;
				let exBottom = svgOffY + Number( bb[ 3 ] ) * scaleY + pad;

				const labelEl = stage.querySelector(
					`.vn-map__label[data-label-for="${ slug }"]`
				);
				if ( labelEl ) {
					const lr = labelEl.getBoundingClientRect();
					if ( lr.width > 0 && lr.height > 0 ) {
						exLeft = Math.min(
							exLeft,
							lr.left - stageRect.left - pad
						);
						exTop = Math.min( exTop, lr.top - stageRect.top - pad );
						exRight = Math.max(
							exRight,
							lr.right - stageRect.left + pad
						);
						exBottom = Math.max(
							exBottom,
							lr.bottom - stageRect.top + pad
						);
					}
				}

				// Measure popup size without flashing
				const prevVis = callout.style.visibility;
				callout.style.visibility = 'hidden';
				callout.hidden = false;
				const cw = callout.offsetWidth || 120;
				const ch = callout.offsetHeight || 120;
				callout.style.visibility = prevVis;

				const minLeft = Math.max( 0, 8 - stageRect.left );
				const maxRight = Math.min(
					stageRect.width,
					window.innerWidth - 8 - stageRect.left
				);
				const minTop = 4;
				const maxTop = Math.max( minTop, stageRect.height - ch - 4 );
				const leaderMin = 46;

				const candidateX = ( side ) =>
					side === 'left'
						? Math.min( ax - leaderMin - cw, exLeft - 8 - cw )
						: Math.max( ax + leaderMin, exRight + 8 );

				const preferred = info.side === 'left' ? 'left' : 'right';
				const opposite = preferred === 'left' ? 'right' : 'left';

				let chosenSide = preferred;
				let left = candidateX( preferred );

				if (
					( preferred === 'right' && left + cw > maxRight ) ||
					( preferred === 'left' && left < minLeft )
				) {
					const altLeft = candidateX( opposite );
					const altFits =
						altLeft >= minLeft && altLeft + cw <= maxRight;
					if ( altFits ) {
						chosenSide = opposite;
						left = altLeft;
					} else {
						left = Math.max(
							minLeft,
							Math.min( maxRight - cw, left )
						);
					}
				}

				let top = Math.max( minTop, Math.min( maxTop, ay - ch / 2 ) );

				const overlapsExcl =
					left < exRight &&
					left + cw > exLeft &&
					top < exBottom &&
					top + ch > exTop;
				if ( overlapsExcl ) {
					const belowTop = exBottom + 10;
					const aboveTop = exTop - ch - 10;
					if ( belowTop <= maxTop ) {
						top = belowTop;
					} else if ( aboveTop >= minTop ) {
						top = aboveTop;
					}
				}

				callout.classList.toggle(
					'journey-map__callout--left',
					chosenSide === 'left'
				);
				callout.classList.toggle(
					'journey-map__callout--right',
					chosenSide === 'right'
				);
				callout.style.left = `${ Math.round( left ) }px`;
				callout.style.top = `${ Math.round( top ) }px`;

				const edgeX = chosenSide === 'right' ? left + 2 : left + cw - 2;
				const edgeY = Math.max(
					top + 24,
					Math.min( top + ch - 24, ay )
				);
				const endSvgX = ( edgeX - svgOffX ) / scaleX;
				const endSvgY = ( edgeY - svgOffY ) / scaleY;

				drawLeaderLine(
					safeAnchor.svgX,
					safeAnchor.svgY,
					endSvgX,
					endSvgY
				);
			};

			const openCallout = ( slug, pathEl ) => {
				if ( isDesktopPinsActive() ) {
					highlightPinSlug( slug );
					return;
				}
				if ( ! callout || isMobileLayout() ) {
					return;
				}
				const info = provincesData[ slug ];
				if ( ! info ) {
					return;
				}

				clearHideTimer();

				const targetPath =
					pathEl ||
					stage.querySelector(
						`.fills .prov.is-visited[data-province="${ slug }"]`
					);
				if ( activePathEl && activePathEl !== targetPath ) {
					activePathEl.removeAttribute( 'aria-describedby' );
				}
				activePathEl = targetPath || null;
				if ( activePathEl && calloutId ) {
					activePathEl.setAttribute( 'aria-describedby', calloutId );
				}

				setHoverClasses( slug );

				if ( activeSlug === slug && ! callout.hidden ) {
					return;
				}
				activeSlug = slug;

				const clusterNode = getCalloutDom( slug );
				if ( ! clusterNode ) {
					return;
				}

				if ( callout.firstChild !== clusterNode ) {
					callout.innerHTML = '';
					callout.appendChild( clusterNode );
				}

				callout.classList.remove( 'is-open' );
				positionAndDraw( slug, info );

				if ( prefersReduced() ) {
					callout.classList.add( 'is-open' );
				} else {
					window.requestAnimationFrame( () => {
						callout.classList.add( 'is-open' );
					} );
				}
			};

			if ( callout ) {
				callout.addEventListener( 'mouseenter', clearHideTimer );
				callout.addEventListener( 'mouseleave', scheduleHideCallout );
				callout.addEventListener( 'focusin', clearHideTimer );
				callout.addEventListener( 'focusout', ( ev ) => {
					if (
						! callout.contains( ev.relatedTarget ) &&
						ev.relatedTarget !== activePathEl
					) {
						scheduleHideCallout();
					}
				} );
				callout.addEventListener( 'keydown', ( ev ) => {
					if ( ev.key === 'Escape' ) {
						ev.preventDefault();
						const back = activePathEl;
						hideCalloutImmediate();
						if ( back ) {
							suppressNextFocus = true;
							back.focus();
						}
						return;
					}
					if ( ev.key === 'Tab' ) {
						const links = Array.from(
							callout.querySelectorAll( 'a[href], button' )
						);
						if ( links.length === 0 ) {
							return;
						}
						const first = links[ 0 ];
						const last = links[ links.length - 1 ];
						const activeEl = callout.ownerDocument.activeElement;
						if ( ev.shiftKey && activeEl === first ) {
							if ( activePathEl ) {
								ev.preventDefault();
								activePathEl.focus();
							}
						} else if ( ! ev.shiftKey && activeEl === last ) {
							const curIdx = activePathEl
								? visitedPaths.indexOf( activePathEl )
								: -1;
							if (
								curIdx >= 0 &&
								curIdx + 1 < visitedPaths.length
							) {
								ev.preventDefault();
								visitedPaths[ curIdx + 1 ].focus();
							} else {
								hideCalloutImmediate();
							}
						}
					}
				} );
			}

			visitedPaths.forEach( ( el ) => {
				const slug = el.dataset.province || '';
				el.addEventListener( 'mouseenter', () =>
					openCallout( slug, el )
				);
				el.addEventListener( 'mouseleave', () => {
					if ( isDesktopPinsActive() ) {
						highlightPinSlug( '' );
						return;
					}
					scheduleHideCallout();
				} );
				el.addEventListener( 'focus', () => {
					if ( suppressNextFocus ) {
						suppressNextFocus = false;
						return;
					}
					openCallout( slug, el );
				} );
				el.addEventListener( 'blur', ( ev ) => {
					if ( isDesktopPinsActive() ) {
						highlightPinSlug( '' );
						return;
					}
					if ( callout && callout.contains( ev.relatedTarget ) ) {
						return;
					}
					scheduleHideCallout();
				} );
				el.addEventListener( 'click', () => {
					showPanel( slug, el.dataset.name || '', level );
				} );
				el.addEventListener( 'keydown', ( ev ) => {
					if ( ev.key === 'Enter' || ev.key === ' ' ) {
						ev.preventDefault();
						showPanel( slug, el.dataset.name || '', level );
					} else if ( ev.key === 'Escape' ) {
						ev.preventDefault();
						hideCalloutImmediate();
					} else if (
						ev.key === 'Tab' &&
						! ev.shiftKey &&
						callout &&
						! callout.hidden &&
						activeSlug === slug
					) {
						const firstLink = callout.querySelector( 'a[href]' );
						if ( firstLink ) {
							ev.preventDefault();
							firstLink.focus();
						}
					}
				} );
			} );

			return {
				openCallout,
				hideCalloutImmediate,
				scheduleHideCallout,
				syncSelectionClasses,
				syncSvgScale,
				syncPinsState,
				clearPinsDom,
				highlightPinSlug,
			};
		};

		const bindChipButton = ( btn, level ) => {
			const slug = btn.dataset.jmSelect || '';
			btn.addEventListener( 'mouseenter', () => {
				const ctrl = controllers[ level ];
				if ( ctrl ) {
					ctrl.openCallout( slug, null );
				}
			} );
			btn.addEventListener( 'mouseleave', () => {
				const ctrl = controllers[ level ];
				if ( ctrl ) {
					if ( isDesktopPinsActive() ) {
						ctrl.highlightPinSlug( '' );
					} else {
						ctrl.scheduleHideCallout();
					}
				}
			} );
			btn.addEventListener( 'click', () => {
				showPanel( slug, btn.dataset.name || '', level );
			} );
		};

		const renderChipsForLevel = ( level ) => {
			if ( ! chipsList ) {
				return;
			}
			const list = chipsByLevel[ level ] || [];
			chipsList.innerHTML = '';
			list.forEach( ( item ) => {
				const li = document.createElement( 'li' );
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'journey-map__prov-btn';
				btn.dataset.jmSelect = item.slug || '';
				btn.dataset.name = item.name || '';
				btn.setAttribute( 'aria-pressed', 'false' );

				const nameSpan = document.createElement( 'span' );
				nameSpan.textContent = item.name || '';
				btn.appendChild( nameSpan );

				const cntSpan = document.createElement( 'span' );
				cntSpan.className = 'ed-meta';
				cntSpan.textContent = String( item.count || 0 );
				btn.appendChild( cntSpan );

				bindChipButton( btn, level );
				li.appendChild( btn );
				chipsList.appendChild( li );
			} );
		};

		const ensureLevelController = ( level ) => {
			if ( controllers[ level ] ) {
				return controllers[ level ];
			}
			const stageEl = root.querySelector(
				`[data-jm-stage][data-jm-panel-level="${ level }"]`
			);
			if ( ! stageEl ) {
				return null;
			}
			controllers[ level ] = bindMapPanel(
				stageEl,
				dataByLevel[ level ] || {},
				level
			);
			return controllers[ level ];
		};

		// Initialize default visible map panel + initial SSR chip buttons + pinned mode
		syncToggleButtonUi();
		const initialCtrl = ensureLevelController( activeLevel );
		if ( initialCtrl && pinsEnabled ) {
			initialCtrl.syncPinsState( true );
		}
		getChipButtons().forEach( ( btn ) =>
			bindChipButton( btn, activeLevel )
		);

		if ( pinsToggleBtn && pinsFeatureUsable ) {
			pinsToggleBtn.addEventListener( 'click', () => {
				pinsEnabled = ! pinsEnabled;
				writeStoredPinsPref( pinsEnabled );
				syncToggleButtonUi();
				const ctrl = ensureLevelController( activeLevel );
				if ( ctrl ) {
					ctrl.syncPinsState( pinsEnabled );
				}
			} );
		}

		// Tab switching (ARIA + keyboard arrows/Home/End + lazy-mount secondary SVG)
		const switchTab = ( nextLevel, moveFocus ) => {
			const target = nextLevel === 'old' ? 'old' : 'new';
			if ( target === activeLevel ) {
				return;
			}

			const prevCtrl = controllers[ activeLevel ];
			if ( prevCtrl ) {
				prevCtrl.hideCalloutImmediate();
				prevCtrl.syncSelectionClasses( '' );
				prevCtrl.clearPinsDom();
			}

			activeLevel = target;

			tabBtns.forEach( ( btn ) => {
				const isSelected = btn.dataset.jmTab === target;
				btn.classList.toggle( 'is-active', isSelected );
				btn.setAttribute(
					'aria-selected',
					isSelected ? 'true' : 'false'
				);
				btn.setAttribute( 'tabindex', isSelected ? '0' : '-1' );
				if ( isSelected && moveFocus ) {
					btn.focus();
				}
			} );

			tabPanels.forEach( ( tp ) => {
				tp.hidden = tp.dataset.jmTabpanel !== target;
			} );

			const nextCtrl = ensureLevelController( target );
			if ( nextCtrl ) {
				nextCtrl.syncSvgScale();
				window.requestAnimationFrame( () => {
					nextCtrl.syncSvgScale();
					nextCtrl.syncPinsState( true );
				} );
			}

			if ( statEl && statsByLevel[ target ] ) {
				statEl.textContent = statsByLevel[ target ];
			}

			renderChipsForLevel( target );
			resetPanel();
		};

		if ( tabBtns.length > 1 ) {
			tabBtns.forEach( ( btn, idx ) => {
				btn.addEventListener( 'click', () => {
					switchTab( btn.dataset.jmTab || 'new', false );
				} );
				btn.addEventListener( 'keydown', ( ev ) => {
					let nextIdx = -1;
					if ( ev.key === 'ArrowRight' ) {
						nextIdx = ( idx + 1 ) % tabBtns.length;
					} else if ( ev.key === 'ArrowLeft' ) {
						nextIdx = ( idx - 1 + tabBtns.length ) % tabBtns.length;
					} else if ( ev.key === 'Home' ) {
						nextIdx = 0;
					} else if ( ev.key === 'End' ) {
						nextIdx = tabBtns.length - 1;
					}
					if ( nextIdx >= 0 ) {
						ev.preventDefault();
						switchTab(
							tabBtns[ nextIdx ].dataset.jmTab || 'new',
							true
						);
					}
				} );
			} );
		}

		if (
			desktopPinsMq &&
			typeof desktopPinsMq.addEventListener === 'function'
		) {
			desktopPinsMq.addEventListener( 'change', () => {
				if (
					pinsFeatureUsable &&
					pinnedMode === 'auto' &&
					( ! showPinnedToggle || readStoredPinsPref() === null )
				) {
					pinsEnabled = isDesktopPins();
					syncToggleButtonUi();
				}
				const ctrl = controllers[ activeLevel ];
				if ( ctrl ) {
					ctrl.syncSvgScale();
					ctrl.syncPinsState( false );
				}
			} );
		}

		if ( mobileMq && typeof mobileMq.addEventListener === 'function' ) {
			mobileMq.addEventListener( 'change', () => {
				Object.values( controllers ).forEach( ( ctrl ) => {
					if ( ctrl ) {
						ctrl.syncSvgScale();
						if ( isMobileLayout() ) {
							ctrl.hideCalloutImmediate();
						}
					}
				} );
			} );
		}
	};

	const boot = () => {
		document.querySelectorAll( '[data-journey-map]' ).forEach( initMap );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
