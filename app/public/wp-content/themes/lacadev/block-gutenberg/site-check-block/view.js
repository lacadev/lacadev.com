( function () {
	const initSiteCheck = ( root ) => {
		if ( ! root || root.dataset.scReady === '1' ) {
			return;
		}
		root.dataset.scReady = '1';

		const endpoint = root.dataset.endpoint || '';
		const nonceUrl = root.dataset.nonceUrl || '';
		let nonce = root.dataset.nonce || '';
		const contactUrl = root.dataset.contactUrl || '';
		let i18n = {};
		try {
			i18n = JSON.parse( root.dataset.i18n || '{}' );
		} catch ( e ) {
			i18n = {};
		}

		const form = root.querySelector( '[data-sc-form]' );
		const input = root.querySelector( '[data-sc-input]' );
		const resultsBox = root.querySelector( '[data-sc-results]' );

		if ( ! form || ! input || ! resultsBox ) {
			return;
		}

		const submitBtn = root.querySelector( '[data-sc-submit]' );
		const errBox = root.querySelector( '[data-sc-error]' );
		const loadingBox = root.querySelector( '[data-sc-loading]' );

		const refreshNonce = () => {
			if ( ! nonceUrl ) {
				return Promise.resolve( nonce );
			}
			return fetch( `${ nonceUrl }?action=laca_site_check_nonce`, {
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

		const showError = ( msg ) => {
			if ( ! errBox ) {
				return;
			}
			errBox.textContent = msg;
			errBox.hidden = false;
		};

		const hideError = () => {
			if ( errBox ) {
				errBox.textContent = '';
				errBox.hidden = true;
			}
		};

		const el = ( tag, cls, text ) => {
			const node = document.createElement( tag );
			if ( cls ) {
				node.className = cls;
			}
			if ( typeof text === 'string' ) {
				node.textContent = text;
			}
			return node;
		};

		const statusLabel = ( st ) => {
			if ( st === 'fail' ) {
				return i18n.statusFail || 'Fail';
			}
			if ( st === 'warn' ) {
				return i18n.statusWarn || 'Warn';
			}
			return i18n.statusPass || 'Pass';
		};

		const renderResults = ( data ) => {
			resultsBox.innerHTML = '';

			// 1. Score ring + quick meta
			const summary = el( 'div', 'site-check__summary' );
			const ring = el( 'div', 'site-check__ring' );
			const scoreNum = Number( data.score || 0 );
			ring.style.setProperty( '--sc-pct', `${ scoreNum }%` );
			ring.appendChild(
				el( 'span', 'site-check__ring-val', String( scoreNum ) )
			);
			ring.appendChild(
				el(
					'span',
					'site-check__ring-label ed-meta',
					i18n.scoreLabel || ''
				)
			);
			summary.appendChild( ring );

			const metaCol = el( 'div', 'site-check__meta' );
			metaCol.appendChild(
				el(
					'p',
					'site-check__target',
					data.final_url || data.url || ''
				)
			);
			const statsRow = el( 'div', 'site-check__stats' );
			statsRow.appendChild(
				el(
					'span',
					'ed-caption',
					`${ i18n.responseLabel || '' }: ${
						data.response_ms || 0
					} ms`
				)
			);
			statsRow.appendChild(
				el(
					'span',
					'ed-caption',
					`${ i18n.sizeLabel || '' }: ${ data.html_kb || 0 } KB`
				)
			);
			metaCol.appendChild( statsRow );

			const helpHref = new URL( contactUrl, window.location.origin );
			helpHref.searchParams.set( 'service', 'seo' );
			helpHref.searchParams.set(
				'url',
				data.final_url || data.url || ''
			);
			const helpLink = el(
				'a',
				'ed-btn ed-btn--secondary site-check__help-btn',
				i18n.helpCta || ''
			);
			helpLink.href = helpHref.toString();
			metaCol.appendChild( helpLink );
			summary.appendChild( metaCol );
			resultsBox.appendChild( summary );

			// 2. PageSpeed cards
			const psiWrap = el( 'div', 'site-check__psi' );
			psiWrap.appendChild(
				el( 'h3', 'ed-h3 site-check__subhead', i18n.psiTitle || '' )
			);
			const psi = data.pagespeed || {};
			if ( psi.available ) {
				const grid = el( 'div', 'site-check__psi-grid' );
				const cards = [
					[
						i18n.psiPerf || 'Performance',
						psi.scores && psi.scores.performance !== null
							? `${ psi.scores.performance }/100`
							: '—',
					],
					[
						i18n.psiLcp || 'LCP',
						( psi.vitals && psi.vitals.lcp ) || '—',
					],
					[
						i18n.psiCls || 'CLS',
						( psi.vitals && psi.vitals.cls ) || '—',
					],
					[
						i18n.psiInp || 'INP',
						( psi.vitals && psi.vitals.inp ) || '—',
					],
				];
				cards.forEach( ( [ label, val ] ) => {
					const card = el( 'div', 'site-check__psi-card' );
					card.appendChild( el( 'span', 'ed-meta', label ) );
					card.appendChild(
						el( 'strong', 'site-check__psi-val', String( val ) )
					);
					grid.appendChild( card );
				} );
				psiWrap.appendChild( grid );
			} else {
				psiWrap.appendChild(
					el(
						'p',
						'ed-caption',
						psi.message || i18n.psiUnavailable || ''
					)
				);
			}
			resultsBox.appendChild( psiWrap );

			// 3. Checks list (fail -> warn -> pass)
			const list = el( 'div', 'site-check__list' );
			( data.checks || [] ).forEach( ( item ) => {
				const details = el(
					'details',
					`site-check__item site-check__item--${
						item.status || 'pass'
					}`
				);
				if ( item.status === 'fail' ) {
					details.open = true;
				}
				const sum = el( 'summary', 'site-check__item-head' );
				sum.appendChild(
					el(
						'span',
						`site-check__badge site-check__badge--${
							item.status || 'pass'
						}`,
						statusLabel( item.status )
					)
				);
				sum.appendChild(
					el( 'span', 'site-check__item-title', item.label || '' )
				);
				details.appendChild( sum );

				const body = el( 'div', 'site-check__item-body' );
				body.appendChild(
					el( 'p', 'site-check__item-detail', item.detail || '' )
				);
				if ( item.fix ) {
					const fixP = el( 'p', 'site-check__item-fix ed-caption' );
					fixP.appendChild(
						el( 'strong', '', `${ i18n.fixHeading || '' } ` )
					);
					fixP.appendChild( document.createTextNode( item.fix ) );
					body.appendChild( fixP );
				}
				details.appendChild( body );
				list.appendChild( details );
			} );
			resultsBox.appendChild( list );

			// 4. Send report email form (lead_only)
			const leadForm = el( 'form', 'site-check__lead-form' );
			leadForm.appendChild(
				el( 'p', 'site-check__lead-heading', i18n.sendHeading || '' )
			);
			const row = el( 'div', 'site-check__lead-row' );
			const emailInput = el( 'input', 'site-check__input' );
			emailInput.type = 'email';
			emailInput.required = true;
			emailInput.placeholder = i18n.sendPlaceholder || '';
			const sendBtn = el(
				'button',
				'ed-btn ed-btn--primary',
				i18n.sendButton || ''
			);
			sendBtn.type = 'submit';
			row.appendChild( emailInput );
			row.appendChild( sendBtn );
			leadForm.appendChild( row );
			const msgP = el( 'p', 'site-check__lead-msg ed-caption' );
			leadForm.appendChild( msgP );

			leadForm.addEventListener( 'submit', ( ev ) => {
				ev.preventDefault();
				const em = emailInput.value.trim();
				if ( ! em || ! em.includes( '@' ) ) {
					msgP.textContent = i18n.errEmail || '';
					return;
				}
				sendBtn.disabled = true;
				sendBtn.textContent = i18n.sending || '';
				refreshNonce()
					.then( ( tk ) =>
						fetch( endpoint, {
							method: 'POST',
							credentials: 'same-origin',
							headers: {
								'Content-Type': 'application/json',
							},
							body: JSON.stringify( {
								url: data.url || data.final_url,
								email: em,
								source_url: window.location.href,
								lead_only: true,
								nonce: tk,
							} ),
						} )
					)
					.then( ( res ) => res.json() )
					.then( ( json ) => {
						msgP.textContent =
							( json && json.message ) || i18n.errGeneric || '';
						if ( json && json.success ) {
							emailInput.value = '';
						}
					} )
					.catch( () => {
						msgP.textContent = i18n.errGeneric || '';
					} )
					.finally( () => {
						sendBtn.disabled = false;
						sendBtn.textContent = i18n.sendButton || '';
					} );
			} );

			resultsBox.appendChild( leadForm );
			resultsBox.hidden = false;
		};

		form.addEventListener( 'submit', ( e ) => {
			e.preventDefault();
			hideError();
			const rawUrl = input.value.trim();
			if ( ! rawUrl ) {
				showError( i18n.errUrl || '' );
				return;
			}
			if ( submitBtn ) {
				submitBtn.disabled = true;
			}
			if ( loadingBox ) {
				loadingBox.hidden = false;
			}
			resultsBox.hidden = true;

			refreshNonce()
				.then( ( tk ) =>
					fetch( endpoint, {
						method: 'POST',
						credentials: 'same-origin',
						headers: {
							'Content-Type': 'application/json',
						},
						body: JSON.stringify( {
							url: rawUrl,
							source_url: window.location.href,
							nonce: tk,
						} ),
					} )
				)
				.then( ( res ) =>
					res.json().then( ( json ) => ( { ok: res.ok, json } ) )
				)
				.then( ( { ok, json } ) => {
					if ( ! ok || ! json || ! json.success ) {
						showError(
							( json && json.message ) || i18n.errGeneric || ''
						);
						return;
					}
					renderResults( json.data || {} );
				} )
				.catch( () => {
					showError( i18n.errGeneric || '' );
				} )
				.finally( () => {
					if ( submitBtn ) {
						submitBtn.disabled = false;
					}
					if ( loadingBox ) {
						loadingBox.hidden = true;
					}
				} );
		} );
	};

	const boot = () => {
		document
			.querySelectorAll( '[data-site-check]' )
			.forEach( initSiteCheck );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
