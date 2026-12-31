( function () {
	const num = ( v, fallback ) => {
		if ( v === undefined || v === null || v === '' ) {
			return fallback;
		}
		const parsed = Number( v );
		return Number.isNaN( parsed ) ? fallback : parsed;
	};

	const initQuoteCalc = ( root ) => {
		if ( ! root || root.dataset.qcReady === '1' ) {
			return;
		}
		root.dataset.qcReady = '1';

		let config = {};
		let i18n = {};
		try {
			config = JSON.parse( root.dataset.config || '{}' );
			i18n = JSON.parse( root.dataset.i18n || '{}' );
		} catch ( e ) {
			return;
		}

		const ajaxUrl = root.dataset.ajaxUrl || '';
		const nonceUrl = root.dataset.nonceUrl || '';
		let nonce = root.dataset.nonce || '';

		const projectBtns = root.querySelectorAll( '[data-qc-project]' );
		const featureBtns = root.querySelectorAll( '[data-qc-feature]' );
		const toggleBtns = root.querySelectorAll( '[data-qc-toggle]' );
		const pagesRange = root.querySelector( '[data-qc-pages]' );
		const pagesOut = root.querySelector( '[data-qc-pages-out]' );
		const totalEl = root.querySelector( '[data-qc-total]' );
		const breakdownEl = root.querySelector( '[data-qc-breakdown]' );
		const form = root.querySelector( '[data-qc-form]' );
		const submitBtn = root.querySelector( '[data-qc-submit]' );
		const msgEl = root.querySelector( '[data-qc-msg]' );

		const projectTypes = Array.isArray( config.projectTypes )
			? config.projectTypes
			: [];
		const features = Array.isArray( config.features )
			? config.features
			: [];

		const state = {
			projectKey: projectTypes[ 0 ] ? projectTypes[ 0 ].key : '',
			extraPages: 0,
			features: new Set(),
			multilingual: false,
			branding: false,
			rush: false,
		};

		const fmt = ( n ) => {
			const rounded = Math.round( n * 100 ) / 100;
			return String( rounded );
		};

		const formatAmount = ( minVal, maxVal, unitText, plus, isOpen ) => {
			const a = fmt( minVal );
			const prefix = plus ? '+' : '';
			if ( isOpen ) {
				const inner = `${ a } ${ unitText }`.trim();
				const fromStr = ( i18n.fromAmount || 'từ %s' ).replace(
					'%s',
					inner
				);
				return `${ prefix }${ fromStr }`;
			}
			const b = fmt( maxVal );
			if ( a === '0' && b === '0' ) {
				return '';
			}
			const body = a === b ? a : `${ a }–${ b }`;
			return `${ prefix }${ body } ${ unitText }`.trim();
		};

		const formatRange = ( min, max, unit, isOpen ) => {
			const minStr = fmt( min );
			if ( isOpen ) {
				const fromTpl =
					unit === 'month'
						? i18n.rangeMonthFrom || '%s'
						: i18n.rangeProjectFrom || '%s';
				return fromTpl.replace( '%s', minStr );
			}
			const maxStr = fmt( max );
			if ( minStr === maxStr ) {
				const singleTpl =
					unit === 'month'
						? i18n.rangeMonthSingle || '%s'
						: i18n.rangeProjectSingle || '%s';
				return singleTpl.replace( '%s', minStr );
			}
			const tpl =
				unit === 'month'
					? i18n.rangeMonth || '%1$s – %2$s'
					: i18n.rangeProject || '%1$s – %2$s';
			return tpl.replace( '%1$s', minStr ).replace( '%2$s', maxStr );
		};

		const compute = () => {
			const pt =
				projectTypes.find( ( p ) => p.key === state.projectKey ) ||
				projectTypes[ 0 ];
			if ( ! pt ) {
				return {
					min: 0,
					max: 0,
					unit: 'project',
					open: false,
					lines: [],
					projectLabel: '',
				};
			}

			let min = num( pt.min, 0 );
			let max = num( pt.max, 0 );
			let open = Boolean( pt.open ) || ( min > 0 && max <= 0 );
			const unit = pt.unit || 'project';
			const mUnit = i18n.millionUnit || '';
			const baseAmt = formatAmount( min, max, mUnit, false, open );
			const lines = [
				baseAmt
					? `${ i18n.baseLabel || '' } ${ pt.label } (${ baseAmt })`
					: `${ i18n.baseLabel || '' } ${ pt.label }`,
			];

			if ( state.extraPages > 0 ) {
				const add = state.extraPages * num( config.extraPagePrice, 1 );
				min += add;
				max += add;
				const addAmt = formatAmount( add, add, mUnit, true, false );
				lines.push(
					addAmt
						? `${ i18n.extraPagesLabel || '' } +${
								state.extraPages
						  } (${ addAmt })`
						: `${ i18n.extraPagesLabel || '' } +${
								state.extraPages
						  }`
				);
			}

			features.forEach( ( f ) => {
				if ( state.features.has( f.key ) ) {
					const fMin = num( f.min, 0 );
					const fMax = num( f.max, 0 );
					const fOpen =
						Boolean( f.open ) || ( fMin > 0 && fMax <= 0 );
					if ( fOpen ) {
						open = true;
					}
					min += fMin;
					max += fMax;
					const fAmt = formatAmount( fMin, fMax, mUnit, true, fOpen );
					lines.push(
						fAmt
							? `${ i18n.featurePrefix || '' } ${
									f.label
							  } (${ fAmt })`
							: `${ i18n.featurePrefix || '' } ${ f.label }`
					);
				}
			} );

			if ( state.branding ) {
				const bMin = num( config.brandingMin, 8 );
				const bMax = num( config.brandingMax, 15 );
				const bOpen =
					Boolean( config.brandingOpen ) || ( bMin > 0 && bMax <= 0 );
				if ( bOpen ) {
					open = true;
				}
				min += bMin;
				max += bMax;
				const bAmt = formatAmount( bMin, bMax, mUnit, true, bOpen );
				lines.push(
					bAmt
						? `${ i18n.brandingLabel || '' } ${ bAmt }`
						: ( i18n.brandingLabel || '' ).replace( /:\s*$/, '' )
				);
			}

			if ( state.multilingual ) {
				const mult = num( config.multilingualMultiplier, 1.25 );
				min *= mult;
				max *= mult;
				lines.push( `${ i18n.multiLabel || '' } ×${ fmt( mult ) }` );
			}

			if ( state.rush ) {
				const mult = num( config.rushMultiplier, 1.3 );
				min *= mult;
				max *= mult;
				lines.push( `${ i18n.rushLabel || '' } ×${ fmt( mult ) }` );
			}

			return { min, max, unit, open, lines, projectLabel: pt.label };
		};

		const render = () => {
			const res = compute();
			if ( totalEl ) {
				totalEl.textContent = formatRange(
					res.min,
					res.max,
					res.unit,
					res.open
				);
			}
			if ( breakdownEl ) {
				breakdownEl.innerHTML = '';
				res.lines.forEach( ( txt ) => {
					const li = document.createElement( 'li' );
					li.textContent = txt;
					breakdownEl.appendChild( li );
				} );
			}
		};

		projectBtns.forEach( ( btn ) => {
			btn.addEventListener( 'click', () => {
				state.projectKey = btn.dataset.qcProject || '';
				projectBtns.forEach( ( b ) => {
					const active = b === btn;
					b.classList.toggle( 'is-active', active );
					b.setAttribute( 'aria-checked', active ? 'true' : 'false' );
				} );
				render();
			} );
		} );

		if ( pagesRange ) {
			pagesRange.addEventListener( 'input', () => {
				state.extraPages = parseInt( pagesRange.value, 10 ) || 0;
				if ( pagesOut ) {
					pagesOut.textContent = String( state.extraPages );
				}
				render();
			} );
		}

		featureBtns.forEach( ( btn ) => {
			btn.addEventListener( 'click', () => {
				const k = btn.dataset.qcFeature || '';
				if ( state.features.has( k ) ) {
					state.features.delete( k );
					btn.classList.remove( 'is-active' );
					btn.setAttribute( 'aria-pressed', 'false' );
				} else {
					state.features.add( k );
					btn.classList.add( 'is-active' );
					btn.setAttribute( 'aria-pressed', 'true' );
				}
				render();
			} );
		} );

		toggleBtns.forEach( ( btn ) => {
			btn.addEventListener( 'click', () => {
				const k = btn.dataset.qcToggle || '';
				if ( ! ( k in state ) ) {
					return;
				}
				state[ k ] = ! state[ k ];
				btn.classList.toggle( 'is-active', state[ k ] );
				btn.setAttribute(
					'aria-pressed',
					state[ k ] ? 'true' : 'false'
				);
				render();
			} );
		} );

		const refreshNonce = () => {
			if ( ! nonceUrl ) {
				return Promise.resolve( nonce );
			}
			return fetch( `${ nonceUrl }?action=laca_quote_calc_nonce`, {
				credentials: 'same-origin',
			} )
				.then( ( res ) => res.json() )
				.then( ( json ) => {
					if ( json && json.success && json.nonce ) {
						nonce = json.nonce;
					}
					return nonce;
				} )
				.catch( () => nonce );
		};

		if ( form ) {
			form.addEventListener( 'submit', ( e ) => {
				e.preventDefault();
				const fd = new FormData( form );
				const name = String( fd.get( 'name' ) || '' ).trim();
				const contact = String( fd.get( 'contact' ) || '' ).trim();
				const email = String( fd.get( 'email' ) || '' ).trim();
				if ( ! name || ( ! contact && ! email ) ) {
					if ( msgEl ) {
						msgEl.textContent = i18n.errRequired || '';
					}
					return;
				}

				const res = compute();
				if ( submitBtn ) {
					submitBtn.disabled = true;
					submitBtn.textContent = i18n.sending || '';
				}
				if ( msgEl ) {
					msgEl.textContent = '';
				}

				refreshNonce()
					.then( ( tk ) => {
						fd.append( 'action', 'laca_quote_calc_submit' );
						fd.append( 'nonce', tk );
						fd.append( 'project_type', res.projectLabel );
						fd.append(
							'estimate',
							formatRange( res.min, res.max, res.unit, res.open )
						);
						fd.append( 'summary', res.lines.join( '\n' ) );
						fd.append( 'page_url', window.location.href );

						return fetch( ajaxUrl, {
							method: 'POST',
							credentials: 'same-origin',
							body: fd,
						} );
					} )
					.then( ( resp ) => resp.json() )
					.then( ( json ) => {
						if ( msgEl ) {
							msgEl.textContent =
								( json &&
									json.data &&
									( json.data.message || json.data ) ) ||
								i18n.errGeneric ||
								'';
						}
						if ( json && json.success ) {
							form.reset();
						}
					} )
					.catch( () => {
						if ( msgEl ) {
							msgEl.textContent = i18n.errGeneric || '';
						}
					} )
					.finally( () => {
						if ( submitBtn ) {
							submitBtn.disabled = false;
							submitBtn.textContent = i18n.submitLabel || '';
						}
					} );
			} );
		}

		render();
	};

	const boot = () => {
		document
			.querySelectorAll( '[data-quote-calc]' )
			.forEach( initQuoteCalc );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
